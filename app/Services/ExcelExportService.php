<?php

namespace App\Services;

use App\Models\ProcurementProcess;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExcelExportService
{
    public function __construct(
        private readonly FinancialCalculatorService $calculator
    ) {}

    /**
     * Export procurement processes matching INPUT_DATA columns + programmatic columns.
     */
    public function exportProcesses(Collection $processes, string $title = 'Relatóriu Aprovizionamentu', string $filename = 'aprovizionamento_esportasaun.xlsx'): StreamedResponse
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('INPUT_DATA');

        $headers = [
            'NO',
            'DATA REGISTO IHA SISTEMA',
            'NUMERO CPV',
            'NUMERO PR',
            'DIRESAUN',
            'DIVIZAUN',
            'PROGRAMA (UI)',
            'SUB PROGRAMA (UI)',
            'ATIVIDADE (UI)',
            'FONTES FINANSAMENTO',
            'KATEGORIA ORCAMENTO',
            'RUBRIKA',
            'SUB RUBRIKA ORCAMENTO CONTRATO',
            'LOKAL IMPLEMENTASAUN',
            'ORCAMENTO ORIGINAL',
            '+/- ORCAMENTO',
            'ORCAMENTO CONTRATO',
            'GASTA',
            'SELU ONA (ACTUAL)',
            'BALANCO',
            'PROSESU EZEKUSAUN',
            'KLASIFIKASAUN DESENPENHO',
            'VALOR PEDIDU ADIANTAMENTO',
            'DATA PAGO ADIANTAMENTO',
            'PORCENTO ADIANTAMENTO',
            'VALOR RETENSAUN',
            'PAGAMENTO BA RETENSAUN',
            'DATA PAGO RETENSAUN',
            'TINAN',
            'DATA HAHU KONTRATU',
            'DATA REMATA KONTRATU',
            'TOTAL LORON KONTRATU',
            'CONTAJEN REGRESIVA',
            'ALTERASAUN DATA',
            'CONTAJEN REGRESIVA BA DATA ALTERASAUN',
            'NOME PROJECTO',
            'PONTO FOKAL',
            'NUMERO PO',
            'LOKALIZASAUN PROJETU',
            'PROSESU APROVISIONAMENTO',
            'VENDOR',
            'NUMERO TELEFONE',
            'DATA PAGO',
            'CATEGORIA',
            'OBSERVASAUN',
            'STATUS PROSESU',
            'ASSINATURA',
            'NOTA OBSERVASAUN',
            'STATUS',
            'WORKFLOW STATUS',
        ];

        $sheet->setCellValue('A1', $title . ' - Ministériu Interiór');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(13);

        $headerRowIndex = 3;
        foreach ($headers as $colIdx => $header) {
            $coord = Coordinate::stringFromColumnIndex($colIdx + 1) . $headerRowIndex;
            $sheet->setCellValue($coord, $header);
        }

        $lastCol = Coordinate::stringFromColumnIndex(count($headers));
        $sheet->getStyle("A{$headerRowIndex}:{$lastCol}{$headerRowIndex}")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 10],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1B365D']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);

        $rowIndex = 4;
        $sumOrig = 0.0;
        $sumAlt = 0.0;
        $sumCont = 0.0;
        $sumGasta = 0.0;
        $sumSelu = 0.0;
        $sumBal = 0.0;
        $sumAdv = 0.0;
        $sumRet = 0.0;

        /** @var ProcurementProcess $p */
        foreach ($processes as $p) {
            $fin = $p->financialRecord;
            $adv = $p->advance;
            $ret = $p->retention;
            $con = $p->contract;
            $countdown = $this->calculator->calculateCountdown($con?->data_remata_kontratu);
            $altCountdown = $this->calculator->calculateCountdown($con?->alterasaun_data);

            $sumOrig += (float) ($fin?->orcamento_original ?? 0);
            $sumAlt += (float) ($fin?->alteracao_orcamento ?? 0);
            $sumCont += (float) ($fin?->orcamento_contrato ?? 0);
            $sumGasta += (float) ($fin?->gasta ?? 0);
            $sumSelu += (float) ($fin?->selu_ona_actual ?? 0);
            $sumBal += (float) ($fin?->balanco ?? 0);
            $sumAdv += (float) ($adv?->valor_pedidu_adiantamento ?? 0);
            $sumRet += (float) ($ret?->valor_retensaun ?? 0);

            $rowValues = [
                $p->no,
                $p->data_registo_iha_sistema?->format('d/m/Y'),
                $p->numero_cpv,
                $p->numero_pr,
                $p->direction?->full_label,
                $p->division?->full_label,
                $p->program?->full_label,
                $p->subProgram?->full_label,
                $p->activity?->full_label,
                $p->fundingSource?->full_label,
                $p->budgetCategory?->full_label_en ?? $p->budgetCategory?->full_label,
                $p->rubric?->full_label_en ?? $p->rubric?->full_label,
                $p->subRubric?->full_label_en ?? $p->subRubric?->full_label,
                $p->location?->full_label,
                $fin ? (float) $fin->orcamento_original : 0,
                $fin ? (float) $fin->alteracao_orcamento : 0,
                $fin?->orcamento_contrato !== null ? (float) $fin->orcamento_contrato : '',
                $fin?->gasta !== null ? (float) $fin->gasta : '',
                $fin?->selu_ona_actual !== null ? (float) $fin->selu_ona_actual : '',
                $fin?->balanco !== null ? (float) $fin->balanco : '',
                $fin?->prosesu_ezekusaun !== null ? number_format((float) $fin->prosesu_ezekusaun, 2) . '%' : '',
                '', // Coluna S: color only
                $adv?->valor_pedidu_adiantamento !== null ? (float) $adv->valor_pedidu_adiantamento : '',
                $adv?->data_pago_adiantamento?->format('d/m/Y'),
                $adv?->porcento_adiantamento !== null ? number_format((float) $adv->porcento_adiantamento, 0) . '%' : '',
                $ret?->valor_retensaun !== null ? (float) $ret->valor_retensaun : '',
                $ret?->pagamento_ba_retensaun,
                $ret?->data_pago_retensaun?->format('d/m/Y'),
                $p->tinan,
                $con?->data_hahu_kontratu?->format('d/m/Y'),
                $con?->data_remata_kontratu?->format('d/m/Y'),
                $con?->total_loron_kontratu_label,
                $countdown['label'],
                $con?->alterasaun_data?->format('d/m/Y'),
                $altCountdown['label'],
                $p->nome_projecto,
                $p->ponto_fokal,
                $p->numero_po,
                $p->lokalizasaun_projetu,
                $p->prosesu_aprovisionamento,
                $p->company?->name ?? $p->vendor_name_snapshot,
                $p->numero_telefone,
                $p->data_pago?->format('d/m/Y'),
                $p->categoria,
                $p->observasaun,
                $p->status_prosesu,
                $p->assinatura,
                $p->nota_observasaun,
                $p->status,
                $p->workflow_status,
            ];

            foreach ($rowValues as $colIdx => $val) {
                $coord = Coordinate::stringFromColumnIndex($colIdx + 1) . $rowIndex;
                $sheet->setCellValue($coord, $val);
            }

            if ($fin?->klasifikasaun_desenpenho) {
                $colorMeta = FinancialCalculatorService::performanceColorMeta($fin->klasifikasaun_desenpenho);
                $hex = ltrim($colorMeta['hex'], '#');
                $colorCoord = Coordinate::stringFromColumnIndex(22) . $rowIndex;
                $sheet->getStyle($colorCoord)->getFill()
                    ->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB($hex);
            }

            foreach ([15, 16, 17, 18, 19, 20, 23, 26] as $moneyCol) {
                $moneyCoord = Coordinate::stringFromColumnIndex($moneyCol) . $rowIndex;
                $sheet->getStyle($moneyCoord)->getNumberFormat()->setFormatCode('"$"#,##0.00');
            }

            $rowIndex++;
        }

        // Totals Row
        $sheet->setCellValue("A{$rowIndex}", 'TOTAL (USD)');
        $sheet->setCellValue(Coordinate::stringFromColumnIndex(15) . $rowIndex, $sumOrig);
        $sheet->setCellValue(Coordinate::stringFromColumnIndex(16) . $rowIndex, $sumAlt);
        $sheet->setCellValue(Coordinate::stringFromColumnIndex(17) . $rowIndex, $sumCont);
        $sheet->setCellValue(Coordinate::stringFromColumnIndex(18) . $rowIndex, $sumGasta);
        $sheet->setCellValue(Coordinate::stringFromColumnIndex(19) . $rowIndex, $sumSelu);
        $sheet->setCellValue(Coordinate::stringFromColumnIndex(20) . $rowIndex, $sumBal);
        $sheet->setCellValue(Coordinate::stringFromColumnIndex(23) . $rowIndex, $sumAdv);
        $sheet->setCellValue(Coordinate::stringFromColumnIndex(26) . $rowIndex, $sumRet);

        $sheet->getStyle("A{$rowIndex}:{$lastCol}{$rowIndex}")->applyFromArray([
            'font' => ['bold' => true],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E2E8F0']],
            'borders' => ['top' => ['borderStyle' => Border::BORDER_THIN]],
        ]);
        foreach ([15, 16, 17, 18, 19, 20, 23, 26] as $moneyCol) {
            $moneyCoord = Coordinate::stringFromColumnIndex($moneyCol) . $rowIndex;
            $sheet->getStyle($moneyCoord)->getNumberFormat()->setFormatCode('"$"#,##0.00');
        }

        foreach (range(1, count($headers)) as $colIdx) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($colIdx))->setAutoSize(true);
        }

        return new StreamedResponse(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control' => 'max-age=0',
        ]);
    }
}
