@extends('layouts.app')

@section('title', 'Dasbor Super Admin — PawCareer')

@section('content')
<div class="max-w-7xl mx-auto">

    @php
        $hour = now('Asia/Jakarta')->hour;
        $greeting = match (true) {
            $hour >= 4 && $hour < 11  => 'Selamat pagi',
            $hour >= 11 && $hour < 15 => 'Selamat siang',
            $hour >= 15 && $hour < 18 => 'Selamat sore',
            default                   => 'Selamat malam',
        };
    @endphp

    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-8">
        <div>
            <p class="text-[11px] font-bold uppercase tracking-widest text-[#06614B] mb-1">SUPER ADMIN</p>
            <h1 class="font-display text-3xl sm:text-[34px] font-bold text-[#0E271F] leading-tight">
                {{ $greeting }}, {{ explode(' ', auth()->user()->name)[0] }}
            </h1>
            <p class="mt-1 text-sm text-[#536961]">Kelola akun pengguna sistem dan pantau jejak audit perubahan status PawCareer.</p>
        </div>
        <a href="{{ route('super_admin.users.create') }}"
           class="bg-[#F09A53] text-[#401F0A] px-5 py-2.5 rounded-xl font-semibold text-sm inline-flex items-center gap-2 hover:bg-[#e08843] transition-colors shadow-soft w-fit">
            <i class="ph ph-plus font-bold"></i> Tambah akun
        </a>
    </div>

    {{-- Banner Permintaan Reset Sandi Menunggu --}}
    @if (($metrics['pending_password_resets'] ?? 0) > 0)
        <div class="mb-6 rounded-2xl border border-[#E1A035]/40 bg-[#FFECC9]/70 px-5 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-soft">
            <div class="flex items-center gap-3 text-sm text-[#915200]">
                <i class="ph ph-key text-xl shrink-0"></i>
                <span>
                    Ada <strong>{{ $metrics['pending_password_resets'] }}</strong> permintaan reset kata sandi yang menunggu persetujuan Anda.
                </span>
            </div>
            <a href="{{ route('super_admin.password_resets.index') }}"
               class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-[#06614B] hover:bg-[#054D3B] text-[#FCF8F0] text-xs font-semibold transition-colors shrink-0 w-fit">
                <span>Tinjau Permintaan</span>
                <i class="ph ph-arrow-right"></i>
            </a>
        </div>
    @endif

    {{-- 4 Kartu Metrik --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <div class="bg-[#FFFDFA] border border-[#E3DDD1] rounded-2xl p-5 shadow-soft relative">
            <p class="text-xs font-medium text-[#536961] mb-2">Total akun pengguna</p>
            <p class="font-display text-3xl font-bold text-[#0E271F] mb-1.5">{{ $metrics['total_users'] }}</p>
            <p class="text-[11px] text-[#536961]">Seluruh peran terdaftar</p>
            <div class="absolute top-5 right-5 w-9 h-9 rounded-xl bg-[#D2F0E4] text-[#06614B] flex items-center justify-center">
                <i class="ph ph-users text-lg"></i>
            </div>
        </div>

        <div class="bg-[#FFFDFA] border border-[#E3DDD1] rounded-2xl p-5 shadow-soft relative">
            <p class="text-xs font-medium text-[#536961] mb-2">Akun internal</p>
            <p class="font-display text-3xl font-bold text-[#0E271F] mb-1.5">{{ $metrics['internal_users'] }}</p>
            <p class="text-[11px] text-[#536961]">Super Admin, HRD &amp; Manajer</p>
            <div class="absolute top-5 right-5 w-9 h-9 rounded-xl bg-[#FFEBD2] text-[#F09A53] flex items-center justify-center">
                <i class="ph ph-shield-check text-lg"></i>
            </div>
        </div>

        <div class="bg-[#FFFDFA] border border-[#E3DDD1] rounded-2xl p-5 shadow-soft relative">
            <p class="text-xs font-medium text-[#536961] mb-2">Akun nonaktif</p>
            <p class="font-display text-3xl font-bold text-[#0E271F] mb-1.5">{{ $metrics['inactive_users'] }}</p>
            <p class="text-[11px] text-[#536961]">Tidak dapat masuk ke sistem</p>
            <div class="absolute top-5 right-5 w-9 h-9 rounded-xl bg-[#FFE2DD] text-[#B32322] flex items-center justify-center">
                <i class="ph ph-user-minus text-lg"></i>
            </div>
        </div>

        <div class="bg-[#FFFDFA] border border-[#E3DDD1] rounded-2xl p-5 shadow-soft relative">
            <p class="text-xs font-medium text-[#536961] mb-2">Total log audit</p>
            <p class="font-display text-3xl font-bold text-[#0E271F] mb-1.5">{{ $metrics['audit_logs'] }}</p>
            <p class="text-[11px] text-[#536961]">Catatan perubahan status</p>
            <div class="absolute top-5 right-5 w-9 h-9 rounded-xl bg-[#CCF4D3] text-[#00682A] flex items-center justify-center">
                <i class="ph ph-clock-counter-clockwise text-lg"></i>
            </div>
        </div>
    </div>

    {{-- Dua Kolom: Akun Terbaru & Log Audit Terbaru --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <div class="lg:col-span-6 bg-[#FFFDFA] rounded-3xl border border-[#E3DDD1] shadow-soft p-6">
            <div class="flex items-center justify-between mb-5">
                <div>
                    <h2 class="font-display text-lg font-bold text-[#0E271F]">Akun terbaru</h2>
                    <p class="text-xs text-[#536961]">5 akun terakhir yang terdaftar di sistem</p>
                </div>
                <a href="{{ route('super_admin.users.index') }}"
                   class="text-xs font-semibold text-[#0E271F] hover:text-[#06614B] inline-flex items-center gap-1 transition-colors">
                    Semua <i class="ph ph-arrow-right"></i>
                </a>
            </div>

            <div class="divide-y divide-[#E3DDD1]">
                @forelse($recentUsers as $u)
                    @php
                        $roleBadge = match($u->role) {
                            'super_admin' => ['label' => 'Super Admin', 'bg' => '#EDE9FE', 'text' => '#5B21B6'],
                            'hrd' => ['label' => 'HRD', 'bg' => '#D2F0E4', 'text' => '#06614B'],
                            'division_manager' => ['label' => 'Manajer Divisi', 'bg' => '#FFEBD2', 'text' => '#915200'],
                            default => ['label' => 'Pelamar', 'bg' => '#DBEEFE', 'text' => '#225984'],
                        };
                    @endphp
                    <div class="py-3.5 first:pt-0 last:pb-0 flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-[#0E271F] truncate">{{ $u->name }}</p>
                            <p class="text-xs text-[#536961] truncate">{{ $u->email }}</p>
                        </div>
                        <span class="shrink-0 inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold"
                              style="background:{{ $roleBadge['bg'] }}; color:{{ $roleBadge['text'] }};">
                            {{ $roleBadge['label'] }}
                        </span>
                    </div>
                @empty
                    <p class="text-xs text-[#536961] py-8 text-center">Belum ada akun pengguna.</p>
                @endforelse
            </div>
        </div>

        <div class="lg:col-span-6 bg-[#FFFDFA] rounded-3xl border border-[#E3DDD1] shadow-soft p-6">
            <div class="flex items-center justify-between mb-5">
                <div>
                    <h2 class="font-display text-lg font-bold text-[#0E271F]">Aktivitas audit terbaru</h2>
                    <p class="text-xs text-[#536961]">Riwayat perubahan status terkini</p>
                </div>
                <a href="{{ route('super_admin.audit.index') }}"
                   class="text-xs font-semibold text-[#0E271F] hover:text-[#06614B] inline-flex items-center gap-1 transition-colors">
                    Lihat <i class="ph ph-arrow-right"></i>
                </a>
            </div>

            <div class="divide-y divide-[#E3DDD1]">
                @forelse($recentHistories as $h)
                    <div class="py-3.5 first:pt-0 last:pb-0 flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-[#0E271F] truncate">
                                {{ class_basename($h->subject_type) }} #{{ $h->subject_id }}
                                <span class="font-normal text-[#536961]">· {{ $h->new_status }}</span>
                            </p>
                            <p class="text-xs text-[#536961] truncate">
                                Oleh {{ $h->changer->name ?? 'Sistem' }}
                                · {{ $h->created_at?->timezone('Asia/Jakarta')->translatedFormat('j M Y · H.i') }} WIB
                            </p>
                        </div>
                    </div>
                @empty
                    <p class="text-xs text-[#536961] py-8 text-center">Belum ada aktivitas audit tercatat.</p>
                @endforelse
            </div>
        </div>
    </div>

</div>
@endsection
