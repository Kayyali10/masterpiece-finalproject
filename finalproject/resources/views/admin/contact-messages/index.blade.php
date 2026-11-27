
@extends('admin.layouts.app')

@section('title', 'Contact Messages')

@section('content')

{{-- Page Heading --}}
<div class="mb-6">

    <h1 class="text-2xl font-semibold text-heading sm:text-3xl">
        Contact Messages
    </h1>

    <p class="mt-2 text-sm text-muted">
        Manage user inquiries and administration replies.
    </p>

</div>


{{-- Statistics Cards --}}
@php
    $cards = [
        'total_messages' => ['Total Messages', 'mail'],
        'unread_messages' => ['Unread Messages', 'mail'],
        'read_messages' => ['Read Messages', 'mail-open'],
        'replied_messages' => ['Replied Messages', 'reply'],
        'unanswered_messages' => ['Unanswered Messages', 'message-square'],
        'today_messages' => ['Today Messages', 'calendar-days'],
        'this_month_messages' => ['This Month', 'calendar-days'],
        'total_senders' => ['Total Senders', 'users'],
        'reply_rate' => ['Reply Rate', 'percent'],
    ];
@endphp

<section class="mb-6 grid grid-cols-1 gap-4
                sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-5">

    @foreach ($cards as $key => $card)

        <div class="dashboard-card statistics-card">

            <div class="statistics-icon">

                <i data-lucide="{{ $card[1] }}"
                   class="h-6 w-6"></i>

            </div>

            <p class="mt-4 text-sm text-muted">
                {{ $card[0] }}
            </p>

            <h2 data-message-stat="{{ $key }}"
                class="mt-2 text-3xl font-semibold text-heading">
                —
            </h2>

        </div>

    @endforeach

</section>


{{-- Charts --}}
<section class="mb-6 grid grid-cols-1 gap-6 xl:grid-cols-2">

    <div class="dashboard-card">

        <h2 class="text-lg font-semibold text-heading">
            Messages by Status
        </h2>

        <div id="message-status-chart"
             class="dashboard-chart mt-4"></div>

    </div>

    <div class="dashboard-card">

        <h2 class="text-lg font-semibold text-heading">
            Reply Performance
        </h2>

        <div id="message-reply-chart"
             class="dashboard-chart mt-4"></div>

    </div>

</section>


{{-- Messages Directory --}}
<section class="dashboard-card">

    <h2 class="mb-5 text-lg font-semibold text-heading">
        Messages Inbox
    </h2>

    <form id="message-filters" class="management-filters">

        <div>

            <label for="message-search" class="filter-label">
                Search
            </label>

            <input id="message-search"
                   name="search"
                   type="search"
                   maxlength="255"
                   class="form-input"
                   placeholder="Name, email or message...">

        </div>

        <div>

            <label for="message-status" class="filter-label">
                Status
            </label>

            <select id="message-status"
                    name="status"
                    class="form-input">

                <option value="">All Statuses</option>
                <option value="unread">Unread</option>
                <option value="read">Read</option>
                <option value="replied">Replied</option>

            </select>

        </div>

        <div>

            <label for="message-user" class="filter-label">
                User ID
            </label>

            <input id="message-user"
                   name="user_id"
                   type="number"
                   min="1"
                   class="form-input"
                   placeholder="User ID">

        </div>

        <div>

            <label for="message-date-from" class="filter-label">
                Date From
            </label>

            <input id="message-date-from"
                   name="date_from"
                   type="date"
                   class="form-input">

        </div>

        <div>

            <label for="message-date-to" class="filter-label">
                Date To
            </label>

            <input id="message-date-to"
                   name="date_to"
                   type="date"
                   class="form-input">

        </div>

        <div>

            <label for="message-sort-by" class="filter-label">
                Sort By
            </label>

            <select id="message-sort-by"
                    name="sort_by"
                    class="form-input">

                <option value="created_at">Created Date</option>
                <option value="updated_at">Last Updated</option>
                <option value="replied_at">Reply Date</option>
                <option value="name">Sender Name</option>
                <option value="id">ID</option>

            </select>

        </div>

        <div>

            <label for="message-sort-order" class="filter-label">
                Sort Order
            </label>

            <select id="message-sort-order"
                    name="sort_order"
                    class="form-input">

                <option value="desc">Descending</option>
                <option value="asc">Ascending</option>

            </select>

        </div>

        <div>

            <label for="message-per-page" class="filter-label">
                Per Page
            </label>

            <select id="message-per-page"
                    name="per_page"
                    class="form-input">

                <option value="10">10</option>
                <option value="25">25</option>
                <option value="50">50</option>
                <option value="100">100</option>

            </select>

        </div>

        <div class="flex items-end gap-2">

            <button type="submit" class="btn-primary">
                Apply
            </button>

            <button type="reset" class="btn-secondary">
                Reset
            </button>

        </div>

    </form>


    {{-- Messages Table --}}
    <div class="management-table-wrapper">

        <table class="management-table">

            <thead>

                <tr>
                    <th>ID</th>
                    <th>Sender</th>
                    <th>Message</th>
                    <th>Status</th>
                    <th>Received Date</th>
                    <th>Reply Date</th>
                    <th>Actions</th>
                </tr>

            </thead>

            <tbody id="messages-table-body">

                <tr>
                    <td colspan="7" class="table-state">
                        Loading messages...
                    </td>
                </tr>

            </tbody>

        </table>

    </div>


    {{-- Pagination --}}
    <div class="management-pagination">

        <p id="messages-pagination-info"
           class="text-sm text-muted">
            Loading...
        </p>

        <nav id="messages-pagination"
             class="pagination-buttons"
             aria-label="Messages pagination"></nav>

    </div>

