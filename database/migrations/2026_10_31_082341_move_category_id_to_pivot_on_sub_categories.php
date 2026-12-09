<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('category_sub_category', function (Blueprint $table) {
            $table->foreignUuid('category_id')
                ->constrained('categories')
                ->restrictOnDelete(); // kategori yang masih punya sub tidak bisa dihapus
            $table->foreignUuid('sub_category_id')
                ->constrained('sub_categories')
                ->cascadeOnDelete();
            $table->timestamps();

            $table->primary(['category_id', 'sub_category_id']);
        });

        // Pindahkan relasi lama ke pivot
        DB::statement('
            INSERT INTO category_sub_category (category_id, sub_category_id, created_at, updated_at)
            SELECT category_id, id, NOW(), NOW()
            FROM sub_categories
            WHERE category_id IS NOT NULL
        ');

        Schema::table('sub_categories', function (Blueprint $table) {
            $table->dropForeign(['category_id']);
            $table->dropUnique(['category_id', 'name']); // hapus baris ini kalau index ini tidak pernah kamu buat
            $table->dropColumn('category_id');
            $table->unique('name');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('category_sub_category');
    }
};
