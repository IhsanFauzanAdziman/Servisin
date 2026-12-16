{{-- Penjelasan: Tampilan indikator pendapatan, grafik bulanan dan barang terlaris. Data di dalam kurung kurawal diisi Laravel ketika halaman dibuka. --}}
{{-- Penjelasan: Pakai kerangka halaman bersama. Isi section ditempatkan di slot layout. --}}
@extends('layout')
@section('title', 'Analitik bisnis')
@section('content')
<span class="eyebrow">Kasir / Analitik bisnis</span>
<h1>Dashboard analitik bisnis</h1>
<p class="muted">Indikator kinerja dan grafik dihitung langsung dari data transaksi selesai pada basis data.</p>

<div class="card no-print">
  {{-- Penjelasan: Form mengirim masukan pengguna ke rute analytics. --}}
<form method="get" action="{{ route('analytics') }}">
    <div class="form-grid">
      <div>
        <label for="from">Dari tanggal</label>
        <input id="from" type="date" name="from" value="{{ $from }}">
      </div>
      <div>
        <label for="to">Sampai tanggal</label>
        <input id="to" type="date" name="to" value="{{ $to }}">
      </div>
      <div style="align-self: end; display: flex; gap: 8px; flex-wrap: wrap;">
        <button type="submit">Terapkan periode</button>
        @if($from || $to)
          <a class="btn secondary" href="{{ route('analytics') }}">Reset</a>
        @endif
      </div>
    </div>
  </form>
</div>

@if((int) $kpi->tx_count === 0)
  <div class="alert error">
    <strong>Data kosong pada periode ini.</strong> Tidak ada transaksi work order selesai pada rentang tanggal yang dipilih.
  </div>
@else
  <div class="grid">
    <div class="card">
      <span class="eyebrow">Total pendapatan (SUM)</span>
      <div class="stat">Rp{{ number_format((float) $kpi->total_revenue, 0, ',', '.') }}</div>
      <p class="small muted" style="margin: 6px 0 0;">
        Jasa: Rp{{ number_format((float) $kpi->total_labor, 0, ',', '.') }} ·
        Barang: Rp{{ number_format((float) $kpi->total_parts, 0, ',', '.') }}
      </p>
    </div>

    <div class="card">
      <span class="eyebrow">Jumlah transaksi (COUNT)</span>
      <div class="stat">{{ number_format((int) $kpi->tx_count, 0, ',', '.') }} WO</div>
      <p class="small muted" style="margin: 6px 0 0;">Work order berstatus selesai &amp; lunas</p>
    </div>

    <div class="card">
      <span class="eyebrow">Rata-rata transaksi (AVG)</span>
      <div class="stat">Rp{{ number_format((float) $kpi->avg_revenue, 0, ',', '.') }}</div>
      <p class="small muted" style="margin: 6px 0 0;">Nilai rata-rata per work order</p>
    </div>

    <div class="card">
      <span class="eyebrow">Suku cadang terlaris (GROUP BY)</span>
      <div class="stat" style="font-size: 22px; margin-top: 4px;">{{ $bestPart?->nama_barang ?? '—' }}</div>
      <p class="small muted" style="margin: 6px 0 0;">
        @if($bestPart)
          Terjual {{ (int) $bestPart->total_qty }} unit (Rp{{ number_format((float) $bestPart->total_sales, 0, ',', '.') }})
        @else
          Belum ada pemakaian suku cadang
        @endif
      </p>
    </div>
  </div>

  <div class="grid" style="grid-template-columns: repeat(auto-fit, minmax(360px, 1fr));">
    <div class="card">
      <h2>Tren pendapatan per bulan</h2>
      <div style="position: relative; height: 300px;">
        {{-- Penjelasan: Area gambar yang diisi Chart.js untuk grafik chartMonthly. --}}
<canvas id="chartMonthly"></canvas>
      </div>
    </div>

    <div class="card">
      <h2>Top suku cadang terlaris (unit)</h2>
      <div style="position: relative; height: 300px;">
        {{-- Penjelasan: Area gambar yang diisi Chart.js untuk grafik chartTopParts. --}}
<canvas id="chartTopParts"></canvas>
      </div>
    </div>
  </div>

  <div class="grid" style="grid-template-columns: repeat(auto-fit, minmax(360px, 1fr));">
    <div class="card">
      <h2>Komposisi metode pembayaran</h2>
      <div style="position: relative; height: 260px;">
        {{-- Penjelasan: Area gambar yang diisi Chart.js untuk grafik chartPayments. --}}
<canvas id="chartPayments"></canvas>
      </div>
    </div>

    <div class="card">
      <h2>Ringkasan per bulan</h2>
      <div class="table-wrap">
        <table style="min-width: 360px;">
          <thead>
            <tr>
              <th>Periode</th>
              <th>Jumlah WO</th>
              <th>Pendapatan</th>
            </tr>
          </thead>
          <tbody>
{{-- Penjelasan: Tampilkan satu entri untuk setiap baris pada $monthly. --}}
            @foreach($monthly as $m)
              <tr>
                <td><b>{{ $m->periode }}</b></td>
                <td>{{ (int) $m->jumlah_wo }}</td>
                <td>Rp{{ number_format((float) $m->pendapatan, 0, ',', '.') }}</td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </div>
  </div>
@endif
@endsection

@if((int) $kpi->tx_count > 0)
{{-- Alur: Titipkan blok ini pada stack layout agar skrip khusus halaman dapat dimuat bersama kerangka utama. --}}
@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
  const monthlyLabels = @json($monthly->pluck('periode')->values());
  const monthlyRevenue = @json($monthly->pluck('pendapatan')->map(fn ($v) => (float) $v)->values());
  const monthlyCount = @json($monthly->pluck('jumlah_wo')->map(fn ($v) => (int) $v)->values());

  const partLabels = @json($topParts->pluck('nama_barang')->values());
  const partQty = @json($topParts->pluck('total_qty')->map(fn ($v) => (int) $v)->values());

  const payLabels = @json($payments->pluck('metode_pembayaran')->map(fn ($v) => strtoupper($v))->values());
  const payTotals = @json($payments->pluck('total')->map(fn ($v) => (float) $v)->values());

  new Chart(document.getElementById('chartMonthly'), {
    type: 'line',
    data: {
      labels: monthlyLabels,
      datasets: [
        {
          label: 'Pendapatan (Rp)',
          data: monthlyRevenue,
          borderColor: '#17202a',
          backgroundColor: 'rgba(23, 32, 42, 0.08)',
          fill: true,
          tension: 0.25,
          yAxisID: 'y'
        },
        {
          label: 'Jumlah WO',
          data: monthlyCount,
          borderColor: '#365e82',
          backgroundColor: '#365e82',
          borderDash: [5, 5],
          tension: 0.25,
          yAxisID: 'y1'
        }
      ]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      scales: {
        y: { beginAtZero: true, position: 'left' },
        y1: { beginAtZero: true, position: 'right', grid: { drawOnChartArea: false } }
      }
    }
  });

  new Chart(document.getElementById('chartTopParts'), {
    type: 'bar',
    data: {
      labels: partLabels,
      datasets: [{
        label: 'Unit terjual',
        data: partQty,
        backgroundColor: '#365e82',
        borderRadius: 6
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: { legend: { display: false } },
      scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
    }
  });

  new Chart(document.getElementById('chartPayments'), {
    type: 'doughnut',
    data: {
      labels: payLabels,
      datasets: [{
        data: payTotals,
        backgroundColor: ['#17202a', '#365e82', '#6b93b8', '#b8cde0']
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false
    }
  });
</script>
@endpush
@endif
