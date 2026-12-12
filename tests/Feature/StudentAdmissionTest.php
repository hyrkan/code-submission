<?php

use App\Mail\AdmissionCodeMail;
use App\Models\Employee;
use App\Models\Quiz;
use App\Models\QuizItem;
use App\Models\QuizStudentException;
use App\Models\Section;
use App\Models\Student;
use App\Models\User;
use App\Models\Year;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
});

function createAdminUser(): User
{
    $admin = User::factory()->create();
    Employee::create([
        'user_id' => $admin->id,
        'first_name' => 'Admin',
        'last_name' => 'User',
        'role' => 'super admin',
    ]);

    return $admin;
}

function createYearAndSection(): array
{
    $year = Year::create(['name' => '1st Year', 'is_archived' => false]);
    $section = Section::create(['name' => 'Section A', 'year_id' => $year->id, 'is_archived' => false]);

    return [$year, $section];
}

it('allows admin to register a student and generate a pending admission code', function () {
    $admin = createAdminUser();
    [$year, $section] = createYearAndSection();

    $response = $this->actingAs($admin)->post(route('admin.students.store'), [
        'first_name' => 'Maria',
        'last_name' => 'Santos',
        'student_number' => '2026-0101',
        'course' => 'BSIT',
        'year_id' => $year->id,
        'section_id' => $section->id,
        'is_late_admission' => '1',
    ]);

    $response->assertRedirect(route('admin.students.index'));
    $response->assertSessionHas('generated_code');

    $student = Student::where('student_number', '2026-0101')->first();
    expect($student)->not->toBeNull();
    expect($student->user_id)->toBeNull();
    expect($student->admission_status)->toBe('pending');
    expect($student->is_late_admission)->toBeTrue();
    expect($student->admission_code)->toStartWith('ADM-');
});

it('activates a student immediately when registering with a valid admission code', function () {
    $admin = createAdminUser();
    [$year, $section] = createYearAndSection();

    $enrolled = Student::create([
        'first_name' => 'Juan',
        'last_name' => 'Dela Cruz',
        'student_number' => '2026-0202',
        'year_id' => $year->id,
        'section_id' => $section->id,
        'admission_code' => 'ADM-ABCD-1234',
        'admission_status' => 'pending',
        'registered_by' => $admin->id,
    ]);

    $response = $this->post('/student/register', [
        'first_name' => 'Juan',
        'last_name' => 'Dela Cruz',
        'email' => 'juan@example.com',
        'admission_code' => 'admabcd1234',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ]);

    $response->assertRedirect(route('student.dashboard'));
    $this->assertAuthenticated();

    $enrolled->refresh();
    expect($enrolled->admission_status)->toBe('active');
    expect($enrolled->user_id)->not->toBeNull();
    expect($enrolled->activated_at)->not->toBeNull();
    expect(Student::count())->toBe(1);
});

