<?php

namespace App\Http\Controllers\API\User;

use App\Http\Controllers\Controller;
use App\Models\SpeciesCategory;
use Illuminate\Http\Request;

class SpeciesCategoryController extends Controller
{
    // 1. Display All Active Categories
    public function index(Request $request)
    {
        $request->validate([
            'search' => 'nullable|string|max:50',

            'page' => 'nullable|integer|min:1',

            'per_page' => 'nullable|integer|min:1|max:100',
        ]);

        $query = SpeciesCategory::query()
            ->select([
                'id',
                'name',
                'slug',
            ])
            ->where('is_active', true)
            ->withCount([
                'species as published_species_count' => function ($query) {

                    $query->where('is_published', true);

                },
            ]);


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
                    'slug',
                    'like',
                    "%{$search}%"
                );

            });
        }


        // Sorting
        $query->orderBy('name')
            ->orderBy('id');


        // Pagination
        $categories = $query
            ->paginate($request->integer('per_page', 10))
            ->withQueryString();


        return response()->json([
            'success' => true,

            'message' => 'Species categories retrieved successfully',

            'data' => $categories,

        ], 200);
    }


    // 2. Display a Specific Active Category
    public function show($slug)
    {
        $category = SpeciesCategory::query()
            ->select([
                'id',
                'name',
                'slug',
            ])
            ->where('slug', $slug)
            ->where('is_active', true)
            ->withCount([
                'species as published_species_count' => function ($query) {

                    $query->where('is_published', true);

                },
            ])
            ->first();


        // Category Not Found or Inactive
        if (!$category) {

            return response()->json([
                'success' => false,

                'message' => 'Species category not found',

                'data' => null,

            ], 404);
        }


        return response()->json([
            'success' => true,

            'message' => 'Species category retrieved successfully',

            'data' => $category,

        ], 200);
    }


    // 3. Display Active Category Options
    public function options()
    {
        $categories = SpeciesCategory::query()
            ->where('is_active', true)
            ->select([
                'id',
                'name',
                'slug',
            ])
            ->orderBy('name')
            ->orderBy('id')
            ->get();


        return response()->json([
            'success' => true,

            'message' => 'Species category options retrieved successfully',

            'data' => $categories,

        ], 200);
    }
}
