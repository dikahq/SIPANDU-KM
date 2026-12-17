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
        Schema::create('pengaduan_tag', function (Blueprint $table) {
            $table->foreignId('id_pengaduan')
                ->constrained('pengaduan', 'id_pengaduan')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
            $table->foreignId('id_tag')
                ->constrained('tag_masalah', 'id_tag')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->primary(['id_pengaduan', 'id_tag']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pengaduan_tag');
    }
};
