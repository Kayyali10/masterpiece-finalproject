<?php

namespace App\Http\Controllers\API\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Notification;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class ProductController extends Controller
{
    // 1. Display Products
    public function index(Request $request)
    {
        $request->validate([
            'search' => 'nullable|string|max:200',
            'category_id' => 'nullable|integer|exists:product_categories,id',
            'is_active' => 'nullable|boolean',
            'is_featured' => 'nullable|boolean',
            'stock_status' => 'nullable|in:in_stock,low_stock,out_of_stock',
            'min_price' => 'nullable|numeric|min:0',
            'max_price' => 'nullable|numeric|min:0',
            'sort_by' => 'nullable|in:id,name,price,stock_quantity,created_at,updated_at',
            'sort_order' => 'nullable|in:asc,desc',
            'page' => 'nullable|integer|min:1',
            'per_page' => 'nullable|integer|min:1|max:100',
        ]);

        $query = Product::with('category:id,name,slug,is_active')
            ->withExists('orderItems');

        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        foreach (['category_id', 'is_active', 'is_featured'] as $field) {
            if ($request->filled($field)) {
                $query->where($field, $request->input($field));
            }
        }

        if ($request->filled('min_price') && $request->filled('max_price')
            && $request->min_price > $request->max_price) {
            throw ValidationException::withMessages([
                'max_price' => 'Maximum price must be greater than or equal to minimum price.',
            ]);
        }

        if ($request->filled('min_price')) {
            $query->whereRaw('COALESCE(sale_price, price) >= ?', [$request->min_price]);
        }

        if ($request->filled('max_price')) {
            $query->whereRaw('COALESCE(sale_price, price) <= ?', [$request->max_price]);
        }

        match ($request->stock_status) {
            'in_stock' => $query->whereColumn('stock_quantity', '>', 'low_stock_threshold'),
            'low_stock' => $query->where('stock_quantity', '>', 0)
                ->whereColumn('stock_quantity', '<=', 'low_stock_threshold'),
            'out_of_stock' => $query->where('stock_quantity', 0),
            default => null,
        };

        $sort = $request->input('sort_by') ?? 'created_at';
        $direction = $request->input('sort_order') ?? 'desc';
        $products = $query
            ->orderBy($sort === 'price' ? DB::raw('COALESCE(sale_price, price)') : $sort, $direction)
            ->orderByDesc('id')
            ->paginate($request->integer('per_page', 10))
            ->withQueryString();

        return response()->json([
            'success' => true,
            'message' => 'Products retrieved successfully',
            'data' => $products,
        ], 200);
    }

    // 2. Display Product Details
    public function show($id)
    {
        $product = Product::with('category:id,name,slug,is_active')
            ->withExists('orderItems')
            ->find($id);

        if (!$product) {
            return $this->notFound();
        }

        return response()->json([
            'success' => true,
            'message' => 'Product retrieved successfully',
            'data' => $product,
        ], 200);
    }

    // 3. Create Product
    public function store(Request $request)
    {
        $data = $request->validate($this->productRules());
        $imagePath = null;

        try {
            $imagePath = $this->uploadImage($request);

            $product = DB::transaction(function () use ($data, $imagePath) {
                $this->validateCategory($data['category_id']);
                $this->validatePrice($data['price'], $data['sale_price'] ?? null);

                return Product::create([
                    ...$data,
                    'slug' => $this->generateUniqueSlug($data['name']),
                    'image' => $imagePath,
                    'stock_quantity' => $data['stock_quantity'] ?? 0,
                    'low_stock_threshold' => $data['low_stock_threshold'] ?? 5,
                    'is_active' => $data['is_active'] ?? true,
                    'is_featured' => $data['is_featured'] ?? false,
                ]);
            });
        } catch (Throwable $exception) {
            $this->deleteImage($imagePath);
            throw $exception;
        }

        return response()->json([
            'success' => true,
            'message' => 'Product created successfully',
            'data' => $product->load('category:id,name,slug,is_active'),
        ], 201);
    }

