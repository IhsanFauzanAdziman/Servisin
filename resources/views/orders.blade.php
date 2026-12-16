{{-- Penjelasan: Tampilan antrean WO, penugasan, rincian pekerjaan dan pembayaran. Data di dalam kurung kurawal diisi Laravel ketika halaman dibuka. --}}
{{-- Penjelasan: Pakai kerangka halaman bersama. Isi section ditempatkan di slot layout. --}}
@extends('layout')
@section('title','Work order')
@section('content')
<span class="eyebrow">{{ ucfirst(auth()->user()->role) }} / Antrean &amp; WO</span>
<h1>Work order</h1>
<p class="muted">{{ auth()->user()->role==='mekanik'?'Catat pekerjaan dan kirim rinciannya ke kasir.':'Pantau antrean, tugaskan mekanik, dan selesaikan transaksi.' }}</p>

@if(auth()->user()->role!=='mekanik')
  <div class="card">
    <h2>Penerimaan walk-in</h2>
    <p class="small muted">Booking pelanggan sudah otomatis membuat WO di daftar bawah. Form ini khusus motor walk-in yang belum punya WO aktif. <a href="{{ route('vehicles') }}">Daftarkan kendaraan baru →</a></p>
    @if($vehicles->isEmpty())
      <p>Belum ada motor tanpa WO aktif. Daftarkan motor baru atau lanjutkan WO yang sudah ada di bawah.</p>
    @else
      {{-- Penjelasan: Form mengirim masukan pengguna ke rute orders.create. --}}
<form method="post" action="{{ route('orders.create') }}">
{{-- Penjelasan: Token sesi disertakan agar Laravel dapat memeriksa keaslian pengiriman formulir. --}}
        @csrf
        <div class="form-grid">
          <div>
            <label>Kendaraan</label>
{{-- Penjelasan: Kirim ID motor melalui vehicle_id. Plat pada pilihan membantu pengguna mengenali motornya. --}}
            <select name="vehicle_id" required>
{{-- Penjelasan: Tampilkan satu entri untuk setiap baris pada $vehicles. --}}
              @foreach($vehicles as $v)
                {{-- Alur: Nilai pilihan adalah kunci utama motor. old mengembalikan pilihan sebelumnya bila pengguna perlu memperbaiki isian lain. --}}
                <option value="{{ $v->id_motor }}" @selected(old('vehicle_id') == $v->id_motor)>{{ $v->license_plate }} · {{ $v->brand }} {{ $v->model }}</option>
              @endforeach
            </select>
          </div>
          <div>
            <label>Tanggal</label>
            <input type="date" name="service_date" value="{{ old('service_date', now()->toDateString()) }}" required>
          </div>
        </div>
        <label>Keluhan</label>
        <textarea name="complaint" required>{{ old('complaint') }}</textarea>
        <div class="actions"><button>Buat WO</button></div>
      </form>
    @endif
  </div>
@endif

<div class="card no-print">
  {{-- Penjelasan: Form mengirim masukan pengguna ke rute orders. --}}
<form method="get" action="{{ route('orders') }}">
    <div class="form-grid">
      <div>
        <label for="q">Cari transaksi (No WO, plat, pemilik, keluhan, mekanik)</label>
        <input id="q" name="q" value="{{ $search ?? '' }}" placeholder="Ketik kata kunci...">
      </div>
      <div>
        <label for="status">Filter status</label>
        <select id="status" name="status">
          <option value="">Semua status</option>
          @foreach(['menunggu', 'dikerjakan', 'menunggu_pembayaran', 'selesai', 'dibatalkan'] as $st)
            <option value="{{ $st }}" @selected(($status ?? '') === $st)>{{ ucfirst(str_replace('_', ' ', $st)) }}</option>
          @endforeach
        </select>
      </div>
      <div style="align-self: end; display: flex; gap: 8px; flex-wrap: wrap;">
        <button type="submit">Cari</button>
        @if(($search ?? '') !== '' || ($status ?? '') !== '')
          <a class="btn secondary" href="{{ route('orders') }}">Reset</a>
        @endif
      </div>
    </div>
  </form>
</div>

