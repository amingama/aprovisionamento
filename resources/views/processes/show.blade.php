@extends('layouts.app')

@section('title', 'Prosesu NO ' . $process->no)
@section('page_title', 'Detallu Prosesu NO ' . $process->no)

@section('content')
@php
    $u = auth()->user();
    $fin = $process->financialRecord;
    $adv = $process->advance;
    $ret = $process->retention;
    $con = $process->contract;
    $perfMeta = \App\Services\FinancialCalculatorService::performanceColorMeta($fin?->klasifikasaun_desenpenho);
@endphp

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h5 class="fw-bold mb-0">{{ $process->nome_projecto }}</h5>
        <small class="text-muted">CPV: {{ $process->numero_cpv ?? 'N/D' }} | PR: {{ $process->numero_pr ?? 'N/D' }} | PO: {{ $process->numero_po ?? 'N/D' }}</small>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('processes.index') }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left"></i> Fila</a>
        <a href="{{ route('processes.print', $process) }}" target="_blank" class="btn btn-sm btn-dark"><i class="bi bi-printer me-1"></i>Imprime PDF</a>
        @if($u->hasPermission('aprovisionamento', 'edit') && (!$u->isUser() || $process->created_by === $u->id))
            <a href="{{ route('processes.edit', $process) }}" class="btn btn-sm btn-warning"><i class="bi bi-pencil me-1"></i>Edita</a>
        @endif
        @if($u->hasPermission('aprovisionamento', 'delete') && !$process->hasFinancialOrApprovalHistory())
            <form method="POST" action="{{ route('processes.destroy', $process) }}" onsubmit="return confirm('Hamoos definitivu prosesu ida-ne\'e ne\'ebé laiha istória finanseira?')">
                @csrf @method('DELETE')
                <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i> Hamoos</button>
            </form>
        @endif
    </div>
</div>

<!-- Summary Cards -->
<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="card p-3 h-100">
            <div class="small text-muted">ORCAMENTO CONTRATO (N)</div>
            <div class="fs-4 fw-bold text-primary">{{ $fin?->orcamento_contrato !== null ? '$' . number_format((float)$fin->orcamento_contrato, 2) : '-' }}</div>
            <div class="small text-muted">Orijenál: ${{ number_format((float)($fin?->orcamento_original ?? 0), 2) }} | +/-: ${{ number_format((float)($fin?->alteracao_orcamento ?? 0), 2) }}</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card p-3 h-100">
            <div class="small text-muted">SELU ONA / GASTA (O & P)</div>
            <div class="fs-4 fw-bold text-success">{{ $fin?->selu_ona_actual !== null ? '$' . number_format((float)$fin->selu_ona_actual, 2) : '-' }}</div>
            <div class="small text-muted">Ezekusaun (R): {{ $fin?->prosesu_ezekusaun !== null ? number_format((float)$fin->prosesu_ezekusaun, 2) . '%' : '-' }}</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card p-3 h-100">
            <div class="small text-muted">BALANCO (Q) & DEZEMPEÑU (S)</div>
            <div class="d-flex align-items-center justify-content-between">
                <div class="fs-4 fw-bold {{ ($fin?->balanco ?? 0) < 0 ? 'text-danger' : 'text-dark' }}">
                    {{ $fin?->balanco !== null ? '$' . number_format((float)$fin->balanco, 2) : '-' }}
                </div>
                @if($fin?->klasifikasaun_desenpenho)
                    <span class="perf-swatch {{ $fin->klasifikasaun_desenpenho === 'alert' ? 'perf-alert' : '' }}" style="background-color:{{ $perfMeta['hex'] }};" title="{{ $perfMeta['label'] }}"></span>
                @endif
            </div>
            @if($fin?->is_over_budget)
                <div class="small text-danger fw-bold mt-1"><i class="bi bi-exclamation-octagon"></i> Ezekusaun liuhosi orsamentu!</div>
            @endif
        </div>
    </div>
    <div class="col-md-3">
        <div class="card p-3 h-100">
            <div class="small text-muted">ASSINATURA (AR) & ESTADU</div>
            <div class="fw-bold fs-5">{{ $process->assinatura ?? 'N/D' }}</div>
            <div><span class="badge bg-primary">{{ $process->workflow_status }}</span> <span class="badge bg-light text-dark border">{{ $process->status ?? 'Laiha status' }}</span></div>
        </div>
    </div>
