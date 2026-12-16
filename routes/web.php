<?php
// Penjelasan: Mendaftarkan alamat web, metode HTTP, pembatas akses, dan fungsi controller yang dipanggil.


use App\Http\Controllers\ServisinController as C;
use Illuminate\Support\Facades\Route;

// Penjelasan: GET / → home(). Menampilkan portal pemilihan akses Servisin.
Route::get('/', [C::class, 'home'])->name('home');
Route::redirect('/home.html', '/');
// Penjelasan: GET /cek-servis → check(). Mencari motor dari plat dan menampilkan status servisnya.
Route::get('/cek-servis', [C::class, 'check'])->name('check');
// Penjelasan: GET /masuk → loginForm(). Menyiapkan formulir masuk sesuai akses yang dipilih.
Route::get('/masuk', [C::class, 'loginForm'])->name('login');
// Penjelasan: POST /masuk → login(). Memeriksa kredensial serta peran, kemudian membuka ruang kerja pengguna.
Route::post('/masuk', [C::class, 'login'])->name('login.submit');
// Penjelasan: GET /daftar → registerForm(). Menampilkan formulir pendaftaran pelanggan.
Route::get('/daftar', [C::class, 'registerForm'])->name('register');
// Penjelasan: POST /daftar → register(). Menyimpan akun dan profil pelanggan agar kendaraan dapat dikaitkan dengan pemiliknya.
Route::post('/daftar', [C::class, 'register'])->name('register.submit');
// Penjelasan: POST /keluar → logout(). Mengakhiri sesi pengguna dan memperbarui token formulir.
Route::post('/keluar', [C::class, 'logout'])->name('logout');

