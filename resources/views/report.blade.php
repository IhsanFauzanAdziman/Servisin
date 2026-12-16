{{-- Penjelasan: Tampilan rekap pendapatan dan ekspor berdasarkan periode. Data di dalam kurung kurawal diisi Laravel ketika halaman dibuka. --}}
{{-- Penjelasan: Pakai kerangka halaman bersama. Isi section ditempatkan di slot layout. --}}
@extends('layout')
@section('title','Laporan')
@section('content')
<span class="eyebrow">Kasir / Laporan keuangan</span>
<h1>Laporan pendapatan</h1>
<p class="muted">Dihitung dari WO berstatus selesai pada rentang tanggal selesai.</p>

<div class="card no-print">
  {{-- Penjelasan: Form mengirim masukan pengguna ke rute report. --}}
<form method="get" action="{{ route('report') }}">
    <div class="form-grid">
      <div><label>Dari</label><input type="date" name="from" value="{{ request('from') }}"></div>
      <div><label>Sampai</label><input type="date" name="to" value="{{ request('to') }}"></div>
      <div style="align-self:end"><button>Terapkan periode</button></div>
    </div>
  </form>
</div>

<div class="grid">
  <div class="card"><span class="eyebrow">Total pendapatan</span><div class="stat">Rp{{ number_format($orders->sum('total_cost'),0,',','.') }}</div></div>
  <div class="card"><span class="eyebrow">Jasa</span><div class="stat">Rp{{ number_format($orders->sum('service_fee'),0,',','.') }}</div></div>
  <div class="card"><span class="eyebrow">Suku cadang</span><div class="stat">Rp{{ number_format($orders->sum('total_cost')-$orders->sum('service_fee'),0,',','.') }}</div></div>
</div>

<div class="actions no-print">
  <a class="btn secondary" href="{{ route('report.csv',request()->only('from','to')) }}">Unduh CSV (Excel)</a>
  <button class="secondary" onclick="window.print()">Cetak / simpan PDF</button>
</div>

<div class="card">
  <h2>{{ $orders->count() }} transaksi selesai</h2>
  <div class="table-wrap">
    <table>
      <thead>
        <tr><th>WO</th><th>Tanggal selesai</th><th>Plat</th><th>Jasa</th><th>Barang</th><th>Total</th></tr>
      </thead>
      <tbody>
{{-- Penjelasan: Tampilkan daftar, atau tampilkan pesan di bagian empty bila tidak ada data pada $orders. --}}
        @forelse($orders as $o)
          <tr>
            <td>{{ $o->number }}</td>
            <td>{{ $o->completed_at?->format('d/m/Y') ?? '—' }}</td>
            <td>{{ $o->vehicle->license_plate }}</td>
            <td>Rp{{ number_format($o->service_fee,0,',','.') }}</td>
            <td>Rp{{ number_format($o->total_cost-$o->service_fee,0,',','.') }}</td>
            <td><b>Rp{{ number_format($o->total_cost,0,',','.') }}</b></td>
          </tr>
        @empty
          <tr><td colspan="6">Belum ada transaksi selesai.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
</div>
@endsection
