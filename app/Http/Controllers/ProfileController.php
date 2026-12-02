<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ProfileController extends Controller
{
    public function __construct(private readonly AuditService $audit) {}

    public function edit(Request $request): View
    {
        $user = $request->user()->load(['role', 'direction']);

        return view('profile.edit', [
            'user' => $user,
        ]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'profile_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_photo' => ['nullable', 'boolean'],
        ]);

        $old = [
            'name' => $user->name,
            'profile_photo_path' => $user->profile_photo_path,
        ];

        $photoPath = $user->profile_photo_path;

        if ($request->boolean('remove_photo') && $photoPath) {
            Storage::delete($photoPath);
            $photoPath = null;
        }

        if ($request->hasFile('profile_photo')) {
            if ($photoPath) {
                Storage::delete($photoPath);
            }
            $photoPath = $request->file('profile_photo')->store('avatars');
        }

        $user->update([
            'name' => $validated['name'],
            'profile_photo_path' => $photoPath,
        ]);

        $this->audit->log(
            'perfil',
            'update_profile',
            "Uzuáriu '{$user->name}' atualiza naran/foto perfíl.",
            $user,
            $old,
            ['name' => $user->name, 'profile_photo_path' => $user->profile_photo_path]
        );

        return back()->with('success', 'Dadus perfíl no foto atualiza ho susesu.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user->update([
            'password' => Hash::make($validated['password']),
        ]);

        $this->audit->log(
            'perfil',
            'change_password',
            "Uzuáriu '{$user->name}' troka ninia palavra-pase rasik.",
            $user
        );

        return back()->with('success', 'Palavra-pase atualiza ho susesu.');
    }

    public function photo(User $user): BinaryFileResponse
    {
        abort_unless($user->profile_photo_path && Storage::exists($user->profile_photo_path), 404);

        return response()->file(Storage::path($user->profile_photo_path), [
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }
}