</div>

<!-- Main Details + Workflow & Approval -->
<div class="row g-3 mb-4">
    <div class="col-lg-8">
        <div class="card mb-3">
            <div class="card-header">Dadus Kompletu Prosesu nian (INPUT_DATA)</div>
            <div class="card-body small">
                <div class="row g-2">
                    <div class="col-md-6"><strong>DIRESAUN:</strong> {{ $process->direction?->full_label ?? '-' }}</div>
                    <div class="col-md-6"><strong>DIVIZAUN:</strong> {{ $process->division?->full_label ?? '-' }}</div>
                    <div class="col-md-4"><strong>PROGRAMA:</strong> {{ $process->program?->full_label ?? '-' }}</div>
                    <div class="col-md-4"><strong>SUB PROGRAMA:</strong> {{ $process->subProgram?->full_label ?? '-' }}</div>
                    <div class="col-md-4"><strong>ATIVIDADE:</strong> {{ $process->activity?->full_label ?? '-' }}</div>
                    <div class="col-md-6"><strong>FONTES FINANSAMENTO:</strong> {{ $process->fundingSource?->full_label ?? '-' }}</div>
                    <div class="col-md-6"><strong>LOKAL IMPLEMENTASAUN:</strong> {{ $process->location?->full_label ?? '-' }}</div>
                    <div class="col-md-4"><strong>KATEGORIA ORCAMENTO:</strong> {{ $process->budgetCategory?->full_label_en ?? $process->budgetCategory?->full_label ?? '-' }}</div>
                    <div class="col-md-4"><strong>RUBRIKA:</strong> {{ $process->rubric?->full_label_en ?? $process->rubric?->full_label ?? '-' }}</div>
                    <div class="col-md-4"><strong>SUB RUBRIKA:</strong> {{ $process->subRubric?->full_label_en ?? $process->subRubric?->full_label ?? '-' }}</div>
                    <hr class="my-2">
                    <div class="col-md-4"><strong>VENDOR:</strong> {{ $process->company?->name ?? $process->vendor_name_snapshot ?? '-' }}</div>
                    <div class="col-md-4"><strong>TELEFONE:</strong> {{ $process->numero_telefone ?? '-' }}</div>
                    <div class="col-md-4"><strong>CATEGORIA (AO):</strong> {{ $process->categoria ?? '-' }}</div>
                    <div class="col-md-4"><strong>VALOR ADIANTAMENTO (T):</strong> {{ $adv?->valor_pedidu_adiantamento !== null ? '$' . number_format((float)$adv->valor_pedidu_adiantamento, 2) : '-' }}</div>
                    <div class="col-md-4"><strong>PORCENTO ADIANTAMENTO (V):</strong> {{ $adv?->porcento_adiantamento !== null ? number_format((float)$adv->porcento_adiantamento, 0) . '%' : '-' }}</div>
                    <div class="col-md-4"><strong>DATA PAGO ADIANTAMENTO (U):</strong> {{ $adv?->data_pago_adiantamento?->format('d/m/Y') ?? '-' }}</div>
                    <div class="col-md-4"><strong>VALOR RETENSAUN (W):</strong> {{ $ret?->valor_retensaun !== null ? '$' . number_format((float)$ret->valor_retensaun, 2) : '-' }}</div>
                    <div class="col-md-4"><strong>PAGAMENTO RETENSAUN (X):</strong> {{ $ret?->pagamento_ba_retensaun ?? '-' }}</div>
                    <div class="col-md-4"><strong>DATA PAGO RETENSAUN (Y):</strong> {{ $ret?->data_pago_retensaun?->format('d/m/Y') ?? '-' }}</div>
                    <hr class="my-2">
                    <div class="col-md-4"><strong>DATA HAHU KONTRATU (AA):</strong> {{ $con?->data_hahu_kontratu?->format('d/m/Y') ?? '-' }}</div>
                    <div class="col-md-4"><strong>DATA REMATA KONTRATU (AB):</strong> {{ $con?->data_remata_kontratu?->format('d/m/Y') ?? '-' }}</div>
                    <div class="col-md-4"><strong>TOTAL LORON (AC):</strong> {{ $con?->total_loron_kontratu_label ?? '-' }}</div>
                    <div class="col-md-6"><strong>KONTAJEN REGRESIVA (AD):</strong>
                        @if($countdown['label'])
                            <span class="badge bg-{{ $countdown['alert_level'] }}">{{ $countdown['label'] }}</span>
                        @else - @endif
                    </div>
                    <div class="col-md-6"><strong>ALTERASAUN DATA (AE / AF):</strong>
                        {{ $con?->alterasaun_data?->format('d/m/Y') ?? '-' }}
                        @if($altCountdown['label'])
                            <span class="badge bg-{{ $altCountdown['alert_level'] }} ms-1">{{ $altCountdown['label'] }}</span>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <!-- Attachments -->
        <div class="card mb-3">
            <div class="card-header">Dokumentu Anexadu ({{ $process->attachments->count() }})</div>
            <div class="card-body">
                @if($u->hasPermission('aprovisionamento', 'edit'))
                <form method="POST" action="{{ route('processes.attachments.upload', $process) }}" enctype="multipart/form-data" class="row g-2 mb-3">
                    @csrf
                    <div class="col-md-4">
                        <select name="document_type" class="form-select form-select-sm" required>
                            @foreach($documentTypes as $dt)
                                <option value="{{ $dt }}">{{ $dt }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-5">
                        <input type="file" name="document" class="form-control form-control-sm" required>
                    </div>
                    <div class="col-md-3">
                        <button class="btn btn-sm btn-primary w-100"><i class="bi bi-upload me-1"></i>Anexa</button>
                    </div>
                </form>
                @endif

                <ul class="list-group list-group-flush small">
                    @forelse($process->attachments as $att)
                    <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                        <div>
                            <span class="badge bg-light text-dark border me-2">{{ $att->document_type }}</span>
                            <strong>{{ $att->original_name }}</strong>
                            <span class="text-muted ms-2">({{ number_format($att->file_size / 1024, 1) }} KB - {{ $att->uploader?->name }})</span>
                        </div>
                        <a href="{{ route('attachments.download', $att) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-download"></i></a>
                    </li>
                    @empty
                    <li class="list-group-item text-muted px-0">Seidauk iha dokumentu anexadu.</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>

    <!-- Right Column: Workflow, Approval, Cancel -->
    <div class="col-lg-4">
        @if($u->hasPermission('aprovisionamento', 'approve'))
        <div class="card mb-3 border-primary">
            <div class="card-header bg-primary-subtle text-primary-emphasis">
                <i class="bi bi-check2-square me-1"></i>Aprovasaun Efetivu (Nivel Previstu: {{ $process->assinatura ?? 'N/D' }})
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('processes.approve', $process) }}">
                    @csrf
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Desizaun</label>
                        <select name="decision" class="form-select form-select-sm" required>
                            <option value="approved">Aprova Prosesu</option>
                            <option value="rejected">Haruka Fila / Rejeita</option>
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Observasaun</label>
                        <textarea name="notes" rows="2" class="form-control form-control-sm"></textarea>
                    </div>
                    <button class="btn btn-sm btn-primary w-100">Rejista Aprovasaun</button>
                </form>
            </div>
        </div>
        @endif

        @if($u->hasPermission('aprovisionamento', 'edit'))
        <div class="card mb-3">
            <div class="card-header">Muda Estadu Fluxu nian</div>
            <div class="card-body">
                <form method="POST" action="{{ route('processes.status', $process) }}">
                    @csrf
                    <div class="mb-2">
                        <select name="new_status" class="form-select form-select-sm" required>
                            @foreach($workflowStatuses as $wf)
                                <option value="{{ $wf }}" @selected($process->workflow_status === $wf)>{{ $wf }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-2">
                        <textarea name="justification" rows="2" class="form-control form-control-sm" placeholder="Justifikasaun obrigatóriu..." required></textarea>
                    </div>
                    <button class="btn btn-sm btn-outline-primary w-100">Atualiza Estadu</button>
                </form>
            </div>
        </div>

        @if($process->workflow_status !== 'Kanseladu')
        <div class="card mb-3 border-danger">
            <div class="card-header text-danger">Kansela / Arkiva Prosesu</div>
            <div class="card-body">
                <form method="POST" action="{{ route('processes.cancel', $process) }}" onsubmit="return confirm('Konfirma kanselamentu ba prosesu ida-ne\'e?')">
                    @csrf
                    <div class="mb-2">
                        <textarea name="cancel_reason" rows="2" class="form-control form-control-sm" placeholder="Motivu obrigatóriu kanselamentu nian..." required></textarea>
                    </div>
                    <button class="btn btn-sm btn-outline-danger w-100">Kansela Prosesu</button>
                </form>
            </div>
        </div>
        @endif
        @endif
    </div>
</div>

<!-- Histories Section -->
<div id="history" class="row g-3">
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-cash-coin me-2"></i>Istória Finanseira (GASTA & Orsamentu)</div>
            <div class="table-responsive">
                <table class="table table-sm mb-0 small">
                    <thead><tr><th>Data/Oras</th><th>Kampu</th><th>Antes</th><th>Foun</th><th>Uzuáriu</th></tr></thead>
                    <tbody>
                    @forelse($process->financialHistories as $fh)
                        <tr>
                            <td>{{ $fh->created_at?->format('d/m/Y H:i') }}</td>
                            <td>{{ $fh->field_name }}</td>
                            <td>{{ $fh->previous_value !== null ? '$' . number_format((float)$fh->previous_value, 2) : '-' }}</td>
                            <td class="fw-bold">{{ $fh->new_value !== null ? '$' . number_format((float)$fh->new_value, 2) : '-' }}</td>
                            <td>{{ $fh->user?->name ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-muted text-center py-3">Seidauk iha alterasaun rejistadu.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-clock-history me-2"></i>Istória Estadu no Data Kontratu sira</div>
            <div class="table-responsive">
                <table class="table table-sm mb-0 small">
                    <thead><tr><th>Data/Oras</th><th>Eventu</th><th>Husi → Ba</th><th>Uzuáriu / Nota</th></tr></thead>
                    <tbody>
                    @foreach($process->statusHistories as $sh)
                        <tr>
                            <td>{{ $sh->created_at?->format('d/m/Y H:i') }}</td>
                            <td><span class="badge bg-info-subtle text-dark">Estadu</span></td>
                            <td>{{ $sh->previous_status ?? 'Foun' }} → <strong>{{ $sh->new_status }}</strong></td>
                            <td>{{ $sh->user?->name }}<br><small class="text-muted">{{ $sh->justification }}</small></td>
                        </tr>
                    @endforeach
                    @foreach($process->contractDateChanges as $dc)
                        <tr>
                            <td>{{ $dc->created_at?->format('d/m/Y H:i') }}</td>
                            <td><span class="badge bg-warning-subtle text-dark">Data Kontratu</span></td>
                            <td>{{ $dc->field_changed }}: {{ $dc->previous_date?->format('d/m/Y') ?? '-' }} → <strong>{{ $dc->new_date->format('d/m/Y') }}</strong></td>
                            <td>{{ $dc->user?->name }}<br><small class="text-muted">{{ $dc->reason }}</small></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
