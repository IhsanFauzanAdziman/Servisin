<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Customer;
use App\Models\Mechanic;
use App\Models\ServiceCatalog;
use App\Models\ServiceDetail;
use App\Models\ServiceOrder;
use App\Models\Sparepart;
use App\Models\StockMovement;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ServisinController extends Controller
{
    private function role(string ...$roles): void
    {
        abort_unless(in_array(Auth::user()->role, $roles, true), 403);
        if (Auth::user()->role === 'mekanik') {
            abort_unless(Auth::user()->mechanicProfile && Auth::user()->mechanicProfile->status !== 'tidak_aktif', 403);
        }
    }

    private function orderAccess(ServiceOrder $order): void
    {
        if (Auth::user()->role === 'pelanggan') {
            abort_unless($order->id_pelanggan === Auth::user()->customerProfile?->id_pelanggan, 403);
        }
        if (Auth::user()->role === 'mekanik') {
            abort_unless($order->id_mekanik === Auth::user()->mechanicProfile?->id_mekanik, 403);
        }
    }

    public function home()
    {
        return view('home');
    }

    public function loginForm()
    {
        if (Auth::check()) {
            return redirect()->route(Auth::user()->role === 'pelanggan' ? 'dashboard' : 'orders');
        }

        return view('login-figma');
    }

    public function registerForm()
    {
        if (Auth::check()) {
            return redirect()->route(Auth::user()->role === 'pelanggan' ? 'dashboard' : 'orders');
        }

        return view('auth', ['register' => true]);
    }

    public function register(Request $r)
    {
        $d = $r->validate(['name' => 'required|string|max:100', 'email' => 'required|email|max:100|unique:users,email',
            'phone' => 'required|string|max:20', 'password' => 'required|string|min:8|confirmed']);
        $u = DB::transaction(function () use ($d) {
            $u = User::create(['nama' => $d['name'], 'email' => $d['email'], 'password' => $d['password'], 'role' => 'pelanggan']);
            Customer::create(['id_user' => $u->id_user, 'nama_pelanggan' => $d['name'], 'no_hp' => $d['phone']]);

            return $u;
        });
        Auth::login($u);
        $r->session()->regenerate();

        return redirect()->route('dashboard');
    }

    public function login(Request $r)
    {
        $d = $r->validate(['email' => 'required|email', 'password' => 'required|string',
            'login_role' => 'nullable|in:pelanggan,kasir,mekanik']);
        if (! Auth::attempt(['email' => $d['email'], 'password' => $d['password']])) {
            throw ValidationException::withMessages(['email' => 'Email atau kata sandi salah.']);
        }
        $expected = $d['login_role'] ?? null;
        if ($expected && Auth::user()->role !== $expected && ! ($expected === 'kasir' && Auth::user()->role === 'admin')) {
            $actual = Auth::user()->role;
            Auth::logout();
            throw ValidationException::withMessages(['email' => 'Akun ini terdaftar sebagai '.$actual.'. Pilih akses sesuai peran akun.']);
        }
        if (Auth::user()->role === 'mekanik' && Auth::user()->mechanicProfile?->status === 'tidak_aktif') {
            Auth::logout();
            throw ValidationException::withMessages(['email' => 'Akun mekanik sedang tidak aktif.']);
        }
        if (Auth::user()->role === 'mekanik' && ! Auth::user()->mechanicProfile) {
            Auth::logout();
            throw ValidationException::withMessages(['email' => 'Akun mekanik belum ditautkan ke data mekanik. Minta kasir menghubungkan akun di menu Data Mekanik.']);
        }
        $role = Auth::user()->role;
        $r->session()->regenerate();
        $r->session()->forget('url.intended');

        return redirect()->route($role === 'pelanggan' ? 'dashboard' : 'orders');
    }

    public function logout(Request $r)
    {
        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();

        return redirect()->route('home');
    }

    public function dashboard()
    {
        if (Auth::user()->role !== 'pelanggan') {
            return redirect()->route('orders');
        }
        $id = Auth::user()->customerProfile?->id_pelanggan;

        return view('customer', ['vehicles' => Vehicle::where('id_pelanggan', $id)->orderBy('plat_nomor')->get(),
            'orders' => ServiceOrder::with('vehicle.owner', 'booking', 'mechanic')->where('id_pelanggan', $id)->orderByDesc('id_wo')->limit(30)->get()]);
    }

    public function vehicles(Request $r)
    {
        $this->role('pelanggan', 'kasir', 'admin');
        $search = trim((string) $r->query('q', ''));
        $query = Vehicle::with('owner')->orderByDesc('id_motor');

        if (Auth::user()->role === 'pelanggan') {
            $query->where('id_pelanggan', Auth::user()->customerProfile?->id_pelanggan);
        }

        if ($search !== '') {
            $query->where(function ($sub) use ($search) {
                $sub->where('plat_nomor', 'like', '%'.$search.'%')
                    ->orWhere('merk', 'like', '%'.$search.'%')
                    ->orWhere('tipe', 'like', '%'.$search.'%')
                    ->orWhereHas('owner', fn ($o) => $o->where('nama_pelanggan', 'like', '%'.$search.'%'));
            });
        }

        return view('vehicles', [
            'vehicles' => $query->paginate(20)->withQueryString(),
            'search' => $search,
        ]);
    }

    public function saveVehicle(Request $r)
    {
        $this->role('pelanggan', 'kasir', 'admin');
        $d = $r->validate([
            'owner_name' => 'required|string|max:100',
            'phone' => 'required|string|max:20',
            'license_plate' => 'required|string|max:15',
            'brand' => 'required|string|max:50',
            'model' => 'nullable|string|max:50',
            'year' => 'nullable|integer|between:1950,2100',
        ]);
        $plate = strtoupper(preg_replace('/\s+/', '', $d['license_plate']));
        if (Vehicle::where('plat_nomor', $plate)->exists()) {
            throw ValidationException::withMessages(['license_plate' => 'Plat sudah terdaftar.']);
        }
        DB::transaction(function () use ($d, $plate) {
            $customer = Auth::user()->role === 'pelanggan'
                ? Auth::user()->customerProfile
                : Customer::create(['nama_pelanggan' => $d['owner_name'], 'no_hp' => $d['phone']]);
            if (! $customer) {
                throw ValidationException::withMessages(['owner_name' => 'Profil pelanggan belum tersedia.']);
            }
            Vehicle::create([
                'id_pelanggan' => $customer->id_pelanggan,
                'plat_nomor' => $plate,
                'merk' => $d['brand'],
                'tipe' => $d['model'] ?? null,
                'tahun' => $d['year'] ?? null,
            ]);
        });

        return back()->with('ok', 'Kendaraan berhasil didaftarkan.');
    }

    public function updateVehicle(Request $r, Vehicle $vehicle)
    {
        $this->role('pelanggan', 'kasir', 'admin');
        if (Auth::user()->role === 'pelanggan') {
            abort_unless($vehicle->id_pelanggan === Auth::user()->customerProfile?->id_pelanggan, 403);
        }

        $d = $r->validate([
            'license_plate' => 'required|string|max:15',
            'brand' => 'required|string|max:50',
            'model' => 'nullable|string|max:50',
            'year' => 'nullable|integer|between:1950,2100',
        ]);
        $plate = strtoupper(preg_replace('/\s+/', '', $d['license_plate']));

        if (Vehicle::where('plat_nomor', $plate)->where('id_motor', '!=', $vehicle->id_motor)->exists()) {
            throw ValidationException::withMessages(['license_plate' => 'Plat sudah digunakan kendaraan lain.']);
        }

        $vehicle->update([
            'plat_nomor' => $plate,
            'merk' => $d['brand'],
            'tipe' => $d['model'] ?? null,
            'tahun' => $d['year'] ?? null,
        ]);

        return back()->with('ok', 'Data kendaraan diperbarui.');
    }

    public function deleteVehicle(Vehicle $vehicle)
    {
        $this->role('pelanggan', 'kasir', 'admin');
        if (Auth::user()->role === 'pelanggan') {
            abort_unless($vehicle->id_pelanggan === Auth::user()->customerProfile?->id_pelanggan, 403);
        }

        if ($vehicle->orders()->exists() || Booking::where('id_motor', $vehicle->id_motor)->exists()) {
            throw ValidationException::withMessages(['vehicle' => 'Kendaraan tidak dapat dihapus karena sudah memiliki riwayat servis/booking.']);
        }

        $vehicle->delete();

        return back()->with('ok', 'Kendaraan berhasil dihapus.');
    }

    private function newOrder(Vehicle $vehicle, array $d, bool $online): ServiceOrder
    {
        return DB::transaction(function () use ($vehicle, $d, $online) {
            Vehicle::whereKey($vehicle->id_motor)->lockForUpdate()->firstOrFail();
            if ($vehicle->orders()->whereIn('status', ['menunggu', 'dikerjakan', 'menunggu_pembayaran'])->exists()) {
                throw ValidationException::withMessages(['vehicle_id' => 'Kendaraan masih memiliki servis aktif.']);
            }
            $booking = $online ? Booking::create(['id_pelanggan' => $vehicle->id_pelanggan, 'id_motor' => $vehicle->id_motor,
                'tanggal_booking' => $d['service_date'], 'keluhan' => $d['complaint'], 'status' => 'menunggu']) : null;

            return ServiceOrder::create(['no_wo' => 'WO-'.now()->format('ymd').'-'.strtoupper(Str::random(8)),
                'id_booking' => $booking?->id_booking, 'id_pelanggan' => $vehicle->id_pelanggan, 'id_motor' => $vehicle->id_motor,
                'id_kasir' => $online ? null : Auth::id(),
                'tanggal_masuk' => $online ? now() : ($d['service_date'].' '.now()->format('H:i:s')),
                'keluhan' => $d['complaint'], 'status' => 'menunggu']);
        });
    }

    public function book(Request $r)
    {
        $this->role('pelanggan');
        $d = $r->validate(['vehicle_id' => 'required|integer', 'service_date' => 'required|date|after_or_equal:today', 'complaint' => 'required|string|max:2000']);
        $vehicle = Vehicle::where('id_pelanggan', Auth::user()->customerProfile?->id_pelanggan)->findOrFail($d['vehicle_id']);
        $o = $this->newOrder($vehicle, $d, true);

        return redirect()->route('dashboard')->with('ok', 'Booking diterima: '.$o->no_wo);
    }

    public function check(Request $r)
    {
        $plate = strtoupper(preg_replace('/\s+/', '', (string) $r->query('plate', '')));
        $vehicle = $plate ? Vehicle::where('plat_nomor', $plate)->with(['orders' => fn ($q) => $q->with('booking', 'mechanic')->orderByDesc('id_wo')->limit(15)])->first() : null;

        return view('check', compact('vehicle', 'plate'));
    }

    public function orders(Request $r)
    {
        $this->role('kasir', 'admin', 'mekanik');
        $search = trim((string) $r->query('q', ''));
        $status = (string) $r->query('status', '');

        $q = ServiceOrder::with('vehicle.owner', 'booking', 'mechanic', 'details.sparepart')->orderByDesc('id_wo');
        if (Auth::user()->role === 'mekanik') {
            $q->where('id_mekanik', Auth::user()->mechanicProfile?->id_mekanik);
        }

        if ($status !== '' && in_array($status, ['menunggu', 'dikerjakan', 'menunggu_pembayaran', 'selesai', 'dibatalkan'], true)) {
            $q->where('status', $status);
        }

        if ($search !== '') {
            $q->where(function ($sub) use ($search) {
                $sub->where('no_wo', 'like', '%'.$search.'%')
                    ->orWhere('keluhan', 'like', '%'.$search.'%')
                    ->orWhereHas('vehicle', fn ($v) => $v->where('plat_nomor', 'like', '%'.$search.'%')
                        ->orWhere('merk', 'like', '%'.$search.'%')
                        ->orWhere('tipe', 'like', '%'.$search.'%')
                        ->orWhereHas('owner', fn ($o) => $o->where('nama_pelanggan', 'like', '%'.$search.'%')))
                    ->orWhereHas('mechanic', fn ($m) => $m->where('nama_mekanik', 'like', '%'.$search.'%'));
            });
        }

        return view('orders', [
            'orders' => $q->paginate(20)->withQueryString(),
            'search' => $search,
            'status' => $status,
            'vehicles' => Vehicle::with('owner')->whereDoesntHave('orders', fn ($orders) => $orders->whereIn('status',
                ['menunggu', 'dikerjakan', 'menunggu_pembayaran']))->orderBy('plat_nomor')->get(),
            'mechanics' => Mechanic::where('status', 'tersedia')->orderBy('nama_mekanik')->get(),
            'partsJson' => json_encode(Sparepart::orderBy('nama_barang')->get()->map(fn ($p) => [
                'id' => $p->id_suku_cadang,
                'name' => $p->nama_barang,
                'price' => (float) $p->harga,
                'stock' => (int) $p->stok,
            ])->all(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT),
        ]);
    }

    public function createOrder(Request $r)
    {
        $this->role('kasir', 'admin');
        $d = $r->validate(['vehicle_id' => 'required|exists:motor,id_motor', 'service_date' => 'required|date', 'complaint' => 'required|string|max:2000']);
        $o = $this->newOrder(Vehicle::findOrFail($d['vehicle_id']), $d, false);

        return back()->with('ok', 'Work order '.$o->no_wo.' dibuat.');
    }

    public function updateOrder(Request $r, ServiceOrder $order)
    {
        $this->role('kasir', 'admin');
        if ($order->status !== 'menunggu') {
            throw ValidationException::withMessages(['order' => 'Hanya WO berstatus menunggu yang dapat diubah.']);
        }

        $d = $r->validate([
            'service_date' => 'required|date',
            'complaint' => 'required|string|max:2000',
        ]);

        DB::transaction(function () use ($order, $d) {
            $order->update([
                'keluhan' => $d['complaint'],
                'tanggal_masuk' => $d['service_date'].' '.($order->tanggal_masuk?->format('H:i:s') ?? now()->format('H:i:s')),
            ]);
            if ($order->id_booking) {
                Booking::whereKey($order->id_booking)->update([
                    'tanggal_booking' => $d['service_date'],
                    'keluhan' => $d['complaint'],
                ]);
            }
        });

        return back()->with('ok', 'Work order '.$order->no_wo.' berhasil diperbarui.');
    }

    public function deleteOrder(ServiceOrder $order)
    {
        $this->role('kasir', 'admin');
        if (! in_array($order->status, ['menunggu', 'dibatalkan'], true)) {
            throw ValidationException::withMessages(['order' => 'Hanya WO berstatus menunggu atau dibatalkan yang dapat dihapus.']);
        }

        DB::transaction(function () use ($order) {
            $bookingId = $order->id_booking;
            $order->details()->delete();
            $order->serviceDetails()->delete();
            $order->delete();
            if ($bookingId) {
                Booking::whereKey($bookingId)->delete();
            }
        });

        return back()->with('ok', 'Work order '.$order->no_wo.' berhasil dihapus.');
    }

    public function assign(Request $r, ServiceOrder $order)
    {
        $this->role('kasir', 'admin');
        $d = $r->validate(['mechanic_id' => ['required', Rule::exists('mekanik', 'id_mekanik')->where('status', 'tersedia')]]);
        DB::transaction(function () use ($order, $d) {
            $o = ServiceOrder::whereKey($order->id_wo)->lockForUpdate()->firstOrFail();
            $mechanic = Mechanic::whereKey($d['mechanic_id'])->lockForUpdate()->firstOrFail();
            if ($o->status !== 'menunggu' || $mechanic->status !== 'tersedia') {
                throw ValidationException::withMessages(['mechanic_id' => 'WO atau mekanik sudah tidak tersedia.']);
            }
            $o->update(['id_mekanik' => $mechanic->id_mekanik, 'id_kasir' => Auth::id(), 'status' => 'dikerjakan']);
            $mechanic->update(['status' => 'bekerja']);
            if ($o->id_booking) {
                Booking::whereKey($o->id_booking)->update(['status' => 'diterima']);
            }
        });

        return back()->with('ok', 'Mekanik berhasil ditugaskan.');
    }

    public function saveDetails(Request $r, ServiceOrder $order)
    {
        $this->role('mekanik');
        $this->orderAccess($order);
        $d = $r->validate(['work_notes' => 'required|string|max:3000', 'service_fee' => 'required|integer|min:0|max:100000000',
            'items' => 'array|max:30', 'items.*.sparepart_id' => 'required|integer|exists:suku_cadang,id_suku_cadang',
            'items.*.qty' => 'required|integer|min:1|max:10000']);
        $items = $d['items'] ?? [];
        $ids = array_column($items, 'sparepart_id');
        if (count($ids) !== count(array_unique($ids))) {
            throw ValidationException::withMessages(['items' => 'Barang yang sama cukup satu baris.']);
        }
        DB::transaction(function () use ($order, $d, $items) {
            $o = ServiceOrder::whereKey($order->id_wo)->lockForUpdate()->firstOrFail();
            if ($o->status !== 'dikerjakan') {
                throw ValidationException::withMessages(['items' => 'WO tidak dapat diubah.']);
            }
            // Stok divalidasi dan dipotong di sini (saat mekanik input pemakaian), bukan saat kasir menerima pembayaran.
            // Jika ada rincian lama (input ulang), stoknya dikembalikan dulu agar tidak terpotong dua kali.
            foreach ($o->details()->orderBy('id_suku_cadang')->get() as $old) {
                $part = Sparepart::whereKey($old->id_suku_cadang)->lockForUpdate()->firstOrFail();
                $this->movement($part, (int) $old->qty, 'masuk', 'Koreksi rincian '.$o->no_wo);
            }
            $o->details()->delete();
            $o->serviceDetails()->delete();
            $partsTotal = 0;
            usort($items, fn ($a, $b) => (int) $a['sparepart_id'] <=> (int) $b['sparepart_id']);
            foreach ($items as $item) {
                $part = Sparepart::whereKey($item['sparepart_id'])->lockForUpdate()->firstOrFail();
                if ((int) $part->stok < (int) $item['qty']) {
                    throw ValidationException::withMessages(['items' => 'Stok '.$part->nama_barang.' tidak cukup (tersisa '.(int) $part->stok.', diminta '.(int) $item['qty'].'). Rincian belum dikirim.']);
                }
                $this->movement($part, (int) $item['qty'], 'keluar', 'Pemakaian '.$o->no_wo);
                $subtotal = (float) $part->harga * (int) $item['qty'];
                $partsTotal += $subtotal;
                $o->details()->create(['id_suku_cadang' => $part->id_suku_cadang, 'qty' => $item['qty'],
                    'harga' => $part->harga, 'subtotal' => $subtotal]);
            }
            if ((int) $d['service_fee'] > 0) {
                $catalog = ServiceCatalog::firstOrCreate(['nama_jasa' => 'Jasa servis umum'], ['harga' => 0, 'status' => 'aktif']);
                $o->serviceDetails()->create(['id_jasa' => $catalog->id_jasa, 'qty' => 1, 'harga' => $d['service_fee'], 'subtotal' => $d['service_fee']]);
            }
            $o->update(['catatan_pekerjaan' => $d['work_notes'], 'total_jasa' => $d['service_fee'],
                'total_suku_cadang' => $partsTotal, 'total_biaya' => $partsTotal + (int) $d['service_fee'], 'status' => 'menunggu_pembayaran']);
        });

        return back()->with('ok', 'Rincian terkirim ke kasir dan stok suku cadang sudah dipotong.');
    }

    private function movement(Sparepart $part, int $qty, string $type, string $note): void
    {
        $before = $part->stok;
        $after = $before + ($type === 'keluar' ? -$qty : $qty);
        if ($after < 0) {
            throw ValidationException::withMessages(['stock' => 'Stok '.$part->nama_barang.' tidak cukup.']);
        }
        $part->update(['stok' => $after]);
        StockMovement::create(['id_suku_cadang' => $part->id_suku_cadang, 'id_user' => Auth::id(),
            'jenis' => $type, 'jumlah' => $qty, 'stok_sebelum' => $before, 'stok_sesudah' => $after, 'keterangan' => $note, 'tanggal' => now()]);
    }

    public function complete(Request $r, ServiceOrder $order)
    {
        $this->role('kasir', 'admin');
        $d = $r->validate(['metode_pembayaran' => 'required|in:tunai,transfer,qris,debit']);
        DB::transaction(function () use ($order, $d) {
            $o = ServiceOrder::whereKey($order->id_wo)->lockForUpdate()->firstOrFail();
            if ($o->status !== 'menunggu_pembayaran' || $o->payment()->exists()) {
                throw ValidationException::withMessages(['status' => 'WO belum siap ditagihkan atau sudah dibayar.']);
            }
            // Stok sudah dipotong saat mekanik mengirim rincian, jadi kasir tidak memotong stok lagi.
            $o->payment()->create(['no_nota' => 'NT-'.str_pad($o->id_wo, 7, '0', STR_PAD_LEFT),
                'tanggal_bayar' => now(), 'total_bayar' => $o->total_biaya,
                'metode_pembayaran' => $d['metode_pembayaran'], 'status' => 'lunas']);
            $o->update(['status' => 'selesai', 'tanggal_selesai' => now(), 'id_kasir' => Auth::id()]);
            if ($o->id_booking) {
                Booking::whereKey($o->id_booking)->update(['status' => 'selesai']);
            }
            if ($o->id_mekanik) {
                Mechanic::whereKey($o->id_mekanik)->update(['status' => 'tersedia']);
            }
        });

        return back()->with('ok', 'Pembayaran lunas, WO selesai.');
    }

    public function invoice(ServiceOrder $order)
    {
        $this->orderAccess($order);
        abort_unless($order->status === 'selesai', 404);

        return view('invoice', ['order' => $order->load('vehicle.owner', 'booking', 'mechanic', 'payment', 'details.sparepart')]);
    }

    public function parts(Request $r)
    {
        $this->role('kasir', 'admin');
        $search = trim((string) $r->query('q', ''));
        $query = Sparepart::orderBy('nama_barang');
        if ($search !== '') {
            $query->where(function ($sub) use ($search) {
                $sub->where('kode_barang', 'like', '%'.$search.'%')
                    ->orWhere('nama_barang', 'like', '%'.$search.'%');
            });
        }

        return view('parts', [
            'parts' => $query->get(),
            'search' => $search,
            'movements' => StockMovement::with('sparepart', 'user')->orderByDesc('id_riwayat')->limit(30)->get(),
        ]);
    }

    public function staff(Request $r)
    {
        $this->role('kasir', 'admin');
        $search = trim((string) $r->query('q', ''));
        $query = Mechanic::with('user')->orderBy('nama_mekanik');
        if ($search !== '') {
            $query->where(function ($sub) use ($search) {
                $sub->where('nama_mekanik', 'like', '%'.$search.'%')
                    ->orWhere('no_hp', 'like', '%'.$search.'%')
                    ->orWhereHas('user', fn ($u) => $u->where('email', 'like', '%'.$search.'%'));
            });
        }

        return view('staff', [
            'mechanics' => $query->get(),
            'search' => $search,
        ]);
    }

    public function saveStaff(Request $r)
    {
        $this->role('kasir', 'admin');
        $d = $r->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|max:100|unique:users,email',
            'phone' => 'nullable|string|max:20',
            'password' => 'required|string|min:8|confirmed',
        ]);
        DB::transaction(function () use ($d) {
            $user = User::create(['nama' => $d['name'], 'email' => $d['email'], 'password' => $d['password'], 'role' => 'mekanik']);
            Mechanic::create([
                'id_user' => $user->id_user,
                'nama_mekanik' => $d['name'],
                'no_hp' => $d['phone'] ?? null,
                'status' => 'tersedia',
            ]);
        });

        return back()->with('ok', 'Akun mekanik berhasil dibuat.');
    }

    public function updateStaff(Request $r, Mechanic $mechanic)
    {
        $this->role('kasir', 'admin');
        $d = $r->validate([
            'name' => 'required|string|max:100',
            'phone' => 'nullable|string|max:20',
        ]);

        DB::transaction(function () use ($mechanic, $d) {
            $mechanic->update([
                'nama_mekanik' => $d['name'],
                'no_hp' => $d['phone'] ?? null,
            ]);
            if ($mechanic->user) {
                $mechanic->user->update(['nama' => $d['name']]);
            }
        });

        return back()->with('ok', 'Profil mekanik diperbarui.');
    }

    public function deleteStaff(Mechanic $mechanic)
    {
        $this->role('kasir', 'admin');
        if ($mechanic->orders()->exists()) {
            throw ValidationException::withMessages(['mechanic' => 'Mekanik tidak dapat dihapus karena sudah tercatat pada riwayat WO. Gunakan status Nonaktifkan.']);
        }

        DB::transaction(function () use ($mechanic) {
            $userId = $mechanic->id_user;
            $mechanic->delete();
            if ($userId && ! StockMovement::where('id_user', $userId)->exists() && ! ServiceOrder::where('id_kasir', $userId)->exists()) {
                User::whereKey($userId)->delete();
            }
        });

        return back()->with('ok', 'Data mekanik berhasil dihapus.');
    }

    public function linkStaff(Request $r, Mechanic $mechanic)
    {
        $this->role('kasir', 'admin');
        $d = $r->validate([
            'email' => 'required|email|max:100',
            'password' => 'nullable|string|min:8|confirmed',
        ]);
        DB::transaction(function () use ($d, $mechanic) {
            $m = Mechanic::whereKey($mechanic->id_mekanik)->lockForUpdate()->firstOrFail();
            if ($m->id_user) {
                throw ValidationException::withMessages(['email' => 'Mekanik sudah memiliki akun.']);
            }
            $u = User::where('email', $d['email'])->lockForUpdate()->first();
            if ($u) {
                if ($u->role !== 'mekanik' || $u->mechanicProfile) {
                    throw ValidationException::withMessages(['email' => 'Email ini sudah digunakan akun lain atau mekanik lain.']);
                }
            } else {
                if (empty($d['password'])) {
                    throw ValidationException::withMessages(['password' => 'Kata sandi wajib diisi untuk akun baru.']);
                }
                $u = User::create([
                    'nama' => $m->nama_mekanik,
                    'email' => $d['email'],
                    'password' => $d['password'],
                    'role' => 'mekanik',
                ]);
            }
            $m->update(['id_user' => $u->id_user]);
        });

        return back()->with('ok', 'Akun mekanik berhasil dihubungkan.');
    }

    public function staffStatus(Request $r, Mechanic $mechanic)
    {
        $this->role('kasir', 'admin');
        $d = $r->validate(['status' => 'required|in:tersedia,tidak_aktif']);
        DB::transaction(function () use ($mechanic, $d) {
            $m = Mechanic::whereKey($mechanic->id_mekanik)->lockForUpdate()->firstOrFail();
            if ($m->orders()->whereIn('status', ['dikerjakan', 'menunggu_pembayaran'])->exists()) {
                throw ValidationException::withMessages(['status' => 'Mekanik masih menangani WO.']);
            }
            $m->update(['status' => $d['status']]);
        });

        return back()->with('ok', 'Status mekanik diperbarui.');
    }

    public function savePart(Request $r)
    {
        $this->role('kasir', 'admin');
        $id = $r->input('id');
        $d = $r->validate([
            'id' => 'nullable|exists:suku_cadang,id_suku_cadang',
            'code' => ['required', 'string', 'max:30', Rule::unique('suku_cadang', 'kode_barang')->ignore($id, 'id_suku_cadang')],
            'name' => 'required|string|max:100',
            'price' => 'required|integer|min:0|max:100000000',
            'min_stock' => 'required|integer|min:0',
            'stock' => $id ? 'prohibited' : 'required|integer|min:0',
        ]);
        DB::transaction(function () use ($d, $id) {
            if ($id) {
                Sparepart::findOrFail($id)->update([
                    'kode_barang' => $d['code'],
                    'nama_barang' => $d['name'],
                    'harga' => $d['price'],
                    'stok_minimum' => $d['min_stock'],
                ]);
            } else {
                $part = Sparepart::create([
                    'kode_barang' => $d['code'],
                    'nama_barang' => $d['name'],
                    'harga' => $d['price'],
                    'stok' => 0,
                    'stok_minimum' => $d['min_stock'],
                ]);
                if ($d['stock'] > 0) {
                    $this->movement($part, (int) $d['stock'], 'masuk', 'Stok awal');
                }
            }
        });

        return back()->with('ok', 'Data suku cadang disimpan.');
    }

    public function restock(Request $r, Sparepart $part)
    {
        $this->role('kasir', 'admin');
        $d = $r->validate(['qty' => 'required|integer|min:1|max:100000']);
        DB::transaction(function () use ($part, $d) {
            $locked = Sparepart::whereKey($part->id_suku_cadang)->lockForUpdate()->firstOrFail();
            $this->movement($locked, (int) $d['qty'], 'masuk', 'Restock');
        });

        return back()->with('ok', 'Stok ditambahkan.');
    }

    public function deletePart(Sparepart $part)
    {
        $this->role('kasir', 'admin');
        if (ServiceDetail::where('id_suku_cadang', $part->id_suku_cadang)->exists()) {
            throw ValidationException::withMessages(['part' => 'Suku cadang tidak dapat dihapus karena sudah pernah dipakai pada transaksi WO.']);
        }

        DB::transaction(function () use ($part) {
            StockMovement::where('id_suku_cadang', $part->id_suku_cadang)->delete();
            $part->delete();
        });

        return back()->with('ok', 'Suku cadang berhasil dihapus.');
    }

    public function analytics(Request $r)
    {
        $this->role('kasir', 'admin');
        $d = $r->validate([
            'from' => 'nullable|date',
            'to' => 'nullable|date|after_or_equal:from',
        ]);
        $from = $d['from'] ?? null;
        $to = $d['to'] ?? null;

        // 1. Indikator utama dari query agregasi (SUM, COUNT, AVG)
        $kpi = ServiceOrder::where('status', 'selesai')
            ->when($from, fn ($q) => $q->whereDate('tanggal_selesai', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('tanggal_selesai', '<=', $to))
            ->selectRaw('COUNT(*) as tx_count, COALESCE(SUM(total_biaya), 0) as total_revenue, COALESCE(AVG(total_biaya), 0) as avg_revenue, COALESCE(SUM(total_jasa), 0) as total_labor, COALESCE(SUM(total_suku_cadang), 0) as total_parts')
            ->first();

        // 2. Suku cadang terlaris (GROUP BY + SUM)
        $topParts = DB::table('detail_suku_cadang as d')
            ->join('work_order as w', 'w.id_wo', '=', 'd.id_wo')
            ->join('suku_cadang as s', 's.id_suku_cadang', '=', 'd.id_suku_cadang')
            ->where('w.status', 'selesai')
            ->when($from, fn ($q) => $q->whereDate('w.tanggal_selesai', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('w.tanggal_selesai', '<=', $to))
            ->groupBy('s.id_suku_cadang', 's.nama_barang')
            ->selectRaw('s.nama_barang, SUM(d.qty) as total_qty, SUM(d.subtotal) as total_sales')
            ->orderByDesc('total_qty')
            ->limit(6)
            ->get();

        // 3. Tren pendapatan & transaksi per bulan (GROUP BY bulan)
        $monthExpr = DB::getDriverName() === 'sqlite'
            ? "strftime('%Y-%m', tanggal_selesai)"
            : "DATE_FORMAT(tanggal_selesai, '%Y-%m')";

        $monthly = ServiceOrder::where('status', 'selesai')
            ->whereNotNull('tanggal_selesai')
            ->when($from, fn ($q) => $q->whereDate('tanggal_selesai', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('tanggal_selesai', '<=', $to))
            ->selectRaw("$monthExpr as periode, COUNT(*) as jumlah_wo, SUM(total_biaya) as pendapatan")
            ->groupByRaw($monthExpr)
            ->orderByRaw($monthExpr.' ASC')
            ->get();

        // 4. Komposisi metode pembayaran (GROUP BY metode_pembayaran)
        $payments = DB::table('pembayaran as p')
            ->join('work_order as w', 'w.id_wo', '=', 'p.id_wo')
            ->where('w.status', 'selesai')
            ->when($from, fn ($q) => $q->whereDate('w.tanggal_selesai', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('w.tanggal_selesai', '<=', $to))
            ->groupBy('p.metode_pembayaran')
            ->selectRaw('p.metode_pembayaran, COUNT(*) as jumlah, SUM(p.total_bayar) as total')
            ->orderByDesc('total')
            ->get();

        return view('analytics', [
            'from' => $from,
            'to' => $to,
            'kpi' => $kpi,
            'topParts' => $topParts,
            'monthly' => $monthly,
            'payments' => $payments,
            'bestPart' => $topParts->first(),
        ]);
    }

    public function forecast(Request $r)
    {
        $this->role('kasir', 'admin');
        $metric = in_array($r->query('metric'), ['revenue', 'count'], true) ? $r->query('metric') : 'revenue';
        $method = in_array($r->query('method'), ['sma', 'ses'], true) ? $r->query('method') : 'sma';
        $alpha = 0.5;
        $window = 3;

        $monthExpr = DB::getDriverName() === 'sqlite'
            ? "strftime('%Y-%m', tanggal_selesai)"
            : "DATE_FORMAT(tanggal_selesai, '%Y-%m')";

        $series = ServiceOrder::where('status', 'selesai')
            ->whereNotNull('tanggal_selesai')
            ->selectRaw("$monthExpr as periode, COUNT(*) as jumlah_wo, SUM(total_biaya) as pendapatan")
            ->groupByRaw($monthExpr)
            ->orderByRaw($monthExpr.' ASC')
            ->get()
            ->map(fn ($row) => [
                'periode' => (string) $row->periode,
                'actual' => $metric === 'count' ? (float) $row->jumlah_wo : (float) $row->pendapatan,
            ])
            ->values()
            ->all();

        $rows = [];
        $absErrors = [];
        $sqErrors = [];
        $apeList = [];
        $nextForecast = null;
        $nextPeriod = null;

        $n = count($series);
        if ($n > 0) {
            $lastPeriod = Carbon::createFromFormat('Y-m', $series[$n - 1]['periode'])->startOfMonth();
            $nextPeriod = $lastPeriod->copy()->addMonth()->format('Y-m');
        }

        if ($method === 'sma') {
            for ($i = 0; $i < $n; $i++) {
                $actual = $series[$i]['actual'];
                $pred = null;
                if ($i >= $window) {
                    $sum = 0;
                    for ($k = $i - $window; $k < $i; $k++) {
                        $sum += $series[$k]['actual'];
                    }
                    $pred = $sum / $window;
                }
                $err = $pred !== null ? ($actual - $pred) : null;
                $absErr = $err !== null ? abs($err) : null;
                $sqErr = $err !== null ? ($err * $err) : null;
                $ape = ($pred !== null && $actual > 0) ? (abs($err) / $actual) * 100 : null;

                if ($absErr !== null) {
                    $absErrors[] = $absErr;
                    $sqErrors[] = $sqErr;
                }
                if ($ape !== null) {
                    $apeList[] = $ape;
                }

                $rows[] = [
                    'periode' => $series[$i]['periode'],
                    'actual' => $actual,
                    'forecast' => $pred,
                    'error' => $err,
                    'abs_error' => $absErr,
                    'sq_error' => $sqErr,
                    'ape' => $ape,
                ];
            }

            if ($n >= $window) {
                $sum = 0;
                for ($k = $n - $window; $k < $n; $k++) {
                    $sum += $series[$k]['actual'];
                }
                $nextForecast = $sum / $window;
            }
        } else {
            // Single Exponential Smoothing (alpha = 0.5), F_1 = A_1
            $prevForecast = null;
            for ($i = 0; $i < $n; $i++) {
                $actual = $series[$i]['actual'];
                if ($i === 0) {
                    $pred = $actual;
                    $err = null;
                    $absErr = null;
                    $sqErr = null;
                    $ape = null;
                } else {
                    $pred = ($alpha * $series[$i - 1]['actual']) + ((1 - $alpha) * $prevForecast);
                    $err = $actual - $pred;
                    $absErr = abs($err);
                    $sqErr = $err * $err;
                    $ape = $actual > 0 ? (abs($err) / $actual) * 100 : null;

                    $absErrors[] = $absErr;
                    $sqErrors[] = $sqErr;
                    if ($ape !== null) {
                        $apeList[] = $ape;
                    }
                }
                $prevForecast = $pred;

                $rows[] = [
                    'periode' => $series[$i]['periode'],
                    'actual' => $actual,
                    'forecast' => $i === 0 ? null : $pred,
                    'error' => $err,
                    'abs_error' => $absErr,
                    'sq_error' => $sqErr,
                    'ape' => $ape,
                ];
            }

            if ($n >= 2) {
                $nextForecast = ($alpha * $series[$n - 1]['actual']) + ((1 - $alpha) * $prevForecast);
            }
        }

        $mad = count($absErrors) ? array_sum($absErrors) / count($absErrors) : null;
        $mse = count($sqErrors) ? array_sum($sqErrors) / count($sqErrors) : null;
        $mape = count($apeList) ? array_sum($apeList) / count($apeList) : null;

        return view('forecast', [
            'metric' => $metric,
            'method' => $method,
            'alpha' => $alpha,
            'window' => $window,
            'rows' => $rows,
            'nextPeriod' => $nextPeriod,
            'nextForecast' => $nextForecast,
            'mad' => $mad,
            'mse' => $mse,
            'mape' => $mape,
        ]);
    }

    private function reportRows(Request $r)
    {
        $d = $r->validate(['from' => 'nullable|date', 'to' => 'nullable|date|after_or_equal:from']);

        return ServiceOrder::with('vehicle.owner', 'payment')->where('status', 'selesai')
            ->when($d['from'] ?? null, fn ($q, $v) => $q->whereDate('tanggal_selesai', '>=', $v))
            ->when($d['to'] ?? null, fn ($q, $v) => $q->whereDate('tanggal_selesai', '<=', $v))
            ->orderByDesc('tanggal_selesai')->get();
    }

    public function report(Request $r)
    {
        $this->role('kasir', 'admin');

        return view('report', ['orders' => $this->reportRows($r)]);
    }

    public function csv(Request $r)
    {
        $this->role('kasir', 'admin');
        $orders = $this->reportRows($r);

        return response()->streamDownload(function () use ($orders) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Nomor WO', 'Tanggal selesai', 'Plat', 'Biaya jasa', 'Biaya suku cadang', 'Total'], ';');
            foreach ($orders as $o) {
                fputcsv($out, [
                    $o->no_wo,
                    $o->tanggal_selesai?->format('Y-m-d'),
                    $o->vehicle->plat_nomor,
                    $o->total_jasa,
                    $o->total_suku_cadang,
                    $o->total_biaya,
                ], ';');
            }
            fclose($out);
        }, 'laporan-servisin.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
