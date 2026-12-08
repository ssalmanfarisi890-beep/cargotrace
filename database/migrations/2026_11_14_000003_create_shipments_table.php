<?php

use App\Enums\DelaySeverity;
use App\Enums\ShipmentStatus;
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
        Schema::create('shipments', function (Blueprint $table) {
            $table->id();
            $table->string('tracking_number')->unique();
            $table->foreignId('customer_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('carrier_id')->constrained('carriers')->onDelete('restrict');
            $table->foreignId('origin_location_id')->constrained('locations')->onDelete('restrict');
            $table->foreignId('destination_location_id')->constrained('locations')->onDelete('restrict');
            $table->string('cargo_category');
            $table->decimal('total_weight', 10, 2); // berat total kargo dalam satuan kilogram (kg)
            $table->dateTime('expected_departure');
            $table->dateTime('expected_arrival');
            $table->dateTime('current_eta');
            $table->string('current_status')->default(ShipmentStatus::CREATED->value)->index();
            $table->boolean('is_delayed')->default(false)->index();
            $table->integer('delay_hours')->default(0);
            $table->string('delay_severity')->default(DelaySeverity::NONE->value)->index();
            $table->timestamps();

            // Indeks tambahan untuk mempercepat performa kueri
            $table->index(['customer_id', 'current_status']);
            $table->index(['carrier_id', 'current_status']);
            $table->index(['is_delayed', 'delay_severity']);
        });
    }

    /**
     * Membatalkan migration (menghapus tabel/kolom dari database).
     */
    public function down(): void
    {
        Schema::dropIfExists('shipments');
    }
};

