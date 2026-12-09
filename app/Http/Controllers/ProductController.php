<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProductRequest;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class ProductController extends Controller
{
    public function store(StoreProductRequest $request)
    {
        $validated = $request->validated();
        $storedPaths = [];

        try {
            $product = DB::transaction(function () use ($request, $validated, &$storedPaths) {
                do {
                    $slug = Str::slug($validated['name']).'-'.Str::lower(Str::random(6));
                } while (Product::withTrashed()->where('slug', $slug)->exists());

                $product = Product::create([
                    'user_id' => $request->user()->id,
                    'name' => $validated['name'],
                    'slug' => $slug,
                    'description' => $validated['description'] ?? null,
                    'brand' => $validated['brand'] ?? null,
                    'model' => $validated['model'] ?? null,
                    'year' => $validated['year'] ?? null,
                    'price' => $validated['price'],
                    'stock' => $validated['stock'],
                    'condition' => $validated['condition'],
                    'status' => $validated['status'],
                ]);

                $product->categories()->sync($validated['category_ids']);
                $product->subCategories()->sync($validated['sub_category_ids'] ?? []);

                foreach ($request->file('images') as $sortOrder => $image) {
                    $path = $image->store("products/{$product->id}", 'public');
                    $storedPaths[] = $path;
                    $product->images()->create(['path' => $path, 'sort_order' => $sortOrder]);
                }

                return $product->load([
                    'categories:id,name,slug',
                    'subCategories:id,name,slug',
                    'images',
                ]);
            });
        } catch (Throwable $exception) {
            if ($storedPaths) {
                Storage::disk('public')->delete($storedPaths);
            }

            throw $exception;
        }

        return response()->json([
            'message' => 'Produk berhasil dibuat',
            'data' => $product,
        ], 201);
    }
}
