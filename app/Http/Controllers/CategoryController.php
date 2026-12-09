<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{
    public function show(string $id)
    {
        $cat = Category::findOrFail($id);

        return response()->json(['message' => 'Berhasil mengambil data category', 'data' => $cat]);
    }

    public function update(Request $request, string $id)
    {
        $cat = Category::findOrFail($id);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('categories', 'name')->ignore($id)],
            'slug' => ['required', 'string', 'max:255', Rule::unique('categories', 'slug')->ignore($id)],
            'description' => 'required|string',
        ]);
        $cat->update($validated);

        return response()->json(['message' => 'Category berhasil diperbarui', 'data' => $cat->fresh()]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'required|string',
            'description' => 'required|string',
        ]);

        $cat = Category::create([
            'name' => $request->name,
            'slug' => $request->slug,
            'description' => $request->description,
        ]);

        return response()->json([
            'message' => 'Category berhasil dibuat',
            'data' => $cat,
        ], 201);
    }

    public function delete(Category $cat)
    {
        try {
            $cat->delete();
        } catch (QueryException $e) {
            return response()->json([
                'message' => 'Category tidak bisa dihapus karena masih memiliki sub kategori atau produk.',
            ], 409);
        }

        return response()->json([
            'message' => 'Category berhasil dihapus',
        ]);
    }

    public function all(Request $request)
    {
        $request->validate([
            'search' => 'nullable|string|max:255',
            'per_page' => 'nullable|string',
            'page' => 'nullable|integer|min:1',
        ]);

        $query = Category::query()
            ->with('SubCategories')
            ->when($request->filled('search'), function ($q) use ($request) {
                $search = $request->search;
                $q->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('slug', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            })
            ->latest();

        if ($request->per_page === 'all') {
            $data = $query->get();

            return response()->json([
                'message' => 'Berhasil mengambil data category',
                'data' => $data,
                'meta' => [
                    'total' => $data->count(),
                ],
            ]);
        }

        $perPage = (int) $request->input('per_page', 10);
        if (! in_array($perPage, [10, 20, 50, 100])) {
            $perPage = 10;
        }

        $categories = $query->paginate($perPage)->withQueryString();

        return response()->json([
            'message' => 'Berhasil mengambil data category',
            'data' => $categories->items(),
            'meta' => [
                'current_page' => $categories->currentPage(),
                'last_page' => $categories->lastPage(),
                'per_page' => $categories->perPage(),
                'total' => $categories->total(),
            ],
        ]);
    }
}
