<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserManagementController extends Controller
{
    /**
     * Display a listing of users and role access management.
     */
    public function index(): View
    {
        $users = User::query()
            ->orderByRaw("CASE WHEN role = 'super_admin' THEN 1 WHEN role = 'psikologi' THEN 2 WHEN role = 'staff' THEN 3 ELSE 4 END")
            ->orderBy('name')
            ->get();

        return view('users.index', [
            'users' => $users,
            'roles' => UserRole::cases(),
            'creatableRoles' => $this->creatableRoles(),
        ]);
    }

    /**
     * Store a newly created user account in storage (Super Admin cannot be created here).
     */
    public function store(Request $request): RedirectResponse
    {
        $creatableValues = array_map(
            static fn (UserRole $role): string => $role->value,
            $this->creatableRoles()
        );

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'nip' => ['required', 'string', 'max:50', 'unique:users,nip'],
            'role' => ['required', Rule::in($creatableValues)],
            'password' => ['required', 'string', 'min:8', 'max:128'],
        ], [
            'nip.required' => 'NIP wajib diisi.',
            'nip.unique' => 'NIP ini sudah digunakan oleh akun lain.',
            'role.in' => 'Role Super Admin tidak dapat ditambahkan. Sistem hanya mengizinkan 1 akun Super Admin.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
        ]);

        $user = User::create($validated);

        return redirect()
            ->route('users.index')
            ->with('success', "Akun pengguna {$user->name} ({$user->role->label()}) berhasil ditambahkan.");
    }

    /**
     * Update the specified user account in storage.
     */
    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'nip' => ['required', 'string', 'max:50', Rule::unique('users', 'nip')->ignore($user->id)],
            'role' => ['required', Rule::enum(UserRole::class)],
            'password' => ['nullable', 'string', 'min:8', 'max:128'],
        ], [
            'nip.required' => 'NIP wajib diisi.',
            'nip.unique' => 'NIP ini sudah digunakan oleh akun lain.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
        ]);

        if ($user->role !== UserRole::SuperAdmin && $validated['role'] === UserRole::SuperAdmin->value) {
            return redirect()
                ->route('users.index')
                ->with('error', 'Tidak dapat menambahkan atau mengubah akun menjadi Super Admin. Sistem hanya mengizinkan 1 akun Super Admin.');
        }

        if (
            $user->role === UserRole::SuperAdmin
            && $validated['role'] !== UserRole::SuperAdmin->value
            && User::query()->where('role', UserRole::SuperAdmin->value)->count() <= 1
        ) {
            return redirect()
                ->route('users.index')
                ->with('error', 'Tidak dapat mengubah role Super Admin terakhir yang tersisa di sistem.');
        }

        $updateData = [
            'name' => $validated['name'],
            'nip' => $validated['nip'],
            'role' => $validated['role'],
        ];

        if (! empty($validated['password'])) {
            $updateData['password'] = $validated['password'];
        }

        $user->update($updateData);

        return redirect()
            ->route('users.index')
            ->with('success', "Akun {$user->name} berhasil diperbarui menjadi {$user->role->label()}.");
    }

    /**
     * Roles allowed to be assigned when creating or promoting non-SuperAdmin accounts.
     *
     * @return list<UserRole>
     */
    private function creatableRoles(): array
    {
        return array_values(array_filter(
            UserRole::cases(),
            static fn (UserRole $role): bool => $role !== UserRole::SuperAdmin
        ));
    }

    /**
     * Remove the specified user account from storage.
     */
    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($request->user()?->id === $user->id) {
            return redirect()
                ->route('users.index')
                ->with('error', 'Anda tidak dapat menghapus akun Anda sendiri yang sedang aktif.');
        }

        $userName = $user->name;
        $user->delete();

        return redirect()
            ->route('users.index')
            ->with('success', "Akun pengguna {$userName} berhasil dihapus.");
    }
}
