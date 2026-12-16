{{-- Penjelasan: Tampilan pendaftaran, pencarian dan perubahan kendaraan. Data di dalam kurung kurawal diisi Laravel ketika halaman dibuka. --}}
{{-- Penjelasan: Pakai kerangka halaman bersama. Isi section ditempatkan di slot layout. --}}
@extends('layout')
@section('title', 'Kendaraan')
@section('content')
<span class="eyebrow">Servisin / Kendaraan</span>
<h1>Data kendaraan</h1>

<div class="card">
  <h2>Daftarkan motor</h2>
  {{-- Penjelasan: Form mengirim masukan pengguna ke rute vehicles.save. --}}
<form method="post" action="{{ route('vehicles.save') }}">
{{-- Penjelasan: Token sesi disertakan agar Laravel dapat memeriksa keaslian pengiriman formulir. --}}
    @csrf
    <div class="form-grid">
      <div>
        <label for="owner_name">Nama pemilik</label>
        <input
          id="owner_name"
          name="owner_name"
          value="{{ old('owner_name', auth()->user()->role === 'pelanggan' ? auth()->user()->name : '') }}"
          required
        >
      </div>
      <div>
        <label for="phone">Nomor HP pemilik</label>
        <input
          id="phone"
          name="phone"
          value="{{ old('phone', auth()->user()->role === 'pelanggan' ? auth()->user()->customerProfile?->no_hp : '') }}"
          maxlength="20"
          required
        >
      </div>
      <div>
        <label for="license_plate">Plat nomor</label>
        <input
          id="license_plate"
          name="license_plate"
          value="{{ old('license_plate') }}"
          required
          placeholder="B 4821 TMR"
        >
      </div>
      <div>
        <label for="brand">Merek</label>
        <input
          id="brand"
          name="brand"
          value="{{ old('brand') }}"
          required
          placeholder="Honda"
        >
      </div>
      <div>
        <label for="model">Model</label>
        <input
          id="model"
          name="model"
          value="{{ old('model') }}"
          placeholder="Vario 160"
        >
      </div>
      <div>
        <label for="year">Tahun</label>
        <input
          id="year"
          type="number"
          name="year"
          value="{{ old('year') }}"
          min="1950"
          max="2100"
        >
      </div>
    </div>
    <div class="actions">
      <button type="submit">Simpan kendaraan</button>
    </div>
  </form>
</div>

<div class="card">
  <h2>Kendaraan terdaftar</h2>
  {{-- Penjelasan: Form mengirim masukan pengguna ke rute vehicles. --}}
<form method="get" action="{{ route('vehicles') }}" style="margin-bottom: 16px;">
    <div class="form-grid">
      <div>
        <input name="q" value="{{ $search ?? '' }}" placeholder="Cari plat, merek, tipe, atau pemilik...">
      </div>
      <div style="display: flex; gap: 8px; flex-wrap: wrap;">
        <button type="submit">Cari</button>
        @if(($search ?? '') !== '')
          <a class="btn secondary" href="{{ route('vehicles') }}">Reset</a>
        @endif
      </div>
    </div>
  </form>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Plat</th>
          <th>Motor</th>
          <th>Tahun</th>
          <th>Pemilik</th>
          <th>Tindakan</th>
        </tr>
      </thead>
      <tbody>
{{-- Penjelasan: Tampilkan daftar, atau tampilkan pesan di bagian empty bila tidak ada data pada $vehicles. --}}
        @forelse($vehicles as $v)
          <tr>
            <td><b>{{ $v->license_plate }}</b></td>
            <td>{{ $v->brand }} {{ $v->model }}</td>
            <td>{{ $v->year ?? '—' }}</td>
            <td>{{ $v->owner_name }}</td>
            <td>
              <details>
                <summary style="cursor: pointer; font-weight: 600; color: #365e82;">Ubah / hapus</summary>
                {{-- Penjelasan: Form mengirim masukan pengguna ke rute vehicles.update. --}}
<form method="post" action="{{ route('vehicles.update', $v) }}" style="margin-top: 8px; min-width: 240px;">
{{-- Penjelasan: Token sesi disertakan agar Laravel dapat memeriksa keaslian pengiriman formulir. --}}
                  @csrf
                  @method('PUT')
                  <label>Plat nomor</label>
                  <input name="license_plate" value="{{ $v->license_plate }}" required>
                  <label>Merek</label>
                  <input name="brand" value="{{ $v->brand }}" required>
                  <label>Model</label>
                  <input name="model" value="{{ $v->model }}">
                  <label>Tahun</label>
                  <input type="number" name="year" value="{{ $v->year }}" min="1950" max="2100">
                  <div class="actions">
                    <button type="submit">Simpan</button>
                  </div>
                </form>
                {{-- Penjelasan: Form mengirim masukan pengguna ke rute vehicles.delete. --}}
<form method="post" action="{{ route('vehicles.delete', $v) }}" style="margin-top: 8px;" onsubmit="return confirm('Hapus kendaraan {{ $v->license_plate }}?')">
{{-- Penjelasan: Token sesi disertakan agar Laravel dapat memeriksa keaslian pengiriman formulir. --}}
                  @csrf
                  @method('DELETE')
                  <button type="submit" class="secondary" style="color: #973b3e; border-color: #e6b8ba;">Hapus</button>
                </form>
              </details>
            </td>
          </tr>
        @empty
          <tr>
            <td colspan="5">Belum ada kendaraan.</td>
          </tr>
        @endforelse
      </tbody>
    </table>
  </div>
  {{ $vehicles->links() }}
</div>
@endsection
