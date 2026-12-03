@extends('layouts.guest')

@section('title', 'Masuk | PawCareer')

@section('content')
    {{-- HEADER FORM --}}
    <span class="eyebrow">Selamat datang kembali</span>
    <h2>Masuk ke PawCareer</h2>
    <p class="intro">Lanjutkan perjalanan karier Anda bersama Klinik Hewan Sahabat Satwa.</p>

    {{-- PESAN STATUS & ERROR --}}
    @if (session('status'))
        <p class="alert" role="status">{{ session('status') }}</p>
    @endif
    @if ($errors->any())
        <p class="alert" role="alert">{{ $errors->first() }}</p>
    @endif

    {{-- FORM LOGIN --}}
    <form action="{{ route('login.post') }}" method="POST">
        @csrf
        <div class="field">
            <label for="email">Alamat email</label>
            <input id="email" name="email" type="email" autocomplete="email" value="{{ old('email') }}" placeholder="nama@email.com" required autofocus aria-describedby="@error('email') email-error @enderror">
            @error('email') <p class="error" id="email-error">{{ $message }}</p> @enderror
        </div>

        <div class="field">
            <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:0.35rem;">
                <label for="password" style="margin-bottom:0;">Kata sandi</label>
                <a href="{{ route('password.request') }}" style="font-size:0.78rem; font-weight:600; color:#06614B; text-decoration:none;">Lupa kata sandi?</a>
            </div>
            <div style="position:relative;">
                <input id="password" name="password" type="password" autocomplete="current-password" placeholder="Masukkan kata sandi" required style="padding-right:2.75rem;">
                <button type="button"
                        id="togglePassword"
                        aria-label="Tampilkan kata sandi"
                        title="Tampilkan kata sandi"
                        style="position:absolute; right:0.75rem; top:50%; transform:translateY(-50%); background:none; border:none; padding:0.25rem; cursor:pointer; color:#536961; display:flex; align-items:center; justify-content:center;">
                    <svg id="eyeIcon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                        <circle cx="12" cy="12" r="3"/>
                    </svg>
                    <svg id="eyeOffIcon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display:none;">
                        <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"/>
                        <path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/>
                        <line x1="1" y1="1" x2="23" y2="23"/>
                    </svg>
                </button>
            </div>
        </div>

        <label class="remember">
            <input type="checkbox" name="remember" value="1" @checked(old('remember'))>
            <span>Ingat saya</span>
        </label>

        <button class="submit" type="submit">Masuk</button>
    </form>

    {{-- LINK DAFTAR --}}
    <p class="switch">Belum punya akun PawCareer? <a href="{{ route('register') }}">Buat akun pelamar</a></p>

    <script>
        (function () {
            const input = document.getElementById('password');
            const toggle = document.getElementById('togglePassword');
            const eye = document.getElementById('eyeIcon');
            const eyeOff = document.getElementById('eyeOffIcon');
            if (!input || !toggle) return;

            toggle.addEventListener('click', function () {
                const isPassword = input.type === 'password';
                input.type = isPassword ? 'text' : 'password';
                eye.style.display = isPassword ? 'none' : 'block';
                eyeOff.style.display = isPassword ? 'block' : 'none';
                toggle.setAttribute('aria-label', isPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
                toggle.setAttribute('title', isPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
            });
        })();
    </script>
@endsection