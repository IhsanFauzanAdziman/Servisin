{{-- Penjelasan: Tampilan persediaan, restock dan riwayat mutasi barang. Data di dalam kurung kurawal diisi Laravel ketika halaman dibuka. --}}
{{-- Penjelasan: Pakai kerangka halaman bersama. Isi section ditempatkan di slot layout. --}}
@extends('layout')
@section('title','Suku cadang')
@section('content')
<span class="eyebrow">Kasir / Stok</span>
<h1>Suku cadang</h1>
<p class="muted">Stok baru berkurang saat kasir menyelesaikan WO.</p>

<div class="card">
  <h2>Tambah barang</h2>
  {{-- Penjelasan: Form mengirim masukan pengguna ke rute parts.save. --}}
<form method="post" action="{{ route('parts.save') }}">
{{-- Penjelasan: Token sesi disertakan agar Laravel dapat memeriksa keaslian pengiriman formulir. --}}
    @csrf
    <div class="form-grid">
      <div><label>Kode barang</label><input name="code" value="{{ old('code') }}" required></div>
      <div><label>Nama</label><input name="name" value="{{ old('name') }}" required></div>
      <div><label>Stok awal</label><input name="stock" type="number" min="0" value="{{ old('stock', 0) }}" required></div>
      <div><label>Batas minimum</label><input name="min_stock" type="number" min="0" value="{{ old('min_stock', 3) }}" required></div>
      <div><label>Harga (Rp)</label><input name="price" type="number" min="0" value="{{ old('price') }}" required></div>
    </div>
    <div class="actions"><button>Simpan barang</button></div>
  </form>
</div>

<div class="card no-print">
  {{-- Penjelasan: Form mengirim masukan pengguna ke rute parts. --}}
<form method="get" action="{{ route('parts') }}">
    <div class="form-grid">
      <div>
        <input name="q" value="{{ $search ?? '' }}" placeholder="Cari kode atau nama suku cadang...">
      </div>
      <div style="display: flex; gap: 8px; flex-wrap: wrap;">
        <button type="submit">Cari</button>
        @if(($search ?? '') !== '')
          <a class="btn secondary" href="{{ route('parts') }}">Reset</a>
        @endif
      </div>
    </div>
  </form>
</div>

<div class="grid">
{{-- Penjelasan: Tampilkan daftar, atau tampilkan pesan di bagian empty bila tidak ada data pada $parts. --}}
  @forelse($parts as $p)
    <div class="card">
      <span class="eyebrow">{{ $p->code }}</span>
      <h2>{{ $p->name }}</h2>
      <p class="stat" style="margin-bottom:0">{{ $p->stock }} unit @if($p->stock<=$p->min_stock)<span class="badge menunggu">Perlu restock</span>@endif</p>
      <p>Rp{{ number_format($p->price,0,',','.') }} · minimum {{ $p->min_stock }}</p>
      {{-- Penjelasan: Form mengirim masukan pengguna ke rute parts.restock. --}}
<form method="post" action="{{ route('parts.restock',$p) }}">
{{-- Penjelasan: Token sesi disertakan agar Laravel dapat memeriksa keaslian pengiriman formulir. --}}
        @csrf
        <div class="actions">
          <input style="width:120px" name="qty" type="number" min="1" value="1" required>
          <button>+ Restock</button>
        </div>
      </form>
      <details style="margin-top:20px">
        <summary style="cursor: pointer; font-weight: 600; color: #365e82;">Edit / hapus barang</summary>
        {{-- Penjelasan: Form mengirim masukan pengguna ke rute parts.save. --}}
<form method="post" action="{{ route('parts.save') }}">
{{-- Penjelasan: Token sesi disertakan agar Laravel dapat memeriksa keaslian pengiriman formulir. --}}
          @csrf
          <input type="hidden" name="id" value="{{ $p->id_suku_cadang }}">
          <label>Kode</label><input name="code" value="{{ $p->code }}" required>
          <label>Nama</label><input name="name" value="{{ $p->name }}" required>
          <label>Harga</label><input type="number" name="price" value="{{ $p->price }}" min="0" required>
          <label>Stok minimum</label><input type="number" name="min_stock" value="{{ $p->min_stock }}" min="0" required>
          <div class="actions"><button>Simpan perubahan</button></div>
        </form>
        {{-- Penjelasan: Form mengirim masukan pengguna ke rute parts.delete. --}}
<form method="post" action="{{ route('parts.delete', $p) }}" style="margin-top: 10px;" onsubmit="return confirm('Hapus suku cadang {{ $p->name }}?')">
{{-- Penjelasan: Token sesi disertakan agar Laravel dapat memeriksa keaslian pengiriman formulir. --}}
          @csrf
          @method('DELETE')
          <button type="submit" class="secondary" style="color: #973b3e; border-color: #e6b8ba;">Hapus barang</button>
        </form>
      </details>
    </div>
  @empty
    <div class="card">Belum ada suku cadang.</div>
  @endforelse
</div>

<div class="card">
  <h2>Riwayat mutasi stok</h2>
  <div class="table-wrap">
    <table>
      <thead>
        <tr><th>Waktu</th><th>Barang</th><th>Perubahan</th><th>Catatan</th><th>Operator</th></tr>
      </thead>
      <tbody>
{{-- Penjelasan: Tampilkan daftar, atau tampilkan pesan di bagian empty bila tidak ada data pada $movements. --}}
        @forelse($movements as $m)
          <tr>
            <td>{{ $m->created_at?->format('d/m/Y H:i') ?? '—' }}</td>
            <td>{{ $m->sparepart?->name ?? '—' }}</td>
            <td>{{ $m->change>0?'+':'' }}{{ $m->change }}</td>
            <td>{{ $m->note }}</td>
            <td>{{ $m->user?->name ?? '—' }}</td>
          </tr>
        @empty
          <tr><td colspan="5">Belum ada mutasi stok.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
</div>
@endsection
