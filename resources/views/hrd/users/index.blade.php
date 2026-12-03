@extends('layouts.app')

@section('title', 'Akun Pengguna — HRD')

@section('content')
<div class="max-w-7xl mx-auto">
    @if (session('success'))
        <div class="mb-6 p-4 rounded-xl bg-[#CCF4D3] border border-[#298646]/30 text-[#00682A] text-sm font-medium flex items-center gap-2.5" role="status">
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
            </svg>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if ($errors->any())
        <div class="mb-6 p-4 rounded-xl bg-[#FFE2DD] border border-[#D33B36]/30 text-[#B32322] text-sm font-medium flex items-center gap-2.5" role="alert">
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M12 3a9 9 0 100 18 9 9 0 000-18z"/>
            </svg>
            <span>{{ $errors->first() }}</span>
        </div>
    @endif

    <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4 mb-8">
        <div>
            <p class="text-xs font-semibold uppercase tracking-widest text-[#06614B] mb-1">PENGELOLAAN · HRD</p>
            <h1 class="font-display text-3xl font-bold text-[#0E271F]">Akun Pengguna</h1>
            <p class="mt-1 text-sm text-[#536961]">Kelola akun internal HRD &amp; Manajer Divisi, penempatan divisi, pengaturan ulang kata sandi, dan status aktif.</p>
        </div>

        <a href="{{ route('hrd.users.create') }}"
           class="inline-flex items-center gap-1.5 px-4 py-2.5 bg-[#06614B] rounded-xl text-xs font-semibold text-[#FCF8F0] hover:bg-[#054D3B] transition-colors shadow-soft w-fit">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/>
            </svg>
            <span>Tambah Akun Internal</span>
        </a>
    </div>

    <div class="bg-[#FFFDFA] rounded-2xl border border-[#E3DDD1] shadow-soft overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead>
                    <tr class="border-b border-[#E3DDD1] bg-[#FAF6EE] text-xs font-semibold uppercase tracking-wider text-[#536961]">
                        <th class="px-6 py-3.5">Pengguna</th>
                        <th class="px-6 py-3.5">Peran</th>
                        <th class="px-6 py-3.5">Divisi</th>
                        <th class="px-6 py-3.5">Status</th>
                        <th class="px-6 py-3.5">Terdaftar</th>
                        <th class="px-6 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E3DDD1]">
                    @forelse($users as $u)
                        @php
                            $roleBadge = match($u->role) {
                                'hrd' => ['label' => 'HRD', 'bg' => '#D2F0E4', 'text' => '#06614B'],
                                'division_manager' => ['label' => 'Manajer Divisi', 'bg' => '#FFEBD2', 'text' => '#915200'],
                                default => ['label' => 'Pelamar', 'bg' => '#DBEEFE', 'text' => '#225984'],
                            };
                            $isInternal = in_array($u->role, ['hrd', 'division_manager'], true);
                        @endphp
                        <tr class="hover:bg-[#FAF6EE] transition-colors">
                            <td class="px-6 py-4">
                                <p class="font-semibold text-[#0E271F]">{{ $u->name }}</p>
                                <p class="text-xs text-[#536961]">{{ $u->email }}</p>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold"
                                      style="background:{{ $roleBadge['bg'] }}; color:{{ $roleBadge['text'] }};">
                                    {{ $roleBadge['label'] }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-[#536961]">{{ $u->division->name ?? '—' }}</td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                @if ($u->is_active)
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-[#CCF4D3] text-[#00682A]">
                                        Aktif
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-[#FFE2DD] text-[#B32322]">
                                        Nonaktif
                                    </span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-xs text-[#536961] whitespace-nowrap">{{ $u->created_at?->translatedFormat('j M Y') }}</td>
                            <td class="px-6 py-4 text-right whitespace-nowrap">
                                @if ($isInternal)
                                    <div class="inline-flex items-center justify-end gap-2">
                                        <a href="{{ route('hrd.users.edit', $u) }}"
                                           class="inline-flex items-center px-3 py-1.5 rounded-xl text-xs font-semibold text-[#0E271F] bg-[#FFFDFA] hover:bg-[#FAF6EE] border border-[#E3DDD1] transition-colors">
                                            Ubah / Reset Sandi
                                        </a>

                                        @if ($u->id !== auth()->id())
                                            <form action="{{ route('hrd.users.toggle-status', $u) }}" method="POST" class="inline-block m-0">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit"
                                                        onclick="return confirm('{{ $u->is_active ? 'Nonaktifkan akun ini?' : 'Aktifkan kembali akun ini?' }}')"
                                                        class="inline-flex items-center px-3 py-1.5 rounded-xl text-xs font-semibold border transition-colors cursor-pointer {{ $u->is_active ? 'text-[#B32322] bg-[#FFFDFA] hover:bg-[#FFE2DD] border-[#E3DDD1] hover:border-[#F5C0BE]' : 'text-[#00682A] bg-[#FFFDFA] hover:bg-[#CCF4D3] border-[#E3DDD1] hover:border-[#298646]/30' }}">
                                                    {{ $u->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                @else
                                    <span class="text-xs text-[#536961]/70">Mandiri</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center text-sm text-[#536961]">Belum ada akun pengguna.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
