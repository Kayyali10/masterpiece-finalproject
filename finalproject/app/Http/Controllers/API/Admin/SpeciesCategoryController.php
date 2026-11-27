<?php

namespace App\Http\Controllers\API\Admin;

use App\Http\Controllers\Controller;
use App\Models\SpeciesCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;


class SpeciesCategoryController extends Controller
{
    // 1. Display All Categories
    public function index(Request $request)
    {
        $request->validate([
            'search' => 'nullable|string|max:50',
            'is_active' => 'nullable|boolean',
            'per_page' => 'nullable|integer|min:1|max:100',
        ]);

        $query = SpeciesCategory::query()
            ->withCount('species');

        // Search
        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%");
            });
        }

        // Active Status Filter
        if ($request->filled('is_active')) {
            $query->where(
                'is_active',
                $request->boolean('is_active')
            );
        }

        $categories = $query
            ->latest()
            ->orderByDesc('id')
            ->paginate($request->integer('per_page', 10))
            ->withQueryString();

        return response()->json([
            'success' => true,
            'message' => 'Species categories retrieved successfully',
            'data' => $categories,
        ], 200);
    }


    // 2. Display a Specific Category
    public function show($id)
    {
        $category = SpeciesCategory::withCount([
            'species',

            'species as published_species_count' => function ($query) {
                $query->where('is_published', true);
            },

            'species as unpublished_species_count' => function ($query) {
                $query->where('is_published', false);
            },

        ])->findOrFail($id);

        return response()->json([
            'success' => true,
            'message' => 'Species category retrieved successfully',
            'data' => $category,
        ], 200);
    }


    // 3. Create a New Category
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:50',
                Rule::unique('species_categories', 'name'),
            ],

            'is_active' => 'sometimes|boolean',
        ]);

        $validated['slug'] = $this->generateUniqueSlug(
            $validated['name']
        );

        $validated['is_active'] = $request->boolean(
            'is_active',
            true
        );

        $category = SpeciesCategory::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Species category created successfully',
            'data' => $category,
        ], 201);
    }


    // 4. Update an Existing Category
    public function update(Request $request, $id)
    {
        $category = SpeciesCategory::findOrFail($id);

        $validated = $request->validate([
            'name' => [
                'sometimes',
                'required',
                'string',
                'max:50',

                Rule::unique('species_categories', 'name')
                    ->ignore($category->id),
            ],

            'is_active' => 'sometimes|boolean',
        ]);

        $category->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Species category updated successfully',
            'data' => $category->fresh(),
        ], 200);
    }


    // 5. Delete a Category
    public function destroy($id)
    {
        return DB::transaction(function () use ($id) {

            $category = SpeciesCategory::query()
                ->lockForUpdate()
                ->findOrFail($id);

            // Prevent deleting categories with species
            if ($category->species()->exists()) {

                return response()->json([
                    'success' => false,
                    'message' => 'Cannot delete a category with associated species',
                ], 409);
            }

            $category->delete();

            return response()->json([
                'success' => true,
                'message' => 'Species category deleted successfully',
            ], 200);

        });
    }


    // 6. Update Category Status
    public function updateStatus(Request $request, $id)
    {
        $category = SpeciesCategory::findOrFail($id);

        $validated = $request->validate([
            'is_active' => 'required|boolean',
        ]);

        $category->update([
            'is_active' => $validated['is_active'],
        ]);

        return response()->json([
            'success' => true,

            'message' => $category->is_active
                ? 'Species category activated successfully'
                : 'Species category deactivated successfully',

            'data' => [
                'id' => $category->id,
                'is_active' => $category->is_active,
                'updated_at' => $category->updated_at,
            ],
        ], 200);
    }


    // 7. Category Options
    public function options(Request $request)
    {
        $request->validate([
            'active_only' => 'nullable|boolean',
        ]);

        $query = SpeciesCategory::query();

        if ($request->boolean('active_only', true)) {

            $query->where('is_active', true);

        }

        $categories = $query
            ->orderBy('name')
            ->get([
                'id',
                'name',
                'slug',
                'is_active',
            ]);

        return response()->json([
            'success' => true,
            'message' => 'Species category options retrieved successfully',
            'data' => $categories,
        ], 200);
    }


    // 8. Category Statistics
    public function statistics()
    {
        return response()->json([
            'success' => true,
            'message' => 'Species category statistics retrieved successfully',

            'data' => [

                'total_categories' => SpeciesCategory::count(),

                'active_categories' => SpeciesCategory::where(
                    'is_active', true
                )->count(),

                'inactive_categories' => SpeciesCategory::where(
                    'is_active', false
                )->count(),

                'categories_with_species' => SpeciesCategory::has(
                    'species'
                )->count(),

                'empty_categories' => SpeciesCategory::doesntHave(
                    'species'
                )->count(),

                'species_by_category' => SpeciesCategory::query()
                    ->select('id', 'name')
                    ->withCount('species')
                    ->orderByDesc('species_count')
                    ->get(),

            ],
        ], 200);
    }


    // 9. Generate a Unique Slug
    private function generateUniqueSlug(string $name): string
    {
        $baseSlug = Str::slug($name);

        if ($baseSlug === '') {
            $baseSlug = 'category';
        }

        $baseSlug = Str::limit($baseSlug, 60, '');

        $slug = $baseSlug;

        $counter = 1;

        while (
            SpeciesCategory::where('slug', $slug)->exists()
        ) {
            $slug = $baseSlug . '-' . $counter;

            $counter++;
        }

        return $slug;
    }
}
