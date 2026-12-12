@extends('main_layout.master')

@section('content')
<div class="page-breadcrumb d-none d-sm-flex align-items-center mb-3">
    <div class="breadcrumb-title pe-3">{{ __('Students') }}</div>
    <div class="ps-3">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0 p-0">
                <li class="breadcrumb-item"><a href="{{ route('dashboard') }}"><i class="bx bx-home-alt"></i></a></li>
                <li class="breadcrumb-item active" aria-current="page">{{ __('All Students') }}</li>
            </ol>
        </nav>
    </div>
    <div class="ms-auto">
        <a href="{{ route('admin.students.create') }}" class="btn btn-primary radius-30 px-4">
            <i class="bx bx-plus"></i> {{ __('Register Student') }}
        </a>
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

@if (session('error'))
    <div class="alert alert-danger border-0 bg-danger alert-dismissible fade show py-2">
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

@if (session('generated_code'))
    @php
        $bannerName = session('generated_student_name', 'Student');
        $bannerCode = session('generated_code');
        $bannerScope = session('generated_student_scope', '');
        $bannerEmail = session('generated_student_email', '');
        $bannerStudentId = session('generated_student_id');
    @endphp
    <div class="alert alert-info border-0 bg-light-info alert-dismissible fade show py-3">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div>
                <h6 class="mb-1 text-dark">
                    <i class="bx bx-key text-primary"></i>
                    {{ __('Admission Code for') }} {{ $bannerName }}
                </h6>
                <code class="fs-5 fw-bold text-primary" id="generatedCodeText">{{ $bannerCode }}</code>
                @if ($bannerScope)
                    <span class="badge bg-light text-dark border ms-2">{{ $bannerScope }}</span>
                @endif
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2 me-4">
                <button type="button" class="btn btn-sm btn-outline-primary" onclick="copyAdmissionCode('{{ $bannerCode }}', this, true)">
                    <i class="bx bx-copy"></i> {{ __('Copy Code') }}
                </button>
                <button type="button" class="btn btn-sm btn-outline-info" onclick="copyMessengerInvite({{ \Illuminate\Support\Js::from($bannerName) }}, '{{ $bannerCode }}', {{ \Illuminate\Support\Js::from($bannerScope) }}, this, true)">
                    <i class="bx bx-message-dots"></i> {{ __('Copy for Messenger') }}
                </button>
                @if ($bannerStudentId)
                    <button type="button" class="btn btn-sm btn-primary" onclick="openSendEmailModal('{{ route('admin.students.send-code-email', $bannerStudentId) }}', {{ \Illuminate\Support\Js::from($bannerName) }}, '{{ $bannerCode }}', {{ \Illuminate\Support\Js::from($bannerEmail) }})">
                        <i class="bx bx-envelope"></i> {{ __('Send via Email') }}
                    </button>
                @endif
            </div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

