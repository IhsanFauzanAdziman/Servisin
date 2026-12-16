{{-- Penjelasan: Tampilan portal pemilihan ruang kerja bengkel. Data di dalam kurung kurawal diisi Laravel ketika halaman dibuka. --}}
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Pilih peran | Servisin</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
*{box-sizing:border-box}
html,body{margin:0;padding:0;min-height:100%;background:#ffffff;color:#17202a;font:15px/1.5 'Plus Jakarta Sans',system-ui,-apple-system,'Segoe UI',sans-serif}
a{color:inherit;text-decoration:none}
.topbar{width:100%;background:#ffffff;border-bottom:1px solid #dce2e6;position:sticky;top:0;z-index:10}
.topbar-inner{width:100%;padding:0 clamp(20px,4.4vw,64px);height:78px;display:flex;align-items:center;gap:20px}
.brand{display:inline-flex;align-items:center;flex-shrink:0}
.brand img{display:block;width:164px;height:21px}
.tagline{color:#56636f;font-size:14px;margin-right:auto}
.top-actions{display:flex;align-items:center;gap:10px;margin-left:auto}
.btn{display:inline-flex;align-items:center;justify-content:center;height:40px;padding:0 16px;border-radius:6px;font-size:14px;font-weight:600;white-space:nowrap;border:1px solid transparent;transition:filter .15s ease}
.btn:hover{filter:brightness(.94)}
.btn:focus-visible{outline:3px solid #436e97;outline-offset:2px}
.btn-dark{background:#17202a;color:#ffffff}
.btn-soft{background:#f3f5f6;color:#17202a}
.hero{width:100%;background:#10161c;color:#ffffff;position:relative;overflow:hidden;min-height:354px;display:flex;align-items:center}
.hero-bg{position:absolute;top:0;right:0;bottom:0;width:62%;background-image:url('{{ asset('images/figma-photo.jpg') }}');background-size:cover;background-position:center;pointer-events:none}
.hero-bg::before{content:"";position:absolute;inset:0;background:linear-gradient(90deg,#10161c 0%,rgba(16,22,28,.82) 22%,rgba(16,22,28,.12) 60%,rgba(16,22,28,0) 100%)}
.hero-inner{position:relative;z-index:1;width:100%;padding:52px clamp(20px,4.4vw,64px)}
.hero-copy{max-width:650px}
.hero-eyebrow{font-size:12px;font-weight:600;letter-spacing:.13em;text-transform:uppercase;color:#c2d9ef;margin:0 0 14px}
.hero h1{margin:0 0 18px;font-size:clamp(36px,4.5vw,64px);font-weight:600;line-height:1.15;letter-spacing:-.04em;color:#ffffff}
.hero p{margin:0;font-size:clamp(16px,1.4vw,19px);color:#cbd4db}
.section{width:100%;padding:48px clamp(20px,4.4vw,64px) 56px}
.section-head{margin-bottom:28px}
.section-head h2{margin:0 0 8px;font-size:clamp(28px,2.5vw,36px);font-weight:600;letter-spacing:-.03em;color:#17202a}
.section-head p{margin:0;font-size:16px;color:#56636f}
.roles-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:20px}
.role-card{background:#f3f5f6;border-radius:8px;padding:26px;display:flex;flex-direction:column;min-height:264px}
.role-eyebrow{font-size:11px;font-weight:600;letter-spacing:.1em;text-transform:uppercase;color:#365e82;margin:0 0 10px}
.role-card h3{margin:0 0 14px;font-size:32px;font-weight:600;line-height:1.15;letter-spacing:-.03em;color:#17202a}
.role-card p{margin:0 0 24px;font-size:16px;line-height:1.35;color:#56636f;flex:1}
.role-actions{display:flex;align-items:center;gap:14px;flex-wrap:wrap}
.role-link{font-size:14px;font-weight:600;color:#365e82}
.role-link:hover{text-decoration:underline}
.footer{width:100%;padding:0 clamp(20px,4.4vw,64px) 36px}
.footer-inner{border-top:1px solid #dce2e6;padding-top:20px;display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap}
.footer-brand{font-size:12px;font-weight:600;letter-spacing:.15em;color:#56636f}
.footer-note{font-size:14px;color:#56636f}
@media(max-width:960px){
  .roles-grid{grid-template-columns:1fr}
  .hero-bg{width:100%;opacity:.28}
  .hero-bg::before{background:linear-gradient(180deg,rgba(16,22,28,.75) 0%,rgba(16,22,28,.9) 100%)}
}
@media(max-width:640px){
  .tagline{display:none}
  .topbar-inner{height:68px;gap:12px}
  .brand img{width:136px;height:auto}
}
</style>
</head>
<body>
<header class="topbar">
  <div class="topbar-inner">
    <a class="brand" href="{{ route('home') }}"><img src="{{ asset('images/figma-logo.svg') }}" alt="Servisin" width="164" height="21"></a>
    <span class="tagline">Sistem servis &amp; suku cadang</span>
    <div class="top-actions">
      <a class="btn btn-soft" href="{{ route('check') }}">Cek servis tanpa login</a>
      @auth
        <a class="btn btn-dark" href="{{ auth()->user()->role === 'pelanggan' ? route('dashboard') : route('orders') }}">Buka ruang kerja</a>
      @endauth
    </div>
  </div>
</header>

<section class="hero">
  <div class="hero-bg" aria-hidden="true"></div>
  <div class="hero-inner">
    <div class="hero-copy">
      <p class="hero-eyebrow">SERVISIN &nbsp;/&nbsp; PORTAL BENGKEL</p>
      <h1>Satu bengkel.<br>Tiga ruang kerja.</h1>
      <p>Pilih akses sesuai peranmu.</p>
    </div>
  </div>
</section>

<main class="section">
  <div class="section-head">
    <h2>Pilih ruang kerja</h2>
    <p>Setiap peran memiliki menu dan akses kerja sendiri.</p>
  </div>
  <div class="roles-grid">
    <article class="role-card">
      <p class="role-eyebrow">Pemilik kendaraan</p>
      <h3>Pelanggan</h3>
      <p>Booking, cek status servis, dan lihat riwayat perawatan motormu.</p>
      <div class="role-actions">
        <a class="btn btn-dark" href="{{ route('login', ['role' => 'pelanggan']) }}">Masuk pelanggan</a>
        <a class="role-link" href="{{ route('register') }}">Daftar baru</a>
      </div>
    </article>

    <article class="role-card">
      <p class="role-eyebrow">Operasional bengkel</p>
      <h3>Kasir</h3>
      <p>Terima kendaraan, tugaskan mekanik, kelola stok, dan finalisasi biaya.</p>
      <div class="role-actions">
        <a class="btn btn-dark" href="{{ route('login', ['role' => 'kasir']) }}">Masuk kasir</a>
      </div>
    </article>

    <article class="role-card">
      <p class="role-eyebrow">Area teknisi</p>
      <h3>Mekanik</h3>
      <p>Buka penugasan, catat pekerjaan, dan kirim rincian servis ke kasir.</p>
      <div class="role-actions">
        <a class="btn btn-dark" href="{{ route('login', ['role' => 'mekanik']) }}">Masuk mekanik</a>
      </div>
    </article>
  </div>
</main>

<footer class="footer">
  <div class="footer-inner">
    <span class="footer-brand">SERVISIN</span>
    <span class="footer-note">Servis &amp; perawatan motor</span>
  </div>
</footer>
</body>
</html>
