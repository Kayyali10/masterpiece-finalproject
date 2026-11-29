<?php

namespace App\Http\Controllers\API\User;

use App\Http\Controllers\Controller;
use App\Models\Donation;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DonationController extends Controller
{
    // 1. Display Authenticated User Donations
    public function index(Request $request)
    {
        $request->validate([
            'search' => 'nullable|string|max:255',

            'payment_status' => [
                'nullable',
                Rule::in(Donation::STATUSES),
            ],

            'payment_method' => 'nullable|string|max:50',

            'currency' => 'nullable|string|max:10',

            'min_amount' => 'nullable|numeric|min:0',

            'max_amount' => [
                'nullable',
                'numeric',
                'min:0',
                Rule::when(
                    $request->filled('min_amount'),
                    ['gte:min_amount']
                ),
            ],

            'date_from' => 'nullable|date_format:Y-m-d',

            'date_to' => [
                'nullable',
                'date_format:Y-m-d',
                Rule::when(
                    $request->filled('date_from'),
                    ['after_or_equal:date_from']
                ),
            ],

            'sort_by' => [
                'nullable',
                Rule::in([
                    'id',
                    'amount',
                    'created_at',
                    'updated_at',
                ]),
            ],

            'sort_order' => [
                'nullable',
                Rule::in([
                    'asc',
                    'desc',
                ]),
            ],

            'page' => 'nullable|integer|min:1',

            'per_page' => 'nullable|integer|min:1|max:100',
        ]);


        // Only Authenticated User Donations
        $query = Donation::query()
            ->where(
                'user_id',
                $request->user()->id
            );


        // Search
        if ($request->filled('search')) {

            $search = $request->search;

            $query->where(
                'transaction_reference',
                'like',
                "%{$search}%"
            );

        }


        // Payment Status Filter
        if ($request->filled('payment_status')) {

            $query->where(
                'payment_status',
                $request->payment_status
            );

        }


        // Payment Method Filter
        if ($request->filled('payment_method')) {

            $query->where(
                'payment_method',
                $request->payment_method
            );

        }


        // Currency Filter
        if ($request->filled('currency')) {

            $query->where(
                'currency',
                $request->currency
            );

        }


        // Minimum Amount Filter
        if ($request->filled('min_amount')) {

            $query->where(
                'amount',
                '>=',
                $request->min_amount
            );

        }


        // Maximum Amount Filter
        if ($request->filled('max_amount')) {

            $query->where(
                'amount',
                '<=',
                $request->max_amount
            );

        }


        // Start Date Filter
        if ($request->filled('date_from')) {

            $query->whereDate(
                'created_at',
                '>=',
                $request->date_from
            );

        }


        // End Date Filter
        if ($request->filled('date_to')) {

            $query->whereDate(
                'created_at',
                '<=',
                $request->date_to
            );

        }


        // Sorting
        $sortBy = $request->input('sort_by')
            ?? 'created_at';

        $sortOrder = $request->input('sort_order')
            ?? 'desc';

        $query->orderBy(
            $sortBy,
            $sortOrder
        );

        if ($sortBy !== 'id') {

            $query->orderByDesc('id');

        }


        // Pagination
        $donations = $query
            ->paginate(
                $request->integer('per_page', 10)
            )
            ->withQueryString();


        return response()->json([
            'success' => true,

            'message' => 'Donations retrieved successfully',

            'data' => $donations,

        ], 200);
    }




    // 2. Display Specific User Donation
    public function show(Request $request, $id)
    {
        $donation = Donation::query()
            ->where(
                'user_id',
                $request->user()->id
            )
            ->where('id', $id)
            ->first();


        if (!$donation) {

            return response()->json([
                'success' => false,

                'message' => 'Donation not found',

                'data' => null,

            ], 404);

        }


        return response()->json([
            'success' => true,

            'message' => 'Donation retrieved successfully',

            'data' => $donation,

        ], 200);
    }




    // 3. Authenticated User Donation Statistics
    public function statistics(Request $request)
    {
        $query = Donation::query()
            ->where(
                'user_id',
                $request->user()->id
            );


        // Total Donation Transactions
        $totalDonations = (clone $query)->count();


        // Donations Grouped By Status
        $statusCounts = (clone $query)
            ->selectRaw(
                'payment_status, COUNT(*) as total'
            )
            ->groupBy('payment_status')
            ->pluck(
                'total',
                'payment_status'
            );


        $byStatus = [];

        foreach (Donation::STATUSES as $status) {

            $byStatus[$status] = (int) $statusCounts
                ->get($status, 0);

        }


        // Successful Donations
        $paidDonations = (clone $query)
            ->where(
                'payment_status',
                Donation::STATUS_PAID
            )
            ->count();


        // Paid Amounts Grouped By Currency
        $donatedAmounts = (clone $query)
            ->where(
                'payment_status',
                Donation::STATUS_PAID
            )
            ->selectRaw('
                currency,
                COUNT(*) as donations_count,
                SUM(amount) as total_amount,
                ROUND(AVG(amount), 2) as average_amount,
                MAX(amount) as highest_amount
            ')
            ->groupBy('currency')
            ->orderBy('currency')
            ->get();


        // Refunded Amounts Grouped By Currency
        $refundedAmounts = (clone $query)
            ->where(
                'payment_status',
                Donation::STATUS_REFUNDED
            )
            ->selectRaw('
                currency,
                COUNT(*) as donations_count,
                SUM(amount) as total_amount
            ')
            ->groupBy('currency')
            ->orderBy('currency')
            ->get();


        // Paid Donations This Month
        $thisMonthDonations = (clone $query)
            ->where(
                'payment_status',
                Donation::STATUS_PAID
            )
            ->whereYear(
                'created_at',
                now()->year
            )
            ->whereMonth(
                'created_at',
                now()->month
            )
            ->count();


        return response()->json([
            'success' => true,

            'message' => 'Donation statistics retrieved successfully',

            'data' => [

                'total_donations' => $totalDonations,

                'successful_donations' => $paidDonations,

                'by_status' => $byStatus,

                'donated_amounts' => $donatedAmounts,

                'refunded_amounts' => $refundedAmounts,

                'this_month_donations' => $thisMonthDonations,

            ],

        ], 200);
    }




    // 4. Display User Payment Methods History
    public function paymentMethods(Request $request)
    {
        $methods = Donation::query()
            ->where(
                'user_id',
                $request->user()->id
            )
            ->selectRaw('
                payment_method,
                currency,
                payment_status,
                COUNT(*) as donations_count,
                SUM(amount) as total_amount
            ')
            ->groupBy(
                'payment_method',
                'currency',
                'payment_status'
            )
            ->orderBy('payment_method')
            ->orderBy('currency')
            ->orderBy('payment_status')
            ->get();


        return response()->json([
            'success' => true,

            'message' => 'Payment methods retrieved successfully',

            'data' => $methods,

        ], 200);
    }
}
