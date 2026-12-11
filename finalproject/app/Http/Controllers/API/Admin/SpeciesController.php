<?php

namespace App\Http\Controllers\API\Admin;

use App\Http\Controllers\Controller;
use App\Models\Species;
use App\Models\SpeciesCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Throwable;

class SpeciesController extends Controller
{
    private const DANGER_LEVELS = [
        'low',
        'medium',
        'high',
        'critical',
    ];


    // 1. Display All Species
    public function index(Request $request)
    {
        $request->validate([
            'search' => 'nullable|string|max:150',

            'category_id' => [
                'nullable',
                'integer',
                Rule::exists('species_categories', 'id'),
            ],

            'danger_level' => [
                'nullable',
                Rule::in(self::DANGER_LEVELS),
            ],

            'is_published' => 'nullable|boolean',

            'per_page' => 'nullable|integer|min:1|max:100',
        ]);

        $query = Species::query()

            ->with('category:id,name,slug,is_active')

            ->withExists('article');


        // Search
        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {

                $q->where('name', 'like', "%{$search}%")

                    ->orWhere(
                        'scientific_name',
                        'like',
                        "%{$search}%"
                    )

                    ->orWhereHas('category', function ($categoryQuery) use ($search) {

                        $categoryQuery->where(
                            'name',
                            'like',
                            "%{$search}%"
                        );

                    });

            });
        }


        // Category Filter
        if ($request->filled('category_id')) {

            $query->where(
                'category_id',
                $request->category_id
            );

        }


        // Danger Level Filter
        if ($request->filled('danger_level')) {

            $query->where(
                'danger_level',
                $request->danger_level
            );

        }


        // Published Status Filter
        if ($request->filled('is_published')) {

            $query->where(
                'is_published',
                $request->boolean('is_published')
            );

        }


        $species = $query

            ->latest()

            ->orderByDesc('id')

            ->paginate($request->integer('per_page', 10))

            ->withQueryString();


        return response()->json([
            'success' => true,
            'message' => 'Species retrieved successfully',
            'data' => $species,
        ], 200);
    }


    // 2. Display a Specific Species
    public function show($id)
    {
        $species = Species::with([

            'category:id,name,slug,is_active',

            'article',

        ])->findOrFail($id);

        return response()->json([
            'success' => true,
            'message' => 'Species retrieved successfully',
            'data' => $species,
        ], 200);
    }


    // 3. Create a New Species
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:150',

            'scientific_name' => [
                'required',
                'string',
                'max:150',

                Rule::unique('species', 'scientific_name'),
            ],

            'category_id' => [
                'required',
                'integer',

                Rule::exists('species_categories', 'id')
                    ->where('is_active', true),
            ],

            'danger_level' => [
                'required',
                Rule::in(self::DANGER_LEVELS),
            ],

            'image' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'dimensions:max_width=8192,max_height=8192',
                'max:5120',
            ],

            'is_published' => 'sometimes|boolean',
        ]);


        // Generate Slug
        $validated['slug'] = $this->generateUniqueSlug(
            $validated['scientific_name']
        );


        // Published Status
        $validated['is_published'] =
            $request->boolean('is_published');


        // Image Upload
        $imagePath = null;

        if ($request->hasFile('image')) {

            $imagePath = $request->file('image')
                ->store('species', 'public');

            if (!$imagePath) {

                abort(500, 'Image upload failed');

            }

            $validated['image'] = $imagePath;
        }


        // Create Species
        try {

            $species = Species::create($validated);

        } catch (Throwable $exception) {

            if ($imagePath) {

                Storage::disk('public')->delete($imagePath);

            }

            throw $exception;

        }


        $species->load('category:id,name,slug,is_active');


        return response()->json([
            'success' => true,
            'message' => 'Species created successfully',
            'data' => $species,
        ], 201);
    }


    // 4. Update an Existing Species
    public function update(Request $request, $id)
    {
        $species = Species::findOrFail($id);

        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:150',

            'scientific_name' => [
                'sometimes',
                'required',
                'string',
                'max:150',

                Rule::unique('species', 'scientific_name')
                    ->ignore($species->id),
            ],

            'category_id' => [
                'sometimes',
                'required',
                'integer',

                Rule::exists('species_categories', 'id'),
            ],

            'danger_level' => [
                'sometimes',
                'required',

                Rule::in(self::DANGER_LEVELS),
            ],

            'image' => [
                'sometimes',
                'required',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'dimensions:max_width=8192,max_height=8192',
                'max:5120',
            ],

            'is_published' => 'sometimes|boolean',
        ]);


        // Prevent moving species to an inactive category
        if (
            isset($validated['category_id']) &&
            (int) $validated['category_id'] !==
            (int) $species->category_id
        ) {

            $category = SpeciesCategory::findOrFail(
                $validated['category_id']
            );

            if (!$category->is_active) {

                return response()->json([
                    'success' => false,
                    'message' => 'Cannot assign species to an inactive category',
                ], 422);

            }

        }


        $oldImage = $species->image;

        $newImage = null;


        // Upload New Image
        if ($request->hasFile('image')) {

            $newImage = $request->file('image')
                ->store('species', 'public');

            if (!$newImage) {

                abort(500, 'Image upload failed');

            }

            $validated['image'] = $newImage;
        }


        // Update Species
        try {

            $species->update($validated);

        } catch (Throwable $exception) {

            if ($newImage) {

                Storage::disk('public')->delete($newImage);

            }

            throw $exception;

        }


        // Delete Old Image After Successful Update
        if ($newImage && $oldImage) {

            Storage::disk('public')->delete($oldImage);

        }


        return response()->json([
            'success' => true,
            'message' => 'Species updated successfully',

            'data' => $species->fresh()->load(
                'category:id,name,slug,is_active'
            ),

        ], 200);
    }


    // 5. Delete a Species
    public function destroy($id)
    {
        $species = Species::findOrFail($id);


        // Prevent Deleting Species With an Article
        if ($species->article()->exists()) {

            return response()->json([
                'success' => false,
                'message' => 'Cannot delete species with an associated article',
            ], 409);

        }


        $imagePath = $species->image;

        $species->delete();


        if ($imagePath) {

            Storage::disk('public')->delete($imagePath);

        }


        return response()->json([
            'success' => true,
            'message' => 'Species deleted successfully',
        ], 200);
    }


    // 6. Update Published Status
    public function updatePublishStatus(Request $request, $id)
    {
        $species = Species::findOrFail($id);

        $validated = $request->validate([
            'is_published' => 'required|boolean',
        ]);

        $species->update([
            'is_published' => $validated['is_published'],
        ]);

        return response()->json([
            'success' => true,

            'message' => $species->is_published
                ? 'Species published successfully'
                : 'Species unpublished successfully',

            'data' => [
                'id' => $species->id,
                'is_published' => $species->is_published,
                'updated_at' => $species->updated_at,
            ],

        ], 200);
    }


    // 7. Species Statistics
    public function statistics()
    {
        $byCategory = SpeciesCategory::query()

            ->select([
                'id',
                'name',
                'slug',
                'is_active',
            ])

            ->withCount('species')

            ->orderByDesc('species_count')

            ->get()

            ->map(function ($category) {

                return [
                    'category_id' => $category->id,
                    'category' => $category->name,
                    'slug' => $category->slug,
                    'is_active' => $category->is_active,
                    'total' => (int) $category->species_count,
                ];

            });


        $dangerCounts = Species::query()

            ->selectRaw('danger_level, COUNT(*) as total')

            ->groupBy('danger_level')

            ->pluck('total', 'danger_level');


        $byDangerLevel = [];

        foreach (self::DANGER_LEVELS as $level) {

            $byDangerLevel[$level] =
                (int) $dangerCounts->get($level, 0);

        }


        return response()->json([
            'success' => true,

            'message' => 'Species statistics retrieved successfully',

            'data' => [

                'total_species' => Species::count(),

                'published' => Species::where(
                    'is_published', true
                )->count(),

                'unpublished' => Species::where(
                    'is_published', false
                )->count(),

                'with_articles' => Species::has(
                    'article'
                )->count(),

                'without_articles' => Species::doesntHave(
                    'article'
                )->count(),

                'by_category' => $byCategory,

                'by_danger_level' => $byDangerLevel,

            ],

        ], 200);
    }


    // 8. Generate a Unique Slug
    private function generateUniqueSlug(string $name): string
    {
        $baseSlug = Str::slug($name);

        if ($baseSlug === '') {

            $baseSlug = 'species';

        }

        $baseSlug = Str::limit($baseSlug, 150, '');

        $slug = $baseSlug;

        $counter = 1;

        while (
            Species::where('slug', $slug)->exists()
        ) {

            $slug = $baseSlug . '-' . $counter;

            $counter++;

        }

        return $slug;
    }
}