// Alur: Laravel memeriksa sesi sebelum membuka semua rute di dalam grup ini.
Route::middleware('auth')->group(function () {
    // Penjelasan: GET /dashboard → dashboard(). Memilih halaman awal berdasarkan peran akun.
    Route::get('/dashboard', [C::class, 'dashboard'])->name('dashboard');
    // Penjelasan: GET /work-orders/{order}/nota → invoice(). Menyiapkan nota dari transaksi selesai beserta rincian biayanya.
    Route::get('/work-orders/{order}/nota', [C::class, 'invoice'])->name('orders.invoice');

    // Alur: EnsureRole memeriksa apakah akun punya salah satu peran berikut sebelum controller dijalankan: pelanggan.
    Route::middleware('role:pelanggan')->group(function () {
        // Penjelasan: POST /booking → book(). Memeriksa tanggal, keluhan, dan kepemilikan motor sebelum membuat booking.
        Route::post('/booking', [C::class, 'book'])->name('book');
    });

    // Alur: EnsureRole memeriksa apakah akun punya salah satu peran berikut sebelum controller dijalankan: pelanggan, kasir, admin.
    Route::middleware('role:pelanggan,kasir,admin')->group(function () {
        // Penjelasan: GET /kendaraan → vehicles(). Mengambil daftar motor sesuai hak akses dan pencarian pengguna.
        Route::get('/kendaraan', [C::class, 'vehicles'])->name('vehicles');
        // Penjelasan: POST /kendaraan → saveVehicle(). Memvalidasi identitas motor sebelum menghubungkannya dengan pemilik.
        Route::post('/kendaraan', [C::class, 'saveVehicle'])->name('vehicles.save');
        // Penjelasan: PUT /kendaraan/{vehicle} → updateVehicle(). Menyimpan koreksi data kendaraan yang dipilih.
        Route::put('/kendaraan/{vehicle}', [C::class, 'updateVehicle'])->name('vehicles.update');
        // Penjelasan: DELETE /kendaraan/{vehicle} → deleteVehicle(). Memeriksa apakah kendaraan boleh dihapus sebelum menghapus datanya.
        Route::delete('/kendaraan/{vehicle}', [C::class, 'deleteVehicle'])->name('vehicles.delete');
    });

    // Alur: EnsureRole memeriksa apakah akun punya salah satu peran berikut sebelum controller dijalankan: kasir, admin, mekanik.
    Route::middleware('role:kasir,admin,mekanik')->group(function () {
        // Penjelasan: GET /work-orders → orders(). Menyiapkan daftar pekerjaan, pilihan kendaraan, mekanik, dan barang untuk halaman operasional.
        Route::get('/work-orders', [C::class, 'orders'])->name('orders');
    });

    // Alur: EnsureRole memeriksa apakah akun punya salah satu peran berikut sebelum controller dijalankan: mekanik.
    Route::middleware('role:mekanik')->group(function () {
        // Penjelasan: POST /work-orders/{order}/details → saveDetails(). Menyimpan tindakan mekanik, rincian jasa dan barang, lalu menyerahkannya ke kasir.
        Route::post('/work-orders/{order}/details', [C::class, 'saveDetails'])->name('orders.details');
    });

    // Alur: EnsureRole memeriksa apakah akun punya salah satu peran berikut sebelum controller dijalankan: kasir, admin.
    Route::middleware('role:kasir,admin')->group(function () {
        // Penjelasan: POST /work-orders → createOrder(). Menerima kendaraan walk-in dan membuat WO berstatus menunggu.
        Route::post('/work-orders', [C::class, 'createOrder'])->name('orders.create');
        // Penjelasan: PUT /work-orders/{order} → updateOrder(). Memeriksa kondisi WO sebelum menyimpan perubahan.
        Route::put('/work-orders/{order}', [C::class, 'updateOrder'])->name('orders.update');
        // Penjelasan: DELETE /work-orders/{order} → deleteOrder(). Memeriksa kelayakan WO untuk dihapus.
        Route::delete('/work-orders/{order}', [C::class, 'deleteOrder'])->name('orders.delete');
        // Penjelasan: POST /work-orders/{order}/assign → assign(). Menautkan mekanik tersedia ke WO lalu memperbarui status keduanya.
        Route::post('/work-orders/{order}/assign', [C::class, 'assign'])->name('orders.assign');
        // Penjelasan: POST /work-orders/{order}/complete → complete(). Memeriksa pembayaran, mencatat barang keluar, dan menutup WO dalam satu transaksi.
        Route::post('/work-orders/{order}/complete', [C::class, 'complete'])->name('orders.complete');

        // Penjelasan: GET /suku-cadang → parts(). Memuat master barang dan riwayat perubahan stok.
        Route::get('/suku-cadang', [C::class, 'parts'])->name('parts');
        // Penjelasan: POST /suku-cadang → savePart(). Memvalidasi kode dan harga, lalu menyimpan barang baru atau perubahan barang lama.
        Route::post('/suku-cadang', [C::class, 'savePart'])->name('parts.save');
        // Penjelasan: POST /suku-cadang/{part}/restock → restock(). Menambah persediaan dan mencatat sumber perubahan saldo.
        Route::post('/suku-cadang/{part}/restock', [C::class, 'restock'])->name('parts.restock');
        // Penjelasan: DELETE /suku-cadang/{part} → deletePart(). Memeriksa apakah barang masih terkait transaksi sebelum menghapusnya.
        Route::delete('/suku-cadang/{part}', [C::class, 'deletePart'])->name('parts.delete');

        // Penjelasan: GET /mekanik → staff(). Mengambil data mekanik dan akun terkait untuk kasir atau admin.
        Route::get('/mekanik', [C::class, 'staff'])->name('staff');
        // Penjelasan: POST /mekanik → saveStaff(). Mendaftarkan mekanik beserta akun kerjanya.
        Route::post('/mekanik', [C::class, 'saveStaff'])->name('staff.save');
        // Penjelasan: PUT /mekanik/{mechanic} → updateStaff(). Memperbarui identitas mekanik yang dipilih.
        Route::put('/mekanik/{mechanic}', [C::class, 'updateStaff'])->name('staff.update');
        // Penjelasan: DELETE /mekanik/{mechanic} → deleteStaff(). Memeriksa hubungan mekanik dengan pekerjaan sebelum penghapusan.
        Route::delete('/mekanik/{mechanic}', [C::class, 'deleteStaff'])->name('staff.delete');
        // Penjelasan: POST /mekanik/{mechanic}/akun → linkStaff(). Menghubungkan profil mekanik yang sudah ada dengan akun untuk login.
        Route::post('/mekanik/{mechanic}/akun', [C::class, 'linkStaff'])->name('staff.link');
        // Penjelasan: POST /mekanik/{mechanic}/status → staffStatus(). Mengubah ketersediaan mekanik sesuai kondisi pekerjaan.
        Route::post('/mekanik/{mechanic}/status', [C::class, 'staffStatus'])->name('staff.status');

        // Penjelasan: GET /analitik → analytics(). Menghitung indikator berdasarkan WO selesai dalam periode pilihan.
        Route::get('/analitik', [C::class, 'analytics'])->name('analytics');
        // Penjelasan: GET /prediksi → forecast(). Menyusun deret bulanan, menghitung prediksi dan membandingkannya dengan nilai aktual.
        Route::get('/prediksi', [C::class, 'forecast'])->name('forecast');
        // Penjelasan: GET /laporan → report(). Mengirim transaksi terpilih ke halaman laporan pendapatan.
        Route::get('/laporan', [C::class, 'report'])->name('report');
        // Penjelasan: GET /laporan/csv → csv(). Menulis transaksi hasil filter ke berkas CSV untuk diunduh.
        Route::get('/laporan/csv', [C::class, 'csv'])->name('report.csv');
    });
});
