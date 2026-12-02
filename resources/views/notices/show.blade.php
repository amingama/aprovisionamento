@extends('layouts.app')

@section('title', $notice->title)
@section('page_title', 'Detalle Informasaun Digital')

@section('content')
@php
    $u = auth()->user();
    $imp = $notice->importanceMeta();
    $st = $notice->statusMeta();
    $canEdit = $u->hasPermission('papan_informasaun', 'edit') || $notice->created_by === $u->id;
    $canApprove = $u->hasPermission('papan_informasaun', 'approve') || $u->isSuperadmin() || $u->isAdmin();
    $canDelete = $u->hasPermission('papan_informasaun', 'delete') || $notice->created_by === $u->id;
@endphp

<div class="mb-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
    <a href="{{ route('notices.index') }}" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i>Fila ba Papan Informasaun
    </a>
    <div class="d-flex flex-wrap gap-2">
        @if($canEdit)
            <a href="{{ route('notices.edit', $notice) }}" class="btn btn-sm btn-warning">
                <i class="bi bi-pencil me-1"></i>Edita / Atualiza
            </a>
            @if($notice->status === 'published')
                <form method="POST" action="{{ route('notices.archive', $notice) }}" class="d-inline">
                    @csrf
                    <button class="btn btn-sm btn-outline-dark"><i class="bi bi-archive me-1"></i>Arkiva</button>
                </form>
            @endif
            @if(!in_array($notice->status, ['cancelled', 'archived'], true))
                <form method="POST" action="{{ route('notices.cancel', $notice) }}" class="d-inline">
                    @csrf
                    <button class="btn btn-sm btn-outline-secondary">Kansela</button>
                </form>
            @endif
        @endif
        @if($canDelete)
            <form method="POST" action="{{ route('notices.destroy', $notice) }}" class="d-inline" onsubmit="return confirm('Konfirma hamoos informasaun ida-ne\'e?')">
                @csrf @method('DELETE')
                <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash me-1"></i>Hamoos</button>
            </form>
        @endif
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card shadow-sm" style="border-top: 5px solid {{ $imp['border'] }};">
            <div class="card-body p-4">
                <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                    <span class="badge bg-{{ $notice->category?->color ?? 'primary' }}-subtle text-{{ $notice->category?->color ?? 'primary' }} border">
                        <i class="bi {{ $notice->category?->icon ?? 'bi-info-circle' }} me-1"></i>{{ $notice->category?->name }}
                    </span>
                    <span class="badge bg-{{ $imp['badge'] }}">{{ $imp['label'] }}</span>
                    <span class="badge bg-{{ $st['badge'] }}">{{ $st['label'] }}</span>
                    @if($notice->isExpiringSoon())
                        <span class="badge bg-warning text-dark">Avizu: Validade besik ramata!</span>
                    @elseif($notice->isExpired())
                        <span class="badge bg-danger">Validade ramata ona</span>
                    @endif
                </div>

                <h3 class="fw-bold mb-3">{{ $notice->title }}</h3>

                <div class="row g-2 small text-muted bg-light p-3 rounded mb-4">
                    <div class="col-md-6"><i class="bi bi-person-fill me-1 text-primary"></i><strong>Autor:</strong> {{ $notice->publisher_name }}</div>
                    <div class="col-md-6"><i class="bi bi-building me-1 text-primary"></i><strong>Departamentu / Pozisaun:</strong> {{ $notice->department_name ?? '-' }}</div>
                    <div class="col-md-6"><i class="bi bi-calendar-event me-1 text-primary"></i><strong>Data Publikasaun:</strong> {{ $notice->publication_date?->format('d/m/Y') ?? '-' }}</div>
                    <div class="col-md-6"><i class="bi bi-clock me-1 text-primary"></i><strong>Oras Publikasaun:</strong> {{ $notice->publication_time ?? '-' }} (Asia/Dili)</div>
                    <div class="col-md-6"><i class="bi bi-calendar-check me-1 text-primary"></i><strong>Validade:</strong> {{ $notice->valid_from?->format('d/m/Y') ?? '-' }} to'o {{ $notice->valid_until?->format('d/m/Y') ?? 'Permanente' }}</div>
                    <div class="col-md-6"><i class="bi bi-eye me-1 text-primary"></i><strong>Lee ona husi:</strong> {{ $readsCount }} funsionáriu</div>
                </div>

                @if($notice->image_path)
                    <div class="mb-4 text-center">
                        <img src="{{ $notice->imageUrl() }}" alt="{{ $notice->title }}" class="img-fluid rounded border shadow-sm" style="max-height:420px;">
                    </div>
                @endif

                <div class="fs-6 lh-lg mb-4" style="white-space:pre-line;">{{ $notice->content }}</div>

                @if($notice->attachments->isNotEmpty())
                    <hr>
                    <h6 class="fw-bold mb-3"><i class="bi bi-paperclip me-2 text-primary"></i>Dokumentu &amp; Arkivu Aneksu ({{ $notice->attachments->count() }})</h6>
                    <div class="list-group">
                    @foreach($notice->attachments as $att)
                        <div class="list-group-item d-flex flex-wrap align-items-center justify-content-between gap-2">
                            <div>
                                <div class="fw-semibold small">
                                    <span class="badge bg-secondary me-1">{{ strtoupper($att->extension) }}</span>
                                    {{ $att->original_name }}
                                </div>
                                <small class="text-muted">{{ $att->humanSize() }}</small>
                            </div>
                            <div class="d-flex gap-2">
                                @if($att->is_image || $att->isPdf())
                                    <button type="button" class="btn btn-sm btn-outline-primary"
                                            onclick="openNoticePreview('{{ route('notices.attachments.preview', $att) }}', '{{ route('notices.attachments.download', $att) }}', '{{ addslashes($att->original_name) }}', {{ $att->is_image ? 'true' : 'false' }})">
                                        <i class="bi bi-eye me-1"></i>Preview
                                    </button>
                                @endif
                                <a href="{{ route('notices.attachments.download', $att) }}" class="btn btn-sm btn-success">
                                    <i class="bi bi-download me-1"></i>Download
                                </a>
                            </div>
                        </div>
                    @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        @if($notice->status === 'pending_approval' && $canApprove)
        <div class="card border-warning mb-3 shadow-sm">
            <div class="card-header bg-warning text-dark fw-bold">
                <i class="bi bi-shield-check me-1"></i>Aprovasaun Publikasaun Ofisiál
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('notices.approve', $notice) }}" class="d-grid gap-2">
                    @csrf
                    <textarea name="notes" rows="2" class="form-control form-control-sm" placeholder="Nota aprovasaun (opsionál)..."></textarea>
                    <div class="d-flex gap-2">
                        <button type="submit" name="decision" value="approved" class="btn btn-sm btn-success flex-grow-1">
                            <i class="bi bi-check2-circle me-1"></i>Aprova &amp; Publika
                        </button>
                        <button type="submit" name="decision" value="rejected" class="btn btn-sm btn-danger flex-grow-1">
                            <i class="bi bi-x-circle me-1"></i>Rejeita
                        </button>
                    </div>
                </form>
            </div>
        </div>
        @endif

        <div class="card shadow-sm">
            <div class="card-header"><i class="bi bi-clock-history me-2 text-primary"></i>Istória Aprovasaun</div>
            <div class="card-body small">
                @forelse($notice->approvals as $ap)
                    <div class="border-bottom pb-2 mb-2">
                        <div class="fw-semibold text-uppercase">{{ $ap->decision }}</div>
                        @if($ap->approver)<div>Husi: {{ $ap->approver->name }} ({{ $ap->approver_role }})</div>@endif
                        @if($ap->notes)<div class="text-muted">{{ $ap->notes }}</div>@endif
                        @if($ap->decided_at)<div class="text-muted">{{ $ap->decided_at->format('d/m/Y H:i') }}</div>@endif
                    </div>
                @empty
                    <div class="text-muted">Laiha rejistu aprovasaun.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>

<!-- Modal Preview Arkivu -->
<div class="modal fade" id="noticePreviewModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h6 class="modal-title fw-bold" id="npTitle">Preview Dokumentu</h6>
                <div class="d-flex gap-2">
                    <a href="#" id="npDownload" class="btn btn-sm btn-success"><i class="bi bi-download me-1"></i>Download</a>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
            </div>
            <div class="modal-body text-center bg-light p-2" id="npBody" style="min-height:420px;"></div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function openNoticePreview(previewUrl, downloadUrl, name, isImage) {
    document.getElementById('npTitle').textContent = name;
    document.getElementById('npDownload').href = downloadUrl;
    document.getElementById('npBody').innerHTML = isImage
        ? `<img src="${previewUrl}" class="img-fluid rounded" style="max-height:75vh;">`
        : `<iframe src="${previewUrl}" style="width:100%;height:75vh;border:0;background:#fff;"></iframe>`;
    new bootstrap.Modal(document.getElementById('noticePreviewModal')).show();
}
</script>
@endpush
