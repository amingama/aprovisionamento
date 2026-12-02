<?php

namespace App\Http\Controllers;

use App\Models\Direction;
use App\Models\Division;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(private readonly AuditService $audit) {}

    public function index(): View
    {
        $users = User::with(['role', 'direction', 'division', 'customPermissions'])->orderBy('name')->paginate(20);
        $roles = Role::with('permissions')->orderBy('id')->get();
        $permissions = Permission::orderBy('module')->orderBy('action')->get()->groupBy('module');
        $directions = Direction::where('is_active', true)->orderBy('code')->get();
        $divisions = Division::where('is_active', true)->orderBy('code')->get();

        return view('users.index', [
            'users' => $users,
            'roles' => $roles,
            'permissionsByModule' => $permissions,
            'modules' => Permission::MODULES,
            'actions' => Permission::ACTIONS,
            'directions' => $directions,
            'divisions' => $divisions,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:80', 'unique:users,username'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'role_id' => ['required', 'exists:roles,id'],
            'direction_id' => ['nullable', 'exists:directions,id'],
            'division_id' => ['nullable', 'exists:divisions,id'],
            'position' => ['nullable', 'string', 'max:150'],
            'profile_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $photoPath = $request->hasFile('profile_photo')
            ? $request->file('profile_photo')->store('avatars')
            : null;

        $user = User::create([
            'name' => $validated['name'],
            'username' => $validated['username'],
            'email' => $validated['email'],
            'profile_photo_path' => $photoPath,
            'password' => Hash::make($validated['password']),
            'role_id' => $validated['role_id'],
            'direction_id' => $validated['direction_id'] ?? null,
            'division_id' => $validated['division_id'] ?? null,
            'position' => $validated['position'] ?? null,
            'is_active' => $request->boolean('is_active'),
        ]);

        $this->audit->log('utilizadores', 'create', "Kria uzuáriu '{$user->name}' ({$user->email}).", $user, null, ['name' => $user->name, 'email' => $user->email, 'role_id' => $user->role_id]);

        return back()->with('success', "Uzuáriu '{$user->name}' kria ho susesu.");
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:80', Rule::unique('users', 'username')->ignore($user->id)],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'role_id' => ['required', 'exists:roles,id'],
            'direction_id' => ['nullable', 'exists:directions,id'],
            'division_id' => ['nullable', 'exists:divisions,id'],
            'position' => ['nullable', 'string', 'max:150'],
            'profile_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_photo' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $old = ['name' => $user->name, 'email' => $user->email, 'role_id' => $user->role_id, 'is_active' => $user->is_active];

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

        $updateData = [
            'name' => $validated['name'],
            'username' => $validated['username'],
            'email' => $validated['email'],
            'profile_photo_path' => $photoPath,
            'role_id' => $validated['role_id'],
            'direction_id' => $validated['direction_id'] ?? null,
            'division_id' => $validated['division_id'] ?? null,
            'position' => $validated['position'] ?? null,
            'is_active' => $request->boolean('is_active'),
        ];

        if (!empty($validated['password'])) {
            $updateData['password'] = Hash::make($validated['password']);
        }

        $user->update($updateData);

        $this->audit->log('utilizadores', 'edit', "Atualiza uzuáriu '{$user->name}'.", $user, $old, ['name' => $user->name, 'email' => $user->email, 'role_id' => $user->role_id, 'is_active' => $user->is_active]);

        return back()->with('success', "Uzuáriu '{$user->name}' atualiza ona.");
    }

    public function toggleActive(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return back()->withErrors(['user' => 'Labele dezativa ita-nia konta ativu rasik.']);
        }

        $old = $user->is_active;
        $user->update(['is_active' => !$old]);

        $this->audit->log('utilizadores', $user->is_active ? 'activate' : 'deactivate', "Uzuáriu '{$user->name}' " . ($user->is_active ? 'ativadu' : 'dezativadu') . '.', $user, ['is_active' => $old], ['is_active' => $user->is_active]);

        return back()->with('success', "Estadu uzuáriu '{$user->name}' nian muda ona.");
    }

    public function updateRolePermissions(Request $request, Role $role): RedirectResponse
    {
        if ($role->name === Role::SUPERADMIN) {
            return back()->withErrors(['role' => 'Perfíl Superadmin nafatin iha asesu totál ba sistema.']);
        }

        $permissionIds = $request->input('permissions', []);
        $oldIds = $role->permissions()->pluck('permissions.id')->toArray();

        $role->permissions()->sync($permissionIds);

        $this->audit->log('utilizadores', 'permissions_update', "Permisaun perfíl '{$role->display_name}' atualiza ona.", $role, ['permission_ids' => $oldIds], ['permission_ids' => $permissionIds]);

        return back()->with('success', "Permisaun perfíl '{$role->display_name}' atualiza ona.");
    }
}
