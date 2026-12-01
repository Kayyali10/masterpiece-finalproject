<?php

namespace App\Http\Controllers\API\User;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    private function paymentsQuery($userId)
    {
        return Payment::query()
            ->whereHas('order', fn ($query) => $query->where('user_id', $userId))
            ->with('order:id,order_number,total_amount,status,created_at');
    }

    public function index(Request $request)
    {
        $validated = $request->validate([
            'payment_status' => 'nullable|in:' . implode(',', Payment::STATUSES),
            'page' => 'nullable|integer|min:1',
            'per_page' => 'nullable|integer|min:1|max:50',
        ]);

        $payments = $this->paymentsQuery($request->user()->id)
            ->select('id', 'order_id', 'amount', 'currency', 'payment_method', 'payment_status', 'paid_at', 'created_at')
            ->when($validated['payment_status'] ?? null, fn ($query, $status) =>
                $query->where('payment_status', $status))
            ->latest()
            ->orderByDesc('id')
            ->paginate($validated['per_page'] ?? 10)
            ->withQueryString();

        return response()->json([
            'success' => true,
            'message' => 'Payments retrieved successfully',
            'data' => $payments,
        ], 200);
    }

    public function show(Request $request, $id)
    {
        $payment = $this->paymentsQuery($request->user()->id)->find($id);

        if (!$payment) {
            return response()->json([
                'success' => false,
                'message' => 'Payment not found',
                'data' => null,
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Payment retrieved successfully',
            'data' => $payment,
        ], 200);
    }

    public function paymentMethods()
    {
        return response()->json([
            'success' => true,
            'message' => 'Payment methods retrieved successfully',
            'data' => [
                [
                    'value' => Payment::METHOD_CASH_ON_DELIVERY,
                    'label' => 'Cash on Delivery',
                    'description' => 'Pay when your order is delivered.',
                ],
            ],
        ], 200);
    }
}
