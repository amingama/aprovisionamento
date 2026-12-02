@extends('layouts.app')

@section('title', 'Master Data - ' . $currentMeta['label'])
@section('page_title', 'Jestaun Master Data')

@section('content')
@php $u = auth()->user(); @endphp

<!-- Nota Institusionál ba Dadus Ofisiál MI -->
<div class="alert alert-info small d-flex align-items-center justify-content-between flex-wrap gap-2">
    <div>
        <i class="bi bi-info-circle-fill me-2"></i>
        <strong>Nota Institusionál:</strong> Ficheiru <code>Aprovisonamento.xlsx</code> iha dadus ezemplu husi MDRHC. Importa ka rejista dadus ofisiál husi <strong>Ministériu Interiór</strong> liuhusi módulu iha kraik (ho pré-vizualizasaun obrigatóriu).
    </div>
</div>

<!-- Kartaun Importasaun Master Data -->
@if($u->hasPermission('master_data', 'create'))
<div class="card mb-3">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-file-earmark-arrow-up me-2 text-primary"></i>Importa Master Data (Excel .xlsx / CSV)</span>
    </div>
    <div class="card-body">
        <form method="POST" action="{{ route('master_data.import.preview') }}" enctype="multipart/form-data" class="row g-2 align-items-end">
            @csrf
            <div class="col-md-5">
                <label class="form-label small fw-semibold mb-1">Ficheiru Excel ka CSV</label>
                <input type="file" name="file" class="form-control form-control-sm" accept=".xlsx,.xls,.csv" required>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold mb-1">Entidade Alvu (ba CSV ho tahan ida)</label>
                <select name="target_entity" class="form-select form-select-sm">
                    <option value="">Detesaun automátika (Workbook Aprovisonamento.xlsx)</option>
                    @foreach($entities as $key => $meta)
                        <option value="{{ $key }}">{{ $meta['label'] }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-sm btn-primary w-100"><i class="bi bi-eye me-1"></i>Pré-vizualiza Importasaun</button>
            </div>
        </form>

        @if(!empty($importPreview))
        <div class="mt-3 p-3 border rounded bg-light">
            <h6 class="fw-bold mb-2">Pré-vizualizasaun Importasaun Master Data</h6>
            @if($importPreview['contains_mdrhc_sample'])
                <div class="alert alert-warning small">
                    <i class="bi bi-exclamation-triangle-fill me-1"></i>
                    <strong>Avizu:</strong> Deteta dadus ezemplu husi <em>Ministério do Desenvolvimento Rural e Habitação Comunitária (MDRHC)</em> iha ficheiru ida ne'e.
                </div>
            @endif
            <div class="table-responsive mb-2">
                <table class="table table-sm table-bordered bg-white small mb-0">
                    <thead><tr><th>Entidade</th><th>Válidu</th><th>Duplikadu Ignoradu</th><th>Erru</th></tr></thead>
                    <tbody>
                    @foreach($importPreview['entities'] as $eKey => $eData)
                        <tr>
                            <td class="fw-semibold">{{ $entities[$eKey]['label'] ?? $eKey }}</td>
                            <td class="text-success fw-bold">{{ $eData['valid_count'] }}</td>
                            <td class="text-warning-emphasis">{{ $eData['duplicates'] }}</td>
                            <td class="text-danger">{{ count($eData['errors']) }}
                                @if(!empty($eData['errors']))
                                    <div class="small">{{ implode(' | ', array_slice($eData['errors'], 0, 3)) }}</div>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <form method="POST" action="{{ route('master_data.import.confirm') }}" class="d-flex flex-wrap align-items-center gap-3">
                @csrf
                @if($importPreview['contains_mdrhc_sample'])
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="confirm_official" value="1" id="confirmOfficialMd" required>
                        <label class="form-check-label small fw-semibold" for="confirmOfficialMd">Ha'u konfirma katak hakarak importa duni rejistu Master Data sira ne'e.</label>
                    </div>
                @endif
                <button type="submit" class="btn btn-sm btn-success"><i class="bi bi-check2-circle me-1"></i>Konfirma no Grava Master Data</button>
            </form>
        </div>
        @endif
    </div>
</div>
@endif

<!-- Separadór ba Entidade Master Data 11 -->
<ul class="nav nav-tabs mb-3 small fw-semibold">
    @foreach($entities as $key => $meta)
        <li class="nav-item">
            <a class="nav-link {{ $currentEntity === $key ? 'active' : '' }}" href="{{ route('master_data.index', $key) }}">{{ $meta['label'] }}</a>
        </li>
    @endforeach
</ul>

<div class="card mb-3">
    <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-2">
        <form method="GET" class="d-flex gap-2">
            <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Buka iha {{ $currentMeta['label'] }}...">
            <button class="btn btn-sm btn-primary">Filtra</button>
        </form>
        @if($u->hasPermission('master_data', 'create'))
            <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#newMasterModal">
                <i class="bi bi-plus-lg me-1"></i>Aumenta {{ $currentMeta['label'] }}
            </button>
        @endif
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover table-striped align-middle mb-0 small">
            <thead class="table-dark">
                <tr>
                    @if($currentEntity === 'companies')
                        <th>NARAN</th><th>TELEFONE</th><th>HELA FATIN</th><th>ESTADU</th>
                    @else
                        @if($currentMeta['parent'])<th>INAN / SUPERIÓR</th>@endif
                        <th>KÓDIGU</th>
                        <th>NARAN</th>
                        <th>LABEL KOMPLETU</th>
                        <th>ESTADU</th>
                    @endif
                    <th class="text-center">PROSESU</th>
                    <th class="text-end">ASAUN</th>
                </tr>
            </thead>
            <tbody>
            @forelse($items as $item)
                <tr>
                    @if($currentEntity === 'companies')
                        <td class="fw-semibold">{{ $item->name }}</td>
                        <td>{{ $item->phone ?? '-' }}</td>
                        <td>{{ $item->address ?? '-' }}</td>
                        <td><span class="badge {{ $item->status === 'active' ? 'bg-success' : 'bg-secondary' }}">{{ $item->status === 'active' ? 'Ativu' : 'Inativu' }}</span></td>
                    @else
                        @if($currentMeta['parent'])
                            <td class="text-muted">
                                @if($currentEntity === 'divisions') {{ $item->direction?->full_label }}
                                @elseif($currentEntity === 'sub_programs') {{ $item->program?->full_label }}
                                @elseif($currentEntity === 'activities') {{ $item->subProgram?->full_label }}
                                @elseif($currentEntity === 'rubrics') {{ $item->budgetCategory?->full_label }}
                                @elseif($currentEntity === 'sub_rubrics') {{ $item->rubric?->full_label }}
                                @endif
                            </td>
                        @endif
                        <td class="fw-bold">{{ $item->code }}</td>
                        <td>{{ $item->name }}</td>
                        <td>{{ $item->full_label }}</td>
                        <td><span class="badge {{ $item->is_active ? 'bg-success' : 'bg-secondary' }}">{{ $item->is_active ? 'Ativu' : 'Inativu' }}</span></td>
                    @endif
                    <td class="text-center">{{ $item->procurement_processes_count }}</td>
                    <td class="text-end text-nowrap">
                        @if($u->hasPermission('master_data', 'edit'))
                            <button class="btn btn-sm btn-outline-warning" data-bs-toggle="modal" data-bs-target="#editMd{{ $item->id }}"><i class="bi bi-pencil"></i></button>
                        @endif
                        @if($u->hasPermission('master_data', 'delete'))
                            <form method="POST" action="{{ route('master_data.destroy', [$currentEntity, $item->id]) }}" class="d-inline" onsubmit="return confirm('Konfirma hamoos ka dezativa rejistu ida ne\'e?')">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center text-muted py-4">La iha rejistu iha {{ $currentMeta['label'] }}.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if($items->hasPages())<div class="card-footer">{{ $items->links('pagination::bootstrap-5') }}</div>@endif
</div>

@if($u->hasPermission('master_data', 'edit'))
@foreach($items as $item)
<div class="modal fade" id="editMd{{ $item->id }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="{{ route('master_data.update', [$currentEntity, $item->id]) }}">
                @csrf @method('PUT')
                <div class="modal-header"><h6 class="modal-title fw-bold">Edita {{ $currentMeta['label'] }}</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body row g-2">
                    @if($currentEntity === 'companies')
                        <div class="col-12"><label class="form-label small fw-semibold">Naran *</label><input type="text" name="name" value="{{ $item->name }}" class="form-control" required></div>
                        <div class="col-6"><label class="form-label small fw-semibold">Telefone</label><input type="text" name="phone" value="{{ $item->phone }}" class="form-control"></div>
                        <div class="col-6"><label class="form-label small fw-semibold">Estadu</label><select name="status" class="form-select"><option value="active" @selected($item->status==='active')>Ativu</option><option value="inactive" @selected($item->status==='inactive')>Inativu</option></select></div>
                        <div class="col-12"><label class="form-label small fw-semibold">Hela Fatin</label><input type="text" name="address" value="{{ $item->address }}" class="form-control"></div>
                    @else
                        @if($currentMeta['parent'])
                            <div class="col-12">
                                <label class="form-label small fw-semibold">Superiór *</label>
                                <select name="{{ $currentMeta['parent'] }}" class="form-select" required>
                                    @foreach($parents as $par)
                                        <option value="{{ $par->id }}" @selected($item->{$currentMeta['parent']} == $par->id)>{{ $par->full_label }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endif
                        <div class="col-4"><label class="form-label small fw-semibold">Kódigu *</label><input type="text" name="code" value="{{ $item->code }}" class="form-control" required></div>
                        <div class="col-8"><label class="form-label small fw-semibold">Naran *</label><input type="text" name="name" value="{{ $item->name }}" class="form-control" required></div>
                        @if(in_array($currentEntity, ['budget_categories', 'rubrics', 'sub_rubrics'], true))
                            <div class="col-12"><label class="form-label small fw-semibold">Naran (Inglés / INPUT_DATA)</label><input type="text" name="name_en" value="{{ $item->name_en }}" class="form-control"></div>
                        @endif
                        <div class="col-12">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="is_active" value="1" @checked($item->is_active)>
                                <label class="form-check-label small">Ativu</label>
                            </div>
                        </div>
                    @endif
                </div>
                <div class="modal-footer"><button type="submit" class="btn btn-sm btn-primary">Rai</button></div>
            </form>
        </div>
    </div>
</div>
@endforeach
@endif

@if($u->hasPermission('master_data', 'create'))
<div class="modal fade" id="newMasterModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('master_data.store', $currentEntity) }}" class="modal-content">
            @csrf
            <div class="modal-header"><h6 class="modal-title fw-bold">Rejistu Foun - {{ $currentMeta['label'] }}</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body row g-2">
                @if($currentEntity === 'companies')
                    <div class="col-12"><label class="form-label small fw-semibold">Naran *</label><input type="text" name="name" class="form-control" required></div>
                    <div class="col-6"><label class="form-label small fw-semibold">Telefone</label><input type="text" name="phone" class="form-control"></div>
                    <div class="col-6"><label class="form-label small fw-semibold">Estadu</label><select name="status" class="form-select"><option value="active">Ativu</option><option value="inactive">Inativu</option></select></div>
                    <div class="col-12"><label class="form-label small fw-semibold">Hela Fatin</label><input type="text" name="address" class="form-control"></div>
                @else
                    @if($currentMeta['parent'])
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Superiór *</label>
                            <select name="{{ $currentMeta['parent'] }}" class="form-select" required>
                                <option value="">-- Hili --</option>
                                @foreach($parents as $par)
                                    <option value="{{ $par->id }}">{{ $par->full_label }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                    <div class="col-4"><label class="form-label small fw-semibold">Kódigu *</label><input type="text" name="code" class="form-control" required></div>
                    <div class="col-8"><label class="form-label small fw-semibold">Naran *</label><input type="text" name="name" class="form-control" required></div>
                    @if(in_array($currentEntity, ['budget_categories', 'rubrics', 'sub_rubrics'], true))
                        <div class="col-12"><label class="form-label small fw-semibold">Naran (Inglés / INPUT_DATA)</label><input type="text" name="name_en" class="form-control"></div>
                    @endif
                    <div class="col-12">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="is_active" value="1" checked>
                            <label class="form-check-label small">Ativu</label>
                        </div>
                    </div>
                @endif
            </div>
            <div class="modal-footer"><button class="btn btn-sm btn-primary">Aumenta</button></div>
        </form>
    </div>
</div>
@endif
@endsection
