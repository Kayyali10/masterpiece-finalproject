<?php

namespace App\Http\Controllers\Web\User;

use App\Http\Controllers\Controller;
use App\Models\Species;
use App\Models\SpeciesCategory;
use App\Models\Product;

class HomeController extends Controller
{
    public function index()
    {
        $categories = SpeciesCategory::query()
            ->select('id', 'name', 'slug')
            ->where('is_active', true)
            ->withCount([
                'species' => fn ($query) => $query->where('is_published', true)
            ])
            ->addSelect([
                'cover_image' => Species::query()
                    ->select('image')
                    ->whereColumn('species.category_id', 'species_categories.id')
                    ->where('is_published', true)
                    ->whereNotNull('image')
                    ->orderBy('id')
                    ->limit(1)
            ])
            ->orderBy('id')
            ->limit(6)
            ->get();

        $products = Product::query()
            ->select('id', 'category_id', 'name', 'slug', 'image', 'price', 'sale_price')
            ->where('is_active', true)
            ->whereHas('category', fn ($query) => $query->where('is_active', true))
            ->with('category:id,name')
            ->orderByRaw('CASE WHEN is_featured = 1 AND stock_quantity > 0 THEN 0 WHEN stock_quantity > 0 THEN 1 ELSE 2 END')
            ->latest()
            ->orderByDesc('id')
            ->limit(3)
            ->get();

        return view('user.home.index', compact('categories', 'products'));
    }
}
