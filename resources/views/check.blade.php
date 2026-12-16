{{-- Penjelasan: Tampilan pencarian status servis berdasarkan plat. Data di dalam kurung kurawal diisi Laravel ketika halaman dibuka. --}}
{{-- Penjelasan: Pakai kerangka halaman bersama. Isi section ditempatkan di slot layout. --}}
@extends('layout')
@section('title','Cek servis')
@section('content')
<span class="eyebrow">Publik / Cek servis</span>
<h1>Cek servis kendaraan</h1>
<p class="muted">Masukkan plat nomor untuk melihat status dan riwayat perawatan.</p>

<div class="card">
  {{-- Penjelasan: Form mengirim masukan pengguna ke rute check. --}}
<form method="get" action="{{ route('check') }}">
    <div class="form-grid">
      <div><label>Plat nomor</label><input name="plate" value="{{ $plate }}" placeholder="B 4821 TMR" required></div>
      <div style="align-self:end"><button>Cari kendaraan</button></div>
    </div>
  </form>
</div>

@if($plate)
  <div class="card">
    @if(!$vehicle)
      <h2>Belum ditemukan</h2>
      <p>Plat {{ $plate }} belum terdaftar.</p>
    @else
      <h2>{{ $vehicle->brand }} {{ $vehicle->model }} · {{ $vehicle->license_plate }}</h2>
      <div class="table-wrap">
        <table>
          <thead>
            <tr><th>Nomor WO</th><th>Tanggal</th><th>Status</th><th>Mekanik</th><th>Keluhan</th><th>Total selesai</th></tr>
          </thead>
          <tbody>
{{-- Penjelasan: Tampilkan daftar, atau tampilkan pesan di bagian empty bila tidak ada data pada $vehicle->orders. --}}
            @forelse($vehicle->orders as $o)
              <tr>
                <td>{{ $o->number }}</td>
                <td>{{ $o->service_date?->format('d/m/Y') ?? '—' }}</td>
                <td><span class="badge {{ $o->status }}">{{ ucfirst(str_replace('_',' ',$o->status)) }}</span></td>
                <td>{{ $o->mechanic?->name ?? 'Belum ditugaskan' }}</td>
                <td>{{ $o->complaint }}</td>
                <td>{{ $o->status==='selesai'?'Rp'.number_format($o->total_cost,0,',','.'):'—' }}</td>
              </tr>
            @empty
              <tr><td colspan="6">Belum ada servis.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    @endif
  </div>
@endif
@endsection
