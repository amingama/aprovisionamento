@extends('layouts.app')

@section('title', 'Importasaun Excel INPUT_DATA')
@section('page_title', 'Importa Prosesu husi Excel (INPUT_DATA)')

@section('content')
<div class="card mb-4">
    <div class="card-header"><i class="bi bi-file-earmark-spreadsheet me-2 text-success"></i>Karrega Ficheiru Excel (<code>Aprovisonamento.xlsx</code> ka CSV)</div>
    <div class="card-body">
        <p class="small text-muted">
            Sistema identifika koluna sira husi naran kabesallu iha tahan <code>INPUT_DATA</code>, valida kampu obrigatóriu, data, valór USD, kódigu duplikadu no relasaun kaskata antes grava.
            <strong>Nota:</strong> Importa uluk <em>Master Data</em> iha <a href="{{ route('master_data.index') }}">Master Data</a> atu validasaun ierárkika (DIRESAUN → DIVIZAUN, KATEGORIA → RUBRIKA → SUB RUBRIKA) rekoñese kódigu sira.
        </p>

        <form method="POST" action="{{ route('import.preview') }}" enctype="multipart/form-data" class="row g-2 align-items-end">
            @csrf
            <div class="col-md-8">
                <label class="form-label small fw-semibold">Ficheiru Excel (.xlsx / .xls / .csv)</label>
                <input type="file" name="file" class="form-control" accept=".xlsx,.xls,.csv" required>
            </div>
            <div class="col-md-4">
                <button type="submit" class="btn btn-primary w-100"><i class="bi bi-search me-1"></i>Analiza no Pré-vizualiza</button>
            </div>
        </form>
    </div>
</div>

@if($preview)
@php $sum = $preview['summary']; @endphp
<div class="card">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <span class="fw-bold">Pré-vizualizasaun Importasaun</span>
        <div class="d-flex gap-2 small">
            <span class="badge bg-secondary">Totál: {{ $sum['total'] }}</span>
            <span class="badge bg-success">Válidu: {{ $sum['valid'] }}</span>
            <span class="badge bg-warning text-dark">Duplikadu: {{ $sum['duplicates'] }}</span>
            <span class="badge bg-danger">Erru: {{ $sum['errors'] }}</span>
        </div>
    </div>
    <div class="card-body">
        @if(!empty($preview['contains_mdrhc_sample']))
            <div class="alert alert-warning small">
                <i class="bi bi-exclamation-triangle-fill me-2"></i>
                <strong>Avizu Dadus Ezemplu:</strong> Deteta liña sira ho referénsia ba <em>Ministério do Desenvolvimento Rural e Habitação Comunitária (MDRHC)</em>. Sei la importa automatikamente sein ita-boot nia konfirmasaun eskluzivu.
            </div>
        @endif

        <form method="POST" action="{{ route('import.confirm') }}" class="mb-3 d-flex flex-wrap align-items-center gap-3">
            @csrf
            <input type="hidden" name="preview_id" value="{{ session('input_data_preview_id') }}">
            @if(!empty($preview['contains_mdrhc_sample']))
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="confirm_sample_import" value="1" id="confirmSampleCheck" required>
                    <label class="form-check-label small fw-semibold" for="confirmSampleCheck">Ha'u konfirma katak hakarak importa liña válidu sira husi ficheiru ida ne'e.</label>
                </div>
            @endif
            @if($sum['valid'] > 0)
                <button type="submit" class="btn btn-success"><i class="bi bi-check-circle me-1"></i>Importa {{ $sum['valid'] }} Liña Válidu (Ignora Inválidu/Duplikadu)</button>
            @else
                <span class="text-danger small fw-semibold">La iha liña válidu prontu atu importa. Korrige erru sira iha kraik.</span>
            @endif
        </form>

        <div class="table-responsive" style="max-height:520px;overflow-y:auto;">
            <table class="table table-sm table-bordered align-middle small mb-0">
                <thead class="table-dark sticky-top">
                    <tr>
                        <th>Liña Excel</th>
                        <th>Estadu</th>
                        <th>NO</th>
                        <th>Data Rejistu</th>
                        <th>CPV</th>
                        <th>DIRESAUN</th>
                        <th>NOME PROJECTO</th>
                        <th class="text-end">Ors. Orijinál</th>
                        <th>Erru / Validasaun</th>
                    </tr>
                </thead>
                <tbody>
                @foreach($preview['rows'] as $row)
                    @php $d = $row['data']; @endphp
                    <tr class="{{ $row['status'] === 'valid' ? '' : ($row['status'] === 'duplicate' ? 'table-warning' : 'table-danger') }}">
                        <td>{{ $row['excel_row'] }}</td>
                        <td>
                            @if($row['status'] === 'valid')<span class="badge bg-success">Válidu</span>
                            @elseif($row['status'] === 'duplicate')<span class="badge bg-warning text-dark">Duplikadu</span>
                            @else<span class="badge bg-danger">Erru</span>
                            @endif
                        </td>
                        <td>{{ $d['no'] ?? '-' }}</td>
                        <td>{{ $d['data_registo_iha_sistema'] ?? '-' }}</td>
                        <td>{{ $d['numero_cpv'] ?? '-' }}</td>
                        <td>{{ $d['direction_label'] }}</td>
                        <td>{{ $d['nome_projecto'] ?? '-' }}</td>
                        <td class="text-end">${{ number_format((float)$d['orcamento_original'], 2) }}</td>
                        <td class="text-danger">
                            @if(!empty($row['errors']))
                                <ul class="mb-0 ps-3">
                                    @foreach($row['errors'] as $err)<li>{{ $err }}</li>@endforeach
                                </ul>
                            @else
                                <span class="text-success">OK</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endif
@endsection
