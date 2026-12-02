@extends('layouts.app')

@section('title', 'Mensajen Internu')
@section('page_title', 'Mensajen Internu – Ministériu Interiór')

@push('styles')
<style>
    .msg-shell {
        --chat-bg: #efeae2;
        --chat-panel: #ffffff;
        --chat-sidebar: #ffffff;
        --chat-header: #f0f2f5;
        --chat-border: #e2e8f0;
        --chat-text: #1e293b;
        --chat-muted: #64748b;
        --chat-hover: #f1f5f9;
        --chat-active: #e0f2fe;
        --bubble-in: #ffffff;
        --bubble-out: #d9fdd3;
        --bubble-out-text: #111b21;
        height: calc(100vh - 135px);
        min-height: 540px;
        border: 1px solid var(--chat-border);
        border-radius: 0.75rem;
        overflow: hidden;
        background: var(--chat-panel);
        color: var(--chat-text);
        display: flex;
    }
    .msg-shell.dark-mode {
        --chat-bg: #0b141a;
        --chat-panel: #111b21;
        --chat-sidebar: #111b21;
        --chat-header: #202c33;
        --chat-border: #2a3942;
        --chat-text: #e9edef;
        --chat-muted: #8696a0;
        --chat-hover: #202c33;
        --chat-active: #2a3942;
        --bubble-in: #202c33;
        --bubble-out: #005c4b;
        --bubble-out-text: #e9edef;
    }
    .msg-shell.dark-mode .form-control,
    .msg-shell.dark-mode .form-select {
        background-color: #2a3942;
        border-color: #374852;
        color: #e9edef;
    }
    .msg-shell.dark-mode .form-control::placeholder {
        color: #8696a0;
    }
    .msg-sidebar {
        width: 360px;
        min-width: 310px;
        border-right: 1px solid var(--chat-border);
        background: var(--chat-sidebar);
        display: flex;
        flex-direction: column;
        height: 100%;
    }
    .msg-chat-pane {
        flex: 1;
        display: flex;
        flex-direction: column;
        height: 100%;
        min-width: 0;
        background: var(--chat-bg);
    }
    .msg-header-bar {
        background: var(--chat-header);
        border-bottom: 1px solid var(--chat-border);
        padding: 0.65rem 1rem;
        flex-shrink: 0;
    }
    .msg-scroll-list {
        flex: 1;
        overflow-y: auto;
        min-height: 0;
    }
    .msg-messages-area {
        flex: 1;
        overflow-y: auto;
        padding: 1rem 1.25rem;
        min-height: 0;
        background-image: radial-gradient(rgba(15, 41, 66, 0.04) 1px, transparent 1px);
        background-size: 18px 18px;
    }
    .msg-composer {
        background: var(--chat-header);
        border-top: 1px solid var(--chat-border);
        padding: 0.65rem 1rem;
        flex-shrink: 0;
    }
    .chat-list-item {
        padding: 0.7rem 0.9rem;
        border-bottom: 1px solid var(--chat-border);
        cursor: pointer;
        transition: background 0.12s;
    }
    .chat-list-item:hover {
        background: var(--chat-hover);
    }
    .chat-list-item.active {
        background: var(--chat-active);
    }
    .presence-dot {
        width: 11px;
        height: 11px;
        border-radius: 50%;
        border: 2px solid var(--chat-sidebar);
        position: absolute;
        bottom: 0;
        right: 0;
    }
    .presence-online { background-color: #22c55e; }
    .presence-busy { background-color: #ef4444; }
    .presence-away { background-color: #f59e0b; }
    .presence-offline { background-color: #94a3b8; }

    .bubble-row {
        display: flex;
        margin-bottom: 0.55rem;
    }
    .bubble-row.mine {
        justify-content: flex-end;
    }
    .bubble-card {
        max-width: min(74%, 640px);
        border-radius: 0.75rem;
        padding: 0.5rem 0.75rem 0.35rem;
        box-shadow: 0 1px 2px rgba(0, 0, 0, 0.09);
        position: relative;
        word-break: break-word;
    }
    .bubble-card.incoming {
        background: var(--bubble-in);
        color: var(--chat-text);
        border-top-left-radius: 0.15rem;
    }
    .bubble-card.outgoing {
        background: var(--bubble-out);
        color: var(--bubble-out-text);
        border-top-right-radius: 0.15rem;
    }
    .bubble-reply {
        border-left: 3px solid #0ea5e9;
        background: rgba(0, 0, 0, 0.06);
        padding: 0.25rem 0.5rem;
        border-radius: 0.35rem;
        margin-bottom: 0.35rem;
        font-size: 0.78rem;
    }
    .bubble-actions {
        opacity: 0;
        transition: opacity 0.15s;
    }
    .bubble-row:hover .bubble-actions {
        opacity: 1;
    }
    .msg-tab-btn {
        font-size: 0.74rem;
        padding: 0.3rem 0.45rem;
        border-radius: 0.4rem;
        border: none;
        background: transparent;
        color: var(--chat-muted);
        font-weight: 600;
    }
    .msg-tab-btn.active {
        background: #0f2942;
        color: #ffffff;
    }
    @media (max-width: 991.98px) {
        .msg-shell {
            height: calc(100vh - 115px);
        }
        .msg-sidebar {
            width: 100%;
        }
        .msg-shell.chat-open .msg-sidebar {
            display: none;
        }
        .msg-shell:not(.chat-open) .msg-chat-pane {
            display: none;
        }
        .bubble-card {
            max-width: 88%;
        }
        .bubble-actions {
            opacity: 1;
        }
    }
</style>
@endpush

@section('content')
<div class="msg-shell shadow-sm" id="msgShell">
    <!-- A. SIDEBAR (PARTE KARUK) -->
    <aside class="msg-sidebar">
        <!-- Header Profil Uzuáriu Atuál -->
        <div class="msg-header-bar d-flex align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-2 min-w-0">
                <div class="position-relative flex-shrink-0">
                    @if($currentUser->profilePhotoUrl())
                        <img src="{{ $currentUser->profilePhotoUrl() }}" alt="{{ $currentUser->name }}" class="rounded-circle object-fit-cover border" style="width:40px;height:40px;">
                    @else
                        <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center fw-bold" style="width:40px;height:40px;">{{ $currentUser->initials() }}</div>
                    @endif
                    <span id="myPresenceDot" class="presence-dot presence-{{ $currentUser->presence?->status ?? 'online' }}"></span>
                </div>
                <div class="min-w-0">
                    <div class="fw-bold small text-truncate">{{ $currentUser->name }}</div>
                    <div class="d-flex align-items-center gap-1">
                        <select id="myStatusSelect" class="form-select form-select-sm py-0 px-1" style="font-size:0.72rem;width:auto;">
                            <option value="online" @selected(($currentUser->presence?->status ?? 'online') === 'online')>Online</option>
                            <option value="busy" @selected(($currentUser->presence?->status ?? '') === 'busy')>Busy</option>
                            <option value="away" @selected(($currentUser->presence?->status ?? '') === 'away')>Away</option>
                            <option value="offline" @selected(($currentUser->presence?->status ?? '') === 'offline')>Offline</option>
                        </select>
                        <button type="button" id="toggleLastSeenBtn" class="btn btn-sm py-0 px-1 border" style="font-size:0.7rem;" title="Privasidade Last Seen">
                            <i class="bi bi-eye{{ ($currentUser->presence?->show_last_seen ?? true) ? '' : '-slash' }}" id="lastSeenIcon"></i>
                        </button>
                    </div>
                </div>
            </div>
            <div class="d-flex align-items-center gap-1 flex-shrink-0">
                <button type="button" class="btn btn-sm btn-outline-secondary" id="toggleDarkBtn" title="Modu Nakukun / Naroman">
                    <i class="bi bi-moon-stars"></i>
                </button>
                <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#newGroupModal" title="Kria Grupu Foun">
                    <i class="bi bi-people-fill"></i>+
                </button>
            </div>
        </div>

        <!-- Menu Tabs (Inbox, Sent, Grupu, Arkivu, Favoritu) -->
        <div class="px-2 py-2 border-bottom d-flex flex-wrap gap-1 justify-content-between" style="border-color:var(--chat-border)!important;">
            <button type="button" class="msg-tab-btn active" data-tab="inbox">Inbox</button>
            <button type="button" class="msg-tab-btn" data-tab="sent">Haruka ona</button>
            <button type="button" class="msg-tab-btn" data-tab="groups">Grupu</button>
            <button type="button" class="msg-tab-btn" data-tab="archived">Arkivu</button>
            <button type="button" class="msg-tab-btn" data-tab="favorites"><i class="bi bi-star-fill text-warning me-1"></i>Favoritu</button>
        </div>

        <!-- Search & View Switch (Conversas vs Kontaktu Funsionáriu) -->
        <div class="p-2 border-bottom" style="border-color:var(--chat-border)!important;">
            <div class="input-group input-group-sm mb-2">
                <span class="input-group-text"><i class="bi bi-search"></i></span>
                <input type="text" id="msgSearchInput" class="form-control" placeholder="Buka naran, pozisaun, diresaun, departamentu ka mensajen...">
            </div>
            <div class="btn-group btn-group-sm w-100">
                <button type="button" class="btn btn-outline-primary active" id="showChatsListBtn">
                    <i class="bi bi-chat-left-text me-1"></i>Konversa sira
                </button>
                <button type="button" class="btn btn-outline-primary" id="showContactsListBtn">
                    <i class="bi bi-person-lines-fill me-1"></i>Kontaktu (<span id="contactsCountBadge">{{ count($contacts) }}</span>)
                </button>
            </div>
        </div>

        <!-- Lista Konversa / Kontaktu / Favoritu -->
        <div class="msg-scroll-list" id="leftListContainer">
            <div class="p-4 text-center text-muted small">Karrega hela...</div>
        </div>
    </aside>

    <!-- B. CHAT WINDOW (PARTE LOOS) -->
    <section class="msg-chat-pane">
        <!-- Empty State -->
        <div id="emptyChatState" class="m-auto text-center p-4" style="max-width:420px;">
            <div class="bg-primary-subtle text-primary rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width:78px;height:78px;">
                <i class="bi bi-chat-square-text-fill fs-1"></i>
            </div>
            <h5 class="fw-bold mb-2">Mensajen Internu – Ministériu Interiór</h5>
            <p class="small mb-3" style="color:var(--chat-muted);">
                Komunikasaun privadu, seguru no enkriptadu entre funsionáriu sira iha instituisaun laran.
                Hili konversa ida iha parte karuk ka loke kontaktu funsionáriu atu hahú ko'alia.
            </p>
            <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#newGroupModal">
                <i class="bi bi-people-fill me-1"></i>Kria Grupu Komunikasaun
            </button>
        </div>

        <!-- Active Conversation Container -->
        <div id="activeChatWrapper" class="d-none flex-column h-100">
            <!-- Header Chat -->
            <div class="msg-header-bar d-flex align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-2 min-w-0">
                    <button type="button" class="btn btn-sm btn-outline-secondary d-lg-none" id="mobileBackBtn" title="Fila">
                        <i class="bi bi-arrow-left"></i>
                    </button>
                    <div id="chatHeaderAvatar" class="flex-shrink-0"></div>
                    <div class="min-w-0">
                        <div class="fw-bold text-truncate" id="chatHeaderTitle">-</div>
                        <div class="small text-truncate" id="chatHeaderSubtitle" style="color:var(--chat-muted);font-size:0.78rem;">-</div>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-1 flex-shrink-0">
                    <button type="button" class="btn btn-sm btn-outline-warning" id="btnFavConv" title="Favoritu"><i class="bi bi-star"></i></button>
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="btnMuteConv" title="Silensia (Mute)"><i class="bi bi-bell-slash"></i></button>
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="btnArchiveConv" title="Arkiva"><i class="bi bi-archive"></i></button>
                    <button type="button" class="btn btn-sm btn-outline-info d-none" id="btnGroupInfo" data-bs-toggle="modal" data-bs-target="#groupInfoModal" title="Informasaun Grupu">
                        <i class="bi bi-info-circle"></i>
                    </button>
                </div>
            </div>

            <!-- Istória Mensajen -->
            <div class="msg-messages-area" id="messagesArea">
                <div class="text-center mb-2 d-none" id="loadMoreWrap">
                    <button type="button" class="btn btn-sm btn-light border" id="loadMoreBtn">Karrega mensajen tuan liu</button>
                </div>
                <div id="messagesList"></div>
            </div>

            <!-- Upload Progress & Error Alert -->
            <div id="uploadStatusBar" class="px-3 py-1 bg-light border-top d-none small">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span id="uploadStatusText">Haruka hela arkivu...</span>
                    <span id="uploadProgressPct">0%</span>
                </div>
                <div class="progress" style="height:6px;">
                    <div class="progress-bar progress-bar-striped progress-bar-animated" id="uploadProgressBar" style="width:0%;"></div>
                </div>
            </div>
            <div id="chatErrorBanner" class="px-3 py-2 bg-danger-subtle text-danger small d-none"></div>

            <!-- Reply / Edit / Pending Files Bar -->
            <div id="composerContextBar" class="px-3 py-2 border-top d-none small" style="background:var(--chat-header);border-color:var(--chat-border)!important;">
                <div class="d-flex justify-content-between align-items-center">
                    <div class="min-w-0">
                        <strong id="composerContextTitle" class="text-primary"></strong>
                        <div id="composerContextText" class="text-truncate" style="color:var(--chat-muted);"></div>
                    </div>
                    <button type="button" class="btn btn-sm btn-close" id="clearComposerContextBtn"></button>
                </div>
            </div>
            <div id="pendingFilesBar" class="px-3 py-2 border-top d-none small d-flex flex-wrap gap-2" style="background:var(--chat-header);border-color:var(--chat-border)!important;"></div>

            <!-- Composer Area -->
            <div class="msg-composer">
                <input type="file" id="fileInputAny" class="d-none" multiple accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.jpg,.jpeg,.png,.webp,.zip,.txt,.csv,.rtf,.odt,.ods,.odp">
                <input type="file" id="fileInputDocs" class="d-none" multiple accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.zip,.txt,.csv,.rtf,.odt,.ods,.odp">
                <input type="file" id="fileInputImages" class="d-none" multiple accept=".jpg,.jpeg,.png,.webp">

                <div class="d-flex align-items-end gap-2">
                    <div class="btn-group flex-shrink-0">
                        <button type="button" class="btn btn-outline-secondary" id="btnAttachAny" title="Anexa Arkivu (máx. {{ $maxFileSizeMb }}MB)"><i class="bi bi-paperclip"></i></button>
                        <button type="button" class="btn btn-outline-secondary" id="btnAttachDoc" title="Haruka Dokumentu (PDF/Word/Excel/PPT/ZIP/TXT)"><i class="bi bi-file-earmark-text"></i></button>
                        <button type="button" class="btn btn-outline-secondary" id="btnAttachImg" title="Haruka Fotografia"><i class="bi bi-image"></i></button>
                    </div>
                    <textarea id="messageInput" rows="1" class="form-control" placeholder="Hakerek mensajen iha ne'e... (Enter haruka, Shift+Enter liña foun)" style="resize:none;max-height:110px;"></textarea>
                    <button type="button" class="btn btn-primary px-3 flex-shrink-0" id="sendMsgBtn" title="Haruka Mensajen">
                        <i class="bi bi-send-fill"></i>
                    </button>
                </div>
            </div>
        </div>
    </section>
</div>

<!-- Modal Kria Grupu Foun -->
<div class="modal fade" id="newGroupModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="newGroupForm" enctype="multipart/form-data">
                <div class="modal-header">
                    <h6 class="modal-title fw-bold"><i class="bi bi-people-fill me-2 text-primary"></i>Kria Grupu Komunikasaun Foun</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body row g-3">
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Naran Grupu *</label>
                        <input type="text" name="name" class="form-control" placeholder="ez: Funsionáriu hotu-hotu / Diresaun Aprovizionamentu" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Deskrisaun (Opsionál)</label>
                        <textarea name="description" rows="2" class="form-control"></textarea>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Fotografia Grupu (Opsionál)</label>
                        <input type="file" name="avatar" class="form-control form-control-sm" accept=".jpg,.jpeg,.png,.webp">
                    </div>
                    <div class="col-12">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label class="form-label small fw-semibold mb-0">Hili Membru Funsionáriu *</label>
                            <button type="button" class="btn btn-link btn-sm p-0" id="selectAllGroupMembersBtn">Hili hotu-hotu</button>
                        </div>
                        <div class="border rounded p-2" style="max-height:210px;overflow-y:auto;">
                            @foreach($contacts as $c)
                                <div class="form-check">
                                    <input class="form-check-input new-group-member-cb" type="checkbox" name="member_ids[]" value="{{ $c['id'] }}" id="ngm_{{ $c['id'] }}">
                                    <label class="form-check-label small" for="ngm_{{ $c['id'] }}">
                                        <strong>{{ $c['name'] }}</strong>
                                        <span class="text-muted">({{ $c['position'] }} &bull; {{ $c['direction'] }})</span>
                                    </label>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Kansela</button>
                    <button type="submit" class="btn btn-sm btn-primary">Kria Grupu</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Informasaun & Jere Grupu -->
<div class="modal fade" id="groupInfoModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h6 class="modal-title fw-bold"><i class="bi bi-people me-2 text-primary"></i>Informasaun &amp; Membru Grupu</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="groupAdminEditSection" class="mb-4 pb-3 border-bottom d-none">
                    <form id="editGroupForm" enctype="multipart/form-data" class="row g-2 align-items-end">
                        <div class="col-md-5">
                            <label class="form-label small fw-semibold">Troka Naran Grupu *</label>
                            <input type="text" name="name" id="editGroupName" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Fotografia Grupu Foun</label>
                            <input type="file" name="avatar" class="form-control form-control-sm" accept=".jpg,.jpeg,.png,.webp">
                        </div>
                        <div class="col-md-3">
                            <button type="submit" class="btn btn-sm btn-primary w-100">Atualiza Grupu</button>
                        </div>
                        <div class="col-12">
                            <input type="text" name="description" id="editGroupDesc" class="form-control form-control-sm" placeholder="Deskrisaun grupu...">
                        </div>
                    </form>

                    <form id="addGroupMembersForm" class="row g-2 mt-2 align-items-end">
                        <div class="col-md-9">
                            <label class="form-label small fw-semibold">Hatama Membru Foun</label>
                            <select id="addMemberSelect" class="form-select form-select-sm" multiple size="3"></select>
                        </div>
                        <div class="col-md-3">
                            <button type="submit" class="btn btn-sm btn-success w-100"><i class="bi bi-person-plus me-1"></i>Hatama</button>
                        </div>
                    </form>
                </div>

                <h6 class="fw-bold small mb-2">Lista Membru (<span id="groupMembersCount">0</span>)</h6>
                <div class="list-group list-group-flush small" id="groupMembersList" style="max-height:260px;overflow-y:auto;"></div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Forward Mensajen -->
<div class="modal fade" id="forwardModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h6 class="modal-title fw-bold"><i class="bi bi-forward me-2 text-primary"></i>Forward Mensajen ba:</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="list-group small" id="forwardTargetList" style="max-height:300px;overflow-y:auto;"></div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Preview Arkivu (Imajen & PDF) -->
<div class="modal fade" id="attachmentPreviewModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h6 class="modal-title fw-bold text-truncate" id="previewModalTitle">Preview Arkivu</h6>
                <div class="d-flex gap-2 align-items-center">
                    <a href="#" id="previewDownloadLink" class="btn btn-sm btn-primary"><i class="bi bi-download me-1"></i>Download</a>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
            </div>
            <div class="modal-body text-center bg-dark bg-opacity-10 p-2" id="previewModalBody" style="min-height:420px;"></div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const CSRF = document.querySelector('meta[name="csrf-token"]').content;
    const CURRENT_USER_ID = {{ $currentUser->id }};
    const MAX_FILE_MB = {{ $maxFileSizeMb }};
    const URLS = {
        state: "{{ route('messages.state') }}",
        direct: "{{ route('messages.direct') }}",
        createGroup: "{{ route('messages.groups.create') }}",
        updateGroup: "{{ route('messages.groups.update', ['conversation' => '__ID__']) }}",
        addMembers: "{{ route('messages.groups.members.add', ['conversation' => '__ID__']) }}",
        removeMember: "{{ route('messages.groups.members.remove', ['conversation' => '__CID__', 'user' => '__UID__']) }}",
        messages: "{{ route('messages.conversation.messages', ['conversation' => '__ID__']) }}",
        send: "{{ route('messages.conversation.send', ['conversation' => '__ID__']) }}",
        typing: "{{ route('messages.conversation.typing', ['conversation' => '__ID__']) }}",
        mute: "{{ route('messages.conversation.mute', ['conversation' => '__ID__']) }}",
        archive: "{{ route('messages.conversation.archive', ['conversation' => '__ID__']) }}",
        favorite: "{{ route('messages.conversation.favorite', ['conversation' => '__ID__']) }}",
        forward: "{{ route('messages.message.forward', ['message' => '__ID__']) }}",
        editMsg: "{{ route('messages.message.edit', ['message' => '__ID__']) }}",
        deleteMsg: "{{ route('messages.message.delete', ['message' => '__ID__']) }}",
        reactMsg: "{{ route('messages.message.react', ['message' => '__ID__']) }}",
        starMsg: "{{ route('messages.message.star', ['message' => '__ID__']) }}",
        presence: "{{ route('messages.presence.update') }}",
    };

    let state = {
        tab: 'inbox',
        viewMode: 'chats',
        search: '',
        conversations: [],
        contacts: @json($contacts),
        starredMessages: [],
        activeConvId: {{ $initialConversationId ? $initialConversationId : 'null' }},
        activeHeader: null,
        messages: [],
        oldestId: null,
        newestId: null,
        hasMore: false,
        replyTo: null,
        editingMessage: null,
        pendingFiles: [],
        forwardMessageId: null,
        showLastSeen: {{ ($currentUser->presence?->show_last_seen ?? true) ? 'true' : 'false' }},
        lastTypingSentAt: 0,
    };

    const shell = document.getElementById('msgShell');
    const leftList = document.getElementById('leftListContainer');
    const emptyChatState = document.getElementById('emptyChatState');
    const activeChatWrapper = document.getElementById('activeChatWrapper');
    const messagesArea = document.getElementById('messagesArea');
    const messagesList = document.getElementById('messagesList');
    const messageInput = document.getElementById('messageInput');

    if (localStorage.getItem('mi_msg_dark') === '1') {
        shell.classList.add('dark-mode');
    }

    function esc(s) {
        const d = document.createElement('div');
        d.textContent = s ?? '';
        return d.innerHTML;
    }

    function api(url, opts = {}) {
        return fetch(url, {
            credentials: 'same-origin',
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': CSRF,
                'X-Requested-With': 'XMLHttpRequest',
                ...(opts.headers || {}),
            },
            ...opts,
        }).then(async r => {
            const data = await r.json().catch(() => ({}));
            if (!r.ok) {
                throw new Error(data.message || Object.values(data.errors || {})[0]?.[0] || `Erru ${r.status}`);
            }
            return data;
        });
    }

    function showError(msg) {
        const el = document.getElementById('chatErrorBanner');
        el.textContent = msg;
        el.classList.remove('d-none');
        setTimeout(() => el.classList.add('d-none'), 6000);
    }

    function avatarHtml(url, initials, status = null, size = 42) {
        const img = url
            ? `<img src="${esc(url)}" loading="lazy" class="rounded-circle object-fit-cover border" style="width:${size}px;height:${size}px;">`
            : `<div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center fw-bold" style="width:${size}px;height:${size}px;font-size:${Math.round(size * 0.36)}px;">${esc(initials)}</div>`;
        const dot = status ? `<span class="presence-dot presence-${esc(status)}"></span>` : '';
        return `<div class="position-relative flex-shrink-0" style="width:${size}px;height:${size}px;">${img}${dot}</div>`;
    }

    function loadState() {
        const qs = new URLSearchParams({ tab: state.tab, search: state.search });
        return api(`${URLS.state}?${qs.toString()}`).then(data => {
            state.conversations = data.conversations || [];
            state.contacts = data.contacts || [];
            state.starredMessages = data.starred_messages || [];
            document.getElementById('contactsCountBadge').textContent = state.contacts.length;
            renderLeftList();
            if (window.refreshGlobalUnreadBadges) window.refreshGlobalUnreadBadges();
        }).catch(() => {});
    }

    function renderLeftList() {
        if (state.tab === 'favorites' && state.viewMode === 'chats') {
            let html = '';
            if (state.conversations.length) {
                html += `<div class="px-3 py-1 bg-light text-muted small fw-bold border-bottom">Konversa Favoritu</div>`;
                html += state.conversations.map(renderConversationItem).join('');
            }
            if (state.starredMessages.length) {
                html += `<div class="px-3 py-1 bg-light text-muted small fw-bold border-bottom">Mensajen Favoritu</div>`;
                html += state.starredMessages.map(sm => `
                    <div class="chat-list-item" onclick="window.__openConv(${sm.conversation_id})">
                        <div class="d-flex justify-content-between small">
                            <strong><i class="bi bi-star-fill text-warning me-1"></i>${esc(sm.conversation_title)}</strong>
                            <span class="text-muted">${esc(sm.created_at)}</span>
                        </div>
                        <div class="small text-muted text-truncate">${esc(sm.sender_name)}: ${esc(sm.body)}</div>
                    </div>
                `).join('');
            }
            leftList.innerHTML = html || `<div class="p-4 text-center text-muted small">Seidauk iha mensajen ka konversa favoritu.</div>`;
            return;
        }

        if (state.viewMode === 'contacts') {
            if (!state.contacts.length) {
                leftList.innerHTML = `<div class="p-4 text-center text-muted small">La hetan kontaktu funsionáriu.</div>`;
                return;
            }
            leftList.innerHTML = state.contacts.map(c => `
                <div class="chat-list-item d-flex align-items-center gap-2" onclick="window.__openDirect(${c.id})">
                    ${avatarHtml(c.avatar_url, c.initials, c.status, 42)}
                    <div class="min-w-0 flex-grow-1">
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="fw-semibold text-truncate">${esc(c.name)}</span>
                            <span class="badge bg-light text-dark border" style="font-size:0.68rem;">${esc(c.status)}</span>
                        </div>
                        <div class="small text-truncate" style="color:var(--chat-muted);font-size:0.76rem;">
                            ${esc(c.position)} &bull; ${esc(c.direction)}
                        </div>
                        ${c.last_seen && c.status === 'offline' ? `<div style="font-size:0.69rem;color:var(--chat-muted);">Ikus: ${esc(c.last_seen)}</div>` : ''}
                    </div>
                </div>
            `).join('');
            return;
        }

        if (!state.conversations.length) {
            leftList.innerHTML = `<div class="p-4 text-center text-muted small">Laiha konversa iha separadór ida-ne'e.<br><span class="text-primary" style="cursor:pointer;" onclick="document.getElementById('showContactsListBtn').click()">Loke Kontaktu Funsionáriu</span></div>`;
            return;
        }

        leftList.innerHTML = state.conversations.map(renderConversationItem).join('');
    }

    function renderConversationItem(c) {
        const activeCls = Number(state.activeConvId) === Number(c.id) ? 'active' : '';
        return `
            <div class="chat-list-item d-flex align-items-center gap-2 ${activeCls}" onclick="window.__openConv(${c.id})">
                ${avatarHtml(c.avatar_url, c.initials, c.type === 'direct' ? c.presence : null, 44)}
                <div class="min-w-0 flex-grow-1">
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="fw-semibold text-truncate">
                            ${c.is_favorite ? '<i class="bi bi-star-fill text-warning me-1"></i>' : ''}
                            ${esc(c.title)}
                        </span>
                        <small style="color:var(--chat-muted);font-size:0.72rem;">${esc(c.last_message_time || '')}</small>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mt-1">
                        <small class="text-truncate" style="color:var(--chat-muted);font-size:0.78rem;">
                            ${c.last_sender_name ? `<strong>${esc(c.last_sender_name)}:</strong> ` : ''}${esc(c.last_message_snippet)}
                        </small>
                        <div class="d-flex align-items-center gap-1 flex-shrink-0 ms-1">
                            ${c.is_muted ? '<i class="bi bi-bell-slash text-muted" style="font-size:0.75rem;"></i>' : ''}
                            ${c.unread_count > 0 ? `<span class="badge rounded-pill bg-success">${c.unread_count}</span>` : ''}
                        </div>
                    </div>
                </div>
            </div>
        `;
    }

    function openConversation(convId) {
        state.activeConvId = convId;
        state.messages = [];
        state.oldestId = null;
        state.newestId = null;
        state.replyTo = null;
        state.editingMessage = null;
        updateComposerContext();
        shell.classList.add('chat-open');
        emptyChatState.classList.add('d-none');
        activeChatWrapper.classList.remove('d-none');
        activeChatWrapper.classList.add('d-flex');
        renderLeftList();

        return fetchMessages(false).then(() => {
            scrollToBottom();
            loadState();
        });
    }

    function fetchMessages(incremental = false, beforeId = null) {
        if (!state.activeConvId) return Promise.resolve();
        const params = new URLSearchParams();
        if (incremental && state.newestId) params.set('after_id', state.newestId);
        if (beforeId) params.set('before_id', beforeId);

        const url = URLS.messages.replace('__ID__', state.activeConvId) + (params.toString() ? `?${params.toString()}` : '');
        return api(url).then(data => {
            state.activeHeader = data.conversation;
            renderChatHeader(data.conversation, data.typing_names || []);

            const incoming = data.messages || [];
            if (beforeId) {
                const prevHeight = messagesArea.scrollHeight;
                state.messages = [...incoming, ...state.messages];
                state.hasMore = !!data.has_more;
                renderMessages();
                messagesArea.scrollTop = messagesArea.scrollHeight - prevHeight;
            } else if (incremental) {
                const wasAtBottom = messagesArea.scrollHeight - messagesArea.scrollTop - messagesArea.clientHeight < 90;
                const updated = data.updated_messages || [];
                updated.forEach(um => {
                    const idx = state.messages.findIndex(x => x.id === um.id);
                    if (idx !== -1) state.messages[idx] = um;
                });
                const existingIds = new Set(state.messages.map(x => x.id));
                const fresh = incoming.filter(m => !existingIds.has(m.id));
                if (fresh.length || updated.length) {
                    state.messages.push(...fresh);
                    renderMessages();
                    if (wasAtBottom && fresh.length) scrollToBottom();
                }
            } else {
                state.messages = incoming;
                state.hasMore = !!data.has_more;
                renderMessages();
            }

            if (state.messages.length) {
                state.oldestId = state.messages[0].id;
                state.newestId = state.messages[state.messages.length - 1].id;
            }
            document.getElementById('loadMoreWrap').classList.toggle('d-none', !state.hasMore);
        }).catch(err => {
            if (!incremental) showError(err.message);
        });
    }

    function renderChatHeader(h, typingNames) {
        document.getElementById('chatHeaderAvatar').innerHTML = avatarHtml(h.avatar_url, h.initials, h.type === 'direct' ? h.presence : null, 40);
        document.getElementById('chatHeaderTitle').textContent = h.title;

        let sub = '';
        if (typingNames.length) {
            sub = `<span class="text-success fw-semibold">${esc(typingNames.join(', '))} hakerek hela...</span>`;
        } else if (h.type === 'group') {
            sub = esc(`${h.members.length} membru`);
        } else {
            const statusLabel = h.presence === 'online' ? 'Online' : (h.presence === 'busy' ? 'Busy' : (h.presence === 'away' ? 'Away' : 'Offline'));
            sub = esc(statusLabel) + (h.last_seen && h.presence !== 'online' ? ` • Ikus: ${esc(h.last_seen)}` : '') + (h.other_position ? ` • ${esc(h.other_position)}` : '');
        }
        document.getElementById('chatHeaderSubtitle').innerHTML = sub;

        document.getElementById('btnFavConv').innerHTML = `<i class="bi bi-star${h.is_favorite ? '-fill' : ''}"></i>`;
        document.getElementById('btnMuteConv').classList.toggle('active', h.is_muted);
        document.getElementById('btnArchiveConv').classList.toggle('active', h.is_archived);
        document.getElementById('btnGroupInfo').classList.toggle('d-none', h.type !== 'group');
    }

    function renderMessages() {
        let html = '';
        let lastDate = null;

        state.messages.forEach(m => {
            if (m.date !== lastDate) {
                lastDate = m.date;
                html += `<div class="text-center my-2"><span class="badge bg-secondary bg-opacity-25 text-dark fw-normal">${esc(m.date)}</span></div>`;
            }

            if (m.type === 'system') {
                html += `<div class="text-center my-2"><span class="badge bg-info-subtle text-info-emphasis border">${esc(m.body)}</span></div>`;
                return;
            }

            const cls = m.is_mine ? 'mine' : '';
            const cardCls = m.is_mine ? 'outgoing' : 'incoming';

            let tickHtml = '';
            if (m.is_mine && !m.is_deleted) {
                if (m.read_status === 'read') {
                    tickHtml = '<i class="bi bi-check2-all text-primary ms-1" title="Lee ona"></i>';
                } else if (m.read_status === 'delivered') {
                    tickHtml = '<i class="bi bi-check2-all text-muted ms-1" title="To\'o ona"></i>';
                } else {
                    tickHtml = '<i class="bi bi-check2 text-muted ms-1" title="Haruka ona"></i>';
                }
            }

            let attachmentsHtml = '';
            if (m.attachments && m.attachments.length) {
                attachmentsHtml = m.attachments.map(a => {
                    if (a.is_image) {
                        return `
                            <div class="mb-2">
                                <img src="${esc(a.preview_url)}" loading="lazy" alt="${esc(a.name)}"
                                     class="img-fluid rounded border" style="max-height:220px;cursor:pointer;"
                                     onclick="window.__previewFile('${esc(a.preview_url)}','${esc(a.download_url)}','${esc(a.name)}',true)">
                                <div class="d-flex justify-content-between align-items-center mt-1" style="font-size:0.72rem;color:var(--chat-muted);">
                                    <span class="text-truncate me-2">${esc(a.name)} (${esc(a.size_human)})</span>
                                    <a href="${esc(a.download_url)}" class="text-decoration-none"><i class="bi bi-download"></i></a>
                                </div>
                            </div>
                        `;
                    }
                    return `
                        <div class="p-2 mb-1 rounded border bg-white bg-opacity-75 text-dark d-flex align-items-center justify-content-between gap-2">
                            <div class="min-w-0">
                                <div class="fw-semibold small text-truncate"><span class="badge bg-secondary me-1">${esc(a.extension)}</span>${esc(a.name)}</div>
                                <div style="font-size:0.7rem;" class="text-muted">${esc(a.size_human)} &bull; ${esc(a.uploaded_at)} &bull; ${esc(a.sender_name)}</div>
                            </div>
                            <div class="d-flex gap-1 flex-shrink-0">
                                ${a.is_pdf ? `<button type="button" class="btn btn-sm btn-outline-primary py-0 px-2" onclick="window.__previewFile('${esc(a.preview_url)}','${esc(a.download_url)}','${esc(a.name)}',false)" title="Preview PDF"><i class="bi bi-eye"></i></button>` : ''}
                                <a href="${esc(a.download_url)}" class="btn btn-sm btn-outline-success py-0 px-2" title="Download"><i class="bi bi-download"></i></a>
                            </div>
                        </div>
                    `;
                }).join('');
            }

            const reactionsHtml = (m.reactions && m.reactions.length)
                ? `<div class="d-flex flex-wrap gap-1 mt-1">${m.reactions.map(r => `
                    <button type="button" class="btn btn-xs btn-sm py-0 px-1 border ${r.mine ? 'btn-primary' : 'btn-light'}" style="font-size:0.74rem;"
                            onclick="window.__reactMsg(${m.id}, '${esc(r.emoji)}')" title="${esc(r.users.join(', '))}">
                        ${esc(r.emoji)} ${r.count}
                    </button>`).join('')}</div>`
                : '';

            html += `
                <div class="bubble-row ${cls}" data-msg-id="${m.id}">
                    <div class="bubble-card ${cardCls}">
                        ${!m.is_mine && state.activeHeader?.type === 'group' ? `<div class="fw-bold small text-primary mb-1" style="font-size:0.75rem;">${esc(m.sender_name)}</div>` : ''}
                        ${m.is_forwarded ? `<div class="fst-italic mb-1" style="font-size:0.72rem;color:var(--chat-muted);"><i class="bi bi-forward-fill me-1"></i>Forward ona</div>` : ''}
                        ${m.reply_to ? `<div class="bubble-reply"><strong>${esc(m.reply_to.sender_name)}</strong><div class="text-truncate">${esc(m.reply_to.body)}</div></div>` : ''}
                        ${attachmentsHtml}
                        ${m.is_deleted
                            ? `<div class="fst-italic small text-muted"><i class="bi bi-slash-circle me-1"></i>Mensajen ida-ne'e apaga ona.</div>`
                            : (m.body ? `<div style="white-space:pre-wrap;">${esc(m.body)}</div>` : '')
                        }
                        ${reactionsHtml}
                        <div class="d-flex align-items-center justify-content-between gap-2 mt-1">
                            <div class="bubble-actions d-flex align-items-center gap-1">
                                ${!m.is_deleted ? `
                                    <button type="button" class="btn btn-sm p-0 border-0 text-muted" title="Responde (Reply)" onclick="window.__replyMsg(${m.id})"><i class="bi bi-reply"></i></button>
                                    <button type="button" class="btn btn-sm p-0 border-0 text-muted" title="Forward" onclick="window.__openForward(${m.id})"><i class="bi bi-forward"></i></button>
                                    <button type="button" class="btn btn-sm p-0 border-0 text-muted" title="Kopia" onclick="window.__copyMsg(${m.id})"><i class="bi bi-clipboard"></i></button>
                                    <button type="button" class="btn btn-sm p-0 border-0 ${m.is_starred ? 'text-warning' : 'text-muted'}" title="Favoritu" onclick="window.__starMsg(${m.id})"><i class="bi bi-star${m.is_starred ? '-fill' : ''}"></i></button>
                                    <button type="button" class="btn btn-sm p-0 border-0 text-muted" title="Reasaun" onclick="window.__reactMsg(${m.id}, '👍')">👍</button>
                                    ${m.can_edit ? `<button type="button" class="btn btn-sm p-0 border-0 text-muted" title="Edita" onclick="window.__editMsg(${m.id})"><i class="bi bi-pencil"></i></button>` : ''}
                                ` : ''}
                                ${m.can_delete ? `<button type="button" class="btn btn-sm p-0 border-0 text-danger" title="Apaga" onclick="window.__deleteMsg(${m.id})"><i class="bi bi-trash"></i></button>` : ''}
                            </div>
                            <div class="ms-auto text-nowrap" style="font-size:0.68rem;color:var(--chat-muted);">
                                ${m.is_edited ? '<span class="me-1">(edita ona)</span>' : ''}
                                ${esc(m.time)}${tickHtml}
                            </div>
                        </div>
                    </div>
                </div>
            `;
        });

        messagesList.innerHTML = html || `<div class="text-center text-muted small py-5">Seidauk iha mensajen iha konversa ida-ne'e. Hakerek mensajen dahuluk!</div>`;
    }

    function scrollToBottom() {
        messagesArea.scrollTop = messagesArea.scrollHeight;
    }

    function updateComposerContext() {
        const bar = document.getElementById('composerContextBar');
        const title = document.getElementById('composerContextTitle');
        const text = document.getElementById('composerContextText');

        if (state.editingMessage) {
            bar.classList.remove('d-none');
            title.textContent = 'Edita mensajen';
            text.textContent = state.editingMessage.body || '';
        } else if (state.replyTo) {
            bar.classList.remove('d-none');
            title.textContent = `Responde ba ${state.replyTo.sender_name}`;
            text.textContent = state.replyTo.body || '[Arkivu]';
        } else {
            bar.classList.add('d-none');
        }
    }

    function renderPendingFiles() {
        const bar = document.getElementById('pendingFilesBar');
        if (!state.pendingFiles.length) {
            bar.classList.add('d-none');
            bar.innerHTML = '';
            return;
        }
        bar.classList.remove('d-none');
        bar.innerHTML = state.pendingFiles.map((f, idx) => `
            <span class="badge bg-primary-subtle text-primary border d-inline-flex align-items-center gap-1 py-1 px-2">
                <i class="bi bi-paperclip"></i>${esc(f.name)} (${(f.size / 1048576).toFixed(2)} MB)
                <button type="button" class="btn-close" style="font-size:0.6rem;" onclick="window.__removePendingFile(${idx})"></button>
            </span>
        `).join('');
    }

    function addPendingFiles(fileList) {
        const maxBytes = MAX_FILE_MB * 1024 * 1024;
        for (const f of fileList) {
            if (f.size > maxBytes) {
                showError(`Arkivu '${f.name}' liu ona limite másimu ${MAX_FILE_MB} MB.`);
                continue;
            }
            state.pendingFiles.push(f);
        }
        renderPendingFiles();
    }

    function sendOrEditMessage() {
        if (!state.activeConvId) return;
        const body = messageInput.value.trim();

        if (state.editingMessage) {
            if (!body) return;
            api(URLS.editMsg.replace('__ID__', state.editingMessage.id), {
                method: 'PUT',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ body }),
            }).then(() => {
                state.editingMessage = null;
                messageInput.value = '';
                updateComposerContext();
                fetchMessages(true);
            }).catch(err => showError(err.message));
            return;
        }

        if (!body && !state.pendingFiles.length) return;

        const formData = new FormData();
        if (body) formData.append('body', body);
        if (state.replyTo) formData.append('reply_to_id', state.replyTo.id);
        state.pendingFiles.forEach(f => formData.append('attachments[]', f));

        const xhr = new XMLHttpRequest();
        xhr.open('POST', URLS.send.replace('__ID__', state.activeConvId), true);
        xhr.setRequestHeader('X-CSRF-TOKEN', CSRF);
        xhr.setRequestHeader('Accept', 'application/json');
        xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');

        const statusBar = document.getElementById('uploadStatusBar');
        const pBar = document.getElementById('uploadProgressBar');
        const pPct = document.getElementById('uploadProgressPct');

        if (state.pendingFiles.length) {
            statusBar.classList.remove('d-none');
            pBar.style.width = '0%';
            pPct.textContent = '0%';
        }

        xhr.upload.onprogress = function (e) {
            if (e.lengthComputable && state.pendingFiles.length) {
                const pct = Math.round((e.loaded / e.total) * 100);
                pBar.style.width = pct + '%';
                pPct.textContent = pct + '%';
            }
        };

        xhr.onload = function () {
            statusBar.classList.add('d-none');
            if (xhr.status >= 200 && xhr.status < 300) {
                messageInput.value = '';
                state.replyTo = null;
                state.pendingFiles = [];
                renderPendingFiles();
                updateComposerContext();
                fetchMessages(true).then(() => {
                    scrollToBottom();
                    loadState();
                });
            } else {
                try {
                    const errData = JSON.parse(xhr.responseText);
                    showError(errData.message || Object.values(errData.errors || {})[0]?.[0] || 'Falla bainhira haruka mensajen.');
                } catch {
                    showError('Falla bainhira upload arkivu.');
                }
            }
        };

        xhr.onerror = function () {
            statusBar.classList.add('d-none');
            showError('Ligasaun rede falla bainhira haruka mensajen.');
        };

        xhr.send(formData);
    }

    // Event Bindings
    document.querySelectorAll('.msg-tab-btn').forEach(btn => {
        btn.addEventListener('click', function () {
            document.querySelectorAll('.msg-tab-btn').forEach(b => b.classList.remove('active'));
            this.classList.add('active');
            state.tab = this.dataset.tab;
            state.viewMode = 'chats';
            document.getElementById('showChatsListBtn').classList.add('active');
            document.getElementById('showContactsListBtn').classList.remove('active');
            loadState();
        });
    });

    document.getElementById('showChatsListBtn').addEventListener('click', function () {
        state.viewMode = 'chats';
        this.classList.add('active');
        document.getElementById('showContactsListBtn').classList.remove('active');
        renderLeftList();
    });

    document.getElementById('showContactsListBtn').addEventListener('click', function () {
        state.viewMode = 'contacts';
        this.classList.add('active');
        document.getElementById('showChatsListBtn').classList.remove('active');
        renderLeftList();
    });

    let searchTimer = null;
    document.getElementById('msgSearchInput').addEventListener('input', function () {
        clearTimeout(searchTimer);
        state.search = this.value.trim();
        searchTimer = setTimeout(loadState, 260);
    });

    document.getElementById('toggleDarkBtn').addEventListener('click', function () {
        shell.classList.toggle('dark-mode');
        localStorage.setItem('mi_msg_dark', shell.classList.contains('dark-mode') ? '1' : '0');
    });

    document.getElementById('mobileBackBtn').addEventListener('click', () => shell.classList.remove('chat-open'));
    document.getElementById('loadMoreBtn').addEventListener('click', () => state.oldestId && fetchMessages(false, state.oldestId));
    document.getElementById('sendMsgBtn').addEventListener('click', sendOrEditMessage);
    document.getElementById('clearComposerContextBtn').addEventListener('click', () => {
        state.replyTo = null;
        state.editingMessage = null;
        updateComposerContext();
    });

    messageInput.addEventListener('keydown', function (e) {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            sendOrEditMessage();
        }
    });

    messageInput.addEventListener('input', function () {
        if (!state.activeConvId) return;
        const now = Date.now();
        if (now - state.lastTypingSentAt > 2500) {
            state.lastTypingSentAt = now;
            api(URLS.typing.replace('__ID__', state.activeConvId), {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ typing: true }),
            }).catch(() => {});
        }
    });

    document.getElementById('btnAttachAny').addEventListener('click', () => document.getElementById('fileInputAny').click());
    document.getElementById('btnAttachDoc').addEventListener('click', () => document.getElementById('fileInputDocs').click());
    document.getElementById('btnAttachImg').addEventListener('click', () => document.getElementById('fileInputImages').click());
    ['fileInputAny', 'fileInputDocs', 'fileInputImages'].forEach(id => {
        document.getElementById(id).addEventListener('change', function () {
            addPendingFiles(this.files);
            this.value = '';
        });
    });

    document.getElementById('myStatusSelect').addEventListener('change', function () {
        const dot = document.getElementById('myPresenceDot');
        dot.className = `presence-dot presence-${this.value}`;
        api(URLS.presence, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ status: this.value }),
        }).catch(() => {});
    });

    document.getElementById('toggleLastSeenBtn').addEventListener('click', function () {
        state.showLastSeen = !state.showLastSeen;
        document.getElementById('lastSeenIcon').className = state.showLastSeen ? 'bi bi-eye' : 'bi bi-eye-slash';
        api(URLS.presence, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                status: document.getElementById('myStatusSelect').value,
                show_last_seen: state.showLastSeen,
            }),
        }).catch(() => {});
    });

    document.getElementById('btnMuteConv').addEventListener('click', () => {
        if (!state.activeConvId) return;
        api(URLS.mute.replace('__ID__', state.activeConvId), { method: 'POST' }).then(() => {
            fetchMessages(true);
            loadState();
        });
    });

    document.getElementById('btnArchiveConv').addEventListener('click', () => {
        if (!state.activeConvId) return;
        api(URLS.archive.replace('__ID__', state.activeConvId), { method: 'POST' }).then(() => {
            fetchMessages(true);
            loadState();
        });
    });

    document.getElementById('btnFavConv').addEventListener('click', () => {
        if (!state.activeConvId) return;
        api(URLS.favorite.replace('__ID__', state.activeConvId), { method: 'POST' }).then(() => {
            fetchMessages(true);
            loadState();
        });
    });

    // Create Group
    document.getElementById('selectAllGroupMembersBtn').addEventListener('click', function () {
        const cbs = document.querySelectorAll('.new-group-member-cb');
        const allChecked = Array.from(cbs).every(cb => cb.checked);
        cbs.forEach(cb => cb.checked = !allChecked);
    });

    document.getElementById('newGroupForm').addEventListener('submit', function (e) {
        e.preventDefault();
        const fd = new FormData(this);
        api(URLS.createGroup, { method: 'POST', body: fd }).then(res => {
            bootstrap.Modal.getInstance(document.getElementById('newGroupModal')).hide();
            this.reset();
            state.tab = 'inbox';
            state.viewMode = 'chats';
            openConversation(res.conversation_id);
        }).catch(err => alert(err.message));
    });

    // Group Info Modal
    document.getElementById('groupInfoModal').addEventListener('show.bs.modal', function () {
        const h = state.activeHeader;
        if (!h || h.type !== 'group') return;

        document.getElementById('groupMembersCount').textContent = h.members.length;
        const editSec = document.getElementById('groupAdminEditSection');
        editSec.classList.toggle('d-none', !h.is_group_admin);

        if (h.is_group_admin) {
            document.getElementById('editGroupName').value = h.title;
            document.getElementById('editGroupDesc').value = h.description || '';
            const memberIds = new Set(h.members.map(m => Number(m.id)));
            const nonMembers = state.contacts.filter(c => !memberIds.has(Number(c.id)));
            document.getElementById('addMemberSelect').innerHTML = nonMembers.map(c =>
                `<option value="${c.id}">${esc(c.name)} (${esc(c.position)})</option>`
            ).join('');
        }

        document.getElementById('groupMembersList').innerHTML = h.members.map(m => `
            <div class="list-group-item d-flex align-items-center justify-content-between">
                <div class="d-flex align-items-center gap-2">
                    ${avatarHtml(m.avatar_url, m.initials, m.presence, 34)}
                    <div>
                        <div class="fw-semibold">${esc(m.name)} ${m.role === 'admin' ? '<span class="badge bg-warning-subtle text-warning-emphasis border">Admin Grupu</span>' : ''}</div>
                        <div class="text-muted" style="font-size:0.74rem;">${esc(m.position)} ${m.direction ? '• ' + esc(m.direction) : ''}</div>
                    </div>
                </div>
                ${(h.is_group_admin && Number(m.id) !== CURRENT_USER_ID) || Number(m.id) === CURRENT_USER_ID
                    ? `<button type="button" class="btn btn-sm btn-outline-danger py-0 px-2" onclick="window.__removeMember(${m.id})">${Number(m.id) === CURRENT_USER_ID ? 'Sai' : 'Hasai'}</button>`
                    : ''}
            </div>
        `).join('');
    });

    document.getElementById('editGroupForm').addEventListener('submit', function (e) {
        e.preventDefault();
        if (!state.activeConvId) return;
        api(URLS.updateGroup.replace('__ID__', state.activeConvId), {
            method: 'POST',
            body: new FormData(this),
        }).then(() => {
            fetchMessages(true);
            loadState();
            bootstrap.Modal.getInstance(document.getElementById('groupInfoModal')).hide();
        }).catch(err => alert(err.message));
    });

    document.getElementById('addGroupMembersForm').addEventListener('submit', function (e) {
        e.preventDefault();
        const selected = Array.from(document.getElementById('addMemberSelect').selectedOptions).map(o => Number(o.value));
        if (!selected.length || !state.activeConvId) return;
        api(URLS.addMembers.replace('__ID__', state.activeConvId), {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ user_ids: selected }),
        }).then(() => {
            fetchMessages(true);
            loadState();
            bootstrap.Modal.getInstance(document.getElementById('groupInfoModal')).hide();
        }).catch(err => alert(err.message));
    });

    // Global Window Handlers
    window.__openConv = openConversation;
    window.__openDirect = function (userId) {
        api(URLS.direct, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ user_id: userId }),
        }).then(res => {
            state.viewMode = 'chats';
            document.getElementById('showChatsListBtn').classList.add('active');
            document.getElementById('showContactsListBtn').classList.remove('active');
            openConversation(res.conversation_id);
        }).catch(err => showError(err.message));
    };

    window.__replyMsg = function (msgId) {
        const m = state.messages.find(x => x.id === msgId);
        if (!m) return;
        state.editingMessage = null;
        state.replyTo = m;
        updateComposerContext();
        messageInput.focus();
    };

    window.__editMsg = function (msgId) {
        const m = state.messages.find(x => x.id === msgId);
        if (!m) return;
        state.replyTo = null;
        state.editingMessage = m;
        messageInput.value = m.body || '';
        updateComposerContext();
        messageInput.focus();
    };

    window.__deleteMsg = function (msgId) {
        if (!confirm('Apaga mensajen ida-ne\'e?')) return;
        api(URLS.deleteMsg.replace('__ID__', msgId), { method: 'DELETE' }).then(() => fetchMessages(true)).catch(err => showError(err.message));
    };

    window.__copyMsg = function (msgId) {
        const m = state.messages.find(x => x.id === msgId);
        if (!m || !m.body) return;
        navigator.clipboard?.writeText(m.body).catch(() => {});
    };

    window.__starMsg = function (msgId) {
        api(URLS.starMsg.replace('__ID__', msgId), { method: 'POST' }).then(() => {
            const m = state.messages.find(x => x.id === msgId);
            if (m) m.is_starred = !m.is_starred;
            renderMessages();
        });
    };

    window.__reactMsg = function (msgId, emoji) {
        api(URLS.reactMsg.replace('__ID__', msgId), {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ emoji }),
        }).then(() => fetchMessages(true));
    };

    window.__openForward = function (msgId) {
        state.forwardMessageId = msgId;
        const list = document.getElementById('forwardTargetList');
        list.innerHTML = state.conversations.map(c => `
            <button type="button" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center"
                    onclick="window.__doForward(${c.id})">
                <span>${esc(c.title)}</span>
                <span class="badge bg-primary">Haruka</span>
            </button>
        `).join('') || '<div class="text-muted small p-2">Laiha konversa seluk atu forward.</div>';
        new bootstrap.Modal(document.getElementById('forwardModal')).show();
    };

    window.__doForward = function (targetConvId) {
        api(URLS.forward.replace('__ID__', state.forwardMessageId), {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ target_conversation_id: targetConvId }),
        }).then(() => {
            bootstrap.Modal.getInstance(document.getElementById('forwardModal')).hide();
            openConversation(targetConvId);
        }).catch(err => alert(err.message));
    };

    window.__removePendingFile = function (idx) {
        state.pendingFiles.splice(idx, 1);
        renderPendingFiles();
    };

    window.__removeMember = function (userId) {
        if (!state.activeConvId || !confirm('Konfirma hasai membru ida-ne\'e?')) return;
        api(URLS.removeMember.replace('__CID__', state.activeConvId).replace('__UID__', userId), {
            method: 'DELETE',
        }).then(() => {
            bootstrap.Modal.getInstance(document.getElementById('groupInfoModal')).hide();
            if (userId === CURRENT_USER_ID) {
                state.activeConvId = null;
                activeChatWrapper.classList.add('d-none');
                emptyChatState.classList.remove('d-none');
                loadState();
            } else {
                fetchMessages(true);
            }
        }).catch(err => alert(err.message));
    };

    window.__previewFile = function (previewUrl, downloadUrl, name, isImage) {
        document.getElementById('previewModalTitle').textContent = name;
        document.getElementById('previewDownloadLink').href = downloadUrl;
        const body = document.getElementById('previewModalBody');
        body.innerHTML = isImage
            ? `<img src="${esc(previewUrl)}" class="img-fluid rounded" style="max-height:75vh;">`
            : `<iframe src="${esc(previewUrl)}" style="width:100%;height:75vh;border:0;background:#fff;"></iframe>`;
        new bootstrap.Modal(document.getElementById('attachmentPreviewModal')).show();
    };

    // Initial boot & live polling
    loadState().then(() => {
        if (state.activeConvId) openConversation(state.activeConvId);
    });

    setInterval(() => {
        loadState();
        if (state.activeConvId) fetchMessages(true);
    }, 3000);
})();
</script>
@endpush
