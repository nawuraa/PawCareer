<?php

namespace App\Http\Controllers\Auth;

use App\Models\ApplicationNotification;
use App\Models\PasswordResetRequest;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PasswordResetController extends Controller
{
    public function showLinkRequestForm(): View
    {
        return view('auth.forgot-password');
    }

    public function sendResetLink(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
        ], [
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
        ]);

        $user = User::with('applicantProfile')
            ->where('email', $validated['email'])
            ->first();

        if (! $user) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Akun dengan email tersebut tidak terdaftar.']);
        }

        if (! $user->is_active) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Akun Anda sedang dinonaktifkan. Silakan hubungi Super Admin atau HRD.']);
        }

        if ($user->role === 'applicant') {
            if ($user->applicantProfile && filled($user->applicantProfile->phone)) {
                $request->session()->put('password_reset_verify_email', $user->email);

                return redirect()->route('password.verify_phone');
            }

            $this->createPendingRequest($user);

            return back()->with(
                'status',
                'Nomor telepon di profil Anda belum terisi. Permintaan atur ulang kata sandi telah dikirim ke Super Admin untuk ditinjau.'
            );
        }

        if ($user->role === 'super_admin') {
            $hasOtherSuperAdmin = User::query()
                ->where('role', 'super_admin')
                ->where('is_active', true)
                ->where('id', '!=', $user->id)
                ->exists();

            if (! $hasOtherSuperAdmin) {
                return back()
                    ->withInput($request->only('email'))
                    ->withErrors(['email' => 'Reset kata sandi untuk satu-satunya akun Super Admin hanya dapat dilakukan melalui administrator server/CLI.']);
            }

            $this->createPendingRequest($user, $user->id);

            return back()->with(
                'status',
                'Permintaan atur ulang kata sandi telah dikirim ke Super Admin lainnya untuk persetujuan.'
            );
        }

        $this->createPendingRequest($user);

        return back()->with(
            'status',
            'Permintaan atur ulang kata sandi untuk akun internal telah dikirim ke Super Admin. Silakan hubungi Super Admin untuk mendapatkan kata sandi sementara Anda.'
        );
    }

    public function showVerifyPhoneForm(Request $request): View|RedirectResponse
    {
        $email = (string) $request->session()->get('password_reset_verify_email', '');

        if ($email === '') {
            return redirect()
                ->route('password.request')
                ->withErrors(['email' => 'Silakan masukkan alamat email akun Anda terlebih dahulu.']);
        }

        return view('auth.verify-phone', ['email' => $email]);
    }

    public function verifyPhone(Request $request): RedirectResponse
    {
        $email = (string) $request->session()->get('password_reset_verify_email', '');

        if ($email === '') {
            return redirect()
                ->route('password.request')
                ->withErrors(['email' => 'Sesi verifikasi telah berakhir. Silakan masukkan alamat email akun Anda kembali.']);
        }

        $validated = $request->validate([
            'phone' => ['required', 'string', 'max:25'],
        ], [
            'phone.required' => 'Nomor telepon wajib diisi.',
            'phone.max' => 'Nomor telepon maksimal 25 karakter.',
        ]);

        $user = User::with('applicantProfile')
            ->where('email', $email)
            ->where('role', 'applicant')
            ->where('is_active', true)
            ->first();

        $expectedPhone = $user && $user->applicantProfile && filled($user->applicantProfile->phone)
            ? $this->normalizePhone($user->applicantProfile->phone)
            : '';
        $inputPhone = $this->normalizePhone($validated['phone']);

        if (! $user || $expectedPhone === '' || $inputPhone === '' || ! hash_equals($expectedPhone, $inputPhone)) {
            return back()->withErrors([
                'phone' => 'Nomor telepon tidak sesuai dengan yang terdaftar pada profil Anda.',
            ]);
        }

        $request->session()->forget('password_reset_verify_email');
        $token = Password::broker()->createToken($user);

        return redirect()
            ->route('password.reset', ['token' => $token, 'email' => $user->email])
            ->with('status', 'Verifikasi berhasil. Silakan buat kata sandi baru Anda.');
    }

    public function showResetForm(Request $request, string $token): View|RedirectResponse
    {
        $email = (string) $request->query('email', '');
        $user = $email !== '' ? User::where('email', $email)->first() : null;

        if (! $user || $user->role !== 'applicant' || ! $user->is_active || ! Password::broker()->tokenExists($user, $token)) {
            return redirect()
                ->route('password.request')
                ->withErrors(['email' => 'Sesi atur ulang kata sandi tidak valid atau sudah kedaluwarsa. Silakan masukkan email Anda kembali.']);
        }

        return view('auth.reset-password', [
            'token' => $token,
            'email' => $email,
        ]);
    }

    public function reset(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.min' => 'Kata sandi baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
        ]);

        $targetUser = User::where('email', $validated['email'])->first();
        if (! $targetUser || $targetUser->role !== 'applicant' || ! $targetUser->is_active) {
            return redirect()
                ->route('password.request')
                ->withErrors(['email' => 'Sesi atur ulang kata sandi tidak valid atau akun tidak diizinkan melakukan reset mandiri.']);
        }

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($user));
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            DB::table('sessions')->where('user_id', $targetUser->id)->delete();

            return redirect()
                ->route('login')
                ->with('status', 'Kata sandi berhasil diatur ulang. Silakan masuk dengan kata sandi baru Anda.');
        }

        return redirect()
            ->route('password.request')
            ->withInput($request->only('email'))
            ->withErrors(['email' => 'Sesi atur ulang kata sandi tidak valid atau sudah kedaluwarsa. Silakan ulangi kembali.']);
    }

    private function createPendingRequest(User $user, ?int $excludeUserId = null): void
    {
        DB::transaction(function () use ($user, $excludeUserId): void {
            $alreadyPending = PasswordResetRequest::query()
                ->where('user_id', $user->id)
                ->where('status', 'pending')
                ->exists();

            if ($alreadyPending) {
                return;
            }

            $resetRequest = PasswordResetRequest::create([
                'user_id' => $user->id,
                'status' => 'pending',
            ]);

            $resetRequest->statusHistories()->create([
                'old_status' => null,
                'new_status' => 'pending',
                'changed_by' => $user->id,
                'reason' => 'Permintaan lupa kata sandi diajukan.',
                'created_at' => now(),
            ]);

            $superAdmins = User::query()
                ->where('role', 'super_admin')
                ->where('is_active', true)
                ->when($excludeUserId, fn ($q) => $q->where('id', '!=', $excludeUserId))
                ->get();

            foreach ($superAdmins as $admin) {
                ApplicationNotification::create([
                    'user_id' => $admin->id,
                    'type' => 'password_reset_requested',
                    'data' => [
                        'password_reset_request_id' => $resetRequest->id,
                        'target_user_id' => $user->id,
                        'target_user_name' => $user->name,
                        'target_user_email' => $user->email,
                        'status' => 'pending',
                        'message' => "{$user->name} ({$user->email}) mengajukan permintaan reset kata sandi.",
                    ],
                    'created_at' => now(),
                ]);
            }
        });
    }

    private function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        if ($digits === '') {
            return '';
        }

        if (str_starts_with($digits, '62')) {
            return '0' . substr($digits, 2);
        }

        return $digits;
    }
}
