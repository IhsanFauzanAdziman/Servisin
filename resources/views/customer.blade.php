@extends('layout')
@section('title','Garasi saya')
@section('content')
<span class="eyebrow">Pelanggan / Ringkasan</span>
<h1>Garasi saya</h1>
<p class="muted">Kelola kendaraan, jadwalkan servis, dan pantau pekerjaan bengkel.</p>
<div class="actions">
  <a class="btn secondary" href="{{ route('vehicles') }}">+ Daftarkan motor</a>
  <a class="btn secondary" href="{{ route('check') }}">Cek via plat</a>
</div>

<div class="card" id="booking">
  <h2>Booking servis</h2>
  @if($vehicles->isEmpty())
    <p>Daftarkan motor lebih dulu sebelum booking.</p>
  @else
    <form method="post" action="{{ route('book') }}">
      @csrf
      <div class="form-grid">
        <div>
          <label>Kendaraan</label>
          <select name="vehicle_id" required>
            @foreach($vehicles as $v)
              <option value="{{ $v->id_motor }}" @selected(old('vehicle_id') == $v->id_motor)>{{ $v->license_plate }} · {{ $v->brand }} {{ $v->model }}</option>
            @endforeach
          </select>
        </div>
        <div>
          <label>Tanggal kedatangan</label>
          <input type="date" name="service_date" min="{{ now()->toDateString() }}" value="{{ old('service_date') }}" required>
        </div>
      </div>
      <label>Keluhan</label>
      <textarea name="complaint" required>{{ old('complaint') }}</textarea>
      <div class="actions"><button>Terbitkan work order</button></div>
    </form>
  @endif
</div>

<div class="card" id="riwayat">
  <h2>Booking dan riwayat</h2>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Nomor</th>
          <th>Motor</th>
          <th>Tanggal</th>
          <th>Keluhan</th>
          <th>Status</th>
          <th>Total</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        @forelse($orders as $o)
          <tr>
            <td>{{ $o->number }}</td>
            <td>{{ $o->vehicle->license_plate }}</td>
            <td>{{ $o->service_date?->format('d/m/Y') ?? '—' }}</td>
            <td>{{ $o->complaint }}</td>
            <td><span class="badge {{ $o->status }}">{{ ucfirst(str_replace('_',' ',$o->status)) }}</span></td>
            <td>Rp{{ number_format($o->total_cost,0,',','.') }}</td>
            <td>@if($o->status==='selesai')<a href="{{ route('orders.invoice',$o) }}">Nota</a>@endif</td>
          </tr>
        @empty
          <tr><td colspan="7">Belum ada booking.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
</div>
@endsection
