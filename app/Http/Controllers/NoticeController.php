<?php

namespace App\Http\Controllers;

use App\Models\Direction;
use App\Models\Division;
use App\Models\Notice;
use App\Models\NoticeApproval;
use App\Models\NoticeAttachment;
use App\Models\NoticeCategory;
use App\Models\NoticeRead;
use App\Models\User;
use App\Services\AuditService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class NoticeController extends Controller
{
    public function __construct(private readonly AuditService $audit) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $scope = $request->input('view_scope', 'valid');

        $query = Notice::query()
            ->with(['category', 'attachments', 'reads', 'creator', 'direction', 'division', 'approvals'])
            ->visibleToUser($user);

        if ($scope === 'valid') {
            $query->currentlyValid();
        } elseif ($scope === 'expired') {
            $query->expired();
        } elseif ($scope === 'pending_approval') {
            $query->where('status', 'pending_approval');
        } elseif ($scope === 'drafts') {
            $query->where('status', 'draft');
            if (!$user->isSuperadmin() && !$user->isAdmin()) {
                $query->where('created_by', $user->id);
            }
        }

        if ($request->filled('search')) {
            $s = trim((string) $request->input('search'));
            $query->where(function ($q) use ($s) {
                $q->where('title', 'like', "%{$s}%")
                    ->orWhere('content', 'like', "%{$s}%")
                    ->orWhere('publisher_name', 'like', "%{$s}%");
            });
        }

        if ($request->filled('notice_category_id')) {
            $query->where('notice_category_id', $request->integer('notice_category_id'));
        }

        if ($request->filled('importance')) {
            $query->where('importance', $request->input('importance'));
        }

        if ($request->filled('department_name')) {
            $query->where('department_name', 'like', '%' . $request->input('department_name') . '%');
        }

        if ($request->filled('date_from')) {
            $query->whereDate('publication_date', '>=', $request->input('date_from'));
        }

        if ($request->filled('date_to')) {
            $query->whereDate('publication_date', '<=', $request->input('date_to'));
        }

        $notices = $query
            ->orderByRaw("CASE importance WHEN 'KRÍTIKU' THEN 1 WHEN 'URJENTE' THEN 2 WHEN 'IMPORTANTE' THEN 3 ELSE 4 END")
            ->orderByDesc('publication_date')
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString();

        $departments = Notice::whereNotNull('department_name')
            ->where('department_name', '!=', '')
            ->distinct()
            ->orderBy('department_name')
            ->pluck('department_name');

        return view('notices.index', [
            'notices' => $notices,
            'categories' => NoticeCategory::where('is_active', true)->orderBy('sort_order')->get(),
            'importanceLevels' => Notice::IMPORTANCE_LEVELS,
            'departments' => $departments,
            'currentScope' => $scope,
            'unreadSummary' => self::computeUnreadSummary($user),
        ]);
    }

    public function create(Request $request): View
    {
        $user = $request->user()->load(['direction', 'division', 'role']);
        $nowDili = Carbon::now('Asia/Dili');

        return view('notices.create', [
            'categories' => NoticeCategory::where('is_active', true)->orderBy('sort_order')->get(),
            'importanceLevels' => Notice::IMPORTANCE_LEVELS,
            'directions' => Direction::where('is_active', true)->orderBy('code')->get(),
            'divisions' => Division::where('is_active', true)->orderBy('code')->get(),
            'defaultDate' => $nowDili->toDateString(),
            'defaultTime' => $nowDili->format('H:i'),
            'defaultPublisher' => $user->name,
            'defaultDepartment' => $user->position ?: ($user->division?->name ?? $user->direction?->name ?? ($user->role?->display_name ?? '')),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $this->validateNotice($request);
        $nowDili = Carbon::now('Asia/Dili');

        $action = $request->input('submit_action', 'publish');
        $canAutoPublish = $user->hasPermission('papan_informasaun', 'approve') || $user->isSuperadmin() || $user->isAdmin();
        $needsApproval = $request->boolean('requires_approval') || !$canAutoPublish;

        if ($action === 'draft') {
            $status = 'draft';
        } elseif ($action === 'cancel') {
            return redirect()->route('notices.index');
        } else {
            $status = $needsApproval ? 'pending_approval' : 'published';
        }

        $notice = DB::transaction(function () use ($request, $validated, $user, $nowDili, $status, $needsApproval) {
            $pubDate = $validated['publication_date'] ?? $nowDili->toDateString();
            $pubTime = $validated['publication_time'] ?? $nowDili->format('H:i');

            $notice = Notice::create([
                'notice_category_id' => $validated['notice_category_id'],
                'title' => $validated['title'],
                'content' => $validated['content'],
                'importance' => $validated['importance'],
                'status' => $status,
                'requires_approval' => $needsApproval,
                'publication_date' => $pubDate,
                'publication_time' => $pubTime,
                'published_at' => $status === 'published' ? $nowDili : null,
                'valid_from' => $validated['valid_from'] ?? $pubDate,
                'valid_until' => $validated['valid_until'] ?? null,
                'publisher_name' => !empty($validated['publisher_name']) ? $validated['publisher_name'] : $user->name,
                'department_name' => $validated['department_name'] ?? null,
                'target_scope' => $validated['target_scope'] ?? 'institution',
                'direction_id' => ($validated['target_scope'] ?? 'institution') !== 'institution' ? ($validated['direction_id'] ?? null) : null,
                'division_id' => ($validated['target_scope'] ?? 'institution') === 'division' ? ($validated['division_id'] ?? null) : null,
                'created_by' => $user->id,
                'updated_by' => $user->id,
            ]);

            if ($request->hasFile('image')) {
                $imgPath = $request->file('image')->store("notices/{$notice->id}/images");
                $notice->update(['image_path' => $imgPath]);
            }

            $this->storeAttachments($request, $notice, $user);

            if ($status === 'pending_approval') {
                NoticeApproval::create([
                    'notice_id' => $notice->id,
                    'requested_by' => $user->id,
                    'decision' => 'pending',
                    'notes' => 'Hein aprovasaun husi superiór molok publika.',
                ]);
            } elseif ($status === 'published') {
                NoticeApproval::create([
                    'notice_id' => $notice->id,
                    'requested_by' => $user->id,
                    'approver_id' => $user->id,
                    'approver_role' => $user->role?->display_name,
                    'decision' => 'approved',
                    'notes' => 'Publikadu diretu.',
                    'decided_at' => $nowDili,
                ]);
            }

            $this->audit->log('papan_informasaun', 'create', "Kria informasaun '{$notice->title}' ({$status}).", $notice);

            return $notice;
        });

        $msg = match ($notice->status) {
            'published' => 'Informasaun publika ho susesu iha Papan Informasaun Digital.',
            'pending_approval' => 'Informasaun submete ona no hein aprovasaun superiór.',
            default => 'Informasaun rai ona hanesan rascunhu.',
        };

        return redirect()->route('notices.show', $notice)->with('success', $msg);
    }

    public function show(Request $request, Notice $notice): View
    {
        $user = $request->user();
        abort_unless($this->canViewNotice($user, $notice), 403, 'La iha autorizasaun atu haree informasaun ida-ne\'e.');

        if ($notice->status === 'published') {
            NoticeRead::firstOrCreate(
                ['notice_id' => $notice->id, 'user_id' => $user->id],
                ['read_at' => Carbon::now('Asia/Dili')]
            );
        }

        $notice->load(['category', 'attachments', 'creator', 'direction', 'division', 'approvals.approver', 'reads']);

        return view('notices.show', [
            'notice' => $notice,
            'readsCount' => $notice->reads->count(),
        ]);
    }

    public function edit(Request $request, Notice $notice): View
    {
        $this->authorizeModify($request->user(), $notice);
        $notice->load('attachments');

        return view('notices.edit', [
            'notice' => $notice,
            'categories' => NoticeCategory::where('is_active', true)->orderBy('sort_order')->get(),
            'importanceLevels' => Notice::IMPORTANCE_LEVELS,
            'directions' => Direction::where('is_active', true)->orderBy('code')->get(),
            'divisions' => Division::where('is_active', true)->orderBy('code')->get(),
        ]);
    }

    public function update(Request $request, Notice $notice): RedirectResponse
    {
        $user = $request->user();
        $this->authorizeModify($user, $notice);
        $validated = $this->validateNotice($request);
        $nowDili = Carbon::now('Asia/Dili');

        $action = $request->input('submit_action', 'update');
        $canAutoPublish = $user->hasPermission('papan_informasaun', 'approve') || $user->isSuperadmin() || $user->isAdmin();

        $newStatus = $notice->status;
        if ($action === 'draft') {
            $newStatus = 'draft';
        } elseif ($action === 'publish') {
            $needsApproval = $request->boolean('requires_approval') || !$canAutoPublish;
            $newStatus = $needsApproval ? 'pending_approval' : 'published';
        }

        DB::transaction(function () use ($request, $validated, $notice, $user, $nowDili, $newStatus) {
            $old = $notice->toArray();
            $imagePath = $notice->image_path;

            if ($request->boolean('remove_image') && $imagePath) {
                Storage::delete($imagePath);
                $imagePath = null;
            }
            if ($request->hasFile('image')) {
                if ($imagePath) {
                    Storage::delete($imagePath);
                }
                $imagePath = $request->file('image')->store("notices/{$notice->id}/images");
            }

            $notice->update([
                'notice_category_id' => $validated['notice_category_id'],
                'title' => $validated['title'],
                'content' => $validated['content'],
                'importance' => $validated['importance'],
                'status' => $newStatus,
                'requires_approval' => $request->boolean('requires_approval'),
                'publication_date' => $validated['publication_date'] ?? $notice->publication_date ?? $nowDili->toDateString(),
                'publication_time' => $validated['publication_time'] ?? $notice->publication_time ?? $nowDili->format('H:i'),
                'published_at' => $newStatus === 'published' ? ($notice->published_at ?? $nowDili) : $notice->published_at,
                'valid_from' => $validated['valid_from'] ?? $notice->valid_from,
                'valid_until' => $validated['valid_until'] ?? null,
                'publisher_name' => !empty($validated['publisher_name']) ? $validated['publisher_name'] : $notice->publisher_name,
                'department_name' => $validated['department_name'] ?? null,
                'target_scope' => $validated['target_scope'] ?? 'institution',
                'direction_id' => ($validated['target_scope'] ?? 'institution') !== 'institution' ? ($validated['direction_id'] ?? null) : null,
                'division_id' => ($validated['target_scope'] ?? 'institution') === 'division' ? ($validated['division_id'] ?? null) : null,
                'image_path' => $imagePath,
                'updated_by' => $user->id,
            ]);

            $this->storeAttachments($request, $notice, $user);

            if ($newStatus === 'pending_approval' && !$notice->approvals()->where('decision', 'pending')->exists()) {
                NoticeApproval::create([
                    'notice_id' => $notice->id,
                    'requested_by' => $user->id,
                    'decision' => 'pending',
                    'notes' => 'Submete ba aprovasaun superiór.',
                ]);
            }

            $this->audit->log('papan_informasaun', 'edit', "Atualiza informasaun '{$notice->title}'.", $notice, $old, $notice->fresh()->toArray());
        });

        return redirect()->route('notices.show', $notice)->with('success', 'Informasaun atualiza ho susesu.');
    }

    public function approve(Request $request, Notice $notice): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->hasPermission('papan_informasaun', 'approve') || $user->isSuperadmin() || $user->isAdmin(), 403);

        $validated = $request->validate([
            'decision' => ['required', Rule::in(['approved', 'rejected'])],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $nowDili = Carbon::now('Asia/Dili');

        DB::transaction(function () use ($notice, $user, $validated, $nowDili) {
            $approval = $notice->approvals()->where('decision', 'pending')->latest()->first();
            if ($approval) {
                $approval->update([
                    'approver_id' => $user->id,
                    'approver_role' => $user->role?->display_name,
                    'decision' => $validated['decision'],
                    'notes' => $validated['notes'] ?? null,
                    'decided_at' => $nowDili,
                ]);
            } else {
                NoticeApproval::create([
                    'notice_id' => $notice->id,
                    'requested_by' => $notice->created_by,
                    'approver_id' => $user->id,
                    'approver_role' => $user->role?->display_name,
                    'decision' => $validated['decision'],
                    'notes' => $validated['notes'] ?? null,
                    'decided_at' => $nowDili,
                ]);
            }

            if ($validated['decision'] === 'approved') {
                $notice->update([
                    'status' => 'published',
                    'publication_date' => $notice->publication_date ?? $nowDili->toDateString(),
                    'publication_time' => $notice->publication_time ?? $nowDili->format('H:i'),
                    'published_at' => $nowDili,
                    'updated_by' => $user->id,
                ]);
            } else {
                $notice->update([
                    'status' => 'rejected',
                    'updated_by' => $user->id,
                ]);
            }

            $this->audit->log('papan_informasaun', 'approve', "Aprovasaun '{$validated['decision']}' ba informasaun '{$notice->title}'.", $notice);
        });

        return back()->with('success', $validated['decision'] === 'approved' ? 'Informasaun aprova no publika ona.' : 'Informasaun rejeita ona.');
    }

    public function archive(Request $request, Notice $notice): RedirectResponse
    {
        $this->authorizeModify($request->user(), $notice);
        $notice->update(['status' => 'archived', 'updated_by' => $request->user()->id]);
        $this->audit->log('papan_informasaun', 'archive', "Arkiva informasaun '{$notice->title}'.", $notice);

        return back()->with('success', 'Informasaun muda ba istória arkivu.');
    }

    public function cancel(Request $request, Notice $notice): RedirectResponse
    {
        $this->authorizeModify($request->user(), $notice);
        $notice->update(['status' => 'cancelled', 'updated_by' => $request->user()->id]);
        $this->audit->log('papan_informasaun', 'cancel', "Kansela informasaun '{$notice->title}'.", $notice);

        return back()->with('success', 'Informasaun kansela ona.');
    }

    public function destroy(Request $request, Notice $notice): RedirectResponse
    {
        $user = $request->user();
        abort_unless(
            $user->hasPermission('papan_informasaun', 'delete') || (int) $notice->created_by === $user->id,
            403,
            'Laiha autorizasaun atu hamoos informasaun ida-ne\'e.'
        );

        $title = $notice->title;
        $notice->delete();
        $this->audit->log('papan_informasaun', 'delete', "Hamoos informasaun '{$title}'.", $notice);

        return redirect()->route('notices.index')->with('success', "Informasaun '{$title}' hamoos ona.");
    }

    public function deleteAttachment(Request $request, NoticeAttachment $attachment): RedirectResponse
    {
        $notice = $attachment->notice;
        $this->authorizeModify($request->user(), $notice);

        if (Storage::exists($attachment->stored_path)) {
            Storage::delete($attachment->stored_path);
        }
        $name = $attachment->original_name;
        $attachment->delete();
        $this->audit->log('papan_informasaun', 'attachment_delete', "Hamoos dokumentu '{$name}' husi informasaun #{$notice->id}.", $notice);

        return back()->with('success', 'Dokumentu aneksu hamoos ona.');
    }

    public function image(Request $request, Notice $notice): BinaryFileResponse
    {
        abort_unless($this->canViewNotice($request->user(), $notice), 403);
        abort_unless($notice->image_path && Storage::exists($notice->image_path), 404);

        return response()->file(Storage::path($notice->image_path), [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }

    public function downloadAttachment(Request $request, NoticeAttachment $attachment): BinaryFileResponse
    {
        $notice = $attachment->notice;
        abort_unless($notice && $this->canViewNotice($request->user(), $notice), 403, 'La iha autorizasaun atu download dokumentu ida-ne\'e.');
        abort_unless(Storage::exists($attachment->stored_path), 404, 'Arkivu la hetan.');

        $this->audit->log('papan_informasaun', 'attachment_download', "Download dokumentu '{$attachment->original_name}' husi informasaun '{$notice->title}'.", $attachment);

        return response()->download(Storage::path($attachment->stored_path), $attachment->original_name, [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function previewAttachment(Request $request, NoticeAttachment $attachment): BinaryFileResponse
    {
        $notice = $attachment->notice;
        abort_unless($notice && $this->canViewNotice($request->user(), $notice), 403);
        abort_unless(Storage::exists($attachment->stored_path), 404);
        abort_unless($attachment->is_image || $attachment->isPdf(), 422, 'Tipu arkivu la suporta preview.');

        return response()->file(Storage::path($attachment->stored_path), [
            'Content-Type' => $attachment->mime_type,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=300',
        ]);
    }

    public function unreadSummary(Request $request): JsonResponse
    {
        return response()->json(self::computeUnreadSummary($request->user()));
    }

    public static function computeUnreadSummary(User $user): array
    {
        $validNotices = Notice::query()
            ->with(['category', 'reads'])
            ->visibleToUser($user)
            ->currentlyValid()
            ->orderByRaw("CASE importance WHEN 'KRÍTIKU' THEN 1 WHEN 'URJENTE' THEN 2 WHEN 'IMPORTANTE' THEN 3 ELSE 4 END")
            ->orderByDesc('publication_date')
            ->orderByDesc('published_at')
            ->get();

        $unread = $validNotices->filter(fn (Notice $n) => $n->isUnreadFor($user->id))->values();
        $importantUnread = $unread->whereIn('importance', ['IMPORTANTE', 'URJENTE', 'KRÍTIKU'])->count();

        return [
            'unread_total' => $unread->count(),
            'important_unread' => $importantUnread,
            'latest' => $unread->take(5)->map(fn (Notice $n) => [
                'id' => $n->id,
                'title' => $n->title,
                'category' => $n->category?->name ?? 'Informasaun',
                'importance' => $n->importance,
                'publication_date' => $n->publication_date?->format('d/m/Y'),
                'publication_time' => $n->publication_time,
                'url' => route('notices.show', $n),
            ])->values()->all(),
        ];
    }

    public static function computeDashboardNotices(User $user)
    {
        return Notice::query()
            ->with(['category', 'attachments', 'reads'])
            ->visibleToUser($user)
            ->currentlyValid()
            ->orderByRaw("CASE importance WHEN 'KRÍTIKU' THEN 1 WHEN 'URJENTE' THEN 2 WHEN 'IMPORTANTE' THEN 3 ELSE 4 END")
            ->orderByDesc('publication_date')
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->limit(6)
            ->get();
    }

    private function validateNotice(Request $request): array
    {
        return $request->validate([
            'notice_category_id' => ['required', 'integer', 'exists:notice_categories,id'],
            'title' => ['required', 'string', 'max:255'],
            'content' => ['required', 'string', 'max:30000'],
            'importance' => ['required', Rule::in(array_keys(Notice::IMPORTANCE_LEVELS))],
            'publication_date' => ['nullable', 'date'],
            'publication_time' => ['nullable', 'string', 'max:10'],
            'valid_from' => ['nullable', 'date'],
            'valid_until' => ['nullable', 'date', 'after_or_equal:valid_from'],
            'publisher_name' => ['nullable', 'string', 'max:150'],
            'department_name' => ['nullable', 'string', 'max:180'],
            'target_scope' => ['nullable', Rule::in(['institution', 'direction', 'division'])],
            'direction_id' => ['nullable', 'integer', 'exists:directions,id'],
            'division_id' => ['nullable', 'integer', 'exists:divisions,id'],
            'requires_approval' => ['nullable', 'boolean'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'attachments' => ['nullable', 'array', 'max:10'],
            'attachments.*' => ['file', 'max:10240', 'mimes:' . implode(',', NoticeAttachment::ALLOWED_EXTENSIONS)],
        ]);
    }

    private function storeAttachments(Request $request, Notice $notice, User $user): void
    {
        foreach ($request->file('attachments', []) as $file) {
            $ext = strtolower($file->getClientOriginalExtension());
            $path = $file->store("notices/{$notice->id}/files");
            NoticeAttachment::create([
                'notice_id' => $notice->id,
                'original_name' => $file->getClientOriginalName(),
                'stored_path' => $path,
                'mime_type' => $file->getClientMimeType() ?: 'application/octet-stream',
                'extension' => $ext,
                'file_size' => $file->getSize(),
                'is_image' => in_array($ext, NoticeAttachment::IMAGE_EXTENSIONS, true),
                'uploaded_by' => $user->id,
            ]);
        }
    }

    private function canViewNotice(User $user, Notice $notice): bool
    {
        if ((int) $notice->created_by === $user->id) {
            return true;
        }
        if ($user->isSuperadmin() || $user->isAdmin() || $user->hasPermission('papan_informasaun', 'approve')) {
            return true;
        }
        if ($notice->status !== 'published') {
            return false;
        }
        if ($notice->target_scope === 'direction' && $notice->direction_id && (int) $user->direction_id !== (int) $notice->direction_id) {
            return false;
        }
        if ($notice->target_scope === 'division' && $notice->division_id && (int) $user->division_id !== (int) $notice->division_id) {
            return false;
        }

        return true;
    }

    private function authorizeModify(User $user, Notice $notice): void
    {
        $allowed = (int) $notice->created_by === $user->id
            || $user->hasPermission('papan_informasaun', 'edit')
            || $user->isSuperadmin()
            || $user->isAdmin();

        abort_unless($allowed, 403, 'Laiha autorizasaun atu altera informasaun ida-ne\'e.');
    }
}
