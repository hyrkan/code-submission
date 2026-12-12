<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Quiz;
use App\Models\QuizStudentException;

class Student extends Model
{
    protected $fillable = [
        'user_id',
        'first_name',
        'last_name',
        'email',
        'student_number',
        'course',
        'year_id',
        'section_id',
        'admission_code',
        'admission_status',
        'is_late_admission',
        'activated_at',
        'code_expires_at',
        'registered_by',
    ];

    protected $casts = [
        'is_late_admission' => 'boolean',
        'activated_at' => 'datetime',
        'code_expires_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function year()
    {
        return $this->belongsTo(Year::class);
    }

    public function section()
    {
        return $this->belongsTo(Section::class);
    }

    public function registeredBy()
    {
        return $this->belongsTo(User::class, 'registered_by');
    }

    public function submissions()
    {
        return $this->hasMany(QuizSubmission::class);
    }

    public function quizExceptions()
    {
        return $this->hasMany(QuizStudentException::class);
    }

    public function isActivated(): bool
    {
        return $this->admission_status === 'active';
    }

    public function isCodeExpired(): bool
    {
        return $this->code_expires_at !== null && $this->code_expires_at->isPast();
    }

    public function getContactEmail(): ?string
    {
        return $this->user?->email ?? $this->email;
    }

    /**
     * Check whether a published quiz matches this student's year/section and admission timing.
     */
    public function canAccessQuiz(Quiz $quiz, ?QuizStudentException $exception = null): bool
    {
        if (!$this->isActivated()) {
            return false;
        }

        if ($quiz->year_id && $quiz->year_id !== $this->year_id) {
            return false;
        }

        if ($quiz->section_id && $quiz->section_id !== $this->section_id) {
            return false;
        }

        if (!$this->wasDueBeforeAdmission($quiz)) {
            return true;
        }

        $exception ??= $this->quizExceptions()->where('quiz_id', $quiz->id)->first();

        return $exception !== null && !$exception->isExpired();
    }

    /**
     * Determine whether a quiz's scheduled due date had already passed before this student activated.
     */
    public function wasDueBeforeAdmission(Quiz $quiz): bool
    {
        if (!$quiz->scheduled_at) {
            return false;
        }

        $admittedAt = $this->activated_at ?? $this->created_at;

        return $admittedAt !== null && $quiz->scheduled_at->lt($admittedAt);
    }
}
