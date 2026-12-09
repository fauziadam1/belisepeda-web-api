<?php

namespace App\Http\Controllers;

use App\Models\SubCategory;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;

class SubCategoryController extends Controller
{
    public function show(string $id)
    {
        $sub = SubCategory::with('categories:id,name,slug')->findOrFail($id);

        return response()->json(['message' => 'Berhasil mengambil data sub category', 'data' => $sub]);
    }

    public function update(Request $request, string $id)
    {
        $sub = SubCategory::findOrFail($id);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('sub_categories', 'name')->ignore($id)],
            'slug' => ['required', 'string', 'max:255', Rule::unique('sub_categories', 'slug')->ignore($id)],
            'description' => 'nullable|string',
            'category_ids' => 'required|array|min:1',
            'category_ids.*' => 'string|exists:categories,id|distinct',
        ]);
        $sub->update(Arr::except($validated, ['category_ids']));
        $sub->categories()->sync($validated['category_ids']);
        $sub->load('categories:id,name,slug');

        return response()->json(['message' => 'Sub category berhasil diperbarui', 'data' => $sub]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:sub_categories,name',
            'slug' => 'required|string|max:255|unique:sub_categories,slug',
            'description' => 'nullable|string',
            'category_ids' => 'required|array|min:1',
            'category_ids.*' => 'string|exists:categories,id|distinct',
        ]);

        $sub = SubCategory::create(Arr::except($validated, ['category_ids']));
        $sub->categories()->sync($validated['category_ids']);
        $sub->load('categories:id,name,slug');

        return response()->json([
            'message' => 'Sub category berhasil dibuat',
            'data' => $sub,
        ], 201);
    }

    public function all(Request $request)
    {
        $request->validate([
            'search' => 'nullable|string|max:255',
            'category_id' => 'nullable|string',
            'per_page' => 'nullable|string',
            'page' => 'nullable|integer|min:1',
        ]);

        $query = SubCategory::query()
            ->with('categories:id,name,slug')
            ->when($request->filled('category_id'), fn ($q) => $q->whereHas(
                'categories',
                fn ($c) => $c->where('categories.id', $request->category_id)
            ))
            ->when($request->filled('search'), function ($q) use ($request) {
                $search = $request->search;
                $q->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('slug', 'like', "%{$search}%");
                });
            })
            ->latest();

        if ($request->per_page === 'all') {
            $data = $query->get();

            return response()->json([
                'message' => 'Berhasil mengambil data sub category',
                'data' => $data,
                'meta' => ['total' => $data->count()],
            ]);
        }

        $perPage = (int) $request->input('per_page', 10);
        if (! in_array($perPage, [10, 20, 50, 100])) {
            $perPage = 10;
        }

        $subs = $query->paginate($perPage)->withQueryString();

        return response()->json([
            'message' => 'Berhasil mengambil data sub category',
            'data' => $subs->items(),
            'meta' => [
                'current_page' => $subs->currentPage(),
                'last_page' => $subs->lastPage(),
                'per_page' => $subs->perPage(),
                'total' => $subs->total(),
            ],
        ]);
    }

    public function delete(SubCategory $cat)
    {
        try {
            $cat->delete();
        } catch (QueryException $e) {
            return response()->json([
                'message' => 'Sub kategori tidak bisa dihapus karena masih dipakai produk.',
            ], 409);
        }

        return response()->json(['message' => 'Sub kategori berhasil dihapus']);
    }
}
