@extends('layouts.guest')

@section('title', 'Verifikasi Nomor Telepon | PawCareer')

@section('content')
    <span class="eyebrow">Verifikasi identitas</span>
    <h2>Konfirmasi nomor telepon</h2>
    <p class="intro">Masukkan nomor telepon yang tersimpan di profil pelamar Anda untuk melanjutkan pengaturan ulang kata sandi.</p>

    @if ($errors->any())
        <p class="alert" role="alert">{{ $errors->first() }}</p>
    @endif

    <form action="{{ route('password.verify_phone.post') }}" method="POST">
        @csrf
        <div class="field">
            <label for="email">Akun terdaftar</label>
            <input id="email" type="email" value="{{ $email }}" readonly style="background-color:#F2ECE1; cursor:not-allowed;">
        </div>

        <div class="field">
            <label for="phone">Nomor telepon profil</label>
            <input id="phone" name="phone" type="tel" autocomplete="tel" placeholder="Contoh: 081234567890" maxlength="25" required autofocus>
            <span class="hint">Gunakan nomor telepon yang sama seperti pada halaman Profil Pelamar Anda.</span>
        </div>

        <button class="submit" type="submit">Verifikasi &amp; lanjutkan</button>
    </form>

    <p class="switch"><a href="{{ route('password.request') }}">Gunakan email lain</a> · <a href="{{ route('login') }}">Halaman masuk</a></p>
@endsection
