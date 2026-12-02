@extends('layouts.app')

@section('title', 'Konfigurasaun Sistema')
@section('page_title', 'Konfigurasaun Sistema no Regra Pendente')

@section('content')
<div class="row g-3">
    <div class="col-lg-8">
        <div class="card mb-3">
            <div class="card-header"><i class="bi bi-sliders me-2 text-primary"></i>Parámetru Institusionál no Alerta</div>
            <div class="card-body">
                <form method="POST" action="{{ route('settings.update') }}" class="row g-3">
                    @csrf
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Instituisaun</label>
                        <input type="text" name="institution_name" value="{{ $settings['institution_name']->value ?? 'Ministériu Interiór' }}" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Unidade Orgánika</label>
                        <input type="text" name="unit_name" value="{{ $settings['unit_name']->value ?? '' }}" class="form-control" required>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Alerta Kontratu 1 (Loron)</label>
                        <input type="number" name="countdown_alert_days_1" value="{{ $settings['countdown_alert_days_1']->value ?? 30 }}" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Alerta Kontratu 2 (Loron)</label>
                        <input type="number" name="countdown_alert_days_2" value="{{ $settings['countdown_alert_days_2']->value ?? 15 }}" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Alerta Kontratu Urjente (Loron)</label>
                        <input type="number" name="countdown_alert_days_3" value="{{ $settings['countdown_alert_days_3']->value ?? 7 }}" class="form-control" required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Limite Arkivu Mensajen Internu (MB)</label>
                        <input type="number" name="messaging_max_file_size_mb" min="1" max="50" value="{{ $settings['messaging_max_file_size_mb']->value ?? 10 }}" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Tempu Edita Mensajen (Minutu)</label>
                        <input type="number" name="messaging_edit_window_minutes" min="1" max="1440" value="{{ $settings['messaging_edit_window_minutes']->value ?? 15 }}" class="form-control" required>
                    </div>

                    <div class="col-12">
                        <hr>
                        <h6 class="fw-bold text-warning-emphasis"><i class="bi bi-exclamation-triangle me-1"></i>Regra Fórmula Excel ne'ebé Markadu ba Konfirmasaun</h6>
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" name="countdown_rule_confirmed" value="1" id="chkCountdown" @checked(($settings['countdown_rule_confirmed']->value ?? '0') === '1')>
                            <label class="form-check-label small" for="chkCountdown">
                                <strong>Koluna AD & AF (Contajen Regresiva):</strong> Fórmula orijinál iha Excel la kompletu (<code>=ARRAYFORMULA(IFERROR(IF(AB2:AB="","",</code>). Konfirma regra atuál ho alerta konfigurável (loron 30/15/7).
                            </label>
                        </div>
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" name="advance_pct_rule_confirmed" value="1" id="chkAdvPct" @checked(($settings['advance_pct_rule_confirmed']->value ?? '0') === '1')>
                            <label class="form-check-label small" for="chkAdvPct">
                                <strong>Koluna V (Porcento Adiantamento):</strong> Fórmula orijinál kompara N9 (Orsamentu Kontratu) envez de V9. Konfirma uzu valór autorizadu (25%, 50%, 75%, 100%).
                            </label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="advance_pct_require_505" value="1" id="chkAdv505" @checked(($settings['advance_pct_require_505']->value ?? '1') === '1')>
                            <label class="form-check-label small" for="chkAdv505">
                                Restrinji selesaun persentajen adiantamentu ba kategoria <code>505: Capital Development</code>.
                            </label>
                        </div>
                    </div>

                    <div class="col-12">
                        <button class="btn btn-primary"><i class="bi bi-save me-1"></i>Rai Konfigurasaun</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card mb-3">
            <div class="card-header"><i class="bi bi-database-down me-2 text-success"></i>Backup Baze Dadus</div>
            <div class="card-body">
                <p class="small text-muted">Jera no download kópia kompletu (<code>.sql</code>) husi tabela no rejistu hotu iha baze dadus MySQL.</p>
                <a href="{{ route('settings.backup') }}" class="btn btn-success w-100"><i class="bi bi-download me-1"></i>Download Backup SQL</a>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><i class="bi bi-diagram-3 me-2 text-info"></i>Dokumentasaun Mapeamentu</div>
            <div class="card-body small text-muted">
                <p class="mb-1"><strong>PROGRAMA, SUB PROGRAMA, ATIVIDADE:</strong></p>
                <p class="mb-0">Disponível iha Seksaun 2 formuláriu prinsipál no iha tabela <code>procurement_processes</code> (<code>program_id</code>, <code>sub_program_id</code>, <code>activity_id</code>), sein inventa númeru koluna iha tahan <code>INPUT_DATA</code>.</p>
            </div>
        </div>
    </div>
</div>
@endsection
