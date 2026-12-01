<?php

namespace App\Http\Controllers\API\User;

use App\Http\Controllers\Controller;
use App\Models\Cart;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\User;
use App\Models\Notification;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OrderController extends Controller
{
    private const SHIPPING_FEE = 300;
    private const MAX_AMOUNT = 9999999999;

    public function index(Request $request)
    {
        $validated = $request->validate([
            'status' => 'nullable|in:' . implode(',', Order::STATUSES),
            'page' => 'nullable|integer|min:1',
            'per_page' => 'nullable|integer|min:1|max:50',
        ]);

        $orders = Order::query()
            ->select('id', 'user_id', 'order_number', 'total_amount', 'status', 'created_at')
            ->where('user_id', $request->user()->id)
            ->with('payment:id,order_id,payment_method,payment_status,currency')
            ->withCount('orderItems')
            ->when($validated['status'] ?? null, fn ($query, $status) =>
                $query->where('status', $status))
            ->latest()
            ->orderByDesc('id')
            ->paginate($validated['per_page'] ?? 10)
            ->withQueryString();

        return response()->json([
            'success' => true,
            'message' => 'Orders retrieved successfully',
            'data' => $orders,
        ], 200);
    }

    public function show(Request $request, $id)
    {
        $order = $this->orderDetails($request->user()->id, $id);

        if (!$order) return $this->error('Order not found', 404);

        return response()->json([
            'success' => true,
            'message' => 'Order retrieved successfully',
            'data' => $order,
        ], 200);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'address_id' => 'required|integer|min:1',
            'recipient_name' => 'required|string|max:255',
            'phone' => 'required|string|max:20|regex:/^\+?[0-9]{8,15}$/',
            'payment_method' => 'required|in:cash_on_delivery',
            'notes' => 'nullable|string|max:2000',
        ]);

        return DB::transaction(function () use ($request, $validated) {
            $userId = $request->user()->id;
            $user = User::whereKey($userId)->lockForUpdate()->firstOrFail();
            $address = $user->addresses()->find($validated['address_id']);

            if (!$address) {
                return $this->error('Delivery address not found', 404);
            }

            $cart = Cart::where('user_id', $userId)->first();
            $items = $cart?->cartItems()
                ->select('id', 'product_id', 'quantity')->get();

            if (!$items || $items->isEmpty()) {
                return $this->error('Your cart is empty');
            }

            $products = Product::whereIn('id', $items->pluck('product_id'))
                ->select('id', 'category_id', 'name', 'sku', 'price', 'sale_price', 'stock_quantity', 'is_active')
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $categories = ProductCategory::whereIn('id', $products->pluck('category_id')->unique())
                ->select('id', 'is_active')
                ->orderBy('id')
                ->sharedLock()
                ->get()
                ->keyBy('id');

            $subtotal = 0;
            $orderItems = [];
            $now = now();

            foreach ($items as $item) {
                $product = $products->get($item->product_id);

                if (!$product || !$product->is_active
                    || !$categories->get($product->category_id)?->is_active) {
                    return $this->error('Your cart contains unavailable products');
                }

                if ($item->quantity < 1 || $item->quantity > $product->stock_quantity) {
                    return $this->error("Insufficient stock for {$product->name}");
                }

                $unitPrice = $this->toMinor($product->sale_price ?? $product->price);
                $itemSubtotal = $unitPrice * $item->quantity;
                $subtotal += $itemSubtotal;

                if ($unitPrice <= 0 || $subtotal + self::SHIPPING_FEE > self::MAX_AMOUNT) {
                    return $this->error('Invalid order amount');
                }

                $orderItems[] = [
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'product_sku' => $product->sku,
                    'quantity' => $item->quantity,
                    'unit_price' => $this->money($unitPrice),
                    'subtotal' => $this->money($itemSubtotal),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            $total = $subtotal + self::SHIPPING_FEE;

            $order = Order::create([
                'user_id' => $userId,
                'address_id' => $address->id,
                'order_number' => 'WG-' . strtoupper((string) Str::ulid()),
                'recipient_name' => $validated['recipient_name'],
                'subtotal' => $this->money($subtotal),
                'shipping_fee' => $this->money(self::SHIPPING_FEE),
                'total_amount' => $this->money($total),
                'shipping_address' => $this->formatAddress($address),
                'phone' => $validated['phone'],
                'status' => Order::STATUS_PENDING,
                'notes' => $validated['notes'] ?? null,
            ]);

            foreach ($orderItems as &$item) {
                $item['order_id'] = $order->id;
            }
            unset($item);

            OrderItem::insert($orderItems);

            $payment = $order->payment()->create([
                'amount' => $order->total_amount,
                'currency' => 'JOD',
                'payment_method' => Payment::METHOD_CASH_ON_DELIVERY,
                'payment_status' => Payment::STATUS_PENDING,
            ]);

            foreach ($items->sortBy('product_id') as $item) {
                $products->get($item->product_id)
                    ->decrement('stock_quantity', $item->quantity);
            }

            $cart->cartItems()->delete();

            DB::afterCommit(function () use ($order) {
                try {
                    NotificationService::sendToAllAdmins(
                        'New Order',
                        "A new order {$order->order_number} has been placed.",
                        Notification::TYPE_SYSTEM
                    );
                } catch (\Throwable $error) {
                    report($error);
                }
            });

            return response()->json([
                'success' => true,
                'message' => 'Order placed successfully',
                'data' => [
                    'order' => $order,
                    'order_items' => $orderItems,
                    'payment' => $payment,
                    'cart_count' => 0,
                ],
            ], 201);
        }, 3);
    }

    public function cancel(Request $request, $id)
    {
        $validated = $request->validate([
            'cancellation_reason' => 'required|string|max:2000',
        ]);

        return DB::transaction(function () use ($request, $id, $validated) {
            $order = Order::where('user_id', $request->user()->id)
                ->whereKey($id)
                ->lockForUpdate()
                ->first();

            if (!$order) return $this->error('Order not found', 404);

            if ($order->status === Order::STATUS_CANCELLED) {
                return response()->json([
                    'success' => true,
                    'message' => 'Order is already cancelled',
                    'data' => $order,
                ], 200);
            }

            if ($order->status !== Order::STATUS_PENDING) {
                return $this->error('Only pending orders can be cancelled');
            }

            $payment = $order->payment()->lockForUpdate()->first();

            if (!$payment || $payment->payment_status !== Payment::STATUS_PENDING
                || $payment->payment_method !== Payment::METHOD_CASH_ON_DELIVERY) {
                return $this->error('This order payment cannot be cancelled');
            }

            $items = $order->orderItems()
                ->select('product_id', 'quantity')->get();

            $products = Product::whereIn('id', $items->pluck('product_id'))
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach ($items->sortBy('product_id') as $item) {
                $products->get($item->product_id)
                    ->increment('stock_quantity', $item->quantity);
            }

            $payment->update([
                'payment_status' => Payment::STATUS_CANCELLED,
            ]);

            $order->update([
                'status' => Order::STATUS_CANCELLED,
                'cancelled_at' => now(),
                'cancellation_reason' => $validated['cancellation_reason'],
            ]);

            DB::afterCommit(function () use ($order) {
                try {
                    NotificationService::sendToAllAdmins(
                        'Order Cancelled',
                        "Order {$order->order_number} has been cancelled by the customer.",
                        Notification::TYPE_SYSTEM
                    );
                } catch (\Throwable $error) {
                    report($error);
                }
            });

            return response()->json([
                'success' => true,
                'message' => 'Order cancelled successfully',
                'data' => $order,
            ], 200);
        }, 3);
    }

    private function orderDetails($userId, $id)
    {
        return Order::where('user_id', $userId)
            ->with([
                'orderItems',
                'orderItems.product:id,slug,image',
                'payment',
            ])
            ->find($id);
    }

    private function formatAddress($address): string
    {
        return implode(', ', array_filter([
            $address->governorate,
            $address->city,
            $address->area,
            $address->street,
            $address->building_number,
            $address->additional_details,
        ], fn ($value) => $value !== null && $value !== ''));
    }

    private function toMinor($amount): int
    {
        return (int) round((float) $amount * 100);
    }

    private function money(int $amount): string
    {
        return intdiv($amount, 100) . '.' .
            str_pad($amount % 100, 2, '0', STR_PAD_LEFT);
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
