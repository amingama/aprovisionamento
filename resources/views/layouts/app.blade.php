<!DOCTYPE html>
<html lang="tet">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Sistema Aprovizionamentu') - Ministériu Interiór</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --mi-navy: #0f2942;
            --mi-navy-dark: #091b2d;
            --mi-accent: #1d4ed8;
            --mi-gold: #d97706;
            --mi-bg: #f4f7fb;
            --sidebar-width: 275px;
        }
        body {
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            background-color: var(--mi-bg);
            color: #1e293b;
            font-size: 0.92rem;
        }
        .sidebar {
            width: var(--sidebar-width);
            background: linear-gradient(180deg, var(--mi-navy) 0%, var(--mi-navy-dark) 100%);
            color: #cbd5e1;
            height: 100vh;
            height: 100dvh;
            position: fixed;
            top: 0;
            left: 0;
            z-index: 1040;
            display: flex;
            flex-direction: column;
            overflow: hidden;
            transition: transform 0.25s ease-in-out;
        }
        .sidebar-brand {
            padding: 1.15rem 1.25rem;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            color: #fff;
            flex-shrink: 0;
        }
        .sidebar-nav {
            flex: 1 1 auto;
            min-height: 0;
            overflow-y: scroll;
            overscroll-behavior: contain;
            padding-bottom: 1.25rem;
            scrollbar-width: thin;
            scrollbar-color: rgba(148, 163, 184, 0.6) rgba(0, 0, 0, 0.25);
        }
        .sidebar-nav::-webkit-scrollbar {
            width: 7px;
        }
        .sidebar-nav::-webkit-scrollbar-track {
            background: rgba(0, 0, 0, 0.22);
        }
        .sidebar-nav::-webkit-scrollbar-thumb {
            background: rgba(148, 163, 184, 0.55);
            border-radius: 4px;
        }
        .sidebar-nav::-webkit-scrollbar-thumb:hover {
            background: rgba(203, 213, 225, 0.85);
        }
        .sidebar-nav .nav-link {
            color: #cbd5e1;
            padding: 0.58rem 1.15rem;
            font-size: 0.875rem;
            border-left: 3px solid transparent;
            display: flex;
            align-items: center;
            justify-content: space-between;
            transition: all 0.15s;
        }
        .sidebar-nav .nav-link:hover,
        .sidebar-nav .nav-link.active {
            color: #ffffff;
            background-color: rgba(255,255,255,0.08);
            border-left-color: #38bdf8;
        }
        .sidebar-submenu {
            background-color: rgba(0,0,0,0.18);
            padding-left: 1.5rem;
        }
        .sidebar-submenu .nav-link {
            font-size: 0.82rem;
            padding: 0.42rem 0.9rem;
            border-left: none;
        }
        .main-wrapper {
            margin-left: var(--sidebar-width);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        .topbar {
            background: #ffffff;
            border-bottom: 1px solid #e2e8f0;
            padding: 0.75rem 1.5rem;
            position: sticky;
            top: 0;
            z-index: 1030;
        }
        .content-body {
            padding: 1.5rem;
            flex: 1;
        }
        .card {
            border: 1px solid #e2e8f0;
            border-radius: 0.65rem;
            box-shadow: 0 1px 3px rgba(15, 41, 66, 0.04);
        }
        .card-header {
            background-color: #ffffff;
            border-bottom: 1px solid #e2e8f0;
            font-weight: 600;
            padding: 0.85rem 1.15rem;
        }
        .perf-swatch {
            display: inline-block;
            width: 24px;
            height: 24px;
            border-radius: 4px;
            border: 1px solid rgba(0,0,0,0.15);
            vertical-align: middle;
        }
        .perf-alert {
            animation: pulseAlert 1.5s infinite;
            box-shadow: 0 0 0 2px #fecaca;
        }
        @keyframes pulseAlert {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.55; }
        }
        @media (max-width: 991.98px) {
            .sidebar {
                transform: translateX(-100%);
            }
            .sidebar.show {
                transform: translateX(0);
            }
            .main-wrapper {
                margin-left: 0;
            }
        }
    </style>
    @stack('styles')
</head>
<body>
@php $u = auth()->user(); @endphp

