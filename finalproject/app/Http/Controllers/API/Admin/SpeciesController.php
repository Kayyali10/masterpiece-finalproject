<?php

namespace App\Http\Controllers\API\Admin;

use App\Http\Controllers\Controller;
use App\Models\Species;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Throwable;

class SpeciesController extends Controller
{
    private const CATEGORIES = [
        'snake',
        'scorpion',
    ];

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
            'category' => [
                'nullable',
                Rule::in(self::CATEGORIES),
            ],
            'danger_level' => [
                'nullable',
                Rule::in(self::DANGER_LEVELS),
            ],
            'is_published' => 'nullable|boolean',
            'per_page' => 'nullable|integer|min:1|max:100',
        ]);

        $query = Species::query()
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
                    );
            });
        }

        // Category Filter
        if ($request->filled('category')) {
            $query->where(
                'category',
                $request->category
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
        $species = Species::with('article')
            ->findOrFail($id);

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

            'category' => [
                'required',
                Rule::in(self::CATEGORIES),
            ],

            'danger_level' => [
                'required',
                Rule::in(self::DANGER_LEVELS),
            ],

            'image' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:5120',
            ],

            'is_published' => 'sometimes|boolean',
        ]);

        $validated['slug'] = $this->generateUniqueSlug(
            $validated['scientific_name']
        );

        $validated['is_published'] =
            $request->boolean('is_published');

        $imagePath = null;

        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')
                ->store('species', 'public');

            if (!$imagePath) {
                abort(500, 'Image upload failed');
            }

            $validated['image'] = $imagePath;
        }

        try {
            $species = Species::create($validated);
        } catch (Throwable $exception) {
            if ($imagePath) {
                Storage::disk('public')->delete($imagePath);
            }

            throw $exception;
        }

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

            'category' => [
                'sometimes',
                'required',
                Rule::in(self::CATEGORIES),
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
                'max:5120',
            ],

            'is_published' => 'sometimes|boolean',
        ]);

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
            'data' => $species->fresh(),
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
        $categoryCounts = Species::query()
            ->selectRaw('category, COUNT(*) as total')
            ->groupBy('category')
            ->pluck('total', 'category');

        $dangerCounts = Species::query()
            ->selectRaw('danger_level, COUNT(*) as total')
            ->groupBy('danger_level')
            ->pluck('total', 'danger_level');

        $byCategory = [];

        foreach (self::CATEGORIES as $category) {
            $byCategory[$category] =
                (int) $categoryCounts->get($category, 0);
        }

        $byDangerLevel = [];

        foreach (self::DANGER_LEVELS as $level) {
            $byDangerLevel[$level] =
                (int) $dangerCounts->get($level, 0);
        }

        return response()->json([
            'success' => true,
            'message' => 'Species statistics retrieved successfully',

            'data' => [
                'total_species' => (int) $categoryCounts->sum(),

                'published' => Species::where(
                    'is_published', true
                )->count(),

                'unpublished' => Species::where(
                    'is_published', false
                )->count(),

                'with_articles' => Species::has('article')->count(),

                'without_articles' => Species::doesntHave('article')->count(),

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

        while (Species::where('slug', $slug)->exists()) {
            $slug = $baseSlug . '-' . $counter;
            $counter++;
        }

        return $slug;
    }
}
