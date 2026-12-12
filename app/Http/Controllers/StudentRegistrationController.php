<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class StudentRegistrationController extends Controller
{
    /**
     * Display the student registration view.
     */
    public function create(): View
    {
        return view('student.auth.register');
    }

    /**
     * Handle an incoming student registration request (with optional immediate code activation).
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:' . User::class],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'admission_code' => ['nullable', 'string', 'max:32'],
        ]);

        $rawCode = $request->input('admission_code');
        $hasCode = is_string($rawCode) && trim($rawCode) !== '';

        $user = DB::transaction(function () use ($request, $rawCode, $hasCode) {
            if ($hasCode) {
                $enrolledStudent = $this->lockValidPendingCode($rawCode);

                $user = User::create([
                    'name' => $enrolledStudent->first_name . ' ' . $enrolledStudent->last_name,
                    'email' => $request->email,
                    'password' => Hash::make($request->password),
                ]);

                $enrolledStudent->update([
                    'user_id' => $user->id,
                    'email' => $enrolledStudent->email ?: $request->email,
                    'admission_status' => 'active',
                    'activated_at' => now(),
                ]);

                return $user;
            }

            $user = User::create([
                'name' => $request->first_name . ' ' . $request->last_name,
                'email' => $request->email,
                'password' => Hash::make($request->password),
            ]);

            Student::create([
                'user_id' => $user->id,
                'first_name' => $request->first_name,
                'last_name' => $request->last_name,
                'email' => $request->email,
                'admission_status' => 'pending',
                'activated_at' => null,
            ]);

            return $user;
        });

        event(new Registered($user));

        Auth::login($user);

        $flashKey = $hasCode ? 'success' : 'status';
        $flashMsg = $hasCode
            ? 'Your account has been registered and your admission is now active.'
            : 'Account created! Enter your admission code below to activate your enrollment.';

        return redirect(route('student.dashboard', absolute: false))->with($flashKey, $flashMsg);
    }

    /**
     * Activate an existing unactivated student account from inside the student dashboard.
     *
     * @throws ValidationException
     */
    public function activate(Request $request): RedirectResponse
    {
        $request->validate([
            'admission_code' => ['required', 'string', 'max:32'],
        ]);

        $user = $request->user();
        $currentStudent = $user->student;

        if ($currentStudent && $currentStudent->isActivated()) {
            return redirect()->route('student.dashboard')
                ->with('success', 'Your admission is already active.');
        }

        $enrolledStudent = DB::transaction(function () use ($request, $user, $currentStudent) {
            $enrolledStudent = $this->lockValidPendingCode($request->input('admission_code'), $user->id);

            $enrolledStudent->update([
                'user_id' => $user->id,
                'email' => $enrolledStudent->email ?: $user->email,
                'admission_status' => 'active',
                'activated_at' => now(),
            ]);

            $user->update([
                'name' => $enrolledStudent->first_name . ' ' . $enrolledStudent->last_name,
            ]);

            if ($currentStudent && $currentStudent->id !== $enrolledStudent->id && $currentStudent->submissions()->doesntExist()) {
                $currentStudent->delete();
            }

            $user->unsetRelation('student');

            return $enrolledStudent;
        });

        $enrolledStudent->load(['year', 'section']);
        $scope = trim(($enrolledStudent->year->name ?? '') . ' ' . ($enrolledStudent->section->name ?? ''));

        return redirect()->route('student.dashboard')
            ->with('success', 'Admission activated!' . ($scope ? " You are enrolled in {$scope}." : ''));
    }

    /**
     * Lock and validate a pending, unexpired admission code.
     *
     * @throws ValidationException
     */
    protected function lockValidPendingCode(string $rawCode, ?int $activatingUserId = null): Student
    {
        $code = $this->normalizeCode($rawCode);

        $student = Student::where('admission_code', $code)
            ->lockForUpdate()
            ->first();

        if (!$student) {
            throw ValidationException::withMessages([
                'admission_code' => 'Invalid admission code. Please check the code provided by your administrator.',
            ]);
        }

        if ($student->admission_status === 'revoked') {
            throw ValidationException::withMessages([
                'admission_code' => 'This admission code has been revoked. Please contact an administrator.',
            ]);
        }

        $isClaimableOwner = $student->user_id === null
            || ($activatingUserId !== null && (int) $student->user_id === $activatingUserId);

        if ($student->admission_status !== 'pending' || !$isClaimableOwner) {
            throw ValidationException::withMessages([
                'admission_code' => 'This admission code has already been used.',
            ]);
        }

        if ($student->isCodeExpired()) {
            throw ValidationException::withMessages([
                'admission_code' => 'This admission code has expired. Please request a new code from an administrator.',
            ]);
        }

        return $student;
    }

    protected function normalizeCode(string $rawCode): string
    {
        $cleaned = strtoupper(preg_replace('/\s+/', '', trim($rawCode)));

        if (preg_match('/^ADM([A-Z0-9]{4})([A-Z0-9]{4})$/', $cleaned, $matches)) {
            return "ADM-{$matches[1]}-{$matches[2]}";
        }

        return $cleaned;
    }
}
