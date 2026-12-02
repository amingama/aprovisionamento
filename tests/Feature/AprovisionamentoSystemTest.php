<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\BudgetCategory;
use App\Models\Company;
use App\Models\Direction;
use App\Models\Division;
use App\Models\FundingSource;
use App\Models\Location;
use App\Models\ProcurementProcess;
use App\Models\Program;
use App\Models\Rubric;
use App\Models\SubProgram;
use App\Models\SubRubric;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class AprovisionamentoSystemTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_login_and_role_permissions_enforce_three_access_levels(): void
    {
        $super = User::where('username', 'superadmin')->firstOrFail();
        $admin = User::where('username', 'admin.dna')->firstOrFail();
        $user = User::where('username', 'tecnico.dna')->firstOrFail();

        // Login via form
        $this->post('/login', ['login' => 'superadmin@mi.gov.tl', 'password' => env('SEED_SUPERADMIN_PASS', 'AdminMI@2026')])
            ->assertRedirect(route('dashboard'));
        $this->post('/logout');

        // User cannot access Master Data, Users, Audit, Settings
        $this->actingAs($user);
        $this->get(route('dashboard'))->assertOk();
        $this->get(route('processes.create'))->assertOk();
        $this->get(route('master_data.index'))->assertStatus(403);
        $this->get(route('users.index'))->assertStatus(403);
        $this->get(route('audit.index'))->assertStatus(403);
        $this->get(route('settings.index'))->assertStatus(403);

        // Admin can access processes, companies, reports, but not users/audit/settings
        $this->actingAs($admin);
        $this->get(route('processes.index'))->assertOk();
        $this->get(route('companies.index'))->assertOk();
        $this->get(route('reports.index'))->assertOk();
        $this->get(route('users.index'))->assertStatus(403);

        // Superadmin accesses everything
        $this->actingAs($super);
        $this->get(route('master_data.index'))->assertOk();
        $this->get(route('users.index'))->assertOk();
        $this->get(route('audit.index'))->assertOk();
        $this->get(route('settings.index'))->assertOk();
    }

    public function test_cascading_dropdowns_and_process_lifecycle_with_histories(): void
    {
        $super = User::where('username', 'superadmin')->firstOrFail();
        $this->actingAs($super);

        // Seed hierarchical Master Data
        $dir1 = Direction::create(['code' => 'D01', 'name' => 'Direção Finanças', 'full_label' => 'D01: Direção Finanças', 'is_active' => true]);
        $dir2 = Direction::create(['code' => 'D02', 'name' => 'Direção Logística', 'full_label' => 'D02: Direção Logística', 'is_active' => true]);
        $div1 = Division::create(['direction_id' => $dir1->id, 'code' => 'D0101', 'name' => 'Divisão Aprovisionamento', 'full_label' => 'D0101: Divisão Aprovisionamento', 'is_active' => true]);
        $div2 = Division::create(['direction_id' => $dir2->id, 'code' => 'D0201', 'name' => 'Divisão Frota', 'full_label' => 'D0201: Divisão Frota', 'is_active' => true]);

        $prog = Program::create(['code' => 'P01', 'name' => 'Segurança Interna', 'full_label' => 'P01: Segurança Interna', 'is_active' => true]);
        $subProg = SubProgram::create(['program_id' => $prog->id, 'code' => 'P0101', 'name' => 'Infraestrutura', 'full_label' => 'P0101: Infraestrutura', 'is_active' => true]);
        $act = Activity::create(['sub_program_id' => $subProg->id, 'code' => 'P010101', 'name' => 'Construção Posto', 'full_label' => 'P010101: Construção Posto', 'is_active' => true]);

        $cat505 = BudgetCategory::create(['code' => '505', 'name' => 'Capital de Desenvolvimento', 'name_en' => 'Capital Development', 'full_label' => '505: Capital de Desenvolvimento', 'full_label_en' => '505: Capital Development', 'is_active' => true]);
        $rub = Rubric::create(['budget_category_id' => $cat505->id, 'code' => '50501', 'name' => 'Capital Fixo', 'name_en' => 'Fixed Capital', 'full_label' => '50501: Capital Fixo', 'full_label_en' => '50501: Fixed Capital', 'is_active' => true]);
        $subRub = SubRubric::create(['rubric_id' => $rub->id, 'code' => '5050102', 'name' => 'Edifícios Administrativos', 'name_en' => 'Administrative Buildings', 'full_label' => '5050102: Edifícios Administrativos', 'full_label_en' => '5050102: Administrative Buildings', 'is_active' => true]);

        $fonte = FundingSource::create(['code' => '0100', 'name' => 'Tesouro MI', 'full_label' => '0100: Tesouro MI', 'is_active' => true]);
        $loc = Location::create(['code' => '001', 'name' => 'Dili', 'full_label' => '001: Dili', 'is_active' => true]);
        $company = Company::create(['name' => 'Empresa Teste Lda', 'phone' => '77112233', 'address' => 'Dili', 'status' => 'active']);

        // Test Cascade API endpoints
        $this->getJson(route('api.cascade.divisions', $dir1->id))
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonFragment(['code' => 'D0101']);

        $this->getJson(route('api.cascade.sub_programs', $prog->id))->assertOk()->assertJsonFragment(['code' => 'P0101']);
        $this->getJson(route('api.cascade.activities', $subProg->id))->assertOk()->assertJsonFragment(['code' => 'P010101']);
        $this->getJson(route('api.cascade.rubrics', $cat505->id))->assertOk()->assertJsonFragment(['code' => '50501']);
        $this->getJson(route('api.cascade.sub_rubrics', $rub->id))->assertOk()->assertJsonFragment(['code' => '5050102']);
        $this->getJson(route('api.cascade.company', $company->id))->assertOk()->assertJsonFragment(['phone' => '77112233']);

        // Form renders AD, AF, Status/AJ/AK dropdowns from DB, and auto-filled AH: PONTO FOKAL
        $this->get(route('processes.create'))
            ->assertOk()
            ->assertSee('AD: CONTAJEN REGRESIVA (Auto)')
            ->assertSee('AF: CONTAJEN REGRESIVA BA DATA ALTERASAUN (Auto)')
            ->assertSee('<select name="status"', false)
            ->assertSee('<select name="status_prosesu"', false)
            ->assertSee('<select name="lokalizasaun_projetu"', false)
            ->assertSee('<select name="prosesu_aprovisionamento"', false)
            ->assertSee('Baucau')
            ->assertSee('Submisaun Dokumentus')
            ->assertSee('Material Eskritorio')
            ->assertSee('DNFPL')
            ->assertSee('Kontratu Asinadu')
            ->assertSee('APROVADO')
            ->assertSee('On going')
            ->assertSee($super->name);

        // Reject invalid cross-hierarchy combination (div2 belongs to dir2, not dir1)
        $this->post(route('processes.store'), [
            'data_registo_iha_sistema' => '2026-12-01',
            'direction_id' => $dir1->id,
            'division_id' => $div2->id,
            'orcamento_original' => 1000,
            'nome_projecto' => 'Teste Inválido',
        ])->assertSessionHasErrors('division_id');

        // Reject contract end date before start date
        $this->post(route('processes.store'), [
            'data_registo_iha_sistema' => '2026-12-01',
            'orcamento_original' => 1000,
            'data_hahu_kontratu' => '2026-06-01',
            'data_remata_kontratu' => '2026-05-01',
            'nome_projecto' => 'Teste Data Inválida',
        ])->assertSessionHasErrors('data_remata_kontratu');

        // Valid process creation
        $this->post(route('processes.store'), [
            'no' => 1,
            'data_registo_iha_sistema' => '2026-12-01',
            'numero_cpv' => '2026-MI-COM-001',
            'numero_pr' => '2026-MI-PR-001',
            'direction_id' => $dir1->id,
            'division_id' => $div1->id,
            'program_id' => $prog->id,
            'sub_program_id' => $subProg->id,
            'activity_id' => $act->id,
            'funding_source_id' => $fonte->id,
            'budget_category_id' => $cat505->id,
            'rubric_id' => $rub->id,
            'sub_rubric_id' => $subRub->id,
            'location_id' => $loc->id,
            'orcamento_original' => 120000,
            'alteracao_orcamento' => 0,
            'gasta' => 66000,
            'porcento_adiantamento' => 25,
            'data_hahu_kontratu' => '2026-01-01',
            'data_remata_kontratu' => '2026-05-01',
            'nome_projecto' => 'Construção Posto Policial',
            'company_id' => $company->id,
            'categoria' => 'Konkursu Publiku',
            'tinan' => 2026,
        ])->assertRedirect();

        $process = ProcurementProcess::firstOrFail();
        $this->assertSame($super->name, $process->ponto_fokal);
        $this->assertSame('120000.00', $process->financialRecord->orcamento_contrato);
        $this->assertSame('66000.00', $process->financialRecord->selu_ona_actual);
        $this->assertSame('54000.00', $process->financialRecord->balanco);
        $this->assertSame('green', $process->financialRecord->klasifikasaun_desenpenho); // 55% -> green
        $this->assertSame('24000.00', $process->advance->valor_pedidu_adiantamento); // 20%
        $this->assertSame('12000.00', $process->retention->valor_retensaun); // 10%
        $this->assertSame('MINISTRO', $process->assinatura);
        $this->assertSame('Total loron kontratu 120 dias', $process->contract->total_loron_kontratu_label);

        // Update Gasta & contract date -> check FinancialHistory & ContractDateChange preserved
        $this->put(route('processes.update', $process), [
            'data_registo_iha_sistema' => '2026-12-01',
            'direction_id' => $dir1->id,
            'division_id' => $div1->id,
            'budget_category_id' => $cat505->id,
            'orcamento_original' => 120000,
            'alteracao_orcamento' => 0,
            'gasta' => 96000,
            'financial_note' => 'Segundo pagamento',
            'data_hahu_kontratu' => '2026-01-01',
            'data_remata_kontratu' => '2026-06-01',
            'date_change_reason' => 'Prorrogação aprovada',
            'nome_projecto' => 'Construção Posto Policial',
            'categoria' => 'Konkursu Publiku',
        ])->assertRedirect();

        $process->refresh();
        $this->assertSame('brown', $process->financialRecord->klasifikasaun_desenpenho); // 80% -> brown
        $this->assertEquals(2, $process->financialHistories()->count());
        $this->assertEquals(1, $process->contractDateChanges()->count());

        // Deleting process with financial history is blocked
        $this->delete(route('processes.destroy', $process))->assertSessionHasErrors('delete');

        // Master Data delete in use deactivates instead of deleting
        $this->delete(route('master_data.destroy', ['directions', $dir1->id]))->assertRedirect();
        $this->assertFalse($dir1->fresh()->is_active);

        // Dashboard AJAX & Report Exports work cleanly
        $this->getJson(route('dashboard', ['ajax' => 1]))
            ->assertOk()
            ->assertJsonPath('kpis.total_processos', 1);

        $this->get(route('reports.index', 'geral'))->assertOk();
        $this->get(route('reports.export.excel', 'geral'))->assertOk();
        $this->get(route('reports.export.pdf', 'geral'))->assertOk();
    }

    public function test_excel_import_preview_detects_validation_and_imports_valid_rows(): void
    {
        $super = User::where('username', 'superadmin')->firstOrFail();
        $this->actingAs($super);

        // Build a small valid xlsx matching INPUT_DATA headers
        $ss = new Spreadsheet();
        $ws = $ss->getActiveSheet();
        $ws->setTitle('INPUT_DATA');
        $ws->fromArray([
            ['NO', 'DATA REGISTO IHA SISTEMA', 'NUMERO CPV', 'ORCAMENTO ORIGINAL', '+/- ORCAMENTO', 'GASTA', 'NOME PROJECTO', 'TINAN'],
            [101, '2026-12-01', '2026-MI-COM-101', 25000, 0, 5000, 'Aquisição Material', 2026],
            ['', '2026-12-01', '2026-MI-COM-ERR', -50, 0, 0, 'Linha Inválida', 2026],
        ]);
        $tmpPath = storage_path('app/private/test_import.xlsx');
        @mkdir(dirname($tmpPath), 0777, true);
        (new Xlsx($ss))->save($tmpPath);

        $file = new UploadedFile($tmpPath, 'test_import.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

        $response = $this->post(route('import.preview'), ['file' => $file]);
        $response->assertRedirect(route('import.index'));

        $previewId = session('input_data_preview_id');
        $this->assertNotEmpty($previewId);

        $this->post(route('import.confirm'), ['preview_id' => $previewId])
            ->assertRedirect(route('import.index'));

        $this->assertDatabaseHas('procurement_processes', ['no' => 101, 'nome_projecto' => 'Aquisição Material']);
        $this->assertDatabaseMissing('procurement_processes', ['nome_projecto' => 'Linha Inválida']);
        @unlink($tmpPath);
    }

    public function test_all_sidebar_modules_approval_cancel_attachments_and_backup_work(): void
    {
        $super = User::where('username', 'superadmin')->firstOrFail();
        $this->actingAs($super);

        // All sidebar views render cleanly (200 OK)
        foreach ([
            route('processes.index'),
            route('processes.scope', 'em-curso'),
            route('processes.scope', 'concluidos'),
            route('processes.scope', 'pendentes'),
            route('processes.scope', 'cancelados'),
            route('budget.index', 'original'),
            route('budget.index', 'balanco'),
            route('contracts.index'),
            route('contracts.index', 'contagem'),
            route('advances.index', 'valor'),
            route('retentions.index', 'valor'),
            route('companies.index'),
            route('reports.index', 'contratos-a-terminar'),
            route('reports.index', 'assinatura-aprovacao'),
            route('master_data.index', 'directions'),
            route('master_data.index', 'companies'),
            route('users.index'),
            route('audit.index'),
            route('settings.index'),
            route('import.index'),
        ] as $url) {
            $this->get($url)->assertOk();
        }

        // Create process & test approval, status change, attachment upload, cancel, print PDF, backup
        $this->post(route('processes.store'), [
            'no' => 200,
            'data_registo_iha_sistema' => '2026-12-01',
            'orcamento_original' => 75000,
            'nome_projecto' => 'Projeto Teste Completo',
        ])->assertRedirect();

        $process = ProcurementProcess::where('no', 200)->firstOrFail();

        $this->post(route('processes.approve', $process), [
            'decision' => 'approved',
            'notes' => 'Aprovado pelo Ministro',
        ])->assertRedirect();
        $this->assertSame('APROVADO', $process->fresh()->status);

        $this->post(route('processes.status', $process), [
            'new_status' => 'Iha Ezekusaun',
            'justification' => 'Hahú servisu',
        ])->assertRedirect();
        $this->assertSame('Iha Ezekusaun', $process->fresh()->workflow_status);

        $doc = UploadedFile::fake()->create('contrato.pdf', 50, 'application/pdf');
        $this->post(route('processes.attachments.upload', $process), [
            'document_type' => 'Kontratu',
            'document' => $doc,
        ])->assertRedirect();
        $this->assertEquals(1, $process->attachments()->count());

        $this->get(route('processes.print', $process))->assertOk();
        $this->get(route('settings.backup'))->assertOk();

        $this->post(route('processes.cancel', $process), [
            'cancel_reason' => 'Kanselamentu justifikadu',
        ])->assertRedirect();
        $this->assertSame('Kanseladu', $process->fresh()->workflow_status);
        $this->assertTrue($process->fresh()->is_archived);
    }

    public function test_admin_and_user_can_update_profile_photo_and_change_password(): void
    {
        Storage::fake();

        $admin = User::where('username', 'admin.dna')->firstOrFail();
        $user = User::where('username', 'tecnico.dna')->firstOrFail();

        // Admin sees Meu Perfíl & Password menu, uploads profile photo, and updates password
        $this->actingAs($admin);
        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee(route('profile.edit'));

        $this->get(route('profile.edit'))->assertOk()->assertSee('Altera Palavra-pase');

        $avatar = UploadedFile::fake()->image('admin_avatar.png', 120, 120);
        $this->put(route('profile.update'), [
            'name' => 'Admin MI Atualizadu',
            'profile_photo' => $avatar,
        ])->assertRedirect();

        $admin->refresh();
        $this->assertSame('Admin MI Atualizadu', $admin->name);
        $this->assertNotNull($admin->profile_photo_path);
        Storage::assertExists($admin->profile_photo_path);
        $this->get(route('profile.photo', $admin))->assertOk();

        // Reject wrong current password
        $this->put(route('profile.password'), [
            'current_password' => 'WrongPass123',
            'password' => 'NovaSenha@2026',
            'password_confirmation' => 'NovaSenha@2026',
        ])->assertSessionHasErrors('current_password');

        // Accept valid current password for User role too
        $this->actingAs($user);
        $this->get(route('profile.edit'))->assertOk();
        $this->put(route('profile.password'), [
            'current_password' => env('SEED_USER_PASS', 'TecnicoMI@2026'),
            'password' => 'TecnicoNovo@2026',
            'password_confirmation' => 'TecnicoNovo@2026',
        ])->assertRedirect();

        $this->assertTrue(Hash::check('TecnicoNovo@2026', $user->fresh()->password));
    }
}
