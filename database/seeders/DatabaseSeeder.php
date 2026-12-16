<?php
// Penjelasan: Mengisi akun, data master dan contoh transaksi enam bulan agar alur bisnis dan prediksi dapat dipelajari.


namespace Database\Seeders;

use App\Models\Customer;
use App\Models\Mechanic;
use App\Models\Payment;
use App\Models\ServiceCatalog;
use App\Models\ServiceDetail;
use App\Models\ServiceLabor;
use App\Models\ServiceOrder;
use App\Models\Sparepart;
use App\Models\StockMovement;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class DatabaseSeeder extends Seeder
{
    // Penjelasan: Menjalankan tahapan pengisian data contoh.
    public function run(): void
    {
        // 1. Akun demo utama (idempoten, tidak menimpa akun yang sudah ada)
        $accounts = [
            ['Kasir Servisin', 'kasir@servisin.local', 'kasir', 'kasir12345'],
            ['Dimas Mekanik', 'mekanik@servisin.local', 'mekanik', 'mekanik12345'],
            ['Budi Teknisi', 'budi@servisin.local', 'mekanik', 'mekanik12345'],
            ['Nadia Pelanggan', 'nadia@example.com', 'pelanggan', 'pelanggan123'],
        ];

        foreach ($accounts as [$name, $email, $role, $password]) {
            if (User::where('email', $email)->exists()) {
                $this->command?->line("$email sudah ada, akun tidak diubah.");

                continue;
            }

            $u = User::create([
                'nama' => $name,
                'email' => $email,
                'role' => $role,
                'password' => $password,
            ]);

            if ($role === 'mekanik') {
                Mechanic::create([
                    'id_user' => $u->id_user,
                    'nama_mekanik' => $name,
                    'no_hp' => $email === 'mekanik@servisin.local' ? '081234560001' : '081234560002',
                    'status' => 'tersedia',
                ]);
            }

            if ($role === 'pelanggan') {
                Customer::create([
                    'id_user' => $u->id_user,
                    'nama_pelanggan' => $name,
                    'no_hp' => '081299887766',
                    'alamat' => 'Jakarta Selatan',
                ]);
            }

            $this->command?->line("$role: $email | kata sandi: $password");
        }

        // 2. Data master jasa servis
        $catalog = ServiceCatalog::firstOrCreate(
            ['nama_jasa' => 'Jasa servis umum'],
            ['deskripsi' => 'Pemeriksaan dan perawatan berkala motor', 'harga' => 50000, 'status' => 'aktif']
        );

        // 3. Data master suku cadang
        $partsSeed = [
            ['OLI-MPX2', 'Oli MPX2 0.8L', 55000, 45, 10],
            ['OLI-SHL', 'Oli Shell Advance AX7', 72000, 35, 8],
            ['KMP-DPN', 'Kampas Rem Depan', 48000, 30, 6],
            ['KMP-BLK', 'Kampas Rem Belakang', 42000, 28, 6],
            ['BUS-NGK', 'Busi NGK CPR9EA', 28000, 50, 10],
            ['FLT-UDR', 'Filter Udara Matic', 65000, 22, 5],
            ['VBL-CVT', 'V-Belt CVT Ori', 145000, 16, 4],
            ['AKI-GS', 'Aki GS Astra GTZ5S', 235000, 12, 3],
        ];

        $parts = [];
        foreach ($partsSeed as [$code, $name, $price, $stock, $min]) {
            $parts[] = Sparepart::firstOrCreate(
                ['kode_barang' => $code],
                ['nama_barang' => $name, 'harga' => $price, 'stok' => $stock, 'stok_minimum' => $min, 'satuan' => 'pcs']
            );
        }

        // 4. Data master pelanggan & kendaraan
        $kasir = User::where('role', 'kasir')->first();
        $mechanics = Mechanic::orderBy('id_mekanik')->get();
        $nadiaCustomer = Customer::where('nama_pelanggan', 'Nadia Pelanggan')->first();

        $customerSeed = [
            ['Andi Pratama', '081311223301', 'B4821TMR', 'Honda', 'Vario 160', 2023],
            ['Rizky Ramadhan', '081311223302', 'B6190KLM', 'Yamaha', 'NMAX 155', 2022],
            ['Siti Rahmawati', '081311223303', 'B3412PQR', 'Honda', 'Beat Street', 2021],
            ['Fajar Nugroho', '081311223304', 'B7754XYZ', 'Yamaha', 'Aerox 155', 2024],
            ['Dewi Lestari', '081311223305', 'B2289ABC', 'Honda', 'Scoopy', 2022],
            ['Hendra Wijaya', '081311223306', 'B9012DEF', 'Honda', 'PCX 160', 2023],
        ];

        $vehicles = [];
        if ($nadiaCustomer) {
            $vehicles[] = Vehicle::firstOrCreate(
                ['plat_nomor' => 'B1024SRV'],
                ['id_pelanggan' => $nadiaCustomer->id_pelanggan, 'merk' => 'Honda', 'tipe' => 'Vario 125', 'tahun' => 2023]
            );
        }

        foreach ($customerSeed as [$cName, $hp, $plate, $brand, $model, $year]) {
            $cust = Customer::firstOrCreate(
                ['nama_pelanggan' => $cName, 'no_hp' => $hp],
                ['alamat' => 'Depok']
            );
            $vehicles[] = Vehicle::firstOrCreate(
                ['plat_nomor' => $plate],
                ['id_pelanggan' => $cust->id_pelanggan, 'merk' => $brand, 'tipe' => $model, 'tahun' => $year]
            );
        }

        // 5. Minimal 36 transaksi selesai mencakup 6 periode bulan untuk Analitik & Prediksi
        if (ServiceOrder::where('status', 'selesai')->count() >= 30) {
            $this->command?->line('Data transaksi analitik sudah tersedia (>= 30 WO selesai).');

            return;
        }

        $monthlyPlan = [
            // [offsetBulanDariSekarang, jumlahTransaksi, baseJasa]
            [5, 5, 65000],
            [4, 6, 70000],
            [3, 5, 75000],
            [2, 6, 80000],
            [1, 7, 85000],
            [0, 7, 90000],
        ];

        $complaints = [
            'Servis rutin dan ganti oli mesin',
            'Rem depan kurang pakem, bunyi berdecit',
            'Tarikan awal terasa berat, cek CVT',
            'Mesin susah distarter pagi hari',
            'Ganti busi dan bersihkan filter udara',
            'Servis berkala 10.000 km lengkap',
            'Getaran di bagian CVT saat kecepatan rendah',
        ];
        $notes = [
            'Ganti oli mesin, setel rem, cek tekanan ban.',
            'Ganti kampas rem dan bersihkan kaliper.',
            'Pembersihan CVT dan penggantian V-belt.',
            'Pengecekan kelistrikan dan ganti aki baru.',
            'Ganti busi, bersihkan throttle body dan filter udara.',
            'Tune up lengkap, ganti oli dan filter.',
        ];
        $methods = ['tunai', 'transfer', 'qris', 'debit'];

        $seq = 1;
        foreach ($monthlyPlan as [$monthsAgo, $count, $baseFee]) {
            $monthStart = Carbon::now()->startOfMonth()->subMonths($monthsAgo);

            for ($i = 0; $i < $count; $i++) {
                $day = min(26, 2 + ($i * 4));
                $entryDate = $monthStart->copy()->addDays($day)->setTime(9 + ($i % 6), 15);
                $doneDate = $entryDate->copy()->addHours(2);

                $vehicle = $vehicles[($seq - 1) % count($vehicles)];
                $mechanic = $mechanics[($seq - 1) % $mechanics->count()];
                $noWo = 'WO-SEED-'.$entryDate->format('ym').'-'.str_pad((string) $seq, 3, '0', STR_PAD_LEFT);

                if (ServiceOrder::where('no_wo', $noWo)->exists()) {
                    $seq++;

                    continue;
                }

                $partA = $parts[($seq - 1) % count($parts)];
                $partB = $parts[($seq + 2) % count($parts)];
                $useTwoParts = ($seq % 2 === 0);

                $fee = $baseFee + (($i % 3) * 15000);
                $partsTotal = (float) $partA->harga + ($useTwoParts ? (float) $partB->harga : 0);
                $total = $fee + $partsTotal;

                $wo = ServiceOrder::create([
                    'no_wo' => $noWo,
                    'id_booking' => null,
                    'id_pelanggan' => $vehicle->id_pelanggan,
                    'id_motor' => $vehicle->id_motor,
                    'id_mekanik' => $mechanic->id_mekanik,
                    'id_kasir' => $kasir?->id_user,
                    'tanggal_masuk' => $entryDate,
                    'tanggal_selesai' => $doneDate,
                    'keluhan' => $complaints[$seq % count($complaints)],
                    'catatan_pekerjaan' => $notes[$seq % count($notes)],
                    'status' => 'selesai',
                    'total_jasa' => $fee,
                    'total_suku_cadang' => $partsTotal,
                    'total_biaya' => $total,
                ]);

                ServiceLabor::create([
                    'id_wo' => $wo->id_wo,
                    'id_jasa' => $catalog->id_jasa,
                    'qty' => 1,
                    'harga' => $fee,
                    'subtotal' => $fee,
                ]);

                ServiceDetail::create([
                    'id_wo' => $wo->id_wo,
                    'id_suku_cadang' => $partA->id_suku_cadang,
                    'qty' => 1,
                    'harga' => $partA->harga,
                    'subtotal' => $partA->harga,
                ]);

                if ($useTwoParts) {
                    ServiceDetail::create([
                        'id_wo' => $wo->id_wo,
                        'id_suku_cadang' => $partB->id_suku_cadang,
                        'qty' => 1,
                        'harga' => $partB->harga,
                        'subtotal' => $partB->harga,
                    ]);
                }

                StockMovement::create([
                    'id_suku_cadang' => $partA->id_suku_cadang,
                    'id_user' => $kasir?->id_user,
                    'jenis' => 'keluar',
                    'jumlah' => 1,
                    'stok_sebelum' => $partA->stok + 1,
                    'stok_sesudah' => $partA->stok,
                    'keterangan' => 'Pemakaian '.$noWo,
                    'tanggal' => $doneDate,
                ]);

                Payment::create([
                    'id_wo' => $wo->id_wo,
                    'no_nota' => 'NT-'.str_pad((string) $wo->id_wo, 7, '0', STR_PAD_LEFT),
                    'tanggal_bayar' => $doneDate,
                    'total_bayar' => $total,
                    'metode_pembayaran' => $methods[$seq % count($methods)],
                    'status' => 'lunas',
                ]);

                $seq++;
            }
        }

        $this->command?->info('Seeder selesai: 36 transaksi work order selama 6 periode bulan berhasil dibuat.');
    }
}
