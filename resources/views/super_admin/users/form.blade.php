@extends('layouts.app')

@php
    $isEdit = isset($managedUser) && $managedUser->exists;
    $isApplicant = $isEdit && $managedUser->role === 'applicant';
@endphp

@section('title', ($isEdit ? 'Ubah Akun' : 'Tambah Akun') . ' — Super Admin')
@section('breadcrumb', 'Akun Pengguna / ' . ($isEdit ? 'Ubah' : 'Tambah Baru'))
@section('custom_layout', true)

@section('content')
<div class="max-w-3xl mx-auto space-y-6">
    {{-- PAGE HEADER --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-xs text-[#536961] mb-1.5">
                <a href="{{ route('super_admin.users.index') }}" class="hover:text-[#06614B] transition-colors">Akun Pengguna</a>
                <span>/</span>
                <span class="text-[#0E271F] font-medium">{{ $isEdit ? 'Ubah Akun' : 'Tambah Baru' }}</span>
            </div>
            <h1 class="text-3xl font-bold text-[#0E271F] tracking-tight font-display">
                {{ $isEdit ? 'Ubah Akun Pengguna' : 'Tambah Akun Internal' }}
            </h1>
            <p class="text-sm text-[#536961] mt-1">
                {{ $isEdit ? 'Perbarui informasi akun, peran, atau atur ulang kata sandi pengguna.' : 'Buat akun baru untuk Super Admin, HRD, atau Manajer Divisi.' }}
            </p>
        </div>

        <a href="{{ route('super_admin.users.index') }}"
           class="inline-flex items-center gap-2 px-4 py-2 bg-[#FFFDFA] border border-[#E3DDD1] rounded-xl text-xs font-semibold text-[#0E271F] hover:bg-[#F2ECE1] transition-colors w-fit shadow-soft">
            <svg class="w-4 h-4 text-[#536961]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18"/>
            </svg>
            <span>Kembali ke Daftar</span>
        </a>
    </div>

    {{-- GLOBAL ERROR ALERT --}}
    @if ($errors->any())
        <div class="p-4 rounded-xl bg-[#FFE2DD] border border-[#D33B36]/30 text-[#B32322] text-sm flex items-start gap-2.5" role="alert">
            <svg class="w-4 h-4 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M12 3a9 9 0 100 18 9 9 0 000-18z"/>
            </svg>
            <div>
                <p class="font-semibold">Terdapat kesalahan pada pengisian form:</p>
                <p class="text-xs mt-0.5">{{ $errors->first() }}</p>
            </div>
        </div>
    @endif

    {{-- MAIN FORM CARD --}}
    <form action="{{ $isEdit ? route('super_admin.users.update', $managedUser) : route('super_admin.users.store') }}"
          method="POST"
          class="bg-[#FFFDFA] rounded-2xl border border-[#E3DDD1] shadow-soft overflow-hidden">
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif

        <div class="p-6 sm:p-8 space-y-6">
            <div class="pb-4 border-b border-[#E3DDD1]">
                <h2 class="text-base font-semibold text-[#0E271F] font-display">Informasi Akun</h2>
                <p class="text-xs text-[#536961] mt-0.5">Tentukan peran akun serta divisi penempatan khusus untuk Manajer Divisi.</p>
            </div>

            <div>
                <label for="name" class="block text-xs font-semibold text-[#0E271F] mb-2">
                    Nama Lengkap <span class="text-[#D33B36]">*</span>
                </label>
                <input id="name"
                       name="name"
                       type="text"
                       value="{{ old('name', $managedUser->name ?? '') }}"
                       required
                       placeholder="Contoh: drh. Siti Rahma"
                       class="w-full px-3.5 py-2.5 text-sm text-[#0E271F] bg-[#FFFDFA] border {{ $errors->has('name') ? 'border-[#D33B36]' : 'border-[#DDD7C9] focus:border-[#06614B]' }} rounded-xl outline-none focus:ring-2 focus:ring-[#06614B]/20 transition">
                @error('name')
                    <p class="mt-1.5 text-xs font-medium text-[#B32322]">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="email" class="block text-xs font-semibold text-[#0E271F] mb-2">
                    Alamat email <span class="text-[#D33B36]">*</span>
                </label>
                <input id="email"
                       name="email"
                       type="email"
                       value="{{ old('email', $managedUser->email ?? '') }}"
                       required
                       placeholder="nama@pawcareer.id"
                       class="w-full px-3.5 py-2.5 text-sm text-[#0E271F] bg-[#FFFDFA] border {{ $errors->has('email') ? 'border-[#D33B36]' : 'border-[#DDD7C9] focus:border-[#06614B]' }} rounded-xl outline-none focus:ring-2 focus:ring-[#06614B]/20 transition">
                @error('email')
                    <p class="mt-1.5 text-xs font-medium text-[#B32322]">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="role" class="block text-xs font-semibold text-[#0E271F] mb-2">
                        Peran <span class="text-[#D33B36]">*</span>
                    </label>
                    <select id="role"
                            name="role"
                            required
                            class="w-full px-3.5 py-2.5 text-sm text-[#0E271F] bg-[#FFFDFA] border {{ $errors->has('role') ? 'border-[#D33B36]' : 'border-[#DDD7C9] focus:border-[#06614B]' }} rounded-xl outline-none focus:ring-2 focus:ring-[#06614B]/20 transition">
                        @if ($isApplicant)
                            <option value="applicant" selected>Pelamar</option>
                        @else
                            <option value="division_manager" @selected(old('role', $managedUser->role ?? 'division_manager') === 'division_manager')>Manajer Divisi</option>
                            <option value="hrd" @selected(old('role', $managedUser->role ?? '') === 'hrd')>HRD</option>
                            <option value="super_admin" @selected(old('role', $managedUser->role ?? '') === 'super_admin')>Super Admin</option>
                        @endif
                    </select>
                    @error('role')
                        <p class="mt-1.5 text-xs font-medium text-[#B32322]">{{ $message }}</p>
                    @enderror
                </div>

                <div id="divisionFieldWrapper">
                    <label for="division_id" class="block text-xs font-semibold text-[#0E271F] mb-2">
                        Penempatan Divisi <span class="text-[#D33B36]">*</span>
                    </label>
                    <select id="division_id"
                            name="division_id"
                            class="w-full px-3.5 py-2.5 text-sm text-[#0E271F] bg-[#FFFDFA] border {{ $errors->has('division_id') ? 'border-[#D33B36]' : 'border-[#DDD7C9] focus:border-[#06614B]' }} rounded-xl outline-none focus:ring-2 focus:ring-[#06614B]/20 transition">
                        <option value="">Pilih divisi...</option>
                        @foreach ($divisions as $division)
                            <option value="{{ $division->id }}" @selected((string) old('division_id', $managedUser->division_id ?? '') === (string) $division->id)>
                                {{ $division->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('division_id')
                        <p class="mt-1.5 text-xs font-medium text-[#B32322]">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            @if (! $isEdit)
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2 border-t border-[#E3DDD1]">
                    <div>
                        <label for="password" class="block text-xs font-semibold text-[#0E271F] mb-2">
                            Kata Sandi <span class="text-[#D33B36]">*</span>
                        </label>
                        <input id="password"
                               name="password"
                               type="password"
                               required
                               minlength="8"
                               placeholder="Minimal 8 karakter"
                               class="w-full px-3.5 py-2.5 text-sm text-[#0E271F] bg-[#FFFDFA] border {{ $errors->has('password') ? 'border-[#D33B36]' : 'border-[#DDD7C9] focus:border-[#06614B]' }} rounded-xl outline-none focus:ring-2 focus:ring-[#06614B]/20 transition">
                        @error('password')
                            <p class="mt-1.5 text-xs font-medium text-[#B32322]">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="password_confirmation" class="block text-xs font-semibold text-[#0E271F] mb-2">
                            Konfirmasi Kata Sandi <span class="text-[#D33B36]">*</span>
                        </label>
                        <input id="password_confirmation"
                               name="password_confirmation"
                               type="password"
                               required
                               minlength="8"
                               placeholder="Ulangi kata sandi"
                               class="w-full px-3.5 py-2.5 text-sm text-[#0E271F] bg-[#FFFDFA] border border-[#DDD7C9] focus:border-[#06614B] rounded-xl outline-none focus:ring-2 focus:ring-[#06614B]/20 transition">
                    </div>
                </div>
            @endif
        </div>

        <div class="px-6 sm:px-8 py-4 bg-[#FAF6EE] border-t border-[#E3DDD1] flex items-center justify-end gap-3">
            <a href="{{ route('super_admin.users.index') }}"
               class="px-4 py-2.5 rounded-xl text-xs font-semibold text-[#0E271F] bg-[#FFFDFA] hover:bg-[#F2ECE1] border border-[#E3DDD1] transition-colors">
                Batal
            </a>

            <button type="submit"
                    class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl text-xs font-semibold text-[#FCF8F0] bg-[#06614B] hover:bg-[#054D3B] transition-colors cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                </svg>
                <span>{{ $isEdit ? 'Simpan Perubahan' : 'Simpan Akun' }}</span>
            </button>
        </div>
    </form>

    {{-- RESET PASSWORD CARD (EDIT MODE) --}}
    @if ($isEdit)
        <form action="{{ route('super_admin.users.reset-password', $managedUser) }}"
              method="POST"
              class="bg-[#FFFDFA] rounded-2xl border border-[#E3DDD1] shadow-soft overflow-hidden">
            @csrf
            @method('PATCH')

            <div class="p-6 sm:p-8 space-y-5">
                <div class="pb-4 border-b border-[#E3DDD1]">
                    <h2 class="text-base font-semibold text-[#0E271F] font-display">Atur Ulang Kata Sandi</h2>
                    <p class="text-xs text-[#536961] mt-0.5">Tetapkan kata sandi baru untuk akun <strong>{{ $managedUser->name }}</strong>.</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="reset_password" class="block text-xs font-semibold text-[#0E271F] mb-2">
                            Kata Sandi Baru <span class="text-[#D33B36]">*</span>
                        </label>
                        <input id="reset_password"
                               name="password"
                               type="password"
                               required
                               minlength="8"
                               placeholder="Minimal 8 karakter"
                               class="w-full px-3.5 py-2.5 text-sm text-[#0E271F] bg-[#FFFDFA] border border-[#DDD7C9] focus:border-[#06614B] rounded-xl outline-none focus:ring-2 focus:ring-[#06614B]/20 transition">
                    </div>

                    <div>
                        <label for="reset_password_confirmation" class="block text-xs font-semibold text-[#0E271F] mb-2">
                            Konfirmasi Kata Sandi Baru <span class="text-[#D33B36]">*</span>
                        </label>
                        <input id="reset_password_confirmation"
                               name="password_confirmation"
                               type="password"
                               required
                               minlength="8"
                               placeholder="Ulangi kata sandi baru"
                               class="w-full px-3.5 py-2.5 text-sm text-[#0E271F] bg-[#FFFDFA] border border-[#DDD7C9] focus:border-[#06614B] rounded-xl outline-none focus:ring-2 focus:ring-[#06614B]/20 transition">
                    </div>
                </div>
            </div>

            <div class="px-6 sm:px-8 py-4 bg-[#FAF6EE] border-t border-[#E3DDD1] flex items-center justify-end">
                <button type="submit"
                        class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl text-xs font-semibold text-[#FCF8F0] bg-[#915200] hover:bg-[#7A4400] transition-colors cursor-pointer">
                    <span>Atur Ulang Kata Sandi</span>
                </button>
            </div>
        </form>
    @endif
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const roleSelect = document.getElementById('role');
        const divisionWrapper = document.getElementById('divisionFieldWrapper');
        const divisionSelect = document.getElementById('division_id');

        function toggleDivisionField() {
            const isManager = roleSelect.value === 'division_manager';
            divisionWrapper.style.display = isManager ? '' : 'none';
            if (divisionSelect) {
                divisionSelect.required = isManager;
                if (!isManager) {
                    divisionSelect.value = '';
                }
            }
        }

        if (roleSelect && divisionWrapper) {
            toggleDivisionField();
            roleSelect.addEventListener('change', toggleDivisionField);
        }
    });
</script>
@endpush
