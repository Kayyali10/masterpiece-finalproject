
@extends('admin.layouts.app')

@section('title', 'Dashboard')

@section('content')

    {{-- =========================================
         Page Heading
    ========================================= --}}

    <div class="mb-6 flex flex-wrap items-center
                justify-between gap-4">

        <div>

            <h1 class="text-2xl font-semibold
                       text-heading sm:text-3xl">

                Dashboard Overview

            </h1>

            <p id="welcome-message"
               class="mt-2 text-sm text-muted">

                Welcome back, Admin!

            </p>

        </div>

        <div class="flex items-center gap-2
                    text-sm text-muted">

            <i data-lucide="calendar"
               class="h-4 w-4"></i>

            <span>{{ now()->format('F d, Y') }}</span>

        </div>

    </div>


    {{-- =========================================
         Statistics Cards
    ========================================= --}}

    @php

        $statisticsCards = [

            [
                'id' => 'total-users',
                'label' => 'Total Users',
                'icon' => 'users',
                'detail' => 'users-detail',
            ],

            [
                'id' => 'total-creature-reports',
                'label' => 'Creature Reports',
                'icon' => 'clipboard-list',
                'detail' => 'creature-reports-detail',
            ],

            [
                'id' => 'total-bite-reports',
                'label' => 'Bite Reports',
                'icon' => 'heart-pulse',
                'detail' => 'bite-reports-detail',
            ],

            [
                'id' => 'total-donations',
                'label' => 'Donation Transactions',
                'icon' => 'hand-heart',
                'detail' => 'donations-detail',
            ],

            [
                'id' => 'total-species',
                'label' => 'Total Species',
                'icon' => 'bug',
                'detail' => 'species-detail',
            ],

            [
                'id' => 'total-articles',
                'label' => 'Species Articles',
                'icon' => 'book-open',
                'detail' => 'articles-detail',
            ],

        ];

    @endphp

    <section class="mb-6 grid grid-cols-1 gap-4
                    sm:grid-cols-2 xl:grid-cols-3
                    2xl:grid-cols-6">

        @foreach ($statisticsCards as $card)

            <div class="dashboard-card statistics-card">

                <div class="statistics-icon">

                    <i data-lucide="{{ $card['icon'] }}"
                       class="h-6 w-6">
                    </i>

                </div>

                <p class="mt-4 text-sm text-muted">

                    {{ $card['label'] }}

                </p>

                <h2 id="{{ $card['id'] }}"
                    class="mt-2 text-3xl font-semibold
                           text-heading tabular-nums">

                    —

                </h2>

                <p id="{{ $card['detail'] }}"
                   class="mt-3 text-xs text-muted">

                    Loading statistics...

                </p>

            </div>

        @endforeach

    </section>


    {{-- =========================================
         Reports Analytics
    ========================================= --}}

    <section class="dashboard-card mb-6">

        <div class="mb-5 flex flex-wrap items-center
                    justify-between gap-3">

            <div>

                <h2 class="text-lg font-semibold text-heading">

                    Reports Analytics

                </h2>

                <p class="mt-1 text-sm text-muted">

                    Monthly creature and bite reports

                </p>

            </div>

            <span class="dashboard-period">

                Last 6 Months

            </span>

        </div>

        <div id="reports-chart"
             class="dashboard-chart"
             aria-label="Monthly reports chart">
        </div>

    </section>


    {{-- =========================================
         Distribution Charts
    ========================================= --}}

    <section class="mb-6 grid grid-cols-1 gap-6
                    xl:grid-cols-3">

        {{-- Reports Distribution --}}

        <div class="dashboard-card">

            <h2 class="text-lg font-semibold text-heading">

                Reports Distribution

            </h2>

            <p class="mt-1 text-sm text-muted">

                Creature and bite reports

            </p>

            <div id="reports-distribution-chart"
                 class="dashboard-chart mt-5">
            </div>

        </div>


        {{-- Species Categories --}}

        <div class="dashboard-card">

            <h2 class="text-lg font-semibold text-heading">

                Species Categories

            </h2>

            <p class="mt-1 text-sm text-muted">

                Species distribution by category

            </p>

            <div id="species-chart"
                 class="dashboard-chart mt-5">
            </div>

        </div>


        {{-- Donation Status --}}

        <div class="dashboard-card">

            <h2 class="text-lg font-semibold text-heading">

                Donation Status

            </h2>

            <p class="mt-1 text-sm text-muted">

                Transactions by payment status

            </p>

            <div id="donation-status-chart"
                 class="dashboard-chart mt-5">
            </div>

        </div>

    </section>


    {{-- =========================================
         User Growth & Monthly Donations
    ========================================= --}}

    <section class="mb-6 grid grid-cols-1 gap-6
                    xl:grid-cols-2">

        {{-- User Growth --}}

        <div class="dashboard-card">

            <h2 class="text-lg font-semibold text-heading">

                User Growth

            </h2>

            <p class="mt-1 text-sm text-muted">

                Monthly registrations — last 6 months

            </p>

            <div id="users-chart"
                 class="dashboard-chart mt-5">
            </div>

        </div>


        {{-- Monthly Donations --}}

        <div class="dashboard-card">

            <h2 class="text-lg font-semibold text-heading">

                Monthly Donations

            </h2>

            <p class="mt-1 text-sm text-muted">

                Donation transactions — all statuses

            </p>

            <div id="donations-chart"
                 class="dashboard-chart mt-5">
            </div>

        </div>

    </section>


    {{-- =========================================
         Successful Donations
    ========================================= --}}

    <section class="dashboard-card mb-6">

        <div class="flex items-center gap-4">

            <div class="statistics-icon">

                <i data-lucide="hand-heart"
                   class="h-6 w-6">
                </i>

            </div>

            <div>

                <h2 class="text-lg font-semibold text-heading">

                    Successful Donations

                </h2>

                <p class="mt-1 text-sm text-muted">

                    Total paid amounts by currency

                </p>

            </div>

        </div>

        <div id="donation-amounts"
             class="mt-5 grid grid-cols-1 gap-4
                    sm:grid-cols-2 xl:grid-cols-4">

            <p class="text-sm text-muted">

                Loading amounts...

            </p>

        </div>

    </section>


    {{-- =========================================
         Recent Activities
    ========================================= --}}

    <section class="dashboard-card">

        <div class="mb-5">

            <h2 class="text-lg font-semibold text-heading">

                Recent Activities

            </h2>

            <p class="mt-1 text-sm text-muted">

                Latest activities across WildGuard

            </p>

        </div>

        <div id="recent-activities"
             class="divide-y divide-border">

            <p class="py-8 text-center text-sm text-muted">

                Loading recent activities...

            </p>

        </div>

    </section>

@endsection


@push('scripts')

    @vite('resources/js/admin/dashboard.js')

@endpush
