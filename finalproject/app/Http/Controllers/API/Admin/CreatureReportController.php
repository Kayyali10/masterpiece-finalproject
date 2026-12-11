<?php

namespace App\Http\Controllers\API\Admin;

use App\Http\Controllers\Controller;
use App\Models\CreatureReport;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use App\Models\Notification;
use App\Services\NotificationService;
use Illuminate\Support\Facades\DB;

class CreatureReportController extends Controller
{
    private const STATUSES = [
        'pending',
        'under_review',
        'confirmed',
        'rejected',
        'resolved',
    ];

    // 1. Display All Creature Reports
    private function filteredReports(Request $request)
    {
        $request->validate([
            'search' => 'nullable|string|max:255',
            'status' => ['nullable', Rule::in(self::STATUSES)],
            'creature_type' => 'nullable|string|max:150',
            'governorate' => 'nullable|string|max:100',
            'from_date' => 'nullable|date',
            'to_date' => ['nullable', 'date_format:Y-m-d', Rule::when($request->filled('from_date'), 'after_or_equal:from_date')],
            'per_page' => 'nullable|integer|min:1|max:100',
        ]);

        $query = CreatureReport::with([
            'user' => function ($query) {
                $query->withTrashed()
                    ->select('id', 'name', 'email', 'phone', 'deleted_at');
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
                    ->orWhere('description', 'like', "%{$search}%")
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

        // Date Filters
        if ($request->filled('from_date')) {
            $query->whereDate('created_at', '>=', $request->from_date);
        }

        if ($request->filled('to_date')) {
            $query->whereDate('created_at', '<=', $request->to_date);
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
            'message' => 'Creature reports retrieved successfully',
            'data' => $reports,
        ], 200);
    }

    // 2. Display a Specific Creature Report
    public function show($id)
    {
        $report = CreatureReport::with([
            'user' => function ($query) {
                $query->withTrashed()
                    ->select('id', 'name', 'email', 'phone', 'deleted_at');
            },
        ])->findOrFail($id);

        return response()->json([
            'success' => true,
            'message' => 'Creature report retrieved successfully',
            'data' => $report,
        ], 200);
    }

   
    // 3. Update Creature Report Status
    public function updateStatus(Request $request, $id)
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(self::STATUSES)],
            'expected_status' => ['sometimes', 'required', Rule::in(self::STATUSES)],
        ]);

        $report = DB::transaction(function () use ($id, $validated) {

            $report = CreatureReport::query()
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
                    'Creature Report Status Updated',
                    "Your creature report #{$report->id} status has been changed to {$report->status}.",
                    Notification::TYPE_CREATURE_REPORT
                );

            }

            return $report->fresh();

        });

        return response()->json([
            'success' => true,
            'message' => 'Creature report status updated successfully',
            'data' => $report,
        ], 200);
    }


    // 4. Creature Reports Statistics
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
            'message' => 'Creature report statistics retrieved successfully',
            'data' => [
                'total_reports' => (int) $statusCounts->sum(),
                'by_status' => $byStatus,
                'by_creature_type' => $byCreatureType,
                'by_governorate' => $byGovernorate,
            ],
        ], 200);
    }
}
