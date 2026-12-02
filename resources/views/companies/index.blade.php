@extends('layouts.app')
@section('title', 'Fornesedór (Vendor)')
@section('page_title', 'Jestaun Fornesedór (COMPANHIA)')

@section('content')
@php $u = auth()->user(); @endphp

<div class="card mb-3">
    <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-2">
        <form method="GET" class="d-flex gap-2">
            <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Naran, telefone ka hela fatin...">
            <select name="status" class="form-select form-select-sm" style="width:140px;">
                <option value="">Estadu hotu</option>
                <option value="active" @selected(request('status') === 'active')>Ativu</option>
                <option value="inactive" @selected(request('status') === 'inactive')>Inativu</option>
            </select>
            <button class="btn btn-sm btn-primary">Filtra</button>
        </form>
        @if($u->hasPermission('fornecedores', 'create'))
            <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#newCompanyModal">
                <i class="bi bi-plus-lg me-1"></i>Fornesedór Foun
            </button>
        @endif
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover table-striped align-middle mb-0 small">
            <thead class="table-dark">
                <tr>
                    <th>NARAN KOMPAÑIA</th>
                    <th>NÚMERU TELEFONE</th>
                    <th>HELA FATIN</th>
                    <th>ESTADU</th>
                    <th class="text-center">PROSESU</th>
                    <th class="text-end">ASAUN</th>
                </tr>
            </thead>
            <tbody>
            @forelse($companies as $c)
                <tr>
                    <td class="fw-semibold">{{ $c->name }}</td>
                    <td>{{ $c->phone ?? '-' }}</td>
                    <td>{{ $c->address ?? '-' }}</td>
                    <td>
                        <span class="badge {{ $c->status === 'active' ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' }}">
                            {{ $c->status === 'active' ? 'Ativu' : 'Inativu' }}
                        </span>
                    </td>
                    <td class="text-center">{{ $c->procurement_processes_count }}</td>
                    <td class="text-end text-nowrap">
                        @if($u->hasPermission('fornecedores', 'edit'))
                            <button class="btn btn-sm btn-outline-warning" data-bs-toggle="modal" data-bs-target="#editCompany{{ $c->id }}"><i class="bi bi-pencil"></i></button>
                        @endif
                        @if($u->hasPermission('fornecedores', 'delete'))
                            <form method="POST" action="{{ route('companies.destroy', $c) }}" class="d-inline" onsubmit="return confirm('Dezativa ka hamoos fornesedór ida ne\'e?')">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-muted py-4">La iha fornesedór rejistadu.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if($companies->hasPages())<div class="card-footer">{{ $companies->links('pagination::bootstrap-5') }}</div>@endif
</div>

@if($u->hasPermission('fornecedores', 'edit'))
@foreach($companies as $c)
<div class="modal fade" id="editCompany{{ $c->id }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="{{ route('companies.update', $c) }}">
                @csrf @method('PUT')
                <div class="modal-header"><h6 class="modal-title fw-bold">Edita Fornesedór</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body row g-2">
                    <div class="col-12"><label class="form-label small fw-semibold">Naran *</label><input type="text" name="name" value="{{ $c->name }}" class="form-control" required></div>
                    <div class="col-6"><label class="form-label small fw-semibold">Telefone</label><input type="text" name="phone" value="{{ $c->phone }}" class="form-control"></div>
                    <div class="col-6"><label class="form-label small fw-semibold">Estadu</label>
                        <select name="status" class="form-select"><option value="active" @selected($c->status==='active')>Ativu</option><option value="inactive" @selected($c->status==='inactive')>Inativu</option></select>
                    </div>
                    <div class="col-12"><label class="form-label small fw-semibold">Hela Fatin</label><input type="text" name="address" value="{{ $c->address }}" class="form-control"></div>
                </div>
                <div class="modal-footer"><button type="submit" class="btn btn-sm btn-primary">Rai</button></div>
            </form>
        </div>
    </div>
</div>
@endforeach
@endif

@if($u->hasPermission('fornecedores', 'create'))
<div class="modal fade" id="newCompanyModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('companies.store') }}" class="modal-content">
            @csrf
            <div class="modal-header"><h6 class="modal-title fw-bold">Fornesedór Foun</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body row g-2">
                <div class="col-12"><label class="form-label small fw-semibold">Naran Kompañia *</label><input type="text" name="name" class="form-control" required></div>
                <div class="col-6"><label class="form-label small fw-semibold">Númeru Telefone</label><input type="text" name="phone" class="form-control"></div>
                <div class="col-6"><label class="form-label small fw-semibold">Estadu</label>
                    <select name="status" class="form-select"><option value="active">Ativu</option><option value="inactive">Inativu</option></select>
                </div>
                <div class="col-12"><label class="form-label small fw-semibold">Hela Fatin</label><input type="text" name="address" class="form-control"></div>
            </div>
            <div class="modal-footer"><button class="btn btn-sm btn-primary">Kria Fornesedór</button></div>
        </form>
    </div>
</div>
@endif
@endsection
