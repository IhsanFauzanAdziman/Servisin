{{-- Penjelasan: Tampilan perbandingan nilai aktual, prediksi dan galat. Data di dalam kurung kurawal diisi Laravel ketika halaman dibuka. --}}
{{-- Penjelasan: Pakai kerangka halaman bersama. Isi section ditempatkan di slot layout. --}}
@extends('layout')
@section('title', 'Prediksi bisnis')
@section('content')
<span class="eyebrow">Kasir / Prediksi</span>
<h1>Prediksi kinerja bengkel</h1>
<p class="muted">Peramalan bulanan dihitung langsung dari data transaksi selesai menggunakan rumus manual di server (tanpa pustaka ML).</p>

<div class="card no-print">
  {{-- Penjelasan: Form mengirim masukan pengguna ke rute forecast. --}}
<form method="get" action="{{ route('forecast') }}">
    <div class="form-grid">
      <div>
        <label for="metric">Target prediksi</label>
        <select id="metric" name="metric">
          <option value="revenue" @selected($metric === 'revenue')>Pendapatan bulanan (Rp)</option>
          <option value="count" @selected($metric === 'count')>Jumlah transaksi (WO)</option>
        </select>
      </div>
      <div>
        <label for="method">Metode peramalan</label>
        <select id="method" name="method">
          <option value="sma" @selected($method === 'sma')>Simple Moving Average ({{ $window }} bulan)</option>
          <option value="ses" @selected($method === 'ses')>Single Exponential Smoothing (α = {{ $alpha }})</option>
        </select>
      </div>
      <div style="align-self: end;">
        <button type="submit">Hitung prediksi</button>
      </div>
    </div>
  </form>
</div>

@if(count($rows) < 4)
  <div class="alert error">
    <strong>Data historis belum cukup.</strong> Minimal diperlukan 4–6 periode bulan transaksi selesai agar prediksi dan ukuran galat dapat dihitung secara akurat.
  </div>
@else
  @php
    $isRev = $metric === 'revenue';
    $fmt = fn ($val) => $val === null ? '—' : ($isRev ? 'Rp'.number_format($val, 0, ',', '.') : number_format($val, 2, ',', '.'));
  @endphp

  <div class="grid">
    <div class="card" style="background: #17202a; color: #ffffff; border-color: #17202a;">
      <span class="eyebrow" style="color: #c2d9ef;">Prediksi periode {{ $nextPeriod }}</span>
      <div class="stat" style="margin-top: 6px;">{{ $fmt($nextForecast) }}</div>
      <p class="small" style="color: #cbd4db; margin: 6px 0 0;">
        Metode: {{ $method === 'sma' ? "Simple Moving Average ($window periode)" : "Exponential Smoothing (α = $alpha)" }}
      </p>
    </div>

    <div class="card">
      <span class="eyebrow">MAD (Mean Absolute Deviation)</span>
      <div class="stat">{{ $fmt($mad) }}</div>
      <p class="small muted" style="margin: 6px 0 0;">Rata-rata selisih absolut |Aktual − Prediksi|</p>
    </div>

    <div class="card">
      <span class="eyebrow">MSE (Mean Squared Error)</span>
      <div class="stat" style="font-size: 22px; margin-top: 4px;">{{ $mse !== null ? number_format($mse, 0, ',', '.') : '—' }}</div>
      <p class="small muted" style="margin: 6px 0 0;">Rata-rata kuadrat galat</p>
    </div>

    <div class="card">
      <span class="eyebrow">MAPE (Mean Abs. Percentage Error)</span>
      <div class="stat">{{ $mape !== null ? number_format($mape, 2, ',', '.').'%' : '—' }}</div>
      <p class="small muted" style="margin: 6px 0 0;">
        @if($mape !== null && $mape < 10)
          Akurasi sangat baik (&lt; 10%)
        @elseif($mape !== null && $mape < 20)
          Akurasi baik (10% – 20%)
        @elseif($mape !== null)
          Akurasi cukup (&ge; 20%)
        @endif
      </p>
    </div>
  </div>

  <div class="card">
    <h2>Grafik aktual vs prediksi</h2>
    <div style="position: relative; height: 320px;">
      {{-- Penjelasan: Area gambar yang diisi Chart.js untuk grafik chartForecast. --}}
<canvas id="chartForecast"></canvas>
    </div>
  </div>

  <div class="card">
    <h2>Tabel perhitungan &amp; galat</h2>
    <p class="small muted">
      @if($method === 'sma')
        Rumus SMA-{{ $window }}: F<sub>t</sub> = (A<sub>t-1</sub> + A<sub>t-2</sub> + A<sub>t-3</sub>) / {{ $window }}
      @else
        Rumus SES (α = {{ $alpha }}): F<sub>t</sub> = α · A<sub>t-1</sub> + (1 − α) · F<sub>t-1</sub>, dengan F<sub>1</sub> = A<sub>1</sub>
      @endif
    </p>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Periode</th>
            <th>Aktual (A<sub>t</sub>)</th>
            <th>Prediksi (F<sub>t</sub>)</th>
            <th>Error (A<sub>t</sub> − F<sub>t</sub>)</th>
            <th>|Error|</th>
            <th>APE (%)</th>
          </tr>
        </thead>
        <tbody>
{{-- Penjelasan: Tampilkan satu entri untuk setiap baris pada $rows. --}}
          @foreach($rows as $row)
            <tr>
              <td><b>{{ $row['periode'] }}</b></td>
              <td>{{ $fmt($row['actual']) }}</td>
              <td>{{ $fmt($row['forecast']) }}</td>
              <td>{{ $row['error'] !== null ? ($row['error'] >= 0 ? '+' : '').$fmt($row['error']) : '—' }}</td>
              <td>{{ $fmt($row['abs_error']) }}</td>
              <td>{{ $row['ape'] !== null ? number_format($row['ape'], 2, ',', '.').'%' : '—' }}</td>
            </tr>
          @endforeach
          <tr style="background: #f3f5f6;">
            <td><b>{{ $nextPeriod }} (Prediksi)</b></td>
            <td>—</td>
            <td><b>{{ $fmt($nextForecast) }}</b></td>
            <td>—</td>
            <td>—</td>
            <td>—</td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
@endif
@endsection

@if(count($rows) >= 4)
{{-- Alur: Titipkan blok ini pada stack layout agar skrip khusus halaman dapat dimuat bersama kerangka utama. --}}
@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
  const labels = @json(array_merge(array_column($rows, 'periode'), [$nextPeriod]));
  const actualData = @json(array_merge(array_column($rows, 'actual'), [null]));
  const forecastData = @json(array_merge(array_column($rows, 'forecast'), [$nextForecast]));

  new Chart(document.getElementById('chartForecast'), {
    type: 'line',
    data: {
      labels: labels,
      datasets: [
        {
          label: 'Aktual',
          data: actualData,
          borderColor: '#17202a',
          backgroundColor: 'rgba(23, 32, 42, 0.08)',
          borderWidth: 2.5,
          tension: 0.2,
          spanGaps: false
        },
        {
          label: 'Prediksi',
          data: forecastData,
          borderColor: '#365e82',
          backgroundColor: 'rgba(54, 94, 130, 0.1)',
          borderDash: [6, 4],
          borderWidth: 2.5,
          tension: 0.2,
          spanGaps: true
        }
      ]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      scales: {
        y: { beginAtZero: true }
      }
    }
  });
</script>
@endpush
@endif
