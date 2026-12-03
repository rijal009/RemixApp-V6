<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserRoleController extends Controller
{
    public function index(): View
    {
        $users = User::query()
            ->orderBy('name')
            ->paginate(20);

        return view('users.index', [
            'users' => $users,
            'roles' => User::ROLES,
            'roleLabels' => User::ROLE_LABELS,
        ]);
    }

    public function updateRole(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return back()->withErrors([
                'role' => 'Anda tidak dapat menurunkan atau mengubah level akun Anda sendiri.',
            ]);
        }

        $validated = $request->validate([
            'role' => ['required', Rule::in(User::ROLES)],
        ]);

        $user->update([
            'role' => $validated['role'],
        ]);

        return back()->with(
            'success',
            sprintf('Level pengguna %s diperbarui menjadi %s.', $user->name, $user->roleLabel())
        );
    }

    public function toggleStatus(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return back()->withErrors([
                'status' => 'Anda tidak dapat menonaktifkan akun Anda sendiri.',
            ]);
        }

        $nextActive = ! $user->isActive();
        $user->update(['is_active' => $nextActive]);

        return back()->with(
            'success',
            $nextActive
                ? sprintf('Akun %s telah diaktifkan kembali.', $user->name)
                : sprintf('Akun %s telah dinonaktifkan.', $user->name)
        );
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return back()->withErrors([
                'user' => 'Anda tidak dapat menghapus akun Anda sendiri.',
            ]);
        }

        $name = $user->name;
        $user->delete();

        return back()->with('success', sprintf('Akun %s berhasil dihapus.', $name));
    }
}
