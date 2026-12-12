<?php

namespace App\Http\Controllers;

use App\Services\StudentAnalyticsService;
use Illuminate\Http\Request;

class StudentDashboardController extends Controller
{
    public function index(Request $request, StudentAnalyticsService $analyticsService)
    {
        $student = auth()->user()->student;
        $isActivated = $student && $student->isActivated();

        if (!$isActivated) {
            return view('student.dashboard.index', [
                'student' => $student,
                'isActivated' => false,
                'filterMode' => 'all',
                'selectedQuizIds' => [],
                'specificQuizId' => null,
            ]);
        }

        $student->load(['year', 'section']);

        $filterMode = in_array($request->input('filter_mode'), ['all', 'selected', 'specific'], true)
            ? $request->input('filter_mode')
            : 'all';

        $selectedQuizIds = array_values(array_unique(array_filter(
            array_map('intval', (array) $request->input('quiz_ids', [])),
            fn (int $id) => $id > 0
        )));

        $specificQuizId = $request->filled('quiz_id') ? (int) $request->input('quiz_id') : null;

        $filterQuizIds = match ($filterMode) {
            'selected' => $selectedQuizIds,
            'specific' => $specificQuizId ? [$specificQuizId] : [],
            default => null,
        };

        $analytics = $analyticsService->build($student, $filterQuizIds);

        return view('student.dashboard.index', array_merge(
            compact(
                'student',
                'isActivated',
                'filterMode',
                'selectedQuizIds',
                'specificQuizId'
            ),
            $analytics
        ));
    }
}
