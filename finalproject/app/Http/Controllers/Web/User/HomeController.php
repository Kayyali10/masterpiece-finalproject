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
            ->where('is_featured', true)
            ->where('stock_quantity', '>', 0)
            ->whereHas('category', fn ($query) => $query->where('is_active', true))
            ->with('category:id,name')
            ->latest()
            ->limit(4)
            ->get();

        return view('user.home.index', compact('categories', 'products'));
    }
}
