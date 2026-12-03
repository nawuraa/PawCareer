@extends('layouts.guest')

@section('title', 'Lupa Kata Sandi | PawCareer')

@section('content')
    <span class="eyebrow">Lupa kata sandi</span>
    <h2>Atur ulang kata sandi</h2>
    <p class="intro">Masukkan email akun Anda. Kami akan mengirimkan tautan untuk membuat kata sandi baru.</p>

    @if (session('status'))
        <p class="alert" role="status">{{ session('status') }}</p>
    @endif
    @if ($errors->any())
        <p class="alert" role="alert">{{ $errors->first() }}</p>
    @endif

    <form action="{{ route('password.email') }}" method="POST">
        @csrf
        <div class="field">
            <label for="email">Alamat email</label>
            <input id="email" name="email" type="email" autocomplete="email" value="{{ old('email') }}" placeholder="nama@email.com" required autofocus>
        </div>

        <button class="submit" type="submit">Kirim tautan atur ulang</button>
    </form>

    <p class="switch">Ingat kata sandi Anda? <a href="{{ route('login') }}">Kembali ke halaman masuk</a></p>
@endsection
