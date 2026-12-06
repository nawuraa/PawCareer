<?php

namespace App\Http\Controllers;

use App\Models\PasswordResetRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SuperAdminPasswordResetController extends Controller
{
    public function index(): View
    {
        $requests = PasswordResetRequest::query()
            ->with(['user.division', 'handler'])
            ->orderByRaw("CASE status WHEN 'pending' THEN 1 WHEN 'approved' THEN 2 ELSE 3 END")
            ->orderByDesc('created_at')
            ->get();

        return view('super_admin.password_resets.index', compact('requests'));
    }

    public function approve(Request $request, PasswordResetRequest $passwordResetRequest): RedirectResponse
    {
        if ($passwordResetRequest->status !== 'pending') {
            return back()->withErrors([
                'request' => 'Permintaan ini sudah diproses sebelumnya.',
            ]);
        }

        if ($passwordResetRequest->user_id === $request->user()->id) {
            return back()->withErrors([
                'request' => 'Anda tidak dapat menyetujui permintaan reset kata sandi untuk akun Anda sendiri.',
            ]);
        }

        $validated = $request->validate([
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'admin_note' => ['nullable', 'string', 'max:500'],
        ], [
            'password.required' => 'Kata sandi sementara wajib diisi.',
            'password.min' => 'Kata sandi sementara minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi sementara tidak cocok.',
            'admin_note.max' => 'Catatan admin maksimal 500 karakter.',
        ]);

        DB::transaction(function () use ($request, $passwordResetRequest, $validated): void {
            $locked = PasswordResetRequest::query()
                ->with('user')
                ->lockForUpdate()
                ->findOrFail($passwordResetRequest->id);

            if ($locked->status !== 'pending') {
                return;
            }

            $locked->user->forceFill([
                'password' => Hash::make($validated['password']),
                'remember_token' => Str::random(60),
            ])->save();

            DB::table('sessions')->where('user_id', $locked->user_id)->delete();

            $note = $validated['admin_note'] ?? null;

            $locked->update([
                'status' => 'approved',
                'admin_note' => $note,
                'handled_by' => $request->user()->id,
                'handled_at' => now(),
            ]);

            $locked->statusHistories()->create([
                'old_status' => 'pending',
                'new_status' => 'approved',
                'changed_by' => $request->user()->id,
                'reason' => filled($note) ? $note : 'Permintaan reset kata sandi disetujui oleh Super Admin.',
                'created_at' => now(),
            ]);
        });

        $targetUser = $passwordResetRequest->user;

        return redirect()
            ->route('super_admin.password_resets.index')
            ->with('success', "Kata sandi sementara untuk {$targetUser->name} ({$targetUser->email}) telah diaktifkan. Silakan sampaikan kata sandi tersebut kepada pemilik akun.");
    }

    public function reject(Request $request, PasswordResetRequest $passwordResetRequest): RedirectResponse
    {
        if ($passwordResetRequest->status !== 'pending') {
            return back()->withErrors([
                'request' => 'Permintaan ini sudah diproses sebelumnya.',
            ]);
        }

        $validated = $request->validate([
            'admin_note' => ['required', 'string', 'max:500'],
        ], [
            'admin_note.required' => 'Alasan penolakan wajib diisi.',
            'admin_note.max' => 'Alasan penolakan maksimal 500 karakter.',
        ]);

        DB::transaction(function () use ($request, $passwordResetRequest, $validated): void {
            $locked = PasswordResetRequest::query()
                ->lockForUpdate()
                ->findOrFail($passwordResetRequest->id);

            if ($locked->status !== 'pending') {
                return;
            }

            $locked->update([
                'status' => 'rejected',
                'admin_note' => $validated['admin_note'],
                'handled_by' => $request->user()->id,
                'handled_at' => now(),
            ]);

            $locked->statusHistories()->create([
                'old_status' => 'pending',
                'new_status' => 'rejected',
                'changed_by' => $request->user()->id,
                'reason' => $validated['admin_note'],
                'created_at' => now(),
            ]);
        });

        return redirect()
            ->route('super_admin.password_resets.index')
            ->with('success', 'Permintaan reset kata sandi berhasil ditolak.');
    }
}
