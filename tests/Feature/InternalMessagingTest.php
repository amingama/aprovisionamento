<?php

namespace Tests\Feature;

use App\Models\Conversation;
use App\Models\Direction;
use App\Models\Division;
use App\Models\Message;
use App\Models\MessageAttachment;
use App\Models\SystemSetting;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class InternalMessagingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_direct_messaging_encryption_privacy_read_receipts_and_actions(): void
    {
        $admin = User::where('username', 'admin.dna')->firstOrFail();
        $tecnico = User::where('username', 'tecnico.dna')->firstOrFail();
        $super = User::where('username', 'superadmin')->firstOrFail();

        $dir = Direction::create(['code' => 'D90', 'name' => 'Diresaun Nasionál Finansa', 'full_label' => 'D90: Diresaun Nasionál Finansa', 'is_active' => true]);
        $div = Division::create(['direction_id' => $dir->id, 'code' => 'D9001', 'name' => 'Departamentu Aprovizionamentu', 'full_label' => 'D9001: Departamentu Aprovizionamentu', 'is_active' => true]);
        $tecnico->update(['direction_id' => $dir->id, 'division_id' => $div->id, 'position' => 'Tékniku Sénior']);

        // Guest redirected
        $this->get(route('messages.index'))->assertRedirect(route('login'));

        // Admin opens page & searches employee by position/division
        $this->actingAs($admin);
        $this->get(route('messages.index'))->assertOk()->assertSee('Mensajen Internu');
        $this->getJson(route('messages.state', ['search' => 'Tékniku Sénior']))
            ->assertOk()
            ->assertJsonFragment(['name' => $tecnico->name]);

        // Admin starts direct conversation with Tecnico
        $res = $this->postJson(route('messages.direct'), ['user_id' => $tecnico->id])
            ->assertCreated();
        $convId = $res->json('conversation_id');

        // Send message
        $sendRes = $this->postJson(route('messages.conversation.send', $convId), [
            'body' => 'Bondia kolega, bele haruka relatoriu aprovizionamentu?',
        ])->assertCreated();
        $msgId = $sendRes->json('message.id');

        // Body is encrypted at rest in MySQL raw row
        $rawBody = DB::table('messages')->where('id', $msgId)->value('body');
        $this->assertNotSame('Bondia kolega, bele haruka relatoriu aprovizionamentu?', $rawBody);
        $this->assertSame('Bondia kolega, bele haruka relatoriu aprovizionamentu?', Message::find($msgId)->body);

        // Unauthorized third user (even Superadmin!) cannot view or send to private 1-on-1 chat
        $this->actingAs($super);
        $this->getJson(route('messages.conversation.messages', $convId))->assertStatus(403);
        $this->postJson(route('messages.conversation.send', $convId), ['body' => 'Intruso'])->assertStatus(403);

        // Tecnico sees unread notification summary and opens conversation -> marks read
        $this->actingAs($tecnico);
        $this->getJson(route('messages.unread_summary'))
            ->assertOk()
            ->assertJsonFragment(['unread_total' => 1]);

        $this->getJson(route('messages.conversation.messages', $convId))
            ->assertOk()
            ->assertJsonFragment(['body' => 'Bondia kolega, bele haruka relatoriu aprovizionamentu?']);

        // Unread now 0 for Tecnico, and Admin sees read_status === 'read'
        $this->getJson(route('messages.unread_summary'))
            ->assertOk()
            ->assertJsonFragment(['unread_total' => 0]);

        $this->actingAs($admin);
        $this->getJson(route('messages.conversation.messages', $convId))
            ->assertOk()
            ->assertJsonFragment(['read_status' => 'read']);

        // Edit, React, Star, Mute, Archive, Favorite
        $this->putJson(route('messages.message.edit', $msgId), ['body' => 'Mensajen atualizadu'])
            ->assertOk()
            ->assertJsonFragment(['body' => 'Mensajen atualizadu', 'is_edited' => true]);

        $this->postJson(route('messages.message.react', $msgId), ['emoji' => '👍'])->assertOk();
        $this->postJson(route('messages.message.star', $msgId))->assertOk()->assertJsonFragment(['starred' => true]);
        $this->postJson(route('messages.conversation.mute', $convId))->assertOk()->assertJsonFragment(['is_muted' => true]);
        $this->postJson(route('messages.conversation.favorite', $convId))->assertOk()->assertJsonFragment(['is_favorite' => true]);
        $this->postJson(route('messages.conversation.archive', $convId))->assertOk()->assertJsonFragment(['is_archived' => true]);

        // Reply & Soft Delete
        $replyRes = $this->postJson(route('messages.conversation.send', $convId), [
            'body' => 'Resposta diretu',
            'reply_to_id' => $msgId,
        ])->assertCreated();
        $replyId = $replyRes->json('message.id');

        $this->deleteJson(route('messages.message.delete', $replyId))->assertOk();
        $this->assertSoftDeleted('messages', ['id' => $replyId]);
    }

    public function test_group_chat_file_encryption_preview_download_presence_and_typing(): void
    {
        Storage::fake();

        $admin = User::where('username', 'admin.dna')->firstOrFail();
        $tecnico = User::where('username', 'tecnico.dna')->firstOrFail();
        $super = User::where('username', 'superadmin')->firstOrFail();

        $this->actingAs($admin);

        // Create Group with Tecnico
        $groupRes = $this->postJson(route('messages.groups.create'), [
            'name' => 'Funsionáriu hotu-hotu',
            'description' => 'Grupu komunikasaun internu MI',
            'member_ids' => [$tecnico->id],
        ])->assertCreated();
        $groupId = $groupRes->json('conversation_id');

        // Update group name & add Superadmin
        $this->postJson(route('messages.groups.update', $groupId), [
            'name' => 'Funsionáriu MI Atualizadu',
            'description' => 'Atualizadu',
        ])->assertOk();
        $this->assertSame('Funsionáriu MI Atualizadu', Conversation::find($groupId)->name);

        $this->postJson(route('messages.groups.members.add', $groupId), [
            'user_ids' => [$super->id],
        ])->assertOk()->assertJsonFragment(['added' => 1]);

        // Upload valid PDF & Image (encrypted at rest)
        $pdf = UploadedFile::fake()->create('relatoriu.pdf', 120, 'application/pdf');
        $img = UploadedFile::fake()->image('foto.png', 100, 100);

        $msgRes = $this->post(route('messages.conversation.send', $groupId), [
            'body' => 'Dokumentu importante',
            'attachments' => [$pdf, $img],
        ])->assertCreated();

        $attachments = MessageAttachment::all();
        $this->assertCount(2, $attachments);
        $pdfAtt = $attachments->firstWhere('extension', 'pdf');
        $this->assertTrue($pdfAtt->is_encrypted);

        // Stored payload is encrypted (does not start with raw %PDF-)
        $storedRaw = Storage::get($pdfAtt->stored_path);
        $this->assertFalse(str_starts_with($storedRaw, '%PDF-'));

        // Reject dangerous executable / php file & oversized file (> configured MB)
        $badFile = UploadedFile::fake()->create('shell.php', 10, 'text/x-php');
        $this->postJson(route('messages.conversation.send', $groupId), [
            'attachments' => [$badFile],
        ])->assertStatus(422);

        SystemSetting::setValue('messaging_max_file_size_mb', '1', 'messaging');
        $bigFile = UploadedFile::fake()->create('huge.pdf', 2048, 'application/pdf');
        $this->postJson(route('messages.conversation.send', $groupId), [
            'attachments' => [$bigFile],
        ])->assertStatus(422);

        // Tecnico (member) can preview & download decrypted file; non-member blocked after removal
        $this->actingAs($tecnico);
        $this->get(route('messages.attachments.preview', $pdfAtt))->assertOk();
        $this->get(route('messages.attachments.download', $pdfAtt))->assertOk();

        // Typing indicator + presence status
        $this->postJson(route('messages.conversation.typing', $groupId), ['typing' => true])->assertOk();
        $this->postJson(route('messages.presence.update'), ['status' => 'busy', 'show_last_seen' => false])->assertOk();

        $this->actingAs($admin);
        $this->getJson(route('messages.conversation.messages', $groupId))
            ->assertOk()
            ->assertJsonFragment(['typing_names' => [$tecnico->name]]);

        // Forward message to direct chat
        $directRes = $this->postJson(route('messages.direct'), ['user_id' => $super->id])->assertCreated();
        $this->postJson(route('messages.message.forward', $msgRes->json('message.id')), [
            'target_conversation_id' => $directRes->json('conversation_id'),
        ])->assertOk();

        // Remove member from group -> removed member loses access to attachments & messages
        $this->deleteJson(route('messages.groups.members.remove', [$groupId, $tecnico->id]))->assertOk();
        $this->actingAs($tecnico);
        $this->get(route('messages.attachments.download', $pdfAtt))->assertStatus(403);
    }
}
