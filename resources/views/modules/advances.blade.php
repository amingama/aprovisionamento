@extends('layouts.app')
@section('title', $sectionTitle)
@section('page_title', $sectionTitle)

@section('content')
<div class="card mb-3">
    <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div class="btn-group btn-group-sm">
            <a href="{{ route('advances.index', 'valor') }}" class="btn btn-outline-primary {{ $section === 'valor' ? 'active' : '' }}">Valór Pedidu (T)</a>
            <a href="{{ route('advances.index', 'data') }}" class="btn btn-outline-primary {{ $section === 'data' ? 'active' : '' }}">Data Pagamentu (U)</a>
            <a href="{{ route('advances.index', 'percentagem') }}" class="btn btn-outline-primary {{ $section === 'percentagem' ? 'active' : '' }}">Persentajen (V)</a>
        </div>
        <form method="GET" class="d-flex gap-2">
            <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Buka...">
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
                    <th>NOME PROJECTO</th>
                    <th>KATEGORIA (H)</th>
                    <th>MODALIDADE (AO)</th>
                    <th class="text-end">ORCAMENTO CONTRATO (N)</th>
                    <th class="text-end">VALOR PEDIDU (T)</th>
                    <th>DATA PAGO (U)</th>
                    <th class="text-center">PORCENTO (V)</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
            @forelse($processes as $p)
                <tr>
                    <td class="fw-bold">{{ $p->no }}</td>
                    <td>{{ $p->nome_projecto }}</td>
                    <td>{{ $p->budgetCategory?->full_label ?? '-' }}</td>
                    <td>{{ $p->categoria ?? '-' }}</td>
                    <td class="text-end">{{ $p->financialRecord?->orcamento_contrato !== null ? '$' . number_format((float)$p->financialRecord->orcamento_contrato, 2) : '' }}</td>
                    <td class="text-end fw-bold text-primary">{{ $p->advance?->valor_pedidu_adiantamento !== null ? '$' . number_format((float)$p->advance->valor_pedidu_adiantamento, 2) : '' }}</td>
                    <td>{{ $p->advance?->data_pago_adiantamento?->format('d/m/Y') ?? '-' }}</td>
                    <td class="text-center">{{ $p->advance?->porcento_adiantamento !== null ? number_format((float)$p->advance->porcento_adiantamento, 0) . '%' : '-' }}</td>
                    <td class="text-end"><a href="{{ route('processes.show', $p) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye"></i></a></td>
                </tr>
            @empty
                <tr><td colspan="9" class="text-center text-muted py-4">La iha rejistu.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if($processes->hasPages())<div class="card-footer">{{ $processes->links('pagination::bootstrap-5') }}</div>@endif
</div>
@endsection
