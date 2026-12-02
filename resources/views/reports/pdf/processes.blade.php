<!DOCTYPE html>
<html lang="tet">
<head>
    <meta charset="UTF-8">
    <title>{{ $title }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #1e293b; }
        h2 { margin: 0 0 3px 0; color: #0f2942; font-size: 14px; }
        .meta { color: #64748b; margin-bottom: 10px; font-size: 8.5px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        th, td { border: 1px solid #cbd5e1; padding: 4px 5px; }
        th { background-color: #0f2942; color: #ffffff; text-align: left; }
        .text-end { text-align: right; }
        .text-center { text-align: center; }
        .totals { background: #e2e8f0; font-weight: bold; }
    </style>
</head>
<body>
    <h2>Ministériu Interiór – Diresaun Nasionál Aprovizionamentu</h2>
    <div class="meta"><strong>{{ $title }}</strong> | Jera iha {{ $generatedAt }} husi {{ $generatedBy }}</div>

    @if(!empty($groupedSummary))
    <table>
        <thead>
            <tr><th>Subtotál tuir Grupu</th><th class="text-center">Ktd</th><th class="text-end">Ors. Orijinál</th><th class="text-end">Ors. Kontratu</th><th class="text-end">Gasta</th><th class="text-end">Balansu</th></tr>
        </thead>
        <tbody>
        @foreach($groupedSummary as $gs)
            <tr>
                <td>{{ $gs['label'] }}</td>
                <td class="text-center">{{ $gs['count'] }}</td>
                <td class="text-end">${{ number_format($gs['orcamento_original'], 2) }}</td>
                <td class="text-end">${{ number_format($gs['orcamento_contrato'], 2) }}</td>
                <td class="text-end">${{ number_format($gs['gasta'], 2) }}</td>
                <td class="text-end">${{ number_format($gs['balanco'], 2) }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
    @endif

    <table>
        <thead>
            <tr>
                <th>NO</th>
                <th>DATA</th>
                <th>CPV</th>
                <th>DIRESAUN</th>
                <th>NOME PROJECTO</th>
                <th>VENDOR</th>
                <th class="text-end">ORCAMENTO ORIGINAL</th>
                <th class="text-end">ORCAMENTO CONTRATO</th>
                <th class="text-end">GASTA</th>
                <th class="text-end">BALANCO</th>
                <th class="text-end">EZEK. %</th>
                <th>ASSINATURA</th>
                <th>ESTADU</th>
            </tr>
        </thead>
        <tbody>
        @php $sOrig = 0; $sCont = 0; $sGas = 0; $sBal = 0; @endphp
        @foreach($processes as $p)
            @php
                $fin = $p->financialRecord;
                $sOrig += (float)($fin?->orcamento_original ?? 0);
                $sCont += (float)($fin?->orcamento_contrato ?? 0);
                $sGas += (float)($fin?->gasta ?? 0);
                $sBal += (float)($fin?->balanco ?? 0);
            @endphp
            <tr>
                <td>{{ $p->no }}</td>
                <td>{{ $p->data_registo_iha_sistema?->format('d/m/Y') }}</td>
                <td>{{ $p->numero_cpv ?? '-' }}</td>
                <td>{{ $p->direction?->name ?? '-' }}</td>
                <td>{{ $p->nome_projecto }}</td>
                <td>{{ $p->company?->name ?? $p->vendor_name_snapshot ?? '-' }}</td>
                <td class="text-end">${{ number_format((float)($fin?->orcamento_original ?? 0), 2) }}</td>
                <td class="text-end">${{ number_format((float)($fin?->orcamento_contrato ?? 0), 2) }}</td>
                <td class="text-end">${{ number_format((float)($fin?->gasta ?? 0), 2) }}</td>
                <td class="text-end">${{ number_format((float)($fin?->balanco ?? 0), 2) }}</td>
                <td class="text-end">{{ $fin?->prosesu_ezekusaun !== null ? number_format((float)$fin->prosesu_ezekusaun, 2) . '%' : '-' }}</td>
                <td>{{ $p->assinatura ?? '-' }}</td>
                <td>{{ $p->workflow_status }}</td>
            </tr>
        @endforeach
        </tbody>
        <tfoot>
            <tr class="totals">
                <td colspan="6">TOTÁL ({{ $processes->count() }} Prosesu) — USD</td>
                <td class="text-end">${{ number_format($sOrig, 2) }}</td>
                <td class="text-end">${{ number_format($sCont, 2) }}</td>
                <td class="text-end">${{ number_format($sGas, 2) }}</td>
                <td class="text-end">${{ number_format($sBal, 2) }}</td>
                <td colspan="3"></td>
            </tr>
        </tfoot>
    </table>
</body>
</html>
