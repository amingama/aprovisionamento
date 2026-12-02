<?php

namespace Tests\Feature;

use App\Models\Direction;
use App\Models\Notice;
use App\Models\NoticeAttachment;
use App\Models\NoticeCategory;
use App\Models\Permission;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DigitalNoticeBoardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_timezone_and_eight_notice_categories_are_configured(): void
    {
        $this->assertSame('Asia/Dili', config('app.timezone'));
        $this->assertEquals(8, NoticeCategory::count());
        $this->assertDatabaseHas('notice_categories', ['name' => 'ANÚNSIU OFISIÁL']);
        $this->assertDatabaseHas('notice_categories', ['name' => 'FERIADU']);
    }

    public function test_publish_approval_attachments_notifications_validity_and_security(): void
    {
        Storage::fake();

        $admin = User::where('username', 'admin.dna')->firstOrFail();
        $tecnico = User::where('username', 'tecnico.dna')->firstOrFail();

        $dir1 = Direction::create(['code' => 'D10', 'name' => 'Diresaun Finansa', 'full_label' => 'D10: Diresaun Finansa', 'is_active' => true]);
        $dir2 = Direction::create(['code' => 'D20', 'name' => 'Diresaun Lojiístika', 'full_label' => 'D20: Diresaun Lojiístika', 'is_active' => true]);
        $tecnico->update(['direction_id' => $dir1->id]);

        $catOfficial = NoticeCategory::where('code', 'ANUNSIU_OFISIAL')->firstOrFail();
        $catMeeting = NoticeCategory::where('code', 'REUNIAUN')->firstOrFail();

        // Funsionáriu (User) cannot create without create permission
        $this->actingAs($tecnico);
        $this->get(route('notices.create'))->assertStatus(403);

        // Grant create permission (simulating Xefe Departamentu / Diretor Nasional without approve)
        $createPerm = Permission::where('slug', 'papan_informasaun.create')->firstOrFail();
        $tecnico->customPermissions()->sync([$createPerm->id => ['allowed' => true]]);

        $this->post(route('notices.store'), [
            'notice_category_id' => $catMeeting->id,
            'title' => 'Reuniaun Koordenasaun',
            'content' => 'Reuniaun sei halo iha salaun prinsipál.',
            'importance' => 'IMPORTANTE',
            'department_name' => 'Departamentu Aprovizionamentu',
            'target_scope' => 'institution',
            'submit_action' => 'publish',
        ])->assertRedirect();

        $pendingNotice = Notice::where('title', 'Reuniaun Koordenasaun')->firstOrFail();
        $this->assertSame('pending_approval', $pendingNotice->status);

        // Admin approves & publishes it
        $this->actingAs($admin);
        $this->post(route('notices.approve', $pendingNotice), [
            'decision' => 'approved',
            'notes' => 'Aprovadu ba publikasaun.',
        ])->assertRedirect();
        $this->assertSame('published', $pendingNotice->fresh()->status);

        // Admin publishes a CRITICAL notice with photo & PDF
        $img = UploadedFile::fake()->image('anunsiu.jpg', 200, 120);
        $pdf = UploadedFile::fake()->create('despaxu.pdf', 100, 'application/pdf');
        $today = Carbon::today('Asia/Dili')->toDateString();
        $nextWeek = Carbon::today('Asia/Dili')->addDays(7)->toDateString();

        $this->post(route('notices.store'), [
            'notice_category_id' => $catOfficial->id,
            'title' => 'Despaxu Ministériu Urjente',
            'content' => 'Informasaun krítika ba funsionáriu hotu.',
            'importance' => 'KRÍTIKU',
            'publication_date' => $today,
            'publication_time' => '08:30',
            'valid_from' => $today,
            'valid_until' => $nextWeek,
            'department_name' => 'Gabinete Ministru',
            'target_scope' => 'institution',
            'image' => $img,
            'attachments' => [$pdf],
            'submit_action' => 'publish',
        ])->assertRedirect();

        $critNotice = Notice::where('title', 'Despaxu Ministériu Urjente')->firstOrFail();
        $this->assertSame('published', $critNotice->status);
        $this->assertNotNull($critNotice->image_path);
        $att = NoticeAttachment::where('notice_id', $critNotice->id)->firstOrFail();

        // Admin also publishes a direction-2-only notice (tecnico is in dir1, must NOT see it)
        $this->post(route('notices.store'), [
            'notice_category_id' => $catOfficial->id,
            'title' => 'Avizu Diresaun 2 De\'it',
            'content' => 'Privadu ba Diresaun 2.',
            'importance' => 'NORMAL',
            'target_scope' => 'direction',
            'direction_id' => $dir2->id,
            'attachments' => [UploadedFile::fake()->create('dir2.pdf', 40, 'application/pdf')],
            'submit_action' => 'publish',
        ])->assertRedirect();
        $dir2Notice = Notice::where('title', 'Avizu Diresaun 2 De\'it')->firstOrFail();
        $dir2Att = NoticeAttachment::where('notice_id', $dir2Notice->id)->firstOrFail();

        // Admin also creates an expired notice (yesterday)
        $this->post(route('notices.store'), [
            'notice_category_id' => $catOfficial->id,
            'title' => 'Anúnsiu Antigu Expiradu',
            'content' => 'Informasaun tuan.',
            'importance' => 'NORMAL',
            'valid_from' => Carbon::today('Asia/Dili')->subDays(10)->toDateString(),
            'valid_until' => Carbon::today('Asia/Dili')->subDay()->toDateString(),
            'target_scope' => 'institution',
            'submit_action' => 'publish',
        ])->assertRedirect();

        // Tecnico sees unread summary = 2 (Reuniaun + Despaxu), sees Dashboard PAPAN INFORMASAUN DIGITAL + FOUN badge
        $this->actingAs($tecnico);
        $this->getJson(route('notices.unread_summary'))
            ->assertOk()
            ->assertJsonFragment(['unread_total' => 2, 'important_unread' => 2]);

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('PAPAN INFORMASAUN DIGITAL')
            ->assertSee('Despaxu Ministériu Urjente')
            ->assertSee('FOUN')
            ->assertDontSee('Anúnsiu Antigu Expiradu')
            ->assertDontSee('Avizu Diresaun 2 De\'it');

        // Reading detail marks as read and lowers unread count; can preview & download PDF & image
        $this->get(route('notices.show', $critNotice))->assertOk()->assertSee('Informasaun krítika ba funsionáriu hotu.');
        $this->get(route('notices.image', $critNotice))->assertOk();
        $this->get(route('notices.attachments.preview', $att))->assertOk();
        $this->get(route('notices.attachments.download', $att))->assertOk();

        $this->getJson(route('notices.unread_summary'))
            ->assertOk()
            ->assertJsonFragment(['unread_total' => 1]);

        // Unauthorized direction-2 notice and attachment are blocked for Tecnico
        $this->get(route('notices.show', $dir2Notice))->assertStatus(403);
        $this->get(route('notices.attachments.download', $dir2Att))->assertStatus(403);

        // Search, importance filter, and expired history archive filter work
        $this->get(route('notices.index', ['view_scope' => 'valid', 'importance' => 'KRÍTIKU', 'search' => 'Despaxu']))
            ->assertOk()
            ->assertSee('Despaxu Ministériu Urjente')
            ->assertDontSee('Reuniaun Koordenasaun');

        $this->get(route('notices.index', ['view_scope' => 'expired']))
            ->assertOk()
            ->assertSee('Anúnsiu Antigu Expiradu')
            ->assertDontSee('Despaxu Ministériu Urjente');
    }
}
