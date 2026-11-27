<?php

namespace App\Http\Controllers\API\Admin;

use App\Http\Controllers\Controller;
use App\Models\Species;
use App\Models\SpeciesArticle;
use App\Models\SpeciesArticleSection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use App\Models\SpeciesCategory;

class SpeciesArticleController extends Controller
{
  
    // 1. Display All Articles
   
public function index(Request $request)
{
    $request->validate([
        'search' => 'nullable|string|max:200',

        'category_id' => [
            'nullable',
            'integer',
            Rule::exists('species_categories', 'id'),
        ],

        'species_id' => 'nullable|integer|exists:species,id',

        'is_published' => 'nullable|boolean',

        'per_page' => 'nullable|integer|min:1|max:100',
    ]);

    $query = SpeciesArticle::query()
        ->with([
            'species:id,name,scientific_name,category_id,image,is_published',
            'species.category:id,name,slug,is_active',
        ])
        ->withCount('sections');

    // Search
    if ($request->filled('search')) {
        $search = $request->search;

        $query->where(function ($q) use ($search) {
            $q->where('title', 'like', "%{$search}%")

                ->orWhereHas('species', function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")

                        ->orWhere(
                            'scientific_name',
                            'like',
                            "%{$search}%"
                        )

                        ->orWhereHas('category', function ($q) use ($search) {
                            $q->where('name', 'like', "%{$search}%");
                        });
                });
        });
    }

    // Species Filter
    if ($request->filled('species_id')) {
        $query->where(
            'species_id',
            $request->species_id
        );
    }

    // Dynamic Category Filter
    if ($request->filled('category_id')) {
        $query->whereHas('species', function ($q) use ($request) {
            $q->where(
                'category_id',
                $request->category_id
            );
        });
    }

    // Publication Filter
    if ($request->filled('is_published')) {
        $query->whereHas('species', function ($q) use ($request) {
            $q->where(
                'is_published',
                $request->boolean('is_published')
            );
        });
    }

    $articles = $query
        ->latest()
        ->orderByDesc('id')
        ->paginate($request->integer('per_page', 10))
        ->withQueryString();

    return response()->json([
        'success' => true,
        'message' => 'Articles retrieved successfully',
        'data' => $articles,
    ], 200);
}


    // 2. Display a Specific Article
    public function show($id)
{
    $article = SpeciesArticle::with([
        'species.category',
        'sections',
    ])->findOrFail($id);

    return response()->json([
        'success' => true,
        'message' => 'Article retrieved successfully',
        'data' => $article,
    ], 200);
}

    // 3. Create Article With Sections
    public function store(Request $request)
    {
        $validated = $request->validate([
            'species_id' => [
                'required',
                'integer',
                'exists:species,id',
                Rule::unique('species_articles', 'species_id'),
            ],

            'title' => 'required|string|max:200',

            'description' => 'nullable|string|max:15000',

            'sections' => 'sometimes|array|max:50',

            'sections.*' => 'required|array:title,content',

            'sections.*.title' => 'required|string|max:200',

            'sections.*.content' => 'required|string|max:50000',
        ]);

        $article = DB::transaction(function () use ($validated) {

            $article = SpeciesArticle::create([
                'species_id' => $validated['species_id'],
                'title' => $validated['title'],
                'description' => $validated['description'] ?? null,
            ]);

            $sections = [];

            foreach (
                array_values($validated['sections'] ?? [])
                as $index => $section
            ) {
                $sections[] = [
                    'title' => $section['title'],
                    'content' => $section['content'],
                    'sort_order' => $index + 1,
                ];
            }

            if (!empty($sections)) {
                $article->sections()->createMany($sections);
            }

            return $article->load([
                'species.category',
                'sections',
            ]);
        });

        return response()->json([
            'success' => true,
            'message' => 'Article created successfully',
            'data' => $article,
        ], 201);
    }

    // 4. Update Article Information
    public function update(Request $request, $id)
    {
        $article = SpeciesArticle::findOrFail($id);

        $validated = $request->validate([
            'title' => 'sometimes|required|string|max:200',

            'description' => 'sometimes|nullable|string|max:15000',
        ]);

        $article->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Article updated successfully',
            'data' => $article->load([
                'species.category',
                'sections',
            ]),
        ], 200);
    }

    // 5. Delete Article and Its Sections
    public function destroy($id)
    {
        DB::transaction(function () use ($id) {

            $article = SpeciesArticle::query()
                ->lockForUpdate()
                ->findOrFail($id);

            $article->sections()->delete();

            $article->delete();
        });

        return response()->json([
            'success' => true,
            'message' => 'Article and its sections deleted successfully',
        ], 200);
    }

    // 6. Add Section to an Existing Article
    public function storeSection(Request $request, $id)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:200',
            'content' => 'required|string|max:50000',
        ]);

        $section = DB::transaction(function () use ($id, $validated) {

            $article = SpeciesArticle::query()
                ->lockForUpdate()
                ->findOrFail($id);

            if ($article->sections()->count() >= 50) {
                throw ValidationException::withMessages([
                    'sections' => [
                        'An article cannot contain more than 50 sections.',
                    ],
                ]);
            }

            $lastOrder = $article->sections()
                ->max('sort_order');

            $section = $article->sections()->create([
                'title' => $validated['title'],
                'content' => $validated['content'],
                'sort_order' => ((int) $lastOrder) + 1,
            ]);

            $article->touch();

            return $section;
        });

        return response()->json([
            'success' => true,
            'message' => 'Section created successfully',
            'data' => $section,
        ], 201);
    }

    // 7. Update a Section
    public function updateSection(Request $request, $id, $sectionId)
    {
        $validated = $request->validate([
            'title' => 'sometimes|required|string|max:200',
            'content' => 'sometimes|required|string|max:50000',
        ]);

        $section = DB::transaction(function () use (
            $id,
            $sectionId,
            $validated
        ) {
            $article = SpeciesArticle::query()
                ->lockForUpdate()
                ->findOrFail($id);

            $section = $article->sections()
                ->findOrFail($sectionId);

            $section->update($validated);

            $article->touch();

            return $section->fresh();
        });

        return response()->json([
            'success' => true,
            'message' => 'Section updated successfully',
            'data' => $section,
        ], 200);
    }

    // 8. Delete a Section
    public function destroySection($id, $sectionId)
    {
        DB::transaction(function () use ($id, $sectionId) {

            $article = SpeciesArticle::query()
                ->lockForUpdate()
                ->findOrFail($id);

            $section = $article->sections()
                ->findOrFail($sectionId);

            $section->delete();

            $remainingSections = $article->sections()->get();

            foreach ($remainingSections as $index => $item) {
                $item->update([
                    'sort_order' => $index + 1,
                ]);
            }

            $article->touch();
        });

        return response()->json([
            'success' => true,
            'message' => 'Section deleted successfully',
        ], 200);
    }

    // 9. Reorder Article Sections
    public function reorderSections(Request $request, $id)
    {
        $validated = $request->validate([
            'section_ids' => 'required|array|min:1|max:50',
            'section_ids.*' => 'required|integer|distinct',
        ]);

        $sections = DB::transaction(function () use ($id, $validated) {

            $article = SpeciesArticle::query()
                ->lockForUpdate()
                ->findOrFail($id);

            $currentSections = $article->sections()->get();

            $existingIds = $currentSections
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();

            $requestedIds = array_values(
                array_map('intval', $validated['section_ids'])
            );

            $sortedExisting = $existingIds;
            $sortedRequested = $requestedIds;

            sort($sortedExisting);
            sort($sortedRequested);

            if ($sortedExisting !== $sortedRequested) {
                throw ValidationException::withMessages([
                    'section_ids' => [
                        'You must provide all section IDs belonging to this article.',
                    ],
                ]);
            }

            foreach ($requestedIds as $index => $sectionId) {
                $article->sections()
                    ->where('id', $sectionId)
                    ->update([
                        'sort_order' => $index + 1,
                    ]);
            }

            $article->touch();

            return $article->sections()->get();
        });

        return response()->json([
            'success' => true,
            'message' => 'Sections reordered successfully',
            'data' => $sections,
        ], 200);
    }

    // 10. Article Statistics
   