    // 4. Update Product
    public function update(Request $request, $id)
    {
        $product = Product::find($id);

        if (!$product) {
            return $this->notFound();
        }

        $data = $request->validate($this->productRules($product->id));

        if ($request->hasFile('image') && $request->boolean('remove_image')) {
            throw ValidationException::withMessages([
                'image' => 'Cannot upload and remove an image at the same time.',
            ]);
        }

        $newImage = null;

        try {
            $newImage = $this->uploadImage($request);

            [$product, $oldImage] = DB::transaction(function () use ($id, $data, $newImage) {
                $product = Product::lockForUpdate()->findOrFail($id);
                $oldImage = $product->image;
                $wasLowStock = $product->stock_quantity <= $product->low_stock_threshold;

                if (isset($data['category_id']) && $data['category_id'] != $product->category_id) {
                    $this->validateCategory($data['category_id']);
                }

                $price = $data['price'] ?? $product->price;
                $salePrice = array_key_exists('sale_price', $data)
                    ? $data['sale_price']
                    : $product->sale_price;

                $this->validatePrice($price, $salePrice);

                $removeImage = $data['remove_image'] ?? false;
                unset($data['image'], $data['remove_image']);

                if ($newImage) {
                    $data['image'] = $newImage;
                } elseif ($removeImage) {
                    $data['image'] = null;
                }

                $product->update($data);
                $this->notifyLowStock($product, $wasLowStock);

                return [$product, $oldImage];
            });
        } catch (Throwable $exception) {
            $this->deleteImage($newImage);
            throw $exception;
        }

        if ($oldImage !== $product->image) {
            $this->deleteImage($oldImage);
        }

        return response()->json([
            'success' => true,
            'message' => 'Product updated successfully',
            'data' => $product->load('category:id,name,slug,is_active'),
        ], 200);
    }

    // 5. Delete Product
    public function destroy($id)
    {
        $result = DB::transaction(function () use ($id) {
            $product = Product::lockForUpdate()->find($id);

            if (!$product) {
                return ['status' => 404, 'message' => 'Product not found'];
            }

            if ($product->orderItems()->exists()) {
                return [
                    'status' => 409,
                    'message' => 'Cannot delete a product associated with existing orders',
                ];
            }

            $image = $product->image;
            $product->delete();

            return [
                'status' => 200,
                'message' => 'Product deleted successfully',
                'image' => $image,
            ];
        });

        if ($result['status'] === 200) {
            $this->deleteImage($result['image']);
        }

        return response()->json([
            'success' => $result['status'] === 200,
            'message' => $result['message'],
            'data' => null,
        ], $result['status']);
    }

    // 6. Update Product Status
    public function updateStatus(Request $request, $id)
    {
        return $this->updateFlag($request, $id, 'is_active');
    }

    // 7. Update Featured Status
    public function updateFeatured(Request $request, $id)
    {
        return $this->updateFlag($request, $id, 'is_featured');
    }

    // 8. Adjust Product Stock
    public function updateStock(Request $request, $id)
    {
        $data = $request->validate([
            'quantity_change' => 'required|integer|min:-1000000|max:1000000|not_in:0',
        ]);

        $product = DB::transaction(function () use ($id, $data) {
            $product = Product::lockForUpdate()->find($id);

            if (!$product) {
                return null;
            }

            $wasLowStock = $product->stock_quantity <= $product->low_stock_threshold;
            $newQuantity = $product->stock_quantity + $data['quantity_change'];

            if ($newQuantity < 0 || $newQuantity > 1000000) {
                throw ValidationException::withMessages([
                    'quantity_change' => 'Resulting stock must be between 0 and 1000000.',
                ]);
            }

            $product->update(['stock_quantity' => $newQuantity]);
            $this->notifyLowStock($product, $wasLowStock);

            return $product;
        });

        if (!$product) {
            return $this->notFound();
        }

        return response()->json([
            'success' => true,
            'message' => 'Product stock updated successfully',
            'data' => $product,
        ], 200);
    }

