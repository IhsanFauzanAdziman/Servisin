{{-- Penjelasan: Tampilan nota pembayaran beserta jasa dan barang yang ditagihkan. Data di dalam kurung kurawal diisi Laravel ketika halaman dibuka. --}}
{{-- Penjelasan: Pakai kerangka halaman bersama. Isi section ditempatkan di slot layout. --}}
@extends('layout')
@section('title', 'Nota ' . $order->number)
@section('content')
<div class="card" style="max-width: 820px; margin: 0 auto;">
  <span class="eyebrow">Servisin / Nota servis · {{ $order->payment?->no_nota }}</span>
  <h1>{{ $order->number }}</h1>
  <p class="muted">{{ $order->completed_at?->format('d/m/Y H:i') ?? '—' }}</p>

  <div class="divider"></div>

  <p>
    <b>Pemilik:</b> {{ $order->vehicle->owner_name }}<br>
    <b>Motor:</b> {{ $order->vehicle->brand }} {{ $order->vehicle->model }} / {{ $order->vehicle->license_plate }}<br>
    <b>Metode pembayaran:</b> {{ strtoupper($order->payment?->metode_pembayaran ?? '—') }}<br>
    <b>Mekanik:</b> {{ $order->mechanic?->name ?? '—' }}<br>
    <b>Keluhan:</b> {{ $order->complaint }}<br>
    <b>Pekerjaan:</b> {{ $order->work_notes }}
  </p>

  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Rincian</th>
          <th>Qty</th>
          <th>Harga</th>
          <th>Subtotal</th>
        </tr>
      </thead>
      <tbody>
        <tr>
          <td>Jasa servis</td>
          <td>1</td>
          <td>Rp{{ number_format($order->service_fee, 0, ',', '.') }}</td>
          <td>Rp{{ number_format($order->service_fee, 0, ',', '.') }}</td>
        </tr>
{{-- Penjelasan: Tampilkan satu entri untuk setiap baris pada $order->details. --}}
        @foreach($order->details as $d)
          <tr>
            <td>{{ $d->sparepart->name }}</td>
            <td>{{ $d->qty }}</td>
            <td>Rp{{ number_format($d->unit_price, 0, ',', '.') }}</td>
            <td>Rp{{ number_format($d->subtotal_price, 0, ',', '.') }}</td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>

  <h2 style="margin-top: 20px;">Total bayar: Rp{{ number_format($order->total_cost, 0, ',', '.') }}</h2>
  <p class="muted">Terima kasih telah merawat kendaraan bersama Servisin.</p>

  <div class="actions print-action">
    <button type="button" onclick="window.print()">Cetak nota</button>
  </div>
</div>
@endsection
