<?php

namespace App\Http\Controllers;

use App\Mail\AdmissionCodeMail;
use App\Models\Quiz;
use App\Models\QuizStudentException;
use App\Models\Section;
use App\Models\Student;
use App\Models\Year;
use App\Services\StudentAnalyticsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AdminStudentController extends Controller
{
    /**
     * Display a listing of all students with year/section/status filters.
     */
    public function index(Request $request)
    {
        $query = Student::with(['user', 'year', 'section']);

        if ($request->filled('year_id')) {
            $query->where('year_id', $request->year_id);
        }

        if ($request->filled('section_id')) {
            $query->where('section_id', $request->section_id);
        }

        if ($request->filled('admission_status')) {
            $query->where('admission_status', $request->admission_status);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('first_name', 'like', "%{$search}%")
                  ->orWhere('last_name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('student_number', 'like', "%{$search}%")
                  ->orWhere('course', 'like', "%{$search}%")
                  ->orWhere('admission_code', 'like', "%{$search}%")
                  ->orWhereHas('user', function ($uq) use ($search) {
                      $uq->where('email', 'like', "%{$search}%");
                  });
            });
        }

        $students = $query->orderByDesc('created_at')->orderBy('last_name')->orderBy('first_name')->paginate(15)->withQueryString();
        $years = Year::active()->orderBy('name')->get();
        $sections = Section::active()->with('year')->orderBy('name')->get();

        return view('admin.students.index', compact('students', 'years', 'sections'));
    }

    /**
     * Show form for admin to register a new student and generate an admission code.
     */
    public function create()
    {
        $years = Year::active()->orderBy('name')->get();
        $sections = Section::active()->with('year')->orderBy('name')->get();

        return view('admin.students.create', compact('years', 'sections'));
    }

    /**
     * Store an admin-registered student with a generated admission code.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'student_number' => ['required', 'string', 'max:255', 'unique:students,student_number'],
            'course' => ['nullable', 'string', 'max:255'],
            'year_id' => ['required', 'exists:years,id'],
            'section_id' => [
                'required',
                Rule::exists('sections', 'id')->where(fn ($q) => $q->where('year_id', $request->year_id)),
            ],
            'is_late_admission' => ['nullable', 'boolean'],
            'code_expires_at' => ['nullable', 'date', 'after:now'],
            'send_email' => ['nullable', 'boolean'],
        ]);

        $admissionCode = $this->generateUniqueAdmissionCode();

        $student = Student::create([
            'user_id' => null,
            'first_name' => $validated['first_name'],
            'last_name' => $validated['last_name'],
            'email' => $validated['email'] ?? null,
            'student_number' => $validated['student_number'],
            'course' => $validated['course'] ?? null,
            'year_id' => $validated['year_id'],
            'section_id' => $validated['section_id'],
            'admission_code' => $admissionCode,
            'admission_status' => 'pending',
            'is_late_admission' => $request->boolean('is_late_admission'),
            'code_expires_at' => $validated['code_expires_at'] ?? null,
            'registered_by' => auth()->id(),
        ]);

        $student->load(['user', 'year', 'section']);
        $fullName = "{$student->first_name} {$student->last_name}";
        $emailError = null;
        $successMessage = "Student {$fullName} registered. Copy the admission code below for Messenger/manual delivery or send it via email.";

        if ($request->boolean('send_email') && $student->getContactEmail()) {
            $emailError = $this->sendAdmissionCodeMail($student, $student->getContactEmail());
            if ($emailError === null) {
                $successMessage = "Student {$fullName} registered and admission code emailed to {$student->getContactEmail()}.";
            }
        }

        return $this->redirectToIndexWithCodeBanner($student, $successMessage, $emailError);
    }

    /**
     * Show form to edit a student's enrollment details.
     */
    public function edit(Student $student)
    {
        $student->load(['user', 'year', 'section']);
        $years = Year::active()->orderBy('name')->get();
        $sections = Section::active()->with('year')->orderBy('name')->get();

        return view('admin.students.edit', compact('student', 'years', 'sections'));
    }

    /**
     * Update a student's enrollment details.
     */
    public function update(Request $request, Student $student)
    {
        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'student_number' => [
                'nullable',
                'string',
                'max:255',
                Rule::unique('students', 'student_number')->ignore($student->id),
            ],
            'course' => ['nullable', 'string', 'max:255'],
            'year_id' => ['required', 'exists:years,id'],
            'section_id' => [
                'required',
                Rule::exists('sections', 'id')->where(fn ($q) => $q->where('year_id', $request->year_id)),
            ],
            'is_late_admission' => ['nullable', 'boolean'],
            'code_expires_at' => ['nullable', 'date'],
        ]);

        $shouldGenerateCode = !$student->isActivated()
            && $student->admission_status !== 'revoked'
            && empty($student->admission_code);

        $updateData = [
            'first_name' => $validated['first_name'],
            'last_name' => $validated['last_name'],
            'student_number' => $validated['student_number'] ?? $student->student_number,
            'course' => $validated['course'] ?? null,
            'year_id' => $validated['year_id'],
            'section_id' => $validated['section_id'],
            'is_late_admission' => $request->boolean('is_late_admission'),
            'code_expires_at' => $validated['code_expires_at'] ?? null,
        ];

        if ($student->user_id === null && array_key_exists('email', $validated)) {
            $updateData['email'] = $validated['email'];
        }

        if ($shouldGenerateCode) {
            $updateData['admission_code'] = $this->generateUniqueAdmissionCode();
            $updateData['admission_status'] = 'pending';
        }

        $student->update($updateData);

        if ($student->user) {
            $student->user->update([
                'name' => $validated['first_name'] . ' ' . $validated['last_name'],
            ]);
        }

        if ($shouldGenerateCode) {
            $student->load(['user', 'year', 'section']);
            return $this->redirectToIndexWithCodeBanner(
                $student,
                "Enrollment updated and admission code generated for {$student->first_name} {$student->last_name}."
            );
        }

        return redirect()
            ->route('admin.students.index')
            ->with('success', 'Student enrollment updated successfully.');
    }

    /**
     * Generate or regenerate an admission code for an unactivated student.
     */
    public function regenerateCode(Student $student)
    {
        if ($student->isActivated()) {
            return redirect()->back()->with('error', 'This student account is already activated.');
        }

        if ($student->admission_status === 'revoked') {
            return redirect()->back()->with('error', 'Restore this student admission before generating a code.');
        }

        if (!$student->year_id || !$student->section_id) {
            return redirect()
                ->route('admin.students.edit', $student->id)
                ->with('error', "Assign a Year and Section first to generate an admission code for {$student->first_name} {$student->last_name}.");
        }

        $admissionCode = $this->generateUniqueAdmissionCode();

        $student->update([
            'admission_code' => $admissionCode,
            'admission_status' => 'pending',
        ]);

        $student->load(['user', 'year', 'section']);

        return $this->redirectToIndexWithCodeBanner(
            $student,
            "Generated a new admission code for {$student->first_name} {$student->last_name}."
        );
    }

    /**
     * Send the student's pending admission code to an email address.
     */
    public function sendCodeEmail(Request $request, Student $student)
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255'],
        ]);

        if ($student->isActivated()) {
            return redirect()->back()->with('error', 'This student account is already activated.');
        }

        if ($student->admission_status === 'revoked') {
            return redirect()->back()->with('error', 'Cannot send an admission code for a revoked student.');
        }

        if (!$student->admission_code) {
            return redirect()->back()->with('error', 'Generate an admission code first before sending by email.');
        }

        if ($student->user_id === null && empty($student->email)) {
            $student->update(['email' => $validated['email']]);
        }

        $student->load(['user', 'year', 'section']);
        $error = $this->sendAdmissionCodeMail($student, $validated['email']);

        if ($error !== null) {
            return redirect()->back()->with('error', $error);
        }

        return redirect()->back()->with(
            'success',
            "Admission code ({$student->admission_code}) sent via email to {$validated['email']}."
        );
    }

    /**
     * Revoke or restore a student's admission status.
     */
    public function toggleRevoke(Student $student)
    {
        if ($student->admission_status === 'revoked') {
            $newStatus = ($student->user_id && $student->activated_at) ? 'active' : 'pending';
            $student->update(['admission_status' => $newStatus]);
            $msg = 'Student admission restored.';
        } else {
            $student->update(['admission_status' => 'revoked']);
            $msg = 'Student admission revoked.';
        }

        return redirect()->back()->with('success', $msg);
    }

    /**
     * Display and manage late-admission quiz exceptions for a student.
     */
    public function exceptions(Student $student)
    {
        $student->load(['user', 'year', 'section']);

        $existingExceptions = QuizStudentException::with('grantedBy')
            ->where('student_id', $student->id)
            ->get()
            ->keyBy('quiz_id');

        $applicableQuizzes = Quiz::with(['year', 'section'])
            ->where('is_published', true)
            ->where(function ($q) {
                $q->where('is_archived', false)->orWhereNull('is_archived');
            })
            ->where(function ($q) use ($student) {
                $q->whereNull('year_id')->orWhere('year_id', $student->year_id);
            })
            ->where(function ($q) use ($student) {
                $q->whereNull('section_id')->orWhere('section_id', $student->section_id);
            })
            ->orderByDesc('scheduled_at')
            ->get()
            ->filter(fn (Quiz $quiz) => $student->wasDueBeforeAdmission($quiz) || $existingExceptions->has($quiz->id));

        return view('admin.students.exceptions', compact('student', 'applicableQuizzes', 'existingExceptions'));
    }

    /**
     * Grant or update a late-admission quiz exception for a student.
     */
    public function grantException(Request $request, Student $student)
    {
        $validated = $request->validate([
            'quiz_id' => ['required', 'exists:quizzes,id'],
            'expires_at' => ['nullable', 'date', 'after:now'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        QuizStudentException::updateOrCreate(
            [
                'quiz_id' => $validated['quiz_id'],
                'student_id' => $student->id,
            ],
            [
                'granted_by' => auth()->id(),
                'expires_at' => $validated['expires_at'] ?? null,
                'reason' => $validated['reason'] ?? null,
            ]
        );

        return redirect()
            ->route('admin.students.exceptions', $student->id)
            ->with('success', 'Quiz access exception granted.');
    }

    /**
     * Revoke a late-admission quiz exception for a student.
     */
    public function revokeException(Student $student, QuizStudentException $exception)
    {
        abort_if($exception->student_id !== $student->id, 404);

        $exception->delete();

        return redirect()
            ->route('admin.students.exceptions', $student->id)
            ->with('success', 'Quiz access exception revoked.');
    }

    /**
     * Display analytics for an individual student.
     */
    public function analytics(Student $student, StudentAnalyticsService $analyticsService)
    {
        $student->load(['user', 'year', 'section']);
        $analytics = $analyticsService->build($student);

        return view('admin.students.analytics', array_merge(
            ['student' => $student],
            $analytics
        ));
    }

    /**
     * Get sections filtered by year (for AJAX).
     */
    public function getSections(Request $request)
    {
        $query = Section::active()->orderBy('name');

        if ($request->filled('year_id')) {
            $query->where('year_id', $request->year_id);
        }

        return response()->json($query->get(['id', 'name', 'year_id']));
    }

    /**
     * Generate a unique human-readable admission code (ADM-XXXX-XXXX).
     */
    protected function generateUniqueAdmissionCode(): string
    {
        $alphabet = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';

        do {
            $part1 = '';
            $part2 = '';
            for ($i = 0; $i < 4; $i++) {
                $part1 .= $alphabet[random_int(0, strlen($alphabet) - 1)];
                $part2 .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
            $code = "ADM-{$part1}-{$part2}";
        } while (Student::where('admission_code', $code)->exists());

        return $code;
    }

    /**
     * Send the admission code email and return an error message on failure, or null on success.
     */
    protected function sendAdmissionCodeMail(Student $student, string $recipientEmail): ?string
    {
        try {
            Mail::to($recipientEmail)->send(new AdmissionCodeMail($student));
            return null;
        } catch (\Throwable $e) {
            report($e);
            return "Could not send email to {$recipientEmail}: {$e->getMessage()} (You can still copy the code manually.)";
        }
    }

    /**
     * Redirect to the student index with generated-code banner data for copy or email delivery.
     */
    protected function redirectToIndexWithCodeBanner(Student $student, string $successMessage, ?string $emailError = null)
    {
        $scope = trim(implode(' - ', array_filter([
            $student->year?->name,
            $student->section?->name,
        ])));

        $redirect = redirect()
            ->route('admin.students.index')
            ->with('success', $successMessage)
            ->with('generated_code', $student->admission_code)
            ->with('generated_student_id', $student->id)
            ->with('generated_student_name', "{$student->first_name} {$student->last_name}")
            ->with('generated_student_email', $student->getContactEmail())
            ->with('generated_student_scope', $scope);

        if ($emailError !== null) {
            $redirect->with('error', $emailError);
        }

        return $redirect;
    }
}
