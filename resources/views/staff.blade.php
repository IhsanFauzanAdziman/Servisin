{{-- Penjelasan: Tampilan akun, identitas serta ketersediaan mekanik. Data di dalam kurung kurawal diisi Laravel ketika halaman dibuka. --}}
{{-- Penjelasan: Pakai kerangka halaman bersama. Isi section ditempatkan di slot layout. --}}
@extends('layout')
@section('title','Data mekanik')
@section('content')
<span class="eyebrow">Kasir / Data mekanik</span>
<h1>Data mekanik</h1>

<div class="card">
  <h2>Tambah mekanik</h2>
  {{-- Penjelasan: Form mengirim masukan pengguna ke rute staff.save. --}}
<form method="post" action="{{ route('staff.save') }}">
{{-- Penjelasan: Token sesi disertakan agar Laravel dapat memeriksa keaslian pengiriman formulir. --}}
    @csrf
    <div class="form-grid">
      <div><label>Nama</label><input name="name" value="{{ old('name') }}" required></div>
      <div><label>Email akun</label><input name="email" type="email" value="{{ old('email') }}" required></div>
      <div><label>Nomor HP</label><input name="phone" value="{{ old('phone') }}"></div>
      <div><label>Kata sandi (minimal 8 karakter)</label><input name="password" type="password" minlength="8" required></div>
      <div><label>Ulangi kata sandi</label><input name="password_confirmation" type="password" required></div>
    </div>
    <div class="actions"><button>Simpan mekanik</button></div>
  </form>
</div>

<div class="card">
  <h2>Mekanik terdaftar</h2>
  {{-- Penjelasan: Form mengirim masukan pengguna ke rute staff. --}}
<form method="get" action="{{ route('staff') }}" style="margin-bottom: 16px;">
    <div class="form-grid">
      <div>
        <input name="q" value="{{ $search ?? '' }}" placeholder="Cari nama, email, atau nomor HP mekanik...">
      </div>
      <div style="display: flex; gap: 8px; flex-wrap: wrap;">
        <button type="submit">Cari</button>
        @if(($search ?? '') !== '')
          <a class="btn secondary" href="{{ route('staff') }}">Reset</a>
        @endif
      </div>
    </div>
  </form>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Nama</th>
          <th>Email</th>
          <th>Kontak</th>
          <th>Status</th>
          <th>Tindakan</th>
        </tr>
      </thead>
      <tbody>
{{-- Penjelasan: Tampilkan daftar, atau tampilkan pesan di bagian empty bila tidak ada data pada $mechanics. --}}
        @forelse($mechanics as $m)
          <tr>
            <td>{{ $m->nama_mekanik }}</td>
            <td>{{ $m->user?->email ?? 'Belum punya akun' }}</td>
            <td>{{ $m->no_hp ?? '—' }}</td>
            <td><span class="badge {{ $m->status }}">{{ ucfirst(str_replace('_',' ',$m->status)) }}</span></td>
            <td>
              {{-- Penjelasan: Form mengirim masukan pengguna ke rute staff.status. --}}
<form method="post" action="{{ route('staff.status',$m) }}" style="margin-bottom: 8px;">
{{-- Penjelasan: Token sesi disertakan agar Laravel dapat memeriksa keaslian pengiriman formulir. --}}
                @csrf
                <input type="hidden" name="status" value="{{ $m->status==='tersedia'?'tidak_aktif':'tersedia' }}">
                <button class="secondary">{{ $m->status==='tersedia'?'Nonaktifkan':($m->status==='bekerja'?'Tandai tersedia':'Aktifkan') }}</button>
              </form>
              <details>
                <summary style="cursor: pointer; font-weight: 600; color: #365e82;">Ubah / hapus</summary>
                {{-- Penjelasan: Form mengirim masukan pengguna ke rute staff.update. --}}
<form method="post" action="{{ route('staff.update', $m) }}" style="margin-top: 8px; min-width: 220px;">
{{-- Penjelasan: Token sesi disertakan agar Laravel dapat memeriksa keaslian pengiriman formulir. --}}
                  @csrf
                  @method('PUT')
                  <label>Nama</label>
                  <input name="name" value="{{ $m->nama_mekanik }}" required>
                  <label>Nomor HP</label>
                  <input name="phone" value="{{ $m->no_hp }}">
                  <div class="actions">
                    <button type="submit">Simpan</button>
                  </div>
                </form>
                {{-- Penjelasan: Form mengirim masukan pengguna ke rute staff.delete. --}}
<form method="post" action="{{ route('staff.delete', $m) }}" style="margin-top: 8px;" onsubmit="return confirm('Hapus data mekanik {{ $m->nama_mekanik }}?')">
{{-- Penjelasan: Token sesi disertakan agar Laravel dapat memeriksa keaslian pengiriman formulir. --}}
                  @csrf
                  @method('DELETE')
                  <button type="submit" class="secondary" style="color: #973b3e; border-color: #e6b8ba;">Hapus</button>
                </form>
              </details>
            </td>
          </tr>
        @empty
          <tr><td colspan="5">Belum ada mekanik.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
</div>

{{-- Penjelasan: Tampilkan satu entri untuk setiap baris pada $mechanics. --}}
@foreach($mechanics as $m)
  @if(!$m->id_user)
    <div class="card">
      <h2>Hubungkan akun: {{ $m->nama_mekanik }}</h2>
      <p class="muted">Gunakan email akun mekanik yang sudah ada. Jika belum ada, isi email baru dan kata sandinya.</p>
      {{-- Penjelasan: Form mengirim masukan pengguna ke rute staff.link. --}}
<form method="post" action="{{ route('staff.link',$m) }}">
{{-- Penjelasan: Token sesi disertakan agar Laravel dapat memeriksa keaslian pengiriman formulir. --}}
        @csrf
        <div class="form-grid">
          <div><label>Email akun mekanik</label><input type="email" name="email" required></div>
          <div><label>Kata sandi akun baru</label><input type="password" name="password" minlength="8"></div>
          <div><label>Ulangi kata sandi akun baru</label><input type="password" name="password_confirmation"></div>
        </div>
        <div class="actions"><button>Hubungkan akun</button></div>
      </form>
    </div>
  @endif
@endforeach
@endsection
