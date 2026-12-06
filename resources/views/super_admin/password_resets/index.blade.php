@extends('layouts.app')

@section('title', 'Permintaan Reset Sandi — Super Admin')

@section('content')
<div class="max-w-6xl mx-auto">

    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-8">
        <div>
            <p class="text-[11px] font-bold uppercase tracking-widest text-[#06614B] mb-1">ADMINISTRASI · SUPER ADMIN</p>
            <h1 class="font-display text-3xl font-bold text-[#0E271F]">Permintaan Reset Sandi</h1>
            <p class="mt-1 text-sm text-[#536961]">Tinjau dan setujui permintaan lupa kata sandi dari akun internal atau pelamar yang belum melengkapi nomor telepon.</p>
        </div>

        <span class="px-3.5 py-1.5 rounded-xl bg-[#FFFDFA] border border-[#E3DDD1] text-xs font-medium text-[#536961] shrink-0 w-fit">
            Menunggu: <strong class="text-[#0E271F]">{{ $requests->where('status', 'pending')->count() }}</strong>
        </span>
    </div>

    {{-- Flash messages --}}
    @if (session('success'))
        <div class="mb-6 p-4 rounded-xl bg-[#CCF4D3] border border-[#298646]/30 text-[#00682A] text-sm font-medium flex items-center gap-2.5" role="status">
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
            </svg>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if ($errors->any())
        <div class="mb-6 p-4 rounded-xl bg-[#FFE2DD] border border-[#D33B36]/30 text-[#B32322] text-sm" role="alert">
            <p class="font-semibold mb-1">Terdapat kesalahan:</p>
            <ul class="list-disc pl-4 space-y-1 text-xs">
                @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
            </ul>
        </div>
    @endif

    {{-- Daftar Permintaan --}}
    <div class="space-y-4">
        @forelse ($requests as $req)
            @php
                $target = $req->user;
                $roleBadge = match($target?->role) {
                    'super_admin' => ['label' => 'Super Admin', 'bg' => '#EDE9FE', 'text' => '#5B21B6'],
                    'hrd' => ['label' => 'HRD', 'bg' => '#D2F0E4', 'text' => '#06614B'],
                    'division_manager' => ['label' => 'Manajer Divisi', 'bg' => '#FFEBD2', 'text' => '#915200'],
                    default => ['label' => 'Pelamar', 'bg' => '#DBEEFE', 'text' => '#225984'],
                };
                $statusBadge = match($req->status) {
                    'pending'  => ['label' => 'Menunggu',  'bg' => '#FFECC9', 'text' => '#915200'],
                    'approved' => ['label' => 'Disetujui', 'bg' => '#CCF4D3', 'text' => '#00682A'],
                    'rejected' => ['label' => 'Ditolak',   'bg' => '#FFE2DD', 'text' => '#B32322'],
                    default    => ['label' => ucfirst($req->status), 'bg' => '#E3EAE7', 'text' => '#5B6662'],
                };
            @endphp

            <div x-data="{ openAction: null }" class="bg-[#FFFDFA] rounded-2xl border border-[#E3DDD1] p-6 shadow-soft">
                <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4">
                    <div class="min-w-0">
                        <div class="flex items-center gap-2.5 flex-wrap">
                            <h2 class="font-display text-lg font-bold text-[#0E271F]">
                                {{ $target->name ?? 'Pengguna' }}
                            </h2>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold"
                                  style="background:{{ $roleBadge['bg'] }}; color:{{ $roleBadge['text'] }};">
                                {{ $roleBadge['label'] }}
                            </span>
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold"
                                  style="background:{{ $statusBadge['bg'] }}; color:{{ $statusBadge['text'] }};">
                                <span class="w-1.5 h-1.5 rounded-full" style="background:{{ $statusBadge['text'] }};"></span>
                                {{ $statusBadge['label'] }}
                            </span>
                        </div>

                        <p class="text-sm text-[#536961] mt-1">
                            {{ $target->email ?? '—' }}
                            @if ($target?->division)
                                <span class="mx-1.5 text-[#E3DDD1]">·</span>
                                {{ $target->division->name }}
                            @endif
                            <span class="mx-1.5 text-[#E3DDD1]">·</span>
                            Diajukan {{ $req->created_at?->timezone('Asia/Jakarta')->translatedFormat('j M Y · H.i') }} WIB
                        </p>
                    </div>

                    @if ($req->status === 'pending' && $req->user_id !== auth()->id())
                        <div class="flex items-center gap-2 shrink-0">
                            <button type="button"
                                    @click="openAction = (openAction === 'approve' ? null : 'approve')"
                                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-[#06614B] hover:bg-[#054D3B] text-[#FCF8F0] text-xs font-semibold transition-colors cursor-pointer">
                                <i class="ph ph-check text-sm"></i>
                                <span>Setujui &amp; Tetapkan Sandi</span>
                            </button>

                            <button type="button"
                                    @click="openAction = (openAction === 'reject' ? null : 'reject')"
                                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl border border-[#D33B36] text-[#B32322] hover:bg-[#FFE2DD] text-xs font-semibold transition-colors cursor-pointer">
                                <i class="ph ph-x text-sm"></i>
                                <span>Tolak</span>
                            </button>
                        </div>
                    @endif
                </div>

                @if ($req->status === 'pending' && $req->user_id !== auth()->id())
                    {{-- Form Setujui & Tetapkan Sandi Sementara --}}
                    <div x-show="openAction === 'approve'" x-cloak x-transition
                         class="mt-5 pt-5 border-t border-[#E3DDD1]">
                        <form action="{{ route('super_admin.password_resets.approve', $req) }}" method="POST"
                              class="rounded-xl border border-[#E3DDD1] bg-[#FAF6EE] p-4 space-y-4">
                            @csrf
                            <p class="text-xs text-[#536961]">
                                Tetapkan kata sandi sementara untuk <strong class="text-[#0E271F]">{{ $target->name }}</strong>. Sesi login lama akun ini akan otomatis dihentikan.
                            </p>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-semibold text-[#0E271F] mb-1.5">
                                        Kata Sandi Sementara <span class="text-[#D33B36]">*</span>
                                    </label>
                                    <input type="password" name="password" required minlength="8" placeholder="Minimal 8 karakter"
                                           class="w-full rounded-xl border border-[#DDD7C9] bg-[#FFFDFA] px-3.5 py-2 text-sm text-[#0E271F] focus:border-[#06614B] focus:outline-none">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-[#0E271F] mb-1.5">
                                        Konfirmasi Kata Sandi <span class="text-[#D33B36]">*</span>
                                    </label>
                                    <input type="password" name="password_confirmation" required minlength="8" placeholder="Ulangi kata sandi sementara"
                                           class="w-full rounded-xl border border-[#DDD7C9] bg-[#FFFDFA] px-3.5 py-2 text-sm text-[#0E271F] focus:border-[#06614B] focus:outline-none">
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-[#0E271F] mb-1.5">
                                    Catatan Admin <span class="font-normal text-[#536961]">(opsional)</span>
                                </label>
                                <textarea name="admin_note" rows="2" maxlength="500" placeholder="Misal: Kata sandi sementara diserahkan via WhatsApp internal."
                                          class="w-full rounded-xl border border-[#DDD7C9] bg-[#FFFDFA] px-3.5 py-2 text-sm text-[#0E271F] focus:border-[#06614B] focus:outline-none resize-none"></textarea>
                            </div>

                            <div class="flex justify-end gap-2">
                                <button type="button" @click="openAction = null"
                                        class="px-4 py-2 rounded-xl border border-[#E3DDD1] bg-[#FFFDFA] text-xs font-semibold text-[#536961] hover:bg-[#F2ECE1] cursor-pointer">
                                    Batal
                                </button>
                                <button type="submit"
                                        class="px-5 py-2 rounded-xl bg-[#06614B] hover:bg-[#054D3B] text-xs font-semibold text-[#FCF8F0] cursor-pointer">
                                    Simpan &amp; Setujui
                                </button>
                            </div>
                        </form>
                    </div>

                    {{-- Form Tolak Permintaan --}}
                    <div x-show="openAction === 'reject'" x-cloak x-transition
                         class="mt-5 pt-5 border-t border-[#E3DDD1]">
                        <form action="{{ route('super_admin.password_resets.reject', $req) }}" method="POST"
                              class="rounded-xl border border-[#FFE2E4] bg-[#FFF5F5] p-4 space-y-4">
                            @csrf
                            <div>
                                <label class="block text-xs font-semibold text-[#B32322] mb-1.5">
                                    Alasan Penolakan <span class="text-[#D33B36]">*</span>
                                </label>
                                <textarea name="admin_note" rows="2" required maxlength="500" placeholder="Jelaskan alasan penolakan permintaan reset kata sandi..."
                                          class="w-full rounded-xl border border-[#F5C0BE] bg-[#FFFDFA] px-3.5 py-2 text-sm text-[#0E271F] focus:border-[#D33B36] focus:outline-none resize-none"></textarea>
                            </div>

                            <div class="flex justify-end gap-2">
                                <button type="button" @click="openAction = null"
                                        class="px-4 py-2 rounded-xl border border-[#E3DDD1] bg-[#FFFDFA] text-xs font-semibold text-[#536961] hover:bg-[#F2ECE1] cursor-pointer">
                                    Batal
                                </button>
                                <button type="submit"
                                        class="px-5 py-2 rounded-xl bg-[#D33B36] hover:bg-[#B32322] text-xs font-semibold text-white cursor-pointer">
                                    Tolak Permintaan
                                </button>
                            </div>
                        </form>
                    </div>
                @elseif ($req->status !== 'pending')
                    <div class="mt-4 pt-4 border-t border-[#E3DDD1] text-xs text-[#536961] space-y-1">
                        <p>
                            Diproses oleh <strong class="text-[#0E271F]">{{ $req->handler->name ?? 'Super Admin' }}</strong>
                            @if ($req->handled_at)
                                · {{ $req->handled_at->timezone('Asia/Jakarta')->translatedFormat('j M Y · H.i') }} WIB
                            @endif
                        </p>
                        @if ($req->admin_note)
                            <p class="text-[#0E271F]"><span class="text-[#536961]">Catatan:</span> {{ $req->admin_note }}</p>
                        @endif
                    </div>
                @endif
            </div>
        @empty
            <div class="bg-[#FFFDFA] rounded-3xl border border-[#E3DDD1] p-12 text-center shadow-soft">
                <p class="font-display text-base font-bold text-[#0E271F]">Belum ada permintaan reset kata sandi</p>
                <p class="text-xs text-[#536961] mt-1">Permintaan reset dari akun internal atau pelamar tanpa nomor telepon akan muncul di sini.</p>
            </div>
        @endforelse
    </div>

</div>
@endsection
