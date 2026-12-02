<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\ConversationMember;
use App\Models\Message;
use App\Models\MessageAttachment;
use App\Models\MessageReaction;
use App\Models\MessageRead;
use App\Models\MessageStar;
use App\Models\SystemSetting;
use App\Models\User;
use App\Models\UserPresence;
use App\Services\AuditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class MessagingController extends Controller
{
    public function __construct(private readonly AuditService $audit) {}

    public function index(Request $request): View
    {
        $user = $request->user()->load(['role', 'direction', 'division', 'presence']);
        $this->touchPresence($user);

        $maxMb = (int) SystemSetting::getValue('messaging_max_file_size_mb', 10);
        $editMinutes = (int) SystemSetting::getValue('messaging_edit_window_minutes', 15);

        $contacts = $this->getContacts($user);

        return view('messages.index', [
            'currentUser' => $user,
            'contacts' => $contacts,
            'maxFileSizeMb' => $maxMb,
            'editWindowMinutes' => $editMinutes,
            'initialConversationId' => $request->integer('conversation') ?: null,
        ]);
    }

    public function state(Request $request): JsonResponse
    {
        $user = $request->user();
        $this->touchPresence($user);

        $tab = $request->input('tab', 'inbox');
        $search = trim((string) $request->input('search', ''));

        $conversations = $this->buildConversationList($user, $tab, $search);
        $contacts = $this->getContacts($user, $search);
        $starredMessages = $tab === 'favorites' ? $this->getStarredMessages($user, $search) : [];

        $unreadTotal = collect($conversations)->sum('unread_count');
        $unmutedUnread = collect($conversations)->where('is_muted', false)->sum('unread_count');

        // Mark fetched conversations' incoming messages as delivered
        $convIds = collect($conversations)->pluck('id')->all();
        if (!empty($convIds)) {
            $this->markDelivered($user->id, $convIds);
        }

        $presence = UserPresence::find($user->id);

        return response()->json([
            'conversations' => $conversations,
            'contacts' => $contacts,
            'starred_messages' => $starredMessages,
            'unread_total' => $unreadTotal,
            'unmuted_unread_total' => $unmutedUnread,
            'presence' => [
                'status' => $presence?->status ?? 'online',
                'show_last_seen' => $presence?->show_last_seen ?? true,
            ],
        ]);
    }

    public function unreadSummary(Request $request): JsonResponse
    {
        $user = $request->user();
        $this->touchPresence($user);

        $summary = self::computeUnreadSummaryForUser($user->id);

        return response()->json($summary);
    }

    public static function computeUnreadSummaryForUser(int $userId): array
    {
        $memberConvIds = ConversationMember::where('user_id', $userId)
            ->pluck('is_muted', 'conversation_id');

        if ($memberConvIds->isEmpty()) {
            return ['unread_total' => 0, 'unmuted_unread' => 0, 'latest' => []];
        }

        $unreadRows = Message::query()
            ->whereIn('conversation_id', $memberConvIds->keys())
            ->where('sender_id', '!=', $userId)
            ->whereDoesntHave('reads', function ($q) use ($userId) {
                $q->where('user_id', $userId)->whereNotNull('read_at');
            })
            ->with(['sender:id,name,profile_photo_path', 'conversation:id,type,name'])
            ->latest()
            ->limit(25)
            ->get();

        $total = Message::query()
            ->whereIn('conversation_id', $memberConvIds->keys())
            ->where('sender_id', '!=', $userId)
            ->whereDoesntHave('reads', function ($q) use ($userId) {
                $q->where('user_id', $userId)->whereNotNull('read_at');
            })
            ->count();

        $unmuted = 0;
        $latest = [];
        foreach ($unreadRows as $m) {
            $muted = (bool) ($memberConvIds[$m->conversation_id] ?? false);
            if (!$muted) {
                $unmuted++;
            }
            if (count($latest) < 5) {
                $latest[] = [
                    'message_id' => $m->id,
                    'conversation_id' => $m->conversation_id,
                    'sender_name' => $m->sender?->name ?? 'Uzuáriu',
                    'conversation_title' => $m->conversation?->type === 'group'
                        ? ($m->conversation->name ?? 'Grupu')
                        : ($m->sender?->name ?? 'Mensajen'),
                    'snippet' => Str::limit($m->body ?: '[Arkivu]', 60),
                    'created_at_human' => $m->created_at?->format('H:i'),
                ];
            }
        }

        return [
            'unread_total' => $total,
            'unmuted_unread' => $unmuted,
            'latest' => $latest,
        ];
    }

    public function openDirect(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
        ]);

        $me = $request->user();
        $otherId = (int) $validated['user_id'];
        abort_if($otherId === $me->id, 422, 'Labele kria chat privadu ho ita-nia an rasik.');

        $other = User::where('id', $otherId)->where('is_active', true)->firstOrFail();

        $existing = Conversation::where('type', 'direct')
            ->whereHas('members', fn ($q) => $q->where('user_id', $me->id))
            ->whereHas('members', fn ($q) => $q->where('user_id', $other->id))
            ->first();

        if ($existing) {
            ConversationMember::where('conversation_id', $existing->id)
                ->where('user_id', $me->id)
                ->update(['is_archived' => false]);

            return response()->json(['conversation_id' => $existing->id]);
        }

        $conv = DB::transaction(function () use ($me, $other) {
            $c = Conversation::create([
                'type' => 'direct',
                'created_by' => $me->id,
                'last_message_at' => now(),
            ]);

            ConversationMember::create([
                'conversation_id' => $c->id,
                'user_id' => $me->id,
                'role' => 'member',
                'joined_at' => now(),
            ]);
            ConversationMember::create([
                'conversation_id' => $c->id,
                'user_id' => $other->id,
                'role' => 'member',
                'joined_at' => now(),
            ]);

            return $c;
        });

        return response()->json(['conversation_id' => $conv->id], 201);
    }

    public function createGroup(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'member_ids' => ['required', 'array', 'min:1'],
            'member_ids.*' => ['integer', 'exists:users,id'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $me = $request->user();
        $avatarPath = $request->hasFile('avatar')
            ? $request->file('avatar')->store('messaging/groups')
            : null;

        $conv = DB::transaction(function () use ($validated, $me, $avatarPath) {
            $c = Conversation::create([
                'type' => 'group',
                'name' => trim($validated['name']),
                'description' => $validated['description'] ?? null,
                'avatar_path' => $avatarPath,
                'created_by' => $me->id,
                'last_message_at' => now(),
            ]);

            ConversationMember::create([
                'conversation_id' => $c->id,
                'user_id' => $me->id,
                'role' => 'admin',
                'joined_at' => now(),
                'last_read_at' => now(),
            ]);

            $memberIds = collect($validated['member_ids'])
                ->map(fn ($id) => (int) $id)
                ->reject(fn ($id) => $id === $me->id)
                ->unique()
                ->values();

            $activeIds = User::whereIn('id', $memberIds)->where('is_active', true)->pluck('id');
            foreach ($activeIds as $uid) {
                ConversationMember::create([
                    'conversation_id' => $c->id,
                    'user_id' => $uid,
                    'role' => 'member',
                    'joined_at' => now(),
                ]);
            }

            Message::create([
                'conversation_id' => $c->id,
                'sender_id' => $me->id,
                'type' => 'system',
                'body' => "Grupu '{$c->name}' kria husi {$me->name}.",
            ]);

            return $c;
        });

        $this->audit->log('mensajen', 'group_create', "Kria grupu komunikasaun '{$conv->name}'.", $conv);

        return response()->json(['conversation_id' => $conv->id], 201);
    }

    public function updateGroup(Request $request, Conversation $conversation): JsonResponse
    {
        $me = $request->user();
        $this->authorizeGroupAdmin($me, $conversation);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $avatarPath = $conversation->avatar_path;
        if ($request->hasFile('avatar')) {
            if ($avatarPath) {
                Storage::delete($avatarPath);
            }
            $avatarPath = $request->file('avatar')->store('messaging/groups');
        }

        $old = ['name' => $conversation->name, 'description' => $conversation->description];
        $conversation->update([
            'name' => trim($validated['name']),
            'description' => $validated['description'] ?? null,
            'avatar_path' => $avatarPath,
        ]);

        $this->audit->log('mensajen', 'group_update', "Atualiza grupu '{$conversation->name}'.", $conversation, $old, [
            'name' => $conversation->name,
            'description' => $conversation->description,
        ]);

        return response()->json(['status' => 'ok', 'name' => $conversation->name, 'avatar_url' => $conversation->avatarUrl()]);
    }

    public function addGroupMembers(Request $request, Conversation $conversation): JsonResponse
    {
        $me = $request->user();
        $this->authorizeGroupAdmin($me, $conversation);

        $validated = $request->validate([
            'user_ids' => ['required', 'array', 'min:1'],
            'user_ids.*' => ['integer', 'exists:users,id'],
        ]);

        $addedNames = [];
        $activeUsers = User::whereIn('id', $validated['user_ids'])->where('is_active', true)->get();

        foreach ($activeUsers as $u) {
            $member = ConversationMember::firstOrCreate(
                ['conversation_id' => $conversation->id, 'user_id' => $u->id],
                ['role' => 'member', 'joined_at' => now()]
            );
            if ($member->wasRecentlyCreated) {
                $addedNames[] = $u->name;
            }
        }

        if (!empty($addedNames)) {
            Message::create([
                'conversation_id' => $conversation->id,
                'sender_id' => $me->id,
                'type' => 'system',
                'body' => "{$me->name} hatama membru: " . implode(', ', $addedNames) . '.',
            ]);
            $conversation->update(['last_message_at' => now()]);
            $this->audit->log('mensajen', 'group_add_member', "Hatama membru ba grupu '{$conversation->name}': " . implode(', ', $addedNames), $conversation);
        }

        return response()->json(['status' => 'ok', 'added' => count($addedNames)]);
    }

    public function removeGroupMember(Request $request, Conversation $conversation, User $user): JsonResponse
    {
        $me = $request->user();
        if ($user->id !== $me->id) {
            $this->authorizeGroupAdmin($me, $conversation);
        } else {
            $this->authorizeMembership($me->id, $conversation);
            abort_if($conversation->type !== 'group', 422, 'Labele sai husi chat privadu.');
        }

        $targetMember = ConversationMember::where('conversation_id', $conversation->id)
            ->where('user_id', $user->id)
            ->firstOrFail();

        if ($targetMember->role === 'admin') {
            $otherAdminCount = ConversationMember::where('conversation_id', $conversation->id)
                ->where('role', 'admin')
                ->where('user_id', '!=', $user->id)
                ->count();
            abort_if($otherAdminCount === 0 && !$me->isSuperadmin(), 422, 'Grupu tenke iha pelumenus administradór ida.');
        }

        $targetMember->delete();

        Message::create([
            'conversation_id' => $conversation->id,
            'sender_id' => $me->id,
            'type' => 'system',
            'body' => $user->id === $me->id
                ? "{$user->name} sai husi grupu."
                : "{$me->name} hasai {$user->name} husi grupu.",
        ]);
        $conversation->update(['last_message_at' => now()]);

        $this->audit->log('mensajen', 'group_remove_member', "Hasai '{$user->name}' husi grupu '{$conversation->name}'.", $conversation);

        return response()->json(['status' => 'ok']);
    }

    public function groupAvatar(Request $request, Conversation $conversation): BinaryFileResponse
    {
        $this->authorizeMembership($request->user()->id, $conversation);
        abort_unless($conversation->avatar_path && Storage::exists($conversation->avatar_path), 404);

        return response()->file(Storage::path($conversation->avatar_path), [
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }

    public function messages(Request $request, Conversation $conversation): JsonResponse
    {
        $me = $request->user();
        $myMember = $this->authorizeMembership($me->id, $conversation);
        $this->touchPresence($me);

        $beforeId = $request->integer('before_id');
        $afterId = $request->integer('after_id');

        $query = Message::query()
            ->where('conversation_id', $conversation->id)
            ->with([
                'sender:id,name,username,profile_photo_path,direction_id,division_id,position',
                'replyTo.sender:id,name',
                'forwardedFrom.sender:id,name',
                'attachments',
                'reads',
                'reactions.user:id,name',
                'stars',
            ]);

        if ($afterId > 0) {
            $messages = $query->where('id', '>', $afterId)->orderBy('id')->get();
            $hasMore = false;
        } else {
            if ($beforeId > 0) {
                $query->where('id', '<', $beforeId);
            }
            $batch = $query->orderByDesc('id')->limit(31)->get();
            $hasMore = $batch->count() > 30;
            $messages = $batch->take(30)->reverse()->values();
        }

        // Mark all unread messages in this conversation as delivered & read for current user
        $this->markConversationRead($me->id, $conversation->id);
        $myMember->update(['last_read_at' => now()]);

        // Reload reads if incremental or initial so sender checkmarks reflect accurately
        $memberUsers = $conversation->members()
            ->with(['user' => function ($q) {
                $q->with(['role:id,display_name', 'direction:id,name', 'division:id,name', 'presence']);
            }])
            ->get();

        $otherMemberIds = $memberUsers->pluck('user_id')->reject(fn ($id) => (int) $id === $me->id)->values()->all();

        // Typing indicator for other users in this conversation
        $typingNames = UserPresence::query()
            ->where('typing_conversation_id', $conversation->id)
            ->where('user_id', '!=', $me->id)
            ->where('typing_until', '>', now())
            ->with('user:id,name')
            ->get()
            ->map(fn ($p) => $p->user?->name)
            ->filter()
            ->values()
            ->all();

        // Also return recently updated/edited/deleted IDs for live sync
        $updatedMessages = [];
        if ($afterId > 0) {
            $updatedMessages = Message::withTrashed()
                ->where('conversation_id', $conversation->id)
                ->where('id', '<=', $afterId)
                ->where('updated_at', '>=', now()->subSeconds(12))
                ->with([
                    'sender:id,name,username,profile_photo_path,direction_id,division_id,position',
                    'replyTo.sender:id,name',
                    'forwardedFrom.sender:id,name',
                    'attachments',
                    'reads',
                    'reactions.user:id,name',
                    'stars',
                ])
                ->get()
                ->map(fn ($m) => $this->formatMessage($m, $me, $conversation, $myMember, $otherMemberIds))
                ->values()
                ->all();
        }

        return response()->json([
            'conversation' => $this->formatConversationHeader($conversation, $me, $myMember, $memberUsers),
            'messages' => $messages->map(fn ($m) => $this->formatMessage($m, $me, $conversation, $myMember, $otherMemberIds))->values()->all(),
            'updated_messages' => $updatedMessages,
            'has_more' => $hasMore,
            'typing_names' => $typingNames,
        ]);
    }

    public function sendMessage(Request $request, Conversation $conversation): JsonResponse
    {
        $me = $request->user();
        $this->authorizeMembership($me->id, $conversation);

        $maxMb = (int) SystemSetting::getValue('messaging_max_file_size_mb', 10);
        $maxKb = max(1024, $maxMb * 1024);

        $validated = $request->validate([
            'body' => ['nullable', 'string', 'max:10000', 'required_without:attachments'],
            'reply_to_id' => ['nullable', 'integer', 'exists:messages,id'],
            'attachments' => ['nullable', 'array', 'max:10'],
            'attachments.*' => [
                'file',
                "max:{$maxKb}",
                'mimes:' . implode(',', MessageAttachment::ALLOWED_EXTENSIONS),
            ],
        ], [
            'attachments.*.max' => "Arkivu ida labele liu {$maxMb} MB.",
            'attachments.*.mimes' => 'Tipu arkivu la suporta ka la seguru.',
        ]);

        if (!empty($validated['reply_to_id'])) {
            $replyTarget = Message::where('id', $validated['reply_to_id'])
                ->where('conversation_id', $conversation->id)
                ->first();
            abort_unless($replyTarget, 422, 'Mensajen ne\'ebé atu responde la pertense ba chat ida-ne\'e.');
        }

        $files = $request->file('attachments', []);
        $hasImages = false;
        $hasFiles = false;
        foreach ($files as $f) {
            $ext = strtolower($f->getClientOriginalExtension());
            if (in_array($ext, MessageAttachment::IMAGE_EXTENSIONS, true)) {
                $hasImages = true;
            } else {
                $hasFiles = true;
            }
        }
        $msgType = $hasFiles ? 'file' : ($hasImages ? 'image' : 'text');

        $message = DB::transaction(function () use ($conversation, $me, $validated, $files, $msgType) {
            $msg = Message::create([
                'conversation_id' => $conversation->id,
                'sender_id' => $me->id,
                'reply_to_id' => $validated['reply_to_id'] ?? null,
                'type' => $msgType,
                'body' => trim((string) ($validated['body'] ?? '')) ?: null,
            ]);

            foreach ($files as $file) {
                $ext = strtolower($file->getClientOriginalExtension());
                $rawBytes = file_get_contents($file->getRealPath());
                $encryptedPayload = Crypt::encrypt($rawBytes);
                $storedPath = "messaging/{$conversation->id}/" . Str::uuid() . '.enc';
                Storage::put($storedPath, $encryptedPayload);

                MessageAttachment::create([
                    'message_id' => $msg->id,
                    'original_name' => $file->getClientOriginalName(),
                    'stored_path' => $storedPath,
                    'mime_type' => $file->getClientMimeType() ?: 'application/octet-stream',
                    'extension' => $ext,
                    'file_size' => $file->getSize(),
                    'is_encrypted' => true,
                ]);
            }

            $otherIds = ConversationMember::where('conversation_id', $conversation->id)
                ->where('user_id', '!=', $me->id)
                ->pluck('user_id');

            foreach ($otherIds as $uid) {
                MessageRead::create([
                    'message_id' => $msg->id,
                    'user_id' => $uid,
                ]);
            }

            $conversation->update(['last_message_at' => now()]);
            ConversationMember::where('conversation_id', $conversation->id)
                ->where('user_id', $me->id)
                ->update(['last_read_at' => now()]);
            ConversationMember::where('conversation_id', $conversation->id)
                ->where('user_id', '!=', $me->id)
                ->update(['is_archived' => false]);

            // Clear typing indicator on send
            UserPresence::where('user_id', $me->id)->update([
                'typing_conversation_id' => null,
                'typing_until' => null,
                'last_seen_at' => now(),
            ]);

            return $msg;
        });

        if (!empty($files)) {
            $this->audit->log('mensajen', 'attachment_upload', "Haruka arkivu " . count($files) . " iha chat #{$conversation->id}.", $message);
        }

        $message->load([
            'sender:id,name,username,profile_photo_path,direction_id,division_id,position',
            'replyTo.sender:id,name',
            'forwardedFrom.sender:id,name',
            'attachments',
            'reads',
            'reactions.user:id,name',
            'stars',
        ]);

        $myMember = $this->authorizeMembership($me->id, $conversation);
        $otherMemberIds = $conversation->members()->where('user_id', '!=', $me->id)->pluck('user_id')->all();

        return response()->json([
            'message' => $this->formatMessage($message, $me, $conversation, $myMember, $otherMemberIds),
        ], 201);
    }

    public function forwardMessage(Request $request, Message $message): JsonResponse
    {
        $me = $request->user();
        $sourceConv = $message->conversation;
        $this->authorizeMembership($me->id, $sourceConv);
        abort_if($message->trashed(), 422, 'Labele forward mensajen ne\'ebé apaga ona.');

        $validated = $request->validate([
            'target_conversation_id' => ['required', 'integer', 'exists:conversations,id'],
        ]);

        $targetConv = Conversation::findOrFail($validated['target_conversation_id']);
        $this->authorizeMembership($me->id, $targetConv);

        $message->load('attachments');

        $forwarded = DB::transaction(function () use ($message, $targetConv, $me) {
            $newMsg = Message::create([
                'conversation_id' => $targetConv->id,
                'sender_id' => $me->id,
                'forwarded_from_id' => $message->id,
                'type' => $message->type,
                'body' => $message->body,
            ]);

            foreach ($message->attachments as $att) {
                if (Storage::exists($att->stored_path)) {
                    $newPath = "messaging/{$targetConv->id}/" . Str::uuid() . '.enc';
                    Storage::copy($att->stored_path, $newPath);
                    MessageAttachment::create([
                        'message_id' => $newMsg->id,
                        'original_name' => $att->original_name,
                        'stored_path' => $newPath,
                        'mime_type' => $att->mime_type,
                        'extension' => $att->extension,
                        'file_size' => $att->file_size,
                        'is_encrypted' => $att->is_encrypted,
                    ]);
                }
            }

            $otherIds = ConversationMember::where('conversation_id', $targetConv->id)
                ->where('user_id', '!=', $me->id)
                ->pluck('user_id');

            foreach ($otherIds as $uid) {
                MessageRead::create(['message_id' => $newMsg->id, 'user_id' => $uid]);
            }

            $targetConv->update(['last_message_at' => now()]);
            ConversationMember::where('conversation_id', $targetConv->id)
                ->where('user_id', '!=', $me->id)
                ->update(['is_archived' => false]);

            return $newMsg;
        });

        return response()->json(['status' => 'ok', 'conversation_id' => $targetConv->id, 'message_id' => $forwarded->id]);
    }

    public function editMessage(Request $request, Message $message): JsonResponse
    {
        $me = $request->user();
        $conv = $message->conversation;
        $this->authorizeMembership($me->id, $conv);
        abort_unless((int) $message->sender_id === $me->id, 403, 'Bele edita de\'it ita-nia mensajen rasik.');
        abort_if($message->trashed() || $message->type === 'system', 422, 'Labele edita mensajen ida-ne\'e.');

        $editWindow = (int) SystemSetting::getValue('messaging_edit_window_minutes', 15);
        abort_if($message->created_at->lt(now()->subMinutes($editWindow)), 422, "Tempu atu edita mensajen (minutu {$editWindow}) liu ona.");

        $validated = $request->validate([
            'body' => ['required', 'string', 'max:10000'],
        ]);

        $message->update([
            'body' => trim($validated['body']),
            'is_edited' => true,
            'edited_at' => now(),
        ]);

        return response()->json([
            'status' => 'ok',
            'body' => $message->body,
            'is_edited' => true,
        ]);
    }

    public function deleteMessage(Request $request, Message $message): JsonResponse
    {
        $me = $request->user();
        $conv = $message->conversation;
        $member = $this->authorizeMembership($me->id, $conv);

        $canDelete = (int) $message->sender_id === $me->id
            || $me->isSuperadmin()
            || ($conv->type === 'group' && $member->role === 'admin');

        abort_unless($canDelete, 403, 'Laiha permisáun atu apaga mensajen ida-ne\'e.');

        $message->delete();
        $this->audit->log('mensajen', 'message_delete', "Apaga mensajen #{$message->id} iha chat #{$conv->id}.", $message);

        return response()->json(['status' => 'ok']);
    }

    public function toggleReaction(Request $request, Message $message): JsonResponse
    {
        $me = $request->user();
        $this->authorizeMembership($me->id, $message->conversation);

        $validated = $request->validate([
            'emoji' => ['required', 'string', 'max:16', Rule::in(['👍', '❤️', '😂', '😮', '😢', '🙏', '✅'])],
        ]);

        $existing = MessageReaction::where('message_id', $message->id)
            ->where('user_id', $me->id)
            ->where('emoji', $validated['emoji'])
            ->first();

        if ($existing) {
            $existing->delete();
        } else {
            MessageReaction::create([
                'message_id' => $message->id,
                'user_id' => $me->id,
                'emoji' => $validated['emoji'],
            ]);
        }

        $message->touch();

        return response()->json(['status' => 'ok']);
    }

    public function toggleStar(Request $request, Message $message): JsonResponse
    {
        $me = $request->user();
        $this->authorizeMembership($me->id, $message->conversation);

        $existing = MessageStar::where('message_id', $message->id)->where('user_id', $me->id)->first();
        if ($existing) {
            $existing->delete();
            $starred = false;
        } else {
            MessageStar::create(['message_id' => $message->id, 'user_id' => $me->id]);
            $starred = true;
        }

        return response()->json(['starred' => $starred]);
    }

    public function toggleMute(Request $request, Conversation $conversation): JsonResponse
    {
        $member = $this->authorizeMembership($request->user()->id, $conversation);
        $member->update(['is_muted' => !$member->is_muted]);

        return response()->json(['is_muted' => $member->is_muted]);
    }

    public function toggleArchive(Request $request, Conversation $conversation): JsonResponse
    {
        $member = $this->authorizeMembership($request->user()->id, $conversation);
        $member->update(['is_archived' => !$member->is_archived]);

        return response()->json(['is_archived' => $member->is_archived]);
    }

    public function toggleFavorite(Request $request, Conversation $conversation): JsonResponse
    {
        $member = $this->authorizeMembership($request->user()->id, $conversation);
        $member->update(['is_favorite' => !$member->is_favorite]);

        return response()->json(['is_favorite' => $member->is_favorite]);
    }

    public function downloadAttachment(Request $request, MessageAttachment $attachment): Response
    {
        return $this->serveAttachment($request->user(), $attachment, false);
    }

    public function previewAttachment(Request $request, MessageAttachment $attachment): Response
    {
        return $this->serveAttachment($request->user(), $attachment, true);
    }

    private function serveAttachment(User $user, MessageAttachment $attachment, bool $inline): Response
    {
        $message = $attachment->message;
        abort_unless($message && !$message->trashed(), 404, 'Arkivu la hetan.');
        $this->authorizeMembership($user->id, $message->conversation);
        abort_unless(Storage::exists($attachment->stored_path), 404, 'Arkivu la hetan iha servidór.');

        $rawEncrypted = Storage::get($attachment->stored_path);
        $contents = $attachment->is_encrypted ? Crypt::decrypt($rawEncrypted) : $rawEncrypted;

        $canInline = $inline && ($attachment->isImage() || $attachment->isPdf());
        $disposition = $canInline ? 'inline' : 'attachment';
        $safeFilename = str_replace(['"', '\\', '/'], '_', $attachment->original_name);

        if (!$inline) {
            $this->audit->log('mensajen', 'attachment_download', "Download arkivu '{$safeFilename}' husi mensajen #{$message->id}.", $attachment);
        }

        return response($contents, 200, [
            'Content-Type' => $attachment->mime_type ?: 'application/octet-stream',
            'Content-Disposition' => "{$disposition}; filename=\"{$safeFilename}\"",
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=300',
        ]);
    }

    public function typing(Request $request, Conversation $conversation): JsonResponse
    {
        $me = $request->user();
        $this->authorizeMembership($me->id, $conversation);

        $isTyping = $request->boolean('typing', true);

        UserPresence::updateOrCreate(
            ['user_id' => $me->id],
            [
                'status' => UserPresence::where('user_id', $me->id)->value('status') ?? 'online',
                'last_seen_at' => now(),
                'typing_conversation_id' => $isTyping ? $conversation->id : null,
                'typing_until' => $isTyping ? now()->addSeconds(5) : null,
            ]
        );

        return response()->json(['status' => 'ok']);
    }

    public function updatePresence(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(['online', 'offline', 'busy', 'away'])],
            'show_last_seen' => ['nullable', 'boolean'],
        ]);

        $me = $request->user();
        $existing = UserPresence::find($me->id);

        $presence = UserPresence::updateOrCreate(
            ['user_id' => $me->id],
            [
                'status' => $validated['status'],
                'show_last_seen' => $request->has('show_last_seen')
                    ? $request->boolean('show_last_seen')
                    : ($existing?->show_last_seen ?? true),
                'last_seen_at' => now(),
            ]
        );

        return response()->json([
            'status' => $presence->status,
            'show_last_seen' => $presence->show_last_seen,
        ]);
    }

    private function touchPresence(User $user): void
    {
        $existing = UserPresence::find($user->id);
        if (!$existing) {
            UserPresence::create([
                'user_id' => $user->id,
                'status' => 'online',
                'show_last_seen' => true,
                'last_seen_at' => now(),
            ]);
            return;
        }

        // Preserve explicit busy/away/offline choice, update last_seen_at if older than 30s
        if (!$existing->last_seen_at || $existing->last_seen_at->lt(now()->subSeconds(30))) {
            $existing->update(['last_seen_at' => now()]);
        }
    }

    private function authorizeMembership(int $userId, Conversation $conversation): ConversationMember
    {
        $member = ConversationMember::where('conversation_id', $conversation->id)
            ->where('user_id', $userId)
            ->first();

        abort_unless($member !== null, 403, 'Ita la iha autorizasaun atu asesu ba komunikasaun privadu ida-ne\'e.');

        return $member;
    }

    private function authorizeGroupAdmin(User $user, Conversation $conversation): void
    {
        abort_if($conversation->type !== 'group', 422, 'Operasaun ida-ne\'e ba grupu de\'it.');
        $member = $this->authorizeMembership($user->id, $conversation);
        abort_unless($member->role === 'admin' || $user->isSuperadmin(), 403, 'Administradór grupu de\'it mak bele halo alterasaun.');
    }

    private function markDelivered(int $userId, array $conversationIds): void
    {
        MessageRead::query()
            ->where('user_id', $userId)
            ->whereNull('delivered_at')
            ->whereHas('message', fn ($q) => $q->whereIn('conversation_id', $conversationIds))
            ->update(['delivered_at' => now()]);
    }

    private function markConversationRead(int $userId, int $conversationId): void
    {
        $now = now();
        $msgIds = Message::where('conversation_id', $conversationId)
            ->where('sender_id', '!=', $userId)
            ->pluck('id');

        if ($msgIds->isEmpty()) {
            return;
        }

        MessageRead::where('user_id', $userId)
            ->whereIn('message_id', $msgIds)
            ->whereNull('read_at')
            ->update([
                'delivered_at' => DB::raw('COALESCE(delivered_at, NOW())'),
                'read_at' => $now,
            ]);
    }

    private function getContacts(User $currentUser, string $search = ''): array
    {
        $query = User::query()
            ->where('id', '!=', $currentUser->id)
            ->where('is_active', true)
            ->with(['role:id,display_name', 'direction:id,name', 'division:id,name', 'presence'])
            ->orderBy('name');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('username', 'like', "%{$search}%")
                    ->orWhere('position', 'like', "%{$search}%")
                    ->orWhereHas('direction', fn ($dq) => $dq->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('division', fn ($dvq) => $dvq->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('role', fn ($rq) => $rq->where('display_name', 'like', "%{$search}%"));
            });
        }

        return $query->get()->map(function (User $u) {
            $pres = $u->presence;
            $status = $pres ? $pres->effectiveStatus() : 'offline';
            $showLastSeen = $pres?->show_last_seen ?? true;

            return [
                'id' => $u->id,
                'name' => $u->name,
                'username' => $u->username,
                'position' => $u->position ?: ($u->role?->display_name ?? 'Funsionáriu'),
                'direction' => $u->direction?->name ?? '-',
                'division' => $u->division?->name ?? '-',
                'avatar_url' => $u->profilePhotoUrl(),
                'initials' => $u->initials(),
                'status' => $status,
                'last_seen' => ($showLastSeen && $pres?->last_seen_at)
                    ? $pres->last_seen_at->diffForHumans()
                    : null,
            ];
        })->values()->all();
    }

    private function buildConversationList(User $me, string $tab, string $search): array
    {
        $memberships = ConversationMember::query()
            ->where('user_id', $me->id)
            ->with([
                'conversation.members.user' => function ($q) {
                    $q->with(['direction:id,name', 'division:id,name', 'role:id,display_name', 'presence']);
                },
                'conversation.latestMessage.sender:id,name',
                'conversation.latestMessage.attachments',
            ])
            ->get()
            ->sortByDesc(fn ($m) => $m->conversation?->last_message_at?->timestamp ?? $m->conversation?->created_at?->timestamp ?? 0);

        $convIds = $memberships->pluck('conversation_id')->all();

        $unreadCounts = Message::query()
            ->select('conversation_id', DB::raw('COUNT(*) as cnt'))
            ->whereIn('conversation_id', $convIds)
            ->where('sender_id', '!=', $me->id)
            ->whereDoesntHave('reads', fn ($q) => $q->where('user_id', $me->id)->whereNotNull('read_at'))
            ->groupBy('conversation_id')
            ->pluck('cnt', 'conversation_id');

        $sentConvIds = $tab === 'sent'
            ? Message::whereIn('conversation_id', $convIds)->where('sender_id', $me->id)->distinct()->pluck('conversation_id')->flip()->all()
            : [];

        $list = [];
        foreach ($memberships as $mem) {
            $conv = $mem->conversation;
            if (!$conv) {
                continue;
            }

            if ($tab === 'archived' && !$mem->is_archived) {
                continue;
            }
            if ($tab !== 'archived' && $mem->is_archived) {
                continue;
            }
            if ($tab === 'groups' && $conv->type !== 'group') {
                continue;
            }
            if ($tab === 'favorites' && !$mem->is_favorite) {
                continue;
            }
            if ($tab === 'sent' && !isset($sentConvIds[$conv->id])) {
                continue;
            }

            $otherUser = null;
            if ($conv->type === 'direct') {
                $otherMem = $conv->members->first(fn ($m) => (int) $m->user_id !== $me->id);
                $otherUser = $otherMem?->user;
            }

            $title = $conv->type === 'group'
                ? ($conv->name ?? 'Grupu')
                : ($otherUser?->name ?? 'Uzuáriu');

            $latest = $conv->latestMessage;
            $snippet = '';
            if ($latest) {
                if ($latest->body) {
                    $snippet = $latest->body;
                } elseif ($latest->attachments->isNotEmpty()) {
                    $snippet = '📎 ' . $latest->attachments->first()->original_name;
                }
            }

            if ($search !== '') {
                $haystack = strtolower($title . ' ' . ($otherUser?->position ?? '') . ' ' . ($otherUser?->direction?->name ?? '') . ' ' . ($otherUser?->division?->name ?? '') . ' ' . $snippet);
                $matched = str_contains($haystack, strtolower($search));
                if (!$matched) {
                    // Search encrypted message bodies in this authorized conversation
                    $matched = $conv->messages()->latest()->limit(40)->get()->contains(
                        fn ($m) => $m->body && str_contains(strtolower($m->body), strtolower($search))
                    );
                }
                if (!$matched) {
                    continue;
                }
            }

            $presenceStatus = 'offline';
            $lastSeenText = null;
            if ($otherUser) {
                $pres = $otherUser->presence;
                $presenceStatus = $pres ? $pres->effectiveStatus() : 'offline';
                if (($pres?->show_last_seen ?? true) && $pres?->last_seen_at) {
                    $lastSeenText = $pres->last_seen_at->diffForHumans();
                }
            }

            $list[] = [
                'id' => $conv->id,
                'type' => $conv->type,
                'title' => $title,
                'subtitle' => $conv->type === 'group'
                    ? ($conv->members->count() . ' membru')
                    : ($otherUser?->position ?: ($otherUser?->direction?->name ?? 'Funsionáriu')),
                'avatar_url' => $conv->type === 'group' ? $conv->avatarUrl() : $otherUser?->profilePhotoUrl(),
                'initials' => $conv->type === 'group'
                    ? mb_strtoupper(mb_substr($title, 0, 2))
                    : ($otherUser?->initials() ?? 'U'),
                'presence' => $presenceStatus,
                'last_seen' => $lastSeenText,
                'is_muted' => (bool) $mem->is_muted,
                'is_archived' => (bool) $mem->is_archived,
                'is_favorite' => (bool) $mem->is_favorite,
                'unread_count' => (int) ($unreadCounts[$conv->id] ?? 0),
                'last_message_snippet' => Str::limit($snippet ?: 'Seidauk iha mensajen', 48),
                'last_message_time' => ($latest?->created_at ?? $conv->last_message_at ?? $conv->created_at)?->format('H:i'),
                'last_sender_name' => $latest?->sender_id === $me->id ? 'Ita' : ($latest?->sender?->name),
            ];
        }

        return $list;
    }

    private function getStarredMessages(User $me, string $search = ''): array
    {
        $stars = MessageStar::where('user_id', $me->id)
            ->with(['message.sender:id,name', 'message.conversation:id,type,name'])
            ->latest()
            ->limit(50)
            ->get();

        return $stars->map(function (MessageStar $st) use ($search) {
            $m = $st->message;
            if (!$m || $m->trashed()) {
                return null;
            }
            $body = $m->body ?: '[Arkivu]';
            if ($search !== '' && !str_contains(strtolower($body . ' ' . ($m->sender?->name ?? '')), strtolower($search))) {
                return null;
            }

            return [
                'message_id' => $m->id,
                'conversation_id' => $m->conversation_id,
                'conversation_title' => $m->conversation?->type === 'group'
                    ? ($m->conversation->name ?? 'Grupu')
                    : ($m->sender?->name ?? 'Mensajen'),
                'sender_name' => $m->sender?->name ?? 'Uzuáriu',
                'body' => Str::limit($body, 90),
                'created_at' => $m->created_at?->format('d/m/Y H:i'),
            ];
        })->filter()->values()->all();
    }

    private function formatConversationHeader(Conversation $conv, User $me, ConversationMember $myMember, $memberUsers): array
    {
        $otherMem = $conv->type === 'direct'
            ? $memberUsers->first(fn ($m) => (int) $m->user_id !== $me->id)
            : null;
        $otherUser = $otherMem?->user;

        $presenceStatus = 'offline';
        $lastSeen = null;
        if ($otherUser) {
            $pres = $otherUser->presence;
            $presenceStatus = $pres ? $pres->effectiveStatus() : 'offline';
            if (($pres?->show_last_seen ?? true) && $pres?->last_seen_at) {
                $lastSeen = $pres->last_seen_at->diffForHumans();
            }
        }

        return [
            'id' => $conv->id,
            'type' => $conv->type,
            'title' => $conv->type === 'group' ? ($conv->name ?? 'Grupu') : ($otherUser?->name ?? 'Uzuáriu'),
            'description' => $conv->description,
            'avatar_url' => $conv->type === 'group' ? $conv->avatarUrl() : $otherUser?->profilePhotoUrl(),
            'initials' => $conv->type === 'group'
                ? mb_strtoupper(mb_substr($conv->name ?? 'G', 0, 2))
                : ($otherUser?->initials() ?? 'U'),
            'presence' => $presenceStatus,
            'last_seen' => $lastSeen,
            'other_position' => $otherUser?->position ?: $otherUser?->role?->display_name,
            'other_direction' => $otherUser?->direction?->name,
            'other_division' => $otherUser?->division?->name,
            'is_muted' => (bool) $myMember->is_muted,
            'is_archived' => (bool) $myMember->is_archived,
            'is_favorite' => (bool) $myMember->is_favorite,
            'is_group_admin' => $conv->type === 'group' && ($myMember->role === 'admin' || $me->isSuperadmin()),
            'members' => $memberUsers->map(function ($m) {
                $u = $m->user;
                $pres = $u?->presence;

                return [
                    'id' => $u?->id,
                    'name' => $u?->name ?? 'Uzuáriu',
                    'role' => $m->role,
                    'position' => $u?->position ?: ($u?->role?->display_name ?? ''),
                    'direction' => $u?->direction?->name ?? '',
                    'avatar_url' => $u?->profilePhotoUrl(),
                    'initials' => $u?->initials() ?? 'U',
                    'presence' => $pres ? $pres->effectiveStatus() : 'offline',
                ];
            })->values()->all(),
        ];
    }

    private function formatMessage(Message $m, User $me, Conversation $conv, ConversationMember $myMember, array $otherMemberIds): array
    {
        $isMine = (int) $m->sender_id === $me->id;
        $editWindow = (int) SystemSetting::getValue('messaging_edit_window_minutes', 15);
        $canEdit = $isMine && !$m->trashed() && $m->type !== 'system' && $m->created_at->gte(now()->subMinutes($editWindow));
        $canDelete = !$m->trashed() && ($isMine || $me->isSuperadmin() || ($conv->type === 'group' && $myMember->role === 'admin'));

        // Read status ticks for sender: sent -> delivered -> read
        $readStatus = 'sent';
        if ($isMine && !empty($otherMemberIds)) {
            $readsByOther = $m->reads->whereIn('user_id', $otherMemberIds);
            $readCount = $readsByOther->whereNotNull('read_at')->count();
            $deliveredCount = $readsByOther->whereNotNull('delivered_at')->count();
            if ($readCount >= count($otherMemberIds)) {
                $readStatus = 'read';
            } elseif ($readCount > 0 || $deliveredCount > 0) {
                $readStatus = 'delivered';
            }
        }

        $reactionsGrouped = $m->reactions->groupBy('emoji')->map(function ($rows, $emoji) use ($me) {
            return [
                'emoji' => $emoji,
                'count' => $rows->count(),
                'mine' => $rows->contains(fn ($r) => (int) $r->user_id === $me->id),
                'users' => $rows->map(fn ($r) => $r->user?->name)->filter()->values()->all(),
            ];
        })->values()->all();

        return [
            'id' => $m->id,
            'conversation_id' => $m->conversation_id,
            'sender_id' => $m->sender_id,
            'sender_name' => $m->sender?->name ?? 'Uzuáriu',
            'sender_avatar' => $m->sender?->profilePhotoUrl(),
            'sender_initials' => $m->sender?->initials() ?? 'U',
            'is_mine' => $isMine,
            'type' => $m->type,
            'body' => $m->trashed() ? null : $m->body,
            'is_deleted' => $m->trashed(),
            'is_edited' => (bool) $m->is_edited,
            'is_forwarded' => $m->forwarded_from_id !== null,
            'is_starred' => $m->stars->contains(fn ($s) => (int) $s->user_id === $me->id),
            'read_status' => $readStatus,
            'can_edit' => $canEdit,
            'can_delete' => $canDelete,
            'time' => $m->created_at?->format('H:i'),
            'date' => $m->created_at?->format('d/m/Y'),
            'reply_to' => $m->replyTo ? [
                'id' => $m->replyTo->id,
                'sender_name' => $m->replyTo->sender?->name ?? 'Uzuáriu',
                'body' => $m->replyTo->trashed() ? 'Mensajen apaga ona' : Str::limit($m->replyTo->body ?: '[Arkivu]', 80),
            ] : null,
            'attachments' => $m->trashed() ? [] : $m->attachments->map(fn (MessageAttachment $a) => [
                'id' => $a->id,
                'name' => $a->original_name,
                'extension' => strtoupper($a->extension),
                'size_human' => $a->humanSize(),
                'is_image' => $a->isImage(),
                'is_pdf' => $a->isPdf(),
                'uploaded_at' => $a->created_at?->format('d/m/Y H:i'),
                'sender_name' => $m->sender?->name ?? 'Uzuáriu',
                'preview_url' => route('messages.attachments.preview', $a),
                'download_url' => route('messages.attachments.download', $a),
            ])->values()->all(),
            'reactions' => $reactionsGrouped,
        ];
    }
}
