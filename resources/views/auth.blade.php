{{-- Penjelasan: Tampilan formulir akun dan pendaftaran pelanggan. Data di dalam kurung kurawal diisi Laravel ketika halaman dibuka. --}}
{{-- Penjelasan: Pakai kerangka halaman bersama. Isi section ditempatkan di slot layout. --}}
@extends('layout')
@section('title', $register ? 'Daftar' : 'Masuk')
@section('content')
<span class="eyebrow">Akses Servisin</span>
<h1>{{ $register ? 'Daftar pelanggan' : 'Masuk ke Servisin' }}</h1>
<p class="muted">
  {{ $register ? 'Buat akun untuk mendaftarkan motor dan booking servis.' : 'Gunakan akun sesuai peranmu.' }}
</p>

<div class="card" style="max-width: 640px;">
  {{-- Penjelasan: Form mengirim masukan pengguna ke rute register.submit. --}}
<form method="post" action="{{ $register ? route('register.submit') : route('login.submit') }}">
{{-- Penjelasan: Token sesi disertakan agar Laravel dapat memeriksa keaslian pengiriman formulir. --}}
    @csrf

    @if($register)
      <label for="name">Nama</label>
      <input id="name" name="name" value="{{ old('name') }}" required autocomplete="name">

      <label for="phone">Nomor HP</label>
      <input id="phone" name="phone" value="{{ old('phone') }}" required maxlength="20" autocomplete="tel">
    @endif

    <label for="email">Email</label>
    <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="email">

    <label for="password">Kata sandi</label>
    <input
      id="password"
      type="password"
      name="password"
      required
      {{ $register ? 'minlength=8' : '' }}
      autocomplete="{{ $register ? 'new-password' : 'current-password' }}"
    >

    @if($register)
      <label for="password_confirmation">Ulangi kata sandi</label>
      <input
        id="password_confirmation"
        type="password"
        name="password_confirmation"
        required
        autocomplete="new-password"
      >
    @endif

    <div class="actions">
      <button type="submit">{{ $register ? 'Buat akun' : 'Masuk' }}</button>
      <a href="{{ $register ? route('login') : route('register') }}" style="color:#365e82;font-weight:600">
        {{ $register ? 'Sudah punya akun?' : 'Belum punya akun?' }}
      </a>
    </div>
  </form>
</div>
@endsection
