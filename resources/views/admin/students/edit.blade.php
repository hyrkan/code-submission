@extends('main_layout.master')

@section('content')
<div class="page-breadcrumb d-none d-sm-flex align-items-center mb-3">
    <div class="breadcrumb-title pe-3">{{ __('Students') }}</div>
    <div class="ps-3">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0 p-0">
                <li class="breadcrumb-item"><a href="{{ route('dashboard') }}"><i class="bx bx-home-alt"></i></a></li>
                <li class="breadcrumb-item"><a href="{{ route('admin.students.index') }}">{{ __('All Students') }}</a></li>
                <li class="breadcrumb-item active" aria-current="page">{{ __('Edit Student') }}</li>
            </ol>
        </nav>
    </div>
</div>

<div class="row">
    <div class="col-xl-9 mx-auto">
        @if (session('error'))
            <div class="alert alert-danger border-0 bg-danger alert-dismissible fade show py-2">
                <div class="d-flex align-items-center">
                    <div class="font-35 text-white"><i class="bx bxs-message-square-x"></i></div>
                    <div class="ms-3 text-white">{{ session('error') }}</div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        <div class="card border-top border-0 border-4 border-primary">
            <div class="card-body p-5">
                <div class="card-title d-flex align-items-center justify-content-between">
                    <div class="d-flex align-items-center">
                        <i class="bx bx-edit me-1 font-22 text-primary"></i>
                        <h5 class="mb-0 text-primary">{{ __('Edit Student Enrollment') }}</h5>
                    </div>
                    <span class="badge bg-{{ $student->admission_status === 'active' ? 'success' : ($student->admission_status === 'revoked' ? 'danger' : 'warning text-dark') }} text-uppercase">
                        {{ $student->admission_status }}
                    </span>
                </div>
                <hr>

                <form class="row g-3" method="POST" action="{{ route('admin.students.update', $student->id) }}">
                    @csrf
                    @method('PUT')

                    <div class="col-md-6">
                        <label for="first_name" class="form-label">{{ __('First Name') }} <span class="text-danger">*</span></label>
                        <input type="text" class="form-control @error('first_name') is-invalid @enderror" id="first_name" name="first_name" value="{{ old('first_name', $student->first_name) }}" required>
                        @error('first_name')
                            <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="last_name" class="form-label">{{ __('Last Name') }} <span class="text-danger">*</span></label>
                        <input type="text" class="form-control @error('last_name') is-invalid @enderror" id="last_name" name="last_name" value="{{ old('last_name', $student->last_name) }}" required>
                        @error('last_name')
                            <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="email" class="form-label">{{ __('Email Address') }}</label>
                        @if ($student->user_id !== null)
                            <input type="email" class="form-control" id="email" value="{{ $student->user->email }}" readonly disabled>
                            <div class="form-text">{{ __('Registered student account email.') }}</div>
                        @else
                            <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email" value="{{ old('email', $student->email) }}" placeholder="student@example.com">
                            @error('email')
                                <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                            @enderror
                        @endif
                    </div>

                    <div class="col-md-6">
                        <label for="student_number" class="form-label">{{ __('Student Number') }}</label>
                        <input type="text" class="form-control @error('student_number') is-invalid @enderror" id="student_number" name="student_number" value="{{ old('student_number', $student->student_number) }}">
                        @error('student_number')
                            <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="course" class="form-label">{{ __('Course / Track') }}</label>
                        <input type="text" class="form-control @error('course') is-invalid @enderror" id="course" name="course" value="{{ old('course', $student->course) }}">
                        @error('course')
                            <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="year_id" class="form-label">{{ __('Year') }} <span class="text-danger">*</span></label>
                        <select class="form-select @error('year_id') is-invalid @enderror" id="year_id" name="year_id" required>
                            <option value="">{{ __('Select Year...') }}</option>
                            @foreach ($years as $year)
                                <option value="{{ $year->id }}" {{ old('year_id', $student->year_id) == $year->id ? 'selected' : '' }}>{{ $year->name }}</option>
                            @endforeach
                        </select>
                        @error('year_id')
                            <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="section_id" class="form-label">{{ __('Section') }} <span class="text-danger">*</span></label>
                        <select class="form-select @error('section_id') is-invalid @enderror" id="section_id" name="section_id" required>
                            <option value="">{{ __('Select Section...') }}</option>
                            @foreach ($sections as $section)
                                <option value="{{ $section->id }}" data-year-id="{{ $section->year_id }}" {{ old('section_id', $student->section_id) == $section->id ? 'selected' : '' }}>{{ $section->name }}</option>
                            @endforeach
                        </select>
                        @error('section_id')
                            <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="code_expires_at" class="form-label">{{ __('Admission Code Expiration (optional)') }}</label>
                        <input type="datetime-local" class="form-control @error('code_expires_at') is-invalid @enderror" id="code_expires_at" name="code_expires_at" value="{{ old('code_expires_at', $student->code_expires_at?->format('Y-m-d\TH:i')) }}">
                        @error('code_expires_at')
                            <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                        @enderror
                    </div>

                    <div class="col-md-6 d-flex align-items-end">
                        <div class="form-check form-switch mb-2">
                            <input class="form-check-input" type="checkbox" id="is_late_admission" name="is_late_admission" value="1" {{ old('is_late_admission', $student->is_late_admission) ? 'checked' : '' }}>
                            <label class="form-check-label" for="is_late_admission">
                                <strong>{{ __('Late Admission') }}</strong>
                            </label>
                        </div>
                    </div>

                    @php
                        $editStudentName = trim($student->first_name . ' ' . $student->last_name);
                        $editStudentScope = trim(implode(' - ', array_filter([$student->year?->name, $student->section?->name])));
                    @endphp
                    @if ($student->admission_code)
                        <div class="col-12">
                            <div class="alert alert-light border d-flex flex-wrap align-items-center justify-content-between gap-2 mb-0">
                                <div>
                                    <span class="text-muted small d-block">{{ __('Admission Code') }}</span>
                                    <code class="fs-5 fw-bold text-primary">{{ $student->admission_code }}</code>
                                    @if ($student->activated_at)
                                        <span class="text-muted small ms-2">{{ __('Activated:') }} {{ $student->activated_at->format('M d, Y h:i A') }}</span>
                                    @endif
                                </div>
                                @if (!$student->isActivated() && $student->admission_status !== 'revoked')
                                    <div class="d-flex flex-wrap gap-2">
                                        <button type="button" class="btn btn-sm btn-outline-primary" onclick="copyAdmissionCode('{{ $student->admission_code }}', this, true)">
                                            <i class="bx bx-copy"></i> {{ __('Copy Code') }}
                                        </button>
                                        <button type="button" class="btn btn-sm btn-outline-info" onclick="copyMessengerInvite({{ \Illuminate\Support\Js::from($editStudentName) }}, '{{ $student->admission_code }}', {{ \Illuminate\Support\Js::from($editStudentScope) }}, this, true)">
                                            <i class="bx bx-message-dots"></i> {{ __('Copy for Messenger') }}
                                        </button>
                                        <button type="button" class="btn btn-sm btn-primary" onclick="openSendEmailModal('{{ route('admin.students.send-code-email', $student->id) }}', {{ \Illuminate\Support\Js::from($editStudentName) }}, '{{ $student->admission_code }}', {{ \Illuminate\Support\Js::from($student->getContactEmail() ?? '') }})">
                                            <i class="bx bx-envelope"></i> {{ __('Send via Email') }}
                                        </button>
                                    </div>
                                @endif
                            </div>
                        </div>
                    @elseif (!$student->isActivated() && $student->admission_status !== 'revoked')
                        <div class="col-12">
                            <div class="alert alert-info border-0 bg-light-info mb-0 py-2">
                                <i class="bx bx-info-circle text-primary me-1"></i>
                                {{ __('No admission code yet. Assign a Year and Section and click Save Changes to automatically generate a code you can copy or email.') }}
                            </div>
                        </div>
                    @endif

                    <div class="col-12 mt-4">
                        <button type="submit" class="btn btn-primary px-5">{{ __('Save Changes') }}</button>
                        <a href="{{ route('admin.students.exceptions', $student->id) }}" class="btn btn-outline-warning px-4 ms-2">
                            <i class="bx bx-shield-quarter"></i> {{ __('Quiz Exceptions') }}
                        </a>
                        <a href="{{ route('admin.students.index') }}" class="btn btn-light px-4 ms-2">{{ __('Cancel') }}</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@include('admin.students._code_delivery_tools')

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    var yearSelect = document.getElementById('year_id');
    var sectionSelect = document.getElementById('section_id');
    var allSectionOptions = [];

    for (var i = 0; i < sectionSelect.options.length; i++) {
        if (!sectionSelect.options[i].value) continue;
        allSectionOptions.push({
            value: sectionSelect.options[i].value,
            text: sectionSelect.options[i].text,
            yearId: sectionSelect.options[i].getAttribute('data-year-id')
        });
    }

    function filterSections(preserveVal) {
        var selectedYearId = yearSelect.value;
        var currentVal = preserveVal || sectionSelect.value;

        sectionSelect.innerHTML = '<option value="">Select Section...</option>';
        allSectionOptions.forEach(function (opt) {
            if (selectedYearId && opt.yearId === selectedYearId) {
                var newOpt = document.createElement('option');
                newOpt.value = opt.value;
                newOpt.text = opt.text;
                newOpt.setAttribute('data-year-id', opt.yearId);
                sectionSelect.appendChild(newOpt);
            }
        });

        sectionSelect.value = currentVal;
        if (sectionSelect.value !== currentVal) {
            sectionSelect.value = '';
        }
    }

    yearSelect.addEventListener('change', function () {
        filterSections('');
    });

    filterSections('{{ old("section_id", $student->section_id) }}');
});
</script>
@endpush
