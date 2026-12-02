@extends('layouts.app')

@section('title', 'Jestaun Uzuáriu no Permisaun')
@section('page_title', 'Jestaun Uzuáriu, Kna\'ar (Roles) no Permisaun')

@section('content')
<div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-people me-2 text-primary"></i>Uzuáriu Sistema nian</span>
        <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#newUserModal"><i class="bi bi-person-plus me-1"></i>Uzuáriu Foun</button>
    </div>
    <div class="table-responsive">
        <table class="table table-hover table-striped align-middle mb-0 small">
            <thead class="table-dark">
                <tr>
                    <th>Naran</th><th>Username</th><th>Email</th><th>Perfíl (Role)</th><th>Diresaun</th><th>Estadu</th><th>Login Ikus</th><th class="text-end">Asaun</th>
                </tr>
            </thead>
            <tbody>
            @foreach($users as $usr)
                <tr>
                    <td class="fw-semibold">
                        <div class="d-flex align-items-center gap-2">
                            @if($usr->profilePhotoUrl())
                                <img src="{{ $usr->profilePhotoUrl() }}?v={{ $usr->updated_at?->timestamp }}"
                                     alt="{{ $usr->name }}"
                                     class="rounded-circle object-fit-cover border"
                                     style="width:34px;height:34px;">
                            @else
                                <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center fw-bold flex-shrink-0"
                                     style="width:34px;height:34px;font-size:0.78rem;">
                                    {{ $usr->initials() }}
                                </div>
                            @endif
                            <span>{{ $usr->name }}</span>
                        </div>
                    </td>
                    <td>{{ $usr->username }}</td>
                    <td>{{ $usr->email }}</td>
                    <td><span class="badge bg-primary-subtle text-primary border">{{ $usr->role?->display_name }}</span></td>
                    <td>{{ $usr->direction?->name ?? 'Hotu' }}</td>
                    <td><span class="badge {{ $usr->is_active ? 'bg-success' : 'bg-secondary' }}">{{ $usr->is_active ? 'Ativu' : 'Inativu' }}</span></td>
                    <td>{{ $usr->last_login_at?->format('d/m/Y H:i') ?? 'Nunka' }}</td>
                    <td class="text-end text-nowrap">
                        <button class="btn btn-sm btn-outline-warning" data-bs-toggle="modal" data-bs-target="#editUser{{ $usr->id }}"><i class="bi bi-pencil"></i></button>
                        <form method="POST" action="{{ route('users.toggle', $usr) }}" class="d-inline">
                            @csrf
                            <button class="btn btn-sm btn-outline-{{ $usr->is_active ? 'danger' : 'success' }}" title="{{ $usr->is_active ? 'Dezativa' : 'Ativa' }}">
                                <i class="bi bi-power"></i>
                            </button>
                        </form>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    @if($users->hasPages())<div class="card-footer">{{ $users->links('pagination::bootstrap-5') }}</div>@endif
</div>

