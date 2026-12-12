@extends('main_layout.master')

@section('content')
<div class="page-breadcrumb d-none d-sm-flex align-items-center mb-3">
    <div class="breadcrumb-title pe-3">{{ __('Students') }}</div>
    <div class="ps-3">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0 p-0">
                <li class="breadcrumb-item"><a href="{{ route('dashboard') }}"><i class="bx bx-home-alt"></i></a></li>
                <li class="breadcrumb-item"><a href="{{ route('admin.students.index') }}">{{ __('All Students') }}</a></li>
                <li class="breadcrumb-item active" aria-current="page">{{ __('Register Student') }}</li>
            </ol>
        </nav>
    </div>
</div>

<div class="row">
    <div class="col-xl-9 mx-auto">
        <div class="card border-top border-0 border-4 border-primary">
            <div class="card-body p-5">
                <div class="card-title d-flex align-items-center">
                    <div><i class="bx bxs-user-plus me-1 font-22 text-primary"></i></div>
                    <h5 class="mb-0 text-primary">{{ __('Register Student & Generate Admission Code') }}</h5>
                </div>
                <p class="text-muted small mb-0">
                    {{ __('Pre-register a student into a year and section. A unique single-use admission code will be generated for the student to activate their account during sign-up or from their dashboard.') }}
                </p>
                <hr>

                <form class="row g-3" method="POST" action="{{ route('admin.students.store') }}">
                    @csrf

                    <div class="col-md-6">
                        <label for="first_name" class="form-label">{{ __('First Name') }} <span class="text-danger">*</span></label>
                        <input type="text" class="form-control @error('first_name') is-invalid @enderror" id="first_name" name="first_name" value="{{ old('first_name') }}" required placeholder="John">
                        @error('first_name')
                            <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="last_name" class="form-label">{{ __('Last Name') }} <span class="text-danger">*</span></label>
                        <input type="text" class="form-control @error('last_name') is-invalid @enderror" id="last_name" name="last_name" value="{{ old('last_name') }}" required placeholder="Doe">
                        @error('last_name')
                            <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="email" class="form-label">{{ __('Email Address (optional)') }}</label>
                        <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email" value="{{ old('email') }}" placeholder="student@example.com">
                        <div class="form-text">{{ __('Needed only if you choose to send the code via email.') }}</div>
                        @error('email')
                            <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="student_number" class="form-label">{{ __('Student Number') }} <span class="text-danger">*</span></label>
                        <input type="text" class="form-control @error('student_number') is-invalid @enderror" id="student_number" name="student_number" value="{{ old('student_number') }}" required placeholder="2026-0001">
                        @error('student_number')
                            <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="course" class="form-label">{{ __('Course / Track') }}</label>
                        <input type="text" class="form-control @error('course') is-invalid @enderror" id="course" name="course" value="{{ old('course', 'BS Information Technology') }}" placeholder="BS Information Technology">
                        @error('course')
                            <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="year_id" class="form-label">{{ __('Year') }} <span class="text-danger">*</span></label>
                        <select class="form-select @error('year_id') is-invalid @enderror" id="year_id" name="year_id" required>
                            <option value="">{{ __('Select Year...') }}</option>
                            @foreach ($years as $year)
                                <option value="{{ $year->id }}" {{ old('year_id') == $year->id ? 'selected' : '' }}>{{ $year->name }}</option>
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
                                <option value="{{ $section->id }}" data-year-id="{{ $section->year_id }}" {{ old('section_id') == $section->id ? 'selected' : '' }}>{{ $section->name }}</option>
                            @endforeach
                        </select>
                        @error('section_id')
                            <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="code_expires_at" class="form-label">{{ __('Admission Code Expiration (optional)') }}</label>
                        <input type="datetime-local" class="form-control @error('code_expires_at') is-invalid @enderror" id="code_expires_at" name="code_expires_at" value="{{ old('code_expires_at') }}">
                        @error('code_expires_at')
                            <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                        @enderror
                    </div>

                    <div class="col-md-6 d-flex align-items-end">
                        <div class="form-check form-switch mb-2">
                            <input class="form-check-input" type="checkbox" id="is_late_admission" name="is_late_admission" value="1" {{ old('is_late_admission') ? 'checked' : '' }}>
                            <label class="form-check-label" for="is_late_admission">
                                <strong>{{ __('Mark as Late Admission') }}</strong>
                                <span class="d-block text-muted small">{{ __('Quizzes already due before activation stay hidden unless an exception is granted.') }}</span>
                            </label>
                        </div>
                    </div>

                    <div class="col-12">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" id="send_email" name="send_email" value="1" {{ old('send_email') ? 'checked' : '' }}>
                            <label class="form-check-label" for="send_email">
                                <strong>{{ __('Send generated admission code via email immediately') }}</strong>
                                <span class="d-block text-muted small">{{ __('Requires an email address above. Otherwise you can copy the code for Messenger/manual delivery or send it via email later.') }}</span>
                            </label>
                        </div>
                    </div>

                    <div class="col-12 mt-4">
                        <button type="submit" class="btn btn-primary px-5">
                            <i class="bx bx-key"></i> {{ __('Register & Generate Code') }}
                        </button>
                        <a href="{{ route('admin.students.index') }}" class="btn btn-light px-5 ms-2">{{ __('Cancel') }}</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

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

    filterSections('{{ old("section_id") }}');
});
</script>
@endpush
