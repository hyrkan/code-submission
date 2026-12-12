<?php

namespace App\Http\Controllers;

use App\Models\Quiz;
use App\Models\QuizSubmission;
use Carbon\Carbon;
use Illuminate\Http\Request;

class StudentQuizController extends Controller
{
    /**
     * Display active, overdue, and completed quizzes for the authenticated student.
     */
    public function index()
    {
        $student = auth()->user()->student;
        $exceptions = $student->quizExceptions()->get()->keyBy('quiz_id');

        $submittedQuizIds = QuizSubmission::where('student_id', $student->id)
            ->distinct()
            ->pluck('quiz_id')
            ->toArray();

        $allQuizzes = Quiz::with(['year', 'section', 'creator', 'items'])
            ->where('is_published', true)
            ->where(function ($query) {
                $query->where('is_archived', false)
                      ->orWhereNull('is_archived');
            })
            ->where(function ($query) use ($student) {
                $query->whereNull('year_id')
                      ->orWhere('year_id', $student->year_id);
            })
            ->where(function ($query) use ($student) {
                $query->whereNull('section_id')
                      ->orWhere('section_id', $student->section_id);
            })
            ->orderBy('created_at', 'desc')
            ->get()
            ->filter(function (Quiz $quiz) use ($student, $exceptions, $submittedQuizIds) {
                if (in_array($quiz->id, $submittedQuizIds)) {
                    return true;
                }

                $exception = $exceptions->get($quiz->id);
                if (!$student->canAccessQuiz($quiz, $exception)) {
                    return false;
                }

                if ($exception) {
                    $quiz->setAttribute('has_exception', true);
                    $quiz->setAttribute('effective_due_at', $exception->expires_at);
                } else {
                    $quiz->setAttribute('has_exception', false);
                    $quiz->setAttribute('effective_due_at', $quiz->scheduled_at);
                }

                return true;
            });

        $now = Carbon::now();

        $completedQuizzes = $allQuizzes->filter(fn ($quiz) => in_array($quiz->id, $submittedQuizIds));

        $overdueQuizzes = $allQuizzes->filter(function ($quiz) use ($submittedQuizIds, $now) {
            $dueAt = $quiz->getAttribute('effective_due_at') ?? $quiz->scheduled_at;
            return !in_array($quiz->id, $submittedQuizIds)
                && $dueAt
                && $dueAt->lt($now);
        });

        $activeQuizzes = $allQuizzes->filter(function ($quiz) use ($submittedQuizIds, $now) {
            $dueAt = $quiz->getAttribute('effective_due_at') ?? $quiz->scheduled_at;
            return !in_array($quiz->id, $submittedQuizIds)
                && (!$dueAt || $dueAt->gte($now));
        });

        return view('student.quizzes.index', compact(
            'student',
            'activeQuizzes',
            'overdueQuizzes',
            'completedQuizzes'
        ));
    }

    /**
     * Show the quiz for the student to take.
     */
    public function show(string $quizId)
    {
        $student = auth()->user()->student;

        $quiz = Quiz::with(['items' => function ($query) {
            $query->orderBy('sort_order');
        }, 'year', 'section', 'creator'])
            ->where('is_published', true)
            ->where(function ($query) {
                $query->where('is_archived', false)
                      ->orWhereNull('is_archived');
            })
            ->findOrFail($quizId);

        // Check if the student has already completed all items in this quiz
        $itemsCount = $quiz->items()->count();
        $submissionsCount = QuizSubmission::where('quiz_id', $quiz->id)
            ->where('student_id', $student->id)
            ->count();

        if ($itemsCount > 0 && $submissionsCount >= $itemsCount) {
            return redirect()->route('student.dashboard')
                ->with('error', 'You have already completed this quiz. Please wait for your results.');
        }

        // Check if the student is allowed to access this quiz (year, section, activation, late admission + exceptions)
        if (!$student->canAccessQuiz($quiz)) {
            abort(403, 'You are not authorized to access this quiz.');
        }

        return view('student.quizzes.take', compact('quiz'));
    }

