<?php

namespace App\Http\Controllers\API\User;

use App\Http\Controllers\Controller;
use App\Models\SpeciesArticle;
use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;

class SpeciesArticleController extends Controller
{
    private const DANGER_LEVELS = [
        'low',
        'medium',
        'high',
        'critical',
    ];


    // 1. Display All Available Articles
    public function index(Request $request)
    {
        $request->validate([
            'search' => 'nullable|string|max:200',

            'category_id' => 'nullable|integer|exists:species_categories,id',

            'category_slug' => 'nullable|string|max:80',

            'danger_level' => [
                'nullable',
                Rule::in(self::DANGER_LEVELS),
            ],

            'sort_by' => [
                'nullable',
                Rule::in([
                    'id',
                    'title',
                    'created_at',
                    'updated_at',
                ]),
            ],

            'sort_order' => [
                'nullable',
                Rule::in([
                    'asc',
                    'desc',
                ]),
            ],

            'page' => 'nullable|integer|min:1',

            'per_page' => 'nullable|integer|min:1|max:100',
        ]);


        // Base Query
        $query = $this->publicArticlesQuery();


        // Search
        if ($request->filled('search')) {

            $search = $request->search;

            $query->where(function ($q) use ($search) {

                $q->where(
                    'title',
                    'like',
                    "%{$search}%"
                )
                ->orWhere(
                    'description',
                    'like',
                    "%{$search}%"
                )
                ->orWhereHas(
                    'species',
                    function ($q) use ($search) {

                        $q->where(
                            'name',
                            'like',
                            "%{$search}%"
                        )
                        ->orWhere(
                            'scientific_name',
                            'like',
                            "%{$search}%"
                        )
                        ->orWhereHas(
                            'category',
                            function ($q) use ($search) {

                                $q->where(
                                    'name',
                                    'like',
                                    "%{$search}%"
                                );

                            }
                        );

                    }
                );

            });

        }


        // Category ID Filter
        if ($request->filled('category_id')) {

            $query->whereHas(
                'species',
                function ($query) use ($request) {

                    $query->where(
                        'category_id',
                        $request->category_id
                    );

                }
            );

        }


        // Category Slug Filter
        if ($request->filled('category_slug')) {

            $query->whereHas(
                'species.category',
                function ($query) use ($request) {

                    $query->where(
                        'slug',
                        $request->category_slug
                    );

                }
            );

        }


        // Danger Level Filter
        if ($request->filled('danger_level')) {

            $query->whereHas(
                'species',
                function ($query) use ($request) {

                    $query->where(
                        'danger_level',
                        $request->danger_level
                    );

                }
            );

        }


        // Sorting
        $sortBy = $request->input('sort_by')
            ?? 'created_at';

        $sortOrder = $request->input('sort_order')
            ?? 'desc';

        $query->orderBy(
            $sortBy,
            $sortOrder
        );

        if ($sortBy !== 'id') {

            $query->orderByDesc('id');

        }


        // Pagination
        $articles = $query
            ->paginate(
                $request->integer('per_page', 10)
            )
            ->withQueryString();


        return response()->json([
            'success' => true,

            'message' => 'Species articles retrieved successfully',

            'data' => $articles,

        ], 200);
    }




    // 2. Display Full Article With Sections
    public function show($slug)
    {
        $article = $this->publicArticlesQuery()
            ->whereHas(
                'species',
                function ($query) use ($slug) {

                    $query->where(
                        'slug',
                        $slug
                    );

                }
            )
            ->with([
                'sections' => function ($query) {

                    $query->select([
                        'id',
                        'article_id',
                        'title',
                        'content',
                        'sort_order',
                    ])
                    ->orderBy('sort_order')
                    ->orderBy('id');

                },
            ])
            ->first();


        // Article Not Found or Unavailable
        if (!$article) {

            return response()->json([
                'success' => false,

                'message' => 'Species article not found',

                'data' => null,

            ], 404);

        }


        return response()->json([
            'success' => true,

            'message' => 'Species article retrieved successfully',

            'data' => $article,

        ], 200);
    }




    // 3. Display Related Articles
    public function related(Request $request, $slug)
    {
        $request->validate([
            'limit' => 'nullable|integer|min:1|max:10',
        ]);


        // Find Current Article
        $article = $this->publicArticlesQuery()
            ->whereHas(
                'species',
                function ($query) use ($slug) {

                    $query->where(
                        'slug',
                        $slug
                    );

                }
            )
            ->first();


        if (!$article) {

            return response()->json([
                'success' => false,

                'message' => 'Species article not found',

                'data' => null,

            ], 404);

        }


        // Get Current Category
        $categoryId = $article->species->category_id;


        // Get Articles From Same Category
        $articles = $this->publicArticlesQuery()
            ->where('id', '!=', $article->id)
            ->whereHas(
                'species',
                function ($query) use ($categoryId) {

                    $query->where(
                        'category_id',
                        $categoryId
                    );

                }
            )
            ->latest('created_at')
            ->orderByDesc('id')
            ->limit(
                $request->integer('limit', 3)
            )
            ->get();


        return response()->json([
            'success' => true,

            'message' => 'Related articles retrieved successfully',

            'data' => $articles,

        ], 200);
    }




    // Shared Public Articles Query
    private function publicArticlesQuery(): Builder
    {
        return SpeciesArticle::query()
            ->select([
                'id',
                'species_id',
                'title',
                'description',
                'created_at',
                'updated_at',
            ])
            ->whereHas(
                'species',
                function ($query) {

                    $query->where('is_published', true)
                        ->whereHas(
                            'category',
                            function ($query) {

                                $query->where(
                                    'is_active',
                                    true
                                );

                            }
                        );

                }
            )
            ->with([
                'species:id,name,scientific_name,category_id,danger_level,image,slug',

                'species.category:id,name,slug',
            ])
            ->withCount('sections');
    }
}
