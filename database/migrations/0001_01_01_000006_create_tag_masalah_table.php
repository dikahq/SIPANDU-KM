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
        Schema::create('tag_masalah', function (Blueprint $table) {
            $table->id('id_tag');
            $table->string('nama_tag', 40)->unique();
            $table->enum('tingkat_urgensi', ['rendah', 'sedang', 'tinggi'])->default('sedang');
            $table->enum('status_aktif', ['aktif', 'nonaktif'])->default('aktif');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tag_masalah');
    }
};
