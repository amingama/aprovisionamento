@extends('layouts.app')

@section('title', 'Dashboard')
@section('page_title', 'Dashboard Ezekutivu Aprovizionamentu')

@section('content')
@if(($unreadMessages['unread_total'] ?? 0) > 0)
<div class="alert alert-info d-flex flex-wrap align-items-center justify-content-between gap-2 shadow-sm mb-3">
    <div>
        <i class="bi bi-chat-dots-fill me-2"></i>
        <strong>Notifikasaun Mensajen Internu:</strong> Ita iha mensajen foun <strong>{{ $unreadMessages['unread_total'] }}</strong> seidauk lee
        @if(!empty($unreadMessages['latest']))
            (ikus husi <strong>{{ $unreadMessages['latest'][0]['sender_name'] }}</strong>: "{{ $unreadMessages['latest'][0]['snippet'] }}")
        @endif
    </div>
    <a href="{{ route('messages.index') }}" class="btn btn-sm btn-primary">
        <i class="bi bi-envelope-open me-1"></i>Loke Mensajen Internu
    </a>
</div>
@endif

@if(auth()->user()->hasPermission('papan_informasaun', 'view'))
<div class="card mb-4 border-primary border-opacity-25 shadow-sm">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2 bg-white">
        <div class="d-flex align-items-center gap-2">
            <i class="bi bi-megaphone-fill text-primary fs-5"></i>
            <span class="fw-bold">PAPAN INFORMASAUN DIGITAL</span>
            @if(($unreadNotices['unread_total'] ?? 0) > 0)
                <span class="badge bg-success">{{ $unreadNotices['unread_total'] }} FOUN</span>
            @endif
            @if(($unreadNotices['important_unread'] ?? 0) > 0)
                <span class="badge bg-danger">{{ $unreadNotices['important_unread'] }} Importante/Urjente</span>
            @endif
        </div>
        <div class="d-flex gap-2">
            @if(auth()->user()->hasPermission('papan_informasaun', 'create'))
                <a href="{{ route('notices.create') }}" class="btn btn-sm btn-primary">
                    <i class="bi bi-plus-lg me-1"></i>Publika
                </a>
            @endif
            <a href="{{ route('notices.index') }}" class="btn btn-sm btn-outline-primary">
                Haree Informasaun Hotu-hotu
            </a>
        </div>
    </div>
    <div class="card-body">
        @if(($dashboardNotices ?? collect())->isNotEmpty())
            <div class="row g-3">
                @foreach($dashboardNotices as $dn)
                    @php
                        $imp = $dn->importanceMeta();
                        $unread = $dn->isUnreadFor(auth()->id());
                        $doc = $dn->attachments->first();
                    @endphp
                    <div class="col-md-6 col-xl-4">
                        <div class="card h-100" style="border-left: 4px solid {{ $imp['border'] }};">
                            @if($dn->image_path)
                                <img src="{{ $dn->imageUrl() }}" loading="lazy" alt="{{ $dn->title }}" class="card-img-top object-fit-cover" style="height:125px;">
                            @endif
                            <div class="card-body d-flex flex-column p-3">
                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-1 mb-2">
                                    <span class="badge bg-{{ $dn->category?->color ?? 'primary' }}-subtle text-{{ $dn->category?->color ?? 'primary' }} border">
                                        <i class="bi {{ $dn->category?->icon ?? 'bi-info-circle' }} me-1"></i>{{ $dn->category?->name }}
                                    </span>
                                    <div class="d-flex gap-1">
                                        @if($unread)<span class="badge bg-success">FOUN</span>@endif
                                        <span class="badge bg-{{ $imp['badge'] }}">{{ $imp['label'] }}</span>
                                    </div>
                                </div>
                                <h6 class="fw-bold mb-1">
                                    <a href="{{ route('notices.show', $dn) }}" class="text-decoration-none text-dark">{{ $dn->title }}</a>
                                </h6>
                                <p class="small text-muted flex-grow-1 mb-2">{{ \Illuminate\Support\Str::limit(strip_tags($dn->content), 110) }}</p>
                                <div class="small text-muted mb-2" style="font-size:0.75rem;">
                                    <div><i class="bi bi-calendar3 me-1"></i>{{ $dn->publication_date?->format('d/m/Y') }} {{ $dn->publication_time }}
                                        @if($dn->valid_until) &bull; To'o: {{ $dn->valid_until->format('d/m/Y') }} @endif
                                    </div>
                                    <div><i class="bi bi-person me-1"></i>{{ $dn->publisher_name }}</div>
                                </div>
                                <div class="d-flex gap-2 mt-auto">
                                    <a href="{{ route('notices.show', $dn) }}" class="btn btn-sm btn-primary flex-grow-1">LEE INFORMASAUN</a>
                                    @if($doc)
                                        <a href="{{ route('notices.attachments.download', $doc) }}" class="btn btn-sm btn-outline-success" title="Download {{ $doc->original_name }}">
                                            <i class="bi bi-download"></i>
                                        </a>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <div class="text-center text-muted small py-3">
                Seidauk iha anúnsiu ka informasaun atuál iha Papan Informasaun Digital.
            </div>
        @endif
    </div>
