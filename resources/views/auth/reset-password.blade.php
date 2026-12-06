@extends('layouts.guest')

@section('title', 'Atur Ulang Kata Sandi | PawCareer')

@section('content')
    <span class="eyebrow">Kata sandi baru</span>
    <h2>Buat kata sandi baru</h2>
    <p class="intro">Masukkan kata sandi baru minimal 8 karakter untuk akun Anda.</p>

    @if (session('status'))
        <p class="alert" role="status">{{ session('status') }}</p>
    @endif
    @if (session('status'))
        <p class="alert" role="status">{{ session('status') }}</p>
    @endif
    @if ($errors->any())
        <p class="alert" role="alert">{{ $errors->first() }}</p>
    @endif

    <form action="{{ route('password.update') }}" method="POST">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        <div class="field">
            <label for="email">Akun terdaftar</label>
            <input id="email" name="email" type="email" autocomplete="email" value="{{ old('email', $email) }}" readonly style="background-color:#F2ECE1; cursor:not-allowed;" required>
        </div>

        <div class="field">
            <label for="password">Kata sandi baru</label>
            <input id="password" name="password" type="password" autocomplete="new-password" placeholder="Minimal 8 karakter" minlength="8" required autofocus>
        </div>

        <div class="field">
            <label for="password_confirmation">Konfirmasi kata sandi baru</label>
            <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" placeholder="Ulangi kata sandi baru" minlength="8" required>
        </div>

        <button class="submit" type="submit">Simpan kata sandi baru</button>
    </form>

    <p class="switch"><a href="{{ route('password.request') }}">Gunakan email lain</a> · <a href="{{ route('login') }}">Halaman masuk</a></p>
@endsection
