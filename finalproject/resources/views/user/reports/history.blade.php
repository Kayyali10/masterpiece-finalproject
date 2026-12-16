@extends('user.layouts.app')

@section('title', __('history.title'))
@section('description', __('history.intro'))

@push('styles')
    @vite('resources/css/user/reports.css')
@endpush

@section('content')
    @php
        $reports = route('user.reports.index');
        $new = $reports.'#report-choices';
        $history = route('user.reports.history');
        $labels = __('history');
    @endphp
    <div id="reports-history" class="rh"
         data-aid="{{ asset('assets/user/images/reports/first-aid.webp') }}"
         data-storage-url="{{ asset('storage') }}"
         data-creature-details-url="{{ route('user.reports.show', ['type' => 'creature', 'id' => 0]) }}"
         data-bite-details-url="{{ route('user.reports.show', ['type' => 'bite', 'id' => 0]) }}">
        <script id="history-labels" type="application/json">@json($labels)</script>
        <svg width="0" height="0" aria-hidden="true" class="absolute">
            <defs>
                <path id="rh-leaf" d="M0 0Q-8-38 56-50Q48-1 0 0M0 0L42-39L2-1"/>
                <g id="rh-sprig" fill="currentColor" fill-rule="evenodd">
                    <path d="M0 144Q80 63 229 38Q88 68 6 144"/>
                    <use href="#rh-leaf" transform="translate(28 117) rotate(-63) scale(.85)"/>
                    <use href="#rh-leaf" transform="translate(62 95) rotate(-16) scale(1.32)"/>
                    <use href="#rh-leaf" transform="translate(64 95) rotate(59) scale(1.18)"/>
                    <use href="#rh-leaf" transform="translate(126 66) rotate(-13) scale(.82)"/>
                    <use href="#rh-leaf" transform="translate(132 63) rotate(55) scale(.9)"/>
                    <use href="#rh-leaf" transform="translate(182 48) rotate(10) scale(.88)"/>
                </g>
            </defs>
        </svg>
        <header class="rh-cover">
            <div class="site-container">
                <svg class="rh-sprig" viewBox="0 0 260 145" aria-hidden="true"><use href="#rh-sprig"/></svg>
                <nav aria-label="{{ $labels['title'] }}"><a href="{{ $reports }}"><i data-lucide="home" aria-hidden="true"></i> {{ $labels['reports'] }}</a> / <span aria-current="page">{{ $labels['title'] }}</span></nav>
                <div class="rh-title">
                    <i data-lucide="clipboard-check" aria-hidden="true"></i>
                    <div>
                        <div class="rh-heading"><h1>{{ $labels['title'] }}</h1><span dir="ltr">WILDGUARD — {{ $labels['title'] }}</span></div>
                        <p>{{ $labels['intro'] }}</p>
                    </div>
                </div>
            </div>
        </header>

        <section id="history-guest" class="rh-state rh-panel" hidden>
            <i data-lucide="lock-keyhole" aria-hidden="true"></i>
            <h2>{{ $labels['guest'] }}</h2>
            <a class="btn-primary" href="{{ route('user.login') }}">{{ $labels['login'] }}</a>
        </section>

        <div id="history-workspace" class="site-container rh-layout" hidden>
            <aside>
                <div class="rh-panel">
                    <div class="rh-profile">
                        <svg class="rh-sprig" viewBox="0 0 260 145" aria-hidden="true"><use href="#rh-sprig"/></svg>
                        <i data-lucide="user" aria-hidden="true"></i>
                        <h2>{{ $labels['welcome'] }}<bdi id="history-name"></bdi></h2>
                    </div>
                    <nav aria-label="{{ $labels['reports'] }}">
                        <a href="{{ $history }}" aria-current="page"><i data-lucide="clipboard-list" aria-hidden="true"></i> {{ $labels['title'] }}</a>
                        <a href="{{ $new }}"><i data-lucide="plus" aria-hidden="true"></i> {{ $labels['new'] }}</a>
                        <a href="{{ $reports }}"><i data-lucide="arrow-left" aria-hidden="true"></i> {{ $labels['back'] }}</a>
                    </nav>
                </div>
                <section class="rh-panel rh-tip">
                    <svg class="rh-sprig" viewBox="0 0 260 145" aria-hidden="true"><use href="#rh-sprig"/></svg>
                    <h2><i data-lucide="lightbulb" aria-hidden="true"></i> {{ $labels['tip'] }}</h2>
                    <p>{{ $labels['tipText'] }}</p>
                </section>
                <section class="rh-panel rh-help">
                    <h2><i data-lucide="headset" aria-hidden="true"></i> {{ $labels['help'] }}</h2>
                    <p>{{ $labels['helpText'] }}</p>
                    <a class="rh-action" href="{{ route('user.home') }}#contact"><i data-lucide="external-link" aria-hidden="true"></i> {{ $labels['contact'] }}</a>
                </section>
            </aside>

            <section class="rh-main" aria-label="{{ $labels['title'] }}">
                <div id="history-statistics" aria-live="polite">
                    @foreach(['total'=>'clipboard-list', 'pending'=>'clock', 'month'=>'calendar-days', 'under_review'=>'hourglass'] as $key=>$icon)
                        <div class="rh-stat">
                            <i data-lucide="{{ $icon }}"></i>
                            <div>{{ $labels['status'][$key] ?? $labels[$key] }}<strong data-stat="{{ $key }}">—</strong></div>
                        </div>
                    @endforeach
                </div>
                <p id="statistics-error" role="alert" hidden>{{ $labels['statisticsError'] }}</p>

                <form id="history-filters" class="rh-panel" role="search">
                    <div class="rh-toolbar">
                        <div class="rh-search">
                            <input type="search" name="search" id="history-search" maxlength="255" placeholder="{{ $labels['search'] }}" aria-label="{{ $labels['search'] }}">
                            <button type="submit" aria-label="{{ $labels['apply'] }}"><i data-lucide="search" aria-hidden="true"></i></button>
                        </div>
                        <select id="history-type" aria-label="{{ $labels['all'] }}">
                            <option value="">{{ $labels['all'] }}</option>
                            <option value="creature">{{ $labels['creature'] }}</option>
                            <option value="bite">{{ $labels['bite'] }}</option>
                        </select>
                        <select id="history-status" name="status" aria-label="{{ $labels['statuses'] }}"></select>
                        <button id="history-reset" type="button"><i data-lucide="rotate-ccw" aria-hidden="true"></i> {{ $labels['reset'] }}</button>
                        <button id="history-advanced-toggle" type="button" aria-expanded="false" aria-controls="history-advanced-filters" title="{{ $labels['advanced'] }}" aria-label="{{ $labels['advanced'] }}"><i data-lucide="sliders-horizontal" aria-hidden="true"></i></button>
                        <button id="history-refresh" type="button" title="{{ $labels['refresh'] }}" aria-label="{{ $labels['refresh'] }}"><i data-lucide="refresh-cw" aria-hidden="true"></i></button>
                        <div class="rh-views">
                            <button type="button" data-view="list" aria-pressed="true" aria-label="{{ $labels['list'] }}"><i data-lucide="list" aria-hidden="true"></i></button>
                            <button type="button" data-view="grid" aria-pressed="false" aria-label="{{ $labels['grid'] }}"><i data-lucide="layout-grid" aria-hidden="true"></i></button>
                        </div>
                    </div>
                    <div id="history-advanced-filters" hidden>
                        <label>{{ $labels['region'] }}
                            <select name="governorate">
                                <option value="">{{ $labels['any'] }}</option>
                                @foreach(__('bite.regions') as $value=>$name)
                                    <option value="{{ $value }}">{{ $name }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label>{{ $labels['name'] }}<input name="creature_type" maxlength="150"></label>
                        <label>{{ $labels['from'] }}<input type="date" name="from_date"></label>
                        <label>{{ $labels['to'] }}<input type="date" name="to_date"></label>
                        <label>{{ $labels['sort'] }}
                            <select id="history-sort" name="sort">
                                <option value="newest">{{ $labels['newest'] }}</option>
                                <option value="oldest">{{ $labels['oldest'] }}</option>
                                <option value="updated">{{ $labels['updated'] }}</option>
                            </select>
                        </label>
                        <label>{{ $labels['size'] }}
                            <select name="per_page">
                                @foreach([5,10,20,50] as $size)
                                    <option value="{{ $size }}">{{ $size }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label id="history-medical-filter" hidden>{{ $labels['care'] }}
                            <select name="received_medical_care" disabled>
                                <option value="">{{ $labels['any'] }}</option>
                                <option value="1">{{ $labels['received'] }}</option>
                                <option value="0">{{ $labels['not_received'] }}</option>
                            </select>
                        </label>
                        <button class="btn-primary" type="submit">{{ $labels['apply'] }}</button>
                        <small>{{ $labels['hint'] }}</small>
                    </div>
                    <p id="history-filter-error" role="alert" hidden>{{ $labels['badDates'] }}</p>
                </form>

                <div id="history-results-panel" tabindex="-1">
                    <div id="history-loading" role="status" hidden>
                        <span class="sr-only">{{ $labels['loading'] }}</span>
                        @for($i=0;$i<5;$i++)
                            <div class="rh-panel rh-skeleton" aria-hidden="true"></div>
                        @endfor
                    </div>
                    <div id="history-error" class="rh-panel rh-state" role="alert" hidden>
                        <i data-lucide="circle-alert" aria-hidden="true"></i>
                        <h2 id="history-error-message"></h2>
                        <button id="history-retry" type="button" class="btn-primary">{{ $labels['retry'] }}</button>
                    </div>
                    <div id="history-empty" class="rh-panel rh-state" hidden>
                        <i data-lucide="clipboard-list" aria-hidden="true"></i>
                        <h2 id="history-empty-title"></h2>
                        <a class="btn-primary" id="history-empty-create" href="{{ $new }}">{{ $labels['new'] }}</a>
                        <button class="btn-primary" id="history-empty-reset" type="button">{{ $labels['reset'] }}</button>
                    </div>
                    <div id="history-results"></div>
                </div>
                <div class="rh-pages">
                    <p id="history-result-count" role="status"></p>
                    <nav class="rh-panel" id="history-pagination" aria-label="{{ $labels['page'] }}" hidden></nav>
                </div>
                <details class="rh-panel rh-insights" hidden>
                    <summary>{{ $labels['insights'] }}</summary>
                    <div id="history-breakdown"></div>
                </details>
            </section>
        </div>

        <template id="history-report-template">
            <article class="rh-panel rh-report">
                <div class="rh-thumb">
                    <img loading="lazy" hidden alt="">
                    <span role="img" aria-label="{{ $labels['symbol'] }}"><i data-lucide="binoculars" aria-hidden="true"></i></span>
                </div>
                <div class="rh-info">
                    <span class="rh-kind"></span>
                    <h2></h2>
                    <div class="rh-meta">
                        <span><i data-lucide="calendar-days" aria-hidden="true"></i> <bdi data-date></bdi></span>
                        <span><i data-lucide="map-pin" aria-hidden="true"></i> <bdi data-location></bdi></span>
                    </div>
                </div>
                <span class="rh-status"></span>
                <a class="rh-action">{{ $labels['details'] }} <i data-lucide="arrow-left" aria-hidden="true"></i></a>
            </article>
        </template>
    </div>
@endsection

@push('scripts')
    @vite('resources/js/user/reports/history.js')
@endpush