{{-- Penjelasan: Tampilkan daftar, atau tampilkan pesan di bagian empty bila tidak ada data pada $orders. --}}
@forelse($orders as $o)
  <div class="card">
    <div style="display:flex;justify-content:space-between;gap:15px;flex-wrap:wrap">
      <div>
        <span class="eyebrow">{{ $o->number }} · {{ $o->source }}</span>
        <h2>{{ $o->vehicle->brand }} {{ $o->vehicle->model }} / {{ $o->vehicle->license_plate }}</h2>
      </div>
      <div><span class="badge {{ $o->status }}">{{ ucfirst(str_replace('_',' ',$o->status)) }}</span></div>
    </div>
    <p><b>Keluhan:</b> {{ $o->complaint }}<br><b>Tanggal:</b> {{ $o->service_date?->format('d/m/Y') ?? '—' }} · <b>Mekanik:</b> {{ $o->mechanic?->name ?? 'Belum ditugaskan' }}</p>

    @if($o->status==='menunggu' && auth()->user()->role!=='mekanik')
      @if($mechanics->isEmpty())
        <p class="small muted">Semua mekanik sedang bertugas atau belum ada mekanik aktif. Kelola di menu <a href="{{ route('staff') }}" style="text-decoration:underline">Data mekanik</a>.</p>
      @else
        {{-- Penjelasan: Form mengirim masukan pengguna ke rute orders.assign. --}}
<form method="post" action="{{ route('orders.assign',$o) }}">
{{-- Penjelasan: Token sesi disertakan agar Laravel dapat memeriksa keaslian pengiriman formulir. --}}
          @csrf
          <div class="form-grid">
            <div>
              <label>Tugaskan mekanik</label>
              <select name="mechanic_id" required>
{{-- Penjelasan: Tampilkan satu entri untuk setiap baris pada $mechanics. --}}
                @foreach($mechanics as $m)
                  <option value="{{ $m->id_mekanik }}">{{ $m->name }}</option>
                @endforeach
              </select>
            </div>
            <div style="align-self:end"><button>Tugaskan &amp; mulai servis</button></div>
          </div>
        </form>
      @endif

      <details style="margin-top: 16px;">
        <summary style="cursor: pointer; font-weight: 600; color: #365e82;">Ubah / hapus WO</summary>
        {{-- Penjelasan: Form mengirim masukan pengguna ke rute orders.update. --}}
<form method="post" action="{{ route('orders.update', $o) }}" style="margin-top: 10px;">
{{-- Penjelasan: Token sesi disertakan agar Laravel dapat memeriksa keaslian pengiriman formulir. --}}
          @csrf
          @method('PUT')
          <div class="form-grid">
            <div>
              <label>Tanggal</label>
              <input type="date" name="service_date" value="{{ $o->service_date?->format('Y-m-d') ?? now()->toDateString() }}" required>
            </div>
          </div>
          <label>Keluhan</label>
          <textarea name="complaint" required>{{ $o->complaint }}</textarea>
          <div class="actions">
            <button type="submit">Simpan perubahan WO</button>
          </div>
        </form>
        {{-- Penjelasan: Form mengirim masukan pengguna ke rute orders.delete. --}}
<form method="post" action="{{ route('orders.delete', $o) }}" style="margin-top: 10px;" onsubmit="return confirm('Hapus work order {{ $o->number }}?')">
{{-- Penjelasan: Token sesi disertakan agar Laravel dapat memeriksa keaslian pengiriman formulir. --}}
          @csrf
          @method('DELETE')
          <button type="submit" class="secondary" style="color: #973b3e; border-color: #e6b8ba;">Hapus WO</button>
        </form>
      </details>
    @endif

    @if($o->status==='dikerjakan' && auth()->user()->role==='mekanik')
      {{-- Penjelasan: Form mengirim masukan pengguna ke rute orders.details. --}}
