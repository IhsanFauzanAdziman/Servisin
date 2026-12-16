<?php
// Penjelasan: Migrasi struktur database yang dipakai modul bengkel.


use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Penjelasan: Membangun tabel dan relasi saat migrasi diterapkan.
    public function up(): void
    {
        if (! Schema::hasTable('users')) {
            // Penjelasan: Definisikan kolom dan relasi tabel berikut saat menyiapkan basis data.
            Schema::create('users', function (Blueprint $table) {
                $table->increments('id_user');
                $table->string('nama', 100);
                $table->string('email', 100)->unique();
                $table->string('password', 255);
                $table->enum('role', ['admin', 'kasir', 'mekanik', 'pelanggan']);
                $table->timestamp('created_at')->useCurrent();
            });
        }

        if (! Schema::hasTable('pelanggan')) {
            // Penjelasan: Definisikan kolom dan relasi tabel berikut saat menyiapkan basis data.
            Schema::create('pelanggan', function (Blueprint $table) {
                $table->increments('id_pelanggan');
                $table->unsignedInteger('id_user')->nullable()->unique();
                $table->string('nama_pelanggan', 100);
                $table->string('no_hp', 20);
                $table->text('alamat')->nullable();
                $table->timestamp('created_at')->useCurrent();

                // Penjelasan: Hubungkan kolom ini ke kunci tabel tujuan untuk menjaga konsistensi data.
                $table->foreign('id_user')->references('id_user')->on('users');
            });
        }

        if (! Schema::hasTable('motor')) {
            // Penjelasan: Definisikan kolom dan relasi tabel berikut saat menyiapkan basis data.
            Schema::create('motor', function (Blueprint $table) {
                $table->increments('id_motor');
                $table->unsignedInteger('id_pelanggan');
                $table->string('plat_nomor', 15)->unique();
                $table->string('merk', 50);
                $table->string('tipe', 50)->nullable();
                $table->smallInteger('tahun')->nullable();
                $table->string('warna', 30)->nullable();

                $table->index('plat_nomor', 'idx_motor_plat');
                // Penjelasan: Hubungkan kolom ini ke kunci tabel tujuan untuk menjaga konsistensi data.
                $table->foreign('id_pelanggan')->references('id_pelanggan')->on('pelanggan');
            });
        }

        if (! Schema::hasTable('mekanik')) {
            // Penjelasan: Definisikan kolom dan relasi tabel berikut saat menyiapkan basis data.
            Schema::create('mekanik', function (Blueprint $table) {
                $table->increments('id_mekanik');
                $table->unsignedInteger('id_user')->nullable()->unique();
                $table->string('nama_mekanik', 100);
                $table->string('no_hp', 20)->nullable();
                $table->enum('status', ['tersedia', 'bekerja', 'tidak_aktif'])->default('tersedia');

                // Penjelasan: Hubungkan kolom ini ke kunci tabel tujuan untuk menjaga konsistensi data.
                $table->foreign('id_user')->references('id_user')->on('users');
            });
        }

        if (! Schema::hasTable('booking')) {
            // Penjelasan: Definisikan kolom dan relasi tabel berikut saat menyiapkan basis data.
            Schema::create('booking', function (Blueprint $table) {
                $table->increments('id_booking');
                $table->unsignedInteger('id_pelanggan');
                $table->unsignedInteger('id_motor');
                $table->date('tanggal_booking');
                $table->text('keluhan');
                $table->enum('status', ['menunggu', 'diterima', 'dibatalkan', 'selesai'])->default('menunggu');
                $table->timestamp('created_at')->useCurrent();

                $table->index('tanggal_booking', 'idx_booking_tanggal');
                // Penjelasan: Hubungkan kolom ini ke kunci tabel tujuan untuk menjaga konsistensi data.
                $table->foreign('id_pelanggan')->references('id_pelanggan')->on('pelanggan');
                // Penjelasan: Hubungkan kolom ini ke kunci tabel tujuan untuk menjaga konsistensi data.
                $table->foreign('id_motor')->references('id_motor')->on('motor');
            });
        }

        if (! Schema::hasTable('jasa_servis')) {
            // Penjelasan: Definisikan kolom dan relasi tabel berikut saat menyiapkan basis data.
            Schema::create('jasa_servis', function (Blueprint $table) {
                $table->increments('id_jasa');
                $table->string('nama_jasa', 100);
                $table->text('deskripsi')->nullable();
                $table->decimal('harga', 12, 2);
                $table->enum('status', ['aktif', 'tidak_aktif'])->default('aktif');
            });
        }

        if (! Schema::hasTable('suku_cadang')) {
            // Penjelasan: Definisikan kolom dan relasi tabel berikut saat menyiapkan basis data.
            Schema::create('suku_cadang', function (Blueprint $table) {
                $table->increments('id_suku_cadang');
                $table->string('kode_barang', 30)->unique();
                $table->string('nama_barang', 100);
                $table->decimal('harga', 12, 2);
                $table->integer('stok')->default(0);
                $table->integer('stok_minimum')->default(5);
                $table->string('satuan', 20)->default('pcs');
                $table->timestamp('created_at')->useCurrent();

                $table->index('nama_barang', 'idx_stok_nama');
            });
        }

        if (! Schema::hasTable('work_order')) {
            // Penjelasan: Definisikan kolom dan relasi tabel berikut saat menyiapkan basis data.
            Schema::create('work_order', function (Blueprint $table) {
                $table->increments('id_wo');
                $table->string('no_wo', 30)->unique();
                $table->unsignedInteger('id_booking')->nullable();
                $table->unsignedInteger('id_pelanggan');
                $table->unsignedInteger('id_motor');
                $table->unsignedInteger('id_mekanik')->nullable();
                $table->unsignedInteger('id_kasir')->nullable();
                $table->dateTime('tanggal_masuk')->useCurrent();
                $table->dateTime('tanggal_selesai')->nullable();
                $table->text('keluhan');
                $table->text('catatan_pekerjaan')->nullable();
                $table->enum('status', ['menunggu', 'dikerjakan', 'menunggu_pembayaran', 'selesai', 'dibatalkan'])->default('menunggu');
                $table->decimal('total_jasa', 12, 2)->default(0);
                $table->decimal('total_suku_cadang', 12, 2)->default(0);
                $table->decimal('total_biaya', 12, 2)->default(0);

                $table->index('status', 'idx_wo_status');
                $table->index('tanggal_masuk', 'idx_wo_tanggal');
                // Penjelasan: Hubungkan kolom ini ke kunci tabel tujuan untuk menjaga konsistensi data.
                $table->foreign('id_booking')->references('id_booking')->on('booking');
                // Penjelasan: Hubungkan kolom ini ke kunci tabel tujuan untuk menjaga konsistensi data.
                $table->foreign('id_pelanggan')->references('id_pelanggan')->on('pelanggan');
                // Penjelasan: Hubungkan kolom ini ke kunci tabel tujuan untuk menjaga konsistensi data.
                $table->foreign('id_motor')->references('id_motor')->on('motor');
                // Penjelasan: Hubungkan kolom ini ke kunci tabel tujuan untuk menjaga konsistensi data.
                $table->foreign('id_mekanik')->references('id_mekanik')->on('mekanik');
                // Penjelasan: Hubungkan kolom ini ke kunci tabel tujuan untuk menjaga konsistensi data.
                $table->foreign('id_kasir')->references('id_user')->on('users');
            });
        }

        if (! Schema::hasTable('detail_jasa')) {
            // Penjelasan: Definisikan kolom dan relasi tabel berikut saat menyiapkan basis data.
            Schema::create('detail_jasa', function (Blueprint $table) {
                $table->increments('id_detail_jasa');
                $table->unsignedInteger('id_wo');
                $table->unsignedInteger('id_jasa');
                $table->integer('qty')->default(1);
                $table->decimal('harga', 12, 2);
                $table->decimal('subtotal', 12, 2);

                // Penjelasan: Hubungkan kolom ini ke kunci tabel tujuan untuk menjaga konsistensi data.
                $table->foreign('id_wo')->references('id_wo')->on('work_order');
                // Penjelasan: Hubungkan kolom ini ke kunci tabel tujuan untuk menjaga konsistensi data.
                $table->foreign('id_jasa')->references('id_jasa')->on('jasa_servis');
            });
        }

        if (! Schema::hasTable('detail_suku_cadang')) {
            // Penjelasan: Definisikan kolom dan relasi tabel berikut saat menyiapkan basis data.
            Schema::create('detail_suku_cadang', function (Blueprint $table) {
                $table->increments('id_detail_sparepart');
                $table->unsignedInteger('id_wo');
                $table->unsignedInteger('id_suku_cadang');
                $table->integer('qty');
                $table->decimal('harga', 12, 2);
                $table->decimal('subtotal', 12, 2);

                // Penjelasan: Hubungkan kolom ini ke kunci tabel tujuan untuk menjaga konsistensi data.
                $table->foreign('id_wo')->references('id_wo')->on('work_order');
                // Penjelasan: Hubungkan kolom ini ke kunci tabel tujuan untuk menjaga konsistensi data.
                $table->foreign('id_suku_cadang')->references('id_suku_cadang')->on('suku_cadang');
            });
        }

        if (! Schema::hasTable('riwayat_stok')) {
            // Penjelasan: Definisikan kolom dan relasi tabel berikut saat menyiapkan basis data.
            Schema::create('riwayat_stok', function (Blueprint $table) {
                $table->increments('id_riwayat');
                $table->unsignedInteger('id_suku_cadang');
                $table->unsignedInteger('id_user')->nullable();
                $table->enum('jenis', ['masuk', 'keluar', 'koreksi']);
                $table->integer('jumlah');
                $table->integer('stok_sebelum');
                $table->integer('stok_sesudah');
                $table->text('keterangan')->nullable();
                $table->dateTime('tanggal')->useCurrent();

                // Penjelasan: Hubungkan kolom ini ke kunci tabel tujuan untuk menjaga konsistensi data.
                $table->foreign('id_suku_cadang')->references('id_suku_cadang')->on('suku_cadang');
                // Penjelasan: Hubungkan kolom ini ke kunci tabel tujuan untuk menjaga konsistensi data.
                $table->foreign('id_user')->references('id_user')->on('users');
            });
        }

        if (! Schema::hasTable('pembayaran')) {
            // Penjelasan: Definisikan kolom dan relasi tabel berikut saat menyiapkan basis data.
            Schema::create('pembayaran', function (Blueprint $table) {
                $table->increments('id_pembayaran');
                $table->unsignedInteger('id_wo')->unique();
                $table->string('no_nota', 30)->unique();
                $table->dateTime('tanggal_bayar')->useCurrent();
                $table->decimal('total_bayar', 12, 2);
                $table->enum('metode_pembayaran', ['tunai', 'transfer', 'qris', 'debit']);
                $table->enum('status', ['belum_bayar', 'lunas'])->default('belum_bayar');

                // Penjelasan: Hubungkan kolom ini ke kunci tabel tujuan untuk menjaga konsistensi data.
                $table->foreign('id_wo')->references('id_wo')->on('work_order');
            });
        }
    }

    // Penjelasan: Menentukan tindakan ketika migrasi dibatalkan.
    public function down(): void
    {
        Schema::dropIfExists('pembayaran');
        Schema::dropIfExists('riwayat_stok');
        Schema::dropIfExists('detail_suku_cadang');
        Schema::dropIfExists('detail_jasa');
        Schema::dropIfExists('work_order');
        Schema::dropIfExists('suku_cadang');
        Schema::dropIfExists('jasa_servis');
        Schema::dropIfExists('booking');
        Schema::dropIfExists('mekanik');
        Schema::dropIfExists('motor');
        Schema::dropIfExists('pelanggan');
        Schema::dropIfExists('users');
    }
};