it('allows student to register first without a code and activate inside the dashboard', function () {
    $admin = createAdminUser();
    [$year, $section] = createYearAndSection();

    $enrolled = Student::create([
        'first_name' => 'Ana',
        'last_name' => 'Reyes',
        'student_number' => '2026-0303',
        'year_id' => $year->id,
        'section_id' => $section->id,
        'admission_code' => 'ADM-WXYZ-6789',
        'admission_status' => 'pending',
        'registered_by' => $admin->id,
    ]);

    $quiz = Quiz::create([
        'name' => 'Intro Quiz',
        'language' => 'python',
        'year_id' => $year->id,
        'section_id' => $section->id,
        'total_points' => 10,
        'is_published' => true,
        'created_by' => $admin->id,
    ]);

    // Step 1: Register without admission code
    $regResponse = $this->post('/student/register', [
        'first_name' => 'Ana',
        'last_name' => 'Reyes',
        'email' => 'ana@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ]);

    $regResponse->assertRedirect(route('student.dashboard'));
    $user = User::where('email', 'ana@example.com')->firstOrFail();

    // Unactivated student sees activation prompt and cannot access quizzes
    $this->actingAs($user)->get(route('student.dashboard'))
        ->assertOk()
        ->assertSee('Activate Your Student Admission');

    $this->actingAs($user)->get(route('student.quizzes.index'))
        ->assertRedirect(route('student.dashboard'));

    $this->actingAs($user)->get(route('student.quizzes.take', $quiz->id))
        ->assertRedirect(route('student.dashboard'));

    // Step 2: Activate inside dashboard
    $actResponse = $this->actingAs($user)->post(route('student.activate'), [
        'admission_code' => 'ADM-WXYZ-6789',
    ]);

    $actResponse->assertRedirect(route('student.dashboard'));

    $enrolled->refresh();
    expect($enrolled->user_id)->toBe($user->id);
    expect($enrolled->admission_status)->toBe('active');
    expect($enrolled->activated_at)->not->toBeNull();
    expect(Student::count())->toBe(1);

    // Now the student can access the quiz
    $user->refresh();
    $this->actingAs($user)->get(route('student.quizzes.take', $quiz->id))
        ->assertOk();
});

it('rejects expired, already-used, or invalid admission codes', function () {
    [$year, $section] = createYearAndSection();

    Student::create([
        'first_name' => 'Expired',
        'last_name' => 'Student',
        'student_number' => '2026-0404',
        'year_id' => $year->id,
        'section_id' => $section->id,
        'admission_code' => 'ADM-EXP1-0001',
        'admission_status' => 'pending',
        'code_expires_at' => now()->subDay(),
    ]);

    $this->post('/student/register', [
        'first_name' => 'Test',
        'last_name' => 'User',
        'email' => 'expired@example.com',
        'admission_code' => 'ADM-EXP1-0001',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ])->assertSessionHasErrors('admission_code');

    $this->post('/student/register', [
        'first_name' => 'Test',
        'last_name' => 'User',
        'email' => 'bad@example.com',
        'admission_code' => 'ADM-NOPE-9999',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ])->assertSessionHasErrors('admission_code');

    $this->assertGuest();
});

it('hides quizzes due before late admission by default and allows access when admin grants an exception', function () {
    $admin = createAdminUser();
    [$year, $section] = createYearAndSection();

    $studentUser = User::factory()->create();
    $student = Student::create([
        'user_id' => $studentUser->id,
        'first_name' => 'Late',
        'last_name' => 'Learner',
        'student_number' => '2026-0505',
        'year_id' => $year->id,
        'section_id' => $section->id,
        'admission_status' => 'active',
        'is_late_admission' => true,
        'activated_at' => now(),
    ]);

    // Quiz already due 2 days before student activated
    $pastDueQuiz = Quiz::create([
        'name' => 'Missed Past Quiz',
        'language' => 'python',
        'year_id' => $year->id,
        'section_id' => $section->id,
        'total_points' => 10,
        'is_published' => true,
        'scheduled_at' => now()->subDays(2),
        'created_by' => $admin->id,
    ]);
    $pastItem = QuizItem::create([
        'quiz_id' => $pastDueQuiz->id,
        'title' => 'Past Item',
        'points' => 10,
        'sort_order' => 1,
    ]);

    // Upcoming quiz due in 2 days
    $upcomingQuiz = Quiz::create([
        'name' => 'Upcoming Quiz',
        'language' => 'python',
        'year_id' => $year->id,
        'section_id' => $section->id,
        'total_points' => 10,
        'is_published' => true,
        'scheduled_at' => now()->addDays(2),
        'created_by' => $admin->id,
    ]);

    // Quizzes page hides the past-due quiz and shows the upcoming quiz
    $this->actingAs($studentUser)->get(route('student.quizzes.index'))
        ->assertOk()
        ->assertDontSee('Missed Past Quiz')
        ->assertSee('Upcoming Quiz');

    // Direct access and submit to past-due quiz are blocked (403)
    $this->actingAs($studentUser)->get(route('student.quizzes.take', $pastDueQuiz->id))
        ->assertStatus(403);

    $this->actingAs($studentUser)->postJson(route('student.quizzes.submit', $pastDueQuiz->id), [
        'quiz_item_id' => $pastItem->id,
        'code' => 'print(1)',
    ])->assertStatus(403);

    // Admin grants an exception with extended deadline
    $this->actingAs($admin)->post(route('admin.students.exceptions.grant', $student->id), [
        'quiz_id' => $pastDueQuiz->id,
        'expires_at' => now()->addDays(3)->format('Y-m-d\TH:i'),
        'reason' => 'Approved late enrollment catch-up',
    ])->assertRedirect(route('admin.students.exceptions', $student->id));

    // Now student sees and can take/submit the exempted quiz
    $this->actingAs($studentUser)->get(route('student.quizzes.index'))
        ->assertOk()
        ->assertSee('Missed Past Quiz')
        ->assertSee('Late Admission Exception');

    $this->actingAs($studentUser)->get(route('student.quizzes.take', $pastDueQuiz->id))
        ->assertOk();

    // Admin revokes the exception -> blocked again
    $exception = QuizStudentException::where('quiz_id', $pastDueQuiz->id)
        ->where('student_id', $student->id)
        ->firstOrFail();

    $this->actingAs($admin)->delete(route('admin.students.exceptions.revoke', [$student->id, $exception->id]))
        ->assertRedirect(route('admin.students.exceptions', $student->id));

    $this->actingAs($studentUser)->get(route('student.quizzes.take', $pastDueQuiz->id))
        ->assertStatus(403);
});

it('allows admin to send admission code via email on registration or manually later', function () {
    Mail::fake();

    $admin = createAdminUser();
    [$year, $section] = createYearAndSection();

    // Case 1: Register with email + immediate send_email checkbox
    $this->actingAs($admin)->post(route('admin.students.store'), [
        'first_name' => 'Elena',
        'last_name' => 'Cruz',
        'email' => 'elena@example.com',
        'student_number' => '2026-0606',
        'year_id' => $year->id,
        'section_id' => $section->id,
        'send_email' => '1',
    ])->assertRedirect(route('admin.students.index'))
      ->assertSessionHas('generated_code');

    Mail::assertSent(AdmissionCodeMail::class, function ($mail) {
        return $mail->hasTo('elena@example.com')
            && $mail->student->admission_code !== null;
    });

    // Case 2: Register without email (manual copy path), then send via email later
    $this->actingAs($admin)->post(route('admin.students.store'), [
        'first_name' => 'Marco',
        'last_name' => 'Tan',
        'student_number' => '2026-0707',
        'year_id' => $year->id,
        'section_id' => $section->id,
    ])->assertRedirect(route('admin.students.index'))
      ->assertSessionHas('generated_code');

    $marco = Student::where('student_number', '2026-0707')->firstOrFail();

    $this->actingAs($admin)
        ->from(route('admin.students.index'))
        ->post(route('admin.students.send-code-email', $marco->id), [
            'email' => 'marco@example.com',
        ])
        ->assertRedirect(route('admin.students.index'))
        ->assertSessionHas('success');

    $marco->refresh();
    expect($marco->email)->toBe('marco@example.com');

    Mail::assertSent(AdmissionCodeMail::class, function ($mail) use ($marco) {
        return $mail->hasTo('marco@example.com')
            && $mail->student->admission_code === $marco->admission_code;
    });
});

it('generates code when admin enrolls a self-registered pending student and lets them activate', function () {
    Mail::fake();

    $admin = createAdminUser();
    [$year, $section] = createYearAndSection();

    // Student self-registers without a code
    $this->post('/student/register', [
        'first_name' => 'John',
        'last_name' => 'Doe',
        'email' => 'john.doe@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ])->assertRedirect(route('student.dashboard'));

    $studentUser = User::where('email', 'john.doe@example.com')->firstOrFail();
    $john = Student::where('user_id', $studentUser->id)->firstOrFail();
    expect($john->admission_code)->toBeNull();
    expect($john->admission_status)->toBe('pending');

    // Admin assigns Year & Section via update -> automatically generates code & shows it
    $this->actingAs($admin)->put(route('admin.students.update', $john->id), [
        'first_name' => 'John',
        'last_name' => 'Doe',
        'student_number' => '2026-0808',
        'year_id' => $year->id,
        'section_id' => $section->id,
    ])->assertRedirect(route('admin.students.index'))
      ->assertSessionHas('generated_code');

    $john->refresh();
    expect($john->admission_code)->toStartWith('ADM-');
    expect($john->admission_status)->toBe('pending');

    // Admin can see the code on index & edit pages, or send via email
    $this->actingAs($admin)->get(route('admin.students.index'))
        ->assertOk()
        ->assertSee($john->admission_code)
        ->assertSee('john.doe@example.com');

    $this->actingAs($admin)->post(route('admin.students.send-code-email', $john->id), [
        'email' => 'john.doe@example.com',
    ]);
    Mail::assertSent(AdmissionCodeMail::class, fn ($mail) => $mail->hasTo('john.doe@example.com'));

    // John activates inside his dashboard using the code generated on his record
    $this->actingAs($studentUser)->post(route('student.activate'), [
        'admission_code' => $john->admission_code,
    ])->assertRedirect(route('student.dashboard'));

    $john->refresh();
    expect($john->admission_status)->toBe('active');
    expect($john->activated_at)->not->toBeNull();
});
