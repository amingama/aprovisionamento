@extends('layouts.app')

@section('title', 'Meu Perfíl no Password')
@section('page_title', 'Meu Perfíl & Troka Palavra-pase')

@section('content')
<div class="row g-4">
    <!-- Kartaun Foto Perfíl & Dadus Pessoál -->
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header">
                <i class="bi bi-person-circle me-2 text-primary"></i>Foto Perfíl &amp; Informasaun Konta
            </div>
            <div class="card-body">
                <div class="d-flex align-items-center gap-3 mb-4 pb-3 border-bottom">
                    @if($user->profilePhotoUrl())
                        <img src="{{ $user->profilePhotoUrl() }}?v={{ $user->updated_at?->timestamp }}"
                             alt="{{ $user->name }}"
                             class="rounded-circle object-fit-cover border shadow-sm"
                             style="width:76px;height:76px;">
                    @else
                        <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center fw-bold shadow-sm"
                             style="width:76px;height:76px;font-size:1.5rem;">
                            {{ $user->initials() }}
                        </div>
                    @endif
                    <div>
                        <h6 class="fw-bold mb-1">{{ $user->name }}</h6>
                        <div class="small text-muted">{{ $user->username }} &bull; {{ $user->email }}</div>
                        <div class="mt-1">
                            <span class="badge bg-primary-subtle text-primary border">{{ $user->role?->display_name ?? 'Uzuáriu' }}</span>
                            @if($user->direction)
                                <span class="badge bg-light text-dark border">{{ $user->direction->name }}</span>
                            @endif
                        </div>
                    </div>
                </div>

                <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="row g-3">
                    @csrf
                    @method('PUT')
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Naran Kompletu *</label>
                        <input type="text" name="name" value="{{ old('name', $user->name) }}" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Username</label>
                        <input type="text" value="{{ $user->username }}" class="form-control bg-light" readonly>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Email</label>
                        <input type="email" value="{{ $user->email }}" class="form-control bg-light" readonly>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Foto Perfíl Foun (JPG, PNG, WEBP — máx. 2MB)</label>
                        <input type="file" name="profile_photo" class="form-control" accept=".jpg,.jpeg,.png,.webp">
                    </div>
                    @if($user->profile_photo_path)
                        <div class="col-12">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="remove_photo" value="1" id="removeOwnPhoto">
                                <label class="form-check-label small text-danger" for="removeOwnPhoto">Hamoos foto perfíl atuál</label>
                            </div>
                        </div>
                    @endif
                    <div class="col-12">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-save me-1"></i>Rai Perfíl &amp; Foto
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Kartaun Troka Palavra-pase -->
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header">
                <i class="bi bi-key me-2 text-warning"></i>Altera Palavra-pase (Edit Password)
            </div>
            <div class="card-body">
                <p class="small text-muted">
                    Uza formuláriu ida-ne'e atu muda ita-nia palavra-pase rasik. Palavra-pase foun tenke iha mínimu karakter 8.
                </p>

                <form method="POST" action="{{ route('profile.password') }}" class="row g-3">
                    @csrf
                    @method('PUT')
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Palavra-pase Atuál *</label>
                        <input type="password" name="current_password" class="form-control @error('current_password') is-invalid @enderror" required>
                        @error('current_password')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Palavra-pase Foun *</label>
                        <input type="password" name="password" class="form-control @error('password') is-invalid @enderror" minlength="8" required>
                        @error('password')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Konfirma Palavra-pase Foun *</label>
                        <input type="password" name="password_confirmation" class="form-control" minlength="8" required>
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn btn-warning fw-semibold">
                            <i class="bi bi-shield-lock me-1"></i>Atualiza Palavra-pase
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
