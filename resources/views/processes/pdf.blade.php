<!DOCTYPE html>
<html lang="tet">
<head>
    <meta charset="UTF-8">
    <title>Prosesu NO {{ $process->no }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1e293b; }
        h2 { margin: 0 0 4px 0; color: #0f2942; }
        .sub { color: #64748b; margin-bottom: 14px; font-size: 10px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        th, td { border: 1px solid #cbd5e1; padding: 5px 7px; text-align: left; }
        th { background-color: #f1f5f9; width: 32%; font-weight: bold; }
        .sec { background: #0f2942; color: #fff; font-weight: bold; padding: 5px 8px; margin-top: 10px; }
    </style>
</head>
<body>
    <h2>Ministériu Interiór – Diresaun Nasionál Aprovizionamentu</h2>
    <div class="sub">Fixa Prosesu Aprovizionamentu NO {{ $process->no }} | Emite iha {{ now()->format('d/m/Y H:i') }}</div>

    <div class="sec">1. Identifikasaun no Klasifikasaun</div>
    <table>
        <tr><th>NO / Data Rejistu</th><td>{{ $process->no }} — {{ $process->data_registo_iha_sistema?->format('d/m/Y') }}</td></tr>
        <tr><th>NUMERO CPV / PR / PO</th><td>{{ $process->numero_cpv ?? '-' }} / {{ $process->numero_pr ?? '-' }} / {{ $process->numero_po ?? '-' }}</td></tr>
        <tr><th>DIRESAUN / DIVIZAUN</th><td>{{ $process->direction?->full_label ?? '-' }}<br>{{ $process->division?->full_label ?? '-' }}</td></tr>
        <tr><th>PROGRAMA / SUB PROGRAMA / ATIVIDADE</th><td>{{ $process->program?->full_label ?? '-' }} / {{ $process->subProgram?->full_label ?? '-' }} / {{ $process->activity?->full_label ?? '-' }}</td></tr>
        <tr><th>FONTES FINANSAMENTO</th><td>{{ $process->fundingSource?->full_label ?? '-' }}</td></tr>
        <tr><th>KATEGORIA / RUBRIKA / SUB RUBRIKA</th><td>{{ $process->budgetCategory?->full_label ?? '-' }} / {{ $process->rubric?->full_label ?? '-' }} / {{ $process->subRubric?->full_label ?? '-' }}</td></tr>
        <tr><th>NOME PROJECTO</th><td>{{ $process->nome_projecto }}</td></tr>
        <tr><th>VENDOR / TELEFONE</th><td>{{ $process->company?->name ?? $process->vendor_name_snapshot ?? '-' }} ({{ $process->numero_telefone ?? '-' }})</td></tr>
    </table>

    @php $fin = $process->financialRecord; @endphp
    <div class="sec">2. Ezekusaun Finanseira (USD)</div>
    <table>
        <tr><th>ORCAMENTO ORIGINAL (L)</th><td>${{ number_format((float)($fin?->orcamento_original ?? 0), 2) }}</td></tr>
        <tr><th>+/- ORCAMENTO (M)</th><td>${{ number_format((float)($fin?->alteracao_orcamento ?? 0), 2) }}</td></tr>
        <tr><th>ORCAMENTO CONTRATO (N)</th><td>{{ $fin?->orcamento_contrato !== null ? '$' . number_format((float)$fin->orcamento_contrato, 2) : '-' }}</td></tr>
        <tr><th>GASTA (O) / SELU ONA (P)</th><td>{{ $fin?->selu_ona_actual !== null ? '$' . number_format((float)$fin->selu_ona_actual, 2) : '-' }}</td></tr>
        <tr><th>BALANCO (Q)</th><td>{{ $fin?->balanco !== null ? '$' . number_format((float)$fin->balanco, 2) : '-' }}</td></tr>
        <tr><th>PROSESU EZEKUSAUN (R)</th><td>{{ $fin?->prosesu_ezekusaun !== null ? number_format((float)$fin->prosesu_ezekusaun, 2) . '%' : '-' }}</td></tr>
        <tr><th>ASSINATURA (AR) / ESTADU</th><td>{{ $process->assinatura ?? '-' }} / {{ $process->workflow_status }}</td></tr>
    </table>

    @php $con = $process->contract; @endphp
    <div class="sec">3. Kontratu, Adiantamentu no Retensaun</div>
    <table>
        <tr><th>Data Kontratu (AA - AB)</th><td>{{ $con?->data_hahu_kontratu?->format('d/m/Y') ?? '-' }} to'o {{ $con?->data_remata_kontratu?->format('d/m/Y') ?? '-' }} ({{ $con?->total_loron_kontratu_label ?? '-' }})</td></tr>
        <tr><th>Kontajen Regresiva (AD)</th><td>{{ $countdown['label'] ?: '-' }}</td></tr>
        <tr><th>Alterasaun Data (AE / AF)</th><td>{{ $con?->alterasaun_data?->format('d/m/Y') ?? '-' }} {{ $altCountdown['label'] ? '(' . $altCountdown['label'] . ')' : '' }}</td></tr>
        <tr><th>Adiantamentu (T / V / U)</th><td>{{ $process->advance?->valor_pedidu_adiantamento !== null ? '$' . number_format((float)$process->advance->valor_pedidu_adiantamento, 2) : '-' }} ({{ $process->advance?->porcento_adiantamento ? $process->advance->porcento_adiantamento . '%' : '-' }})</td></tr>
        <tr><th>Retensaun (W / X / Y)</th><td>{{ $process->retention?->valor_retensaun !== null ? '$' . number_format((float)$process->retention->valor_retensaun, 2) : '-' }} ({{ $process->retention?->pagamento_ba_retensaun ?? '-' }})</td></tr>
    </table>
</body>
</html>
