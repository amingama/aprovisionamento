@extends('layouts.app')

@section('title', $scopeTitle)
@section('page_title', $scopeTitle)

@section('content')
@php $u = auth()->user(); @endphp

<div class="card mb-3">
    <div class="card-body">
        <form method="GET" action="{{ url()->current() }}" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small fw-semibold mb-1">Buka</label>
                <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="NO, CPV, PR, PO, Projetu, Fornesedór...">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold mb-1">Diresaun</label>
                <select name="direction_id" class="form-select form-select-sm">
                    <option value="">Hotu-hotu</option>
                    @foreach($directions as $d)
                        <option value="{{ $d->id }}" @selected(request('direction_id') == $d->id)>{{ $d->full_label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold mb-1">Kategoria</label>
                <select name="budget_category_id" class="form-select form-select-sm">
                    <option value="">Hotu-hotu</option>
                    @foreach($categories as $c)
                        <option value="{{ $c->id }}" @selected(request('budget_category_id') == $c->id)>{{ $c->full_label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold mb-1">Estadu</label>
                <select name="workflow_status" class="form-select form-select-sm">
                    <option value="">Hotu-hotu</option>
                    @foreach($statuses as $st)
                        <option value="{{ $st }}" @selected(request('workflow_status') == $st)>{{ $st }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-sm btn-primary flex-grow-1"><i class="bi bi-search"></i> Filtra</button>
                <a href="{{ url()->current() }}" class="btn btn-sm btn-outline-secondary" title="Hamoos"><i class="bi bi-x-lg"></i></a>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <span><i class="bi bi-table me-2 text-primary"></i>{{ $scopeTitle }} ({{ $processes->total() }})</span>
        <div class="d-flex gap-2">
            @if($u->hasPermission('aprovisionamento', 'export'))
                <a href="{{ route('processes.export.excel', array_merge(['scope' => $scope], request()->query())) }}" class="btn btn-sm btn-success">
                    <i class="bi bi-file-earmark-excel me-1"></i>Excel
                </a>
                <a href="{{ route('processes.export.pdf', array_merge(['scope' => $scope], request()->query())) }}" class="btn btn-sm btn-danger">
                    <i class="bi bi-file-earmark-pdf me-1"></i>PDF
                </a>
            @endif
            @if($u->hasPermission('aprovisionamento', 'create'))
                <a href="{{ route('processes.create') }}" class="btn btn-sm btn-primary">
                    <i class="bi bi-plus-lg me-1"></i>Prosesu Foun
                </a>
            @endif
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-hover table-striped align-middle mb-0 small">
            <thead class="table-dark">
                <tr>
                    <th>NO</th>
                    <th>DATA REJISTU</th>
                    <th>CPV / PR</th>
                    <th>DIRESAUN</th>
                    <th>NOME PROJECTO</th>
                    <th class="text-end">ORÇ. CONTRATO</th>
                    <th class="text-end">GASTA</th>
                    <th class="text-end">BALANCO</th>
                    <th class="text-end">EZEK. (%)</th>
                    <th class="text-center" title="Koluna S - Kór de'it">DESEMP. (S)</th>
                    <th>ASSINATURA</th>
                    <th>ESTADU</th>
                    <th class="text-end">ASAUN</th>
                </tr>
            </thead>
            <tbody>
            @forelse($processes as $p)
                @php
                    $fin = $p->financialRecord;
                    $perfMeta = \App\Services\FinancialCalculatorService::performanceColorMeta($fin?->klasifikasaun_desenpenho);
                @endphp
                <tr>
                    <td class="fw-bold">{{ $p->no }}</td>
                    <td>{{ $p->data_registo_iha_sistema?->format('d/m/Y') }}</td>
                    <td>
                        <div class="fw-semibold">{{ $p->numero_cpv ?? '-' }}</div>
                        <div class="text-muted" style="font-size:0.75rem;">{{ $p->numero_pr ?? '-' }}</div>
                    </td>
                    <td>{{ $p->direction?->name ?? '-' }}</td>
                    <td>
                        <div class="fw-semibold text-truncate" style="max-width:220px;" title="{{ $p->nome_projecto }}">{{ $p->nome_projecto }}</div>
                        <div class="text-muted" style="font-size:0.75rem;">{{ $p->company?->name ?? $p->vendor_name_snapshot ?? 'Laiha fornesedór' }}</div>
                    </td>
                    <td class="text-end fw-semibold">
                        {{ $fin?->orcamento_contrato !== null ? '$' . number_format((float)$fin->orcamento_contrato, 2) : '' }}
                    </td>
                    <td class="text-end">
                        {{ $fin?->gasta !== null ? '$' . number_format((float)$fin->gasta, 2) : '' }}
                    </td>
                    <td class="text-end {{ ($fin?->balanco ?? 0) < 0 ? 'text-danger fw-bold' : '' }}">
                        {{ $fin?->balanco !== null ? '$' . number_format((float)$fin->balanco, 2) : '' }}
                    </td>
                    <td class="text-end">
                        {{ $fin?->prosesu_ezekusaun !== null ? number_format((float)$fin->prosesu_ezekusaun, 2) . '%' : '' }}
                    </td>
                    <td class="text-center">
                        @if($fin?->klasifikasaun_desenpenho)
                            <span class="perf-swatch {{ $fin->klasifikasaun_desenpenho === 'alert' ? 'perf-alert' : '' }}"
                                  style="background-color: {{ $perfMeta['hex'] }};"
                                  title="{{ $perfMeta['label'] }}"
                                  aria-label="{{ $perfMeta['label'] }}"></span>
                        @endif
                    </td>
                    <td>
                        @if($p->assinatura)
                            <span class="badge {{ $p->assinatura === 'MINISTRO' ? 'bg-danger-subtle text-danger border border-danger-subtle' : 'bg-info-subtle text-info-emphasis border border-info-subtle' }}">
                                {{ $p->assinatura }}
                            </span>
                        @endif
                    </td>
                    <td>
                        <span class="badge bg-secondary-subtle text-dark border">{{ $p->workflow_status }}</span>
                    </td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('processes.show', $p) }}" class="btn btn-sm btn-outline-primary" title="Haree"><i class="bi bi-eye"></i></a>
                        @if($u->hasPermission('aprovisionamento', 'edit') && (!$u->isUser() || $p->created_by === $u->id))
                            <a href="{{ route('processes.edit', $p) }}" class="btn btn-sm btn-outline-warning" title="Edita"><i class="bi bi-pencil"></i></a>
                        @endif
                        <a href="{{ route('processes.print', $p) }}" target="_blank" class="btn btn-sm btn-outline-dark" title="Imprime"><i class="bi bi-printer"></i></a>
                        @if($u->hasPermission('aprovisionamento', 'export'))
                            <a href="{{ route('processes.export.excel', ['search' => $p->no]) }}" class="btn btn-sm btn-outline-success" title="Esporta"><i class="bi bi-download"></i></a>
                        @endif
                        <a href="{{ route('processes.show', $p) }}#history" class="btn btn-sm btn-outline-info" title="Haree Istória"><i class="bi bi-clock-history"></i></a>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="13" class="text-center text-muted py-4">Laiha prosesu aprovizionamentu ne'ebé hetan.</td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if($processes->hasPages())
        <div class="card-footer">{{ $processes->links('pagination::bootstrap-5') }}</div>
    @endif
</div>
@endsection
