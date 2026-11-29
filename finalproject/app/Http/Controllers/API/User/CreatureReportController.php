<?php

namespace App\Http\Controllers\API\User;

use App\Http\Controllers\Controller;
use App\Models\CreatureReport;
use App\Models\Notification;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class CreatureReportController extends Controller
{
    private const STATUSES = [
        'pending',
        'under_review',
        'confirmed',
        'rejected',
        'resolved',
    ];


    // 1. Display Authenticated User Reports
    public function index(Request $request)
    {
        $request->validate([
            'search' => 'nullable|string|max:255',

            'status' => [
                'nullable',
                Rule::in(self::STATUSES),
            ],

            'creature_type' => 'nullable|string|max:150',

            'governorate' => 'nullable|string|max:100',

            'from_date' => 'nullable|date_format:Y-m-d',

            'to_date' => [
                'nullable',
                'date_format:Y-m-d',
                Rule::when(
                    $request->filled('from_date'),
                    ['after_or_equal:from_date']
                ),
            ],

            'sort_by' => [
                'nullable',
                Rule::in([
                    'id',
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


        // Only Authenticated User Reports
        $query = CreatureReport::query()
            ->where(
                'user_id',
                $request->user()->id
            );


        // Search
        if ($request->filled('search')) {

            $search = $request->search;

            $query->where(function ($q) use ($search) {

                $q->where(
                    'creature_type',
                    'like',
                    "%{$search}%"
                )
                ->orWhere(
                    'governorate',
                    'like',
                    "%{$search}%"
                )
                ->orWhere(
                    'area',
                    'like',
                    "%{$search}%"
                )
                ->orWhere(
                    'landmark',
                    'like',
                    "%{$search}%"
                )
                ->orWhere(
                    'description',
                    'like',
                    "%{$search}%"
                );

            });

        }


        // Status Filter
        if ($request->filled('status')) {

            $query->where(
                'status',
                $request->status
            );

        }


        // Creature Type Filter
        if ($request->filled('creature_type')) {

            $query->where(
                'creature_type',
                $request->creature_type
            );

        }


        // Governorate Filter
        if ($request->filled('governorate')) {

            $query->where(
                'governorate',
                $request->governorate
            );

        }


        // Start Date Filter
        if ($request->filled('from_date')) {

            $query->whereDate(
                'created_at',
                '>=',
                $request->from_date
            );

        }


        // End Date Filter
        if ($request->filled('to_date')) {

            $query->whereDate(
                'created_at',
                '<=',
                $request->to_date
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
        $reports = $query
            ->paginate(
                $request->integer('per_page', 10)
            )
            ->withQueryString();


        return response()->json([
            'success' => true,

            'message' => 'Creature reports retrieved successfully',

            'data' => $reports,

        ], 200);
    }




    // 2. Display Specific User Report
    public function show(Request $request, $id)
    {
        $report = CreatureReport::query()
            ->where(
                'user_id',
                $request->user()->id
            )
            ->where('id', $id)
            ->first();


        if (!$report) {

            return response()->json([
                'success' => false,

                'message' => 'Creature report not found',

                'data' => null,

            ], 404);

        }


        return response()->json([
            'success' => true,

            'message' => 'Creature report retrieved successfully',

            'data' => $report,

        ], 200);
    }




    // 3. Submit New Creature Report
    public function store(Request $request)
    {
        $validated = $request->validate([
            'creature_type' => 'required|string|max:150',

            'governorate' => 'required|string|max:100',

            'area' => 'required|string|max:150',

            'landmark' => 'nullable|string|max:255',

            'description' => 'required|string|max:10000',

            'quantity' => 'nullable|integer|min:1|max:10000',

            'image' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:5120',
            ],
        ]);


        $user = $request->user();

        $imagePath = null;


        try {

            // Upload Image
            if ($request->hasFile('image')) {

                $imagePath = $request
                    ->file('image')
                    ->store(
                        'creature-reports',
                        'public'
                    );

                if (!$imagePath) {

                    throw new \RuntimeException(
                        'Unable to store report image.'
                    );

                }

            }


            // Create Report & Notifications
            $report = DB::transaction(function () use (
                $validated,
                $user,
                $imagePath
            ) {

                // Create Creature Report
                $report = CreatureReport::create([

                    'user_id' => $user->id,

                    'creature_type' =>
                        $validated['creature_type'],

                    'governorate' =>
                        $validated['governorate'],

                    'area' =>
                        $validated['area'],

                    'landmark' =>
                        $validated['landmark'] ?? null,

                    'description' =>
                        $validated['description'],

                    'quantity' =>
                        $validated['quantity'] ?? null,

                    'image' => $imagePath,

                    'status' => 'pending',

                ]);


                // Notify All Administrators
                NotificationService::sendToAllAdmins(

                    'New Creature Report',

                    "A new creature report #{$report->id} "
                    . "has been submitted by {$user->name}.",

                    Notification::TYPE_CREATURE_REPORT

                );


                return $report;

            });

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

                'message' => 'Unable to submit creature report',

                'data' => null,

            ], 500);

        }


        return response()->json([
            'success' => true,

            'message' => 'Creature report submitted successfully',

            'data' => $report,

        ], 201);
    }




    // 4. Authenticated User Report Statistics
    public function statistics(Request $request)
    {
        $query = CreatureReport::query()
            ->where(
                'user_id',
                $request->user()->id
            );


        // Total Reports
        $totalReports = (clone $query)->count();


        // Reports Grouped By Status
        $statusCounts = (clone $query)
            ->selectRaw(
                'status, COUNT(*) as total'
            )
            ->groupBy('status')
            ->pluck('total', 'status');


        $byStatus = [];

        foreach (self::STATUSES as $status) {

            $byStatus[$status] = (int) $statusCounts
                ->get($status, 0);

        }


        // Reports Grouped By Creature Type
        $byCreatureType = (clone $query)
            ->selectRaw(
                'creature_type, COUNT(*) as total'
            )
            ->groupBy('creature_type')
            ->orderByDesc('total')
            ->get();


        // Reports Submitted This Month
        $thisMonthReports = (clone $query)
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

            'message' => 'Creature report statistics retrieved successfully',

            'data' => [

                'total_reports' => $totalReports,

                'by_status' => $byStatus,

                'by_creature_type' => $byCreatureType,

                'this_month_reports' => $thisMonthReports,

            ],

        ], 200);
    }
}
