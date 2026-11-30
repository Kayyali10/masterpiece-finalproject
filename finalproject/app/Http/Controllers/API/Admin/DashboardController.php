<?php

namespace App\Http\Controllers\API\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\CreatureReport;
use App\Models\BiteReport;
use App\Models\Species;
use App\Models\SpeciesArticle;
use App\Models\Donation;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    // 1. General Dashboard Statistics
    public function index()
    {
        return response()->json([
            'success' => true,
            'message' => 'Dashboard statistics retrieved successfully',
            'data' => [
                'total_users' => User::count(),

                'deleted_users' => User::onlyTrashed()->count(),

                'total_creature_reports' => CreatureReport::count(),

                'total_bite_reports' => BiteReport::count(),

                'total_species' => Species::count(),

                'published_species' => Species::where(
                    'is_published',
                    true
                )->count(),

                'total_articles' => SpeciesArticle::count(),

                'total_donations' => Donation::count(),

                'total_products' => Product::count(),

                'total_orders' => Order::count(),
            ],
        ], 200);
    }

    // 2. User Statistics
    public function userStatistics()
    {
        return response()->json([
            'success' => true,
            'message' => 'User statistics retrieved successfully',
            'data' => [
                'total_users' => User::count(),

                'deleted_users' => User::onlyTrashed()->count(),

                'new_users_today' => User::whereDate(
                    'created_at',
                    today()
                )->count(),

                'new_users_this_month' => User::whereBetween(
                    'created_at',
                    [
                        now()->startOfMonth(),
                        now()->endOfMonth(),
                    ]
                )->count(),

                'verified_users' => User::whereNotNull(
                    'email_verified_at'
                )->count(),

                'unverified_users' => User::whereNull(
                    'email_verified_at'
                )->count(),

                'google_users' => User::whereNotNull(
                    'google_id'
                )->count(),

                'monthly_registrations' => $this->monthlyStatistics(
                    User::class
                ),
            ],
        ], 200);
    }

    // 3. Report Statistics
    public function reportStatistics()
    {
        return response()->json([
            'success' => true,
            'message' => 'Report statistics retrieved successfully',
            'data' => [
                'creature_reports' => [
                    'total' => CreatureReport::count(),

                    'total_creatures_reported' => CreatureReport::sum(
                        'quantity'
                    ),

                    'by_status' => CreatureReport::selectRaw(
                        'status, COUNT(*) as total'
                    )
                        ->groupBy('status')
                        ->get(),

                    'by_creature_type' => CreatureReport::selectRaw(
                        'creature_type, COUNT(*) as total'
                    )
                        ->groupBy('creature_type')
                        ->get(),

                    'monthly_reports' => $this->monthlyStatistics(
                        CreatureReport::class
                    ),
                ],

                'bite_reports' => [
                    'total' => BiteReport::count(),

                    'by_status' => BiteReport::selectRaw(
                        'status, COUNT(*) as total'
                    )
                        ->groupBy('status')
                        ->get(),

                    'by_creature_type' => BiteReport::selectRaw(
                        'creature_type, COUNT(*) as total'
                    )
                        ->groupBy('creature_type')
                        ->get(),

                    'received_medical_care' => BiteReport::where(
                        'received_medical_care',
                        true
                    )->count(),

                    'not_received_medical_care' => BiteReport::where(
                        'received_medical_care',
                        false
                    )->count(),

                    'monthly_reports' => $this->monthlyStatistics(
                        BiteReport::class
                    ),
                ],
            ],
        ], 200);
    }

    // 4. Species and Article Statistics
    public function speciesStatistics()
    {
        return response()->json([
            'success' => true,
            'message' => 'Species statistics retrieved successfully',
            'data' => [
                'total_species' => Species::count(),

                'published_species' => Species::where(
                    'is_published',
                    true
                )->count(),

                'unpublished_species' => Species::where(
                    'is_published',
                    false
                )->count(),

                'by_category' => Species::query()
                    ->join(
                        'species_categories',
                        'species.category_id',
                        '=',
                        'species_categories.id'
                    )
                    ->selectRaw(
                        'species_categories.name as category, COUNT(*) as total'
                    )
                    ->groupBy(
                        'species_categories.id',
                        'species_categories.name'
                    )
                    ->get(),

                'by_danger_level' => Species::selectRaw(
                    'danger_level, COUNT(*) as total'
                )
                    ->groupBy('danger_level')
                    ->get(),

                'total_articles' => SpeciesArticle::count(),

                'species_with_articles' => Species::has(
                    'article'
                )->count(),

                'species_without_articles' => Species::doesntHave(
                    'article'
                )->count(),
            ],
        ], 200);
    }

    // 5. Donation Statistics
    public function donationStatistics()
    {
        return response()->json([
            'success' => true,
            'message' => 'Donation statistics retrieved successfully',
            'data' => [
                'total_donations' => Donation::count(),

                'by_payment_status' => Donation::selectRaw(
                    'payment_status, COUNT(*) as total'
                )
                    ->groupBy('payment_status')
                    ->get(),

                'by_payment_method' => Donation::selectRaw(
                    'payment_method, COUNT(*) as total'
                )
                    ->groupBy('payment_method')
                    ->get(),

                'amounts_by_currency_and_status' => Donation::selectRaw(
                    'currency, payment_status, SUM(amount) as total_amount'
                )
                    ->groupBy('currency', 'payment_status')
                    ->get(),

                'monthly_donations' => $this->monthlyStatistics(
                    Donation::class
                ),
            ],
        ], 200);
    }

    // 6. Recent Activities
    public function recentActivities()
    {
        return response()->json([
            'success' => true,
            'message' => 'Recent activities retrieved successfully',
            'data' => [
                'latest_users' => User::latest()
                    ->limit(5)
                    ->get([
                        'id',
                        'name',
                        'created_at',
                    ]),

                'latest_creature_reports' => CreatureReport::with(
                    'user:id,name'
                )
                    ->latest()
                    ->limit(5)
                    ->get([
                        'id',
                        'user_id',
                        'creature_type',
                        'governorate',
                        'status',
                        'created_at',
                    ]),

                'latest_bite_reports' => BiteReport::with(
                    'user:id,name'
                )
                    ->latest()
                    ->limit(5)
                    ->get([
                        'id',
                        'user_id',
                        'creature_type',
                        'status',
                        'created_at',
                    ]),

                'latest_donations' => Donation::with(
                    'user:id,name'
                )
                    ->latest()
                    ->limit(5)
                    ->get([
                        'id',
                        'user_id',
                        'amount',
                        'currency',
                        'payment_status',
                        'created_at',
                    ]),

                'latest_orders' => Order::with([
                    'user' => fn($q) => $q->withTrashed()->select('id', 'name'),
                    'payment:id,order_id,payment_method,payment_status',
                ])->select([
                            'id',
                            'user_id',
                            'order_number',
                            'total_amount',
                            'status',
                            'created_at',
                        ])->latest('created_at')->orderByDesc('id')->limit(5)->get(),
            ],
        ], 200);
    }

    // Helper Method: Monthly Statistics
    private function monthlyStatistics(string $model): array
    {
        $statistics = [];

        for ($month = 5; $month >= 0; $month--) {
            $date = now()
                ->startOfMonth()
                ->subMonths($month);

            $statistics[] = [
                'month' => $date->format('M'),
                'year' => $date->year,

                'total' => $model::whereBetween(
                    'created_at',
                    [
                        $date->copy()->startOfMonth(),
                        $date->copy()->endOfMonth(),
                    ]
                )->count(),
            ];
        }

        return $statistics;
    }



    // E-Commerce Statistics
    public function ecommerceStatistics()
    {
        $productCounts = Product::query();
        $orderCounts = Order::selectRaw('status, COUNT(*) as total')
            ->groupBy('status')->pluck('total', 'status');

        $byStatus = [];
        foreach (Order::STATUSES as $status) {
            $byStatus[$status] = (int) $orderCounts->get($status, 0);
        }

        $monthlyOrders = [];
        $monthlyRevenue = [];

        for ($i = 5; $i >= 0; $i--) {
            $date = now()->startOfMonth()->subMonths($i);
            $start = $date->copy();
            $end = $date->copy()->addMonth();

            $monthlyOrders[] = [
                'month' => $date->format('M'),
                'year' => $date->year,
                'total' => Order::where('created_at', '>=', $start)
                    ->where('created_at', '<', $end)->count(),
            ];

            $monthlyRevenue[] = [
                'month' => $date->format('M'),
                'year' => $date->year,
                'total_amount' => Payment::where('payment_status', Payment::STATUS_PAID)
                    ->where('currency', 'JOD')
                    ->where('paid_at', '>=', $start)
                    ->where('paid_at', '<', $end)->sum('amount'),
            ];
        }

        $data = [
            // Main Statistics Cards
            'total_products' => Product::count(),
            'total_orders' => Order::count(),
            'pending_orders' => $byStatus[Order::STATUS_PENDING],
            'delivered_orders' => $byStatus[Order::STATUS_DELIVERED],
            'low_stock_products' => (clone $productCounts)
                ->whereColumn('stock_quantity', '<=', 'low_stock_threshold')->count(),
            'total_revenue' => Payment::where('payment_status', Payment::STATUS_PAID)
                ->where('currency', 'JOD')->sum('amount'),
            'currency' => 'JOD',

            // Charts
            'orders_by_status' => $byStatus,
            'monthly_orders' => $monthlyOrders,
            'monthly_revenue' => $monthlyRevenue,

            'products_by_category' => ProductCategory::select('id', 'name')
                ->withCount('products')->orderByDesc('products_count')->get(),

            'stock_statistics' => [
                'in_stock' => (clone $productCounts)
                    ->whereColumn('stock_quantity', '>', 'low_stock_threshold')->count(),
                'low_stock' => (clone $productCounts)->where('stock_quantity', '>', 0)
                    ->whereColumn('stock_quantity', '<=', 'low_stock_threshold')->count(),
                'out_of_stock' => (clone $productCounts)->where('stock_quantity', 0)->count(),
            ],

            'top_selling_products' => DB::table('order_items')
                ->join('orders', 'orders.id', '=', 'order_items.order_id')
                ->join('products', 'products.id', '=', 'order_items.product_id')
                ->where('orders.status', Order::STATUS_DELIVERED)
                ->selectRaw('products.id, products.name, SUM(order_items.quantity) as total_sold')
                ->groupBy('products.id', 'products.name')
                ->orderByDesc('total_sold')->orderBy('products.id')->limit(5)->get(),
        ];

        return response()->json([
            'success' => true,
            'message' => 'E-commerce statistics retrieved successfully',
            'data' => $data,
        ], 200);
    }

}
