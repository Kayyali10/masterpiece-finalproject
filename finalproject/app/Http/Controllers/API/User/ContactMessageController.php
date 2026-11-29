<?php

namespace App\Http\Controllers\API\User;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use App\Models\Notification;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
use Throwable;

class ContactMessageController extends Controller
{
    // 1. Display Authenticated User Contact Messages
    public function index(Request $request)
    {
        $request->validate([
            'search' => 'nullable|string|max:255',

            'status' => [
                'nullable',
                Rule::in(ContactMessage::STATUSES),
            ],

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
                    'created_at',
                    'updated_at',
                    'replied_at',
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


        // Only Authenticated User Messages
        $query = ContactMessage::query()
            ->where(
                'user_id',
                $request->user()->id
            );


        // Search
        if ($request->filled('search')) {

            $search = $request->search;

            $query->where(function ($q) use ($search) {

                $q->where(
                    'message',
                    'like',
                    "%{$search}%"
                )
                ->orWhere(
                    'admin_reply',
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
        $messages = $query
            ->paginate(
                $request->integer('per_page', 10)
            )
            ->withQueryString();


        return response()->json([
            'success' => true,

            'message' => 'Contact messages retrieved successfully',

            'data' => $messages,

        ], 200);
    }




    // 2. Display Specific User Contact Message
    public function show(Request $request, $id)
    {
        $message = ContactMessage::query()
            ->where(
                'user_id',
                $request->user()->id
            )
            ->where('id', $id)
            ->first();


        if (!$message) {

            return response()->json([
                'success' => false,

                'message' => 'Contact message not found',

                'data' => null,

            ], 404);

        }


        return response()->json([
            'success' => true,

            'message' => 'Contact message retrieved successfully',

            'data' => $message,

        ], 200);
    }




    // 3. Submit New Contact Message
    public function store(Request $request)
    {
        $validated = $request->validate([
            'message' => 'required|string|max:10000',
        ]);


        $user = $request->user();


        try {

            $message = DB::transaction(function () use (
                $validated,
                $user
            ) {

                // Create Contact Message
                $message = ContactMessage::create([

                    'user_id' => $user->id,

                    'name' => $user->name,

                    'email' => $user->email,

                    'message' => $validated['message'],

                    'admin_reply' => null,

                    'replied_at' => null,

                    'status' => ContactMessage::STATUS_UNREAD,

                ]);


                // Notify All Administrators
                NotificationService::sendToAllAdmins(

                    'New Contact Message',

                    "A new contact message #{$message->id} "
                    . "has been submitted by {$user->name}.",

                    Notification::TYPE_CONTACT_MESSAGE

                );


                return $message;

            });

        } catch (Throwable $exception) {

            report($exception);

            return response()->json([
                'success' => false,

                'message' => 'Unable to submit contact message',

                'data' => null,

            ], 500);

        }


        return response()->json([
            'success' => true,

            'message' => 'Contact message submitted successfully',

            'data' => $message,

        ], 201);
    }




    // 4. Authenticated User Contact Message Statistics
    public function statistics(Request $request)
    {
        $query = ContactMessage::query()
            ->where(
                'user_id',
                $request->user()->id
            );


        // Total Messages
        $totalMessages = (clone $query)->count();


        // Messages Grouped By Status
        $statusCounts = (clone $query)
            ->selectRaw(
                'status, COUNT(*) as total'
            )
            ->groupBy('status')
            ->pluck('total', 'status');


        // Unread Messages
        $unreadMessages = (int) $statusCounts->get(
            ContactMessage::STATUS_UNREAD,
            0
        );


        // Read Messages
        $readMessages = (int) $statusCounts->get(
            ContactMessage::STATUS_READ,
            0
        );


        // Replied Messages
        $repliedMessages = (int) $statusCounts->get(
            ContactMessage::STATUS_REPLIED,
            0
        );


        // Unanswered Messages
        $unansweredMessages =
            $unreadMessages + $readMessages;


        // Today's Messages
        $todayMessages = (clone $query)
            ->whereDate(
                'created_at',
                today()
            )
            ->count();


        // Messages Submitted This Month
        $thisMonthMessages = (clone $query)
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

            'message' => 'Contact message statistics retrieved successfully',

            'data' => [

                'total_messages' => $totalMessages,

                'unread_messages' => $unreadMessages,

                'read_messages' => $readMessages,

                'replied_messages' => $repliedMessages,

                'unanswered_messages' => $unansweredMessages,

                'today_messages' => $todayMessages,

                'this_month_messages' => $thisMonthMessages,

                'reply_rate' => $totalMessages > 0
                    ? round(
                        ($repliedMessages / $totalMessages) * 100,
                        2
                    )
                    : 0,

            ],

        ], 200);
    }
}
