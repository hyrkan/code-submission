@extends('main_layout.master')

@section('content')
<div class="page-breadcrumb d-none d-sm-flex align-items-center mb-3">
    <div class="breadcrumb-title pe-3">{{ __('Students') }}</div>
    <div class="ps-3">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0 p-0">
                <li class="breadcrumb-item"><a href="{{ route('dashboard') }}"><i class="bx bx-home-alt"></i></a></li>
                <li class="breadcrumb-item"><a href="{{ route('admin.students.index') }}">{{ __('All Students') }}</a></li>
                <li class="breadcrumb-item active" aria-current="page">{{ __('Late Admission Quiz Exceptions') }}</li>
            </ol>
        </nav>
    </div>
    <div class="ms-auto">
        <a href="{{ route('admin.students.index') }}" class="btn btn-light px-4"><i class="bx bx-arrow-back"></i> {{ __('Back to Students') }}</a>
    </div>
</div>

@if (session('success'))
    <div class="alert alert-success border-0 bg-success alert-dismissible fade show py-2">
        <div class="d-flex align-items-center">
            <div class="font-35 text-white"><i class="bx bxs-check-circle"></i></div>
            <div class="ms-3">
                <h6 class="mb-0 text-white">{{ __('Success') }}</h6>
                <div class="text-white">{{ session('success') }}</div>
            </div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

<div class="card border-top border-0 border-4 border-primary mb-4">
    <div class="card-body">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div>
                <h5 class="mb-1">{{ $student->first_name }} {{ $student->last_name }}</h5>
                <div class="d-flex flex-wrap gap-2 align-items-center">
                    <span class="badge bg-dark text-white">{{ $student->student_number ?? 'No Student #' }}</span>
                    <span class="text-muted">{{ $student->year->name ?? 'No Year' }} &middot; {{ $student->section->name ?? 'No Section' }}</span>
                    @if ($student->is_late_admission)
                        <span class="badge bg-warning text-dark">Late Admission</span>
                    @endif
                </div>
            </div>
            <div class="text-end">
                <small class="text-muted d-block">{{ __('Activated At') }}</small>
                <strong>{{ $student->activated_at ? $student->activated_at->format('M d, Y h:i A') : __('Not activated yet') }}</strong>
            </div>
        </div>
    </div>
</div>

<div class="card radius-10">
    <div class="card-body">
        <h6 class="mb-1">{{ __('Pre-Admission Quizzes (Due Before Activation)') }}</h6>
        <p class="text-muted small mb-3">
            {{ __('By default, late-admitted students cannot view or take quizzes whose due date passed before they activated their account. Grant an exception below to allow access to a specific quiz.') }}
        </p>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>{{ __('Quiz') }}</th>
                        <th>{{ __('Scope') }}</th>
                        <th>{{ __('Original Due Date') }}</th>
                        <th>{{ __('Status') }}</th>
                        <th>{{ __('Exception Deadline / Reason') }}</th>
                        <th>{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($applicableQuizzes as $quiz)
                        @php
                            $exception = $existingExceptions->get($quiz->id);
                        @endphp
                        <tr>
                            <td>
                                <strong>{{ $quiz->name }}</strong>
                                <span class="badge bg-dark text-white ms-1">{{ strtoupper($quiz->language) }}</span>
                            </td>
                            <td>{{ $quiz->year->name ?? 'All Years' }} / {{ $quiz->section->name ?? 'All Sections' }}</td>
                            <td>{{ $quiz->scheduled_at?->format('M d, Y h:i A') ?? 'N/A' }}</td>
                            <td>
                                @if ($exception)
                                    @if ($exception->isExpired())
                                        <span class="badge bg-secondary text-white">{{ __('Exception Expired') }}</span>
                                    @else
                                        <span class="badge bg-success text-white">{{ __('Exception Granted') }}</span>
                                    @endif
                                @else
                                    <span class="badge bg-danger text-white">{{ __('Blocked (Late)') }}</span>
                                @endif
                            </td>
                            <td>
                                @if ($exception)
                                    <div class="small">
                                        <div><strong>{{ __('Extended Due:') }}</strong> {{ $exception->expires_at ? $exception->expires_at->format('M d, Y h:i A') : __('No deadline') }}</div>
                                        @if ($exception->reason)
                                            <div class="text-muted">{{ $exception->reason }}</div>
                                        @endif
                                    </div>
                                @else
                                    <span class="text-muted small">—</span>
                                @endif
                            </td>
                            <td>
                                <div class="d-flex flex-wrap gap-2 align-items-center">
                                    <form method="POST" action="{{ route('admin.students.exceptions.grant', $student->id) }}" class="d-flex flex-wrap gap-2 align-items-center">
                                        @csrf
                                        <input type="hidden" name="quiz_id" value="{{ $quiz->id }}">
                                        <input type="datetime-local" name="expires_at" class="form-control form-control-sm" style="width: 195px;" value="{{ $exception?->expires_at?->format('Y-m-d\TH:i') }}" title="Optional extended due date">
                                        <input type="text" name="reason" class="form-control form-control-sm" style="width: 150px;" value="{{ $exception?->reason }}" placeholder="Reason (optional)">
                                        <button type="submit" class="btn btn-sm btn-outline-success">
                                            <i class="bx bx-check"></i> {{ $exception ? __('Update') : __('Allow') }}
                                        </button>
                                    </form>

                                    @if ($exception)
                                        <form method="POST" action="{{ route('admin.students.exceptions.revoke', [$student->id, $exception->id]) }}" onsubmit="return confirm('Revoke this quiz exception?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger">
                                                <i class="bx bx-x"></i> {{ __('Revoke') }}
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted">
                                {{ __('No pre-admission overdue quizzes found for this student.') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
