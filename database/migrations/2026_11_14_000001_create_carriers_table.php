<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Menjalankan migration (membuat tabel/kolom ke database).
     */
    public function up(): void
    {
        Schema::create('carriers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code')->unique();
            $table->string('type'); // contoh: Pengiriman Udara (Air Freight), Laut (Ocean Freight), Multimoda, Darat
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });
    }

    /**
     * Membatalkan migration (menghapus tabel/kolom dari database).
     */
    public function down(): void
    {
        Schema::dropIfExists('carriers');
    }
};

