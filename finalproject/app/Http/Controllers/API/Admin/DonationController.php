<?php

namespace App\Http\Controllers\API\Admin;

use App\Http\Controllers\Controller;
use App\Models\Donation;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;


class DonationController extends Controller
{
    // 1. Display All Donations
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

            'user_id' => 'nullable|integer|exists:users,id',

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
                Rule::in(['asc', 'desc']),
            ],

            'per_page' => 'nullable|integer|min:1|max:100',
        ]);

        $query = Donation::query()
           ->with([
    'user' => function ($query) {
        $query->withTrashed()
            ->select(
                'id',
                'name',
                'email',
                'phone',
                'deleted_at'
            );
    },
]);

        // Search
        if ($request->filled('search')) {

            $search = $request->search;

            $query->where(function ($q) use ($search) {

                $q->where(
                    'transaction_reference',
                    'like',
                    "%{$search}%"
                )
                ->orWhereHas('user', function ($q) use ($search) {

                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            });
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

        // User Filter
        if ($request->filled('user_id')) {
            $query->where(
                'user_id',
                $request->user_id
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

        // Date Range Filter
        if ($request->filled('date_from')) {
            $query->whereDate(
                'created_at',
                '>=',
                $request->date_from
            );
        }

        if ($request->filled('date_to')) {
            $query->whereDate(
                'created_at',
                '<=',
                $request->date_to
            );
        }

        // Sorting
        $sortBy = $request->input(
            'sort_by',
            'created_at'
        ) ?? 'created_at';

        $sortOrder = $request->input(
            'sort_order',
            'desc'
        ) ?? 'desc';

        $query->orderBy($sortBy, $sortOrder);

        if ($sortBy !== 'id') {
            $query->orderByDesc('id');
        }

        // Pagination
        $donations = $query
            ->paginate($request->integer('per_page', 10))
            ->withQueryString();

        return response()->json([
            'success' => true,
            'message' => 'Donations retrieved successfully',
            'data' => $donations,
        ], 200);
    }

    // 2. Display a Specific Donation
    public function show($id)
    {
        $donation = Donation::with(
            'user:id,name,email,phone,deleted_at'
        )->findOrFail($id);

        return response()->json([
            'success' => true,
            'message' => 'Donation retrieved successfully',
            'data' => $donation,
        ], 200);
    }

    // 3. Donation Statistics
    public function statistics()
    {
        $statusCounts = Donation::query()
            ->selectRaw('payment_status, COUNT(*) as total')
            ->groupBy('payment_status')
            ->pluck('total', 'payment_status');

        $byStatus = [];

        foreach (Donation::STATUSES as $status) {
            $byStatus[$status] = (int) $statusCounts->get(
                $status,
                0
            );
        }

        $totalDonations = Donation::count();

        $paidDonations = Donation::where(
            'payment_status',
            Donation::STATUS_PAID
        )->count();

        $totalDonors = Donation::where(
            'payment_status',
            Donation::STATUS_PAID
        )->distinct()->count('user_id');

        // Received Amounts Grouped by Currency
        $receivedAmounts = Donation::query()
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
            ->get();

        // Refunded Amounts Grouped by Currency
        $refundedAmounts = Donation::query()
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
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Donation statistics retrieved successfully',

            'data' => [
                'total_donations' => $totalDonations,

                'total_donors' => $totalDonors,

                'by_status' => $byStatus,

                'received_amounts' => $receivedAmounts,

                'refunded_amounts' => $refundedAmounts,

                'success_rate' => $totalDonations > 0
                    ? round(
                        ($paidDonations / $totalDonations) * 100,
                        2
                    )
                    : 0,
            ],
        ], 200);
    }

    // 4. Monthly Donation Statistics
    public function monthlyStatistics(Request $request)
    {
        $request->validate([
            'year' => 'nullable|integer|min:2000|max:2100',

            'currency' => 'nullable|string|max:10',
        ]);

        $year = $request->integer(
            'year',
            now()->year
        );

        $currency = $request->input(
            'currency',
            'JOD'
        ) ?? 'JOD';

        $monthlyData = Donation::query()
            ->where('payment_status', Donation::STATUS_PAID)
            ->where('currency', $currency)
            ->whereYear('created_at', $year)
            ->selectRaw('
                MONTH(created_at) as month,
                COUNT(*) as donations_count,
                SUM(amount) as total_amount
            ')
            ->groupByRaw('MONTH(created_at)')
            ->get()
            ->keyBy('month');

        $months = [];

        for ($month = 1; $month <= 12; $month++) {

            $record = $monthlyData->get($month);

            $months[] = [
                'month' => $month,

                'month_name' => now()
                    ->setDate($year, $month, 1)
                    ->format('F'),

                'donations_count' => (int) (
                    $record?->donations_count ?? 0
                ),

                'total_amount' => (string) (
                    $record?->total_amount ?? '0.00'
                ),
            ];
        }

        return response()->json([
            'success' => true,
            'message' => 'Monthly donation statistics retrieved successfully',

            'data' => [
                'year' => $year,
                'currency' => $currency,
                'months' => $months,
            ],
        ], 200);
    }

    // 5. Payment Methods Statistics
    public function paymentMethods()
    {
        $methods = Donation::query()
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