    /**
     * Handle code submission for a quiz item.
     */
    public function submit(Request $request, string $quizId)
    {
        $request->validate([
            'quiz_item_id' => 'required|exists:quiz_items,id',
            'code' => 'required|string',
            'language' => 'nullable|string|max:50',
        ]);

        $student = auth()->user()->student;

        $quiz = Quiz::where('is_published', true)
            ->where(function ($query) {
                $query->where('is_archived', false)
                      ->orWhereNull('is_archived');
            })
            ->findOrFail($quizId);

        if (!$student->canAccessQuiz($quiz)) {
            return response()->json([
                'success' => false,
                'message' => 'You are not authorized to submit to this quiz.',
            ], 403);
        }

        // Verify the quiz item belongs to this quiz
        $quizItem = $quiz->items()->findOrFail($request->quiz_item_id);

        // Check if the student has already completed all items in this quiz
        $itemsCount = $quiz->items()->count();
        $submissionsCount = QuizSubmission::where('quiz_id', $quiz->id)
            ->where('student_id', $student->id)
            ->count();

        if ($itemsCount > 0 && $submissionsCount >= $itemsCount) {
            return response()->json([
                'success' => false,
                'message' => 'You have already completed this quiz. Retakes are not allowed.',
            ], 403);
        }

        // Save the submission
        $submission = QuizSubmission::updateOrCreate(
            [
                'quiz_id' => $quiz->id,
                'quiz_item_id' => $quizItem->id,
                'student_id' => $student->id,
            ],
            [
                'code' => $request->code,
                'language' => $request->language ?? 'python',
                'status' => 'submitted',
                'submitted_at' => now(),
            ]
        );

        // Run AI analysis & grading
        $feedback = null;
        $score = null;
        $status = 'submitted';

        $ai = new \App\Services\AiService();
        if ($ai->isConfigured()) {
            $analysis = $ai->analyzeCode(
                $submission->code,
                $submission->language,
                $quizItem->description ?? $quiz->description ?? 'Solve the challenge.',
                $quizItem->expected_output,
                $quizItem->grading_criteria,
                $quizItem->points
            );

            if ($analysis) {
                // Parse score recommendation from [SCORE]number[/SCORE]
                if (preg_match('/\[SCORE\](\d+)\[\/SCORE\]/i', $analysis, $matches)) {
                    $score = (int) $matches[1];
                    // Strip the score tag from clean feedback text
                    $feedback = trim(str_replace($matches[0], '', $analysis));
                } else {
                    $feedback = $analysis;
                }

                // Determine passed/failed status based on 50% score threshold
                $passingScore = ceil($quizItem->points / 2);
                if ($score !== null) {
                    $status = $score >= $passingScore ? 'passed' : 'failed';
                } else {
                    $status = 'graded';
                }

                $submission->update([
                    'score' => $score,
                    'feedback' => $feedback,
                    'status' => $status,
                ]);
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Code submitted successfully!',
            'data' => [
                'quiz_id' => $quiz->id,
                'quiz_item_id' => $quizItem->id,
                'language' => $request->language ?? 'python',
                'submitted_at' => $submission->submitted_at->toISOString(),
                'results_url' => route('student.quizzes.results', $quiz->id),
            ],
        ]);
    }

    /**
     * Show the quiz results with grades, assessments, and code review for the student.
     */
    public function results(string $quizId)
    {
        $student = auth()->user()->student;

        $quiz = Quiz::with(['items' => function ($query) {
            $query->orderBy('sort_order');
        }, 'year', 'section', 'creator'])
            ->findOrFail($quizId);

        // Get all submissions for this student on this quiz
        $submissions = QuizSubmission::where('quiz_id', $quiz->id)
            ->where('student_id', $student->id)
            ->with('quizItem')
            ->orderBy('submitted_at', 'desc')
            ->get()
            ->keyBy('quiz_item_id');

        // If no submissions found, redirect back
        if ($submissions->isEmpty()) {
            return redirect()->route('student.dashboard')
                ->with('error', 'You have not submitted this quiz yet.');
        }

        // Calculate totals
        $totalScore = $submissions->whereNotNull('score')->sum('score');
        $totalPoints = $quiz->total_points;
        $submittedCount = $submissions->count();
        $totalItems = $quiz->items->count();
        $percentage = $totalPoints > 0 ? round(($totalScore / $totalPoints) * 100, 1) : 0;

        return view('student.quizzes.results', compact(
            'quiz',
            'submissions',
            'totalScore',
            'totalPoints',
            'submittedCount',
            'totalItems',
            'percentage'
        ));
    }
}