</div>
@endif

<!-- Filters Card -->
<div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-funnel me-2 text-primary"></i>Filtru Dinámiku Dashboard nian</span>
        <button type="button" class="btn btn-sm btn-outline-secondary" id="resetFiltersBtn">Hamoos Filtru</button>
    </div>
    <div class="card-body">
        <form id="dashboardFilterForm" class="row g-2">
            <div class="col-6 col-md-2">
                <label class="form-label small fw-semibold mb-1">Tinan (TINAN)</label>
                <select name="tinan" class="form-select form-select-sm dash-filter">
                    <option value="">Hotu-hotu</option>
                    @foreach($years as $y)
                        <option value="{{ $y }}" @selected(($filters['tinan'] ?? '') == $y)>{{ $y }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-3">
                <label class="form-label small fw-semibold mb-1">Diresaun</label>
                <select name="direction_id" id="dashDirection" class="form-select form-select-sm dash-filter">
                    <option value="">Hotu-hotu</option>
                    @foreach($directions as $d)
                        <option value="{{ $d->id }}">{{ $d->full_label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-3">
                <label class="form-label small fw-semibold mb-1">Divizaun</label>
                <select name="division_id" id="dashDivision" class="form-select form-select-sm dash-filter">
                    <option value="">Hotu-hotu</option>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small fw-semibold mb-1">Fonte Finansamentu</label>
                <select name="funding_source_id" class="form-select form-select-sm dash-filter">
                    <option value="">Hotu-hotu</option>
                    @foreach($fundingSources as $f)
                        <option value="{{ $f->id }}">{{ $f->full_label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small fw-semibold mb-1">Kategoria Orsamentu</label>
                <select name="budget_category_id" class="form-select form-select-sm dash-filter">
                    <option value="">Hotu-hotu</option>
                    @foreach($budgetCategories as $c)
                        <option value="{{ $c->id }}">{{ $c->full_label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small fw-semibold mb-1">Programa</label>
                <select name="program_id" id="dashProgram" class="form-select form-select-sm dash-filter">
                    <option value="">Hotu-hotu</option>
                    @foreach($programs as $p)
                        <option value="{{ $p->id }}">{{ $p->full_label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small fw-semibold mb-1">Sub Programa</label>
                <select name="sub_program_id" id="dashSubProgram" class="form-select form-select-sm dash-filter">
                    <option value="">Hotu-hotu</option>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small fw-semibold mb-1">Atividade</label>
                <select name="activity_id" id="dashActivity" class="form-select form-select-sm dash-filter">
                    <option value="">Hotu-hotu</option>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small fw-semibold mb-1">Estadu Prosesu</label>
                <select name="workflow_status" class="form-select form-select-sm dash-filter">
                    <option value="">Hotu-hotu</option>
                    @foreach($statuses as $st)
                        <option value="{{ $st }}">{{ $st }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small fw-semibold mb-1">Fornesedór</label>
                <select name="company_id" class="form-select form-select-sm dash-filter">
                    <option value="">Hotu-hotu</option>
                    @foreach($companies as $co)
                        <option value="{{ $co->id }}">{{ $co->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-1">
                <label class="form-label small fw-semibold mb-1">Husi</label>
                <input type="date" name="date_from" class="form-control form-control-sm dash-filter">
            </div>
            <div class="col-6 col-md-1">
                <label class="form-label small fw-semibold mb-1">To'o</label>
                <input type="date" name="date_to" class="form-control form-control-sm dash-filter">
            </div>
        </form>
    </div>
</div>

<!-- 14 KPI Cards -->
@php $k = $dashboard['kpis']; @endphp
<div class="row g-3 mb-4" id="kpiContainer">
    @php
        $kpiDefs = [
            ['id' => 'total_processos', 'label' => '1. Totál Prosesu', 'val' => number_format($k['total_processos']), 'icon' => 'bi-folder2', 'color' => 'primary', 'money' => false],
            ['id' => 'total_orcamento_original', 'label' => '2. Orsamentu Orijenál', 'val' => '$' . number_format($k['total_orcamento_original'], 2), 'icon' => 'bi-wallet2', 'color' => 'info', 'money' => true],
            ['id' => 'total_alteracoes_orcamento', 'label' => '3. Alterasaun Orsamentu', 'val' => '$' . number_format($k['total_alteracoes_orcamento'], 2), 'icon' => 'bi-arrow-left-right', 'color' => 'secondary', 'money' => true],
            ['id' => 'total_orcamento_contrato', 'label' => '4. Orsamentu Kontratu', 'val' => '$' . number_format($k['total_orcamento_contrato'], 2), 'icon' => 'bi-cash-stack', 'color' => 'dark', 'money' => true],
            ['id' => 'total_gasta', 'label' => '5. Totál Gasta', 'val' => '$' . number_format($k['total_gasta'], 2), 'icon' => 'bi-credit-card', 'color' => 'success', 'money' => true],
            ['id' => 'total_selu_ona', 'label' => '6. Selu Ona (Actual)', 'val' => '$' . number_format($k['total_selu_ona'], 2), 'icon' => 'bi-check2-circle', 'color' => 'success', 'money' => true],
            ['id' => 'total_balanco', 'label' => '7. Totál Balansu', 'val' => '$' . number_format($k['total_balanco'], 2), 'icon' => 'bi-bank', 'color' => 'primary', 'money' => true],
            ['id' => 'processos_em_curso', 'label' => '8. Prosesu La\'o Hela', 'val' => number_format($k['processos_em_curso']), 'icon' => 'bi-hourglass-split', 'color' => 'info', 'money' => false],
            ['id' => 'processos_concluidos', 'label' => '9. Prosesu Konkluidu', 'val' => number_format($k['processos_concluidos']), 'icon' => 'bi-check-all', 'color' => 'success', 'money' => false],
            ['id' => 'processos_pendentes', 'label' => '10. Prosesu Pendente', 'val' => number_format($k['processos_pendentes']), 'icon' => 'bi-clock', 'color' => 'warning', 'money' => false],
            ['id' => 'total_adiantamento', 'label' => '11. Valor Adiantamentu', 'val' => '$' . number_format($k['total_adiantamento'], 2), 'icon' => 'bi-currency-dollar', 'color' => 'primary', 'money' => true],
            ['id' => 'total_retencao', 'label' => '12. Valor Retensaun', 'val' => '$' . number_format($k['total_retencao'], 2), 'icon' => 'bi-shield-lock', 'color' => 'secondary', 'money' => true],
            ['id' => 'contratos_a_terminar', 'label' => '13. Kontratu Besik Ramata', 'val' => number_format($k['contratos_a_terminar']), 'icon' => 'bi-exclamation-triangle', 'color' => 'warning', 'money' => false],
            ['id' => 'contratos_expirados', 'label' => '14. Kontratu Ramata Ona', 'val' => number_format($k['contratos_expirados']), 'icon' => 'bi-x-octagon', 'color' => 'danger', 'money' => false],
        ];
    @endphp
    @foreach($kpiDefs as $item)
    <div class="col-6 col-md-4 col-xl-2">
        <div class="card h-100 border-start border-4 border-{{ $item['color'] }}">
            <div class="card-body p-3">
                <div class="d-flex justify-content-between align-items-start mb-1">
                    <span class="text-muted small fw-semibold">{{ $item['label'] }}</span>
                    <i class="bi {{ $item['icon'] }} text-{{ $item['color'] }}"></i>
                </div>
                <div class="fs-5 fw-bold text-dark" data-kpi="{{ $item['id'] }}" data-money="{{ $item['money'] ? '1' : '0' }}">{{ $item['val'] }}</div>
            </div>
        </div>
    </div>
    @endforeach
</div>

<!-- 9 Charts -->
<div class="row g-3">
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header">Orsamentu Kontratu tuir Diresaun (USD)</div>
            <div class="card-body"><canvas id="chartBudgetDirection" height="220"></canvas></div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header">Prosesu tuir Divizaun (Top 10)</div>
            <div class="card-body"><canvas id="chartProcessesDivision" height="220"></canvas></div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header">Prosesu tuir Estadu</div>
            <div class="card-body"><canvas id="chartProcessesStatus" height="230"></canvas></div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header">Distribuisaun tuir Kategoria Orsamentu</div>
            <div class="card-body"><canvas id="chartBudgetCategory" height="230"></canvas></div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header">Prosesu Ezekusaun Globál (%)</div>
            <div class="card-body d-flex flex-column align-items-center justify-content-center">
                <canvas id="chartExecutionPct" height="190"></canvas>
                <div class="mt-2 fw-bold fs-5 text-primary" id="execPctLabel">{{ $dashboard['execution_percent'] }}% Ezekutadu</div>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header">Evolusaun Mensál Prosesu no Pagamentu sira</div>
            <div class="card-body"><canvas id="chartMonthlyEvolution" height="220"></canvas></div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header">Evolusaun Ezekusaun Finanseira (Área)</div>
            <div class="card-body"><canvas id="chartFinancialArea" height="220"></canvas></div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header">Ezekusaun tuir Fornesedór (Top 10 USD)</div>
            <div class="card-body"><canvas id="chartVendor" height="220"></canvas></div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header">Komparasaun: Orsamentu Kontratu vs Gasta vs Balansu</div>
            <div class="card-body"><canvas id="chartComparison" height="220"></canvas></div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
const initialDashboard = @json($dashboard);
const charts = {};
const palette = ['#1d4ed8', '#0ea5e9', '#16a34a', '#eab308', '#dc2626', '#8b5cf6', '#f97316', '#64748b', '#0d9488', '#db2777'];

function formatUsd(val) {
    return '$' + Number(val || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

function renderCharts(data) {
    Object.values(charts).forEach(c => c.destroy());
    const ch = data.charts;

    charts.dir = new Chart(document.getElementById('chartBudgetDirection'), {
        type: 'bar',
        data: { labels: ch.budget_by_direction.labels, datasets: [{ label: 'Orsamentu Kontratu (USD)', data: ch.budget_by_direction.values, backgroundColor: '#1d4ed8' }] },
        options: { indexAxis: 'y', responsive: true, plugins: { legend: { display: false } } }
    });

    charts.div = new Chart(document.getElementById('chartProcessesDivision'), {
        type: 'bar',
        data: { labels: ch.processes_by_division.labels, datasets: [{ label: 'Prosesu', data: ch.processes_by_division.values, backgroundColor: '#0ea5e9' }] },
        options: { responsive: true, plugins: { legend: { display: false } } }
    });

    charts.status = new Chart(document.getElementById('chartProcessesStatus'), {
        type: 'pie',
        data: { labels: ch.processes_by_status.labels, datasets: [{ data: ch.processes_by_status.values, backgroundColor: palette }] },
        options: { responsive: true }
    });

    charts.cat = new Chart(document.getElementById('chartBudgetCategory'), {
        type: 'doughnut',
        data: { labels: ch.budget_by_category.labels, datasets: [{ data: ch.budget_by_category.values, backgroundColor: palette }] },
        options: { responsive: true }
    });

    charts.exec = new Chart(document.getElementById('chartExecutionPct'), {
        type: 'doughnut',
        data: {
            labels: ['Ezekutadu (%)', 'Seidauk Ezekuta (%)'],
            datasets: [{ data: [ch.prosesu_ezekusaun.executed, ch.prosesu_ezekusaun.remaining], backgroundColor: ['#16a34a', '#e2e8f0'] }]
        },
        options: { cutout: '70%', responsive: true }
    });
    document.getElementById('execPctLabel').textContent = ch.prosesu_ezekusaun.executed + '% Ezekutadu';

    charts.monthly = new Chart(document.getElementById('chartMonthlyEvolution'), {
        type: 'line',
        data: {
            labels: ch.monthly_evolution.labels,
            datasets: [
                { label: 'Nº Prosesu', data: ch.monthly_evolution.counts, borderColor: '#1d4ed8', yAxisID: 'y', tension: 0.25 },
                { label: 'Pagamentu (USD)', data: ch.monthly_evolution.payments, borderColor: '#16a34a', yAxisID: 'y1', tension: 0.25 }
            ]
        },
        options: {
            responsive: true,
            scales: { y: { position: 'left' }, y1: { position: 'right', grid: { drawOnChartArea: false } } }
        }
    });

    charts.area = new Chart(document.getElementById('chartFinancialArea'), {
        type: 'line',
        data: {
            labels: ch.monthly_evolution.labels,
            datasets: [
                { label: 'Orsamentu Kontratu (USD)', data: ch.monthly_evolution.contracts, borderColor: '#0f2942', backgroundColor: 'rgba(15,41,66,0.15)', fill: true, tension: 0.3 },
                { label: 'Gasta (USD)', data: ch.monthly_evolution.payments, borderColor: '#16a34a', backgroundColor: 'rgba(22,163,74,0.2)', fill: true, tension: 0.3 }
            ]
        },
        options: { responsive: true }
    });

    charts.vendor = new Chart(document.getElementById('chartVendor'), {
        type: 'bar',
        data: { labels: ch.execution_by_vendor.labels, datasets: [{ label: 'Valor Kontratu (USD)', data: ch.execution_by_vendor.values, backgroundColor: '#8b5cf6' }] },
        options: { indexAxis: 'y', responsive: true, plugins: { legend: { display: false } } }
    });

    charts.comp = new Chart(document.getElementById('chartComparison'), {
        type: 'bar',
        data: {
            labels: ch.financial_comparison.labels,
            datasets: [{ label: 'USD ($)', data: ch.financial_comparison.values, backgroundColor: ['#1d4ed8', '#16a34a', '#eab308'] }]
        },
        options: { responsive: true, plugins: { legend: { display: false } } }
    });
}

function updateKpis(kpis) {
    document.querySelectorAll('[data-kpi]').forEach(el => {
        const key = el.getAttribute('data-kpi');
        const isMoney = el.getAttribute('data-money') === '1';
        el.textContent = isMoney ? formatUsd(kpis[key]) : Number(kpis[key] || 0).toLocaleString('en-US');
    });
}

function refreshDashboard() {
    const form = document.getElementById('dashboardFilterForm');
    const params = new URLSearchParams(new FormData(form));
    params.set('ajax', '1');
    fetch("{{ route('dashboard') }}?" + params.toString(), { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(data => {
            updateKpis(data.kpis);
            renderCharts(data);
        });
}

document.getElementById('dashDirection').addEventListener('change', function () {
    const divSel = document.getElementById('dashDivision');
    divSel.innerHTML = '<option value="">Hotu-hotu</option>';
    if (this.value) {
        fetch(`{{ url('/api/cascade/divisions') }}/${this.value}`).then(r => r.json()).then(items => {
            items.forEach(i => divSel.add(new Option(i.full_label, i.id)));
            refreshDashboard();
        });
    } else {
        refreshDashboard();
    }
});

document.getElementById('dashProgram').addEventListener('change', function () {
    const subSel = document.getElementById('dashSubProgram');
    const actSel = document.getElementById('dashActivity');
    subSel.innerHTML = '<option value="">Hotu-hotu</option>';
    actSel.innerHTML = '<option value="">Hotu-hotu</option>';
    if (this.value) {
        fetch(`{{ url('/api/cascade/sub-programs') }}/${this.value}`).then(r => r.json()).then(items => {
            items.forEach(i => subSel.add(new Option(i.full_label, i.id)));
            refreshDashboard();
        });
    } else {
        refreshDashboard();
    }
});

document.getElementById('dashSubProgram').addEventListener('change', function () {
    const actSel = document.getElementById('dashActivity');
    actSel.innerHTML = '<option value="">Hotu-hotu</option>';
    if (this.value) {
        fetch(`{{ url('/api/cascade/activities') }}/${this.value}`).then(r => r.json()).then(items => {
            items.forEach(i => actSel.add(new Option(i.full_label, i.id)));
            refreshDashboard();
        });
    } else {
        refreshDashboard();
    }
});

document.querySelectorAll('.dash-filter').forEach(el => {
    if (!['dashDirection', 'dashProgram', 'dashSubProgram'].includes(el.id)) {
        el.addEventListener('change', refreshDashboard);
    }
});

document.getElementById('resetFiltersBtn').addEventListener('click', function () {
    document.getElementById('dashboardFilterForm').reset();
    document.getElementById('dashDivision').innerHTML = '<option value="">Hotu-hotu</option>';
    document.getElementById('dashSubProgram').innerHTML = '<option value="">Hotu-hotu</option>';
    document.getElementById('dashActivity').innerHTML = '<option value="">Hotu-hotu</option>';
    refreshDashboard();
});

renderCharts(initialDashboard);
</script>
@endpush
