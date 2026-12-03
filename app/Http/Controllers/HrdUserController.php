<?php

namespace App\Http\Controllers;

use App\Models\Division;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class HrdUserController extends Controller
{
    public function index(): View
    {
        $users = User::with('division')
            ->orderByRaw("CASE role WHEN 'hrd' THEN 1 WHEN 'division_manager' THEN 2 ELSE 3 END")
            ->orderBy('name')
            ->get();

        return view('hrd.users.index', compact('users'));
    }

    public function create(): View
    {
        return view('hrd.users.form', [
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
            'role' => ['required', Rule::in(['hrd', 'division_manager'])],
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

        return redirect()->route('hrd.users.index')->with('success', 'Akun internal berhasil ditambahkan.');
    }

    public function edit(User $user): View
    {
        $this->ensureInternalAccount($user);

        return view('hrd.users.form', [
            'managedUser' => $user,
            'divisions' => Division::query()->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $this->ensureInternalAccount($user);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'role' => ['required', Rule::in(['hrd', 'division_manager'])],
            'division_id' => [
                Rule::requiredIf(fn () => $request->input('role') === 'division_manager'),
                'nullable',
                'integer',
                Rule::exists('divisions', 'id')->whereNull('deleted_at'),
            ],
        ]);

        if ($user->id === $request->user()->id && $validated['role'] !== 'hrd') {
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

        return redirect()->route('hrd.users.index')->with('success', 'Akun internal berhasil diperbarui.');
    }

    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        $this->ensureInternalAccount($user);

        $validated = $request->validate([
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user->update([
            'password' => Hash::make($validated['password']),
        ]);

        return redirect()->route('hrd.users.index')->with('success', 'Kata sandi akun berhasil diatur ulang.');
    }

    public function toggleStatus(Request $request, User $user): RedirectResponse
    {
        $this->ensureInternalAccount($user);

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

        return redirect()->route('hrd.users.index')->with('success', $message);
    }

    private function ensureInternalAccount(User $user): void
    {
        if (! in_array($user->role, ['hrd', 'division_manager'], true)) {
            abort(403, 'Hanya akun internal (HRD dan Manajer Divisi) yang dapat dikelola.');
        }
    }
}
