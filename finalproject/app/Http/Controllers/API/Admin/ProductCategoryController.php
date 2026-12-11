<?php

namespace App\Http\Controllers\API\Admin;

use App\Http\Controllers\Controller;
use App\Models\ProductCategory;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class ProductCategoryController extends Controller
{
    // 1. Display All Product Categories
    public function index(Request $request)
    {
        $request->validate([
            'search' => 'nullable|string|max:150',

            'is_active' => 'nullable|boolean',

            'sort_by' => [
                'nullable',
                Rule::in([
                    'id',
                    'name',
                    'created_at',
                    'updated_at',
                    'products_count',
                ]),
            ],

            'sort_order' => [
                'nullable',
                Rule::in(['asc', 'desc']),
            ],

            'page' => 'nullable|integer|min:1',

            'per_page' => 'nullable|integer|min:1|max:100',
        ]);


        $query = ProductCategory::query()
            ->withCount([
                'products',

                'products as active_products_count' => function ($query) {

                    $query->where('is_active', true);

                },

                'products as inactive_products_count' => function ($query) {

                    $query->where('is_active', false);

                },
            ]);


        // Search
        if ($request->filled('search')) {

            $search = $request->search;

            $query->where(function ($q) use ($search) {

                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");

            });

        }


        // Active Status Filter
        if ($request->filled('is_active')) {

            $query->where(
                'is_active',
                $request->boolean('is_active')
            );

        }


        // Sorting
        $sortBy = $request->input('sort_by')
            ?? 'created_at';

        $sortOrder = $request->input('sort_order')
            ?? 'desc';

        $query->orderBy($sortBy, $sortOrder);

        if ($sortBy !== 'id') {

            $query->orderByDesc('id');

        }


        // Pagination
        $categories = $query
            ->paginate($request->integer('per_page', 10))
            ->withQueryString();


        return response()->json([
            'success' => true,

            'message' => 'Product categories retrieved successfully',

            'data' => $categories,

        ], 200);
    }




    // 2. Display Specific Product Category
    public function show($id)
    {
        $category = ProductCategory::query()
            ->withCount([
                'products',

                'products as active_products_count' => function ($query) {

                    $query->where('is_active', true);

                },

                'products as inactive_products_count' => function ($query) {

                    $query->where('is_active', false);

                },

                'products as out_of_stock_products_count' => function ($query) {

                    $query->where('stock_quantity', 0);

                },
            ])
            ->find($id);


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




    // 3. Create Product Category
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:150',
                Rule::unique('product_categories', 'name'),
            ],

            'description' => 'nullable|string|max:10000',

            'image' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'dimensions:max_width=8192,max_height=8192',
                'max:5120',
            ],

            'is_active' => 'nullable|boolean',
        ]);


        $imagePath = null;


        try {

            // Upload Category Image
            if ($request->hasFile('image')) {

                $imagePath = $request
                    ->file('image')
                    ->store(
                        'product-categories',
                        'public'
                    );

                if (!$imagePath) {

                    throw new \RuntimeException(
                        'Unable to store category image.'
                    );

                }
            }


            // Create Category
            $category = ProductCategory::create([

                'name' => $validated['name'],

                'slug' => $this->generateUniqueSlug(
                    $validated['name']
                ),

                'description' =>
                    $validated['description'] ?? null,

                'image' => $imagePath,

                'is_active' =>
                    $validated['is_active'] ?? true,

            ]);

        } catch (Throwable $exception) {

            // Remove Uploaded Image If Creation Failed
            if ($imagePath) {

                Storage::disk('public')->delete(
                    $imagePath
                );

            }

            report($exception);


            return response()->json([
                'success' => false,

                'message' => 'Unable to create product category',

                'data' => null,

            ], 500);

        }


        return response()->json([
            'success' => true,

            'message' => 'Product category created successfully',

            'data' => $category,

        ], 201);
    }




    // 4. Update Product Category
    public function update(Request $request, $id)
    {
        $category = ProductCategory::find($id);


        if (!$category) {

            return response()->json([
                'success' => false,

                'message' => 'Product category not found',

                'data' => null,

            ], 404);

        }


        $validated = $request->validate([
            'name' => [
                'sometimes',
                'required',
                'string',
                'max:150',
                Rule::unique('product_categories', 'name')
                    ->ignore($category->id),
            ],

            'description' => 'sometimes|nullable|string|max:10000',

            'image' => [
                'sometimes',
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'dimensions:max_width=8192,max_height=8192',
                'max:5120',
            ],

            'is_active' => 'sometimes|required|boolean',

            'remove_image' => 'sometimes|boolean',
        ]);


        // Prevent Conflicting Image Operations
        if (
            $request->hasFile('image') &&
            $request->boolean('remove_image')
        ) {

            return response()->json([
                'success' => false,

                'message' => 'Cannot upload and remove an image at the same time',

                'data' => null,

            ], 422);

        }


        $newImage = null;


        try {

            // Upload New Image
            if ($request->hasFile('image')) {

                $newImage = $request
                    ->file('image')
                    ->store(
                        'product-categories',
                        'public'
                    );

                if (!$newImage) {

                    throw new \RuntimeException(
                        'Unable to store category image.'
                    );

                }
            }


            // Update Category
            [$category, $oldImage] = DB::transaction(
                function () use (
                    $request,
                    $validated,
                    $id,
                    $newImage
                ) {

                    $category = ProductCategory::query()
                        ->lockForUpdate()
                        ->findOrFail($id);

                    $oldImage = $category->image;

                    $data = $validated;

                    unset(
                        $data['image'],
                        $data['remove_image']
                    );


                    if ($newImage) {

                        $data['image'] = $newImage;

                    } elseif (
                        $request->boolean('remove_image')
                    ) {

                        $data['image'] = null;

                    }


                    // Keep Existing Slug
                    $category->update($data);

                    return [
                        $category,
                        $oldImage,
                    ];
                }
            );

        } catch (Throwable $exception) {

            if ($newImage) {

                Storage::disk('public')->delete(
                    $newImage
                );

            }

            report($exception);


            return response()->json([
                'success' => false,

                'message' => 'Unable to update product category',

                'data' => null,

            ], 500);

        }


        // Remove Old Image After Successful Update
        if (
            $oldImage &&
            $oldImage !== $category->image
        ) {

            $this->deleteImage($oldImage);

        }


        return response()->json([
            'success' => true,

            'message' => 'Product category updated successfully',

            'data' => $category,

        ], 200);
    }




    // 5. Delete Product Category
    public function destroy($id)
    {
        try {

            $result = DB::transaction(function () use ($id) {

                $category = ProductCategory::query()
                    ->lockForUpdate()
                    ->find($id);


                if (!$category) {

                    return [
                        'status' => 404,
                        'message' => 'Product category not found',
                    ];

                }


                // Prevent Deleting Categories With Products
                if ($category->products()->exists()) {

                    return [
                        'status' => 409,
                        'message' =>
                            'Cannot delete a category that contains products',
                    ];

                }


                $image = $category->image;

                $category->delete();


                return [
                    'status' => 200,
                    'message' =>
                        'Product category deleted successfully',
                    'image' => $image,
                ];

            });

        } catch (Throwable $exception) {

            report($exception);


            return response()->json([
                'success' => false,

                'message' => 'Unable to delete product category',

                'data' => null,

            ], 500);

        }


        if (
            $result['status'] === 200 &&
            !empty($result['image'])
        ) {

            $this->deleteImage(
                $result['image']
            );

        }


        return response()->json([
            'success' => $result['status'] === 200,

            'message' => $result['message'],

            'data' => null,

        ], $result['status']);
    }




    // 6. Update Category Active Status
    public function updateStatus(Request $request, $id)
    {
        $validated = $request->validate([
            'is_active' => 'required|boolean',
        ]);


        $category = ProductCategory::find($id);


        if (!$category) {

            return response()->json([
                'success' => false,

                'message' => 'Product category not found',

                'data' => null,

            ], 404);

        }


        $category->update([
            'is_active' => $validated['is_active'],
        ]);


        return response()->json([
            'success' => true,

            'message' => 'Product category status updated successfully',

            'data' => $category,

        ], 200);
    }




    // 7. Product Categories Statistics
    public function statistics()
    {
        $totalCategories = ProductCategory::count();


        $activeCategories = ProductCategory::query()
            ->where('is_active', true)
            ->count();


        $inactiveCategories = ProductCategory::query()
            ->where('is_active', false)
            ->count();


        $categoriesWithProducts = ProductCategory::query()
            ->has('products')
            ->count();


        $emptyCategories = ProductCategory::query()
            ->doesntHave('products')
            ->count();


        // Number Of Products In Each Category
        $productsByCategory = ProductCategory::query()
            ->select([
                'id',
                'name',
                'slug',
                'is_active',
            ])
            ->withCount([
                'products',

                'products as active_products_count' => function ($query) {

                    $query->where('is_active', true);

                },

                'products as inactive_products_count' => function ($query) {

                    $query->where('is_active', false);

                },
            ])
            ->orderByDesc('products_count')
            ->orderBy('id')
            ->get();


        return response()->json([
            'success' => true,

            'message' => 'Product category statistics retrieved successfully',

            'data' => [

                'total_categories' => $totalCategories,

                'active_categories' => $activeCategories,

                'inactive_categories' => $inactiveCategories,

                'categories_with_products' => $categoriesWithProducts,

                'empty_categories' => $emptyCategories,

                'products_by_category' => $productsByCategory,

            ],

        ], 200);
    }




    // 8. Display Category Options
    public function options(Request $request)
    {
        $request->validate([
            'active_only' => 'nullable|boolean',
        ]);


        $query = ProductCategory::query()
            ->select([
                'id',
                'name',
                'slug',
                'is_active',
            ]);


        // Active Categories By Default
        if ($request->boolean('active_only', true)) {

            $query->where('is_active', true);

        }


        $categories = $query
            ->orderBy('name')
            ->orderBy('id')
            ->get();


        return response()->json([
            'success' => true,

            'message' => 'Product category options retrieved successfully',

            'data' => $categories,

        ], 200);
    }




    // Generate Unique Category Slug
    private function generateUniqueSlug(string $name): string
    {
        $base = Str::limit(
            Str::slug($name) ?: 'category',
            150,
            ''
        );

        $slug = $base;

        $counter = 1;


        while (
            ProductCategory::query()
                ->where('slug', $slug)
                ->exists()
        ) {

            $slug = $base . '-' . $counter;

            $counter++;

        }


        return $slug;
    }




    // Safely Remove Stored Category Image
    private function deleteImage(string $path): void
    {
        try {

            if (!Storage::disk('public')->delete($path)) {

                report(new \RuntimeException(
                    'Unable to delete category image: ' . $path
                ));

            }

        } catch (Throwable $exception) {

            report($exception);

        }
    }
}
