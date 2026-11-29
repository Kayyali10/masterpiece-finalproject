<?php

namespace App\Http\Controllers\API\User;

use App\Http\Controllers\Controller;
use App\Models\Species;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SpeciesController extends Controller
{
    private const DANGER_LEVELS = [
        'low',
        'medium',
        'high',
        'critical',
    ];


    // 1. Display All Published Species
    public function index(Request $request)
    {
        $request->validate([
            'search' => 'nullable|string|max:150',

            'category_id' => 'nullable|integer|exists:species_categories,id',

            'category_slug' => 'nullable|string|max:80',

            'danger_level' => [
                'nullable',
                Rule::in(self::DANGER_LEVELS),
            ],

            'has_article' => 'nullable|boolean',

            'sort_by' => [
                'nullable',
                Rule::in([
                    'id',
                    'name',
                    'scientific_name',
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
        $query = Species::query()
            ->select([
                'id',
                'name',
                'scientific_name',
                'category_id',
                'danger_level',
                'image',
                'slug',
            ])
            ->where('is_published', true)
            ->whereHas('category', function ($query) {

                $query->where('is_active', true);

            })
            ->with('category:id,name,slug')
            ->withExists('article');


        // Search
        if ($request->filled('search')) {

            $search = $request->search;

            $query->where(function ($q) use ($search) {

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

            });

        }


        // Category ID Filter
        if ($request->filled('category_id')) {

            $query->where(
                'category_id',
                $request->category_id
            );

        }


        // Category Slug Filter
        if ($request->filled('category_slug')) {

            $query->whereHas(
                'category',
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

            $query->where(
                'danger_level',
                $request->danger_level
            );

        }


        // Article Availability Filter
        if ($request->filled('has_article')) {

            if ($request->boolean('has_article')) {

                $query->has('article');

            } else {

                $query->doesntHave('article');

            }

        }


        // Sorting
        $sortBy = $request->input('sort_by')
            ?? 'name';

        $sortOrder = $request->input('sort_order')
            ?? 'asc';

        $query->orderBy(
            $sortBy,
            $sortOrder
        );

        if ($sortBy !== 'id') {

            $query->orderBy('id');

        }


        // Pagination
        $species = $query
            ->paginate(
                $request->integer('per_page', 10)
            )
            ->withQueryString();


        return response()->json([
            'success' => true,

            'message' => 'Species retrieved successfully',

            'data' => $species,

        ], 200);
    }



    // 2. Display a Specific Published Species
    public function show($slug)
    {
        $species = Species::query()
            ->select([
                'id',
                'name',
                'scientific_name',
                'category_id',
                'danger_level',
                'image',
                'slug',
            ])
            ->where('slug', $slug)
            ->where('is_published', true)
            ->whereHas('category', function ($query) {

                $query->where('is_active', true);

            })
            ->with([
                'category:id,name,slug',

                'article' => function ($query) {

                    $query->select([
                        'id',
                        'species_id',
                        'title',
                        'description',
                    ])
                    ->withCount('sections');

                },
            ])
            ->withExists('article')
            ->first();


        // Species Not Found or Unavailable
        if (!$species) {

            return response()->json([
                'success' => false,

                'message' => 'Species not found',

                'data' => null,

            ], 404);

        }


        return response()->json([
            'success' => true,

            'message' => 'Species retrieved successfully',

            'data' => $species,

        ], 200);
    }



    // 3. Display Available Danger Levels
    public function dangerLevels()
    {
        $levels = collect(self::DANGER_LEVELS)
            ->map(function ($level) {

                return [
                    'value' => $level,

                    'label' => ucfirst($level),
                ];

            });


        return response()->json([
            'success' => true,

            'message' => 'Danger levels retrieved successfully',

            'data' => $levels,

        ], 200);
    }
}
