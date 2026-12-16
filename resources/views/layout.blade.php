{{-- Penjelasan: Tampilan kerangka halaman bersama, navigasi, pesan validasi dan gaya tampilan. Data di dalam kurung kurawal diisi Laravel ketika halaman dibuka. --}}
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Servisin — @yield('title', 'Portal Bengkel')</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <style>
    * {
      box-sizing: border-box;
    }
    html, body {
      margin: 0;
      padding: 0;
      min-height: 100%;
      background: #f3f5f6;
      color: #17202a;
      font: 15px/1.55 'Plus Jakarta Sans', system-ui, -apple-system, 'Segoe UI', sans-serif;
    }
    a {
      color: inherit;
      text-decoration: none;
    }
    header {
      background: #ffffff;
      border-bottom: 1px solid #dce2e6;
      position: sticky;
      top: 0;
      z-index: 10;
      width: 100%;
    }
    header nav {
      width: 100%;
      max-width: none;
      margin: 0;
      padding: 0 clamp(20px, 3.2vw, 44px);
      height: 78px;
      display: flex;
      align-items: center;
      gap: 20px;
    }
    header nav .logo {
      display: inline-flex;
      align-items: center;
      flex-shrink: 0;
    }
    header nav .logo img {
      display: block;
      width: 164px;
      height: 21px;
    }
    header nav .tagline {
      margin-right: auto;
      color: #56636f;
      font-size: 14px;
    }
    header nav .top-right {
      display: flex;
      align-items: center;
      gap: 16px;
      margin-left: auto;
    }
    header nav .top-label {
      color: #56636f;
      font-size: 14px;
      font-weight: 500;
    }
    .shell {
      display: flex;
      min-height: calc(100vh - 78px);
      width: 100%;
    }
    .sidebar {
      width: 244px;
      flex-shrink: 0;
      background: #ffffff;
      border-right: 1px solid #dce2e6;
      padding: 30px 22px;
      display: flex;
      flex-direction: column;
    }
    .sidebar .side-title {
      font-size: 11px;
      font-weight: 700;
      letter-spacing: 0.11em;
      text-transform: uppercase;
      color: #365e82;
      margin: 0 0 6px 10px;
    }
    .sidebar .side-user {
      font-size: 28px;
      font-weight: 700;
      letter-spacing: -0.03em;
      color: #17202a;
      margin: 0 0 22px 10px;
      line-height: 1.2;
    }
    .side-divider {
      height: 1px;
      background: #dce2e6;
      margin: 0 10px 22px;
    }
    .side-group {
      display: grid;
      gap: 6px;
    }
    .side-group a {
      display: flex;
      align-items: center;
      min-height: 42px;
      padding: 8px 14px;
      border-radius: 6px;
      font-size: 14px;
      font-weight: 600;
      color: #56636f;
    }
    .side-group a:hover {
      background: #f3f5f6;
      color: #17202a;
    }
    .side-group a.active {
      background: #e7eff6;
      color: #17202a;
    }
    .side-footer {
      margin-top: auto;
      padding-top: 28px;
    }
    .side-footer .side-divider {
      margin-bottom: 20px;
    }
    .side-footer-eyebrow {
      font-size: 10px;
      font-weight: 700;
      letter-spacing: 0.12em;
      text-transform: uppercase;
      color: #56636f;
      margin: 0 0 6px 10px;
    }
    .side-footer-title {
      font-size: 16px;
      font-weight: 600;
      color: #17202a;
      margin: 0 0 0 10px;
    }
    main {
      flex: 1;
      min-width: 0;
      width: 100%;
      max-width: none;
      margin: 0;
      padding: 36px clamp(20px, 3.6vw, 48px) 72px;
    }
    h1 {
      font-size: clamp(28px, 3vw, 40px);
      font-weight: 700;
      letter-spacing: -0.03em;
      line-height: 1.15;
      margin: 6px 0 8px;
    }
    h2 {
      font-size: 21px;
      font-weight: 700;
      letter-spacing: -0.02em;
      margin: 0 0 18px;
    }
    h3 {
      font-size: 16px;
      font-weight: 700;
      margin: 18px 0 10px;
    }
    p.muted, .muted {
      color: #56636f;
    }
    .eyebrow {
      display: inline-block;
      text-transform: uppercase;
      color: #365e82;
      letter-spacing: 0.11em;
      font-size: 11px;
      font-weight: 700;
    }
    .grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
      gap: 18px;
      margin: 20px 0;
    }
    .card {
      background: #ffffff;
      border: 1px solid #e5e9ee;
      border-radius: 8px;
      padding: 24px;
      margin: 20px 0;
    }
    .grid .card {
      margin: 0;
    }
    .btn, button {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      min-height: 40px;
      background: #17202a;
      border: 1px solid #17202a;
      color: #ffffff;
      border-radius: 6px;
      padding: 8px 16px;
      cursor: pointer;
      font: 600 14px/1 'Plus Jakarta Sans', system-ui, sans-serif;
      white-space: nowrap;
      transition: filter 0.15s ease;
    }
    .btn.soft {
      background: #f3f5f6;
      border-color: #f3f5f6;
      color: #17202a;
    }
    .btn.secondary, button.secondary {
      background: #ffffff;
      color: #17202a;
      border-color: #cdd5df;
    }
    .btn:hover, button:hover {
      filter: brightness(0.93);
    }
    input, select, textarea {
      border: 1px solid #d6dde4;
      border-radius: 6px;
      background: #f3f5f6;
      color: #17202a;
      padding: 10px 12px;
      font: inherit;
      width: 100%;
      min-height: 42px;
    }
    input:focus, select:focus, textarea:focus {
      outline: none;
      border-color: #365e82;
      background: #ffffff;
    }
    textarea {
      min-height: 88px;
    }
    label {
      display: block;
      font-size: 13px;
      font-weight: 600;
      color: #384956;
      margin: 12px 0 6px;
    }
    .form-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
      gap: 12px 16px;
    }
    .actions {
      display: flex;
      gap: 10px;
      align-items: center;
      flex-wrap: wrap;
      margin-top: 18px;
    }
    .table-wrap {
      overflow-x: auto;
    }
    table {
      width: 100%;
      border-collapse: collapse;
      min-width: 580px;
    }
    th, td {
      text-align: left;
      border-bottom: 1px solid #e8ebef;
      padding: 12px 10px;
      vertical-align: top;
    }
    th {
      font-size: 12px;
      text-transform: uppercase;
      letter-spacing: 0.06em;
      color: #667583;
    }
    .badge {
      display: inline-block;
      padding: 4px 10px;
      border-radius: 20px;
      background: #eff3f7;
      color: #395570;
      font-size: 12px;
      font-weight: 700;
    }
    .badge.selesai, .badge.tersedia {
      background: #eaf2ee;
      color: #396956;
    }
    .badge.dikerjakan, .badge.menunggu_pembayaran, .badge.bekerja {
      background: #ebf1f6;
      color: #385d80;
    }
    .badge.menunggu {
      background: #f5f0e6;
      color: #725d37;
    }
    .badge.tidak_aktif, .badge.dibatalkan {
      background: #fdebec;
      color: #973b3e;
    }
    .alert {
      padding: 14px 18px;
      border-radius: 8px;
      background: #e6f3ea;
      color: #215f3d;
      margin: 0 0 18px;
    }
    .alert.error {
      background: #fdebec;
      color: #973b3e;
    }
    .small {
      font-size: 13px;
    }
    .inline {
      display: inline;
    }
    .inline select, .inline input {
      width: auto;
      min-width: 115px;
    }
    .stack {
      display: grid;
      gap: 10px;
    }
    .stat {
      font-size: 28px;
      font-weight: 700;
    }
    .divider {
      border-top: 1px solid #e5e9ee;
      margin: 24px 0;
    }
    nav[role="navigation"] {
      margin-top: 20px;
      padding: 0;
      max-width: none;
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap: 12px;
      font-size: 14px;
    }
    nav[role="navigation"] svg {
      width: 16px;
      height: 16px;
      vertical-align: middle;
    }
    nav[role="navigation"] a,
    nav[role="navigation"] span[aria-current="page"] > span {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      min-width: 34px;
      height: 34px;
      padding: 0 10px;
      border: 1px solid #d6dde4;
      border-radius: 6px;
      background: #ffffff;
    }
    nav[role="navigation"] span[aria-current="page"] > span {
      background: #17202a;
      color: #ffffff;
      border-color: #17202a;
    }
    nav[role="navigation"] .hidden {
      display: none;
    }
    @media (max-width: 960px) {
      .shell {
        flex-direction: column;
      }
      .sidebar {
        width: 100%;
        border-right: 0;
        border-bottom: 1px solid #dce2e6;
        padding: 16px 20px;
      }
      .sidebar .side-title,
      .sidebar .side-user,
      .sidebar .side-divider,
      .sidebar .side-footer {
        display: none;
      }
      .side-group {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
      }
      .side-group a {
        min-height: 36px;
        padding: 6px 12px;
      }
    }
    @media (max-width: 640px) {
      header nav {
        height: 68px;
        padding: 0 16px;
      }
      header nav .tagline,
      header nav .top-label {
        display: none;
      }
      header nav .logo img {
        width: 136px;
        height: auto;
      }
      main {
        padding: 24px 16px 60px;
      }
      .card {
        padding: 18px;
      }
    }
    @media print {
      header, .sidebar, .print-action, .no-print {
        display: none !important;
      }
      body {
        background: #ffffff;
      }
      main {
        margin: 0 !important;
        padding: 0 !important;
        max-width: none !important;
      }
      .card {
        box-shadow: none;
        border: 1px solid #d6dde4;
      }
    }
  </style>
