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
        Schema::create('tracking_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shipment_id')->constrained('shipments')->onDelete('cascade');
            $table->foreignId('location_id')->nullable()->constrained('locations')->nullOnDelete();
            $table->string('status')->index(); // Status Pengiriman (ShipmentStatus)
            $table->string('location_name');
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 11, 7)->nullable();
            $table->text('description');
            $table->dateTime('event_timestamp')->index();
            $table->foreignId('created_by')->constrained('users')->onDelete('restrict');
            $table->timestamps();

            $table->index(['shipment_id', 'event_timestamp']);
        });
    }

    /**
     * Membatalkan migration (menghapus tabel/kolom dari database).
     */
    public function down(): void
    {
        Schema::dropIfExists('tracking_events');
    }
};

