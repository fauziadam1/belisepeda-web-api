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
        Schema::create('delivery_addresses', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')
                ->constrained('users')
                ->cascadeOnDelete();
            $table->string('label'); // Contoh: Rumah, Kantor
            $table->string('recipient_name'); // Nama penerima
            $table->string('phone_number'); // Nomor telepon[cite: 1]
            $table->text('full_address'); // Alamat lengkap[cite: 1]
            $table->string('province')->nullable();
            $table->string('city')->nullable(); // Kota[cite: 1]
            $table->string('district')->nullable(); // Kecamatan[cite: 1]
            $table->string('postal_code', 10)->nullable();
            $table->text('address_note')->nullable(); // Patokan (misal: belakang warung es kelapa)[cite: 1]
            $table->decimal('latitude', 10, 8)->nullable(); // Koordinat pinpoint[cite: 1]
            $table->decimal('longitude', 11, 8)->nullable(); // Koordinat pinpoint[cite: 1]
            $table->boolean('is_primary')->default(false); // Penanda alamat "Utama"[cite: 1]
            $table->boolean('isChoose')->default(false);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('delivery_addresses');
    }
};
