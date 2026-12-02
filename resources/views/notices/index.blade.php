@extends('layouts.app')

@section('title', 'Papan Informasaun Digital')
@section('page_title', 'Papan Informasaun Digital – Ministériu Interiór')

@section('content')
@php $u = auth()->user(); @endphp

@if(($unreadSummary['unread_total'] ?? 0) > 0)
<div class="alert alert-info d-flex flex-wrap align-items-center justify-content-between gap-2 shadow-sm mb-3">
    <div>
        <i class="bi bi-megaphone-fill me-2"></i>
        <strong>Notifikasaun Informasaun Foun:</strong> Ita iha informasaun foun <strong>{{ $unreadSummary['unread_total'] }}</strong> seidauk lee
        @if(($unreadSummary['important_unread'] ?? 0) > 0)
            (<span class="text-danger fw-bold">{{ $unreadSummary['important_unread'] }} importante/urjente/krítiku</span>)
        @endif.
    </div>
    <span class="small text-muted">Zona Oras: Asia/Dili (UTC+9)</span>
</div>
@endif

<!-- Navigation Scope & Create Button -->
<div class="card mb-3">
    <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div class="btn-group btn-group-sm flex-wrap">
            <a href="{{ route('notices.index', ['view_scope' => 'valid']) }}" class="btn btn-outline-primary {{ $currentScope === 'valid' ? 'active' : '' }}">
                <i class="bi bi-check-circle me-1"></i>Atuál / Válidu hela
            </a>
            <a href="{{ route('notices.index', ['view_scope' => 'expired']) }}" class="btn btn-outline-secondary {{ $currentScope === 'expired' ? 'active' : '' }}">
                <i class="bi bi-archive me-1"></i>Validade Ramata ona (Istória)
            </a>
            @if($u->hasPermission('papan_informasaun', 'approve') || $u->hasPermission('papan_informasaun', 'create'))
                <a href="{{ route('notices.index', ['view_scope' => 'pending_approval']) }}" class="btn btn-outline-warning {{ $currentScope === 'pending_approval' ? 'active' : '' }}">
                    <i class="bi bi-hourglass-split me-1"></i>Hein Aprovasaun
                </a>
                <a href="{{ route('notices.index', ['view_scope' => 'drafts']) }}" class="btn btn-outline-dark {{ $currentScope === 'drafts' ? 'active' : '' }}">
                    <i class="bi bi-file-earmark me-1"></i>Rascunhu
                </a>
            @endif
            <a href="{{ route('notices.index', ['view_scope' => 'all']) }}" class="btn btn-outline-info {{ $currentScope === 'all' ? 'active' : '' }}">Hotu-hotu</a>
        </div>

        @if($u->hasPermission('papan_informasaun', 'create'))
            <a href="{{ route('notices.create') }}" class="btn btn-sm btn-primary">
                <i class="bi bi-plus-lg me-1"></i>Publika Informasaun Foun
            </a>
        @endif
    </div>
</div>

