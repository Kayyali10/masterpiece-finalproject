<?php

namespace App\Http\Controllers\API\User;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;

class NotificationController extends Controller
{
    // 1. Display Authenticated User Notifications
    public function index(Request $request)
    {
        $request->validate([
            'search' => 'nullable|string|max:255',

            'type' => [
                'nullable',
                Rule::in(Notification::TYPES),
            ],

            'is_read' => 'nullable|boolean',

            'date_from' => 'nullable|date_format:Y-m-d',

            'date_to' => [
                'nullable',
                'date_format:Y-m-d',
                Rule::when(
                    $request->filled('date_from'),
                    ['after_or_equal:date_from']
                ),
            ],

            'sort_order' => [
                'nullable',
                Rule::in(['asc', 'desc']),
            ],

            'page' => 'nullable|integer|min:1',

            'per_page' => 'nullable|integer|min:1|max:100',
        ]);


        // Only Authenticated User Notifications
        $query = $this->userNotificationsQuery($request);


        // Search
        if ($request->filled('search')) {

            $search = $request->search;

            $query->where(function ($q) use ($search) {

                $q->where(
                    'title',
                    'like',
                    "%{$search}%"
                )
                ->orWhere(
                    'message',
                    'like',
                    "%{$search}%"
                );

            });

        }


        // Notification Type Filter
        if ($request->filled('type')) {

            $query->where(
                'type',
                $request->type
            );

        }


        // Read / Unread Filter
        if ($request->filled('is_read')) {

            $query->where(
                'is_read',
                $request->boolean('is_read')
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
        $sortOrder = $request->input('sort_order')
            ?? 'desc';

        $query->orderBy(
            'created_at',
            $sortOrder
        )
        ->orderBy(
            'id',
            $sortOrder
        );


        // Pagination
        $notifications = $query
            ->paginate(
                $request->integer('per_page', 10)
            )
            ->withQueryString();


        return response()->json([
            'success' => true,

            'message' => 'Notifications retrieved successfully',

            'data' => $notifications,

        ], 200);
    }




    // 2. Display Latest Notifications
    public function latest(Request $request)
    {
        $query = $this->userNotificationsQuery($request);


        // Latest 10 Notifications
        $notifications = (clone $query)
            ->latest('created_at')
            ->orderByDesc('id')
            ->limit(10)
            ->get();


        // Total Unread Notifications
        $unreadCount = (clone $query)
            ->where('is_read', false)
            ->count();


        return response()->json([
            'success' => true,

            'message' => 'Latest notifications retrieved successfully',

            'data' => [

                'notifications' => $notifications,

                'unread_count' => $unreadCount,

            ],

        ], 200);
    }




    // 3. Display Unread Notifications Count
    public function unreadCount(Request $request)
    {
        $unreadCount = $this
            ->userNotificationsQuery($request)
            ->where('is_read', false)
            ->count();


        return response()->json([
            'success' => true,

            'message' => 'Unread notifications count retrieved successfully',

            'data' => [

                'unread_count' => $unreadCount,

            ],

        ], 200);
    }




    // 4. Display Specific User Notification
    public function show(Request $request, $id)
    {
        $notification = $this
            ->userNotificationsQuery($request)
            ->where('id', $id)
            ->first();


        if (!$notification) {

            return response()->json([
                'success' => false,

                'message' => 'Notification not found',

                'data' => null,

            ], 404);

        }


        return response()->json([
            'success' => true,

            'message' => 'Notification retrieved successfully',

            'data' => $notification,

        ], 200);
    }




    // 5. Mark Specific Notification As Read
    public function markAsRead(Request $request, $id)
    {
        $notification = $this
            ->userNotificationsQuery($request)
            ->where('id', $id)
            ->first();


        if (!$notification) {

            return response()->json([
                'success' => false,

                'message' => 'Notification not found',

                'data' => null,

            ], 404);

        }


        // Update Only If Unread
        if (!$notification->is_read) {

            $notification->update([
                'is_read' => true,
            ]);

        }


        return response()->json([
            'success' => true,

            'message' => 'Notification marked as read',

            'data' => $notification,

        ], 200);
    }




    // 6. Mark Specific Notification As Unread
    public function markAsUnread(Request $request, $id)
    {
        $notification = $this
            ->userNotificationsQuery($request)
            ->where('id', $id)
            ->first();


        if (!$notification) {

            return response()->json([
                'success' => false,

                'message' => 'Notification not found',

                'data' => null,

            ], 404);

        }


        // Update Only If Read
        if ($notification->is_read) {

            $notification->update([
                'is_read' => false,
            ]);

        }


        return response()->json([
            'success' => true,

            'message' => 'Notification marked as unread',

            'data' => $notification,

        ], 200);
    }




    // 7. Mark All User Notifications As Read
    public function markAllAsRead(Request $request)
    {
        $updatedCount = $this
            ->userNotificationsQuery($request)
            ->where('is_read', false)
            ->update([
                'is_read' => true,
            ]);


        return response()->json([
            'success' => true,

            'message' => 'All notifications marked as read',

            'data' => [

                'updated_count' => $updatedCount,

            ],

        ], 200);
    }




    // 8. Delete Specific User Notification
    public function destroy(Request $request, $id)
    {
        $deletedCount = $this
            ->userNotificationsQuery($request)
            ->where('id', $id)
            ->delete();


        if (!$deletedCount) {

            return response()->json([
                'success' => false,

                'message' => 'Notification not found',

                'data' => null,

            ], 404);

        }


        return response()->json([
            'success' => true,

            'message' => 'Notification deleted successfully',

            'data' => null,

        ], 200);
    }




    // 9. Delete All Read User Notifications
    public function clearRead(Request $request)
    {
        $deletedCount = $this
            ->userNotificationsQuery($request)
            ->where('is_read', true)
            ->delete();


        return response()->json([
            'success' => true,

            'message' => 'Read notifications cleared successfully',

            'data' => [

                'deleted_count' => $deletedCount,

            ],

        ], 200);
    }




    // Shared Authenticated User Notifications Query
    private function userNotificationsQuery(
        Request $request
    ): Builder {

        return Notification::query()
            ->where(
                'user_id',
                $request->user()->id
            )
            ->whereNull('admin_id');

    }
}
