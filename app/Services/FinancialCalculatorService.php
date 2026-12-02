<?php

namespace App\Services;

use App\Models\BudgetCategory;
use App\Models\SystemSetting;
use Carbon\Carbon;

class FinancialCalculatorService
{
    /**
     * Compute all derived financial and contract values from raw INPUT_DATA inputs.
     *
     * Note:
     * - Coluna V (PORCENTO ADIANTAMENTO): authorized values are 25, 50, 75, 100.
     *   The original Excel formula (=IF(H9="505: Capital Development",IF(OR(N9="25%",...),N9,...)))
     *   inconsistently compared N9 (ORCAMENTO CONTRATO) instead of V9. We preserve V9 as a manual
     *   authorized dropdown and expose a configurable rule in SystemSetting until confirmed.
     * - Colunas AD & AF (CONTAJEN REGRESIVA): Excel formulas were incomplete, so countdown
     *   presentation and alert thresholds (30, 15, 7 days) are driven by SystemSetting.
     *
     * @return array{
     *   orcamento_original: string,
     *   alteracao_orcamento: string,
     *   orcamento_contrato: string|null,
     *   gasta: string|null,
     *   selu_ona_actual: string|null,
     *   balanco: string|null,
     *   prosesu_ezekusaun: string|null,
     *   klasifikasaun_desenpenho: string|null,
     *   is_over_budget: bool,
     *   valor_pedidu_adiantamento: string|null,
     *   valor_retensaun: string|null,
     *   assinatura: string|null
     * }
     */
    public function calculateFinancials(
        mixed $orcamentoOriginal,
        mixed $alteracaoOrcamento,
        mixed $gasta,
        ?BudgetCategory $budgetCategory,
        ?string $categoriaAo
    ): array {
        $l = $this->toDecimal($orcamentoOriginal ?? 0);
        $m = $this->toDecimal($alteracaoOrcamento ?? 0);

        // Coluna N: =IF(L2+M2=0,"",L2+M2)
        $nFloat = round($l + $m, 2);
        $orcamentoContrato = abs($nFloat) < 0.0001 ? null : $this->formatDecimal($nFloat);

        // Coluna O -> Coluna P: =IF(COUNT(O2)<1,"",SUM(O2))
        $hasGasta = $gasta !== null && $gasta !== '';
        $oFloat = $hasGasta ? round($this->toDecimal($gasta), 2) : null;
        $seluOnaActual = $oFloat !== null ? $this->formatDecimal($oFloat) : null;

        // Coluna Q: =IF(AND(N2<>"",P2<>""),N2-P2,"")
        $balanco = null;
        if ($orcamentoContrato !== null && $seluOnaActual !== null) {
            $balanco = $this->formatDecimal(round($nFloat - $oFloat, 2));
        }

        // Coluna R: =IFERROR(P2/N2,"") stored as percentage (0.0000 - 100.0000+)
        $prosesuEzekusaun = null;
        $pctFloat = null;
        if ($orcamentoContrato !== null && abs($nFloat) >= 0.01 && $seluOnaActual !== null) {
            $pctFloat = round(($oFloat / $nFloat) * 100, 4);
            $prosesuEzekusaun = number_format($pctFloat, 4, '.', '');
        }

        // Coluna S: KLASIFIKASAUN DESENPENHO (color-only classification)
        $klasifikasaun = null;
        $isOverBudget = false;
        if ($pctFloat !== null) {
            if ($pctFloat > 100.0) {
                $klasifikasaun = 'alert';
                $isOverBudget = true;
            } elseif ($pctFloat > 75.0) {
                $klasifikasaun = 'brown';
            } elseif ($pctFloat > 50.0) {
                $klasifikasaun = 'green';
            } elseif ($pctFloat > 15.0) {
                $klasifikasaun = 'yellow';
            } else {
                $klasifikasaun = 'red';
            }
        }

        $isCapitalDevelopment = $this->isCapitalDevelopment($budgetCategory);

        // Coluna T: =IF(AND(N2>=100000,H2="505: Capital Development",AO2="Konkursu Publiku"),N2*20%,"")
        $valorPediduAdiantamento = null;
        if (
            $orcamentoContrato !== null
            && $nFloat >= 100000.0
            && $isCapitalDevelopment
            && trim((string) $categoriaAo) === 'Konkursu Publiku'
        ) {
            $valorPediduAdiantamento = $this->formatDecimal(round($nFloat * 0.20, 2));
        }

        // Coluna W: =IF(AND(COUNT(N2)>=1,H2="505: Capital Development"),SUM(N2)*10%,"")
        $valorRetensaun = null;
        if ($orcamentoContrato !== null && $isCapitalDevelopment) {
            $valorRetensaun = $this->formatDecimal(round($nFloat * 0.10, 2));
        }

        // Coluna AR: =IF(N2="","",IF(N2>50000,"MINISTRO","DG-DGSC"))
        $assinatura = null;
        if ($orcamentoContrato !== null) {
            $assinatura = $nFloat > 50000.0 ? 'MINISTRO' : 'DG-DGSC';
        }

        return [
            'orcamento_original' => $this->formatDecimal($l),
            'alteracao_orcamento' => $this->formatDecimal($m),
            'orcamento_contrato' => $orcamentoContrato,
            'gasta' => $seluOnaActual,
            'selu_ona_actual' => $seluOnaActual,
            'balanco' => $balanco,
            'prosesu_ezekusaun' => $prosesuEzekusaun,
            'klasifikasaun_desenpenho' => $klasifikasaun,
            'is_over_budget' => $isOverBudget,
            'valor_pedidu_adiantamento' => $valorPediduAdiantamento,
            'valor_retensaun' => $valorRetensaun,
            'assinatura' => $assinatura,
        ];
    }

