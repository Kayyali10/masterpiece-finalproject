<?php

namespace App\Http\Controllers\API\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
use App\Models\Notification;
use App\Services\NotificationService;

class ContactMessageController extends Controller
{
    // 1. Display All Contact Messages
    public function index(Request $request)
    {
        $request->validate([
            'search' => 'nullable|string|max:255',

            'status' => [
                'nullable',
                Rule::in(ContactMessage::STATUSES),
            ],

            'user_id' => 'nullable|integer|exists:users,id',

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
                    'name',
                    'created_at',
                    'updated_at',
                    'replied_at',
                ]),
            ],

            'sort_order' => [
                'nullable',
                Rule::in(['asc', 'desc']),
            ],

            'page' => 'nullable|integer|min:1',

            'per_page' => 'nullable|integer|min:1|max:100',
        ]);

        $query = ContactMessage::query()
           ->with([
    'user' => function ($query) {
        $query->withTrashed()
            ->select(
                'id',
                'name',
                'email',
                'deleted_at'
            );
    },
]);

        // Search
        if ($request->filled('search')) {

            $search = $request->search;

            $query->where(function ($q) use ($search) {

                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('message', 'like', "%{$search}%")
                    ->orWhere('admin_reply', 'like', "%{$search}%");

            });
        }

        // Status Filter
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // User Filter
        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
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
        $sortBy = $request->input('sort_by')
            ?? 'created_at';

        $sortOrder = $request->input('sort_order')
            ?? 'desc';

        $query->orderBy($sortBy, $sortOrder);

        if ($sortBy !== 'id') {
            $query->orderByDesc('id');
        }

        // Pagination
        $messages = $query
            ->paginate($request->input('per_page') ?? 10)
            ->withQueryString();

        return response()->json([
            'success' => true,
            'message' => 'Contact messages retrieved successfully',
            'data' => $messages,
        ], 200);
    }


    // 2. Display a Specific Contact Message
    public function show($id)
    {
        $message = ContactMessage::with(
            'user:id,name,email,deleted_at'
        )->findOrFail($id);

        return response()->json([
            'success' => true,
            'message' => 'Contact message retrieved successfully',
            'data' => $message,
        ], 200);
    }


    // 3. Contact Messages Statistics
    public function statistics()
    {
        $statusCounts = ContactMessage::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $totalMessages = ContactMessage::count();

        $unreadMessages = (int) $statusCounts->get(
            ContactMessage::STATUS_UNREAD,
            0
        );

        $readMessages = (int) $statusCounts->get(
            ContactMessage::STATUS_READ,
            0
        );

        $repliedMessages = (int) $statusCounts->get(
            ContactMessage::STATUS_REPLIED,
            0
        );

        $todayMessages = ContactMessage::whereDate(
            'created_at',
            today()
        )->count();

        $thisMonthMessages = ContactMessage::query()
            ->whereYear('created_at', now()->year)
            ->whereMonth('created_at', now()->month)
            ->count();

        $totalSenders = ContactMessage::query()
            ->distinct()
            ->count('user_id');

        return response()->json([
            'success' => true,
            'message' => 'Contact message statistics retrieved successfully',

            'data' => [
                'total_messages' => $totalMessages,

                'unread_messages' => $unreadMessages,

                'read_messages' => $readMessages,

                'replied_messages' => $repliedMessages,

                'unanswered_messages' => $unreadMessages
                    + $readMessages,

                'today_messages' => $todayMessages,

                'this_month_messages' => $thisMonthMessages,

                'total_senders' => $totalSenders,

                'reply_rate' => $totalMessages > 0
                    ? round(
                        ($repliedMessages / $totalMessages) * 100,
                        2
                    )
                    : 0,
            ],
        ], 200);
    }


    // 4. Update Message Status
    public function updateStatus(Request $request, $id)
    {
        $validated = $request->validate([
            'status' => [
                'required',
                Rule::in([
                    ContactMessage::STATUS_UNREAD,
                    ContactMessage::STATUS_READ,
                ]),
            ],
        ]);

        return DB::transaction(function () use ($validated, $id) {

            $message = ContactMessage::query()
                ->lockForUpdate()
                ->findOrFail($id);

            if (
                $message->status === ContactMessage::STATUS_REPLIED
                || $message->admin_reply !== null
            ) {
                return response()->json([
                    'success' => false,
                    'message' => 'Cannot change the status of a replied message',
                ], 409);
            }

            $message->update([
                'status' => $validated['status'],
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Contact message status updated successfully',
                'data' => $message,
            ], 200);

        });
    }


   
    // 5. Reply to a Contact Message
    public function reply(Request $request, $id)
    {
        $validated = $request->validate([
            'admin_reply' => 'required|string|max:10000',
        ]);

        return DB::transaction(function () use ($validated, $id) {

            $message = ContactMessage::query()
                ->lockForUpdate()
                ->findOrFail($id);

            // Prevent Duplicate Replies
            if (
                $message->status === ContactMessage::STATUS_REPLIED
                || $message->admin_reply !== null
            ) {
                return response()->json([
                    'success' => false,
                    'message' => 'This message has already been replied to',
                ], 409);
            }

            $message->update([
                'admin_reply' => $validated['admin_reply'],

                'replied_at' => now(),

                'status' => ContactMessage::STATUS_REPLIED,
            ]);

            // Send Notification to User
            NotificationService::sendToUser(
                $message->user_id,
                'New Contact Message Reply',
                "The WildGuard administration has replied to your contact message #{$message->id}.",
                Notification::TYPE_CONTACT_MESSAGE
            );

            return response()->json([
                'success' => true,
                'message' => 'Reply saved successfully',
                'data' => $message,
            ], 200);

        });
    }



    
    // 6. Update an Existing Reply
    public function updateReply(Request $request, $id)
    {
        $validated = $request->validate([
            'admin_reply' => 'required|string|max:10000',
        ]);

        return DB::transaction(function () use ($validated, $id) {

            $message = ContactMessage::query()
                ->lockForUpdate()
                ->findOrFail($id);

            // Check if a Reply Exists
            if (
                $message->status !== ContactMessage::STATUS_REPLIED
                || $message->admin_reply === null
            ) {
                return response()->json([
                    'success' => false,
                    'message' => 'This message has not been replied to yet',
                ], 409);
            }

            // Save Old Reply
            $oldReply = $message->admin_reply;

            $message->update([
                'admin_reply' => $validated['admin_reply'],
            ]);

            // Send Notification If Reply Changed
            if ($oldReply !== $message->admin_reply) {

                NotificationService::sendToUser(
                    $message->user_id,
                    'Contact Message Reply Updated',
                    "The WildGuard administration has updated the reply to your contact message #{$message->id}.",
                    Notification::TYPE_CONTACT_MESSAGE
                );

            }

            return response()->json([
                'success' => true,
                'message' => 'Reply updated successfully',
                'data' => $message,
            ], 200);

        });
    }
    
    // 7. Delete a Contact Message
    public function destroy($id)
    {
        $message = ContactMessage::findOrFail($id);

        $message->delete();

        return response()->json([
            'success' => true,
            'message' => 'Contact message deleted successfully',
            'data' => null,
        ], 200);
    }
}
