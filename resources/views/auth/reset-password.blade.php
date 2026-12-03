@extends('layouts.guest')

@section('title', 'Atur Ulang Kata Sandi | PawCareer')

@section('content')
    <span class="eyebrow">Kata sandi baru</span>
    <h2>Buat kata sandi baru</h2>
    <p class="intro">Gunakan minimal 8 karakter. Setelah berhasil, Anda dapat masuk dengan kata sandi baru.</p>

    @if ($errors->any())
        <p class="alert" role="alert">{{ $errors->first() }}</p>
    @endif

    <form action="{{ route('password.update') }}" method="POST">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        <div class="field">
            <label for="email">Alamat email</label>
            <input id="email" name="email" type="email" autocomplete="email" value="{{ old('email', $email) }}" required>
        </div>

        <div class="field">
            <label for="password">Kata sandi baru</label>
            <input id="password" name="password" type="password" autocomplete="new-password" placeholder="Minimal 8 karakter" required autofocus>
        </div>

        <div class="field">
            <label for="password_confirmation">Konfirmasi kata sandi baru</label>
            <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" placeholder="Ulangi kata sandi baru" required>
        </div>

        <button class="submit" type="submit">Simpan kata sandi baru</button>
    </form>

    <p class="switch"><a href="{{ route('login') }}">Kembali ke halaman masuk</a></p>
@endsection
