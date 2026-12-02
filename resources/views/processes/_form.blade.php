@php
    $isEdit = isset($process);
    $fin = $isEdit ? $process->financialRecord : null;
    $adv = $isEdit ? $process->advance : null;
    $ret = $isEdit ? $process->retention : null;
    $con = $isEdit ? $process->contract : null;
@endphp

<!-- 1. IDENTIFIKASAUN NO KLASIFIKASAUN (INPUT_DATA Koluna A - K) -->
<div class="card mb-4">
    <div class="card-header bg-primary text-white">
        <i class="bi bi-card-list me-2"></i>Seksaun 1: Identifikasaun no Klasifikasaun Prosesu nian (INPUT_DATA Koluna A–K)
    </div>
    <div class="card-body row g-3">
        <div class="col-md-2">
            <label class="form-label small fw-semibold">A: NO (Automátiku)</label>
            <input type="number" name="no" value="{{ old('no', $isEdit ? $process->no : $nextNo) }}" class="form-control bg-light" {{ $isEdit ? 'readonly' : '' }}>
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold">B: DATA REGISTO IHA SISTEMA <span class="text-danger">*</span></label>
            <input type="date" name="data_registo_iha_sistema" value="{{ old('data_registo_iha_sistema', $isEdit ? $process->data_registo_iha_sistema?->format('Y-m-d') : date('Y-m-d')) }}" class="form-control" required>
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold">C: NUMERO CPV</label>
            <input type="text" name="numero_cpv" value="{{ old('numero_cpv', $isEdit ? $process->numero_cpv : '') }}" class="form-control" placeholder="ez: 2026-117-COM-000001">
        </div>
        <div class="col-md-4">
            <label class="form-label small fw-semibold">D: NUMERO PR</label>
            <input type="text" name="numero_pr" value="{{ old('numero_pr', $isEdit ? $process->numero_pr : '') }}" class="form-control" placeholder="ez: 2026-117-PR-000001">
        </div>

        <!-- Cascading Group A: DIRESAUN -> DIVIZAUN -->
        <div class="col-md-6">
            <label class="form-label small fw-semibold">E: DIRESAUN (Kaskata A)</label>
            <select name="direction_id" id="direction_id" class="form-select">
                <option value="">-- Hili DIRESAUN --</option>
                @foreach($directions as $d)
                    <option value="{{ $d->id }}" @selected(old('direction_id', $isEdit ? $process->direction_id : '') == $d->id)>{{ $d->full_label }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-6">
            <label class="form-label small fw-semibold">F: DIVIZAUN (Kaskata A)</label>
            <select name="division_id" id="division_id" class="form-select" data-selected="{{ old('division_id', $isEdit ? $process->division_id : '') }}">
                <option value="">-- Hili DIVIZAUN --</option>
                @foreach($divisions ?? [] as $dv)
                    <option value="{{ $dv->id }}" @selected(old('division_id', $isEdit ? $process->division_id : '') == $dv->id)>{{ $dv->full_label }}</option>
                @endforeach
            </select>
        </div>

        <div class="col-md-6">
            <label class="form-label small fw-semibold">G: FONTES FINANSAMENTO</label>
            <select name="funding_source_id" class="form-select">
                <option value="">-- Hili Fonte Finansamentu --</option>
                @foreach($fundingSources as $fs)
                    <option value="{{ $fs->id }}" @selected(old('funding_source_id', $isEdit ? $process->funding_source_id : '') == $fs->id)>{{ $fs->full_label }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-6">
            <label class="form-label small fw-semibold">K: LOKAL IMPLEMENTASAUN</label>
            <select name="location_id" class="form-select">
                <option value="">-- Hili Lokál --</option>
                @foreach($locations as $loc)
                    <option value="{{ $loc->id }}" @selected(old('location_id', $isEdit ? $process->location_id : '') == $loc->id)>{{ $loc->full_label }}</option>
                @endforeach
            </select>
        </div>

        <!-- Cascading Group C: KATEGORIA ORCAMENTO -> RUBRIKA -> SUB RUBRIKA -->
        <div class="col-md-4">
            <label class="form-label small fw-semibold">H: KATEGORIA ORCAMENTO (Kaskata C)</label>
            <select name="budget_category_id" id="budget_category_id" class="form-select">
                <option value="">-- Hili Kategoria --</option>
                @foreach($budgetCategories as $cat)
                    <option value="{{ $cat->id }}" data-code="{{ $cat->code }}" @selected(old('budget_category_id', $isEdit ? $process->budget_category_id : '') == $cat->id)>
                        {{ $cat->full_label_en ?? $cat->full_label }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="col-md-4">
            <label class="form-label small fw-semibold">I: RUBRIKA (Kaskata C)</label>
            <select name="rubric_id" id="rubric_id" class="form-select" data-selected="{{ old('rubric_id', $isEdit ? $process->rubric_id : '') }}">
                <option value="">-- Hili Rubrika --</option>
                @foreach($rubrics ?? [] as $rub)
                    <option value="{{ $rub->id }}" @selected(old('rubric_id', $isEdit ? $process->rubric_id : '') == $rub->id)>{{ $rub->full_label_en ?? $rub->full_label }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-4">
            <label class="form-label small fw-semibold">J: SUB RUBRIKA ORCAMENTO CONTRATO (Kaskata C)</label>
            <select name="sub_rubric_id" id="sub_rubric_id" class="form-select" data-selected="{{ old('sub_rubric_id', $isEdit ? $process->sub_rubric_id : '') }}">
                <option value="">-- Hili Sub Rubrika --</option>
                @foreach($subRubrics ?? [] as $sr)
                    <option value="{{ $sr->id }}" @selected(old('sub_rubric_id', $isEdit ? $process->sub_rubric_id : '') == $sr->id)>{{ $sr->full_label_en ?? $sr->full_label }}</option>
                @endforeach
            </select>
        </div>
    </div>
</div>

<!-- 2. KLASIFIKASAUN PROGRAMÁTIKA (Kaskata B: PROGRAMA -> SUB PROGRAMA -> ATIVIDADE) -->
<div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-diagram-3 me-2 text-primary"></i>Seksaun 2: Klasifikasaun Programátika (Kaskata B)</span>
        <span class="badge bg-info-subtle text-info-emphasis border">Pozisaun defini iha UI (laiha koluna fiksu iha INPUT_DATA atuál)</span>
    </div>
    <div class="card-body row g-3">
        <div class="col-md-4">
            <label class="form-label small fw-semibold">PROGRAMA</label>
            <select name="program_id" id="program_id" class="form-select">
                <option value="">-- Hili PROGRAMA --</option>
                @foreach($programs as $prog)
                    <option value="{{ $prog->id }}" @selected(old('program_id', $isEdit ? $process->program_id : '') == $prog->id)>{{ $prog->full_label }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-4">
            <label class="form-label small fw-semibold">SUB PROGRAMA</label>
            <select name="sub_program_id" id="sub_program_id" class="form-select" data-selected="{{ old('sub_program_id', $isEdit ? $process->sub_program_id : '') }}">
                <option value="">-- Hili SUB PROGRAMA --</option>
                @foreach($subPrograms ?? [] as $sp)
                    <option value="{{ $sp->id }}" @selected(old('sub_program_id', $isEdit ? $process->sub_program_id : '') == $sp->id)>{{ $sp->full_label }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-4">
            <label class="form-label small fw-semibold">ATIVIDADE</label>
            <select name="activity_id" id="activity_id" class="form-select" data-selected="{{ old('activity_id', $isEdit ? $process->activity_id : '') }}">
                <option value="">-- Hili ATIVIDADE --</option>
                @foreach($activities ?? [] as $act)
                    <option value="{{ $act->id }}" @selected(old('activity_id', $isEdit ? $process->activity_id : '') == $act->id)>{{ $act->full_label }}</option>
                @endforeach
            </select>
        </div>
    </div>
</div>

<!-- 3. DADUS FINANSEIRU NO FÓRMULA (Koluna L - S) -->
<div class="card mb-4">
    <div class="card-header">
        <i class="bi bi-currency-dollar me-2 text-success"></i>Seksaun 3: Dadus Finanseiru iha USD ($) (Koluna L–S)
    </div>
    <div class="card-body row g-3">
        <div class="col-md-3">
            <label class="form-label small fw-semibold">L: ORCAMENTO ORIGINAL (USD) <span class="text-danger">*</span></label>
            <input type="number" step="0.01" min="0" name="orcamento_original" id="orcamento_original" value="{{ old('orcamento_original', $fin?->orcamento_original ?? '0.00') }}" class="form-control fin-input" required>
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold">M: +/- ORCAMENTO (USD)</label>
            <input type="number" step="0.01" name="alteracao_orcamento" id="alteracao_orcamento" value="{{ old('alteracao_orcamento', $fin?->alteracao_orcamento ?? '0.00') }}" class="form-control fin-input">
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold">N: ORCAMENTO CONTRATO (Auto)</label>
            <input type="text" id="preview_orcamento_contrato" class="form-control bg-light fw-bold" readonly>
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold">O: GASTA (USD)</label>
            <input type="number" step="0.01" min="0" name="gasta" id="gasta" value="{{ old('gasta', $fin?->gasta ?? '') }}" class="form-control fin-input" placeholder="Mamuk se seidauk gasta">
        </div>

        <div class="col-md-3">
            <label class="form-label small fw-semibold">P: SELU ONA (ACTUAL) (Auto)</label>
            <input type="text" id="preview_selu_ona" class="form-control bg-light" readonly>
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold">Q: BALANCO (Auto)</label>
            <input type="text" id="preview_balanco" class="form-control bg-light fw-semibold" readonly>
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold">R: PROSESU EZEKUSAUN (Auto %)</label>
            <input type="text" id="preview_prosesu_ezekusaun" class="form-control bg-light" readonly>
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold">S: KLASIFIKASAUN DESENPENHO (Kór de'it)</label>
            <div class="form-control bg-light d-flex align-items-center justify-content-center" style="height:38px;">
                <span id="preview_desenpenho_swatch" class="perf-swatch" style="width:100%;height:22px;background-color:#e2e8f0;"></span>
            </div>
        </div>
        <div class="col-md-12">
            <label class="form-label small fw-semibold">Nota Alterasaun Finanseira (ba Istória)</label>
            <input type="text" name="financial_note" value="{{ old('financial_note') }}" class="form-control form-control-sm" placeholder="Motivu ka referénsia ba lansamentu/alterasaun Gasta ka Orsamentu...">
        </div>
    </div>
</div>

<!-- 4. ADIANTAMENTU NO RETENSAUN (Koluna T - Y) -->
<div class="card mb-4">
    <div class="card-header">
        <i class="bi bi-wallet2 me-2 text-primary"></i>Seksaun 4: Adiantamentu no Retensaun (Koluna T–Y)
    </div>
    <div class="card-body row g-3">
        <div class="col-md-4">
            <label class="form-label small fw-semibold">T: VALOR PEDIDU ADIANTAMENTO (Auto 20%)</label>
            <input type="text" id="preview_adiantamento" class="form-control bg-light" readonly>
            <small class="text-muted">Aplika se N ≥ $100,000 + 505 + Konkursu Publiku.</small>
        </div>
        <div class="col-md-4">
            <label class="form-label small fw-semibold">U: DATA PAGO ADIANTAMENTO</label>
            <input type="date" name="data_pago_adiantamento" value="{{ old('data_pago_adiantamento', $adv?->data_pago_adiantamento?->format('Y-m-d')) }}" class="form-control">
        </div>
        <div class="col-md-4">
            <label class="form-label small fw-semibold">V: PORCENTO ADIANTAMENTO</label>
            <select name="porcento_adiantamento" class="form-select">
                <option value="">-- Hili % --</option>
                @foreach($advancePercentages as $pct)
                    <option value="{{ $pct }}" @selected(old('porcento_adiantamento', $adv?->porcento_adiantamento ? (int)$adv->porcento_adiantamento : '') == $pct)>{{ $pct }}%</option>
                @endforeach
            </select>
            <small class="text-warning-emphasis"><i class="bi bi-info-circle"></i> Regra orijenál Excel (N9 vs V9) hein hela konfirmasaun.</small>
        </div>

        <div class="col-md-4">
            <label class="form-label small fw-semibold">W: VALOR RETENSAUN (Auto 10%)</label>
            <input type="text" id="preview_retensaun" class="form-control bg-light" readonly>
            <small class="text-muted">Aplika se Kategoria = 505: Capital Development.</small>
        </div>
        <div class="col-md-4">
            <label class="form-label small fw-semibold">X: PAGAMENTO BA RETENSAUN</label>
            <select name="pagamento_ba_retensaun" class="form-select">
                <option value="">-- Hili --</option>
                <option value="SIM" @selected(old('pagamento_ba_retensaun', $ret?->pagamento_ba_retensaun) == 'SIM')>SIM</option>
                <option value="NAO" @selected(old('pagamento_ba_retensaun', $ret?->pagamento_ba_retensaun) == 'NAO')>LAE</option>
            </select>
        </div>
        <div class="col-md-4">
            <label class="form-label small fw-semibold">Y: DATA PAGO RETENSAUN</label>
            <input type="date" name="data_pago_retensaun" value="{{ old('data_pago_retensaun', $ret?->data_pago_retensaun?->format('Y-m-d')) }}" class="form-control">
        </div>
    </div>
</div>

<!-- 5. KONTRATU NO DATA SIRA (Koluna Z, AA - AF) -->
<div class="card mb-4">
    <div class="card-header">
        <i class="bi bi-calendar-range me-2 text-primary"></i>Seksaun 5: Data Kontratu no Kontajen Regresiva (Koluna Z, AA–AF)
    </div>
    <div class="card-body row g-3">
        <div class="col-md-2">
            <label class="form-label small fw-semibold">Z: TINAN</label>
            <input type="number" name="tinan" value="{{ old('tinan', $isEdit ? $process->tinan : date('Y')) }}" class="form-control">
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold">AA: DATA HAHU KONTRATU</label>
            <input type="date" name="data_hahu_kontratu" id="data_hahu_kontratu" value="{{ old('data_hahu_kontratu', $con?->data_hahu_kontratu?->format('Y-m-d')) }}" class="form-control date-calc">
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold">AB: DATA REMATA KONTRATU</label>
            <input type="date" name="data_remata_kontratu" id="data_remata_kontratu" value="{{ old('data_remata_kontratu', $con?->data_remata_kontratu?->format('Y-m-d')) }}" class="form-control date-calc">
        </div>
        <div class="col-md-4">
            <label class="form-label small fw-semibold">AC: TOTAL LORON KONTRATU (Auto)</label>
            <input type="text" id="preview_total_loron" class="form-control bg-light" readonly>
        </div>

        <div class="col-md-4">
            <label class="form-label small fw-semibold">AD: CONTAJEN REGRESIVA (Auto)</label>
            <input type="text" id="preview_contajen_regresiva" class="form-control bg-light fw-semibold" readonly placeholder="Automátiku husi AB">
        </div>
        <div class="col-md-4">
            <label class="form-label small fw-semibold">AE: ALTERASAUN DATA</label>
            <input type="date" name="alterasaun_data" id="alterasaun_data" value="{{ old('alterasaun_data', $con?->alterasaun_data?->format('Y-m-d')) }}" class="form-control date-calc">
        </div>
        <div class="col-md-4">
            <label class="form-label small fw-semibold">AF: CONTAJEN REGRESIVA BA DATA ALTERASAUN (Auto)</label>
            <input type="text" id="preview_contajen_alterasaun" class="form-control bg-light fw-semibold" readonly placeholder="Automátiku husi AE">
        </div>

        <div class="col-md-6">
            <label class="form-label small fw-semibold">Nº Kontratu (Referénsia)</label>
            <input type="text" name="contract_number" value="{{ old('contract_number', $con?->contract_number) }}" class="form-control">
        </div>
        <div class="col-md-6">
            <label class="form-label small fw-semibold">Motivu Alterasaun Data (ba Istória)</label>
            <input type="text" name="date_change_reason" value="{{ old('date_change_reason') }}" class="form-control" placeholder="Justifikasaun karik muda data">
        </div>
    </div>
</div>

<!-- 6. EZEKUSAUN, FORNESEDÓR NO APROVASAUN (Koluna AG - AT) -->
<div class="card mb-4">
    <div class="card-header">
        <i class="bi bi-building me-2 text-primary"></i>Seksaun 6: Projetu, Fornesedór (Vendor), Prosesu no Aprovasaun (Koluna AG–AT)
    </div>
    <div class="card-body row g-3">
        <div class="col-md-6">
            <label class="form-label small fw-semibold">AG: NOME PROJECTO <span class="text-danger">*</span></label>
            <input type="text" name="nome_projecto" value="{{ old('nome_projecto', $isEdit ? $process->nome_projecto : '') }}" class="form-control" required>
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold">AH: PONTO FOKAL (Automátiku)</label>
            <input type="text" name="ponto_fokal" value="{{ old('ponto_fokal', $isEdit ? ($process->ponto_fokal ?: auth()->user()->name) : auth()->user()->name) }}" class="form-control bg-light" readonly>
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold">AI: NUMERO PO</label>
            <input type="text" name="numero_po" value="{{ old('numero_po', $isEdit ? $process->numero_po : '') }}" class="form-control">
        </div>

        <div class="col-md-3">
            <label class="form-label small fw-semibold">AJ: LOKALIZASAUN PROJETU</label>
            @php
                $curLokProjetu = old('lokalizasaun_projetu', $isEdit ? $process->lokalizasaun_projetu : '');
                $lokList = ($projectLocations ?? \App\Models\ProjectLocation::where('is_active', true)->orderBy('sort_order')->orderBy('name')->pluck('name'))->toArray();
                if ($curLokProjetu && !in_array($curLokProjetu, $lokList, true)) {
                    $lokList[] = $curLokProjetu;
                }
            @endphp
            <select name="lokalizasaun_projetu" class="form-select">
                <option value="">-- Hili Lokalizasaun --</option>
                @foreach($lokList as $locName)
                    <option value="{{ $locName }}" @selected($curLokProjetu === $locName)>{{ $locName }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold">AK: PROSESU APROVISIONAMENTO</label>
            @php
                $curProsesuAprov = old('prosesu_aprovisionamento', $isEdit ? $process->prosesu_aprovisionamento : '');
                $stageList = ($procurementStages ?? \App\Models\ProcurementStage::where('is_active', true)->orderBy('sort_order')->orderBy('name')->pluck('name'))->toArray();
                if ($curProsesuAprov && !in_array($curProsesuAprov, $stageList, true)) {
                    $stageList[] = $curProsesuAprov;
                }
            @endphp
            <select name="prosesu_aprovisionamento" class="form-select">
                <option value="">-- Hili Prosesu --</option>
                @foreach($stageList as $stageName)
                    <option value="{{ $stageName }}" @selected($curProsesuAprov === $stageName)>{{ $stageName }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-4">
            <label class="form-label small fw-semibold">AL: VENDOR (Fornesedór)</label>
            <div class="input-group">
                <select name="company_id" id="company_id" class="form-select">
                    <option value="">-- Hili Fornesedór --</option>
                    @foreach($companies as $comp)
                        <option value="{{ $comp->id }}" @selected(old('company_id', $isEdit ? $process->company_id : '') == $comp->id)>{{ $comp->name }}</option>
                    @endforeach
                </select>
                @if(auth()->user()->hasPermission('fornecedores', 'create'))
                    <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#quickVendorModal" title="Fornesedór Foun">+</button>
                @endif
            </div>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold">AM: NUMERO TELEFONE</label>
            <input type="text" name="numero_telefone" id="numero_telefone" value="{{ old('numero_telefone', $isEdit ? $process->numero_telefone : '') }}" class="form-control">
        </div>

        <div class="col-md-3">
            <label class="form-label small fw-semibold">AN: DATA PAGO</label>
            <input type="date" name="data_pago" value="{{ old('data_pago', $isEdit ? $process->data_pago?->format('Y-m-d') : '') }}" class="form-control">
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold">AO: CATEGORIA (Modalidade)</label>
            @php
                $curCatAo = old('categoria', $isEdit ? $process->categoria : '');
                $catAoList = ($procurementCategories ?? \App\Models\ProcurementCategory::where('is_active', true)->orderBy('sort_order')->orderBy('name')->pluck('name'));
                $catAoArr = is_array($catAoList) ? $catAoList : $catAoList->toArray();
                if ($curCatAo && !in_array($curCatAo, $catAoArr, true)) {
                    $catAoArr[] = $curCatAo;
                }
            @endphp
            <select name="categoria" id="categoria_ao" class="form-select fin-input">
                <option value="">-- Hili --</option>
                @foreach($catAoArr as $pc)
                    <option value="{{ $pc }}" @selected($curCatAo === $pc)>{{ $pc }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold">AP: OBSERVASAUN</label>
            <input type="text" name="observasaun" value="{{ old('observasaun', $isEdit ? $process->observasaun : '') }}" class="form-control">
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold">AQ: STATUS PROSESU</label>
            @php
                $curStatusProsesu = old('status_prosesu', $isEdit ? $process->status_prosesu : 'On going');
                $rawSp = $statusProsesuOptions ?? \App\Models\ProcurementProcess::STATUS_PROSESU_OPTIONS;
                $statusProsesuList = is_array($rawSp) ? $rawSp : $rawSp->toArray();
                if ($curStatusProsesu && !in_array($curStatusProsesu, $statusProsesuList, true)) {
                    $statusProsesuList[] = $curStatusProsesu;
                }
            @endphp
            <select name="status_prosesu" class="form-select">
                <option value="">-- Hili Status Prosesu --</option>
                @foreach($statusProsesuList as $spOpt)
                    <option value="{{ $spOpt }}" @selected($curStatusProsesu === $spOpt)>{{ $spOpt }}</option>
                @endforeach
            </select>
        </div>

        <div class="col-md-3">
            <label class="form-label small fw-semibold">AR: ASSINATURA (Auto)</label>
            <input type="text" id="preview_assinatura" class="form-control bg-light fw-bold" readonly>
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold">AT: STATUS (Excel)</label>
            @php
                $curStatus = old('status', $isEdit ? $process->status : '');
                $statusList = $statusOptions ?? \App\Models\ProcurementProcess::STATUS_OPTIONS;
                if ($curStatus && !in_array($curStatus, $statusList, true)) {
                    $statusList[] = $curStatus;
                }
            @endphp
            <select name="status" class="form-select">
                <option value="">-- Hili Status --</option>
                @foreach($statusList as $stOpt)
                    <option value="{{ $stOpt }}" @selected($curStatus === $stOpt)>{{ $stOpt }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold">Estadu Fluxu (Workflow)</label>
            @php
                $curWf = old('workflow_status', $isEdit ? $process->workflow_status : 'Raskunhu');
                $wfList = ($workflowStatuses ?? \App\Models\WorkflowStatus::where('is_active', true)->orderBy('sort_order')->orderBy('name')->pluck('name'));
                $wfArr = is_array($wfList) ? $wfList : $wfList->toArray();
                if ($curWf && !in_array($curWf, $wfArr, true)) {
                    $wfArr[] = $curWf;
                }
            @endphp
            <select name="workflow_status" class="form-select">
                @foreach($wfArr as $wf)
                    <option value="{{ $wf }}" @selected($curWf === $wf)>{{ $wf }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold">Justifikasaun Mudansa Estadu</label>
            <input type="text" name="status_justification" value="{{ old('status_justification') }}" class="form-control">
        </div>
        <div class="col-12">
            <label class="form-label small fw-semibold">AS: NOTA OBSERVASAUN</label>
            <textarea name="nota_observasaun" rows="2" class="form-control">{{ old('nota_observasaun', $isEdit ? $process->nota_observasaun : '') }}</textarea>
        </div>
    </div>
</div>

@push('scripts')
<script>
const CASCADE_URLS = {
    divisions: "{{ route('api.cascade.divisions', ['directionId' => '__ID__']) }}",
    subPrograms: "{{ route('api.cascade.sub_programs', ['programId' => '__ID__']) }}",
    activities: "{{ route('api.cascade.activities', ['subProgramId' => '__ID__']) }}",
    rubrics: "{{ route('api.cascade.rubrics', ['budgetCategoryId' => '__ID__']) }}",
    subRubrics: "{{ route('api.cascade.sub_rubrics', ['rubricId' => '__ID__']) }}",
    company: "{{ route('api.cascade.company', ['companyId' => '__ID__']) }}"
};

function resetSelect(sel, placeholder) {
    sel.innerHTML = '';
    sel.add(new Option(placeholder, ''));
}

function formatCascadeLabel(item, preferEn = false) {
    if (preferEn && item.full_label_en) return item.full_label_en;
    if (item.full_label) return item.full_label;
    return item.code ? `${item.code}: ${item.name}` : (item.name || '');
}

async function loadCascade(parentSel, childSel, urlTemplate, placeholder, emptyLabel, preferEn = false, preselectValue = '') {
    const parentId = parentSel.value;
    resetSelect(childSel, placeholder);
    if (!parentId) return;

    childSel.disabled = true;
    childSel.options[0].text = 'Karrega hela...';

    try {
        const res = await fetch(urlTemplate.replace('__ID__', encodeURIComponent(parentId)), {
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            credentials: 'same-origin'
        });
        if (!res.ok) throw new Error(`HTTP ${res.status}`);
        const items = await res.json();

        // Ignore stale response if parent changed while fetching
        if (parentSel.value !== parentId) return;

        resetSelect(childSel, items.length ? placeholder : emptyLabel);
        items.forEach(i => {
            const opt = new Option(formatCascadeLabel(i, preferEn), i.id);
            if (preselectValue && String(i.id) === String(preselectValue)) {
                opt.selected = true;
            }
            childSel.add(opt);
        });
    } catch (err) {
        console.error('Cascade fetch error:', err);
        resetSelect(childSel, placeholder);
    } finally {
        childSel.disabled = false;
    }
}

const dirSel = document.getElementById('direction_id');
const divSel = document.getElementById('division_id');
const progSel = document.getElementById('program_id');
const subProgSel = document.getElementById('sub_program_id');
const actSel = document.getElementById('activity_id');
const catSel = document.getElementById('budget_category_id');
const rubSel = document.getElementById('rubric_id');
const subRubSel = document.getElementById('sub_rubric_id');

dirSel.addEventListener('change', function () {
    loadCascade(dirSel, divSel, CASCADE_URLS.divisions, '-- Hili DIVIZAUN --', '-- Laiha DIVIZAUN ba DIRESAUN ida-ne\'e --');
});

progSel.addEventListener('change', function () {
    resetSelect(actSel, '-- Hili ATIVIDADE --');
    loadCascade(progSel, subProgSel, CASCADE_URLS.subPrograms, '-- Hili SUB PROGRAMA --', '-- Laiha SUB PROGRAMA ba PROGRAMA ida-ne\'e --');
});

subProgSel.addEventListener('change', function () {
    loadCascade(subProgSel, actSel, CASCADE_URLS.activities, '-- Hili ATIVIDADE --', '-- Laiha ATIVIDADE ba SUB PROGRAMA ida-ne\'e --');
});

catSel.addEventListener('change', function () {
    resetSelect(subRubSel, '-- Hili Sub Rubrika --');
    recalcPreview();
    loadCascade(catSel, rubSel, CASCADE_URLS.rubrics, '-- Hili Rubrika --', '-- Laiha Rubrika ba Kategoria ida-ne\'e --', true);
});

rubSel.addEventListener('change', function () {
    loadCascade(rubSel, subRubSel, CASCADE_URLS.subRubrics, '-- Hili Sub Rubrika --', '-- Laiha Sub Rubrika ba Rubrika ida-ne\'e --', true);
});

document.addEventListener('DOMContentLoaded', async function () {
    // Hydrate child selects if browser restored parent selection or validation old() had parent without child options
    if (dirSel.value && divSel.options.length <= 1) {
        await loadCascade(dirSel, divSel, CASCADE_URLS.divisions, '-- Hili DIVIZAUN --', '-- Laiha DIVIZAUN ba DIRESAUN ida-ne\'e --', false, divSel.dataset.selected || '');
    }
    if (progSel.value && subProgSel.options.length <= 1) {
        await loadCascade(progSel, subProgSel, CASCADE_URLS.subPrograms, '-- Hili SUB PROGRAMA --', '-- Laiha SUB PROGRAMA ba PROGRAMA ida-ne\'e --', false, subProgSel.dataset.selected || '');
    }
    if (subProgSel.value && actSel.options.length <= 1) {
        await loadCascade(subProgSel, actSel, CASCADE_URLS.activities, '-- Hili ATIVIDADE --', '-- Laiha ATIVIDADE ba SUB PROGRAMA ida-ne\'e --', false, actSel.dataset.selected || '');
    }
    if (catSel.value && rubSel.options.length <= 1) {
        await loadCascade(catSel, rubSel, CASCADE_URLS.rubrics, '-- Hili Rubrika --', '-- Laiha Rubrika ba Kategoria ida-ne\'e --', true, rubSel.dataset.selected || '');
    }
    if (rubSel.value && subRubSel.options.length <= 1) {
        await loadCascade(rubSel, subRubSel, CASCADE_URLS.subRubrics, '-- Hili Sub Rubrika --', '-- Laiha Sub Rubrika ba Rubrika ida-ne\'e --', true, subRubSel.dataset.selected || '');
    }
});

document.getElementById('company_id').addEventListener('change', function () {
    if (!this.value) return;
    fetch(CASCADE_URLS.company.replace('__ID__', encodeURIComponent(this.value)), {
        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        credentials: 'same-origin'
    })
        .then(r => r.ok ? r.json() : null)
        .then(c => {
            if (c && c.phone) document.getElementById('numero_telefone').value = c.phone;
        })
        .catch(() => {});
});

function recalcPreview() {
    const l = parseFloat(document.getElementById('orcamento_original').value) || 0;
    const m = parseFloat(document.getElementById('alteracao_orcamento').value) || 0;
    const gastaRaw = document.getElementById('gasta').value;
    const hasGasta = gastaRaw !== '';
    const o = hasGasta ? (parseFloat(gastaRaw) || 0) : null;

    const n = Math.round((l + m) * 100) / 100;
    const hasN = Math.abs(n) >= 0.0001;

    document.getElementById('preview_orcamento_contrato').value = hasN ? '$' + n.toFixed(2) : '';
    document.getElementById('preview_selu_ona').value = hasGasta ? '$' + o.toFixed(2) : '';
    document.getElementById('preview_balanco').value = (hasN && hasGasta) ? '$' + (n - o).toFixed(2) : '';

    let pct = null;
    if (hasN && hasGasta && n !== 0) {
        pct = (o / n) * 100;
        document.getElementById('preview_prosesu_ezekusaun').value = pct.toFixed(2) + '%';
    } else {
        document.getElementById('preview_prosesu_ezekusaun').value = '';
    }

    const swatch = document.getElementById('preview_desenpenho_swatch');
    swatch.classList.remove('perf-alert');
    if (pct === null) {
        swatch.style.backgroundColor = '#e2e8f0';
    } else if (pct > 100) {
        swatch.style.backgroundColor = '#991b1b';
        swatch.classList.add('perf-alert');
    } else if (pct > 75) {
        swatch.style.backgroundColor = '#8b4513';
    } else if (pct > 50) {
        swatch.style.backgroundColor = '#16a34a';
    } else if (pct > 15) {
        swatch.style.backgroundColor = '#eab308';
    } else {
        swatch.style.backgroundColor = '#dc2626';
    }

    const catSel = document.getElementById('budget_category_id');
    const catOpt = catSel.options[catSel.selectedIndex];
    const is505 = catOpt && (catOpt.dataset.code === '505' || catOpt.text.startsWith('505:'));
    const ao = document.getElementById('categoria_ao').value;

    document.getElementById('preview_adiantamento').value = (hasN && n >= 100000 && is505 && ao === 'Konkursu Publiku')
        ? '$' + (n * 0.20).toFixed(2)
        : '';

    document.getElementById('preview_retensaun').value = (hasN && is505)
        ? '$' + (n * 0.10).toFixed(2)
        : '';

    document.getElementById('preview_assinatura').value = !hasN ? '' : (n > 50000 ? 'MINISTRO' : 'DG-DGSC');
}

function computeCountdownField(dateValue, outputEl) {
    outputEl.classList.remove('text-danger', 'text-warning', 'text-info', 'text-success');
    if (!dateValue) {
        outputEl.value = '';
        return;
    }

    const parts = dateValue.split('-').map(Number);
    const target = new Date(parts[0], parts[1] - 1, parts[2]);
    const now = new Date();
    const today = new Date(now.getFullYear(), now.getMonth(), now.getDate());

    const diffDays = Math.round((target - today) / (1000 * 60 * 60 * 24));
    if (diffDays < 0) {
        outputEl.value = 'remata ona';
        outputEl.classList.add('text-danger');
        return;
    }

    let years = target.getFullYear() - today.getFullYear();
    let months = target.getMonth() - today.getMonth();
    let days = target.getDate() - today.getDate();

    if (days < 0) {
        months -= 1;
        const prevMonthDays = new Date(target.getFullYear(), target.getMonth(), 0).getDate();
        days += prevMonthDays;
    }
    if (months < 0) {
        years -= 1;
        months += 12;
    }

    outputEl.value = `tinan ${years}, fulan ${months} no loron ${days} tan`;
    if (diffDays <= 7) outputEl.classList.add('text-danger');
    else if (diffDays <= 15) outputEl.classList.add('text-warning');
    else if (diffDays <= 30) outputEl.classList.add('text-info');
    else outputEl.classList.add('text-success');
}

function recalcDates() {
    const s = document.getElementById('data_hahu_kontratu').value;
    const e = document.getElementById('data_remata_kontratu').value;
    const ae = document.getElementById('alterasaun_data').value;
    const out = document.getElementById('preview_total_loron');

    if (!s || !e) {
        out.value = '';
    } else {
        const diff = Math.round((new Date(e) - new Date(s)) / (1000 * 60 * 60 * 24));
        out.value = diff >= 0 ? `Total loron kontratu ${diff} dias` : 'Data remata inválidu (< data hahú)';
    }

    computeCountdownField(e, document.getElementById('preview_contajen_regresiva'));
    computeCountdownField(ae, document.getElementById('preview_contajen_alterasaun'));
}

document.querySelectorAll('.fin-input').forEach(el => el.addEventListener('input', recalcPreview));
document.querySelectorAll('.fin-input').forEach(el => el.addEventListener('change', recalcPreview));
document.querySelectorAll('.date-calc').forEach(el => el.addEventListener('input', recalcDates));
document.querySelectorAll('.date-calc').forEach(el => el.addEventListener('change', recalcDates));

recalcPreview();
recalcDates();
</script>
@endpush
