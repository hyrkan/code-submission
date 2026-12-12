<?php

namespace App\Services;

use App\Models\QuizSubmission;
use App\Models\Student;

class StudentAnalyticsService
{
    /**
     * Build performance analytics for a student, optionally scoped to specific quiz IDs.
     *
     * @param  array<int>|null  $filterQuizIds  Null includes all submitted quizzes; an array limits to those quiz IDs.
     * @return array<string, mixed>
     */
    public function build(Student $student, ?array $filterQuizIds = null): array
    {
        $allSubmissions = QuizSubmission::with(['quiz.items', 'quizItem'])
            ->where('student_id', $student->id)
            ->orderBy('submitted_at', 'asc')
            ->get();

        $takenQuizzes = $allSubmissions
            ->pluck('quiz')
            ->filter()
            ->unique('id')
            ->sortByDesc('created_at')
            ->values();

        $submissions = $filterQuizIds !== null
            ? $allSubmissions->whereIn('quiz_id', $filterQuizIds)->values()
            : $allSubmissions;

        $byQuiz = $submissions->groupBy('quiz_id');
        $quizPerformance = [];

        foreach ($byQuiz as $quizSubs) {
            $quiz = $quizSubs->first()->quiz;
            if (!$quiz) {
                continue;
            }

            $totalScore = (float) $quizSubs->sum('score');
            $maxScore = (float) $quiz->items->sum('points');
            $pctScore = $maxScore > 0 ? round(($totalScore / $maxScore) * 100, 1) : 0.0;
            $passed = $quizSubs->where('status', 'passed')->count();
            $failed = $quizSubs->where('status', 'failed')->count();

            if ($failed > 0) {
                $status = 'failed';
            } elseif ($quizSubs->where('status', 'submitted')->count() > 0) {
                $status = 'pending';
            } else {
                $status = 'passed';
            }

            $quizPerformance[] = [
                'quiz_id' => $quiz->id,
                'quiz_name' => $quiz->name,
                'quiz_date' => $quiz->created_at,
                'submitted_at' => $quizSubs->max('submitted_at'),
                'total_score' => $totalScore,
                'max_score' => $maxScore,
                'pct_score' => $pctScore,
                'passed_count' => $passed,
                'failed_count' => $failed,
                'total_items' => $quizSubs->count(),
                'status' => $status,
                'language' => $quiz->language,
            ];
        }

        usort($quizPerformance, fn ($a, $b) => $a['quiz_date']->timestamp <=> $b['quiz_date']->timestamp);

        $totalQuizzes = count($quizPerformance);
        $totalSubmissions = $submissions->count();
        $overallAvgScore = $totalQuizzes > 0
            ? round(array_sum(array_column($quizPerformance, 'pct_score')) / $totalQuizzes, 1)
            : 0.0;
        $totalPassed = $submissions->where('status', 'passed')->count();
        $totalFailed = $submissions->where('status', 'failed')->count();
        $passRate = $totalSubmissions > 0
            ? round(($totalPassed / $totalSubmissions) * 100, 1)
            : 0.0;

        $trend = $this->calculateTrend($quizPerformance);
        $difficultyStats = $this->calculateDifficultyStats($submissions);
        $itemBreakdown = $this->buildItemBreakdown($submissions);

        return [
            'takenQuizzes' => $takenQuizzes,
            'quizPerformance' => $quizPerformance,
            'itemBreakdown' => $itemBreakdown,
            'totalQuizzes' => $totalQuizzes,
            'totalSubmissions' => $totalSubmissions,
            'overallAvgScore' => $overallAvgScore,
            'totalPassed' => $totalPassed,
            'totalFailed' => $totalFailed,
            'passRate' => $passRate,
            'trend' => $trend,
            'difficultyStats' => $difficultyStats,
        ];
    }

    protected function calculateTrend(array $quizPerformance): string
    {
        $totalQuizzes = count($quizPerformance);
        if ($totalQuizzes < 2) {
            return 'stable';
        }

        $midpoint = (int) ceil($totalQuizzes / 2);
        $firstHalf = array_slice($quizPerformance, 0, $midpoint);
        $secondHalf = array_slice($quizPerformance, $midpoint);

        $firstAvg = count($firstHalf) > 0 ? array_sum(array_column($firstHalf, 'pct_score')) / count($firstHalf) : 0;
        $secondAvg = count($secondHalf) > 0 ? array_sum(array_column($secondHalf, 'pct_score')) / count($secondHalf) : 0;
        $diff = $secondAvg - $firstAvg;

        if ($diff > 10) {
            return 'improving';
        }
        if ($diff < -10) {
            return 'declining';
        }

        return 'stable';
    }

    protected function calculateDifficultyStats($submissions): array
    {
        $stats = [];

        foreach (['easy', 'medium', 'hard'] as $difficulty) {
            $subset = $submissions->filter(fn ($s) => $s->quizItem && $s->quizItem->difficulty === $difficulty);
            $avgScore = $subset->count() > 0 && $subset->avg('score') !== null
                ? round((float) $subset->avg('score'), 1)
                : 0;

            $stats[$difficulty] = [
                'total' => $subset->count(),
                'passed' => $subset->where('status', 'passed')->count(),
                'avg_score' => $avgScore,
            ];
        }

        return $stats;
    }

    protected function buildItemBreakdown($submissions): array
    {
        return $submissions
            ->sortBy(fn ($s) => $s->quizItem?->sort_order ?? 0)
            ->map(function (QuizSubmission $sub) {
                $maxPoints = (float) ($sub->quizItem?->points ?? 0);
                $score = $sub->score !== null ? (float) $sub->score : null;
                $pct = ($score !== null && $maxPoints > 0) ? round(($score / $maxPoints) * 100, 1) : 0.0;

                return [
                    'quiz_id' => $sub->quiz_id,
                    'quiz_name' => $sub->quiz?->name ?? 'Quiz',
                    'item_title' => $sub->quizItem?->title ?? 'Challenge',
                    'difficulty' => $sub->quizItem?->difficulty ?? 'medium',
                    'language' => $sub->language,
                    'score' => $score,
                    'max_points' => $maxPoints,
                    'pct_score' => $pct,
                    'status' => $sub->status,
                    'submitted_at' => $sub->submitted_at,
                ];
            })
            ->values()
            ->all();
    }
}
