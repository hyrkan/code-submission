@extends('main_layout.master')

@section('content')
@if (session('error'))
    <div class="alert alert-danger border-0 bg-danger alert-dismissible fade show py-2 mb-3">
        <div class="d-flex align-items-center">
            <div class="font-35 text-white"><i class="bx bxs-message-square-x"></i></div>
            <div class="ms-3">
                <h6 class="mb-0 text-white">{{ __('Error') }}</h6>
                <div class="text-white">{{ session('error') }}</div>
            </div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

@if (session('success'))
    <div class="alert alert-success border-0 bg-success alert-dismissible fade show py-2 mb-3">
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

@if (session('status'))
    <div class="alert alert-info border-0 bg-info alert-dismissible fade show py-2 mb-3">
        <div class="d-flex align-items-center">
            <div class="font-35 text-white"><i class="bx bx-info-circle"></i></div>
            <div class="ms-3">
                <h6 class="mb-0 text-white">{{ __('Notice') }}</h6>
                <div class="text-white">{{ session('status') }}</div>
            </div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

@if (!$isActivated)
    <div class="row justify-content-center my-4">
        <div class="col-lg-7">
            <div class="card border-top border-0 border-4 border-warning shadow-sm">
                <div class="card-body p-4 p-md-5">
                    <div class="d-flex align-items-center mb-3">
                        <div class="widgets-icons-2 rounded-circle bg-light-warning text-warning me-3">
                            <i class="bx bx-key"></i>
                        </div>
                        <div>
                            <h5 class="mb-1">{{ __('Activate Your Student Admission') }}</h5>
                            <p class="text-muted mb-0 small">
                                {{ __('Your account is registered, but your enrollment is not active yet. Enter the admission code provided by your administrator to unlock your year, section, and quizzes.') }}
                            </p>
                        </div>
                    </div>

                    <hr>

                    <form method="POST" action="{{ route('student.activate') }}" class="row g-3">
                        @csrf
                        <div class="col-12">
                            <label for="admission_code" class="form-label">{{ __('Admission Code') }} <span class="text-danger">*</span></label>
                            <input
                                type="text"
                                class="form-control form-control-lg text-uppercase @error('admission_code') is-invalid @enderror"
                                id="admission_code"
                                name="admission_code"
                                value="{{ old('admission_code') }}"
                                required
                                autofocus
                                placeholder="ADM-XXXX-XXXX"
                            >
                            @error('admission_code')
                                <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                            @enderror
                        </div>
                        <div class="col-12">
                            <button type="submit" class="btn btn-primary px-4">
                                <i class="bx bx-check-shield"></i> {{ __('Activate Account') }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@else
    @include('student.dashboard._analytics')
@endif
@endsection