    // 9. Product Statistics
    public function statistics()
    {
        $query = Product::query();

        $statistics = [
            'total_products' => (clone $query)->count(),
            'active_products' => (clone $query)->where('is_active', true)->count(),
            'inactive_products' => (clone $query)->where('is_active', false)->count(),
            'featured_products' => (clone $query)->where('is_featured', true)->count(),
            'discounted_products' => (clone $query)->whereNotNull('sale_price')->count(),
            'in_stock_products' => (clone $query)
                ->whereColumn('stock_quantity', '>', 'low_stock_threshold')->count(),
            'low_stock_products' => (clone $query)->where('stock_quantity', '>', 0)
                ->whereColumn('stock_quantity', '<=', 'low_stock_threshold')->count(),
            'out_of_stock_products' => (clone $query)->where('stock_quantity', 0)->count(),
            'total_stock_quantity' => (int) (clone $query)->sum('stock_quantity'),
            'products_by_category' => ProductCategory::select('id', 'name')
                ->withCount('products')->orderByDesc('products_count')->get(),
        ];

        return response()->json([
            'success' => true,
            'message' => 'Product statistics retrieved successfully',
            'data' => $statistics,
        ], 200);
    }

    // Shared Validation
    private function productRules(?int $id = null): array
    {
        $required = $id ? 'sometimes|required' : 'required';

        $rules = [
            'category_id' => "$required|integer|exists:product_categories,id",
            'name' => "$required|string|max:200",
            'sku' => [
                ...explode('|', $required),
                'string', 'max:50',
                Rule::unique('products', 'sku')->ignore($id),
            ],
            'description' => "$required|string|max:10000",
            'price' => "$required|numeric|decimal:0,2|min:0.01|max:99999999.99",
            'sale_price' => 'nullable|numeric|decimal:0,2|min:0.01|max:99999999.99',
            'usage_instructions' => 'nullable|string|max:10000',
            'safety_warnings' => 'nullable|string|max:10000',
            'low_stock_threshold' => 'sometimes|required|integer|min:0|max:1000000',
            'is_active' => 'sometimes|required|boolean',
            'is_featured' => 'sometimes|required|boolean',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120|dimensions:max_width=8192,max_height=8192',
        ];

        if ($id) {
            $rules['remove_image'] = 'sometimes|boolean';
            $rules['stock_quantity'] = 'prohibited';
        } else {
            $rules['stock_quantity'] = 'sometimes|required|integer|min:0|max:1000000';
        }

        return $rules;
    }

    private function validateCategory($id): void
    {
        $category = ProductCategory::lockForUpdate()->find($id);

        if (!$category || !$category->is_active) {
            throw ValidationException::withMessages([
                'category_id' => 'Please select an active product category.',
            ]);
        }
    }

    private function validatePrice($price, $salePrice): void
    {
        if ($salePrice !== null && $salePrice >= $price) {
            throw ValidationException::withMessages([
                'sale_price' => 'Sale price must be less than the regular price.',
            ]);
        }
    }

    private function updateFlag(Request $request, $id, string $field)
    {
        $data = $request->validate([$field => 'required|boolean']);
        $product = Product::find($id);

        if (!$product) {
            return $this->notFound();
        }

        $product->update($data);

        return response()->json([
            'success' => true,
            'message' => 'Product status updated successfully',
            'data' => $product,
        ], 200);
    }

    private function generateUniqueSlug(string $name): string
    {
        $base = Str::limit(Str::slug($name) ?: 'product', 190, '');
        $slug = $base;
        $counter = 1;

        while (Product::where('slug', $slug)->exists()) {
            $slug = $base . '-' . $counter++;
        }

        return $slug;
    }

    private function uploadImage(Request $request): ?string
    {
        if (!$request->hasFile('image')) {
            return null;
        }

        $path = $request->file('image')->store('products', 'public');

        if (!$path) {
            throw new \RuntimeException('Unable to upload product image.');
        }

        return $path;
    }

    private function deleteImage(?string $path): void
    {
        if ($path) {
            try {
                Storage::disk('public')->delete($path);
            } catch (Throwable $exception) {
                report($exception);
            }
        }
    }

    private function notifyLowStock(Product $product, bool $wasLowStock): void
    {
        if (!$wasLowStock && $product->stock_quantity <= $product->low_stock_threshold) {
            NotificationService::sendToAllAdmins(
                'Low Product Stock',
                "{$product->name} has only {$product->stock_quantity} units remaining.",
                Notification::TYPE_SYSTEM
            );
        }
    }

    private function notFound()
    {
        return response()->json([
            'success' => false,
            'message' => 'Product not found',
            'data' => null,
        ], 404);
    }
}
