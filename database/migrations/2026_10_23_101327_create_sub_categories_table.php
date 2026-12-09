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
        Schema::create('sub_categories', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('category_id')
                ->constrained('categories')
                ->restrictOnDelete(); // kategori yang masih punya sub tidak bisa dihapus
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->timestamps();

            // Nama unik per kategori, bukan global
            $table->unique(['category_id', 'name']);
        });

        // Pivot: satu produk bisa punya banyak sub kategori
        Schema::create('product_sub_category', function (Blueprint $table) {
            $table->foreignUuid('product_id')
                ->constrained('products')
                ->cascadeOnDelete();
            $table->foreignUuid('sub_category_id')
                ->constrained('sub_categories')
                ->restrictOnDelete();
            $table->timestamps();

            $table->primary(['product_id', 'sub_category_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_sub_category');
        Schema::dropIfExists('sub_categories');
    }
};
