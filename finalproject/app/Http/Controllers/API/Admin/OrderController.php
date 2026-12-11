<?php

namespace App\Http\Controllers\API\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    private const TRANSITIONS = [
        'pending' => 'confirmed',
        'confirmed' => 'processing',
        'processing' => 'shipped',
        'shipped' => 'delivered',
    ];

    // 1. Display Orders
    public function index(Request $request)
    {
        $request->validate([
            'search' => 'nullable|string|max:255',
            'status' => ['nullable', Rule::in(Order::STATUSES)],
            'payment_status' => ['nullable', Rule::in(Payment::STATUSES)],
            'payment_method' => ['nullable', Rule::in(Payment::METHODS)],
            'user_id' => 'nullable|integer|exists:users,id',
            'date_from' => 'nullable|date_format:Y-m-d',
            'date_to' => [
                'nullable', 'date_format:Y-m-d',
                Rule::when($request->filled('date_from'), ['after_or_equal:date_from']),
            ],
            'sort_by' => 'nullable|in:id,total_amount,created_at,updated_at',
            'sort_order' => 'nullable|in:asc,desc',
            'page' => 'nullable|integer|min:1',
            'per_page' => 'nullable|integer|min:1|max:100',
        ]);

        $query = Order::with([
            'user' => fn ($q) => $q->withTrashed()->select('id', 'name', 'email', 'phone', 'deleted_at'),
            'payment' => fn ($q) => $q->withExists(['paymentAttempts as has_refund' => fn ($attempt) => $attempt->whereNotNull('refund_status')]),
        ])->withCount('orderItems');

        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('order_number', 'like', "%{$search}%")
                    ->orWhere('recipient_name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($q) use ($search) {
                        $q->withTrashed()->where(function ($q) use ($search) {
                            $q->where('name', 'like', "%{$search}%")
                                ->orWhere('email', 'like', "%{$search}%");
                        });
                    });
            });
        }

        foreach (['status', 'user_id'] as $field) {
            if ($request->filled($field)) {
                $query->where($field, $request->input($field));
            }
        }

        foreach (['payment_status', 'payment_method'] as $field) {
            if ($request->filled($field)) {
                $query->whereHas('payment', fn ($q) =>
                    $q->where($field, $request->input($field))
                );
            }
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $orders = $query
            ->orderBy($request->input('sort_by') ?? 'created_at', $request->input('sort_order') ?? 'desc')
            ->orderByDesc('id')
            ->paginate($request->integer('per_page', 10))
            ->withQueryString();

        return response()->json([
            'success' => true,
            'message' => 'Orders retrieved successfully',
            'data' => $orders,
        ], 200);
    }

    // 2. Display Order Details
    public function show($id)
    {
        $order = Order::with([
            'user' => fn ($q) => $q->withTrashed()->select('id', 'name', 'email', 'phone', 'deleted_at'),
            'address',
            'orderItems.product:id,name,sku,image',
            'payment',
        ])->find($id);

        if (!$order) {
            return $this->notFound();
        }
        if ($order->payment?->payment_method === Payment::METHOD_ONLINE_PAYMENT
            && $order->payment->paymentAttempts()->exists()) {
            $order->payment->load('paymentAttempts:id,payment_id,amount_minor,currency,refund_amount_minor,refund_currency,refund_status,stripe_refund_id');
        }

        return response()->json([
            'success' => true,
            'message' => 'Order retrieved successfully',
            'data' => $order,
        ], 200);
    }

    // 3. Update Order Status
    public function updateStatus(Request $request, $id)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(Order::STATUSES)],
        ]);

        $order = DB::transaction(function () use ($id, $data) {
            $order = Order::lockForUpdate()->find($id);

            if (!$order) {
                return null;
            }

            $newStatus = $data['status'];

            if ($order->status === $newStatus) {
                return $order;
            }

            if ((self::TRANSITIONS[$order->status] ?? null) !== $newStatus) {
                throw ValidationException::withMessages([
                    'status' => 'Invalid order status transition. Use the cancellation endpoint to cancel an order.',
                ]);
            }

            $payment = $order->payment()->lockForUpdate()->first();

            if (!$payment) {
                throw ValidationException::withMessages([
                    'status' => 'Order payment record is missing.',
                ]);
            }

            $isPaid = $payment->payment_status === Payment::STATUS_PAID;

            $validCashPayment = $payment->payment_method === Payment::METHOD_CASH_ON_DELIVERY
                && $payment->payment_status === Payment::STATUS_PENDING;

            if ($payment->payment_method === Payment::METHOD_ONLINE_PAYMENT
                && $payment->paymentAttempts()->exists()
                && $payment->paymentAttempts()->whereNotNull('refund_status')->exists()) {
                throw ValidationException::withMessages(['status' => 'Refund under review.']);
            }
            if (!$isPaid && !$validCashPayment) {
                throw ValidationException::withMessages([
                    'status' => 'Order payment is not eligible for processing.',
                ]);
            }

            if ($newStatus === Order::STATUS_DELIVERED && !$isPaid) {
                throw ValidationException::withMessages([
                    'status' => 'Payment must be confirmed before delivery.',
                ]);
            }

            $order->update([
                'status' => $newStatus,
                'delivered_at' => $newStatus === Order::STATUS_DELIVERED
                    ? now() : $order->delivered_at,
            ]);

            $this->notifyUser($order);

            return $order;
        });

        if (!$order) {
            return $this->notFound();
        }

        return response()->json([
            'success' => true,
            'message' => 'Order status updated successfully',
            'data' => $order->load('payment'),
        ], 200);
    }

    // 4. Cancel Order & Restore Stock
    public function cancel(Request $request, $id)
    {
        $data = $request->validate([
            'cancellation_reason' => 'required|string|max:2000',
        ]);

        $order = DB::transaction(function () use ($id, $data) {
            $order = Order::lockForUpdate()->find($id);

            if (!$order) {
                return null;
            }

            if ($order->status === Order::STATUS_CANCELLED) {
                return $order;
            }

            if (!in_array($order->status, [
                Order::STATUS_PENDING,
                Order::STATUS_CONFIRMED,
                Order::STATUS_PROCESSING,
            ], true)) {
                throw ValidationException::withMessages([
                    'status' => 'This order cannot be cancelled.',
                ]);
            }

            $payment = $order->payment()->lockForUpdate()->first();

            if ($payment && $payment->payment_status === Payment::STATUS_PAID) {
                throw ValidationException::withMessages([
                    'payment_status' => 'The payment must be refunded before cancellation.',
                ]);
            }

            if ($payment
                && $payment->payment_method === Payment::METHOD_ONLINE_PAYMENT
                && $payment->payment_status === Payment::STATUS_PENDING) {
                throw ValidationException::withMessages([
                    'payment_status' => 'Online payment must be resolved before cancellation.',
                ]);
            }

            $items = $order->orderItems()->orderBy('product_id')->get();

            // Restore reserved stock
            foreach ($items as $item) {
                $product = Product::lockForUpdate()->findOrFail($item->product_id);
                $product->increment('stock_quantity', $item->quantity);
            }

            $order->update([
                'status' => Order::STATUS_CANCELLED,
                'cancelled_at' => now(),
                'cancellation_reason' => $data['cancellation_reason'],
            ]);

            if ($payment && $payment->payment_status === Payment::STATUS_PENDING) {
                $payment->update([
                    'payment_status' => Payment::STATUS_CANCELLED,
                ]);
            }

            $this->notifyUser($order);

            return $order;
        });

        if (!$order) {
            return $this->notFound();
        }

        return response()->json([
            'success' => true,
            'message' => 'Order cancelled successfully',
            'data' => $order->load('payment'),
        ], 200);
    }

    // 5. Order Statistics
    public function statistics()
    {
        $counts = Order::selectRaw('status, COUNT(*) as total')
            ->groupBy('status')->pluck('total', 'status');

        $byStatus = [];

        foreach (Order::STATUSES as $status) {
            $byStatus[$status] = (int) $counts->get($status, 0);
        }

        $statistics = [
            'total_orders' => Order::count(),
            'by_status' => $byStatus,
            'today_orders' => Order::whereDate('created_at', today())->count(),
            'this_month_orders' => Order::whereYear('created_at', now()->year)
                ->whereMonth('created_at', now()->month)->count(),
            'total_customers' => Order::distinct()->count('user_id'),
            'total_products_sold' => (int) DB::table('order_items')
                ->join('orders', 'orders.id', '=', 'order_items.order_id')
                ->where('orders.status', Order::STATUS_DELIVERED)
                ->sum('order_items.quantity'),
            'received_amounts' => Payment::where('payment_status', Payment::STATUS_PAID)
                ->selectRaw('currency, COUNT(*) as payments_count, SUM(amount) as total_amount')
                ->groupBy('currency')->get(),
        ];

        return response()->json([
            'success' => true,
            'message' => 'Order statistics retrieved successfully',
            'data' => $statistics,
        ], 200);
    }

    private function notifyUser(Order $order): void
    {
        NotificationService::order($order, match ($order->status) {
            Order::STATUS_CONFIRMED => 'تم تأكيد الطلب',
            Order::STATUS_PROCESSING => 'جارٍ تجهيز الطلب',
            Order::STATUS_SHIPPED => 'تم شحن الطلب',
            Order::STATUS_DELIVERED => 'تم تسليم الطلب',
            Order::STATUS_CANCELLED => 'تم إلغاء الطلب',
            default => 'تم تحديث حالة الطلب',
        });
    }

    private function notFound()
    {
        return response()->json([
            'success' => false,
            'message' => 'Order not found',
            'data' => null,
        ], 404);
    }
}
