{{-- Penjelasan: Tampilan formulir masuk sesuai peran pengguna. Data di dalam kurung kurawal diisi Laravel ketika halaman dibuka. --}}
@php
    $role = in_array(request('role'), ['pelanggan', 'kasir', 'mekanik'], true) ? request('role') : 'pelanggan';
    $meta = [
        'pelanggan' => [
            'label' => 'Pelanggan',
            'heading' => 'Masuk sebagai pelanggan',
            'subtitle' => 'Masuk untuk memilih kendaraan dan membuat booking servis.',
            'cardTitle' => 'Akun pelanggan',
            'placeholder' => 'nadia@example.com',
            'summary' => 'Booking dan riwayat kendaraan.',
        ],
        'kasir' => [
            'label' => 'Kasir',
            'heading' => 'Masuk sebagai kasir',
            'subtitle' => 'Gunakan akun bengkel untuk membuka ruang kerja kasir.',
            'cardTitle' => 'Akun kasir',
            'placeholder' => 'kasir@servisin.local',
            'summary' => 'Penerimaan, penagihan dan stok.',
        ],
        'mekanik' => [
            'label' => 'Mekanik',
            'heading' => 'Masuk sebagai mekanik',
            'subtitle' => 'Gunakan akun bengkel untuk membuka ruang kerja mekanik.',
            'cardTitle' => 'Akun mekanik',
            'placeholder' => 'mekanik@servisin.local',
            'summary' => 'Penugasan dan catatan pekerjaan.',
        ],
    ][$role];