</section>


{{-- Message Details Modal --}}
<dialog id="message-details-modal"
        class="management-modal article-editor-modal"
        aria-labelledby="message-details-title">

    <div class="modal-header">

        <h2 id="message-details-title"
            class="text-xl font-semibold text-heading">
            Message Details
        </h2>

        <button type="button"
                class="modal-close"
                data-close-dialog="message-details-modal"
                aria-label="Close">

            <i data-lucide="x" class="h-5 w-5"></i>

        </button>

    </div>

    <div id="message-details-content"
         class="modal-body"></div>

    <div class="modal-footer">

        <button type="button"
                id="reply-from-details"
                class="btn-primary"
                disabled>

            <i data-lucide="reply" class="h-4 w-4"></i>

            <span id="details-reply-label">Reply</span>

        </button>

        <button type="button"
                class="btn-secondary"
                data-close-dialog="message-details-modal">
            Close
        </button>

    </div>

</dialog>


{{-- Reply / Edit Reply Modal --}}
<dialog id="reply-modal"
        class="management-modal article-editor-modal"
        aria-labelledby="reply-modal-title">

    <div class="modal-header">

        <div>

            <h2 id="reply-modal-title"
                class="text-xl font-semibold text-heading">
                Reply to Message
            </h2>

            <p id="reply-recipient"
               class="mt-1 text-sm text-muted"></p>

        </div>

        <button type="button"
                class="modal-close"
                data-close-dialog="reply-modal"
                aria-label="Close">

            <i data-lucide="x" class="h-5 w-5"></i>

        </button>

    </div>

    <form id="reply-form">

        <div class="modal-body space-y-5">

            <div id="reply-error"
                 class="form-error-box"
                 role="alert"
                 hidden></div>

            {{-- Original Message --}}
            <div>

                <h3 class="mb-3 font-semibold text-heading">
                    Original Message
                </h3>

                <div id="reply-original-message"
                     class="contact-message-content"></div>

            </div>

            {{-- Admin Reply --}}
            <div>

                <label for="admin-reply" class="form-label">
                    Your Reply *
                </label>

                <textarea id="admin-reply"
                          name="admin_reply"
                          class="form-input article-textarea"
                          rows="10"
                          maxlength="10000"
                          placeholder="Write your reply..."
                          required></textarea>

                <p id="reply-counter" class="article-counter">
                    0 / 10,000 characters
                </p>

            </div>

            <div class="form-warning-box">

                The user will receive a notification when you send
                a new reply or change an existing reply.

            </div>

        </div>

        <div class="modal-footer">

            <button type="button"
                    class="btn-secondary"
                    data-close-dialog="reply-modal">
                Cancel
            </button>

            <button type="submit"
                    id="save-reply"
                    class="btn-primary">
                Send Reply
            </button>

        </div>

    </form>

</dialog>

@endsection

@push('scripts')
    @vite('resources/js/admin/contact-messages.js')
@endpush