    /**
     * Coluna AC: TOTAL LORON KONTRATU
     * =ARRAYFORMULA(IF((AA2:AA="")+(AB2:AB=""),"","Total loron kontratu "&(AB2:AB-AA2:AA)&" dias"))
     *
     * @return array{days: int|null, label: string|null}
     */
    public function calculateContractDays(?Carbon $startDate, ?Carbon $endDate): array
    {
        if (!$startDate || !$endDate) {
            return ['days' => null, 'label' => null];
        }

        $days = (int) $startDate->startOfDay()->diffInDays($endDate->startOfDay(), false);
        if ($days < 0) {
            return ['days' => null, 'label' => null];
        }

        return [
            'days' => $days,
            'label' => "Total loron kontratu {$days} dias",
        ];
    }

    /**
     * Colunas AD & AF: Configurable countdown based on target date and SystemSetting alert thresholds.
     *
     * @return array{days_remaining: int|null, status: string, alert_level: string, label: string}
     */
    public function calculateCountdown(?Carbon $targetDate, ?Carbon $referenceDate = null): array
    {
        if (!$targetDate) {
            return [
                'days_remaining' => null,
                'status' => 'none',
                'alert_level' => 'secondary',
                'label' => '',
            ];
        }

        $today = ($referenceDate ?? Carbon::today())->startOfDay();
        $target = $targetDate->copy()->startOfDay();
        $days = (int) $today->diffInDays($target, false);

        $alert30 = (int) SystemSetting::getValue('countdown_alert_days_1', 30);
        $alert15 = (int) SystemSetting::getValue('countdown_alert_days_2', 15);
        $alert7 = (int) SystemSetting::getValue('countdown_alert_days_3', 7);

        if ($days < 0) {
            return [
                'days_remaining' => $days,
                'status' => 'expired',
                'alert_level' => 'danger',
                'label' => 'remata ona',
            ];
        }

        $diff = $today->diff($target);
        $excelLabel = "tinan {$diff->y}, fulan {$diff->m} no loron {$diff->d} tan";

        if ($days <= $alert7) {
            return [
                'days_remaining' => $days,
                'status' => 'expiring_soon',
                'alert_level' => 'danger',
                'label' => $excelLabel,
            ];
        }

        if ($days <= $alert15) {
            return [
                'days_remaining' => $days,
                'status' => 'expiring_soon',
                'alert_level' => 'warning',
                'label' => $excelLabel,
            ];
        }

        if ($days <= $alert30) {
            return [
                'days_remaining' => $days,
                'status' => 'expiring_soon',
                'alert_level' => 'info',
                'label' => $excelLabel,
            ];
        }

        return [
            'days_remaining' => $days,
            'status' => 'active',
            'alert_level' => 'success',
            'label' => $excelLabel,
        ];
    }

    public function isCapitalDevelopment(?BudgetCategory $category): bool
    {
        if (!$category) {
            return false;
        }

        if (trim((string) $category->code) === '505') {
            return true;
        }

        $label = strtolower(trim((string) $category->full_label));
        $labelEn = strtolower(trim((string) $category->full_label_en));

        return str_starts_with($label, '505:') || str_starts_with($labelEn, '505:');
    }

    public static function performanceColorMeta(?string $classification): array
    {
        return match ($classification) {
            'red' => ['hex' => '#dc2626', 'label' => '0% – 15% (Mean)'],
            'yellow' => ['hex' => '#eab308', 'label' => '> 15% – 50% (Kinur)'],
            'green' => ['hex' => '#16a34a', 'label' => '> 50% – 75% (Matak)'],
            'brown' => ['hex' => '#8b4513', 'label' => '> 75% – 100% (Kastanhu)'],
            'alert' => ['hex' => '#991b1b', 'label' => '> 100% (Liuhosi Orsamentu!)'],
            default => ['hex' => '#e2e8f0', 'label' => 'Seidauk iha ezekusaun'],
        };
    }

    private function toDecimal(mixed $value): float
    {
        if ($value === null || $value === '') {
            return 0.0;
        }
        return (float) str_replace([',', '$', ' '], '', (string) $value);
    }

    private function formatDecimal(float $value): string
    {
        return number_format($value, 2, '.', '');
    }
}
