<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('pengaduan', function (Blueprint $table) {
            $table->id('id_pengaduan');
            $table->string('nomor_tiket', 20)->unique()->nullable();
            $table->foreignId('id_warga')
                ->constrained('users', 'id_user')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->foreignId('id_kelurahan')
                ->constrained('kelurahan', 'id_kelurahan')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->foreignId('id_kategori')
                ->constrained('kategori', 'id_kategori')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->foreignId('id_pekerja')
                ->nullable()
                ->constrained('users', 'id_user')
                ->cascadeOnUpdate()
                ->nullOnDelete();
            $table->string('judul_pengaduan', 120);
            $table->text('deskripsi_aduan');
            $table->string('alamat_kejadian', 150);
            $table->string('foto_bukti_awal', 255);
            $table->enum('status_terkini', [
                'menunggu_verifikasi',
                'didisposisikan',
                'diproses',
                'menunggu_konfirmasi',
                'selesai',
                'ditolak',
            ])->default('menunggu_verifikasi');
            $table->unsignedTinyInteger('jumlah_reopen')->default(0);
            $table->unsignedTinyInteger('rating_warga')->nullable();
            $table->timestamps();

            $table->index(['id_warga', 'created_at'], 'idx_pengaduan_warga_tanggal');
            $table->index(['id_kelurahan', 'status_terkini'], 'idx_pengaduan_kelurahan_status');
            $table->index(['id_warga', 'id_kelurahan', 'id_kategori', 'status_terkini'], 'idx_pengaduan_duplikat');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pengaduan');
    }
};
