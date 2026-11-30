<?php

namespace App\Http\Controllers\API\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Order;
use App\Models\Notification;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PaymentController extends Controller
{
    // 1. Display Payments
    public function index(Request $request)
    {
        $request->validate([
            'search' => 'nullable|string|max:255',
            'payment_status' => ['nullable', Rule::in(Payment::STATUSES)],
            'payment_method' => ['nullable', Rule::in(Payment::METHODS)],
            'currency' => 'nullable|string|max:10',
            'order_id' => 'nullable|integer|exists:orders,id',
            'date_from' => 'nullable|date_format:Y-m-d',
            'date_to' => [
                'nullable', 'date_format:Y-m-d',
                Rule::when($request->filled('date_from'), ['after_or_equal:date_from']),
            ],
            'sort_by' => 'nullable|in:id,amount,paid_at,created_at,updated_at',
            'sort_order' => 'nullable|in:asc,desc',
            'page' => 'nullable|integer|min:1',
            'per_page' => 'nullable|integer|min:1|max:100',
        ]);

        $query = Payment::with([
            'order:id,user_id,order_number,recipient_name,total_amount,status',
            'order.user' => fn ($q) => $q->withTrashed()->select('id', 'name', 'email', 'deleted_at'),
        ]);

        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('transaction_reference', 'like', "%{$search}%")
                    ->orWhereHas('order', function ($q) use ($search) {
                        $q->where('order_number', 'like', "%{$search}%")
                            ->orWhere('recipient_name', 'like', "%{$search}%")
                            ->orWhereHas('user', function ($q) use ($search) {
                                $q->withTrashed()->where(function ($q) use ($search) {
                                    $q->where('name', 'like', "%{$search}%")
                                        ->orWhere('email', 'like', "%{$search}%");
                                });
                            });
                    });
            });
        }

        foreach (['payment_status', 'payment_method', 'currency', 'order_id'] as $field) {
            if ($request->filled($field)) {
                $query->where($field, $request->input($field));
            }
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $payments = $query
            ->orderBy($request->input('sort_by') ?? 'created_at', $request->input('sort_order') ?? 'desc')
            ->orderByDesc('id')
            ->paginate($request->integer('per_page', 10))
            ->withQueryString();

        return response()->json([
            'success' => true,
            'message' => 'Payments retrieved successfully',
            'data' => $payments,
        ], 200);
    }

    // 2. Display Payment Details
    public function show($id)
    {
        $payment = Payment::with([
            'order.orderItems',
            'order.user' => fn ($q) => $q->withTrashed()->select('id', 'name', 'email', 'phone', 'deleted_at'),
        ])->find($id);

        if (!$payment) {
            return $this->notFound();
        }

        return response()->json([
            'success' => true,
            'message' => 'Payment retrieved successfully',
            'data' => $payment,
        ], 200);
    }

    // 3. Confirm Cash On Delivery Payment
    public function confirmPayment($id)
    {
        $payment = Payment::find($id);

        if (!$payment) {
            return $this->notFound();
        }

        $payment = DB::transaction(function () use ($payment) {
            $order = Order::lockForUpdate()->findOrFail($payment->order_id);
            $payment = Payment::lockForUpdate()->findOrFail($payment->id);

            if ($payment->payment_method !== Payment::METHOD_CASH_ON_DELIVERY) {
                throw ValidationException::withMessages([
                    'payment_method' => 'Only cash on delivery payments can be confirmed manually.',
                ]);
            }

            if ($payment->payment_status === Payment::STATUS_PAID) {
                return $payment;
            }

            if ($payment->payment_status !== Payment::STATUS_PENDING) {
                throw ValidationException::withMessages([
                    'payment_status' => 'Only pending payments can be confirmed.',
                ]);
            }

            if ($order->status !== Order::STATUS_SHIPPED) {
                throw ValidationException::withMessages([
                    'order_status' => 'Payment can only be confirmed for shipped orders.',
                ]);
            }

            if ($payment->amount !== $order->total_amount) {
                throw ValidationException::withMessages([
                    'amount' => 'Payment amount does not match the order total.',
                ]);
            }

            $payment->update([
                'payment_status' => Payment::STATUS_PAID,
                'paid_at' => now(),
            ]);

            NotificationService::sendToUser(
                $order->user_id,
                'Payment Confirmed',
                "Payment for your order #{$order->order_number} has been confirmed.",
                Notification::TYPE_SYSTEM
            );

            return $payment;
        });

        return response()->json([
            'success' => true,
            'message' => 'Payment confirmed successfully',
            'data' => $payment->load('order'),
        ], 200);
    }

    // 4. Payment Statistics
    public function statistics(Request $request)
    {
        $request->validate([
            'currency' => 'nullable|string|max:10',
        ]);

        $currency = strtoupper($request->input('currency') ?? 'JOD');
        $query = Payment::where('currency', $currency);

        $statistics = [
            'currency' => $currency,
            'total_payments' => (clone $query)->count(),
            'paid_payments' => (clone $query)->where('payment_status', Payment::STATUS_PAID)->count(),
            'pending_payments' => (clone $query)->where('payment_status', Payment::STATUS_PENDING)->count(),
            'failed_payments' => (clone $query)->where('payment_status', Payment::STATUS_FAILED)->count(),
            'total_revenue' => (clone $query)->where('payment_status', Payment::STATUS_PAID)->sum('amount'),
            'refunded_amount' => (clone $query)->where('payment_status', Payment::STATUS_REFUNDED)->sum('amount'),
        ];

        return response()->json([
            'success' => true,
            'message' => 'Payment statistics retrieved successfully',
            'data' => $statistics,
        ], 200);
    }

    // 5. Monthly Payment Statistics
    public function monthlyStatistics(Request $request)
    {
        $request->validate([
            'year' => 'nullable|integer|min:2000|max:2100',
            'currency' => 'nullable|string|max:10',
        ]);

        $year = $request->integer('year', now()->year);
        $currency = strtoupper($request->input('currency') ?? 'JOD');

        $payments = Payment::where('payment_status', Payment::STATUS_PAID)
            ->where('currency', $currency)
            ->whereYear('paid_at', $year)
            ->selectRaw('MONTH(paid_at) as month, COUNT(*) as total_payments, SUM(amount) as total_amount')
            ->groupByRaw('MONTH(paid_at)')
            ->get()
            ->keyBy('month');

        $months = [];

        for ($month = 1; $month <= 12; $month++) {
            $payment = $payments->get($month);

            $months[] = [
                'month' => $month,
                'month_name' => now()->setDate($year, $month, 1)->format('M'),
                'total_payments' => (int) ($payment->total_payments ?? 0),
                'total_amount' => (string) ($payment->total_amount ?? '0.00'),
            ];
        }

        return response()->json([
            'success' => true,
            'message' => 'Monthly payment statistics retrieved successfully',
            'data' => [
                'year' => $year,
                'currency' => $currency,
                'months' => $months,
            ],
        ], 200);
    }

    private function notFound()
    {
        return response()->json([
            'success' => false,
            'message' => 'Payment not found',
            'data' => null,
        ], 404);
    }
}
