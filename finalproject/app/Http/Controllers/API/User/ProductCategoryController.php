<?php

namespace App\Http\Controllers\API\User;

use App\Http\Controllers\Controller;
use App\Models\ProductCategory;
use Illuminate\Http\Request;

class ProductCategoryController extends Controller
{
    // Display Active Categories
    public function index(Request $request)
    {
        $request->validate([
            'search' => 'nullable|string|max:150',
            'page' => 'nullable|integer|min:1',
            'per_page' => 'nullable|integer|min:1|max:50',
        ]);

        $query = ProductCategory::query()
            ->select('id', 'name', 'slug', 'image')
            ->where('is_active', true)
            ->withCount([
                'products as active_products_count' => fn ($query) =>
                    $query->where('is_active', true),
            ]);

        if ($request->filled('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }

        $categories = $query->orderBy('name')
            ->orderBy('id')
            ->paginate($request->integer('per_page', 10))
            ->withQueryString();

        return response()->json([
            'success' => true,
            'message' => 'Product categories retrieved successfully',
            'data' => $categories,
        ], 200);
    }

    // Display Category Details
    public function show($slug)
    {
        $category = ProductCategory::query()
            ->select('id', 'name', 'slug', 'description', 'image')
            ->where('slug', $slug)
            ->where('is_active', true)
            ->withCount([
                'products as active_products_count' => fn ($query) =>
                    $query->where('is_active', true),
            ])
            ->first();

        if (!$category) {
            return response()->json([
                'success' => false,
                'message' => 'Product category not found',
                'data' => null,
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Product category retrieved successfully',
            'data' => $category,
        ], 200);
    }

    // Display Category Options
    public function options()
    {
        $categories = ProductCategory::query()
            ->select('id', 'name', 'slug')
            ->where('is_active', true)
            ->orderBy('name')
            ->orderBy('id')
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Product category options retrieved successfully',
            'data' => $categories,
        ], 200);
    }
}