<form method="post" action="{{ route('orders.details',$o) }}">
{{-- Penjelasan: Token sesi disertakan agar Laravel dapat memeriksa keaslian pengiriman formulir. --}}
        @csrf
        <label>Catatan pekerjaan</label>
        <textarea name="work_notes" required placeholder="Pemeriksaan dan tindakan yang dilakukan">{{ old('work_notes') }}</textarea>
        <label>Biaya jasa (Rp)</label>
        <input type="number" id="fee-{{ $o->id_wo }}" name="service_fee" min="0" value="{{ old('service_fee', 0) }}" required>
        <h3>Suku cadang terpakai</h3>
        <div id="items-{{ $o->id_wo }}" class="stack"></div>
        <div class="actions">
          <button type="button" class="secondary" onclick="addItem({{ $o->id_wo }})">+ Tambah suku cadang</button>
          <strong>Total perkiraan: <span id="total-{{ $o->id_wo }}">Rp0</span></strong>
        </div>
        <p class="small muted">Harga dan jumlah akhir diperiksa ulang oleh server ketika rincian disimpan.</p>
        <button>Kirim rincian ke kasir</button>
      </form>
    @endif

    @if(in_array($o->status,['menunggu_pembayaran','selesai']))
      <div class="divider"></div>
      <p><b>Catatan:</b> {{ $o->work_notes }}<br><b>Jasa:</b> Rp{{ number_format($o->service_fee,0,',','.') }}</p>
      <div class="table-wrap">
        <table>
          <thead>
            <tr><th>Suku cadang</th><th>Qty</th><th>Harga saat servis</th><th>Subtotal</th></tr>
          </thead>
          <tbody>
{{-- Penjelasan: Tampilkan daftar, atau tampilkan pesan di bagian empty bila tidak ada data pada $o->details. --}}
            @forelse($o->details as $d)
              <tr>
                <td>{{ $d->sparepart->name }}</td>
                <td>{{ $d->qty }}</td>
                <td>Rp{{ number_format($d->unit_price,0,',','.') }}</td>
                <td>Rp{{ number_format($d->subtotal_price,0,',','.') }}</td>
              </tr>
            @empty
              <tr><td colspan="4">Tanpa penggantian suku cadang.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
      <p class="stat">Rp{{ number_format($o->total_cost,0,',','.') }}</p>
    @endif

    @if($o->status==='menunggu_pembayaran' && auth()->user()->role!=='mekanik')
      {{-- Penjelasan: Form mengirim masukan pengguna ke rute orders.complete. --}}
<form method="post" action="{{ route('orders.complete',$o) }}">
{{-- Penjelasan: Token sesi disertakan agar Laravel dapat memeriksa keaslian pengiriman formulir. --}}
        @csrf
        <label>Metode pembayaran</label>
        <select name="metode_pembayaran" required>
          <option value="tunai">Tunai</option>
          <option value="transfer">Transfer</option>
          <option value="qris">QRIS</option>
          <option value="debit">Debit</option>
        </select>
        <div class="actions"><button onclick="return confirm('Catat pembayaran lunas dan potong stok?')">Bayar &amp; selesaikan WO</button></div>
      </form>
    @endif

    @if($o->status==='selesai')
      <a class="btn secondary" href="{{ route('orders.invoice',$o) }}">Lihat / cetak nota</a>
    @endif
  </div>
@empty
  <div class="card">Belum ada work order.</div>
@endforelse

{{ $orders->links() }}

@if(auth()->user()->role==='mekanik')
{{-- Alur: Titipkan blok ini pada stack layout agar skrip khusus halaman dapat dimuat bersama kerangka utama. --}}
@push('scripts')
<script>
const parts={!! $partsJson !!};
// Penjelasan: Menjumlahkan jasa dan subtotal barang pada WO yang sedang diedit.
function calculate(id){
  let fee=Number(document.getElementById('fee-'+id).value)||0,sum=fee;
  document.querySelectorAll('#items-'+id+' .item-row').forEach(row=>{
    let sel=row.querySelector('select'),price=Number(sel.selectedOptions[0]?.dataset.price||0),qty=Number(row.querySelector('input').value)||0;
    sum+=price*qty;
  });
  document.getElementById('total-'+id).textContent='Rp'+sum.toLocaleString('id-ID');
}
// Penjelasan: Membuat baris baru agar mekanik dapat memilih barang dan jumlahnya.
function addItem(id){
  if(!parts.length){alert('Suku cadang belum terdaftar. Kirim rincian tanpa barang, atau minta kasir menambah stok.');return;}
  const wrap=document.getElementById('items-'+id);
  const idx=Number(wrap.dataset.nextIndex||0);wrap.dataset.nextIndex=String(idx+1);
  const row=document.createElement('div');row.className='item-row form-grid';
  const select=document.createElement('select');select.name='items['+idx+'][sparepart_id]';select.required=true;
  for(const p of parts){
    const option=document.createElement('option');
    option.value=p.id;option.dataset.price=p.price;
    option.textContent=p.name+' · Rp'+Number(p.price).toLocaleString('id-ID')+' (Stok: '+p.stock+')';
    select.append(option);
  }
  const qty=document.createElement('input');qty.type='number';qty.name='items['+idx+'][qty]';qty.min='1';qty.value='1';qty.required=true;
  const remove=document.createElement('button');remove.type='button';remove.className='secondary';remove.textContent='Hapus';
  remove.onclick=()=>{row.remove();calculate(id);};
  row.append(select,qty,remove);row.addEventListener('input',()=>calculate(id));
  wrap.append(row);calculate(id);
}
document.querySelectorAll('[id^="fee-"]').forEach(el=>el.addEventListener('input',()=>calculate(el.id.slice(4))));
</script>
@endpush
@endif
@endsection
