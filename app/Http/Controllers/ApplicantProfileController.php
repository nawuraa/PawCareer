<?php

namespace App\Http\Controllers;

use App\Models\ApplicantProfile;
use App\Models\Application;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class ApplicantProfileController extends Controller
{
    public function edit(): View
    {
        Gate::authorize('create', Application::class);

        $profile = Auth::user()->applicantProfile;

        return view('applicant.profile', compact('profile'));
    }

    public function update(Request $request): RedirectResponse
    {
        Gate::authorize('create', Application::class);

        $validated = $request->validate([
            'phone' => ['required', 'string', 'max:20'],
            'education' => ['required', 'string', 'max:150'],
        ]);

        ApplicantProfile::updateOrCreate(
            ['user_id' => Auth::id()],
            $validated
        );

        return redirect()->route('applicant.profile.edit')->with('success', 'Profil pelamar berhasil diperbarui.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        Gate::authorize('create', Application::class);

        $validated = $request->validateWithBag('updatePassword', [
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed', 'different:current_password'],
        ], [
            'current_password.current_password' => 'Kata sandi saat ini tidak sesuai.',
            'password.different' => 'Kata sandi baru harus berbeda dari kata sandi saat ini.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
            'password.min' => 'Kata sandi baru minimal 8 karakter.',
        ]);

        $request->user()->update([
            'password' => Hash::make($validated['password']),
        ]);

        return redirect()->route('applicant.profile.edit')->with('password_success', 'Kata sandi berhasil diubah.');
    }
}