<div class="card radius-10">
    <div class="card-body">
        <!-- Filter Bar -->
        <form method="GET" action="{{ route('admin.students.index') }}" class="row g-3 mb-4 align-items-end" id="filterForm">
            <div class="col-md-3">
                <label for="search" class="form-label">{{ __('Search') }}</label>
                <input type="text" class="form-control" id="search" name="search" value="{{ request('search') }}" placeholder="Name, student #, code...">
            </div>
            <div class="col-md-2">
                <label for="year_id" class="form-label">{{ __('Year') }}</label>
                <select class="form-select" id="year_id" name="year_id">
                    <option value="">{{ __('All Years') }}</option>
                    @foreach ($years as $year)
                        <option value="{{ $year->id }}" {{ request('year_id') == $year->id ? 'selected' : '' }}>{{ $year->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label for="section_id" class="form-label">{{ __('Section') }}</label>
                <select class="form-select" id="section_id" name="section_id">
                    <option value="">{{ __('All Sections') }}</option>
                    @foreach ($sections as $section)
                        <option value="{{ $section->id }}" data-year-id="{{ $section->year_id }}" {{ request('section_id') == $section->id ? 'selected' : '' }}>{{ $section->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label for="admission_status" class="form-label">{{ __('Status') }}</label>
                <select class="form-select" id="admission_status" name="admission_status">
                    <option value="">{{ __('All Statuses') }}</option>
                    <option value="pending" {{ request('admission_status') === 'pending' ? 'selected' : '' }}>{{ __('Pending') }}</option>
                    <option value="active" {{ request('admission_status') === 'active' ? 'selected' : '' }}>{{ __('Active') }}</option>
                    <option value="revoked" {{ request('admission_status') === 'revoked' ? 'selected' : '' }}>{{ __('Revoked') }}</option>
                </select>
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-primary me-1"><i class="bx bx-search"></i> {{ __('Filter') }}</button>
                <a href="{{ route('admin.students.index') }}" class="btn btn-light" title="Reset Filters"><i class="bx bx-reset m-0"></i></a>
            </div>
        </form>

        <!-- Summary -->
        <div class="d-flex align-items-center mb-3">
            <span class="badge bg-primary text-white">{{ $students->total() }} {{ __('students found') }}</span>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>{{ __('Student Number') }}</th>
                        <th>{{ __('Name') }}</th>
                        <th>{{ __('Email') }}</th>
                        <th>{{ __('Year / Section') }}</th>
                        <th>{{ __('Admission Code') }}</th>
                        <th>{{ __('Status') }}</th>
                        <th>{{ __('Activated') }}</th>
                        <th>{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($students as $student)
                        <tr>
                            <td>{{ ($students->currentPage() - 1) * $students->perPage() + $loop->iteration }}</td>
                            <td>
                                <span class="badge bg-dark text-white">{{ $student->student_number ?? 'N/A' }}</span>
                                @if ($student->is_late_admission)
                                    <span class="badge bg-warning text-dark d-block mt-1">Late Admission</span>
                                @endif
                            </td>
                            <td>
                                <strong>{{ $student->first_name }} {{ $student->last_name }}</strong>
                                @if ($student->course)
                                    <div class="small text-muted">{{ $student->course }}</div>
                                @endif
                            </td>
                            <td>{{ $student->getContactEmail() ?? 'Not provided yet' }}</td>
                            <td>
                                {{ $student->year->name ?? 'N/A' }}
                                <div class="small text-muted">{{ $student->section->name ?? 'N/A' }}</div>
                            </td>
                            <td>
                                @php
                                    $rowName = trim($student->first_name . ' ' . $student->last_name);
                                    $rowScope = trim(implode(' - ', array_filter([$student->year?->name, $student->section?->name])));
                                    $rowEmail = $student->getContactEmail() ?? '';
                                @endphp
                                @if ($student->admission_code)
                                    <div class="d-flex align-items-center gap-1 flex-wrap">
                                        <code class="fw-bold me-1">{{ $student->admission_code }}</code>
                                        @if ($student->admission_status === 'pending')
                                            <button type="button" class="btn btn-sm btn-outline-primary" title="Copy Code" onclick="copyAdmissionCode('{{ $student->admission_code }}', this)">
                                                <i class="bx bx-copy m-0"></i>
                                            </button>
                                            <button type="button" class="btn btn-sm btn-outline-info" title="Copy Message for Messenger" onclick="copyMessengerInvite({{ \Illuminate\Support\Js::from($rowName) }}, '{{ $student->admission_code }}', {{ \Illuminate\Support\Js::from($rowScope) }}, this)">
                                                <i class="bx bx-message-dots m-0"></i>
                                            </button>
                                            <button type="button" class="btn btn-sm btn-outline-success" title="Send Code via Email" onclick="openSendEmailModal('{{ route('admin.students.send-code-email', $student->id) }}', {{ \Illuminate\Support\Js::from($rowName) }}, '{{ $student->admission_code }}', {{ \Illuminate\Support\Js::from($rowEmail) }})">
                                                <i class="bx bx-envelope m-0"></i>
                                            </button>
                                        @endif
                                    </div>
                                    @if ($student->code_expires_at)
                                        <small class="text-muted d-block">Exp: {{ $student->code_expires_at->format('M d, Y') }}</small>
                                    @endif
                                @else
                                    @if (!$student->isActivated() && $student->admission_status !== 'revoked')
                                        <span class="text-muted small d-block">{{ __('Awaiting Code') }}</span>
                                        @if ($student->year_id && $student->section_id)
                                            <form method="POST" action="{{ route('admin.students.regenerate-code', $student->id) }}" class="d-inline">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-outline-primary py-0 px-2 mt-1">
                                                    <i class="bx bx-key"></i> {{ __('Generate Code') }}
                                                </button>
                                            </form>
                                        @else
                                            <a href="{{ route('admin.students.edit', $student->id) }}" class="btn btn-sm btn-outline-primary py-0 px-2 mt-1">
                                                <i class="bx bx-key"></i> {{ __('Assign & Generate') }}
                                            </a>
                                        @endif
                                    @else
                                        <span class="text-muted small">{{ __('Legacy / Direct') }}</span>
                                    @endif
                                @endif
                            </td>
                            <td>
                                @if ($student->admission_status === 'active')
                                    <span class="badge bg-success text-white">{{ __('Active') }}</span>
                                @elseif ($student->admission_status === 'revoked')
                                    <span class="badge bg-danger text-white">{{ __('Revoked') }}</span>
                                @else
                                    <span class="badge bg-warning text-dark">
                                        {{ $student->user_id ? __('Pending Activation') : __('Pending Sign-Up') }}
                                    </span>
                                @endif
                            </td>
                            <td>{{ $student->activated_at ? $student->activated_at->format('M d, Y') : '—' }}</td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <a href="{{ route('admin.students.analytics', $student->id) }}" class="btn btn-sm btn-outline-primary" title="View Analytics">
                                        <i class="bx bx-bar-chart-alt-2 m-0"></i>
                                    </a>
                                    <a href="{{ route('admin.students.edit', $student->id) }}" class="btn btn-sm btn-outline-secondary" title="Edit Enrollment">
                                        <i class="bx bx-edit-alt m-0"></i>
                                    </a>
                                    <a href="{{ route('admin.students.exceptions', $student->id) }}" class="btn btn-sm btn-outline-warning" title="Late Admission Quiz Exceptions">
                                        <i class="bx bx-shield-quarter m-0"></i>
                                    </a>
                                    @if (!$student->isActivated() && $student->admission_status !== 'revoked')
                                        <form method="POST" action="{{ route('admin.students.regenerate-code', $student->id) }}" class="mb-0">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-outline-info" title="{{ $student->admission_code ? 'Regenerate Admission Code' : 'Generate Admission Code' }}">
                                                <i class="bx bx-refresh m-0"></i>
                                            </button>
                                        </form>
                                    @endif
                                    <form method="POST" action="{{ route('admin.students.toggle-revoke', $student->id) }}" class="mb-0">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-sm btn-outline-{{ $student->admission_status === 'revoked' ? 'success' : 'danger' }}" title="{{ $student->admission_status === 'revoked' ? 'Restore Admission' : 'Revoke Admission' }}">
                                            <i class="bx {{ $student->admission_status === 'revoked' ? 'bx-check' : 'bx-block' }} m-0"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center py-4 text-muted">{{ __('No students found.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <div class="d-flex justify-content-center mt-3">
            {{ $students->links() }}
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

    // Store all section options
    for (var i = 0; i < sectionSelect.options.length; i++) {
        allSectionOptions.push({
            value: sectionSelect.options[i].value,
            text: sectionSelect.options[i].text,
            yearId: sectionSelect.options[i].getAttribute('data-year-id')
        });
    }

    yearSelect.addEventListener('change', function () {
        var selectedYearId = this.value;
        var currentVal = sectionSelect.value;

        // Filter sections based on selected year
        sectionSelect.innerHTML = '<option value="">All Sections</option>';
        for (var j = 0; j < allSectionOptions.length; j++) {
            var opt = allSectionOptions[j];
            if (!selectedYearId || opt.yearId === selectedYearId) {
                var newOpt = document.createElement('option');
                newOpt.value = opt.value;
                newOpt.text = opt.text;
                newOpt.setAttribute('data-year-id', opt.yearId);
                sectionSelect.appendChild(newOpt);
            }
        }

        // Restore selection if still valid
        sectionSelect.value = currentVal;
        if (sectionSelect.value !== currentVal) {
            sectionSelect.value = '';
        }
    });

    // Trigger change on load if a year is pre-selected
    if (yearSelect.value) {
        yearSelect.dispatchEvent(new Event('change'));
        // Re-apply the section filter value after filtering
        var currentSection = '{{ request("section_id") }}';
        if (currentSection) {
            sectionSelect.value = currentSection;
        }
    }
});
</script>
@endpush
