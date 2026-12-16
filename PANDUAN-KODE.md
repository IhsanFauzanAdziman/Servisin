# Membaca kode Servisin di VS Code
Cari “Penjelasan:” dengan Ctrl+Shift+F. Untuk melihat perjalanan satu transaksi, mulai dari orders.blade.php, cari nama rutenya di routes/web.php, lalu buka fungsi tujuan di ServisinController.php.
## Tiga pertanyaan saat demo
- Mengapa yang dikirim id_motor? Plat dan tipe motor menjadi label untuk manusia. ID menghubungkan WO dengan satu baris kendaraan di database.
- Kapan stok berubah? Saat kasir menyelesaikan pembayaran, complete memanggil movement. Saldo awal dan akhir disimpan agar barang keluar dapat ditelusuri.
- Dari mana prediksi berasal? forecast mengelompokkan WO selesai menurut bulan. SMA-3 merata-ratakan tiga periode sebelumnya. Galat dihitung ketika prediksi dan aktual tersedia.
## Berkas pendukung
composer.json menentukan versi PHP, paket Laravel, autoload dan skrip Composer. JSON tidak menerima komentar. Logo SVG dan foto JPG merupakan aset visual. desain-figma.zip berisi sumber desain terpisah. .gitkeep mempertahankan direktori cache dalam repositori.


## Latihan presentasi dengan satu transaksi

Buka VS Code dan cari nama fungsi dengan Ctrl+Shift+F. Ikuti contoh motor yang datang langsung ke bengkel.

| Saat membuka kode | Contoh kalimat yang bisa disampaikan |
|---|---|
| orders.blade.php → vehicle_id | “Kasir mengenali motor dari plat dan tipenya. Saat saya klik Terbitkan work order, formulir mengirim ID motor, tanggal kedatangan, dan keluhan.” |
| web.php → orders.create | “Nama rute pada formulir menunjuk ke permintaan POST. Laravel meneruskan permintaan itu ke createOrder. Grup middleware membatasi siapa yang boleh mengaksesnya.” |
| ServisinController.php → createOrder dan newOrder | “Server memeriksa apakah ID tersebut ada di tabel motor. Kemudian baris motor dikunci dan status WO diperiksa lagi. Kalau ada pekerjaan yang masih aktif, sistem mengembalikan pesan ke formulir.” |
| assign → saveDetails | “Setelah kasir memilih mekanik, WO beralih dari menunggu ke dikerjakan. Mekanik mengisi tindakan, biaya jasa, dan jumlah barang. Server menghitung subtotal dari harga barang di database.” |
| complete → movement → invoice | “Saat kasir mencatat pembayaran, server mengurangi stok, menyimpan nota, menutup WO, dan mengembalikan mekanik ke status tersedia. Jika stok ternyata kurang, transaksi dibatalkan.” |

### Pertanyaan lanjutan yang bisa muncul

**Mengapa motor diperiksa dua kali?** Daftar pilihan dibuat ketika halaman dibuka. Sebelum kasir menekan tombol, pengguna lain mungkin sudah membuat WO untuk motor itu. Di newOrder, transaksi dan lockForUpdate membuat permintaan berikutnya menunggu sebelum memeriksa kondisi terbaru.

**Mengapa mekanik bisa masuk halaman WO yang sama dengan kasir?** Setelah login, kedua peran diarahkan ke orders. Di dalam fungsi orders, query untuk mekanik ditambah syarat id_mekanik. Aksi seperti pembayaran juga memiliki pemeriksaan peran sendiri di server.

**Apa beda harga yang terlihat di browser dan total yang disimpan?** calculate di orders.blade.php memberi perkiraan langsung ketika jumlah barang berubah. saveDetails di PHP membaca harga dari tabel suku_cadang dan menghitung ulang. Dengan biaya jasa Rp40.000 dan dua barang seharga Rp25.000, total WO menjadi Rp90.000.

**Apa bedanya migration, seeder, dan SQL?** Migration mendeskripsikan struktur tabel melalui kode Laravel. Seeder mengisi contoh akun dan transaksi. servisin.sql adalah dump dalam sintaks MySQL. Untuk database milik teman, DB_HOST, DB_DATABASE, DB_USERNAME, dan DB_PASSWORD di .env harus menunjuk ke server dan database yang diberikan.

**Bagaimana grafik dan prediksi memperoleh angka?** analytics mengelompokkan WO selesai berdasarkan bulan. forecast mengurutkan periode yang memiliki transaksi. Dengan metode SMA dan tiga nilai aktual 6, 9, 12 WO, prediksi berikutnya adalah 9 WO. Bulan tanpa transaksi tidak otomatis disisipkan sebagai nol.

**Apa arti simbol yang sering muncul?** Dalam PHP, $r adalah objek permintaan dan $d menampung hasil validasi pada fungsi yang menggunakannya. Tanda -> mengakses properti atau metode objek. Tanda ?-> berhenti dengan hasil null jika objeknya kosong. Di Blade, {{ }} menampilkan nilai dengan escaping HTML. Di model, belongsTo menunjuk ke satu baris induk melalui kunci asing, sedangkan hasMany mengambil kumpulan baris yang terkait.