@endphp
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>{{ $meta['heading'] }} | Servisin</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
*{box-sizing:border-box}
html,body{margin:0;padding:0;min-height:100%;background:#f3f5f6;color:#17202a;font:15px/1.5 'Plus Jakarta Sans',system-ui,-apple-system,'Segoe UI',sans-serif}
a{color:inherit;text-decoration:none}
.topbar{width:100%;background:#ffffff;border-bottom:1px solid #dce2e6;position:sticky;top:0;z-index:10}
.topbar-inner{width:100%;padding:0 clamp(20px,3.2vw,44px);height:78px;display:flex;align-items:center;gap:20px}
.brand{display:inline-flex;align-items:center;flex-shrink:0}
.brand img{display:block;width:164px;height:21px}
.tagline{color:#56636f;font-size:14px;margin-right:auto}
.top-right{display:flex;align-items:center;gap:20px;margin-left:auto}
.top-label{color:#56636f;font-size:14px;font-weight:500}
.shell{display:flex;min-height:calc(100vh - 78px);width:100%}
.sidebar{width:244px;flex-shrink:0;background:#ffffff;border-right:1px solid #dce2e6;padding:30px 22px;display:flex;flex-direction:column}
.side-eyebrow{font-size:11px;font-weight:600;letter-spacing:.11em;text-transform:uppercase;color:#365e82;margin:0 0 6px 10px}
.side-role{font-size:29px;font-weight:600;letter-spacing:-.03em;color:#17202a;margin:0 0 22px 10px;line-height:1.2}
.side-divider{height:1px;background:#dce2e6;margin:0 10px 22px}
.side-nav{display:grid;gap:6px}
.side-nav a{display:flex;align-items:center;height:42px;padding:0 14px;border-radius:6px;font-size:14px;font-weight:600;color:#56636f}
.side-nav a:hover{background:#f3f5f6;color:#17202a}
.side-nav a.active{background:#e7eff6;color:#17202a}
.side-footer{margin-top:auto;padding-top:28px}
.side-footer .side-divider{margin-bottom:20px}
.side-footer-eyebrow{font-size:10px;font-weight:600;letter-spacing:.12em;text-transform:uppercase;color:#56636f;margin:0 0 6px 10px}
.side-footer-title{font-size:16px;font-weight:600;color:#17202a;margin:0 0 0 10px}
.main{flex:1;min-width:0;padding:34px clamp(20px,3.6vw,48px) 60px}
.main-eyebrow{font-size:11px;font-weight:600;letter-spacing:.11em;text-transform:uppercase;color:#365e82;margin:0 0 8px}
.main h1{margin:0 0 10px;font-size:clamp(28px,3vw,44px);font-weight:600;line-height:1.15;letter-spacing:-.04em;color:#17202a}
.main-sub{margin:0 0 28px;font-size:16px;color:#56636f}
.grid{display:grid;grid-template-columns:minmax(0,1.85fr) minmax(260px,1fr);gap:20px;align-items:start}
.panel{background:#ffffff;border-radius:8px;padding:24px}
.panel h2{margin:0 0 20px;font-size:22px;font-weight:600;letter-spacing:-.03em;color:#17202a}
.field{margin-bottom:16px}
.field label{display:block;font-size:12px;font-weight:600;color:#56636f;margin-bottom:6px}
.field input{width:100%;height:42px;background:#f3f5f6;border:1px solid transparent;border-radius:6px;padding:10px 14px;font:15px 'Plus Jakarta Sans',system-ui,sans-serif;color:#17202a}
.field input:focus{outline:none;border-color:#365e82;background:#ffffff}
.error-box{background:#f7eded;color:#844a4c;border-radius:6px;padding:12px 14px;margin-bottom:18px;font-size:14px}
.error-box strong{display:block;margin-bottom:2px}
.actions{display:flex;align-items:center;gap:12px;flex-wrap:wrap;margin-top:22px}
.btn{display:inline-flex;align-items:center;justify-content:center;height:40px;padding:0 16px;border-radius:6px;font:600 14px/1 'Plus Jakarta Sans',system-ui,sans-serif;border:0;cursor:pointer;white-space:nowrap;transition:filter .15s ease}
.btn:hover{filter:brightness(.94)}
.btn:focus-visible{outline:3px solid #436e97;outline-offset:2px}
.btn-dark{background:#17202a;color:#ffffff}
.btn-soft{background:#f3f5f6;color:#17202a}
.btn-accent{background:#c2d9ef;color:#17202a}
.register-link{margin-top:18px;font-size:14px;color:#56636f}
.register-link a{color:#365e82;font-weight:600}
.register-link a:hover{text-decoration:underline}
.summary{background:#1b252f;color:#ffffff;border-radius:8px;padding:24px}
.summary-eyebrow{font-size:11px;font-weight:600;letter-spacing:.1em;text-transform:uppercase;color:#c2d9ef;margin:0 0 8px}
.summary-title{font-size:36px;font-weight:600;letter-spacing:-.04em;line-height:1.15;margin:0 0 12px;color:#ffffff}
.summary p{margin:0 0 20px;font-size:14px;color:#ccd6df}
@media(max-width:960px){
  .shell{flex-direction:column}
  .sidebar{width:100%;border-right:0;border-bottom:1px solid #dce2e6;padding:16px 20px}
  .side-eyebrow,.side-role,.side-divider,.side-footer{display:none}
  .side-nav{display:flex;flex-wrap:wrap;gap:8px}
  .side-nav a{height:36px;padding:0 12px}
  .grid{grid-template-columns:1fr}
}
@media(max-width:640px){
  .tagline,.top-label{display:none}
  .topbar-inner{height:68px}
  .brand img{width:136px;height:auto}
}
</style>
</head>
<body>
<header class="topbar">
  <div class="topbar-inner">
    <a class="brand" href="{{ route('home') }}"><img src="{{ asset('images/figma-logo.svg') }}" alt="Servisin" width="164" height="21"></a>
    <span class="tagline">Sistem servis &amp; suku cadang</span>
    <div class="top-right">
      <span class="top-label">Portal akses</span>
      <a class="btn btn-soft" href="{{ route('home') }}">Pilih peran</a>
    </div>
  </div>
</header>

<div class="shell">
  <aside class="sidebar">
    <p class="side-eyebrow">Portal akses</p>
    <p class="side-role">{{ $meta['label'] }}</p>
    <div class="side-divider"></div>
    <nav class="side-nav" aria-label="Pilih peran masuk">
      <a href="{{ route('login', ['role' => 'pelanggan']) }}" class="{{ $role === 'pelanggan' ? 'active' : '' }}">Pelanggan</a>
      <a href="{{ route('login', ['role' => 'kasir']) }}" class="{{ $role === 'kasir' ? 'active' : '' }}">Kasir</a>
      <a href="{{ route('login', ['role' => 'mekanik']) }}" class="{{ $role === 'mekanik' ? 'active' : '' }}">Mekanik</a>
      <a href="{{ route('check') }}">Cek servis publik</a>
    </nav>
    <div class="side-footer">
      <div class="side-divider"></div>
      <p class="side-footer-eyebrow">Akses publik</p>
      <p class="side-footer-title">Portal Servisin</p>
    </div>
  </aside>

  <main class="main">
    <p class="main-eyebrow">SERVISIN &nbsp;/&nbsp; AKSES</p>
    <h1>{{ $meta['heading'] }}</h1>
    <p class="main-sub">{{ $meta['subtitle'] }}</p>

    <div class="grid">
      <section class="panel">
        <h2>{{ $meta['cardTitle'] }}</h2>
        {{-- Alur: Periksa apakah server mengirim kesalahan validasi agar pengguna tahu isian mana yang perlu diperbaiki. --}}
        @if($errors->any())
          <div class="error-box" role="alert">
            <strong>Gagal masuk</strong>
            {{ $errors->first() }}
          </div>
        @endif
        {{-- Penjelasan: Form mengirim masukan pengguna ke rute login.submit. --}}
<form method="post" action="{{ route('login.submit') }}">
{{-- Penjelasan: Token sesi disertakan agar Laravel dapat memeriksa keaslian pengiriman formulir. --}}
          @csrf
          <input type="hidden" name="login_role" value="{{ $role }}">
          <div class="field">
            <label for="email">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" placeholder="{{ $meta['placeholder'] }}" required autocomplete="email" autofocus>
          </div>
          <div class="field">
            <label for="password">Kata sandi</label>
            <input id="password" type="password" name="password" placeholder="••••••••••••" required autocomplete="current-password">
          </div>
          <div class="actions">
            <button type="submit" class="btn btn-dark">Masuk</button>
            <a class="btn btn-soft" href="{{ route('home') }}">Ganti peran</a>
          </div>
        </form>
        @if($role === 'pelanggan')
          <p class="register-link">Belum punya akun? <a href="{{ route('register') }}">Daftar pelanggan</a></p>
        @endif
      </section>

      <aside class="summary">
        <p class="summary-eyebrow">Akses Servisin</p>
        <p class="summary-title">{{ $meta['label'] }}</p>
        <p>{{ $meta['summary'] }}</p>
        <a class="btn btn-accent" href="{{ route('check') }}">Cek servis publik</a>
      </aside>
    </div>
  </main>
</div>
</body>
</html>