<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reservations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('pet_id')->nullable()->constrained('pets')->nullOnDelete();
            $table->foreignId('service_id')->constrained('services')->restrictOnDelete();
            // online = lewat website; datang_langsung / telepon = dicatat admin
            $table->enum('sumber', ['online', 'datang_langsung', 'telepon'])->default('online');

            // Pemilik
            $table->string('nama_pemilik', 100);
            $table->string('no_hp_pemilik', 20);
            $table->string('email_pemilik')->nullable();

            // Hewan (salinan saat reservasi, supaya riwayat tidak berubah bila data anabul diedit)
            $table->string('nama_hewan', 80);
            $table->enum('jenis_hewan', ['kucing', 'anjing']);
            $table->enum('jenis_kelamin', ['jantan', 'betina'])->nullable();
            $table->string('ras', 100)->nullable();
            $table->string('umur', 50)->nullable();
            $table->decimal('berat_kg', 5, 2);
            $table->enum('status_vaksin', ['sudah_vaksin', 'belum_vaksin', 'tidak_tahu'])->default('tidak_tahu');
            $table->enum('ukuran', ['small', 'medium', 'large', 'kucing'])->nullable();

            // Jadwal: grooming = tanggal + jam; pet hotel = tanggal (check-in) .. tanggal_checkout + jam_checkout
            $table->date('tanggal');
            $table->time('jam')->nullable();
            $table->date('tanggal_checkout')->nullable();
            $table->time('jam_checkout')->nullable();
            $table->unsignedSmallInteger('jumlah_hari')->default(1);

            // Biaya
            $table->unsignedInteger('harga_satuan');
            $table->unsignedInteger('total_biaya');
            $table->unsignedTinyInteger('dp_persen');
            $table->unsignedInteger('nominal_dp');
            $table->unsignedInteger('sisa_bayar');

            // Pembayaran
            $table->enum('opsi_bayar', ['dp', 'lunas'])->default('dp');
            $table->enum('metode_bayar', ['qris', 'transfer_bank', 'tunai'])->nullable();
            $table->string('bukti_path')->nullable();
            $table->timestamp('bukti_uploaded_at')->nullable();
            $table->string('nama_pengirim', 100)->nullable();
            $table->string('bank_pengirim', 60)->nullable();
            $table->timestamp('batas_bayar_at')->nullable();
            $table->timestamp('dp_dibayar_at')->nullable();
            $table->boolean('is_lunas')->default(false);
            $table->timestamp('lunas_at')->nullable();
            $table->enum('status_refund', ['none', 'perlu_refund_manual', 'selesai_refund'])->default('none');
            $table->string('alasan_tolak_bukti')->nullable();
            $table->text('catatan_tolak_bukti')->nullable();
            $table->timestamp('ditolak_at')->nullable();

            // Status
            $table->enum('status', ['menunggu_pembayaran', 'menunggu_verifikasi', 'disetujui', 'selesai', 'dibatalkan'])
                ->default('menunggu_pembayaran');
            $table->timestamp('disetujui_at')->nullable();
            $table->string('disetujui_oleh', 100)->nullable();
            $table->timestamp('selesai_at')->nullable();
            $table->timestamp('dibatalkan_at')->nullable();
            $table->enum('dibatalkan_oleh', ['admin', 'sistem', 'pelanggan'])->nullable();
            $table->text('alasan_batal')->nullable();

            // Skrining awal
            $table->boolean('kondisi_sehat')->default(true);
            $table->boolean('vaksin_valid')->default(true);
            $table->boolean('ada_kutu')->default(false);
            $table->boolean('galak_agresif')->default(false);
            $table->text('catatan_pemilik')->nullable();
            $table->boolean('perlu_pertimbangan')->default(false);

            $table->timestamps();

            $table->index(['status', 'batas_bayar_at']);
            $table->index(['tanggal', 'jam']);
            $table->index(['tanggal', 'tanggal_checkout']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reservations');
    }
};
