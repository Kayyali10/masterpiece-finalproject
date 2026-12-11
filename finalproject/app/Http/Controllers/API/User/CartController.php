<?php

namespace App\Http\Controllers\API\User;

use App\Http\Controllers\Controller;
use App\Models\Cart;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CartController extends Controller
{
    public function index(Request $request)
    {
        $cart = Cart::where('user_id', $request->user()->id)->first();

        return $this->cartResponse($cart, 'Cart retrieved successfully');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'product_id' => 'required|integer|min:1',
            'quantity' => 'required|integer|min:1|max:1000000',
        ]);

        return DB::transaction(function () use ($request, $validated) {
            $userId = $request->user()->id;
            $this->lockUser($userId);

            $product = $this->availableProduct($validated['product_id']);

            if (!$product) {
                return $this->error('Product is not available', 404);
            }

            $cart = Cart::where('user_id', $userId)->first();
            $item = $cart?->cartItems()->where('product_id', $product->id)->first();
            $quantity = ($item?->quantity ?? 0) + $validated['quantity'];

            if ($quantity > min(1000000, $product->stock_quantity)) {
                return $this->error('Requested quantity exceeds available stock');
            }

            if (!$item && $cart && $cart->cartItems()->count() >= 50) {
                return $this->error('Cart cannot contain more than 50 different products');
            }

            $cart ??= Cart::create(['user_id' => $userId]);

            if ($item) {
                $item->update(['quantity' => $quantity]);
            } else {
                $cart->cartItems()->create([
                    'product_id' => $product->id,
                    'quantity' => $quantity,
                ]);
            }

            return $this->cartResponse($cart, 'Product added to cart successfully');
        });
    }

    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'quantity' => 'required|integer|min:1|max:1000000',
        ]);

        return DB::transaction(function () use ($request, $id, $validated) {
            $userId = $request->user()->id;
            $this->lockUser($userId);

            $cart = Cart::where('user_id', $userId)->first();
            $item = $cart?->cartItems()->find($id);

            if (!$item) {
                return $this->error('Cart item not found', 404);
            }

            $product = $this->availableProduct($item->product_id);

            if (!$product) {
                return $this->error('Product is not available');
            }

            if ($validated['quantity'] > $product->stock_quantity) {
                return $this->error('Requested quantity exceeds available stock');
            }

            $item->update(['quantity' => $validated['quantity']]);

            return $this->cartResponse($cart, 'Cart item updated successfully');
        });
    }

    public function destroy(Request $request, $id)
    {
        return DB::transaction(function () use ($request, $id) {
            $userId = $request->user()->id;
            $this->lockUser($userId);

            $cart = Cart::where('user_id', $userId)->first();
            $item = $cart?->cartItems()->find($id);

            if (!$item) {
                return $this->error('Cart item not found', 404);
            }

            $item->delete();

            return $this->cartResponse($cart, 'Product removed from cart successfully');
        });
    }

    public function clear(Request $request)
    {
        return DB::transaction(function () use ($request) {
            $userId = $request->user()->id;
            $this->lockUser($userId);

            $cart = Cart::where('user_id', $userId)->first();
            $cart?->cartItems()->delete();

            return $this->cartResponse(null, 'Cart cleared successfully');
        });
    }

    public function count(Request $request)
    {
        $count = DB::table('cart_items')
            ->join('carts', 'cart_items.cart_id', '=', 'carts.id')
            ->where('carts.user_id', $request->user()->id)
            ->sum('cart_items.quantity');

        return response()->json([
            'success' => true,
            'message' => 'Cart count retrieved successfully',
            'data' => ['total_quantity' => (int) $count],
        ], 200);
    }

    private function availableProduct($id)
    {
        return Product::query()
            ->select('id', 'stock_quantity')
            ->whereKey($id)
            ->where('is_active', true)
            ->whereHas('category', fn ($query) => $query->where('is_active', true))
            ->first();
    }

    private function lockUser($userId)
    {
        User::whereKey($userId)->select('id')->lockForUpdate()->firstOrFail();
    }

    private function cartResponse(?Cart $cart, string $message)
    {
        $items = $cart ? $cart->cartItems()
            ->select('id', 'cart_id', 'product_id', 'quantity')
            ->with([
                'product:id,category_id,name,slug,price,sale_price,image,stock_quantity,is_active',
                'product.category:id,is_active',
            ])
            ->orderBy('id')
            ->get() : collect();

        $subtotal = 0;
        $hasUnavailable = false;

        $cartItems = $items->map(function ($item) use (&$subtotal, &$hasUnavailable) {
            $product = $item->product;
            $price = $product?->sale_price ?? $product?->price ?? 0;
            $unitPrice = (int) str_replace('.', '', (string) $price);
            $itemSubtotal = $unitPrice * $item->quantity;

            $listed = $product && $product->is_active && $product->category?->is_active;
            $available = $listed && $product->stock_quantity >= $item->quantity;

            if ($available) {
                $subtotal += $itemSubtotal;
            } else {
                $hasUnavailable = true;
            }

            return [
                'id' => $item->id,
                'product_id' => $item->product_id,
                'name' => $product?->name,
                'slug' => $product?->slug,
                'image' => $product?->image,
                'price' => $product?->price,
                'sale_price' => $product?->sale_price,
                'unit_price' => $this->money($unitPrice),
                'quantity' => $item->quantity,
                'stock_quantity' => $product?->stock_quantity ?? 0,
                'subtotal' => $this->money($itemSubtotal),
                'is_available' => $available,
                'can_adjust_quantity' => $listed && $product->stock_quantity > 0,
            ];
        });

        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => [
                'items' => $cartItems,
                'total_items' => $items->count(),
                'total_quantity' => (int) $items->sum('quantity'),
                'subtotal' => $this->money($subtotal),
                'currency' => 'JOD',
                'shipping_fee' => $this->money(OrderController::SHIPPING_FEE),
                'checkout_total' => $this->money($subtotal + OrderController::SHIPPING_FEE),
                'has_unavailable_items' => $hasUnavailable,
                'can_checkout' => $items->isNotEmpty() && !$hasUnavailable,
            ],
        ], 200);
    }

    private function money(int $amount): string
    {
        return intdiv($amount, 100) . '.' . str_pad($amount % 100, 2, '0', STR_PAD_LEFT);
    }

    private function error(string $message, int $status = 422)
    {
        return response()->json([
            'success' => false,
            'message' => $message,
            'data' => null,
        ], $status);
    }
}
