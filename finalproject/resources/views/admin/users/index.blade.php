
@extends('admin.layouts.app')

@section('title', 'Users Management')

@section('content')

    {{-- Page Heading --}}
    <div class="mb-6 flex flex-wrap items-center
                justify-between gap-4">

        <div>

            <h1 class="text-2xl font-semibold
                       text-heading sm:text-3xl">
                Users Management
            </h1>

            <p class="mt-2 text-sm text-muted">
                Manage WildGuard user accounts.
            </p>

        </div>

        <button id="add-user-button"
                type="button"
                class="btn-primary">

            <i data-lucide="plus" class="h-5 w-5"></i>

            Add User

        </button>

    </div>


    {{-- =========================================
         Statistics Cards
    ========================================= --}}

    @php

        $statistics = [
            [
                'id' => 'users-total',
                'label' => 'Total Users',
                'icon' => 'users',
            ],
            [
                'id' => 'users-new-month',
                'label' => 'New This Month',
                'icon' => 'user-plus',
            ],
            [
                'id' => 'users-verified',
                'label' => 'Verified Users',
                'icon' => 'user-check',
            ],
            [
                'id' => 'users-deleted',
                'label' => 'Deleted Users',
                'icon' => 'user-x',
            ],
        ];

    @endphp

    <section class="mb-6 grid grid-cols-1 gap-4
                    sm:grid-cols-2 xl:grid-cols-4">

        @foreach ($statistics as $statistic)

            <div class="dashboard-card statistics-card">

                <div class="statistics-icon">

                    <i data-lucide="{{ $statistic['icon'] }}"
                       class="h-6 w-6"></i>

                </div>

                <p class="mt-4 text-sm text-muted">
                    {{ $statistic['label'] }}
                </p>

                <h2 id="{{ $statistic['id'] }}"
                    class="mt-2 text-3xl font-semibold
                           text-heading tabular-nums">
                    —
                </h2>

            </div>

        @endforeach

    </section>


    {{-- =========================================
         Users Table
    ========================================= --}}

    <section class="dashboard-card">

        {{-- Tabs --}}
        <div class="management-tabs mb-5"
             role="group"
             aria-label="User list type">

            <button type="button"
                    class="management-tab active"
                    data-user-tab="active"
                    aria-pressed="true">

                <i data-lucide="users" class="h-4 w-4"></i>

                Active Users

            </button>

            <button type="button"
                    class="management-tab"
                    data-user-tab="deleted"
                    aria-pressed="false">

                <i data-lucide="trash-2" class="h-4 w-4"></i>

                Deleted Users

            </button>

        </div>


        {{-- Filters --}}
        <div class="mb-5 flex flex-wrap items-center gap-3">

            {{-- Search --}}
            <div class="relative min-w-0 flex-1 basis-56">

                <i data-lucide="search"
                   class="pointer-events-none absolute
                          left-3 top-1/2 h-5 w-5
                          -translate-y-1/2 text-muted">
                </i>

                <input type="search"
                       id="users-search"
                       class="form-input pl-11"
                       maxlength="255"
                       aria-label="Search users"
                       placeholder="Search name, email or phone...">

            </div>


            {{-- Active User Filters --}}
            <div id="active-user-filters"
                 class="flex flex-wrap gap-3">

                <select id="verified-filter"
                        class="form-input w-auto"
                        aria-label="Email verification">

                    <option value="">All Verification Statuses</option>

                    <option value="yes">Verified</option>

                    <option value="no">Unverified</option>

                </select>

                <select id="account-type-filter"
                        class="form-input w-auto"
                        aria-label="Account type">

                    <option value="">All Account Types</option>

                    <option value="email">Email</option>

                    <option value="google">Google</option>

                </select>

            </div>


            {{-- Page Size --}}
            <select id="users-per-page"
                    class="form-input w-auto"
                    aria-label="Users per page">

                <option value="10">10 per page</option>

                <option value="25">25 per page</option>

                <option value="50">50 per page</option>

                <option value="100">100 per page</option>

            </select>


            {{-- Reset Filters --}}
            <button id="reset-filters"
                    type="button"
                    class="btn-secondary">

                <i data-lucide="rotate-ccw"
                   class="h-4 w-4"></i>

                Reset

            </button>

        </div>


        {{-- Responsive Table --}}
        <div class="management-table-wrapper">

            <table class="management-table">

                <thead>

                    <tr>

                        <th scope="col">User</th>

                        <th scope="col">Phone</th>

                        <th scope="col"
                            id="account-type-column">
                            Account Type
                        </th>

                        <th scope="col">Verification</th>

                        <th scope="col"
                            id="creature-count-column">
                            Creature Reports
                        </th>

                        <th scope="col"
                            id="bite-count-column">
                            Bite Reports
                        </th>

                        <th scope="col"
                            id="user-date-column">
                            Joined Date
                        </th>

                        <th scope="col">Actions</th>

                    </tr>

                </thead>

                <tbody id="users-table-body">

                    <tr>

                        <td colspan="8"
                            class="table-state">

                            Loading users...

                        </td>

                    </tr>

                </tbody>

            </table>

        </div>


        {{-- Pagination --}}
        <div class="management-pagination">

            <p id="users-pagination-info"
               class="text-sm text-muted">
                Loading...
            </p>

            <nav id="users-pagination"
                 class="pagination-buttons"
                 aria-label="Users pagination">
            </nav>

        </div>

    </section>


    {{-- =========================================
         Add / Edit User Modal
    ========================================= --}}

    <dialog id="user-form-modal"
            class="management-modal"
            aria-labelledby="user-form-title">

        <div class="modal-header">

            <div>

                <h2 id="user-form-title"
                    class="text-xl font-semibold text-heading">

                    Add User

                </h2>

                <p id="user-form-description"
                   class="mt-1 text-sm text-muted">

                    Create a new WildGuard account.

                </p>

            </div>

            <button type="button"
                    class="modal-close"
                    data-close-modal="user-form-modal"
                    aria-label="Close form">

                <i data-lucide="x" class="h-5 w-5"></i>

            </button>

        </div>


        <form id="user-form">

            <div class="modal-body space-y-4">

                <div id="user-form-error"
                     class="form-error-box"
                     role="alert"
                     hidden>
                </div>


                {{-- Name --}}
                <div>

                    <label for="user-name"
                           class="form-label">
                        Full Name
                        <span class="text-danger">*</span>
                    </label>

                    <input type="text"
                           id="user-name"
                           name="name"
                           class="form-input"
                           maxlength="255"
                           placeholder="Enter full name"
                           required>

                    <p class="field-error"
                       data-field-error="name"
                       hidden></p>

                </div>


                {{-- Email --}}
                <div>

                    <label for="user-email"
                           class="form-label">
                        Email Address
                        <span class="text-danger">*</span>
                    </label>

                    <input type="email"
                           id="user-email"
                           name="email"
                           class="form-input"
                           maxlength="255"
                           placeholder="Enter email address"
                           required>

                    <p id="google-email-notice"
                       class="mt-2 text-xs text-muted"
                       hidden>

                        The email of a Google-linked account
                        cannot be changed.

                    </p>

                    <p class="field-error"
                       data-field-error="email"
                       hidden></p>

                </div>


                {{-- Phone --}}
                <div>

                    <label for="user-phone"
                           class="form-label">
                        Phone Number
                    </label>

                    <input type="tel"
                           id="user-phone"
                           name="phone"
                           class="form-input"
                           maxlength="20"
                           placeholder="Enter phone number">

                    <p class="field-error"
                       data-field-error="phone"
                       hidden></p>

                </div>


                {{-- Password Fields: Create Only --}}
                <div id="password-fields" class="space-y-4">

                    <div>

                        <label for="user-password"
                               class="form-label">
                            Password
                            <span class="text-danger">*</span>
                        </label>

                        <input type="password"
                               id="user-password"
                               name="password"
                               class="form-input"
                               minlength="8"
                               autocomplete="new-password"
                               placeholder="At least 8 characters">

                        <p class="field-error"
                           data-field-error="password"
                           hidden></p>

                    </div>

                    <div>

                        <label for="user-password-confirmation"
                               class="form-label">
                            Confirm Password
                            <span class="text-danger">*</span>
                        </label>

                        <input type="password"
                               id="user-password-confirmation"
                               name="password_confirmation"
                               class="form-input"
                               minlength="8"
                               autocomplete="new-password"
                               placeholder="Confirm password">

                        <p class="field-error"
                           data-field-error="password_confirmation"
                           hidden></p>

                    </div>

                </div>


                {{-- Email Change Warning --}}
                <div id="email-change-warning"
                     class="form-warning-box"
                     hidden>

                    Changing the email will reset verification
                    and revoke the user's existing login tokens.

                </div>

            </div>


            {{-- Modal Actions --}}
            <div class="modal-footer">

                <button type="button"
                        class="btn-secondary"
                        data-close-modal="user-form-modal">

                    Cancel

                </button>

                <button id="save-user-button"
                        type="submit"
                        class="btn-primary">

                    Create User

                </button>

            </div>

        </form>

    </dialog>


    {{-- =========================================
         View User Details Modal
    ========================================= --}}

    <dialog id="user-details-modal"
            class="management-modal management-modal-lg"
            aria-labelledby="user-details-title">

        <div class="modal-header">

            <div>

                <h2 id="user-details-title"
                    class="text-xl font-semibold text-heading">

                    User Details

                </h2>

                <p class="mt-1 text-sm text-muted">

                    Account information and activity.

                </p>

            </div>

            <button type="button"
                    class="modal-close"
                    data-close-modal="user-details-modal"
                    aria-label="Close user details">

                <i data-lucide="x" class="h-5 w-5"></i>

            </button>

        </div>

        <div id="user-details-content"
             class="modal-body">

            <p class="text-center text-muted">
                Loading user details...
            </p>

        </div>

        <div class="modal-footer">

            <button type="button"
                    class="btn-secondary"
                    data-close-modal="user-details-modal">

                Close

            </button>

        </div>

    </dialog>

@endsection


@push('scripts')

    @vite('resources/js/admin/users.js')

@endpush