</head>
<body>
  <header>
    <nav>
      <a class="logo" href="{{ route('home') }}">
        <img src="{{ asset('images/figma-logo.svg') }}" alt="Servisin" width="164" height="21">
      </a>
      <span class="tagline">Sistem servis &amp; suku cadang</span>
      <div class="top-right">
        @auth
          <span class="top-label">{{ auth()->user()->name }} · {{ ucfirst(auth()->user()->role) }}</span>
          {{-- Penjelasan: Form mengirim masukan pengguna ke rute logout. --}}
<form method="post" action="{{ route('logout') }}">
{{-- Penjelasan: Token sesi disertakan agar Laravel dapat memeriksa keaslian pengiriman formulir. --}}
            @csrf
            <button type="submit" class="secondary">Keluar</button>
          </form>
        @else
          <span class="top-label">Portal akses</span>
          <a class="btn soft" href="{{ route('home') }}">Pilih peran</a>
        @endauth
      </div>
    </nav>
  </header>

  <div class="shell">
    <aside class="sidebar">
      @auth
        <div class="side-title">Ruang kerja</div>
        <div class="side-user">{{ ucfirst(auth()->user()->role) }}</div>
        <div class="side-divider"></div>
        <nav class="side-group" aria-label="Menu ruang kerja">
          @if(auth()->user()->role === 'pelanggan')
            <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'active' : '' }}">Ringkasan</a>
            <a href="{{ route('dashboard') }}#booking">Booking servis</a>
            <a href="{{ route('vehicles') }}" class="{{ request()->routeIs('vehicles') ? 'active' : '' }}">Kendaraan</a>
            <a href="{{ route('dashboard') }}#riwayat">Riwayat servis</a>
            <a href="{{ route('check') }}" class="{{ request()->routeIs('check') ? 'active' : '' }}">Cek servis publik</a>
          @elseif(auth()->user()->role === 'mekanik')
            <a href="{{ route('orders') }}" class="{{ request()->routeIs('orders') ? 'active' : '' }}">Tugas saya</a>
            <a href="{{ route('check') }}" class="{{ request()->routeIs('check') ? 'active' : '' }}">Cek servis publik</a>
          @else
            <a href="{{ route('orders') }}" class="{{ request()->routeIs('orders') ? 'active' : '' }}">Antrean &amp; WO</a>
            <a href="{{ route('vehicles') }}" class="{{ request()->routeIs('vehicles') ? 'active' : '' }}">Data kendaraan</a>
            <a href="{{ route('staff') }}" class="{{ request()->routeIs('staff') ? 'active' : '' }}">Data mekanik</a>
            <a href="{{ route('parts') }}" class="{{ request()->routeIs('parts') ? 'active' : '' }}">Stok suku cadang</a>
            <a href="{{ route('analytics') }}" class="{{ request()->routeIs('analytics') ? 'active' : '' }}">Analitik bisnis</a>
            <a href="{{ route('forecast') }}" class="{{ request()->routeIs('forecast') ? 'active' : '' }}">Prediksi</a>
            <a href="{{ route('report') }}" class="{{ request()->routeIs('report') ? 'active' : '' }}">Laporan keuangan</a>
          @endif
        </nav>
      @else
        <div class="side-title">Portal akses</div>
        <div class="side-user">{{ request()->routeIs('check') ? 'Cek servis' : (request()->routeIs('register') ? 'Daftar' : 'Akses') }}</div>
        <div class="side-divider"></div>
        <nav class="side-group" aria-label="Pilih peran masuk">
          <a href="{{ route('login', ['role' => 'pelanggan']) }}">Pelanggan</a>
          <a href="{{ route('login', ['role' => 'kasir']) }}">Kasir</a>
          <a href="{{ route('login', ['role' => 'mekanik']) }}">Mekanik</a>
          <a href="{{ route('check') }}" class="{{ request()->routeIs('check') ? 'active' : '' }}">Cek servis publik</a>
        </nav>
        <div class="side-footer">
          <div class="side-divider"></div>
          <p class="side-footer-eyebrow">Akses publik</p>
          <p class="side-footer-title">Portal Servisin</p>
        </div>
      @endauth
    </aside>

    <main>
      @if(session('ok'))
        <div class="alert">{{ session('ok') }}</div>
      @endif

      {{-- Alur: Periksa apakah server mengirim kesalahan validasi agar pengguna tahu isian mana yang perlu diperbaiki. --}}
      @if($errors->any())
        <div class="alert error">
          <strong>Periksa kembali input:</strong>
          <ul>
            @foreach($errors->all() as $error)
              <li>{{ $error }}</li>
            @endforeach
          </ul>
        </div>
      @endif

      {{-- Alur: Layout menyediakan tempat untuk isi section dari halaman yang sedang dibuka. --}}
      @yield('content')
    </main>
  </div>

  @stack('scripts')
</body>
</html>
