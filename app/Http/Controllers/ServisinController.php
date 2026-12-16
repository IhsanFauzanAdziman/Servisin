<?php
// Penjelasan: Mengolah permintaan dari halaman Servisin, memeriksa aturan bisnis, lalu mengembalikan halaman, pengalihan atau unduhan.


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
    // Penjelasan: Memastikan peran pengguna diizinkan menjalankan tindakan ini.
    private function role(string ...$roles): void
    {
        // Alur: Peran dibaca dari akun yang sedang login. Jika di luar daftar yang diterima fungsi ini, server mengembalikan HTTP 403.
        abort_unless(in_array(Auth::user()->role, $roles, true), 403);
        if (Auth::user()->role === 'mekanik') {
            abort_unless(Auth::user()->mechanicProfile && Auth::user()->mechanicProfile->status !== 'tidak_aktif', 403);
        }
    }

    // Penjelasan: Memeriksa hubungan pengguna dengan WO sebelum membuka data pekerjaan.
    private function orderAccess(ServiceOrder $order): void
    {
        if (Auth::user()->role === 'pelanggan') {
            // Alur: Bandingkan pemilik WO dengan profil pelanggan di sesi. Mengetahui nomor WO saja belum memberi akses ke data pelanggan lain.
            abort_unless($order->id_pelanggan === Auth::user()->customerProfile?->id_pelanggan, 403);
        }
        if (Auth::user()->role === 'mekanik') {
            // Alur: ID mekanik pada WO menunjukkan penanggung jawabnya. Hanya mekanik dengan profil yang cocok dapat melanjutkan.
            abort_unless($order->id_mekanik === Auth::user()->mechanicProfile?->id_mekanik, 403);
        }
    }

    // Penjelasan: Menampilkan portal pemilihan akses Servisin.
    public function home()
    {
        return view('home');
    }

    // Penjelasan: Menyiapkan formulir masuk sesuai akses yang dipilih.
    public function loginForm()
    {
        if (Auth::check()) {
            return redirect()->route(Auth::user()->role === 'pelanggan' ? 'dashboard' : 'orders');
        }

        return view('login-figma');
    }

    // Penjelasan: Menampilkan formulir pendaftaran pelanggan.
    public function registerForm()
    {
        if (Auth::check()) {
            return redirect()->route(Auth::user()->role === 'pelanggan' ? 'dashboard' : 'orders');
        }

        return view('auth', ['register' => true]);
    }

    // Penjelasan: Menyimpan akun dan profil pelanggan agar kendaraan dapat dikaitkan dengan pemiliknya.
    public function register(Request $r)
    {
        // Penjelasan: Periksa isian sesuai aturan berikut sebelum data digunakan. Laravel mengembalikan kesalahan formulir bila isian tidak memenuhi aturan.
        $d = $r->validate(['name' => 'required|string|max:100', 'email' => 'required|email|max:100|unique:users,email',
            'phone' => 'required|string|max:20', 'password' => 'required|string|min:8|confirmed']);
        // Penjelasan: Satukan perubahan berikut. Jika salah satu proses gagal, perubahan lain dalam transaksi ikut dibatalkan.
        $u = DB::transaction(function () use ($d) {
            // Alur: Registrasi publik menetapkan peran pelanggan di server. Model User memakai cast hashed untuk menyimpan kata sandi sebagai hash.
            $u = User::create(['nama' => $d['name'], 'email' => $d['email'], 'password' => $d['password'], 'role' => 'pelanggan']);
            // Alur: Pakai ID akun yang baru dibuat sebagai penghubung ke identitas pelanggan. Data login dan data pemilik motor punya tabel masing-masing.
            Customer::create(['id_user' => $u->id_user, 'nama_pelanggan' => $d['name'], 'no_hp' => $d['phone']]);

            return $u;
        });
        Auth::login($u);
        // Penjelasan: Ganti ID sesi setelah autentikasi berhasil.
        $r->session()->regenerate();

        return redirect()->route('dashboard');
    }

    // Penjelasan: Memeriksa kredensial serta peran, kemudian membuka ruang kerja pengguna.
    public function login(Request $r)
    {
        // Penjelasan: Periksa isian sesuai aturan berikut sebelum data digunakan. Laravel mengembalikan kesalahan formulir bila isian tidak memenuhi aturan.
        $d = $r->validate(['email' => 'required|email', 'password' => 'required|string',
            'login_role' => 'nullable|in:pelanggan,kasir,mekanik']);
        // Alur: Laravel mencari akun menggunakan email, kemudian memeriksa kata sandi terhadap hash yang tersimpan.
        if (! Auth::attempt(['email' => $d['email'], 'password' => $d['password']])) {
            throw ValidationException::withMessages(['email' => 'Email atau kata sandi salah.']);
        }
        $expected = $d['login_role'] ?? null;
        // Alur: Pilihan akses pada layar login harus sesuai peran akun. Admin juga diizinkan masuk melalui pilihan kasir.
        if ($expected && Auth::user()->role !== $expected && ! ($expected === 'kasir' && Auth::user()->role === 'admin')) {
            $actual = Auth::user()->role;
            Auth::logout();
            throw ValidationException::withMessages(['email' => 'Akun ini terdaftar sebagai '.$actual.'. Pilih akses sesuai peran akun.']);
        }
        if (Auth::user()->role === 'mekanik' && Auth::user()->mechanicProfile?->status === 'tidak_aktif') {
            Auth::logout();
            throw ValidationException::withMessages(['email' => 'Akun mekanik sedang tidak aktif.']);
        }
        // Alur: Login mekanik memerlukan profil untuk menentukan WO yang menjadi tanggung jawabnya. Akun yang belum terhubung dikembalikan ke formulir.
        if (Auth::user()->role === 'mekanik' && ! Auth::user()->mechanicProfile) {
            Auth::logout();
            throw ValidationException::withMessages(['email' => 'Akun mekanik belum ditautkan ke data mekanik. Minta kasir menghubungkan akun di menu Data Mekanik.']);
        }
        $role = Auth::user()->role;
        // Penjelasan: Ganti ID sesi setelah autentikasi berhasil.
        $r->session()->regenerate();
        $r->session()->forget('url.intended');

        // Alur: Pelanggan diarahkan ke garasi di dashboard. Kasir, mekanik, dan admin menuju daftar WO, dengan isi sesuai hak akses.
        return redirect()->route($role === 'pelanggan' ? 'dashboard' : 'orders');
    }

    // Penjelasan: Mengakhiri sesi pengguna dan memperbarui token formulir.
    public function logout(Request $r)
    {
        Auth::logout();
        // Penjelasan: Kosongkan sesi dan batalkan ID sesi lama.
        $r->session()->invalidate();
        $r->session()->regenerateToken();

        return redirect()->route('home');
    }

    // Penjelasan: Memilih halaman awal berdasarkan peran akun.
    public function dashboard()
    {
        if (Auth::user()->role !== 'pelanggan') {
            return redirect()->route('orders');
        }
        $id = Auth::user()->customerProfile?->id_pelanggan;

        return view('customer', ['vehicles' => Vehicle::where('id_pelanggan', $id)->orderBy('plat_nomor')->get(),
            'orders' => ServiceOrder::with('vehicle.owner', 'booking', 'mechanic')->where('id_pelanggan', $id)->orderByDesc('id_wo')->limit(30)->get()]);
    }

    // Penjelasan: Mengambil daftar motor sesuai hak akses dan pencarian pengguna.
    public function vehicles(Request $r)
    {
        $this->role('pelanggan', 'kasir', 'admin');
        $search = trim((string) $r->query('q', ''));
        $query = Vehicle::with('owner')->orderByDesc('id_motor');

        if (Auth::user()->role === 'pelanggan') {
            // Alur: Batasi hasil pencarian sejak query database agar daftar kendaraan pelanggan hanya berisi motor miliknya.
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

    // Penjelasan: Memvalidasi identitas motor sebelum menghubungkannya dengan pemilik.
    public function saveVehicle(Request $r)
    {
        $this->role('pelanggan', 'kasir', 'admin');
        // Penjelasan: Periksa isian sesuai aturan berikut sebelum data digunakan. Laravel mengembalikan kesalahan formulir bila isian tidak memenuhi aturan.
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
        // Penjelasan: Satukan perubahan berikut. Jika salah satu proses gagal, perubahan lain dalam transaksi ikut dibatalkan.
        DB::transaction(function () use ($d, $plate) {
            // Alur: Saat pelanggan mendaftarkan motor, ambil pemilik dari sesi. Saat petugas mendaftarkan motor, buat data pemilik dari formulir.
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

    // Penjelasan: Menyimpan koreksi data kendaraan yang dipilih.
    public function updateVehicle(Request $r, Vehicle $vehicle)
    {
        $this->role('pelanggan', 'kasir', 'admin');
        if (Auth::user()->role === 'pelanggan') {
            abort_unless($vehicle->id_pelanggan === Auth::user()->customerProfile?->id_pelanggan, 403);
        }

        // Penjelasan: Periksa isian sesuai aturan berikut sebelum data digunakan. Laravel mengembalikan kesalahan formulir bila isian tidak memenuhi aturan.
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

    // Penjelasan: Memeriksa apakah kendaraan boleh dihapus sebelum menghapus datanya.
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

    // Penjelasan: Menerbitkan WO untuk booking maupun walk-in. Motor diperiksa dalam transaksi agar satu kendaraan tidak punya dua pekerjaan aktif.
    private function newOrder(Vehicle $vehicle, array $d, bool $online): ServiceOrder
    {
        // Penjelasan: Satukan perubahan berikut. Jika salah satu proses gagal, perubahan lain dalam transaksi ikut dibatalkan.
        return DB::transaction(function () use ($vehicle, $d, $online) {
            // Penjelasan: Kunci baris yang sedang diproses sampai transaksi selesai agar dua permintaan tidak mengubah saldo atau status yang sama bersamaan.
            Vehicle::whereKey($vehicle->id_motor)->lockForUpdate()->firstOrFail();
            // Alur: Tiga status berikut dihitung sebagai servis aktif. Pemeriksaan diulang setelah baris motor dikunci, karena isi antrean bisa berubah sejak formulir dibuka.
            if ($vehicle->orders()->whereIn('status', ['menunggu', 'dikerjakan', 'menunggu_pembayaran'])->exists()) {
                throw ValidationException::withMessages(['vehicle_id' => 'Kendaraan masih memiliki servis aktif.']);
            }
            // Alur: Jalur booking membuat catatan jadwal dan keluhan. Pada jalur walk-in, variabel booking bernilai null.
            $booking = $online ? Booking::create(['id_pelanggan' => $vehicle->id_pelanggan, 'id_motor' => $vehicle->id_motor,
                'tanggal_booking' => $d['service_date'], 'keluhan' => $d['complaint'], 'status' => 'menunggu']) : null;

            // Alur: Nomor WO yang terlihat di layar memuat tanggal dan delapan karakter acak. Relasi database memakai kunci id_wo.
            return ServiceOrder::create(['no_wo' => 'WO-'.now()->format('ymd').'-'.strtoupper(Str::random(8)),
                'id_booking' => $booking?->id_booking, 'id_pelanggan' => $vehicle->id_pelanggan, 'id_motor' => $vehicle->id_motor,
                'id_kasir' => $online ? null : Auth::id(),
                'tanggal_masuk' => $online ? now() : ($d['service_date'].' '.now()->format('H:i:s')),
                'keluhan' => $d['complaint'], 'status' => 'menunggu']);
        });
    }

    // Penjelasan: Memeriksa tanggal, keluhan, dan kepemilikan motor sebelum membuat booking.
    public function book(Request $r)
    {
        $this->role('pelanggan');
        // Penjelasan: Periksa isian sesuai aturan berikut sebelum data digunakan. Laravel mengembalikan kesalahan formulir bila isian tidak memenuhi aturan.
        $d = $r->validate(['vehicle_id' => 'required|integer', 'service_date' => 'required|date|after_or_equal:today', 'complaint' => 'required|string|max:2000']);
        // Alur: Cari id_motor di antara kendaraan milik pelanggan yang login. ID motor pengguna lain tidak lolos pencarian ini.
        $vehicle = Vehicle::where('id_pelanggan', Auth::user()->customerProfile?->id_pelanggan)->findOrFail($d['vehicle_id']);
        $o = $this->newOrder($vehicle, $d, true);

        return redirect()->route('dashboard')->with('ok', 'Booking diterima: '.$o->no_wo);
    }

    // Penjelasan: Mencari motor dari plat dan menampilkan status servisnya.
    public function check(Request $r)
    {
        $plate = strtoupper(preg_replace('/\s+/', '', (string) $r->query('plate', '')));
        $vehicle = $plate ? Vehicle::where('plat_nomor', $plate)->with(['orders' => fn ($q) => $q->with('booking', 'mechanic')->orderByDesc('id_wo')->limit(15)])->first() : null;

        return view('check', compact('vehicle', 'plate'));
    }

    // Penjelasan: Menyiapkan daftar pekerjaan, pilihan kendaraan, mekanik, dan barang untuk halaman operasional.
    public function orders(Request $r)
    {
        $this->role('kasir', 'admin', 'mekanik');
        $search = trim((string) $r->query('q', ''));
        $status = (string) $r->query('status', '');

        // Alur: Muat kendaraan, pemilik, booking, mekanik dan rincian barang bersama daftar WO agar tampilan bisa mengakses relasi yang sudah dimuat.
        $q = ServiceOrder::with('vehicle.owner', 'booking', 'mechanic', 'details.sparepart')->orderByDesc('id_wo');
        if (Auth::user()->role === 'mekanik') {
            // Alur: Batasi antrean mekanik berdasarkan id_mekanik. Dua mekanik yang membuka halaman sama bisa melihat daftar berbeda.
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
            // Alur: Tampilkan paling banyak 20 WO per halaman. Filter pada URL tetap dibawa saat pengguna berpindah halaman.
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

    // Penjelasan: Menerima kendaraan walk-in dan membuat WO berstatus menunggu.
    public function createOrder(Request $r)
    {
        $this->role('kasir', 'admin');
        // Penjelasan: Periksa isian sesuai aturan berikut sebelum data digunakan. Laravel mengembalikan kesalahan formulir bila isian tidak memenuhi aturan.
        // Alur: Untuk walk-in, vehicle_id wajib cocok dengan id_motor pada tabel motor. Tanggal harus valid dan keluhan maksimal 2.000 karakter.
        $d = $r->validate(['vehicle_id' => 'required|exists:motor,id_motor', 'service_date' => 'required|date', 'complaint' => 'required|string|max:2000']);
        // Alur: Nilai false menandai penerimaan walk-in. Fungsi newOrder juga dipakai oleh booking agar aturan satu WO aktif berlaku di kedua jalur.
        $o = $this->newOrder(Vehicle::findOrFail($d['vehicle_id']), $d, false);

        return back()->with('ok', 'Work order '.$o->no_wo.' dibuat.');
    }

    // Penjelasan: Memeriksa kondisi WO sebelum menyimpan perubahan.
    public function updateOrder(Request $r, ServiceOrder $order)
    {
        $this->role('kasir', 'admin');
        if ($order->status !== 'menunggu') {
            throw ValidationException::withMessages(['order' => 'Hanya WO berstatus menunggu yang dapat diubah.']);
        }

        // Penjelasan: Periksa isian sesuai aturan berikut sebelum data digunakan. Laravel mengembalikan kesalahan formulir bila isian tidak memenuhi aturan.
        $d = $r->validate([
            'service_date' => 'required|date',
            'complaint' => 'required|string|max:2000',
        ]);

        // Penjelasan: Satukan perubahan berikut. Jika salah satu proses gagal, perubahan lain dalam transaksi ikut dibatalkan.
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

    // Penjelasan: Memeriksa kelayakan WO untuk dihapus.
    public function deleteOrder(ServiceOrder $order)
    {
        $this->role('kasir', 'admin');
        if (! in_array($order->status, ['menunggu', 'dibatalkan'], true)) {
            throw ValidationException::withMessages(['order' => 'Hanya WO berstatus menunggu atau dibatalkan yang dapat dihapus.']);
        }

        // Penjelasan: Satukan perubahan berikut. Jika salah satu proses gagal, perubahan lain dalam transaksi ikut dibatalkan.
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

    // Penjelasan: Menautkan mekanik tersedia ke WO lalu memperbarui status keduanya.
    public function assign(Request $r, ServiceOrder $order)
    {
        $this->role('kasir', 'admin');
        // Penjelasan: Periksa isian sesuai aturan berikut sebelum data digunakan. Laravel mengembalikan kesalahan formulir bila isian tidak memenuhi aturan.
        $d = $r->validate(['mechanic_id' => ['required', Rule::exists('mekanik', 'id_mekanik')->where('status', 'tersedia')]]);
        // Penjelasan: Satukan perubahan berikut. Jika salah satu proses gagal, perubahan lain dalam transaksi ikut dibatalkan.
        DB::transaction(function () use ($order, $d) {
            // Penjelasan: Kunci baris yang sedang diproses sampai transaksi selesai agar dua permintaan tidak mengubah saldo atau status yang sama bersamaan.
            $o = ServiceOrder::whereKey($order->id_wo)->lockForUpdate()->firstOrFail();
            // Penjelasan: Kunci baris yang sedang diproses sampai transaksi selesai agar dua permintaan tidak mengubah saldo atau status yang sama bersamaan.
            $mechanic = Mechanic::whereKey($d['mechanic_id'])->lockForUpdate()->firstOrFail();
            if ($o->status !== 'menunggu' || $mechanic->status !== 'tersedia') {
                throw ValidationException::withMessages(['mechanic_id' => 'WO atau mekanik sudah tidak tersedia.']);
            }
            // Alur: Penugasan menyimpan petugas penerima dan mekanik pada WO, mengubah WO menjadi dikerjakan, lalu menandai mekanik sedang bekerja.
            $o->update(['id_mekanik' => $mechanic->id_mekanik, 'id_kasir' => Auth::id(), 'status' => 'dikerjakan']);
            $mechanic->update(['status' => 'bekerja']);
            if ($o->id_booking) {
                Booking::whereKey($o->id_booking)->update(['status' => 'diterima']);
            }
        });

        return back()->with('ok', 'Mekanik berhasil ditugaskan.');
    }

    // Penjelasan: Menyimpan tindakan mekanik, rincian jasa dan barang, lalu menyerahkannya ke kasir.
    public function saveDetails(Request $r, ServiceOrder $order)
    {
        $this->role('mekanik');
        $this->orderAccess($order);
        // Penjelasan: Periksa isian sesuai aturan berikut sebelum data digunakan. Laravel mengembalikan kesalahan formulir bila isian tidak memenuhi aturan.
        $d = $r->validate(['work_notes' => 'required|string|max:3000', 'service_fee' => 'required|integer|min:0|max:100000000',
            'items' => 'array|max:30', 'items.*.sparepart_id' => 'required|integer|exists:suku_cadang,id_suku_cadang',
            'items.*.qty' => 'required|integer|min:1|max:10000']);
        $items = $d['items'] ?? [];
        // Alur: Ambil ID barang dari setiap baris formulir. Perbandingan dengan daftar ID unik mendeteksi barang yang dimasukkan dua kali.
        $ids = array_column($items, 'sparepart_id');
        if (count($ids) !== count(array_unique($ids))) {
            throw ValidationException::withMessages(['items' => 'Barang yang sama cukup satu baris.']);
        }
        // Penjelasan: Satukan perubahan berikut. Jika salah satu proses gagal, perubahan lain dalam transaksi ikut dibatalkan.
        DB::transaction(function () use ($order, $d, $items) {
            // Penjelasan: Kunci baris yang sedang diproses sampai transaksi selesai agar dua permintaan tidak mengubah saldo atau status yang sama bersamaan.
            $o = ServiceOrder::whereKey($order->id_wo)->lockForUpdate()->firstOrFail();
            if ($o->status !== 'dikerjakan') {
                throw ValidationException::withMessages(['items' => 'WO tidak dapat diubah.']);
            }
            // Alur: Ganti rincian WO dengan hasil formulir dalam satu transaksi agar biaya lama dan baru tidak terhitung dua kali.
            $o->details()->delete();
            $o->serviceDetails()->delete();
            $partsTotal = 0;
            foreach ($items as $item) {
                // Alur: Ambil harga satuan dari data barang di server. Jumlah pemakaian berasal dari formulir mekanik.
                $part = Sparepart::findOrFail($item['sparepart_id']);
                // Alur: Subtotal satu jenis barang adalah harga satuan dikali jumlah. Misalnya dua barang seharga Rp25.000 menghasilkan Rp50.000.
                $subtotal = (float) $part->harga * (int) $item['qty'];
                $partsTotal += $subtotal;
                $o->details()->create(['id_suku_cadang' => $part->id_suku_cadang, 'qty' => $item['qty'],
                    'harga' => $part->harga, 'subtotal' => $subtotal]);
            }
            if ((int) $d['service_fee'] > 0) {
                $catalog = ServiceCatalog::firstOrCreate(['nama_jasa' => 'Jasa servis umum'], ['harga' => 0, 'status' => 'aktif']);
                $o->serviceDetails()->create(['id_jasa' => $catalog->id_jasa, 'qty' => 1, 'harga' => $d['service_fee'], 'subtotal' => $d['service_fee']]);
            }
            // Alur: Gabungkan biaya jasa dengan seluruh subtotal barang. Setelah rincian dikirim, WO masuk antrean pembayaran kasir.
            $o->update(['catatan_pekerjaan' => $d['work_notes'], 'total_jasa' => $d['service_fee'],
                'total_suku_cadang' => $partsTotal, 'total_biaya' => $partsTotal + (int) $d['service_fee'], 'status' => 'menunggu_pembayaran']);
        });

        return back()->with('ok', 'Rincian terkirim ke kasir.');
    }

    // Penjelasan: Menghitung saldo akhir dan mencatat saldo sebelum serta sesudah mutasi.
    private function movement(Sparepart $part, int $qty, string $type, string $note): void
    {
        $before = $part->stok;
        // Alur: Barang keluar mengurangi saldo dan barang masuk menambahnya. Saldo akhir diperiksa sebelum perubahan disimpan.
        $after = $before + ($type === 'keluar' ? -$qty : $qty);
        if ($after < 0) {
            throw ValidationException::withMessages(['stock' => 'Stok '.$part->nama_barang.' tidak cukup.']);
        }
        $part->update(['stok' => $after]);
        // Alur: Rekam pengguna, jumlah, waktu, dan saldo sebelum/sesudah agar kasir bisa menelusuri penyebab perubahan stok.
        StockMovement::create(['id_suku_cadang' => $part->id_suku_cadang, 'id_user' => Auth::id(),
            'jenis' => $type, 'jumlah' => $qty, 'stok_sebelum' => $before, 'stok_sesudah' => $after, 'keterangan' => $note, 'tanggal' => now()]);
    }

    // Penjelasan: Memeriksa pembayaran, mencatat barang keluar, dan menutup WO dalam satu transaksi.
    public function complete(Request $r, ServiceOrder $order)
    {
        $this->role('kasir', 'admin');
        // Penjelasan: Periksa isian sesuai aturan berikut sebelum data digunakan. Laravel mengembalikan kesalahan formulir bila isian tidak memenuhi aturan.
        $d = $r->validate(['metode_pembayaran' => 'required|in:tunai,transfer,qris,debit']);
        // Penjelasan: Satukan perubahan berikut. Jika salah satu proses gagal, perubahan lain dalam transaksi ikut dibatalkan.
        DB::transaction(function () use ($order, $d) {
            // Penjelasan: Kunci baris yang sedang diproses sampai transaksi selesai agar dua permintaan tidak mengubah saldo atau status yang sama bersamaan.
            $o = ServiceOrder::whereKey($order->id_wo)->lockForUpdate()->firstOrFail();
            // Alur: Kasir hanya dapat menagih WO yang menunggu pembayaran dan belum memiliki pembayaran. Ini juga mencegah pengiriman ulang mengurangi stok dua kali.
            if ($o->status !== 'menunggu_pembayaran' || $o->payment()->exists()) {
                throw ValidationException::withMessages(['status' => 'WO belum siap ditagihkan atau sudah dibayar.']);
            }
            foreach ($o->details()->orderBy('id_suku_cadang')->get() as $detail) {
                // Penjelasan: Kunci baris yang sedang diproses sampai transaksi selesai agar dua permintaan tidak mengubah saldo atau status yang sama bersamaan.
                $part = Sparepart::whereKey($detail->id_suku_cadang)->lockForUpdate()->firstOrFail();
                // Alur: Kurangi persediaan sesuai jumlah pada detail WO saat pembayaran diproses. Catatan mutasi menyertakan nomor WO.
                $this->movement($part, (int) $detail->qty, 'keluar', 'Pemakaian '.$o->no_wo);
            }
            // Alur: Bentuk nomor nota dari id_wo dan simpan total yang sudah dihitung server bersama metode pembayaran pilihan kasir.
            $o->payment()->create(['no_nota' => 'NT-'.str_pad($o->id_wo, 7, '0', STR_PAD_LEFT),
                'tanggal_bayar' => now(), 'total_bayar' => $o->total_biaya,
                'metode_pembayaran' => $d['metode_pembayaran'], 'status' => 'lunas']);
            $o->update(['status' => 'selesai', 'tanggal_selesai' => now(), 'id_kasir' => Auth::id()]);
            if ($o->id_booking) {
                Booking::whereKey($o->id_booking)->update(['status' => 'selesai']);
            }
            if ($o->id_mekanik) {
                // Alur: Setelah transaksi selesai, ubah mekanik menjadi tersedia agar dapat dipilih untuk WO berikutnya.
                Mechanic::whereKey($o->id_mekanik)->update(['status' => 'tersedia']);
            }
        });

        return back()->with('ok', 'Pembayaran lunas dan stok diperbarui.');
    }

    // Penjelasan: Menyiapkan nota dari transaksi selesai beserta rincian biayanya.
    public function invoice(ServiceOrder $order)
    {
        $this->orderAccess($order);
        // Alur: Nota hanya ditampilkan untuk WO selesai. Sebelum tahap ini rincian masih merupakan data pekerjaan.
        abort_unless($order->status === 'selesai', 404);

        return view('invoice', ['order' => $order->load('vehicle.owner', 'booking', 'mechanic', 'payment', 'details.sparepart')]);
    }

    // Penjelasan: Memuat master barang dan riwayat perubahan stok.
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

    // Penjelasan: Mengambil data mekanik dan akun terkait untuk kasir atau admin.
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

    // Penjelasan: Mendaftarkan mekanik beserta akun kerjanya.
    public function saveStaff(Request $r)
    {
        $this->role('kasir', 'admin');
        // Penjelasan: Periksa isian sesuai aturan berikut sebelum data digunakan. Laravel mengembalikan kesalahan formulir bila isian tidak memenuhi aturan.
        $d = $r->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|max:100|unique:users,email',
            'phone' => 'nullable|string|max:20',
            'password' => 'required|string|min:8|confirmed',
        ]);
        // Penjelasan: Satukan perubahan berikut. Jika salah satu proses gagal, perubahan lain dalam transaksi ikut dibatalkan.
        DB::transaction(function () use ($d) {
            // Alur: Buat kredensial dengan role mekanik, lalu gunakan ID akun untuk menghubungkannya ke profil yang dapat menerima penugasan.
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

    // Penjelasan: Memperbarui identitas mekanik yang dipilih.
    public function updateStaff(Request $r, Mechanic $mechanic)
    {
        $this->role('kasir', 'admin');
        // Penjelasan: Periksa isian sesuai aturan berikut sebelum data digunakan. Laravel mengembalikan kesalahan formulir bila isian tidak memenuhi aturan.
        $d = $r->validate([
            'name' => 'required|string|max:100',
            'phone' => 'nullable|string|max:20',
        ]);

        // Penjelasan: Satukan perubahan berikut. Jika salah satu proses gagal, perubahan lain dalam transaksi ikut dibatalkan.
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

    // Penjelasan: Memeriksa hubungan mekanik dengan pekerjaan sebelum penghapusan.
    public function deleteStaff(Mechanic $mechanic)
    {
        $this->role('kasir', 'admin');
        if ($mechanic->orders()->exists()) {
            throw ValidationException::withMessages(['mechanic' => 'Mekanik tidak dapat dihapus karena sudah tercatat pada riwayat WO. Gunakan status Nonaktifkan.']);
        }

        // Penjelasan: Satukan perubahan berikut. Jika salah satu proses gagal, perubahan lain dalam transaksi ikut dibatalkan.
        DB::transaction(function () use ($mechanic) {
            $userId = $mechanic->id_user;
            $mechanic->delete();
            if ($userId && ! StockMovement::where('id_user', $userId)->exists() && ! ServiceOrder::where('id_kasir', $userId)->exists()) {
                User::whereKey($userId)->delete();
            }
        });

        return back()->with('ok', 'Data mekanik berhasil dihapus.');
    }

    // Penjelasan: Menghubungkan profil mekanik yang sudah ada dengan akun untuk login.
    public function linkStaff(Request $r, Mechanic $mechanic)
    {
        $this->role('kasir', 'admin');
        // Penjelasan: Periksa isian sesuai aturan berikut sebelum data digunakan. Laravel mengembalikan kesalahan formulir bila isian tidak memenuhi aturan.
        $d = $r->validate([
            'email' => 'required|email|max:100',
            'password' => 'nullable|string|min:8|confirmed',
        ]);
        // Penjelasan: Satukan perubahan berikut. Jika salah satu proses gagal, perubahan lain dalam transaksi ikut dibatalkan.
        DB::transaction(function () use ($d, $mechanic) {
            // Penjelasan: Kunci baris yang sedang diproses sampai transaksi selesai agar dua permintaan tidak mengubah saldo atau status yang sama bersamaan.
            $m = Mechanic::whereKey($mechanic->id_mekanik)->lockForUpdate()->firstOrFail();
            if ($m->id_user) {
                throw ValidationException::withMessages(['email' => 'Mekanik sudah memiliki akun.']);
            }
            // Penjelasan: Kunci baris yang sedang diproses sampai transaksi selesai agar dua permintaan tidak mengubah saldo atau status yang sama bersamaan.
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
            // Alur: Simpan ID akun pada profil mekanik yang dipilih. Login menggunakan hubungan ini untuk memuat identitas dan antreannya.
            $m->update(['id_user' => $u->id_user]);
        });

        return back()->with('ok', 'Akun mekanik berhasil dihubungkan.');
    }

    // Penjelasan: Mengubah ketersediaan mekanik sesuai kondisi pekerjaan.
    public function staffStatus(Request $r, Mechanic $mechanic)
    {
        $this->role('kasir', 'admin');
        // Penjelasan: Periksa isian sesuai aturan berikut sebelum data digunakan. Laravel mengembalikan kesalahan formulir bila isian tidak memenuhi aturan.
        $d = $r->validate(['status' => 'required|in:tersedia,tidak_aktif']);
        // Penjelasan: Satukan perubahan berikut. Jika salah satu proses gagal, perubahan lain dalam transaksi ikut dibatalkan.
        DB::transaction(function () use ($mechanic, $d) {
            // Penjelasan: Kunci baris yang sedang diproses sampai transaksi selesai agar dua permintaan tidak mengubah saldo atau status yang sama bersamaan.
            $m = Mechanic::whereKey($mechanic->id_mekanik)->lockForUpdate()->firstOrFail();
            if ($m->orders()->whereIn('status', ['dikerjakan', 'menunggu_pembayaran'])->exists()) {
                throw ValidationException::withMessages(['status' => 'Mekanik masih menangani WO.']);
            }
            $m->update(['status' => $d['status']]);
        });

        return back()->with('ok', 'Status mekanik diperbarui.');
    }

    // Penjelasan: Memvalidasi kode dan harga, lalu menyimpan barang baru atau perubahan barang lama.
    public function savePart(Request $r)
    {
        $this->role('kasir', 'admin');
        $id = $r->input('id');
        // Penjelasan: Periksa isian sesuai aturan berikut sebelum data digunakan. Laravel mengembalikan kesalahan formulir bila isian tidak memenuhi aturan.
        $d = $r->validate([
            'id' => 'nullable|exists:suku_cadang,id_suku_cadang',
            'code' => ['required', 'string', 'max:30', Rule::unique('suku_cadang', 'kode_barang')->ignore($id, 'id_suku_cadang')],
            'name' => 'required|string|max:100',
            'price' => 'required|integer|min:0|max:100000000',
            'min_stock' => 'required|integer|min:0',
            'stock' => $id ? 'prohibited' : 'required|integer|min:0',
        ]);
        // Penjelasan: Satukan perubahan berikut. Jika salah satu proses gagal, perubahan lain dalam transaksi ikut dibatalkan.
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

    // Penjelasan: Menambah persediaan dan mencatat sumber perubahan saldo.
    public function restock(Request $r, Sparepart $part)
    {
        $this->role('kasir', 'admin');
        // Penjelasan: Periksa isian sesuai aturan berikut sebelum data digunakan. Laravel mengembalikan kesalahan formulir bila isian tidak memenuhi aturan.
        $d = $r->validate(['qty' => 'required|integer|min:1|max:100000']);
        // Penjelasan: Satukan perubahan berikut. Jika salah satu proses gagal, perubahan lain dalam transaksi ikut dibatalkan.
        DB::transaction(function () use ($part, $d) {
            // Penjelasan: Kunci baris yang sedang diproses sampai transaksi selesai agar dua permintaan tidak mengubah saldo atau status yang sama bersamaan.
            $locked = Sparepart::whereKey($part->id_suku_cadang)->lockForUpdate()->firstOrFail();
            $this->movement($locked, (int) $d['qty'], 'masuk', 'Restock');
        });

        return back()->with('ok', 'Stok ditambahkan.');
    }

    // Penjelasan: Memeriksa apakah barang masih terkait transaksi sebelum menghapusnya.
    public function deletePart(Sparepart $part)
    {
        $this->role('kasir', 'admin');
        if (ServiceDetail::where('id_suku_cadang', $part->id_suku_cadang)->exists()) {
            throw ValidationException::withMessages(['part' => 'Suku cadang tidak dapat dihapus karena sudah pernah dipakai pada transaksi WO.']);
        }

        // Penjelasan: Satukan perubahan berikut. Jika salah satu proses gagal, perubahan lain dalam transaksi ikut dibatalkan.
        DB::transaction(function () use ($part) {
            StockMovement::where('id_suku_cadang', $part->id_suku_cadang)->delete();
            $part->delete();
        });

        return back()->with('ok', 'Suku cadang berhasil dihapus.');
    }

    // Penjelasan: Menghitung indikator berdasarkan WO selesai dalam periode pilihan.
    public function analytics(Request $r)
    {
        $this->role('kasir', 'admin');
        // Penjelasan: Periksa isian sesuai aturan berikut sebelum data digunakan. Laravel mengembalikan kesalahan formulir bila isian tidak memenuhi aturan.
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

    // Penjelasan: Menyusun deret bulanan, menghitung prediksi dan membandingkannya dengan nilai aktual.
    public function forecast(Request $r)
    {
        $this->role('kasir', 'admin');
        $metric = in_array($r->query('metric'), ['revenue', 'count'], true) ? $r->query('metric') : 'revenue';
        $method = in_array($r->query('method'), ['sma', 'ses'], true) ? $r->query('method') : 'sma';
        // Penjelasan: Bobot pada exponential smoothing menentukan pengaruh nilai aktual terbaru.
        $alpha = 0.5;
        // Penjelasan: SMA memakai tiga periode sebelumnya sebagai dasar rata-rata.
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
                    // Penjelasan: Bagi jumlah nilai aktual tiga periode sebelumnya dengan tiga untuk mendapatkan prediksi.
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

        // Penjelasan: Hitung rata-rata galat absolut, galat kuadrat dan persentase galat absolut dari periode yang dapat dinilai.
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

    // Penjelasan: Memilih transaksi selesai yang masuk dalam rentang tanggal laporan.
    private function reportRows(Request $r)
    {
        // Penjelasan: Periksa isian sesuai aturan berikut sebelum data digunakan. Laravel mengembalikan kesalahan formulir bila isian tidak memenuhi aturan.
        $d = $r->validate(['from' => 'nullable|date', 'to' => 'nullable|date|after_or_equal:from']);

        return ServiceOrder::with('vehicle.owner', 'payment')->where('status', 'selesai')
            ->when($d['from'] ?? null, fn ($q, $v) => $q->whereDate('tanggal_selesai', '>=', $v))
            ->when($d['to'] ?? null, fn ($q, $v) => $q->whereDate('tanggal_selesai', '<=', $v))
            ->orderByDesc('tanggal_selesai')->get();
    }

    // Penjelasan: Mengirim transaksi terpilih ke halaman laporan pendapatan.
    public function report(Request $r)
    {
        $this->role('kasir', 'admin');

        return view('report', ['orders' => $this->reportRows($r)]);
    }

    // Penjelasan: Menulis transaksi hasil filter ke berkas CSV untuk diunduh.
    public function csv(Request $r)
    {
        $this->role('kasir', 'admin');
        $orders = $this->reportRows($r);

        // Alur: Tulis hasil filter langsung ke respons unduhan. Halaman laporan dan CSV memakai reportRows sehingga rentang tanggal keduanya sama.
        return response()->streamDownload(function () use ($orders) {
            $out = fopen('php://output', 'w');
            // Alur: Tulis penanda UTF-8 agar aplikasi spreadsheet dapat mengenali encoding saat membaca berkas.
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
