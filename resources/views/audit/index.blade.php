@extends('layouts.app')

@section('title', 'Audit Trail')
@section('page_title', 'Audit Trail – Rejistu Atividade')

@section('content')
<div class="card mb-3">
    <div class="card-body">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small fw-semibold mb-1">Buka</label>
                <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Deskrisaun...">
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold mb-1">Uzuáriu</label>
                <select name="user_id" class="form-select form-select-sm">
                    <option value="">Hotu</option>
                    @foreach($users as $u)<option value="{{ $u->id }}" @selected(request('user_id')==$u->id)>{{ $u->name }}</option>@endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold mb-1">Módulu</label>
                <select name="module" class="form-select form-select-sm">
                    <option value="">Hotu</option>
                    @foreach($modules as $k => $lbl)<option value="{{ $k }}" @selected(request('module')==$k)>{{ $lbl }}</option>@endforeach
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
            <div class="col-md-1">
                <button class="btn btn-sm btn-primary w-100">Filtra</button>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover table-striped align-middle mb-0 small">
            <thead class="table-dark">
                <tr>
                    <th>Data / Oras</th>
                    <th>Uzuáriu</th>
                    <th>Módulu</th>
                    <th>Asaun</th>
                    <th>Deskrisaun</th>
                    <th>IP</th>
                    <th>Valór (Antes → Depois)</th>
                </tr>
            </thead>
            <tbody>
            @forelse($logs as $log)
                <tr>
                    <td class="text-nowrap">{{ $log->created_at?->format('d/m/Y H:i:s') }}</td>
                    <td class="fw-semibold">{{ $log->user?->name ?? 'Sistema' }}</td>
                    <td><span class="badge bg-light text-dark border">{{ $log->module }}</span></td>
                    <td><span class="badge bg-primary-subtle text-primary">{{ $log->action }}</span></td>
                    <td>{{ $log->description }}</td>
                    <td class="text-muted">{{ $log->ip_address }}</td>
                    <td>
                        @if($log->old_values || $log->new_values)
                            <button class="btn btn-xs btn-sm btn-outline-secondary" type="button" data-bs-toggle="collapse" data-bs-target="#auditDetail{{ $log->id }}">Haree JSON</button>
                            <div class="collapse mt-1" id="auditDetail{{ $log->id }}">
                                @if($log->old_values)<div class="text-danger"><strong>Antes:</strong> <code>{{ json_encode($log->old_values, JSON_UNESCAPED_UNICODE) }}</code></div>@endif
                                @if($log->new_values)<div class="text-success"><strong>Depois:</strong> <code>{{ json_encode($log->new_values, JSON_UNESCAPED_UNICODE) }}</code></div>@endif
                            </div>
                        @else - @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center text-muted py-4">La iha rejistu auditoria.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if($logs->hasPages())<div class="card-footer">{{ $logs->links('pagination::bootstrap-5') }}</div>@endif
</div>
@endsection
