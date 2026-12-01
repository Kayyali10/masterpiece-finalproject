<?php

namespace App\Http\Controllers\API\User;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    private function productsQuery()
    {
        return Product::query()
            ->select('id', 'category_id', 'name', 'slug', 'price', 'sale_price', 'image', 'stock_quantity', 'is_featured')
            ->where('is_active', true)
            ->whereHas('category', fn ($query) => $query->where('is_active', true))
            ->with('category:id,name,slug');
    }

    public function index(Request $request)
    {
        $validated = $request->validate([
            'search' => 'nullable|string|max:200',
            'category_id' => 'nullable|integer|min:1',
            'category_slug' => 'nullable|string|max:180',
            'is_featured' => 'nullable|boolean',
            'in_stock' => 'nullable|boolean',
            'min_price' => 'nullable|numeric|min:0',
            'max_price' => 'nullable|numeric|min:0' . ($request->filled('min_price') ? '|gte:min_price' : ''),
            'sort' => 'nullable|in:latest,oldest,price_asc,price_desc,name_asc,name_desc',
            'page' => 'nullable|integer|min:1',
            'per_page' => 'nullable|integer|min:1|max:50',
        ]);

        $query = $this->productsQuery();

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where('name', 'like', '%' . $search . '%');
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        if ($request->filled('category_slug')) {
            $query->whereHas('category', fn ($query) =>
                $query->where('slug', $request->category_slug));
        }

        if ($request->filled('is_featured')) {
            $query->where('is_featured', $request->boolean('is_featured'));
        }

        if ($request->filled('in_stock')) {
            $query->where('stock_quantity', $request->boolean('in_stock') ? '>' : '=', 0);
        }

        if ($request->filled('min_price')) {
            $query->whereRaw('COALESCE(sale_price, price) >= ?', [$request->min_price]);
        }

        if ($request->filled('max_price')) {
            $query->whereRaw('COALESCE(sale_price, price) <= ?', [$request->max_price]);
        }

        match ($validated['sort'] ?? 'latest') {
            'oldest' => $query->orderBy('created_at'),
            'price_asc' => $query->orderByRaw('COALESCE(sale_price, price) ASC'),
            'price_desc' => $query->orderByRaw('COALESCE(sale_price, price) DESC'),
            'name_asc' => $query->orderBy('name'),
            'name_desc' => $query->orderByDesc('name'),
            default => $query->latest(),
        };

        $products = $query->orderByDesc('id')
            ->paginate($validated['per_page'] ?? 12)
            ->withQueryString();

        return response()->json([
            'success' => true,
            'message' => 'Products retrieved successfully',
            'data' => $products,
        ], 200);
    }

    public function show($slug)
    {
        $product = $this->productsQuery()
            ->addSelect('description', 'usage_instructions', 'safety_warnings')
            ->where('slug', $slug)
            ->first();

        if (!$product) {
            return response()->json([
                'success' => false,
                'message' => 'Product not found',
                'data' => null,
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Product retrieved successfully',
            'data' => $product,
        ], 200);
    }

    public function featured(Request $request)
    {
        $validated = $request->validate([
            'limit' => 'nullable|integer|min:1|max:12',
        ]);

        $products = $this->productsQuery()
            ->where('is_featured', true)
            ->where('stock_quantity', '>', 0)
            ->latest()
            ->orderByDesc('id')
            ->limit($validated['limit'] ?? 8)
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Featured products retrieved successfully',
            'data' => $products,
        ], 200);
    }

    public function related(Request $request, $slug)
    {
        $validated = $request->validate([
            'limit' => 'nullable|integer|min:1|max:8',
        ]);

        $product = Product::query()
            ->select('id', 'category_id')
            ->where('slug', $slug)
            ->where('is_active', true)
            ->whereHas('category', fn ($query) => $query->where('is_active', true))
            ->first();

        if (!$product) {
            return response()->json([
                'success' => false,
                'message' => 'Product not found',
                'data' => null,
            ], 404);
        }

        $products = $this->productsQuery()
            ->where('category_id', $product->category_id)
            ->where('id', '!=', $product->id)
            ->where('stock_quantity', '>', 0)
            ->latest()
            ->orderByDesc('id')
            ->limit($validated['limit'] ?? 4)
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Related products retrieved successfully',
            'data' => $products,
        ], 200);
    }
}
