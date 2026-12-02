<!DOCTYPE html>
<html lang="tet">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Sistema Integradu Aprovizionamentu | Ministériu Interiór</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', system-ui, sans-serif;
            background: linear-gradient(135deg, #09101f 0%, #1e3a8a 50%, #0f172a 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.5rem;
        }
        .login-card {
            background: rgba(255, 255, 255, 0.98);
            border-radius: 1.25rem;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.35);
            max-width: 440px;
            width: 100%;
            overflow: hidden;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        .login-header {
            background: linear-gradient(180deg, #0f172a 0%, #1e293b 100%);
            padding: 2.25rem 2rem 1.75rem;
            text-align: center;
            color: #ffffff;
            border-bottom: 3px solid #f59e0b;
        }
        .login-header img {
            width: 76px;
            height: 76px;
            object-fit: contain;
            margin-bottom: 0.75rem;
            filter: drop-shadow(0 4px 8px rgba(0, 0, 0, 0.3));
        }
        .login-header h1 {
            font-size: 1.15rem;
            font-weight: 700;
            margin-bottom: 0.25rem;
            letter-spacing: 0.5px;
        }
        .login-header p {
            font-size: 0.78rem;
            color: #94a3b8;
            margin-bottom: 0;
            font-weight: 500;
        }
        .login-body {
            padding: 2rem 2.25rem;
        }
        .btn-login {
            background: linear-gradient(90deg, #1e3a8a 0%, #2563eb 100%);
            border: none;
            padding: 0.75rem;
            font-weight: 600;
            letter-spacing: 0.4px;
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.35);
            transition: all 0.2s ease;
        }
        .btn-login:hover {
            background: linear-gradient(90deg, #172554 0%, #1d4ed8 100%);
            transform: translateY(-1px);
            box-shadow: 0 6px 16px rgba(37, 99, 235, 0.45);
        }
        .input-group-text {
            cursor: pointer;
            background-color: #f8fafc;
        }
    </style>
</head>
<body>
<div class="login-card">
    <div class="login-header">
        <img src="{{ asset('images/logo_mi.png') }}" alt="Logo Ministériu Interiór">
        <h1>MINISTÉRIU INTERIÓR</h1>
        <p>Diresaun-Jerál Finansa no Orsamentu (DGFO)<br>Diresaun Nasionál Aprovizionamentu</p>
        <div class="badge bg-warning text-dark px-3 py-1 rounded-pill mt-2" style="font-size: 0.7rem; font-weight: 600;">
            SISTEMA INTEGRADU APROVIZIONAMENTU
        </div>
    </div>

    <div class="login-body">
        @if($errors->any())
            <div class="alert alert-danger py-2 px-3 small d-flex align-items-start" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2 mt-1"></i>
                <div>
                    @foreach($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            </div>
        @endif

        @if(session('error'))
            <div class="alert alert-danger py-2 px-3 small d-flex align-items-center" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i>
                <div>{{ session('error') }}</div>
            </div>
        @endif

        <form method="POST" action="{{ route('login.submit') }}" autocomplete="off">
            @csrf
            <div class="mb-3">
                <label for="login" class="form-label small text-muted fw-semibold mb-1">
                    <i class="bi bi-person me-1"></i> Email ka Username
                </label>
                <input type="text"
                       class="form-control form-control-lg fs-6 @error('login') is-invalid @enderror"
                       id="login"
                       name="login"
                       value="{{ old('login') }}"
                       placeholder="ez: superadmin ka superadmin@mi.gov.tl"
                       required
                       autofocus>
            </div>

            <div class="mb-3">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <label for="password" class="form-label small text-muted fw-semibold mb-0">
                        <i class="bi bi-key me-1"></i> Password
                    </label>
                    <a href="javascript:void(0)"
                       onclick="alert('Favor kontaktu Administradór Sistema (Superadmin) atu halo redefinisaun password.')"
                       class="text-decoration-none small text-primary" style="font-size: 0.75rem;">
                        Haluhan password?
                    </a>
                </div>
                <div class="input-group">
                    <input type="password"
                           class="form-control form-control-lg fs-6 @error('password') is-invalid @enderror"
                           id="password"
                           name="password"
                           placeholder="••••••••"
                           required>
                    <span class="input-group-text" id="togglePasswordBtn" onclick="togglePassword()" title="Haree/Subar Password">
                        <i class="bi bi-eye text-muted" id="passwordIcon"></i>
                    </span>
                </div>
            </div>

            <div class="form-check mb-4">
                <input class="form-check-input" type="checkbox" name="remember" id="remember" @checked(old('remember'))>
                <label class="form-check-label small text-muted" for="remember">
                    Lembra ha'u iha komputadór ne'e
                </label>
            </div>

            <button type="submit" class="btn btn-primary btn-login w-100 text-white rounded-3">
                <i class="bi bi-box-arrow-in-right me-2"></i>Tama ba Sistema (Login)
            </button>
        </form>

        <div class="text-center mt-4 pt-3 border-top">
            <small class="text-muted" style="font-size: 0.72rem;">
                &copy; {{ date('Y') }} Ministériu Interiór &bull; Diresaun Nasionál Aprovizionamentu
            </small>
        </div>
    </div>
</div>

<script>
function togglePassword() {
    const input = document.getElementById('password');
    const icon = document.getElementById('passwordIcon');
    if (input.type === 'password') {
        input.type = 'text';
        icon.classList.replace('bi-eye', 'bi-eye-slash');
    } else {
        input.type = 'password';
        icon.classList.replace('bi-eye-slash', 'bi-eye');
    }
}
</script>
</body>
</html>
