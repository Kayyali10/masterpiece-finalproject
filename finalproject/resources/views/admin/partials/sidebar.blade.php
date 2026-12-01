@php

    $menuGroups = [

        [
            'title' => 'Overview',

            'items' => [
                [
                    'label' => 'Dashboard',
                    'icon' => 'layout-dashboard',
                    'path' => 'admin/dashboard',
                    'ready' => true,
                ],
            ],
        ],

        [
            'title' => 'Management',

            'items' => [
                [
                    'label' => 'Users',
                    'icon' => 'users',
                    'path' => 'admin/users',
                    'ready' => true,
                ],
                [
                    'label' => 'Creature Reports',
                    'icon' => 'clipboard-list',
                    'path' => 'admin/creature-reports',
                    'ready' => true,
                ],
                [
                    'label' => 'Bite Reports',
                    'icon' => 'heart-pulse',
                    'path' => 'admin/bite-reports',
                    'ready' => true,
                ],


                [
                    'label' => 'Species Categories',
                    'icon' => 'layers',
                    'path' => 'admin/species-categories',
                    'ready' => true,
                ],

                [
                    'label' => 'Species',
                    'icon' => 'bug',
                    'path' => 'admin/species',
                    'ready' => true,
                ],
                [
                    'label' => 'Species Articles',
                    'icon' => 'book-open',
                    'path' => 'admin/species-articles',
                    'ready' => true,
                ],
                [
                    'label' => 'Donations',
                    'icon' => 'hand-heart',
                    'path' => 'admin/donations',
                    'ready' => true,
                ],
                [
                    'label' => 'Contact Messages',
                    'icon' => 'mail',
                    'path' => 'admin/contact-messages',
                    'ready' => true,
                ],
            ],
        ],


        [
            'title' => 'store',

            'items' => [

                [
                    'label' => 'Store Dashboard',
                    'icon' => 'chart-no-axes-combined',
                    'path' => 'admin/store-dashboard',
                    'ready' => true,
                ],
                [
                    'label' => 'Product Categories',
                    'icon' => 'layers',
                    'path' => 'admin/product-categories',
                    'ready' => true,
                ],

                [
                    'label' => 'Products',
                    'icon' => 'package',
                    'path' => 'admin/products',
                    'ready' => true,
                ],
                [
                    'label' => 'orders',
                    'icon' => 'shopping-cart',
                    'path' => 'admin/orders',
                    'ready' => true,
                ],
                [
                    'label' => 'Payments',
                    'icon' => 'credit-card',
                    'path' => 'admin/payments',
                    'ready' => true,
                ],

            ],
        ],

    ];

@endphp

<aside id="admin-sidebar" class="admin-sidebar" aria-label="Admin navigation">

    {{-- Logo --}}
    <div class="sidebar-brand">

        <a href="{{ url('/admin/dashboard') }}" class="flex items-center gap-3">

            <div class="flex h-10 w-10 shrink-0 items-center
                        justify-center rounded-xl bg-primary
                        text-xl font-bold text-white">

                W

            </div>

            <span class="sidebar-text whitespace-nowrap
                         text-2xl font-bold text-heading">

                WildGuard

            </span>

        </a>

    </div>

    {{-- Navigation --}}
    <nav class="flex-1 overflow-y-auto overflow-x-hidden px-4 py-6">

        @foreach ($menuGroups as $group)

            <div class="sidebar-group mb-7">

                <h2 class="sidebar-group-title mb-3 px-3
                                   text-xs font-medium uppercase
                                   tracking-wider text-muted">

                    {{ $group['title'] }}

                </h2>

                <ul class="space-y-1">

                    @foreach ($group['items'] as $item)

                        @php
                            $active = request()->is(
                                $item['path'],
                                $item['path'] . '/*'
                            );
                        @endphp

                        <li data-sidebar-item data-label="{{ $item['label'] }}">

                            @if ($item['ready'])

                                <a href="{{ url($item['path']) }}" @if ($active) aria-current="page" @endif
                                    title="{{ $item['label'] }}" class="sidebar-link
                                                           {{ $active ? 'active' : '' }}">

                                    <i data-lucide="{{ $item['icon'] }}" class="h-5 w-5 shrink-0">
                                    </i>

                                    <span class="sidebar-text whitespace-nowrap">

                                        {{ $item['label'] }}

                                    </span>

                                </a>

                            @else

                                <span class="sidebar-link sidebar-link-disabled" aria-disabled="true"
                                    title="Coming soon: {{ $item['label'] }}">

                                    <i data-lucide="{{ $item['icon'] }}" class="h-5 w-5 shrink-0">
                                    </i>

                                    <span class="sidebar-text whitespace-nowrap">

                                        {{ $item['label'] }}

                                    </span>

                                </span>

                            @endif

                        </li>

                    @endforeach

                </ul>

            </div>

        @endforeach

    </nav>

    {{-- Sidebar Footer --}}
    <div class="sidebar-footer border-t border-border p-4">

        <div class="sidebar-text whitespace-nowrap text-center">

            <p class="text-sm font-medium text-heading">
                WildGuard
            </p>

            <p class="text-xs text-muted">
                Admin Panel
            </p>

        </div>

    </div>

</aside>