<!-- Matriz Permisaun -->
<div class="card">
    <div class="card-header"><i class="bi bi-shield-lock me-2 text-primary"></i>Matríz Permisaun tuir Módulu no Asaun</div>
    <div class="card-body">
        <ul class="nav nav-pills mb-3 small">
            @foreach($roles as $idx => $role)
                <li class="nav-item">
                    <button class="nav-link {{ $idx === 0 ? 'active' : '' }}" data-bs-toggle="pill" data-bs-target="#roleTab{{ $role->id }}">{{ $role->display_name }}</button>
                </li>
            @endforeach
        </ul>
        <div class="tab-content">
            @foreach($roles as $idx => $role)
            @php $rolePermIds = $role->permissions->pluck('id')->toArray(); @endphp
            <div class="tab-pane fade {{ $idx === 0 ? 'show active' : '' }}" id="roleTab{{ $role->id }}">
                <form method="POST" action="{{ route('users.roles.permissions', $role) }}">
                    @csrf
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered align-middle small">
                            <thead class="table-light">
                                <tr>
                                    <th>Módulu</th>
                                    @foreach($actions as $act)
                                        <th class="text-center text-uppercase">{{ $act }}</th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody>
                            @foreach($modules as $modKey => $modLabel)
                                @php $modPerms = ($permissionsByModule[$modKey] ?? collect())->keyBy('action'); @endphp
                                <tr>
                                    <td class="fw-semibold">{{ $modLabel }}</td>
                                    @foreach($actions as $act)
                                        @php $p = $modPerms[$act] ?? null; @endphp
                                        <td class="text-center">
                                            @if($p)
                                                <input type="checkbox" class="form-check-input" name="permissions[]" value="{{ $p->id }}"
                                                    @checked(in_array($p->id, $rolePermIds, true))
                                                    @disabled($role->name === 'superadmin')>
                                            @endif
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                    @if($role->name !== 'superadmin')
                        <button class="btn btn-sm btn-primary">Rai Permisaun {{ $role->display_name }}</button>
                    @else
                        <span class="text-muted small">Perfíl Superadmin iha asesu totál permanente.</span>
                    @endif
                </form>
            </div>
            @endforeach
        </div>
    </div>
</div>

<!-- Modal Edita Uzuáriu (iha liur tabela) -->
@foreach($users as $usr)
<div class="modal fade" id="editUser{{ $usr->id }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="{{ route('users.update', $usr) }}" enctype="multipart/form-data">
                @csrf @method('PUT')
                <div class="modal-header"><h6 class="modal-title fw-bold">Edita Uzuáriu</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body row g-2">
                    <div class="col-12 d-flex align-items-center gap-3 pb-2 border-bottom mb-1">
                        @if($usr->profilePhotoUrl())
                            <img src="{{ $usr->profilePhotoUrl() }}?v={{ $usr->updated_at?->timestamp }}"
                                 alt="{{ $usr->name }}"
                                 class="rounded-circle object-fit-cover border"
                                 style="width:48px;height:48px;">
                        @else
                            <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center fw-bold flex-shrink-0"
                                 style="width:48px;height:48px;">
                                {{ $usr->initials() }}
                            </div>
                        @endif
                        <div class="flex-grow-1">
                            <label class="form-label small fw-semibold mb-1">Foto Perfíl (JPG/PNG/WEBP)</label>
                            <input type="file" name="profile_photo" class="form-control form-control-sm" accept=".jpg,.jpeg,.png,.webp">
                            @if($usr->profile_photo_path)
                                <div class="form-check mt-1">
                                    <input class="form-check-input" type="checkbox" name="remove_photo" value="1" id="rmPhoto{{ $usr->id }}">
                                    <label class="form-check-label small text-danger" for="rmPhoto{{ $usr->id }}">Hamoos foto</label>
                                </div>
                            @endif
                        </div>
                    </div>
                    <div class="col-12"><label class="form-label small fw-semibold">Naran *</label><input type="text" name="name" value="{{ $usr->name }}" class="form-control" required></div>
                    <div class="col-6"><label class="form-label small fw-semibold">Username *</label><input type="text" name="username" value="{{ $usr->username }}" class="form-control" required></div>
                    <div class="col-6"><label class="form-label small fw-semibold">Email *</label><input type="email" name="email" value="{{ $usr->email }}" class="form-control" required></div>
                    <div class="col-6"><label class="form-label small fw-semibold">Perfíl *</label>
                        <select name="role_id" class="form-select" required>
                            @foreach($roles as $r)<option value="{{ $r->id }}" @selected($usr->role_id==$r->id)>{{ $r->display_name }}</option>@endforeach
                        </select>
                    </div>
                    <div class="col-6"><label class="form-label small fw-semibold">Diresaun (Opsionál)</label>
                        <select name="direction_id" class="form-select">
                            <option value="">Hotu</option>
                            @foreach($directions as $d)<option value="{{ $d->id }}" @selected($usr->direction_id==$d->id)>{{ $d->full_label }}</option>@endforeach
                        </select>
                    </div>
                    <div class="col-6"><label class="form-label small fw-semibold">Divizaun / Departamentu</label>
                        <select name="division_id" class="form-select">
                            <option value="">-- Hili --</option>
                            @foreach($divisions ?? [] as $dv)<option value="{{ $dv->id }}" @selected($usr->division_id==$dv->id)>{{ $dv->full_label }}</option>@endforeach
                        </select>
                    </div>
                    <div class="col-6"><label class="form-label small fw-semibold">Pozisaun / Kargu</label><input type="text" name="position" value="{{ $usr->position }}" class="form-control" placeholder="ez: Diretór Nasionál, Tékniku..."></div>
                    <div class="col-6"><label class="form-label small fw-semibold">Palavra-xave Foun</label><input type="password" name="password" class="form-control" placeholder="Husik mamuk atu mantein"></div>
                    <div class="col-6"><label class="form-label small fw-semibold">Konfirma Palavra-xave</label><input type="password" name="password_confirmation" class="form-control"></div>
                    <div class="col-12"><div class="form-check"><input class="form-check-input" type="checkbox" name="is_active" value="1" @checked($usr->is_active)><label class="form-check-label small">Konta Ativa</label></div></div>
                </div>
                <div class="modal-footer"><button type="submit" class="btn btn-sm btn-primary">Rai</button></div>
            </form>
        </div>
    </div>
