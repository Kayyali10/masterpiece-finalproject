<?php

namespace App\Http\Controllers\API\Admin;

use App\Http\Controllers\Controller;
use App\Models\BiteReport;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use App\Models\Notification;
use App\Services\NotificationService;
use Illuminate\Support\Facades\DB;

class BiteReportController extends Controller
{
    private const STATUSES = [
        'pending',
        'under_review',
        'reviewed',
        'closed',
    ];

    // 1. Display All Bite Reports
    private function filteredReports(Request $request)
    {
        $request->validate([
            'search' => 'nullable|string|max:255',
            'status' => ['nullable', Rule::in(self::STATUSES)],
            'creature_type' => 'nullable|string|max:150',
            'governorate' => 'nullable|string|max:100',
            'received_medical_care' => 'nullable|boolean',
            'from_date' => 'nullable|date_format:Y-m-d',
            'to_date' => [
                'nullable',
                'date_format:Y-m-d',
                Rule::when(
                    $request->filled('from_date'),
                    'after_or_equal:from_date'
                ),
            ],
            'per_page' => 'nullable|integer|min:1|max:100',
        ]);

        $query = BiteReport::query()
            ->select([
                'id',
                'user_id',
                'creature_type',
                'incident_date',
                'governorate',
                'area',
                'received_medical_care',
                'status',
                'created_at',
                'updated_at',
            ])
            ->with([
                'user' => function ($query) {
                    $query->withTrashed()
                        ->select('id', 'name', 'deleted_at');
                },
            ]);

        // Search
        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('creature_type', 'like', "%{$search}%")
                    ->orWhere('governorate', 'like', "%{$search}%")
                    ->orWhere('area', 'like', "%{$search}%")
                    ->orWhere('landmark', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($userQuery) use ($search) {
                        $userQuery->withTrashed()
                            ->where(function ($q) use ($search) {
                                $q->where('name', 'like', "%{$search}%")
                                    ->orWhere('email', 'like', "%{$search}%");
                            });
                    });
            });
        }

        // Status Filter
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Creature Type Filter
        if ($request->filled('creature_type')) {
            $query->where('creature_type', $request->creature_type);
        }

        // Governorate Filter
        if ($request->filled('governorate')) {
            $query->where('governorate', $request->governorate);
        }

        // Medical Care Filter
        if ($request->filled('received_medical_care')) {
            $query->where(
                'received_medical_care',
                $request->boolean('received_medical_care')
            );
        }

        // Incident Date Filters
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

        $reports = $query
            ->latest()
            ->orderByDesc('id')
            ->paginate($request->integer('per_page', 10))
            ->withQueryString();

        return response()->json([
            'success' => true,
            'message' => 'Bite reports retrieved successfully',
            'data' => $reports,
        ], 200);
    }

    // 2. Display a Specific Bite Report
    public function show($id)
    {
        $report = BiteReport::with([
            'user' => function ($query) {
                $query->withTrashed()
                    ->select('id', 'name', 'email', 'phone', 'deleted_at');
            },
        ])->findOrFail($id);

        return response()->json([
            'success' => true,
            'message' => 'Bite report retrieved successfully',
            'data' => $report,
        ], 200);
    }


public function image($id)
{
    $biteReport = BiteReport::find($id);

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


    
    // 3. Update Bite Report Status
    public function updateStatus(Request $request, $id)
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(self::STATUSES)],
            'expected_status' => ['sometimes', 'required', Rule::in(self::STATUSES)],
        ]);

        $report = DB::transaction(function () use ($id, $validated) {

            $report = BiteReport::query()
                ->lockForUpdate()
                ->findOrFail($id);

            $oldStatus = $report->status;
            if ($oldStatus === $validated['status']) return $report;
            if (isset($validated['expected_status']) && $validated['expected_status'] !== $oldStatus) {
                abort(409, 'تغيّرت حالة البلاغ. حدّث القائمة قبل حفظ التغيير.');
            }

            $report->update([
                'status' => $validated['status'],
            ]);

            // Send Notification If Status Changed
            if ($oldStatus !== $report->status) {

                NotificationService::sendToUser(
                    $report->user_id,
                    'Bite Report Status Updated',
                    "Your bite report #{$report->id} status has been changed to {$report->status}.",
                    Notification::TYPE_BITE_REPORT
                );

            }

            return $report->fresh();

        });

        return response()->json([
            'success' => true,
            'message' => 'Bite report status updated successfully',
            'data' => [
                'id' => $report->id,
                'status' => $report->status,
                'updated_at' => $report->updated_at,
            ],
        ], 200);
    }


    // 4. Bite Reports Statistics
    public function statistics(Request $request)
    {
        $query = $this->filteredReports($request)->setEagerLoads([])->select([]);
        $statusCounts = (clone $query)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $byStatus = [];

        foreach (self::STATUSES as $status) {
            $byStatus[$status] = (int) $statusCounts->get($status, 0);
        }

        $byCreatureType = (clone $query)
            ->selectRaw('creature_type, COUNT(*) as total')
            ->groupBy('creature_type')
            ->orderByDesc('total')
            ->get();

        $byGovernorate = (clone $query)
            ->selectRaw('governorate, COUNT(*) as total')
            ->groupBy('governorate')
            ->orderByDesc('total')
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Bite report statistics retrieved successfully',
            'data' => [
                'total_reports' => (int) $statusCounts->sum(),

                'by_status' => $byStatus,

                'by_creature_type' => $byCreatureType,

                'by_governorate' => $byGovernorate,

                'medical_care' => [
                    'received' => (clone $query)->where(
                        'received_medical_care', true
                    )->count(),

                    'not_received' => (clone $query)->where(
                        'received_medical_care', false
                    )->count(),

                    'unknown' => (clone $query)->whereNull(
                        'received_medical_care'
                    )->count(),
                ],
            ],
        ], 200);
    }
}
