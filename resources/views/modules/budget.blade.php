@extends('layouts.app')
@section('title', $sectionTitle)
@section('page_title', $sectionTitle)

@section('content')
<div class="card mb-3">
    <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div class="btn-group btn-group-sm flex-wrap">
            <a href="{{ route('budget.index', 'original') }}" class="btn btn-outline-primary {{ $section === 'original' ? 'active' : '' }}">Orsamentu Orijinál</a>
            <a href="{{ route('budget.index', 'alteracao') }}" class="btn btn-outline-primary {{ $section === 'alteracao' ? 'active' : '' }}">Alterasaun</a>
            <a href="{{ route('budget.index', 'contrato') }}" class="btn btn-outline-primary {{ $section === 'contrato' ? 'active' : '' }}">Orsamentu Kontratu</a>
            <a href="{{ route('budget.index', 'gasta') }}" class="btn btn-outline-primary {{ $section === 'gasta' ? 'active' : '' }}">Gasta</a>
            <a href="{{ route('budget.index', 'selu-ona') }}" class="btn btn-outline-primary {{ $section === 'selu-ona' ? 'active' : '' }}">Selu Ona</a>
            <a href="{{ route('budget.index', 'balanco') }}" class="btn btn-outline-primary {{ $section === 'balanco' ? 'active' : '' }}">Balansu</a>
        </div>
        <form method="GET" class="d-flex gap-2">
            <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Buka prosesu...">
            <button class="btn btn-sm btn-primary">Filtra</button>
        </form>
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover table-striped align-middle mb-0 small">
            <thead class="table-dark">
                <tr>
                    <th>NO</th>
                    <th>CPV</th>
                    <th>DIRESAUN</th>
                    <th>NOME PROJECTO</th>
                    <th class="text-end">ORCAMENTO ORIGINAL (L)</th>
                    <th class="text-end">+/- ORCAMENTO (M)</th>
                    <th class="text-end">ORCAMENTO CONTRATO (N)</th>
                    <th class="text-end">GASTA (O)</th>
                    <th class="text-end">SELU ONA (P)</th>
                    <th class="text-end">BALANCO (Q)</th>
                    <th class="text-end">EZEK. (R)</th>
                    <th class="text-center">KÓR (S)</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
            @forelse($processes as $p)
                @php $fin = $p->financialRecord; $meta = \App\Services\FinancialCalculatorService::performanceColorMeta($fin?->klasifikasaun_desenpenho); @endphp
                <tr>
                    <td class="fw-bold">{{ $p->no }}</td>
                    <td>{{ $p->numero_cpv ?? '-' }}</td>
                    <td>{{ $p->direction?->name ?? '-' }}</td>
                    <td>{{ $p->nome_projecto }}</td>
                    <td class="text-end">${{ number_format((float)($fin?->orcamento_original ?? 0), 2) }}</td>
                    <td class="text-end">${{ number_format((float)($fin?->alteracao_orcamento ?? 0), 2) }}</td>
                    <td class="text-end fw-bold">{{ $fin?->orcamento_contrato !== null ? '$' . number_format((float)$fin->orcamento_contrato, 2) : '' }}</td>
                    <td class="text-end">{{ $fin?->gasta !== null ? '$' . number_format((float)$fin->gasta, 2) : '' }}</td>
                    <td class="text-end">{{ $fin?->selu_ona_actual !== null ? '$' . number_format((float)$fin->selu_ona_actual, 2) : '' }}</td>
                    <td class="text-end {{ ($fin?->balanco ?? 0) < 0 ? 'text-danger fw-bold' : '' }}">{{ $fin?->balanco !== null ? '$' . number_format((float)$fin->balanco, 2) : '' }}</td>
                    <td class="text-end">{{ $fin?->prosesu_ezekusaun !== null ? number_format((float)$fin->prosesu_ezekusaun, 2) . '%' : '' }}</td>
                    <td class="text-center">
                        @if($fin?->klasifikasaun_desenpenho)
                            <span class="perf-swatch {{ $fin->klasifikasaun_desenpenho === 'alert' ? 'perf-alert' : '' }}" style="background-color:{{ $meta['hex'] }};" title="{{ $meta['label'] }}"></span>
                        @endif
                    </td>
                    <td class="text-end"><a href="{{ route('processes.show', $p) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye"></i></a></td>
                </tr>
            @empty
                <tr><td colspan="13" class="text-center text-muted py-4">La iha rejistu.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if($processes->hasPages())<div class="card-footer">{{ $processes->links('pagination::bootstrap-5') }}</div>@endif
</div>
@endsection
