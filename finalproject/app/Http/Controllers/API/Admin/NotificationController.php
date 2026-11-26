<?php

namespace App\Http\Controllers\API\Admin;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class NotificationController extends Controller
{
    // 1. Display All Admin Notifications
    public function index(Request $request)
    {
        $validated = $request->validate([
            'search' => 'nullable|string|max:150',

            'type' => [
                'nullable',
                Rule::in(Notification::TYPES),
            ],

            'is_read' => 'nullable|boolean',

            'sort_order' => [
                'nullable',
                Rule::in(['asc', 'desc']),
            ],

            'page' => 'nullable|integer|min:1',

            'per_page' => 'nullable|integer|min:1|max:100',
        ]);

        $query = Notification::query()
            ->where('admin_id', $request->user()->id)
            ->whereNull('user_id');

        // Search
        if ($request->filled('search')) {

            $search = $validated['search'];

            $query->where(function ($q) use ($search) {

                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('message', 'like', "%{$search}%");

            });
        }

        // Notification Type Filter
        if ($request->filled('type')) {

            $query->where('type', $validated['type']);

        }

        // Read Status Filter
        if ($request->filled('is_read')) {

            $query->where(
                'is_read',
                $request->boolean('is_read')
            );

        }

        // Sorting
        $sortOrder = $validated['sort_order'] ?? 'desc';

        $query->orderBy('created_at', $sortOrder)
            ->orderBy('id', $sortOrder);

        // Pagination
        $notifications = $query
            ->paginate($validated['per_page'] ?? 10)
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
        $notifications = Notification::query()
            ->where('admin_id', $request->user()->id)
            ->whereNull('user_id')
            ->latest()
            ->orderByDesc('id')
            ->limit(10)
            ->get();

        $unreadCount = Notification::query()
            ->where('admin_id', $request->user()->id)
            ->whereNull('user_id')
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


    // 3. Display a Specific Notification
    public function show(Request $request, $id)
    {
        $notification = Notification::query()
            ->where('admin_id', $request->user()->id)
            ->whereNull('user_id')
            ->findOrFail($id);

        return response()->json([
            'success' => true,
            'message' => 'Notification retrieved successfully',
            'data' => $notification,
        ], 200);
    }


    // 4. Unread Notifications Count
    public function unreadCount(Request $request)
    {
        $count = Notification::query()
            ->where('admin_id', $request->user()->id)
            ->whereNull('user_id')
            ->where('is_read', false)
            ->count();

        return response()->json([
            'success' => true,
            'message' => 'Unread notifications count retrieved successfully',

            'data' => [
                'unread_count' => $count,
            ],
        ], 200);
    }


    // 5. Mark Notification as Read
    public function markAsRead(Request $request, $id)
    {
        $notification = Notification::query()
            ->where('admin_id', $request->user()->id)
            ->whereNull('user_id')
            ->findOrFail($id);

        $notification->update([
            'is_read' => true,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Notification marked as read successfully',
            'data' => $notification,
        ], 200);
    }


    // 6. Mark Notification as Unread
    public function markAsUnread(Request $request, $id)
    {
        $notification = Notification::query()
            ->where('admin_id', $request->user()->id)
            ->whereNull('user_id')
            ->findOrFail($id);

        $notification->update([
            'is_read' => false,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Notification marked as unread successfully',
            'data' => $notification,
        ], 200);
    }


    // 7. Mark All Notifications as Read
    public function markAllAsRead(Request $request)
    {
        $updatedCount = Notification::query()
            ->where('admin_id', $request->user()->id)
            ->whereNull('user_id')
            ->where('is_read', false)
            ->update([
                'is_read' => true,
            ]);

        return response()->json([
            'success' => true,
            'message' => 'All notifications marked as read successfully',

            'data' => [
                'updated_count' => $updatedCount,
            ],
        ], 200);
    }


    // 8. Delete a Specific Notification
    public function destroy(Request $request, $id)
    {
        $notification = Notification::query()
            ->where('admin_id', $request->user()->id)
            ->whereNull('user_id')
            ->findOrFail($id);

        $notification->delete();

        return response()->json([
            'success' => true,
            'message' => 'Notification deleted successfully',
            'data' => null,
        ], 200);
    }


    // 9. Delete All Read Notifications
    public function clearRead(Request $request)
    {
        $deletedCount = Notification::query()
            ->where('admin_id', $request->user()->id)
            ->whereNull('user_id')
            ->where('is_read', true)
            ->delete();

        return response()->json([
            'success' => true,
            'message' => 'Read notifications deleted successfully',

            'data' => [
                'deleted_count' => $deletedCount,
            ],
        ], 200);
    }
}
