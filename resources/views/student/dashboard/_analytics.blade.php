@php
    $trendIcon = match($trend) {
        'improving' => 'bx-trending-up text-success',
        'declining' => 'bx-trending-down text-danger',
        default     => 'bx-minus text-secondary',
    };
    $trendLabel = ucfirst($trend);
    $trendColor = match($trend) {
        'improving' => 'success',
        'declining' => 'danger',
        default     => 'secondary',
    };
    $isSingleQuizView = $totalQuizzes === 1;
    $activeSpecificQuiz = $isSingleQuizView ? $quizPerformance[0] : null;
@endphp

{{-- Analytics Header & Filter --}}
<div class="card border-top border-0 border-4 border-primary radius-10 mb-4">
    <div class="card-body">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3">
            <div>
                <h5 class="mb-1">
                    <i class="bx bx-bar-chart-alt-2 text-primary me-1"></i>
                    {{ __('My Performance Analytics') }}
                </h5>
                <small class="text-muted">
                    {{ $student->first_name }} {{ $student->last_name }}
                    @if ($student->year || $student->section)
                        &middot; {{ $student->year->name ?? '' }} {{ $student->section->name ?? '' }}
                    @endif
                </small>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <a href="{{ route('student.quizzes.index') }}" class="btn btn-sm btn-primary px-3">
                    <i class="bx bx-brain"></i> {{ __('Go to My Quizzes') }}
                </a>
            </div>
        </div>

        @if ($takenQuizzes->isNotEmpty())
            <form method="GET" action="{{ route('student.dashboard') }}" id="analyticsFilterForm" class="bg-light rounded p-3 border">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <div class="btn-group" role="group" aria-label="Analytics Scope">
                        <input type="radio" class="btn-check" name="filter_mode" id="scopeAll" value="all" {{ $filterMode === 'all' ? 'checked' : '' }}>
                        <label class="btn btn-sm btn-outline-primary" for="scopeAll">
                            <i class="bx bx-layer"></i> {{ __('All Quizzes') }}
                        </label>

                        <input type="radio" class="btn-check" name="filter_mode" id="scopeSelected" value="selected" {{ $filterMode === 'selected' ? 'checked' : '' }}>
                        <label class="btn btn-sm btn-outline-primary" for="scopeSelected">
                            <i class="bx bx-check-square"></i> {{ __('Selected Quizzes') }}
                        </label>

                        <input type="radio" class="btn-check" name="filter_mode" id="scopeSpecific" value="specific" {{ $filterMode === 'specific' ? 'checked' : '' }}>
                        <label class="btn btn-sm btn-outline-primary" for="scopeSpecific">
                            <i class="bx bx-target-lock"></i> {{ __('Specific Quiz') }}
                        </label>
                    </div>

                    <div class="d-flex align-items-center gap-2">
                        <button type="submit" class="btn btn-sm btn-primary">
                            <i class="bx bx-filter-alt"></i> {{ __('Apply Filter') }}
                        </button>
                        @if ($filterMode !== 'all')
                            <a href="{{ route('student.dashboard') }}" class="btn btn-sm btn-outline-secondary">
                                <i class="bx bx-reset"></i> {{ __('Reset') }}
                            </a>
                        @endif
                    </div>
                </div>

                {{-- Selected Quizzes Multi-Select Checkboxes --}}
                <div id="selectedQuizzesPanel" class="mt-3 pt-3 border-top {{ $filterMode === 'selected' ? '' : 'd-none' }}">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                        <span class="small fw-bold text-dark">{{ __('Choose quizzes to compare / aggregate:') }}</span>
                        <div class="d-flex gap-2">
                            <button type="button" class="btn btn-sm btn-link p-0 text-decoration-none" id="selectAllQuizzesBtn">{{ __('Select All') }}</button>
                            <span class="text-muted">&middot;</span>
                            <button type="button" class="btn btn-sm btn-link p-0 text-decoration-none text-secondary" id="clearSelectedQuizzesBtn">{{ __('Clear') }}</button>
                        </div>
                    </div>
                    <div class="row g-2">
                        @foreach ($takenQuizzes as $tq)
                            <div class="col-md-4 col-lg-3">
                                <label class="d-flex align-items-center gap-2 bg-white border rounded px-2 py-2 small w-100" style="cursor: pointer;">
                                    <input
                                        type="checkbox"
                                        class="form-check-input mt-0 quiz-multi-checkbox"
                                        name="quiz_ids[]"
                                        value="{{ $tq->id }}"
                                        {{ in_array($tq->id, $selectedQuizIds) ? 'checked' : '' }}
                                    >
                                    <span class="text-truncate" title="{{ $tq->name }}">{{ $tq->name }}</span>
                                </label>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- Specific Quiz Dropdown --}}
                <div id="specificQuizPanel" class="mt-3 pt-3 border-top {{ $filterMode === 'specific' ? '' : 'd-none' }}">
                    <div class="row align-items-center g-2">
                        <div class="col-md-6 col-lg-5">
                            <label for="specificQuizSelect" class="form-label small fw-bold mb-1">{{ __('Select a Quiz:') }}</label>
                            <select class="form-select form-select-sm" id="specificQuizSelect" name="quiz_id">
                                <option value="">{{ __('-- Choose a quiz --') }}</option>
                                @foreach ($takenQuizzes as $tq)
                                    <option value="{{ $tq->id }}" {{ (int) $specificQuizId === $tq->id ? 'selected' : '' }}>
                                        {{ $tq->name }} ({{ $tq->language === 'cpp' ? 'C++' : ucfirst($tq->language) }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>
            </form>
        @endif
    </div>
</div>

@if ($takenQuizzes->isEmpty())
    <div class="card radius-10 mb-4">
        <div class="card-body text-center py-4 text-muted">
            <i class="bx bx-bar-chart-alt-2 font-48 d-block mb-2"></i>
            <h6 class="mb-1 text-dark">{{ __('No Performance Data Yet') }}</h6>
            <p class="mb-3 small">{{ __('Complete a quiz to see your score trends, difficulty breakdown, and pass rate analytics.') }}</p>
            <a href="{{ route('student.quizzes.index') }}" class="btn btn-sm btn-primary px-4">
                <i class="bx bx-brain"></i> {{ __('Go to My Quizzes') }}
            </a>
        </div>
    </div>
@elseif ($totalQuizzes === 0)
    <div class="card radius-10 mb-4">
        <div class="card-body text-center py-4 text-muted">
            <i class="bx bx-filter-alt font-48 d-block mb-2"></i>
            <h6 class="mb-1 text-dark">{{ __('No Quizzes Selected for Analytics') }}</h6>
            <p class="mb-0 small">
                @if ($filterMode === 'selected')
                    {{ __('Check one or more quizzes in the Selected Quizzes filter above and click Apply Filter.') }}
                @elseif ($filterMode === 'specific')
                    {{ __('Pick a specific quiz from the dropdown above and click Apply Filter.') }}
                @else
                    {{ __('No matching quiz submissions found for the current filter.') }}
                @endif
            </p>
        </div>
    </div>
@else
    {{-- KPI Summary Cards --}}
    <div class="row row-cols-2 row-cols-md-5 g-3 mb-4">
        <div class="col">
            <div class="card border-start border-0 border-4 border-primary h-100 radius-10">
                <div class="card-body text-center py-3">
                    <h3 class="text-primary mb-0">{{ $totalQuizzes }}</h3>
                    <small class="text-muted">{{ $isSingleQuizView ? __('Quiz Selected') : __('Quizzes Taken') }}</small>
                </div>
            </div>
        </div>
        <div class="col">
            <div class="card border-start border-0 border-4 border-info h-100 radius-10">
                <div class="card-body text-center py-3">
                    <h3 class="text-info mb-0">{{ $totalSubmissions }}</h3>
                    <small class="text-muted">{{ __('Challenges Submitted') }}</small>
                </div>
            </div>
        </div>
        <div class="col">
            @php $scoreColor = $overallAvgScore >= 70 ? 'success' : ($overallAvgScore >= 50 ? 'warning' : 'danger'); @endphp
            <div class="card border-start border-0 border-4 border-{{ $scoreColor }} h-100 radius-10">
                <div class="card-body text-center py-3">
                    <h3 class="text-{{ $scoreColor }} mb-0">{{ $overallAvgScore }}%</h3>
                    <small class="text-muted">{{ $isSingleQuizView ? __('Quiz Score') : __('Average Score') }}</small>
                </div>
            </div>
        </div>
        <div class="col">
            <div class="card border-start border-0 border-4 border-success h-100 radius-10">
                <div class="card-body text-center py-3">
                    <h3 class="text-success mb-0">{{ $passRate }}%</h3>
                    <small class="text-muted">{{ __('Pass Rate') }} ({{ $totalPassed }}/{{ $totalSubmissions }})</small>
                </div>
            </div>
        </div>
        <div class="col">
            <div class="card border-start border-0 border-4 border-{{ $trendColor }} h-100 radius-10">
                <div class="card-body text-center py-3">
                    @if ($isSingleQuizView && $activeSpecificQuiz)
                        <h3 class="text-dark mb-0">{{ $activeSpecificQuiz['total_score'] }}<small class="text-muted fs-6">/{{ $activeSpecificQuiz['max_score'] }}</small></h3>
                        <small class="text-muted">{{ __('Points Earned') }}</small>
                    @else
                        <h3 class="text-{{ $trendColor }} mb-0"><i class="bx {{ $trendIcon }}"></i></h3>
                        <small class="text-muted">{{ $trendLabel }} {{ __('Trend') }}</small>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Chart + Difficulty Breakdown --}}
    <div class="row g-4 mb-4">
        <div class="col-lg-8">
            <div class="card radius-10 h-100">
                <div class="card-body">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                        <h6 class="mb-0">
                            @if ($isSingleQuizView && $activeSpecificQuiz)
                                <i class="bx bx-bar-chart-square text-primary me-1"></i>
                                {{ __('Challenge Scores:') }} {{ $activeSpecificQuiz['quiz_name'] }}
                            @else
                                <i class="bx bx-line-chart text-primary me-1"></i>
                                {{ __('Score Trend Over Time') }}
                            @endif
                        </h6>
                        @if ($isSingleQuizView && $activeSpecificQuiz)
                            <a href="{{ route('student.quizzes.results', $activeSpecificQuiz['quiz_id']) }}" class="btn btn-sm btn-outline-success">
                                <i class="bx bx-code-block"></i> {{ __('View Code & AI Review') }}
                            </a>
                        @endif
                    </div>
                    <div style="position: relative; height: 320px;">
                        <canvas id="studentPerformanceChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card radius-10 h-100">
                <div class="card-body">
                    <h6 class="mb-3"><i class="bx bx-bar-chart text-info me-1"></i> {{ __('Difficulty Breakdown') }}</h6>
                    @foreach (['easy', 'medium', 'hard'] as $diff)
                        @php
                            $ds = $difficultyStats[$diff];
                            $passRateD = $ds['total'] > 0 ? round(($ds['passed'] / $ds['total']) * 100) : 0;
                            $diffColor = $diff === 'easy' ? 'success' : ($diff === 'medium' ? 'warning' : 'danger');
                        @endphp
                        <div class="mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="badge bg-{{ $diffColor }} text-white">{{ ucfirst($diff) }}</span>
                                <small class="text-muted">{{ $ds['passed'] }}/{{ $ds['total'] }} passed</small>
                            </div>
                            <div class="progress" style="height: 10px;">
                                <div class="progress-bar bg-{{ $diffColor }}" style="width: {{ $passRateD }}%"></div>
                            </div>
                            <div class="d-flex justify-content-between mt-1">
                                <small class="text-muted">Pass rate: {{ $passRateD }}%</small>
                                <small class="text-muted">Avg: {{ $ds['avg_score'] }} pts</small>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    {{-- Detailed Table (Challenge Breakdown for Specific Quiz, or Quiz History for All/Selected) --}}
    <div class="card radius-10 mb-4">
        <div class="card-body">
            @if ($isSingleQuizView && $activeSpecificQuiz)
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <h6 class="mb-0"><i class="bx bx-list-check text-primary me-1"></i> {{ __('Challenge Breakdown') }}</h6>
                    <a href="{{ route('student.quizzes.results', $activeSpecificQuiz['quiz_id']) }}" class="btn btn-sm btn-success">
                        <i class="bx bx-bar-chart-alt-2"></i> {{ __('Full Results') }}
                    </a>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>#</th>
                                <th>{{ __('Challenge') }}</th>
                                <th>{{ __('Difficulty') }}</th>
                                <th>{{ __('Language') }}</th>
                                <th class="text-center">{{ __('Score') }}</th>
                                <th class="text-center">{{ __('Percentage') }}</th>
                                <th class="text-center">{{ __('Status') }}</th>
                                <th>{{ __('Submitted') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($itemBreakdown as $idx => $item)
                                @php
                                    $itemDiffColor = $item['difficulty'] === 'easy' ? 'success' : ($item['difficulty'] === 'medium' ? 'warning text-dark' : 'danger');
                                    $itemStatusBadge = match($item['status']) {
                                        'passed' => ['bg-success text-white', 'Passed'],
                                        'failed' => ['bg-danger text-white', 'Failed'],
                                        default => ['bg-warning text-dark', ucfirst($item['status'])],
                                    };
                                @endphp
                                <tr>
                                    <td>{{ $idx + 1 }}</td>
                                    <td><strong>{{ $item['item_title'] }}</strong></td>
                                    <td><span class="badge bg-{{ $itemDiffColor }}">{{ ucfirst($item['difficulty']) }}</span></td>
                                    <td><span class="badge bg-dark text-white">{{ $item['language'] === 'cpp' ? 'C++' : ucfirst($item['language'] ?? '') }}</span></td>
                                    <td class="text-center">
                                        <strong>{{ $item['score'] ?? '—' }}</strong> <span class="text-muted">/ {{ $item['max_points'] }}</span>
                                    </td>
                                    <td class="text-center">
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="progress flex-grow-1" style="height: 6px; min-width: 60px;">
                                                <div class="progress-bar bg-{{ $item['pct_score'] >= 70 ? 'success' : ($item['pct_score'] >= 50 ? 'warning' : 'danger') }}" style="width: {{ $item['pct_score'] }}%"></div>
                                            </div>
                                            <small class="fw-bold">{{ $item['pct_score'] }}%</small>
                                        </div>
                                    </td>
                                    <td class="text-center"><span class="badge {{ $itemStatusBadge[0] }}">{{ $itemStatusBadge[1] }}</span></td>
                                    <td><small>{{ $item['submitted_at']?->format('M d, Y h:i A') ?? 'N/A' }}</small></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <h6 class="mb-3"><i class="bx bx-table text-primary me-1"></i> {{ __('Quiz Performance History') }}</h6>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>#</th>
                                <th>{{ __('Quiz') }}</th>
                                <th>{{ __('Language') }}</th>
                                <th class="text-center">{{ __('Score') }}</th>
                                <th class="text-center">{{ __('Percentage') }}</th>
                                <th class="text-center">{{ __('Passed') }}</th>
                                <th class="text-center">{{ __('Failed') }}</th>
                                <th class="text-center">{{ __('Status') }}</th>
                                <th class="text-center">{{ __('Trend') }}</th>
                                <th>{{ __('Submitted') }}</th>
                                <th>{{ __('Results') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($quizPerformance as $i => $qp)
                                @php
                                    $statusMap = [
                                        'passed'  => ['bg-success text-white', 'Passed'],
                                        'failed'  => ['bg-danger text-white', 'Failed'],
                                        'pending' => ['bg-warning text-dark', 'Pending'],
                                    ];
                                    [$sc, $sl] = $statusMap[$qp['status']] ?? ['bg-secondary text-white', ucfirst($qp['status'])];

                                    $quizTrend = '—';
                                    $quizTrendIcon = 'bx-minus text-secondary';
                                    if ($i > 0) {
                                        $prevPct = $quizPerformance[$i - 1]['pct_score'];
                                        $diff = $qp['pct_score'] - $prevPct;
                                        if ($diff > 5) {
                                            $quizTrend = '+' . round($diff, 1) . '%';
                                            $quizTrendIcon = 'bx-trending-up text-success';
                                        } elseif ($diff < -5) {
                                            $quizTrend = round($diff, 1) . '%';
                                            $quizTrendIcon = 'bx-trending-down text-danger';
                                        } else {
                                            $quizTrend = '±' . round(abs($diff), 1) . '%';
                                            $quizTrendIcon = 'bx-minus text-secondary';
                                        }
                                    }
                                @endphp
                                <tr>
                                    <td>{{ $i + 1 }}</td>
                                    <td>
                                        <a href="{{ route('student.dashboard', ['filter_mode' => 'specific', 'quiz_id' => $qp['quiz_id']]) }}" class="text-decoration-none fw-bold">
                                            {{ $qp['quiz_name'] }}
                                        </a>
                                    </td>
                                    <td><span class="badge bg-dark text-white">{{ $qp['language'] === 'cpp' ? 'C++' : ucfirst($qp['language'] ?? '') }}</span></td>
                                    <td class="text-center"><strong>{{ $qp['total_score'] }}</strong> <span class="text-muted">/ {{ $qp['max_score'] }}</span></td>
                                    <td class="text-center">
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="progress flex-grow-1" style="height: 6px; min-width: 60px;">
                                                <div class="progress-bar bg-{{ $qp['pct_score'] >= 70 ? 'success' : ($qp['pct_score'] >= 50 ? 'warning' : 'danger') }}" style="width: {{ $qp['pct_score'] }}%"></div>
                                            </div>
                                            <small class="fw-bold">{{ $qp['pct_score'] }}%</small>
                                        </div>
                                    </td>
                                    <td class="text-center text-success"><strong>{{ $qp['passed_count'] }}</strong></td>
                                    <td class="text-center text-danger"><strong>{{ $qp['failed_count'] }}</strong></td>
                                    <td class="text-center"><span class="badge {{ $sc }}">{{ $sl }}</span></td>
                                    <td class="text-center">
                                        @if ($i > 0)
                                            <i class="bx {{ $quizTrendIcon }}" style="font-size: 1.2rem;" title="{{ $quizTrend }}"></i>
                                            <small class="d-block">{{ $quizTrend }}</small>
                                        @else
                                            <small class="text-muted">—</small>
                                        @endif
                                    </td>
                                    <td><small>{{ $qp['submitted_at']?->format('M d, Y') ?? 'N/A' }}</small></td>
                                    <td>
                                        <a href="{{ route('student.quizzes.results', $qp['quiz_id']) }}" class="btn btn-sm btn-outline-success" title="View Results">
                                            <i class="bx bx-show m-0"></i>
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
@endif

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    var form = document.getElementById('analyticsFilterForm');
    var scopeRadios = document.querySelectorAll('input[name="filter_mode"]');
    var selectedPanel = document.getElementById('selectedQuizzesPanel');
    var specificPanel = document.getElementById('specificQuizPanel');
    var specificSelect = document.getElementById('specificQuizSelect');
    var selectAllBtn = document.getElementById('selectAllQuizzesBtn');
    var clearBtn = document.getElementById('clearSelectedQuizzesBtn');

    function syncFilterPanels() {
        var checked = document.querySelector('input[name="filter_mode"]:checked');
        var mode = checked ? checked.value : 'all';
        if (selectedPanel) {
            selectedPanel.classList.toggle('d-none', mode !== 'selected');
        }
        if (specificPanel) {
            specificPanel.classList.toggle('d-none', mode !== 'specific');
        }
    }

    scopeRadios.forEach(function (radio) {
        radio.addEventListener('change', function () {
            syncFilterPanels();
            if (this.value === 'all' && form) {
                form.submit();
            }
        });
    });

    if (specificSelect && form) {
        specificSelect.addEventListener('change', function () {
            if (this.value) {
                form.submit();
            }
        });
    }

    if (selectAllBtn) {
        selectAllBtn.addEventListener('click', function () {
            document.querySelectorAll('.quiz-multi-checkbox').forEach(function (cb) {
                cb.checked = true;
            });
        });
    }

    if (clearBtn) {
        clearBtn.addEventListener('click', function () {
            document.querySelectorAll('.quiz-multi-checkbox').forEach(function (cb) {
                cb.checked = false;
            });
        });
    }

    @if ($totalQuizzes > 0)
        var chartCanvas = document.getElementById('studentPerformanceChart');
        if (chartCanvas && typeof Chart !== 'undefined') {
            var isSingleQuiz = @json($isSingleQuizView);
            var ctx = chartCanvas.getContext('2d');

            if (isSingleQuiz) {
                var itemLabels = @json(array_column($itemBreakdown, 'item_title'));
                var itemScores = @json(array_column($itemBreakdown, 'pct_score'));
                var barColors = itemScores.map(function (s) {
                    return s >= 70 ? 'rgba(25, 135, 84, 0.85)' : (s >= 50 ? 'rgba(255, 193, 7, 0.85)' : 'rgba(220, 53, 69, 0.85)');
                });

                new Chart(ctx, {
                    type: 'bar',
                    data: {
                        labels: itemLabels,
                        datasets: [{
                            label: 'Score %',
                            data: itemScores,
                            backgroundColor: barColors,
                            borderRadius: 6,
                            maxBarThickness: 56
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        scales: {
                            y: { beginAtZero: true, max: 100, title: { display: true, text: 'Score %' } },
                            x: { grid: { display: false } }
                        },
                        plugins: { legend: { display: false } }
                    }
                });
            } else {
                var labels = @json(array_map(fn($qp) => $qp['quiz_name'], $quizPerformance));
                var scores = @json(array_column($quizPerformance, 'pct_score'));
                var dates  = @json(array_map(fn($qp) => $qp['submitted_at']?->format('M d') ?? '', $quizPerformance));
                var pointColors = scores.map(function (s) {
                    return s >= 70 ? '#198754' : (s >= 50 ? '#ffc107' : '#dc3545');
                });

                new Chart(ctx, {
                    type: 'line',
                    data: {
                        labels: labels.map(function (l, i) { return l + (dates[i] ? '\n' + dates[i] : ''); }),
                        datasets: [{
                            label: 'Score %',
                            data: scores,
                            borderColor: '#4f46e5',
                            backgroundColor: 'rgba(79, 70, 229, 0.1)',
                            borderWidth: 3,
                            fill: true,
                            tension: 0.3,
                            pointRadius: 6,
                            pointHoverRadius: 9,
                            pointBackgroundColor: pointColors,
                            pointBorderColor: '#fff',
                            pointBorderWidth: 2
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        scales: {
                            y: { beginAtZero: true, max: 100, title: { display: true, text: 'Score %' } },
                            x: { grid: { display: false } }
                        },
                        plugins: { legend: { display: false } }
                    },
                    plugins: [{
                        afterDraw: function (chart) {
                            var c = chart.ctx;
                            var yAxis = chart.scales.y;
                            var xAxis = chart.scales.x;
                            if (!yAxis || !xAxis) return;

                            var y70 = yAxis.getPixelForValue(70);
                            c.save();
                            c.strokeStyle = 'rgba(25, 135, 84, 0.5)';
                            c.lineWidth = 1;
                            c.setLineDash([6, 4]);
                            c.beginPath();
                            c.moveTo(xAxis.left, y70);
                            c.lineTo(xAxis.right, y70);
                            c.stroke();
                            c.fillStyle = 'rgba(25, 135, 84, 0.75)';
                            c.font = '11px sans-serif';
                            c.fillText('70% (Good)', xAxis.right - 68, y70 - 5);
                            c.restore();

                            var y50 = yAxis.getPixelForValue(50);
                            c.save();
                            c.strokeStyle = 'rgba(220, 53, 69, 0.5)';
                            c.lineWidth = 1;
                            c.setLineDash([6, 4]);
                            c.beginPath();
                            c.moveTo(xAxis.left, y50);
                            c.lineTo(xAxis.right, y50);
                            c.stroke();
                            c.fillStyle = 'rgba(220, 53, 69, 0.75)';
                            c.fillText('50% (Fail)', xAxis.right - 64, y50 - 5);
                            c.restore();
                        }
                    }]
                });
            }
        }
    @endif
});
</script>
@endpush
