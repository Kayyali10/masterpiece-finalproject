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
                    'observed_at',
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

        $query = CreatureReport::query()
            ->where('user_id', $request->user()->id);

        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('creature_type', 'like', "%{$search}%")
                    ->orWhere('governorate', 'like', "%{$search}%")
                    ->orWhere('area', 'like', "%{$search}%")
                    ->orWhere('landmark', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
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

        if ($request->filled('from_date')) {
            $query->whereDate(
                'created_at',
                '>=',
                $request->from_date
            );
        }

        if ($request->filled('to_date')) {
            $query->whereDate(
                'created_at',
                '<=',
                $request->to_date
            );
        }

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
            'message' => 'Creature reports retrieved successfully',
            'data' => $reports,
        ], 200);
    }

    public function show(Request $request, $id)
    {
        $report = CreatureReport::query()
            ->where('user_id', $request->user()->id)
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

    public function store(Request $request)
    {
        $validated = $request->validate([
            'creature_type' => 'required|string|max:150',

            'observed_at' => 'nullable|date|before_or_equal:now',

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

            'quantity' => 'nullable|integer|min:1|max:10000',

            'image' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'dimensions:max_width=8192,max_height=8192',
                'max:5120',
            ],
        ]);

        $user = $request->user();

        $imagePath = null;

        try {
            if ($request->hasFile('image')) {
                $imagePath = $request
                    ->file('image')
                    ->store('creature-reports', 'public');

                if (!$imagePath) {
                    throw new \RuntimeException(
                        'Unable to store report image.'
                    );
                }
            }

            $report = DB::transaction(function () use (
                $validated,
                $user,
                $imagePath
            ) {
                $report = CreatureReport::create([
                    'user_id' => $user->id,

                    'creature_type' => $validated['creature_type'],

                    'observed_at' => $validated['observed_at'] ?? null,

                    'governorate' => $validated['governorate'],

                    'area' => $validated['area'],

                    'landmark' => $validated['landmark'] ?? null,

                    'latitude' => $validated['latitude'] ?? null,

                    'longitude' => $validated['longitude'] ?? null,

                    'description' => $validated['description'],

                    'quantity' => $validated['quantity'] ?? null,

                    'image' => $imagePath,

                    'status' => 'pending',
                ]);

                NotificationService::sendToUser($report->user_id, 'تم استلام البلاغ',
                    "تم تسجيل بلاغك رقم {$report->id}.", Notification::TYPE_CREATURE_REPORT);
                NotificationService::sendToAllAdmins(
                    'New Creature Report',

                    "A new creature report #{$report->id} "
                    . "has been submitted by {$user->name}.",

                    Notification::TYPE_CREATURE_REPORT
                );

                return $report;
            });

        } catch (Throwable $exception) {
            if ($imagePath) {
                Storage::disk('public')->delete($imagePath);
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

    public function statistics(Request $request)
    {
        $query = CreatureReport::query()
            ->where('user_id', $request->user()->id);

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

        $thisMonthReports = (clone $query)
            ->whereYear('created_at', now()->year)
            ->whereMonth('created_at', now()->month)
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
