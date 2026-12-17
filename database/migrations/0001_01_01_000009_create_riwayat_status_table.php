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
        Schema::create('riwayat_status', function (Blueprint $table) {
            $table->id('id_riwayat');
            $table->foreignId('id_pengaduan')
                ->constrained('pengaduan', 'id_pengaduan')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
            $table->foreignId('id_aktor')
                ->nullable()
                ->constrained('users', 'id_user')
                ->cascadeOnUpdate()
                ->nullOnDelete();
            $table->string('status_sebelumnya', 30)->nullable();
            $table->string('status_baru', 30);
            $table->text('catatan_tindakan')->nullable();
            $table->string('foto_bukti_tindakan', 255)->nullable();
            $table->timestamp('waktu_perubahan')->useCurrent();

            $table->index(['id_pengaduan', 'waktu_perubahan'], 'idx_riwayat_pengaduan_waktu');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('riwayat_status');
    }
};