</div>
@endforeach

<!-- Modal Uzuáriu Foun -->
<div class="modal fade" id="newUserModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="{{ route('users.store') }}" enctype="multipart/form-data">
                @csrf
                <div class="modal-header"><h6 class="modal-title fw-bold">Kria Uzuáriu Foun</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body row g-2">
                    <div class="col-12"><label class="form-label small fw-semibold">Foto Perfíl (Opsionál — JPG/PNG/WEBP)</label><input type="file" name="profile_photo" class="form-control form-control-sm" accept=".jpg,.jpeg,.png,.webp"></div>
                    <div class="col-12"><label class="form-label small fw-semibold">Naran Kompletu *</label><input type="text" name="name" class="form-control" required></div>
                    <div class="col-6"><label class="form-label small fw-semibold">Username *</label><input type="text" name="username" class="form-control" required></div>
                    <div class="col-6"><label class="form-label small fw-semibold">Email *</label><input type="email" name="email" class="form-control" required></div>
                    <div class="col-6"><label class="form-label small fw-semibold">Perfíl *</label>
                        <select name="role_id" class="form-select" required>@foreach($roles as $r)<option value="{{ $r->id }}">{{ $r->display_name }}</option>@endforeach</select>
                    </div>
                    <div class="col-6"><label class="form-label small fw-semibold">Diresaun</label>
                        <select name="direction_id" class="form-select"><option value="">Hotu</option>@foreach($directions as $d)<option value="{{ $d->id }}">{{ $d->full_label }}</option>@endforeach</select>
                    </div>
                    <div class="col-6"><label class="form-label small fw-semibold">Divizaun / Departamentu</label>
                        <select name="division_id" class="form-select"><option value="">-- Hili --</option>@foreach($divisions ?? [] as $dv)<option value="{{ $dv->id }}">{{ $dv->full_label }}</option>@endforeach</select>
                    </div>
                    <div class="col-6"><label class="form-label small fw-semibold">Pozisaun / Kargu</label><input type="text" name="position" class="form-control" placeholder="ez: Diretór Nasionál, Tékniku..."></div>
                    <div class="col-6"><label class="form-label small fw-semibold">Palavra-xave *</label><input type="password" name="password" class="form-control" required></div>
                    <div class="col-6"><label class="form-label small fw-semibold">Konfirma *</label><input type="password" name="password_confirmation" class="form-control" required></div>
                    <div class="col-12"><div class="form-check"><input class="form-check-input" type="checkbox" name="is_active" value="1" checked><label class="form-check-label small">Ativu</label></div></div>
                </div>
                <div class="modal-footer"><button type="submit" class="btn btn-sm btn-primary">Kria Uzuáriu</button></div>
            </form>
        </div>
    </div>
</div>
@endsection