<aside class="sidebar" id="mainSidebar">
    <div class="sidebar-brand">
        <div class="d-flex align-items-center justify-content-between gap-2">
            <a href="{{ route('dashboard') }}" class="d-flex align-items-center gap-3 text-decoration-none">
                <img src="{{ asset('images/logo_mi.png') }}"
                     alt="Logo Ministériu Interiór"
                     style="width:46px;height:46px;object-fit:contain;flex-shrink:0;filter:drop-shadow(0 2px 4px rgba(0,0,0,0.35));">
                <div>
                    <div class="fw-bold text-uppercase text-white" style="font-size:0.98rem;line-height:1.15;letter-spacing:0.02em;">
                        MINISTÉRIU<br>INTERIÓR
                    </div>
                    <div style="font-size:0.76rem;color:#94a3b8;margin-top:3px;line-height:1.2;">
                        Diresaun Nasional Aprovisionamentu
                    </div>
                </div>
            </a>
            <button class="btn btn-sm btn-outline-light d-lg-none" onclick="toggleSidebar()"><i class="bi bi-x-lg"></i></button>
        </div>
    </div>

    <nav class="sidebar-nav py-2">
        <ul class="nav flex-column">
            @if($u->hasPermission('dashboard', 'view'))
            <li class="nav-item">
                <a class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}">
                    <span><i class="bi bi-speedometer2 me-2"></i>1. Dashboard</span>
                </a>
            </li>
            @endif

            @if($u->hasPermission('aprovisionamento', 'view'))
            @php $aprovOpen = request()->routeIs('processes.*'); @endphp
            <li class="nav-item">
                <a class="nav-link {{ $aprovOpen ? 'active' : '' }}" data-bs-toggle="collapse" href="#menuAprov" role="button" aria-expanded="{{ $aprovOpen ? 'true' : 'false' }}">
                    <span><i class="bi bi-folder2-open me-2"></i>2. Aprovizionamentu</span>
                    <i class="bi bi-chevron-down small"></i>
                </a>
                <div class="collapse {{ $aprovOpen ? 'show' : '' }} sidebar-submenu" id="menuAprov">
                    <a class="nav-link {{ request()->routeIs('processes.index') ? 'active' : '' }}" href="{{ route('processes.index') }}">Lista Prosesu</a>
                    @if($u->hasPermission('aprovisionamento', 'create'))
                    <a class="nav-link {{ request()->routeIs('processes.create') ? 'active' : '' }}" href="{{ route('processes.create') }}">Prosesu Foun</a>
                    @endif
                    <a class="nav-link {{ request()->fullUrlIs('*estado/em-curso*') ? 'active' : '' }}" href="{{ route('processes.scope', 'em-curso') }}">Prosesu La'o Hela</a>
                    <a class="nav-link {{ request()->fullUrlIs('*estado/concluidos*') ? 'active' : '' }}" href="{{ route('processes.scope', 'concluidos') }}">Prosesu Konkluidu</a>
                    <a class="nav-link {{ request()->fullUrlIs('*estado/pendentes*') ? 'active' : '' }}" href="{{ route('processes.scope', 'pendentes') }}">Prosesu Pendente</a>
                    <a class="nav-link {{ request()->fullUrlIs('*estado/cancelados*') ? 'active' : '' }}" href="{{ route('processes.scope', 'cancelados') }}">Prosesu Kanseladu</a>
                </div>
            </li>
            @endif

            @if($u->hasPermission('orcamento', 'view'))
            @php $orcOpen = request()->routeIs('budget.*'); @endphp
            <li class="nav-item">
                <a class="nav-link {{ $orcOpen ? 'active' : '' }}" data-bs-toggle="collapse" href="#menuOrc" role="button" aria-expanded="{{ $orcOpen ? 'true' : 'false' }}">
                    <span><i class="bi bi-cash-coin me-2"></i>3. Orsamentu no Ezekusaun</span>
                    <i class="bi bi-chevron-down small"></i>
                </a>
                <div class="collapse {{ $orcOpen ? 'show' : '' }} sidebar-submenu" id="menuOrc">
                    <a class="nav-link" href="{{ route('budget.index', 'original') }}">Orsamentu Orijenál</a>
                    <a class="nav-link" href="{{ route('budget.index', 'alteracao') }}">Alterasaun Orsamentu</a>
                    <a class="nav-link" href="{{ route('budget.index', 'contrato') }}">Orsamentu Kontratu</a>
                    <a class="nav-link" href="{{ route('budget.index', 'gasta') }}">Gasta</a>
                    <a class="nav-link" href="{{ route('budget.index', 'selu-ona') }}">Selu Ona (Actual)</a>
                    <a class="nav-link" href="{{ route('budget.index', 'balanco') }}">Balansu</a>
                </div>
            </li>
            @endif

            @if($u->hasPermission('contratos', 'view'))
            @php $conOpen = request()->routeIs('contracts.*'); @endphp
            <li class="nav-item">
                <a class="nav-link {{ $conOpen ? 'active' : '' }}" data-bs-toggle="collapse" href="#menuCon" role="button" aria-expanded="{{ $conOpen ? 'true' : 'false' }}">
                    <span><i class="bi bi-file-earmark-text me-2"></i>4. Kontratu sira</span>
                    <i class="bi bi-chevron-down small"></i>
                </a>
                <div class="collapse {{ $conOpen ? 'show' : '' }} sidebar-submenu" id="menuCon">
                    <a class="nav-link" href="{{ route('contracts.index') }}">Dadus Kontratu</a>
                    <a class="nav-link" href="{{ route('contracts.index', 'inicio') }}">Data Hahú</a>
                    <a class="nav-link" href="{{ route('contracts.index', 'termino') }}">Data Remata</a>
                    <a class="nav-link" href="{{ route('contracts.index', 'contagem') }}">Kontajen Regresiva</a>
                    <a class="nav-link" href="{{ route('contracts.index', 'alteracao') }}">Alterasaun Data</a>
                </div>
            </li>
            @endif

            @if($u->hasPermission('adiantamento', 'view'))
            @php $advOpen = request()->routeIs('advances.*'); @endphp
            <li class="nav-item">
                <a class="nav-link {{ $advOpen ? 'active' : '' }}" data-bs-toggle="collapse" href="#menuAdv" role="button" aria-expanded="{{ $advOpen ? 'true' : 'false' }}">
                    <span><i class="bi bi-wallet2 me-2"></i>5. Adiantamentu</span>
                    <i class="bi bi-chevron-down small"></i>
                </a>
                <div class="collapse {{ $advOpen ? 'show' : '' }} sidebar-submenu" id="menuAdv">
                    <a class="nav-link" href="{{ route('advances.index', 'valor') }}">Valor Pedidu</a>
                    <a class="nav-link" href="{{ route('advances.index', 'data') }}">Data Pagamentu</a>
                    <a class="nav-link" href="{{ route('advances.index', 'percentagem') }}">Porsentajen Adiantamentu</a>
                </div>
            </li>
            @endif

            @if($u->hasPermission('retencao', 'view'))
            @php $retOpen = request()->routeIs('retentions.*'); @endphp
            <li class="nav-item">
                <a class="nav-link {{ $retOpen ? 'active' : '' }}" data-bs-toggle="collapse" href="#menuRet" role="button" aria-expanded="{{ $retOpen ? 'true' : 'false' }}">
                    <span><i class="bi bi-shield-lock me-2"></i>6. Retensaun</span>
                    <i class="bi bi-chevron-down small"></i>
                </a>
                <div class="collapse {{ $retOpen ? 'show' : '' }} sidebar-submenu" id="menuRet">
                    <a class="nav-link" href="{{ route('retentions.index', 'valor') }}">Valor Retensaun</a>
                    <a class="nav-link" href="{{ route('retentions.index', 'pagamento') }}">Pagamentu Retensaun</a>
                </div>
            </li>
            @endif

            @if($u->hasPermission('fornecedores', 'view'))
            <li class="nav-item">
                <a class="nav-link {{ request()->routeIs('companies.*') ? 'active' : '' }}" href="{{ route('companies.index') }}">
                    <span><i class="bi bi-building me-2"></i>7. Fornesedór (Vendor)</span>
                </a>
            </li>
            @endif

            @if($u->hasPermission('relatorios', 'view'))
            <li class="nav-item">
                <a class="nav-link {{ request()->routeIs('reports.*') ? 'active' : '' }}" href="{{ route('reports.index') }}">
                    <span><i class="bi bi-bar-chart-line me-2"></i>8. Relatóriu sira</span>
                </a>
            </li>
            @endif

            @if($u->hasPermission('master_data', 'view'))
            <li class="nav-item">
                <a class="nav-link {{ request()->routeIs('master_data.*') ? 'active' : '' }}" href="{{ route('master_data.index') }}">
                    <span><i class="bi bi-database-gear me-2"></i>9. Master Data</span>
                </a>
            </li>
            @endif

            @if($u->hasPermission('utilizadores', 'view'))
            <li class="nav-item">
                <a class="nav-link {{ request()->routeIs('users.*') ? 'active' : '' }}" href="{{ route('users.index') }}">
                    <span><i class="bi bi-people me-2"></i>10. Jestaun Uzuáriu sira</span>
                </a>
            </li>
            @endif

            @if($u->hasPermission('audit_trail', 'view'))
            <li class="nav-item">
                <a class="nav-link {{ request()->routeIs('audit.*') ? 'active' : '' }}" href="{{ route('audit.index') }}">
                    <span><i class="bi bi-clock-history me-2"></i>11. Audit Trail</span>
                </a>
            </li>
            @endif

            @if($u->hasPermission('configuracoes', 'view'))
            <li class="nav-item">
                <a class="nav-link {{ request()->routeIs('settings.*') ? 'active' : '' }}" href="{{ route('settings.index') }}">
                    <span><i class="bi bi-gear me-2"></i>12. Konfigurasaun</span>
                </a>
            </li>
            @endif

            @if($u->hasPermission('importacao', 'view'))
            <li class="nav-item">
                <a class="nav-link {{ request()->routeIs('import.*') ? 'active' : '' }}" href="{{ route('import.index') }}">
                    <span><i class="bi bi-file-earmark-spreadsheet me-2"></i>Importa Excel (INPUT_DATA)</span>
                </a>
            </li>
            @endif

            @if($u->hasPermission('mensajen', 'view'))
            <li class="nav-item">
                <a class="nav-link {{ request()->routeIs('messages.*') ? 'active' : '' }}" href="{{ route('messages.index') }}">
                    <span><i class="bi bi-chat-dots-fill me-2 text-info"></i>13. Mensajen Internu</span>
                    <span class="badge rounded-pill bg-danger d-none" id="sidebarUnreadBadge">0</span>
                </a>
            </li>
            @endif

            @if($u->hasPermission('papan_informasaun', 'view'))
            <li class="nav-item">
                <a class="nav-link {{ request()->routeIs('notices.*') ? 'active' : '' }}" href="{{ route('notices.index') }}">
                    <span><i class="bi bi-megaphone-fill me-2 text-warning"></i>14. Papan Informasaun</span>
                    <span class="badge rounded-pill bg-success d-none" id="sidebarNoticeUnreadBadge">0</span>
                </a>
            </li>
            @endif

            <li class="nav-item mt-2 pt-2 border-top border-white border-opacity-10">
                <a class="nav-link {{ request()->routeIs('profile.*') ? 'active' : '' }}" href="{{ route('profile.edit') }}">
                    <span><i class="bi bi-person-circle me-2"></i>Meu Perfíl &amp; Password</span>
                </a>
            </li>
        </ul>
    </nav>
