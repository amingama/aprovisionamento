<?php

namespace App\Http\Controllers;

use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function __construct(private readonly AuditService $audit) {}

    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'login' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $field = filter_var($credentials['login'], FILTER_VALIDATE_EMAIL) ? 'email' : 'username';

        if (!Auth::attempt([$field => $credentials['login'], 'password' => $credentials['password']], $request->boolean('remember'))) {
            $this->audit->log('auth', 'login_failed', "Tentativa login falla ba '{$credentials['login']}'.");
            return back()->withErrors([
                'login' => 'Kredensiál la loos. Verifika uzuáriu/email no palavra-pase.',
            ])->onlyInput('login');
        }

        $user = Auth::user();
        if (!$user->is_active) {
            Auth::logout();
            return back()->withErrors([
                'login' => 'Konta ida-ne\'e dezativadu hela. Kontakta Superadmin.',
            ]);
        }

        $request->session()->regenerate();
        $user->update(['last_login_at' => now()]);

        $this->audit->log('auth', 'login', "Sesaun hahú husi {$user->name} ({$user->role?->display_name}).", $user);

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        $user = Auth::user();
        if ($user) {
            $this->audit->log('auth', 'logout', "Sesaun termina husi {$user->name}.", $user);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
