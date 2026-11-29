<?php

namespace App\Http\Controllers\API\User;

use App\Http\Controllers\Controller;
use App\Models\BiteReport;
use App\Models\Notification;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class BiteReportController extends Controller
{
    private const STATUSES = [
        'pending',
        'under_review',
        'reviewed',
        'closed',
    ];


    // 1. Display Authenticated User Bite Reports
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

            'received_medical_care' => 'nullable|boolean',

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
                    'incident_date',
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
        $query = BiteReport::query()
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
                )
                ->orWhere(
                    'symptoms',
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


        // Medical Care Filter
        if ($request->filled('received_medical_care')) {

            $query->where(
                'received_medical_care',
                $request->boolean('received_medical_care')
            );

        }


        // Incident Start Date Filter
        if ($request->filled('from_date')) {

            $query->whereDate(
                'incident_date',
                '>=',
                $request->from_date
            );

        }


        // Incident End Date Filter
        if ($request->filled('to_date')) {

            $query->whereDate(
                'incident_date',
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

            'message' => 'Bite reports retrieved successfully',

            'data' => $reports,

        ], 200);
    }




    // 2. Display Specific User Bite Report
    public function show(Request $request, $id)
    {
        $biteReport = BiteReport::query()
            ->where(
                'user_id',
                $request->user()->id
            )
            ->where('id', $id)
            ->first();


        if (!$biteReport) {

            return response()->json([
                'success' => false,

                'message' => 'Bite report not found',

                'data' => null,

            ], 404);

        }


        return response()->json([
            'success' => true,

            'message' => 'Bite report retrieved successfully',

            'data' => $biteReport,

        ], 200);
    }




    // 3. Submit New Bite Report
    public function store(Request $request)
    {
        $validated = $request->validate([
            'creature_type' => 'required|string|max:150',

            'incident_date' => 'required|date|before_or_equal:now',

            'governorate' => 'required|string|max:100',

            'area' => 'required|string|max:150',

            'landmark' => 'nullable|string|max:255',

            'description' => 'required|string|max:10000',

            'symptoms' => 'nullable|string|max:10000',

            'received_medical_care' => 'nullable|boolean',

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
                        'bite-reports',
                        'public'
                    );

                if (!$imagePath) {

                    throw new \RuntimeException(
                        'Unable to store bite report image.'
                    );

                }

            }


            // Create Bite Report & Notifications
            $biteReport = DB::transaction(function () use (
                $validated,
                $user,
                $imagePath
            ) {

                $biteReport = BiteReport::create([

                    'user_id' => $user->id,

                    'creature_type' =>
                        $validated['creature_type'],

                    'incident_date' =>
                        $validated['incident_date'],

                    'governorate' =>
                        $validated['governorate'],

                    'area' =>
                        $validated['area'],

                    'landmark' =>
                        $validated['landmark'] ?? null,

                    'description' =>
                        $validated['description'],

                    'symptoms' =>
                        $validated['symptoms'] ?? null,

                    'received_medical_care' =>
                        $validated['received_medical_care'] ?? null,

                    'image' => $imagePath,

                    'status' => 'pending',

                ]);


                // Notify All Administrators
                NotificationService::sendToAllAdmins(

                    'New Bite Report',

                    "A new bite report #{$biteReport->id} "
                    . "has been submitted by {$user->name}.",

                    Notification::TYPE_BITE_REPORT

                );


                return $biteReport;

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

                'message' => 'Unable to submit bite report',

                'data' => null,

            ], 500);

        }


        return response()->json([
            'success' => true,

            'message' => 'Bite report submitted successfully',

            'data' => $biteReport,

        ], 201);
    }




    // 4. Authenticated User Bite Report Statistics
    public function statistics(Request $request)
    {
        $query = BiteReport::query()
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


        // Received Medical Care
        $receivedMedicalCare = (clone $query)
            ->where(
                'received_medical_care',
                true
            )
            ->count();


        // Did Not Receive Medical Care
        $notReceivedMedicalCare = (clone $query)
            ->where(
                'received_medical_care',
                false
            )
            ->count();


        // Unknown Medical Care Status
        $unknownMedicalCare = (clone $query)
            ->whereNull(
                'received_medical_care'
            )
            ->count();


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

            'message' => 'Bite report statistics retrieved successfully',

            'data' => [

                'total_reports' => $totalReports,

                'by_status' => $byStatus,

                'by_creature_type' => $byCreatureType,

                'medical_care' => [

                    'received' => $receivedMedicalCare,

                    'not_received' => $notReceivedMedicalCare,

                    'unknown' => $unknownMedicalCare,

                ],

                'this_month_reports' => $thisMonthReports,

            ],

        ], 200);
    }
}
