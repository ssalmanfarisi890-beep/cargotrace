<?php

use App\Enums\ExceptionStatus;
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
        Schema::create('shipment_exceptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shipment_id')->constrained('shipments')->onDelete('cascade');
            $table->string('exception_type')->index(); // Jenis Kendala (ExceptionType)
            $table->text('description');
            $table->string('severity')->index(); // Tingkat Keparahan Keterlambatan (DelaySeverity)
            $table->string('status')->default(ExceptionStatus::OPEN->value)->index(); // Status Penanganan Kendala (ExceptionStatus)
            $table->foreignId('created_by')->constrained('users')->onDelete('restrict');
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('resolved_at')->nullable();
            $table->timestamps();

            $table->index(['shipment_id', 'status']);
        });
    }

    /**
     * Membatalkan migration (menghapus tabel/kolom dari database).
     */
    public function down(): void
    {
        Schema::dropIfExists('shipment_exceptions');
    }
};

