<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('category_product')) {
            Schema::create('category_product', function (Blueprint $table) {
                $table->foreignUuid('product_id')->constrained('products')->cascadeOnDelete();
                $table->foreignUuid('category_id')->constrained('categories')->restrictOnDelete();
                $table->timestamps();
                $table->primary(['product_id', 'category_id']);
            });
        }

        if (! Schema::hasTable('product_sub_category')) {
            Schema::create('product_sub_category', function (Blueprint $table) {
                $table->foreignUuid('product_id')->constrained('products')->cascadeOnDelete();
                $table->foreignUuid('sub_category_id')->constrained('sub_categories')->restrictOnDelete();
                $table->timestamps();
                $table->primary(['product_id', 'sub_category_id']);
            });
        }

        if (Schema::hasColumn('products', 'category_id')) {
            DB::table('products')->whereNotNull('category_id')->orderBy('id')->chunk(500, function ($products) {
                $now = now();
                $rows = $products->map(fn ($product) => [
                    'product_id' => $product->id,
                    'category_id' => $product->category_id,
                    'created_at' => $now,
                    'updated_at' => $now,
                ])->all();
                DB::table('category_product')->insertOrIgnore($rows);
            });

            Schema::table('products', function (Blueprint $table) {
                $table->dropForeign(['category_id']);
                $table->dropColumn('category_id');
            });
        }

        if (Schema::hasColumn('product_images', 'image_path')) {
            Schema::table('product_images', function (Blueprint $table) {
                $table->renameColumn('image_path', 'path');
            });
        }
        if (Schema::hasColumn('product_images', 'is_primary')) {
            Schema::table('product_images', function (Blueprint $table) {
                $table->dropColumn('is_primary');
            });
        }
        if (Schema::hasColumn('product_images', 'sort_order')) {
            Schema::table('product_images', function (Blueprint $table) {
                $table->unsignedSmallInteger('sort_order')->default(0)->change();
            });
        }
    }

    public function down(): void
    {
        // Restoring category_id would lose products assigned to multiple categories.
        // This migration is intentionally forward-only for data safety.
    }
};