public function statistics()
{
    $byCategory = SpeciesCategory::query()
        ->select([
            'species_categories.id',
            'species_categories.name',
        ])
        ->leftJoin(
            'species',
            'species.category_id',
            '=',
            'species_categories.id'
        )
        ->leftJoin(
            'species_articles',
            'species_articles.species_id',
            '=',
            'species.id'
        )
        ->selectRaw('COUNT(species_articles.id) as total')
        ->groupBy(
            'species_categories.id',
            'species_categories.name'
        )
        ->orderByDesc('total')
        ->get()
        ->map(function ($category) {
            return [
                'category_id' => $category->id,
                'category' => $category->name,
                'total' => (int) $category->total,
            ];
        });

    return response()->json([
        'success' => true,
        'message' => 'Article statistics retrieved successfully',

        'data' => [

            'total_articles' => SpeciesArticle::count(),

            'total_sections' => SpeciesArticleSection::count(),

            'articles_with_sections' => SpeciesArticle::has(
                'sections'
            )->count(),

            'articles_without_sections' => SpeciesArticle::doesntHave(
                'sections'
            )->count(),

            'species_without_articles' => Species::doesntHave(
                'article'
            )->count(),

            'published_species_articles' => SpeciesArticle::whereHas(
                'species',
                function ($q) {
                    $q->where('is_published', true);
                }
            )->count(),

            'unpublished_species_articles' => SpeciesArticle::whereHas(
                'species',
                function ($q) {
                    $q->where('is_published', false);
                }
            )->count(),

            'by_category' => $byCategory,

        ],
    ], 200);
}


public function speciesOptions(Request $request)
{
    $request->validate([
        'available_only' => 'nullable|boolean',

        'category_id' => [
            'nullable',
            'integer',
            Rule::exists('species_categories', 'id'),
        ],
    ]);

    $query = Species::query()
        ->select([
            'id',
            'name',
            'scientific_name',
            'category_id',
            'is_published',
        ])
        ->with('category:id,name,is_active')
        ->withExists('article');

    if ($request->boolean('available_only', true)) {
        $query->doesntHave('article');
    }

    if ($request->filled('category_id')) {
        $query->where(
            'category_id',
            $request->category_id
        );
    }

    $species = $query
        ->orderBy('name')
        ->get();

    return response()->json([
        'success' => true,
        'message' => 'Species options retrieved successfully',
        'data' => $species,
    ], 200);
}


}