<!-- Search & Filters -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" action="{{ route('notices.index') }}" class="row g-2 align-items-end">
            <input type="hidden" name="view_scope" value="{{ $currentScope }}">
            <div class="col-md-3">
                <label class="form-label small fw-semibold mb-1">Buka Títulu / Konteúdu</label>
                <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Buka títulu informasaun...">
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold mb-1">Kategoria</label>
                <select name="notice_category_id" class="form-select form-select-sm">
                    <option value="">Hotu</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" @selected(request('notice_category_id') == $cat->id)>{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold mb-1">Nivel Importánsia</label>
                <select name="importance" class="form-select form-select-sm">
                    <option value="">Hotu</option>
                    @foreach($importanceLevels as $k => $m)
                        <option value="{{ $k }}" @selected(request('importance') === $k)>{{ $m['label'] }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold mb-1">Departamentu</label>
                <select name="department_name" class="form-select form-select-sm">
                    <option value="">Hotu</option>
                    @foreach($departments as $dept)
                        <option value="{{ $dept }}" @selected(request('department_name') === $dept)>{{ $dept }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-1">
                <label class="form-label small fw-semibold mb-1">Husi Data</label>
                <input type="date" name="date_from" value="{{ request('date_from') }}" class="form-control form-control-sm">
            </div>
            <div class="col-md-1">
                <label class="form-label small fw-semibold mb-1">To'o Data</label>
                <input type="date" name="date_to" value="{{ request('date_to') }}" class="form-control form-control-sm">
            </div>
            <div class="col-md-1 d-flex gap-1">
                <button class="btn btn-sm btn-primary w-100">Filtra</button>
            </div>
        </form>
    </div>
</div>

<!-- Information Cards Grid -->
<div class="row g-3">
@forelse($notices as $n)
    @php
        $imp = $n->importanceMeta();
        $st = $n->statusMeta();
        $unread = $n->status === 'published' && $n->isUnreadFor($u->id);
        $firstDoc = $n->attachments->first();
    @endphp
    <div class="col-md-6 col-xl-4">
        <div class="card h-100 shadow-sm" style="border-left: 5px solid {{ $imp['border'] }};">
            @if($n->image_path)
                <img src="{{ $n->imageUrl() }}" loading="lazy" alt="{{ $n->title }}" class="card-img-top object-fit-cover" style="height:160px;">
            @endif
            <div class="card-body d-flex flex-column">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-1 mb-2">
                    <span class="badge bg-{{ $n->category?->color ?? 'primary' }}-subtle text-{{ $n->category?->color ?? 'primary' }} border">
                        <i class="bi {{ $n->category?->icon ?? 'bi-info-circle' }} me-1"></i>{{ $n->category?->name }}
                    </span>
                    <div class="d-flex align-items-center gap-1">
                        @if($unread)
                            <span class="badge bg-success">FOUN</span>
                        @endif
                        <span class="badge bg-{{ $imp['badge'] }}">{{ $imp['label'] }}</span>
                        @if($n->status !== 'published')
                            <span class="badge bg-{{ $st['badge'] }}">{{ $st['label'] }}</span>
                        @endif
                    </div>
                </div>

                <h6 class="fw-bold mb-2">
                    <a href="{{ route('notices.show', $n) }}" class="text-decoration-none text-dark">{{ $n->title }}</a>
                </h6>

                <p class="small text-muted flex-grow-1 mb-3">{{ \Illuminate\Support\Str::limit(strip_tags($n->content), 140) }}</p>

                <div class="small text-muted border-top pt-2 mb-3">
                    <div><i class="bi bi-calendar3 me-1"></i>Publika: <strong>{{ $n->publication_date?->format('d/m/Y') ?? '-' }}</strong> {{ $n->publication_time ?? '' }}</div>
                    @if($n->valid_until)
                        <div class="{{ $n->isExpired() ? 'text-danger' : ($n->isExpiringSoon() ? 'text-warning-emphasis fw-semibold' : '') }}">
                            <i class="bi bi-hourglass-bottom me-1"></i>Validade to'o: {{ $n->valid_until->format('d/m/Y') }}
                            @if($n->isExpiringSoon()) <span class="badge bg-warning text-dark ms-1">Besik ramata!</span> @endif
                        </div>
                    @endif
                    <div><i class="bi bi-person me-1"></i>Husi: <strong>{{ $n->publisher_name }}</strong> @if($n->department_name)({{ $n->department_name }})@endif</div>
                </div>

                <div class="d-flex flex-wrap gap-2 mt-auto">
                    <a href="{{ route('notices.show', $n) }}" class="btn btn-sm btn-primary flex-grow-1">
                        <i class="bi bi-book-half me-1"></i>LEE INFORMASAUN
                    </a>
                    @if($firstDoc)
                        <a href="{{ route('notices.attachments.download', $firstDoc) }}" class="btn btn-sm btn-outline-success" title="Download {{ $firstDoc->original_name }}">
                            <i class="bi bi-download"></i>
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </div>
@empty
    <div class="col-12">
        <div class="card p-5 text-center text-muted">
            <i class="bi bi-megaphone fs-1 mb-2"></i>
            <div>La iha informasaun iha kategoria/filtru ida-ne'e.</div>
        </div>
    </div>
@endforelse
</div>

@if($notices->hasPages())
    <div class="mt-4">{{ $notices->links('pagination::bootstrap-5') }}</div>
@endif
@endsection
