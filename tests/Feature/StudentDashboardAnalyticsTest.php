<?php

use App\Models\Employee;
use App\Models\Quiz;
use App\Models\QuizItem;
use App\Models\QuizSubmission;
use App\Models\Section;
use App\Models\Student;
use App\Models\User;
use App\Models\Year;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
});

it('displays student analytics with all, selected, and specific quiz filters', function () {
    $admin = User::factory()->create();
    Employee::create([
        'user_id' => $admin->id,
        'first_name' => 'Admin',
        'last_name' => 'Teacher',
        'role' => 'teacher',
    ]);

    $year = Year::create(['name' => '1st Year', 'is_archived' => false]);
    $section = Section::create(['name' => 'Section A', 'year_id' => $year->id, 'is_archived' => false]);

    $studentUser = User::factory()->create(['name' => 'Jane Learner']);
    $student = Student::create([
        'user_id' => $studentUser->id,
        'first_name' => 'Jane',
        'last_name' => 'Learner',
        'student_number' => '2026-0999',
        'year_id' => $year->id,
        'section_id' => $section->id,
        'admission_status' => 'active',
        'activated_at' => now()->subDays(10),
    ]);

    // Quiz 1: 40% (Failed)
    $quiz1 = Quiz::create([
        'name' => 'Variables Basics',
        'language' => 'python',
        'year_id' => $year->id,
        'section_id' => $section->id,
        'total_points' => 10,
        'is_published' => true,
        'created_by' => $admin->id,
    ]);
    $quiz1->created_at = now()->subDays(6);
    $quiz1->save();

    $q1Item1 = QuizItem::create([
        'quiz_id' => $quiz1->id,
        'title' => 'Print Greeting',
        'difficulty' => 'easy',
        'points' => 10,
        'sort_order' => 1,
    ]);
    QuizSubmission::create([
        'quiz_id' => $quiz1->id,
        'quiz_item_id' => $q1Item1->id,
        'student_id' => $student->id,
        'code' => 'print("hi")',
        'language' => 'python',
        'score' => 4,
        'status' => 'failed',
        'submitted_at' => now()->subDays(5),
    ]);

    // Quiz 2: 80% (Passed)
    $quiz2 = Quiz::create([
        'name' => 'Control Flow Quiz',
        'language' => 'python',
        'year_id' => $year->id,
        'section_id' => $section->id,
        'total_points' => 20,
        'is_published' => true,
        'created_by' => $admin->id,
    ]);
    $quiz2->created_at = now()->subDays(3);
    $quiz2->save();

    $q2Item1 = QuizItem::create([
        'quiz_id' => $quiz2->id,
        'title' => 'Even Odd Check',
        'difficulty' => 'medium',
        'points' => 10,
        'sort_order' => 1,
    ]);
    $q2Item2 = QuizItem::create([
        'quiz_id' => $quiz2->id,
        'title' => 'Loop Sum Challenge',
        'difficulty' => 'hard',
        'points' => 10,
        'sort_order' => 2,
    ]);
    QuizSubmission::create([
        'quiz_id' => $quiz2->id,
        'quiz_item_id' => $q2Item1->id,
        'student_id' => $student->id,
        'code' => 'pass',
        'language' => 'python',
        'score' => 8,
        'status' => 'passed',
        'submitted_at' => now()->subDays(2),
    ]);
    QuizSubmission::create([
        'quiz_id' => $quiz2->id,
        'quiz_item_id' => $q2Item2->id,
        'student_id' => $student->id,
        'code' => 'pass',
        'language' => 'python',
        'score' => 8,
        'status' => 'passed',
        'submitted_at' => now()->subDays(2),
    ]);

    // Quiz 3: 100% (Passed)
    $quiz3 = Quiz::create([
        'name' => 'Functions Mastery',
        'language' => 'python',
        'year_id' => $year->id,
        'section_id' => $section->id,
        'total_points' => 10,
        'is_published' => true,
        'created_by' => $admin->id,
    ]);
    $quiz3->created_at = now()->subDay();
    $quiz3->save();

    $q3Item1 = QuizItem::create([
        'quiz_id' => $quiz3->id,
        'title' => 'Recursive Factorial',
        'difficulty' => 'hard',
        'points' => 10,
        'sort_order' => 1,
    ]);
    QuizSubmission::create([
        'quiz_id' => $quiz3->id,
        'quiz_item_id' => $q3Item1->id,
        'student_id' => $student->id,
        'code' => 'pass',
        'language' => 'python',
        'score' => 10,
        'status' => 'passed',
        'submitted_at' => now()->subHours(12),
    ]);

    // 1. Default All Quizzes filter: 3 quizzes, avg = (40 + 80 + 100)/3 = 73.3%, pass rate = 3/4 = 75%
    // Dashboard shows analytics only (no quiz cards list)
    $allResponse = $this->actingAs($studentUser)->get(route('student.dashboard'));
    $allResponse->assertOk()
        ->assertSee('My Performance Analytics')
        ->assertSee('73.3%')
        ->assertSee('75%')
        ->assertSee('Variables Basics')
        ->assertSee('Control Flow Quiz')
        ->assertSee('Functions Mastery')
        ->assertSee('Quiz Performance History')
        ->assertDontSee('Overdue - Not Taken')
        ->assertDontSee('Completed Quizzes');

    // Dedicated Quizzes page shows quizzes only (no analytics section)
    $this->actingAs($studentUser)->get(route('student.quizzes.index'))
        ->assertOk()
        ->assertSee('Active Quizzes')
        ->assertSee('Overdue - Not Taken')
        ->assertSee('Completed Quizzes')
        ->assertSee('Functions Mastery')
        ->assertDontSee('My Performance Analytics');

    // 2. Selected Quizzes filter: Quiz 2 (80%) + Quiz 3 (100%) -> avg = 90%, pass rate = 100%, totalQuizzes = 2
    $selectedResponse = $this->actingAs($studentUser)->get(route('student.dashboard', [
        'filter_mode' => 'selected',
        'quiz_ids' => [$quiz2->id, $quiz3->id],
    ]));
    $selectedResponse->assertOk()
        ->assertSee('90%')
        ->assertSee('100%')
        ->assertSee('Quiz Performance History');
    expect($selectedResponse->viewData('totalQuizzes'))->toBe(2);

    // 3. Specific Quiz filter: Quiz 2 -> shows Challenge Breakdown with both items
    $specificResponse = $this->actingAs($studentUser)->get(route('student.dashboard', [
        'filter_mode' => 'specific',
        'quiz_id' => $quiz2->id,
    ]));
    $specificResponse->assertOk()
        ->assertSee('Challenge Breakdown')
        ->assertSee('Even Odd Check')
        ->assertSee('Loop Sum Challenge')
        ->assertSee('80%');
    expect($specificResponse->viewData('totalQuizzes'))->toBe(1);

    // 4. Admin analytics view also still works using the shared StudentAnalyticsService
    $this->actingAs($admin)->get(route('admin.students.analytics', $student->id))
        ->assertOk()
        ->assertSee('73.3%')
        ->assertSee('Functions Mastery');
});
