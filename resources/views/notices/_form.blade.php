@php
    $isEdit = isset($notice);
    $u = auth()->user();
    $canApprove = $u->hasPermission('papan_informasaun', 'approve') || $u->isSuperadmin() || $u->isAdmin();
@endphp

<div class="row g-3">
    <div class="col-md-8">
        <label class="form-label small fw-semibold">Títulu Informasaun <span class="text-danger">*</span></label>
        <input type="text" name="title" value="{{ old('title', $isEdit ? $notice->title : '') }}" class="form-control" required placeholder="Hatama títulu klaru anúnsiu ka avizu nian...">
    </div>
    <div class="col-md-4">
        <label class="form-label small fw-semibold">Kategoria Informasaun <span class="text-danger">*</span></label>
        <select name="notice_category_id" class="form-select" required>
            <option value="">-- Hili Kategoria --</option>
            @foreach($categories as $cat)
                <option value="{{ $cat->id }}" @selected(old('notice_category_id', $isEdit ? $notice->notice_category_id : '') == $cat->id)>
                    {{ $cat->name }}
                </option>
            @endforeach
        </select>
    </div>

    <div class="col-md-3">
        <label class="form-label small fw-semibold">Nivel Importánsia <span class="text-danger">*</span></label>
        <select name="importance" class="form-select" required>
            @foreach($importanceLevels as $key => $meta)
                <option value="{{ $key }}" @selected(old('importance', $isEdit ? $notice->importance : 'NORMAL') === $key)>
                    {{ $meta['label'] }} – {{ $meta['desc'] }}
                </option>
            @endforeach
        </select>
    </div>
    <div class="col-md-3">
        <label class="form-label small fw-semibold">Data Publikasaun (Asia/Dili)</label>
        <input type="date" name="publication_date" value="{{ old('publication_date', $isEdit ? $notice->publication_date?->format('Y-m-d') : $defaultDate) }}" class="form-control">
    </div>
    <div class="col-md-2">
        <label class="form-label small fw-semibold">Oras Publikasaun</label>
        <input type="time" name="publication_time" value="{{ old('publication_time', $isEdit ? $notice->publication_time : $defaultTime) }}" class="form-control">
    </div>
    <div class="col-md-2">
        <label class="form-label small fw-semibold">Data Hahú Validade</label>
        <input type="date" name="valid_from" value="{{ old('valid_from', $isEdit ? $notice->valid_from?->format('Y-m-d') : $defaultDate) }}" class="form-control">
    </div>
    <div class="col-md-2">
        <label class="form-label small fw-semibold">Data Remata Validade</label>
        <input type="date" name="valid_until" value="{{ old('valid_until', $isEdit ? $notice->valid_until?->format('Y-m-d') : '') }}" class="form-control">
    </div>

    <div class="col-md-4">
        <label class="form-label small fw-semibold">Naran Ema ne'ebé Publika</label>
        <input type="text" name="publisher_name" value="{{ old('publisher_name', $isEdit ? $notice->publisher_name : $defaultPublisher) }}" class="form-control" required>
    </div>
    <div class="col-md-4">
        <label class="form-label small fw-semibold">Pozisaun ka Departamentu</label>
        <input type="text" name="department_name" value="{{ old('department_name', $isEdit ? $notice->department_name : $defaultDepartment) }}" class="form-control" placeholder="ez: Diretór Nasionál / DNA">
    </div>
    <div class="col-md-4">
        <label class="form-label small fw-semibold">Alvu Publikasaun (Asesu)</label>
        <select name="target_scope" id="noticeTargetScope" class="form-select">
            <option value="institution" @selected(old('target_scope', $isEdit ? $notice->target_scope : 'institution') === 'institution')>Instituisaun Tomak (Funsionáriu Hotu)</option>
            <option value="direction" @selected(old('target_scope', $isEdit ? $notice->target_scope : '') === 'direction')>Diresaun Espesífika</option>
            <option value="division" @selected(old('target_scope', $isEdit ? $notice->target_scope : '') === 'division')>Departamentu / Divizaun Espesífiku</option>
        </select>
    </div>

    <div class="col-md-6 scope-dir d-none">
        <label class="form-label small fw-semibold">Diresaun Alvu</label>
        <select name="direction_id" class="form-select">
            <option value="">-- Hili Diresaun --</option>
            @foreach($directions as $d)
                <option value="{{ $d->id }}" @selected(old('direction_id', $isEdit ? $notice->direction_id : '') == $d->id)>{{ $d->full_label }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-6 scope-div d-none">
        <label class="form-label small fw-semibold">Divizaun / Departamentu Alvu</label>
        <select name="division_id" class="form-select">
            <option value="">-- Hili Divizaun --</option>
            @foreach($divisions as $dv)
                <option value="{{ $dv->id }}" @selected(old('division_id', $isEdit ? $notice->division_id : '') == $dv->id)>{{ $dv->full_label }}</option>
            @endforeach
        </select>
    </div>

    <div class="col-12">
        <label class="form-label small fw-semibold">Konteúdu Kompletu Anúnsiu <span class="text-danger">*</span></label>
        <textarea name="content" rows="6" class="form-control" required placeholder="Hakerek informasaun kompletu iha ne'e...">{{ old('content', $isEdit ? $notice->content : '') }}</textarea>
    </div>

    <div class="col-md-6">
        <label class="form-label small fw-semibold">Anexa Fotografia (Opsionál — JPG, PNG, WEBP)</label>
        <input type="file" name="image" class="form-control" accept=".jpg,.jpeg,.png,.webp">
        @if($isEdit && $notice->image_path)
            <div class="mt-2 d-flex align-items-center gap-3">
                <img src="{{ $notice->imageUrl() }}" alt="Preview" class="rounded border" style="height:54px;">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="remove_image" value="1" id="rmNoticeImg">
                    <label class="form-check-label small text-danger" for="rmNoticeImg">Hamoos fotografia atuál</label>
                </div>
            </div>
        @endif
    </div>
    <div class="col-md-6">
        <label class="form-label small fw-semibold">Anexa Dokumentu / Arkivu (PDF, DOC/X, XLS/X, PPT/X, JPG, PNG, ZIP — máx. 10MB)</label>
        <input type="file" name="attachments[]" class="form-control" multiple accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.jpg,.jpeg,.png,.webp,.zip">
        @if($isEdit && $notice->attachments->isNotEmpty())
            <div class="mt-2 small">
                @foreach($notice->attachments as $att)
                    <span class="badge bg-light text-dark border me-1">{{ $att->original_name }} ({{ $att->humanSize() }})</span>
                @endforeach
            </div>
        @endif
    </div>

    <div class="col-12">
        <div class="form-check">
            <input class="form-check-input" type="checkbox" name="requires_approval" value="1" id="chkReqApp"
                   @checked(old('requires_approval', $isEdit ? $notice->requires_approval : !$canApprove))>
            <label class="form-check-label small" for="chkReqApp">
                Presiza aprovasaun superiór (Diretór Jerál / Administradór) molok publika ofisialmente
            </label>
        </div>
    </div>
</div>

@push('scripts')
<script>
(function () {
    const scopeSel = document.getElementById('noticeTargetScope');
    function syncScopeFields() {
        const val = scopeSel.value;
        document.querySelector('.scope-dir').classList.toggle('d-none', val === 'institution');
        document.querySelector('.scope-div').classList.toggle('d-none', val !== 'division');
    }
    scopeSel.addEventListener('change', syncScopeFields);
    syncScopeFields();
})();
</script>
@endpush
