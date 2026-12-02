@extends('layouts.app')
@section('title', $sectionTitle)
@section('page_title', $sectionTitle)

@section('content')
<div class="card mb-3">
    <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div class="btn-group btn-group-sm flex-wrap">
            <a href="{{ route('contracts.index') }}" class="btn btn-outline-primary {{ !$section ? 'active' : '' }}">Dadus Kontratu</a>
            <a href="{{ route('contracts.index', 'inicio') }}" class="btn btn-outline-primary {{ $section === 'inicio' ? 'active' : '' }}">Data Hahú</a>
            <a href="{{ route('contracts.index', 'termino') }}" class="btn btn-outline-primary {{ $section === 'termino' ? 'active' : '' }}">Data Remata</a>
            <a href="{{ route('contracts.index', 'contagem') }}" class="btn btn-outline-primary {{ $section === 'contagem' ? 'active' : '' }}">Kontajen Regresiva</a>
            <a href="{{ route('contracts.index', 'alteracao') }}" class="btn btn-outline-primary {{ $section === 'alteracao' ? 'active' : '' }}">Alterasaun Data</a>
        </div>
        <form method="GET" class="d-flex gap-2">
            <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Buka kontratu...">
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
                    <th>FORNESEDÓR (VENDOR)</th>
                    <th>HAHÚ (AA)</th>
                    <th>REMATA (AB)</th>
                    <th>TOTAL LORON (AC)</th>
                    <th>CONTAJEN REGRESIVA (AD)</th>
                    <th>ALTERASAUN DATA (AE)</th>
                    <th>CONTAJEN ALT. (AF)</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
            @forelse($processes as $p)
                @php
                    $c = $p->contract;
                    $cd = $calculator->calculateCountdown($c?->data_remata_kontratu);
                    $acd = $calculator->calculateCountdown($c?->alterasaun_data);
                @endphp
                <tr>
                    <td class="fw-bold">{{ $p->no }}</td>
                    <td>{{ $p->nome_projecto }}</td>
                    <td>{{ $p->company?->name ?? $p->vendor_name_snapshot ?? '-' }}</td>
                    <td>{{ $c?->data_hahu_kontratu?->format('d/m/Y') ?? '-' }}</td>
                    <td>{{ $c?->data_remata_kontratu?->format('d/m/Y') ?? '-' }}</td>
                    <td>{{ $c?->total_loron_kontratu_label ?? '-' }}</td>
                    <td>@if($cd['label'])<span class="badge bg-{{ $cd['alert_level'] }}">{{ $cd['label'] }}</span>@else - @endif</td>
                    <td>{{ $c?->alterasaun_data?->format('d/m/Y') ?? '-' }}</td>
                    <td>@if($acd['label'])<span class="badge bg-{{ $acd['alert_level'] }}">{{ $acd['label'] }}</span>@else - @endif</td>
                    <td class="text-end"><a href="{{ route('processes.show', $p) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye"></i></a></td>
                </tr>
            @empty
                <tr><td colspan="10" class="text-center text-muted py-4">La iha kontratu rejistadu.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if($processes->hasPages())<div class="card-footer">{{ $processes->links('pagination::bootstrap-5') }}</div>@endif
</div>
@endsection