</aside>

<div class="main-wrapper">
    <header class="topbar d-flex align-items-center justify-content-between">
        <div class="d-flex align-items-center gap-3">
            <button class="btn btn-sm btn-outline-secondary d-lg-none" onclick="toggleSidebar()">
                <i class="bi bi-list fs-5"></i>
            </button>
            <div>
                <h6 class="mb-0 fw-bold text-dark">@yield('page_title', 'Sistema Integradu Aprovizionamentu')</h6>
                <small class="text-muted d-none d-sm-inline">Diresaun-Jerál Finansa no Orsamentu / Diresaun Nasionál Aprovizionamentu</small>
            </div>
        </div>

        <div class="d-flex align-items-center gap-3">
            @if($u->hasPermission('papan_informasaun', 'view'))
            <div class="dropdown">
                <button class="btn btn-sm btn-outline-secondary position-relative" type="button" data-bs-toggle="dropdown" aria-expanded="false" title="Notifikasaun Papan Informasaun">
                    <i class="bi bi-megaphone-fill"></i>
                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-success d-none" id="topbarNoticeUnreadBadge">0</span>
                </button>
                <div class="dropdown-menu dropdown-menu-end shadow-sm p-0" style="width:310px;">
                    <div class="px-3 py-2 border-bottom bg-light d-flex justify-content-between align-items-center">
                        <span class="fw-bold small">Informasaun Foun</span>
                        <a href="{{ route('notices.index') }}" class="small text-decoration-none">Haree Hotu</a>
                    </div>
                    <div id="noticeNotifList" class="list-group list-group-flush small">
                        <div class="p-3 text-center text-muted">Laiha informasaun foun.</div>
                    </div>
                </div>
            </div>
            @endif

            @if($u->hasPermission('mensajen', 'view'))
            <div class="dropdown">
                <button class="btn btn-sm btn-outline-secondary position-relative" type="button" data-bs-toggle="dropdown" aria-expanded="false" title="Notifikasaun Mensajen Internu">
                    <i class="bi bi-bell-fill"></i>
                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger d-none" id="topbarUnreadBadge">0</span>
                </button>
                <div class="dropdown-menu dropdown-menu-end shadow-sm p-0" style="width:310px;">
                    <div class="px-3 py-2 border-bottom bg-light d-flex justify-content-between align-items-center">
                        <span class="fw-bold small">Mensajen Foun</span>
                        <a href="{{ route('messages.index') }}" class="small text-decoration-none">Loke Hotu</a>
                    </div>
                    <div id="msgNotifList" class="list-group list-group-flush small">
                        <div class="p-3 text-center text-muted">Laiha mensajen foun.</div>
                    </div>
                </div>
            </div>
            @endif

            <a href="{{ route('profile.edit') }}" class="d-flex align-items-center gap-2 text-decoration-none text-dark" title="Meu Perfíl &amp; Troka Password">
                @if($u->profilePhotoUrl())
                    <img src="{{ $u->profilePhotoUrl() }}?v={{ $u->updated_at?->timestamp }}"
                         alt="{{ $u->name }}"
                         class="rounded-circle object-fit-cover border shadow-sm"
                         style="width:38px;height:38px;">
                @else
                    <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center fw-bold shadow-sm"
                         style="width:38px;height:38px;font-size:0.85rem;">
                        {{ $u->initials() }}
                    </div>
                @endif
                <div class="text-end d-none d-md-block">
                    <div class="fw-semibold small">{{ $u->name }}</div>
                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle">{{ $u->role?->display_name ?? 'Uzuáriu' }}</span>
                </div>
            </a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn btn-sm btn-outline-danger" title="Sai husi Sistema">
                    <i class="bi bi-box-arrow-right me-1"></i>Sai
                </button>
            </form>
        </div>
    </header>

    <main class="content-body">
        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        @if($errors->any())
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i><strong>Atensaun:</strong>
                <ul class="mb-0 mt-1">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        @yield('content')
    </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    function toggleSidebar() {
        document.getElementById('mainSidebar').classList.toggle('show');
    }

    @if($u->hasPermission('mensajen', 'view'))
    (function () {
        const unreadUrl = "{{ route('messages.unread_summary') }}";
        const messagesUrl = "{{ route('messages.index') }}";
        let lastKnownUnread = null;

        function escapeHtmlGlobal(str) {
            const div = document.createElement('div');
            div.textContent = str ?? '';
            return div.innerHTML;
        }

        function refreshUnreadBadges() {
            fetch(unreadUrl, {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin'
            })
            .then(r => r.ok ? r.json() : null)
            .then(data => {
                if (!data) return;
                const count = data.unread_total || 0;
                const sb = document.getElementById('sidebarUnreadBadge');
                const tb = document.getElementById('topbarUnreadBadge');
                [sb, tb].forEach(el => {
                    if (!el) return;
                    if (count > 0) {
                        el.textContent = count > 99 ? '99+' : count;
                        el.classList.remove('d-none');
                    } else {
                        el.classList.add('d-none');
                    }
                });

                const list = document.getElementById('msgNotifList');
                if (list) {
                    if (!data.latest || data.latest.length === 0) {
                        list.innerHTML = '<div class="p-3 text-center text-muted">Laiha mensajen foun.</div>';
                    } else {
                        list.innerHTML = data.latest.map(item => `
                            <a href="${messagesUrl}?conversation=${item.conversation_id}" class="list-group-item list-group-item-action py-2">
                                <div class="d-flex justify-content-between">
                                    <strong class="text-truncate">${escapeHtmlGlobal(item.conversation_title)}</strong>
                                    <small class="text-muted">${escapeHtmlGlobal(item.created_at_human)}</small>
                                </div>
                                <div class="text-muted text-truncate small">${escapeHtmlGlobal(item.sender_name)}: ${escapeHtmlGlobal(item.snippet)}</div>
                            </a>
                        `).join('');
                    }
                }

                if (lastKnownUnread !== null && count > lastKnownUnread && data.latest && data.latest.length > 0 && !window.location.pathname.includes('/mensajen')) {
                    const top = data.latest[0];
                    showMessageToast(`${top.sender_name}`, top.snippet, `${messagesUrl}?conversation=${top.conversation_id}`);
                }
                lastKnownUnread = count;
            })
            .catch(() => {});
        }

        function showMessageToast(title, body, href) {
            let wrap = document.getElementById('globalMsgToastWrap');
            if (!wrap) {
                wrap = document.createElement('div');
                wrap.id = 'globalMsgToastWrap';
                wrap.className = 'toast-container position-fixed bottom-0 end-0 p-3';
                wrap.style.zIndex = '1090';
                document.body.appendChild(wrap);
            }
            const toastEl = document.createElement('div');
            toastEl.className = 'toast show border-0 shadow';
            toastEl.innerHTML = `
                <div class="toast-header bg-primary text-white">
                    <i class="bi bi-chat-dots-fill me-2"></i>
                    <strong class="me-auto">${escapeHtmlGlobal(title)}</strong>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="toast"></button>
                </div>
                <div class="toast-body small bg-white">
                    <div class="mb-2">${escapeHtmlGlobal(body)}</div>
                    <a href="${href}" class="btn btn-xs btn-sm btn-primary py-0 px-2">Haree</a>
                </div>
            `;
            wrap.appendChild(toastEl);
            setTimeout(() => toastEl.remove(), 7000);
        }

        window.refreshGlobalUnreadBadges = refreshUnreadBadges;
        refreshUnreadBadges();
        setInterval(refreshUnreadBadges, 12000);
    })();
    @endif

    @if($u->hasPermission('papan_informasaun', 'view'))
    (function () {
        const noticeUnreadUrl = "{{ route('notices.unread_summary') }}";

        function escNotice(str) {
            const d = document.createElement('div');
            d.textContent = str ?? '';
            return d.innerHTML;
        }

        function refreshNoticeBadges() {
            fetch(noticeUnreadUrl, {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin'
            })
            .then(r => r.ok ? r.json() : null)
            .then(data => {
                if (!data) return;
                const count = data.unread_total || 0;
                [document.getElementById('sidebarNoticeUnreadBadge'), document.getElementById('topbarNoticeUnreadBadge')].forEach(el => {
                    if (!el) return;
                    if (count > 0) {
                        el.textContent = count > 99 ? '99+' : count;
                        el.classList.remove('d-none');
                    } else {
                        el.classList.add('d-none');
                    }
                });

                const list = document.getElementById('noticeNotifList');
                if (list) {
                    if (!data.latest || data.latest.length === 0) {
                        list.innerHTML = '<div class="p-3 text-center text-muted">Laiha informasaun foun.</div>';
                    } else {
                        list.innerHTML = data.latest.map(n => `
                            <a href="${escNotice(n.url)}" class="list-group-item list-group-item-action py-2">
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="badge bg-primary-subtle text-primary border" style="font-size:0.65rem;">${escNotice(n.category)}</span>
                                    <small class="text-muted">${escNotice(n.publication_date || '')}</small>
                                </div>
                                <div class="fw-semibold text-truncate mt-1">${escNotice(n.title)}</div>
                            </a>
                        `).join('');
                    }
                }
            })
            .catch(() => {});
        }

        refreshNoticeBadges();
        setInterval(refreshNoticeBadges, 15000);
    })();
    @endif
</script>
@stack('scripts')
</body>
</html>
