<?php

namespace App\Http\Controllers\API\User;

use App\Http\Controllers\Controller;
use App\Models\BiteReport;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Storage;

class BiteReportController extends Controller
{
    private const STATUSES = [
        'pending',
        'under_review',
        'reviewed',
        'closed',
    ];

    private function filteredReports(Request $request)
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
                Rule::in(['asc', 'desc']),
            ],

            'page' => 'nullable|integer|min:1',

            'per_page' => 'nullable|integer|min:1|max:100',
        ]);

        $query = BiteReport::query()
            ->where('user_id', $request->user()->id);

        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('creature_type', 'like', "%{$search}%")
                    ->orWhere('governorate', 'like', "%{$search}%")
                    ->orWhere('area', 'like', "%{$search}%")
                    ->orWhere('landmark', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('symptoms', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('creature_type')) {
            $query->where('creature_type', $request->creature_type);
        }

        if ($request->filled('governorate')) {
            $query->where('governorate', $request->governorate);
        }

        if ($request->filled('received_medical_care')) {
            $query->where(
                'received_medical_care',
                $request->boolean('received_medical_care')
            );
        }

        if ($request->filled('from_date')) {
            $query->whereDate(
                'incident_date',
                '>=',
                $request->from_date
            );
        }

        if ($request->filled('to_date')) {
            $query->whereDate(
                'incident_date',
                '<=',
                $request->to_date
            );
        }

        return $query;
    }

    public function index(Request $request)
    {
        $query = $this->filteredReports($request);

        $sortBy = $request->input('sort_by') ?? 'created_at';
        $sortOrder = $request->input('sort_order') ?? 'desc';

        $query->orderBy($sortBy, $sortOrder);

        if ($sortBy !== 'id') {
            $query->orderByDesc('id');
        }

        $reports = $query
            ->paginate($request->integer('per_page', 10))
            ->withQueryString();

        return response()->json([
            'success' => true,
            'message' => 'Bite reports retrieved successfully',
            'data' => $reports,
        ], 200);
    }

    

    public function show(Request $request, $id)
    {
        $biteReport = BiteReport::query()
            ->where('user_id', $request->user()->id)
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


public function image(Request $request, $id)
{
    $biteReport = BiteReport::query()
        ->where('user_id', $request->user()->id)
        ->where('id', $id)
        ->first();

    if (!$biteReport || !$biteReport->image) {
        return response()->json([
            'success' => false,
            'message' => 'Report image not found',
        ], 404);
    }

    $disk = Storage::disk('bite_reports');

    if (!$disk->exists($biteReport->image)) {
        return response()->json([
            'success' => false,
            'message' => 'Report image not found',
        ], 404);
    }

    return $disk->response(
        $biteReport->image,
        null,
        [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]
    );
}


    public function store(Request $request)
    {
        $validated = $request->validate([
            'submission_key' => 'sometimes|required|uuid',
            'creature_type' => 'required|string|max:150',

            'incident_date' => 'required|date|before_or_equal:now',

            'governorate' => 'required|string|max:100',

            'area' => 'required|string|max:150',

            'landmark' => 'nullable|string|max:255',

            'latitude' => [
                'nullable',
                'required_with:longitude',
                'numeric',
                'between:-90,90',
            ],

            'longitude' => [
                'nullable',
                'required_with:latitude',
                'numeric',
                'between:-180,180',
            ],

            'description' => 'required|string|max:10000',

            'symptoms' => 'nullable|string|max:10000',

            'received_medical_care' => 'nullable|boolean',

            'image' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'dimensions:max_width=8192,max_height=8192',
                'max:5120',
            ],
        ]);

        return app(\App\Services\ReportSubmission::class)->store($request->user(), $validated, true);
    }

    public function statistics(Request $request)
    {
        $query = $this->filteredReports($request);

        $totalReports = (clone $query)->count();

        $statusCounts = (clone $query)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $byStatus = [];

        foreach (self::STATUSES as $status) {
            $byStatus[$status] = (int) $statusCounts
                ->get($status, 0);
        }

        $byCreatureType = (clone $query)
            ->selectRaw('creature_type, COUNT(*) as total')
            ->groupBy('creature_type')
            ->orderByDesc('total')
            ->get();

        $receivedMedicalCare = (clone $query)
            ->where('received_medical_care', true)
            ->count();

        $notReceivedMedicalCare = (clone $query)
            ->where('received_medical_care', false)
            ->count();

        $unknownMedicalCare = (clone $query)
            ->whereNull('received_medical_care')
            ->count();

        $thisMonthReports = (clone $query)
            ->whereYear('created_at', now()->year)
            ->whereMonth('created_at', now()->month)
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
