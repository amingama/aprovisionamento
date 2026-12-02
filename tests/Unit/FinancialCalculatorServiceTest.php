<?php

namespace Tests\Unit;

use App\Models\BudgetCategory;
use App\Services\FinancialCalculatorService;
use Carbon\Carbon;
use Tests\TestCase;

class FinancialCalculatorServiceTest extends TestCase
{
    private FinancialCalculatorService $calc;

    protected function setUp(): void
    {
        parent::setUp();
        $this->calc = new FinancialCalculatorService();
    }

    public function test_column_n_returns_null_when_sum_is_zero(): void
    {
        $res = $this->calc->calculateFinancials(0, 0, null, null, null);
        $this->assertNull($res['orcamento_contrato']);
        $this->assertNull($res['assinatura']);
    }

    public function test_column_n_p_q_r_s_calculations_and_color_bands(): void
    {
        $cat502 = new BudgetCategory(['code' => '502', 'full_label' => '502: Current Goods and Services']);

        // 10% -> red
        $r1 = $this->calc->calculateFinancials(1000, 0, 100, $cat502, 'Adjustu Direitu');
        $this->assertSame('1000.00', $r1['orcamento_contrato']);
        $this->assertSame('100.00', $r1['selu_ona_actual']);
        $this->assertSame('900.00', $r1['balanco']);
        $this->assertSame('10.0000', $r1['prosesu_ezekusaun']);
        $this->assertSame('red', $r1['klasifikasaun_desenpenho']);
        $this->assertSame('DG-DGSC', $r1['assinatura']);

        // 35% -> yellow
        $r2 = $this->calc->calculateFinancials(1000, 0, 350, $cat502, 'Adjustu Direitu');
        $this->assertSame('yellow', $r2['klasifikasaun_desenpenho']);

        // 60% -> green
        $r3 = $this->calc->calculateFinancials(1000, 0, 600, $cat502, 'Adjustu Direitu');
        $this->assertSame('green', $r3['klasifikasaun_desenpenho']);

        // 90% -> brown
        $r4 = $this->calc->calculateFinancials(1000, 0, 900, $cat502, 'Adjustu Direitu');
        $this->assertSame('brown', $r4['klasifikasaun_desenpenho']);

        // >100% -> alert + over budget
        $r5 = $this->calc->calculateFinancials(1000, 0, 1200, $cat502, 'Adjustu Direitu');
        $this->assertSame('alert', $r5['klasifikasaun_desenpenho']);
        $this->assertTrue($r5['is_over_budget']);
    }

    public function test_columns_t_w_and_ar_for_capital_development_and_thresholds(): void
    {
        $cat505 = new BudgetCategory(['code' => '505', 'full_label' => '505: Capital Development']);

        // N >= 100,000 + 505 + Konkursu Publiku => T = 20%, W = 10%, AR = MINISTRO
        $res = $this->calc->calculateFinancials(150000, 0, 0, $cat505, 'Konkursu Publiku');
        $this->assertSame('30000.00', $res['valor_pedidu_adiantamento']);
        $this->assertSame('15000.00', $res['valor_retensaun']);
        $this->assertSame('MINISTRO', $res['assinatura']);

        // N = 60,000 + 505 + Konkursu Publiku => T = null, W = 6000, AR = MINISTRO
        $res2 = $this->calc->calculateFinancials(60000, 0, null, $cat505, 'Konkursu Publiku');
        $this->assertNull($res2['valor_pedidu_adiantamento']);
        $this->assertSame('6000.00', $res2['valor_retensaun']);
        $this->assertSame('MINISTRO', $res2['assinatura']);
        $this->assertNull($res2['selu_ona_actual']);
        $this->assertNull($res2['balanco']);

        // N = 50,000 => AR = DG-DGSC (strictly > 50,000 for MINISTRO)
        $res3 = $this->calc->calculateFinancials(50000, 0, null, $cat505, 'Solisitasaun Kotasaun');
        $this->assertSame('DG-DGSC', $res3['assinatura']);
    }

    public function test_contract_days_calculation(): void
    {
        $days = $this->calc->calculateContractDays(
            Carbon::parse('2026-01-01'),
            Carbon::parse('2026-05-01')
        );
        $this->assertSame(120, $days['days']);
        $this->assertSame('Total loron kontratu 120 dias', $days['label']);
    }

    public function test_countdown_matches_excel_tetum_formula_format(): void
    {
        $ref = Carbon::parse('2026-11-30');

        $empty = $this->calc->calculateCountdown(null, $ref);
        $this->assertSame('', $empty['label']);

        $expired = $this->calc->calculateCountdown(Carbon::parse('2025-12-31'), $ref);
        $this->assertSame('remata ona', $expired['label']);
        $this->assertSame('danger', $expired['alert_level']);

        $future1 = $this->calc->calculateCountdown(Carbon::parse('2026-12-31'), $ref);
        $this->assertSame('tinan 0, fulan 1 no loron 1 tan', $future1['label']);

        $future2 = $this->calc->calculateCountdown(Carbon::parse('2027-06-05'), $ref);
        $this->assertSame('tinan 0, fulan 6 no loron 6 tan', $future2['label']);
    }
}
