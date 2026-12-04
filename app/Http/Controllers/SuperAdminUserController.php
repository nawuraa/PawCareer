<?php

namespace App\Http\Controllers;

use App\Models\Division;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SuperAdminUserController extends Controller
{
    public function index(): View
    {
        $users = User::with('division')
            ->orderByRaw("CASE role WHEN 'super_admin' THEN 1 WHEN 'hrd' THEN 2 WHEN 'division_manager' THEN 3 ELSE 4 END")
            ->orderBy('name')
            ->get();

        return view('super_admin.users.index', compact('users'));
    }

    public function create(): View
    {
        return view('super_admin.users.form', [
            'managedUser' => new User([
                'role' => 'division_manager',
                'is_active' => true,
            ]),
            'divisions' => Division::query()->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'role' => ['required', Rule::in(['super_admin', 'hrd', 'division_manager'])],
            'division_id' => [
                Rule::requiredIf(fn () => $request->input('role') === 'division_manager'),
                'nullable',
                'integer',
                Rule::exists('divisions', 'id')->whereNull('deleted_at'),
            ],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $validated['role'],
            'division_id' => $validated['role'] === 'division_manager'
                ? (int) $validated['division_id']
                : null,
            'password' => Hash::make($validated['password']),
            'is_active' => true,
        ]);

        return redirect()->route('super_admin.users.index')->with('success', 'Akun pengguna berhasil ditambahkan.');
    }

    public function edit(User $user): View
    {
        return view('super_admin.users.form', [
            'managedUser' => $user,
            'divisions' => Division::query()->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $allowedRoles = $user->role === 'applicant'
            ? ['applicant']
            : ['super_admin', 'hrd', 'division_manager'];

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'role' => ['required', Rule::in($allowedRoles)],
            'division_id' => [
                Rule::requiredIf(fn () => $request->input('role') === 'division_manager'),
                'nullable',
                'integer',
                Rule::exists('divisions', 'id')->whereNull('deleted_at'),
            ],
        ]);

        if ($user->id === $request->user()->id && $validated['role'] !== 'super_admin') {
            return back()->withErrors([
                'role' => 'Anda tidak dapat mengubah peran akun Anda sendiri.',
            ])->withInput();
        }

        $user->update([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $validated['role'],
            'division_id' => $validated['role'] === 'division_manager'
                ? (int) $validated['division_id']
                : null,
        ]);

        return redirect()->route('super_admin.users.index')->with('success', 'Akun pengguna berhasil diperbarui.');
    }

    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user->update([
            'password' => Hash::make($validated['password']),
        ]);

        return redirect()->route('super_admin.users.index')->with('success', 'Kata sandi akun berhasil diatur ulang.');
    }

    public function toggleStatus(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return back()->withErrors([
                'user' => 'Anda tidak dapat menonaktifkan akun Anda sendiri.',
            ]);
        }

        $nextStatus = ! $user->is_active;
        $user->update(['is_active' => $nextStatus]);

        $message = $nextStatus
            ? 'Akun berhasil diaktifkan kembali.'
            : 'Akun berhasil dinonaktifkan.';

        return redirect()->route('super_admin.users.index')->with('success', $message);
    }
}
