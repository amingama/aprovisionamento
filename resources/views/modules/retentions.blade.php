@extends('layouts.app')
@section('title', $sectionTitle)
@section('page_title', $sectionTitle)

@section('content')
<div class="card mb-3">
    <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div class="btn-group btn-group-sm">
            <a href="{{ route('retentions.index', 'valor') }}" class="btn btn-outline-primary {{ $section === 'valor' ? 'active' : '' }}">Valór Retensaun (W)</a>
            <a href="{{ route('retentions.index', 'pagamento') }}" class="btn btn-outline-primary {{ $section === 'pagamento' ? 'active' : '' }}">Pagamentu Retensaun (X & Y)</a>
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
                    <th class="text-end">ORCAMENTO CONTRATO (N)</th>
                    <th class="text-end">VALOR RETENSAUN (W)</th>
                    <th>PAGAMENTO (X)</th>
                    <th>DATA PAGO (Y)</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
            @forelse($processes as $p)
                <tr>
                    <td class="fw-bold">{{ $p->no }}</td>
                    <td>{{ $p->nome_projecto }}</td>
                    <td>{{ $p->budgetCategory?->full_label ?? '-' }}</td>
                    <td class="text-end">{{ $p->financialRecord?->orcamento_contrato !== null ? '$' . number_format((float)$p->financialRecord->orcamento_contrato, 2) : '' }}</td>
                    <td class="text-end fw-bold text-primary">{{ $p->retention?->valor_retensaun !== null ? '$' . number_format((float)$p->retention->valor_retensaun, 2) : '' }}</td>
                    <td>{{ $p->retention?->pagamento_ba_retensaun ?? '-' }}</td>
                    <td>{{ $p->retention?->data_pago_retensaun?->format('d/m/Y') ?? '-' }}</td>
                    <td class="text-end"><a href="{{ route('processes.show', $p) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye"></i></a></td>
                </tr>
            @empty
                <tr><td colspan="8" class="text-center text-muted py-4">La iha rejistu.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if($processes->hasPages())<div class="card-footer">{{ $processes->links('pagination::bootstrap-5') }}</div>@endif
</div>
@endsection
