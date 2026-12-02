@extends('layouts.app')

@section('title', $currentTitle)
@section('page_title', 'Módulu Relatóriu Institusionál')

@section('content')
@php $u = auth()->user(); @endphp

<div class="row g-3">
    <!-- Katálogu Relatóriu (Relatóriu 24) -->
    <div class="col-lg-3">
        <div class="card">
            <div class="card-header"><i class="bi bi-list-check me-2 text-primary"></i>Relatóriu 24</div>
            <div class="list-group list-group-flush small" style="max-height:72vh;overflow-y:auto;">
                @foreach($reports as $slug => $label)
                    <a href="{{ route('reports.index', $slug) }}"
                       class="list-group-item list-group-item-action {{ $currentType === $slug ? 'active fw-semibold' : '' }}">
                        {{ $label }}
                    </a>
                @endforeach
            </div>
        </div>
    </div>

    <!-- Konteúdu Relatóriu -->
    <div class="col-lg-9">
        <div class="card mb-3">
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <span class="fw-bold">{{ $currentTitle }}</span>
                @if($u->hasPermission('relatorios', 'export'))
                <div class="d-flex gap-2">
                    <a href="{{ route('reports.export.excel', array_merge(['type' => $currentType], request()->query())) }}" class="btn btn-sm btn-success">
                        <i class="bi bi-file-earmark-excel me-1"></i>Esporta Excel
                    </a>
                    <a href="{{ route('reports.export.pdf', array_merge(['type' => $currentType], request()->query())) }}" class="btn btn-sm btn-danger">
                        <i class="bi bi-file-earmark-pdf me-1"></i>Esporta PDF
                    </a>
                </div>
                @endif
            </div>
            <div class="card-body">
                <form method="GET" action="{{ route('reports.index', $currentType) }}" class="row g-2 align-items-end">
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold mb-1">Buka</label>
                        <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="NO, CPV, PR, Projetu...">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold mb-1">Diresaun</label>
                        <select name="direction_id" class="form-select form-select-sm">
                            <option value="">Hotu</option>
                            @foreach($directions as $d)<option value="{{ $d->id }}" @selected(request('direction_id')==$d->id)>{{ $d->full_label }}</option>@endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold mb-1">Kategoria</label>
                        <select name="budget_category_id" class="form-select form-select-sm">
                            <option value="">Hotu</option>
                            @foreach($categories as $c)<option value="{{ $c->id }}" @selected(request('budget_category_id')==$c->id)>{{ $c->full_label }}</option>@endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold mb-1">Estadu</label>
                        <select name="workflow_status" class="form-select form-select-sm">
                            <option value="">Hotu</option>
                            @foreach($statuses as $st)<option value="{{ $st }}" @selected(request('workflow_status')==$st)>{{ $st }}</option>@endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold mb-1">Ordena</label>
                        <select name="sort_dir" class="form-select form-select-sm">
                            <option value="desc" @selected(request('sort_dir','desc')==='desc')>Foun liu</option>
                            <option value="asc" @selected(request('sort_dir')==='asc')>Tuan liu</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold mb-1">Husi Data</label>
                        <input type="date" name="date_from" value="{{ request('date_from') }}" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold mb-1">To'o Data</label>
                        <input type="date" name="date_to" value="{{ request('date_to') }}" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold mb-1">Fornesedór</label>
                        <select name="company_id" class="form-select form-select-sm">
                            <option value="">Hotu</option>
                            @foreach($companies as $co)<option value="{{ $co->id }}" @selected(request('company_id')==$co->id)>{{ $co->name }}</option>@endforeach
                        </select>
                    </div>
                    <div class="col-md-2 d-flex gap-1">
                        <button class="btn btn-sm btn-primary flex-grow-1">Aplika</button>
                        <a href="{{ route('reports.index', $currentType) }}" class="btn btn-sm btn-outline-secondary">Hamoos</a>
                    </div>
                </form>
            </div>
        </div>

        <!-- Totais -->
        <div class="row g-2 mb-3 small">
            <div class="col-6 col-md-3"><div class="card p-2"><div class="text-muted">Rejistu</div><div class="fw-bold fs-6">{{ $totals['count'] }}</div></div></div>
            <div class="col-6 col-md-3"><div class="card p-2"><div class="text-muted">Orsamentu Kontratu</div><div class="fw-bold fs-6 text-primary">${{ number_format($totals['orcamento_contrato'], 2) }}</div></div></div>
            <div class="col-6 col-md-3"><div class="card p-2"><div class="text-muted">Gasta / Selu Ona</div><div class="fw-bold fs-6 text-success">${{ number_format($totals['selu_ona_actual'], 2) }}</div></div></div>
            <div class="col-6 col-md-3"><div class="card p-2"><div class="text-muted">Balansu Totál</div><div class="fw-bold fs-6">${{ number_format($totals['balanco'], 2) }}</div></div></div>
        </div>

        <!-- Subtotais Agrupados -->
        @if(!empty($groupedSummary))
        <div class="card mb-3">
            <div class="card-header">Subtotál Agrupadu (USD)</div>
            <div class="table-responsive">
                <table class="table table-sm table-bordered mb-0 small">
                    <thead class="table-light">
                        <tr><th>Grupu</th><th class="text-center">Ktd</th><th class="text-end">Ors. Orijinál</th><th class="text-end">Ors. Kontratu</th><th class="text-end">Gasta</th><th class="text-end">Balansu</th></tr>
                    </thead>
                    <tbody>
                    @foreach($groupedSummary as $gs)
                        <tr>
                            <td class="fw-semibold">{{ $gs['label'] }}</td>
                            <td class="text-center">{{ $gs['count'] }}</td>
                            <td class="text-end">${{ number_format($gs['orcamento_original'], 2) }}</td>
                            <td class="text-end fw-semibold">${{ number_format($gs['orcamento_contrato'], 2) }}</td>
                            <td class="text-end">${{ number_format($gs['gasta'], 2) }}</td>
                            <td class="text-end">${{ number_format($gs['balanco'], 2) }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif

        <!-- Tabela Detalle -->
        <div class="card">
            <div class="table-responsive">
                <table class="table table-hover table-striped align-middle mb-0 small">
                    <thead class="table-dark">
                        <tr>
                            <th>NO</th>
                            <th>DATA</th>
                            <th>CPV</th>
                            <th>DIRESAUN</th>
                            <th>NOME PROJECTO</th>
                            <th class="text-end">ORCAMENTO CONTRATO</th>
                            <th class="text-end">GASTA</th>
                            <th class="text-end">BALANCO</th>
                            <th class="text-end">EZEK. %</th>
                            <th class="text-center">S</th>
                            <th>ASSINATURA</th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse($processes as $p)
                        @php $fin = $p->financialRecord; $meta = \App\Services\FinancialCalculatorService::performanceColorMeta($fin?->klasifikasaun_desenpenho); @endphp
                        <tr>
                            <td class="fw-bold"><a href="{{ route('processes.show', $p) }}">{{ $p->no }}</a></td>
                            <td>{{ $p->data_registo_iha_sistema?->format('d/m/Y') }}</td>
                            <td>{{ $p->numero_cpv ?? '-' }}</td>
                            <td>{{ $p->direction?->name ?? '-' }}</td>
                            <td>{{ $p->nome_projecto }}</td>
                            <td class="text-end">${{ number_format((float)($fin?->orcamento_contrato ?? 0), 2) }}</td>
                            <td class="text-end">${{ number_format((float)($fin?->gasta ?? 0), 2) }}</td>
                            <td class="text-end">${{ number_format((float)($fin?->balanco ?? 0), 2) }}</td>
                            <td class="text-end">{{ $fin?->prosesu_ezekusaun !== null ? number_format((float)$fin->prosesu_ezekusaun, 2) . '%' : '-' }}</td>
                            <td class="text-center">
                                @if($fin?->klasifikasaun_desenpenho)
                                    <span class="perf-swatch" style="width:16px;height:16px;background-color:{{ $meta['hex'] }};"></span>
                                @endif
                            </td>
                            <td>{{ $p->assinatura ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="11" class="text-center text-muted py-4">La iha dadus ba relatóriu ida ne'e.</td></tr>
                    @endforelse
                    </tbody>
                    <tfoot class="table-light fw-bold">
                        <tr>
                            <td colspan="5">TOTÁL JERÁL (USD)</td>
                            <td class="text-end">${{ number_format($totals['orcamento_contrato'], 2) }}</td>
                            <td class="text-end">${{ number_format($totals['gasta'], 2) }}</td>
                            <td class="text-end">${{ number_format($totals['balanco'], 2) }}</td>
                            <td colspan="3">Adiant: ${{ number_format($totals['adiantamento'], 2) }} | Reten: ${{ number_format($totals['retencao'], 2) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
            @if($processes->hasPages())<div class="card-footer">{{ $processes->links('pagination::bootstrap-5') }}</div>@endif
        </div>
    </div>
</div>
@endsection
