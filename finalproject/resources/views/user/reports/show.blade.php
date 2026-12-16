@extends('user.layouts.app')

@section('title', __('details.title'))
@section('description', __('details.intro'))

@push('styles')
    @vite('resources/css/user/reports.css')
@endpush

@section('content')
    @php
        $t = __('details');
        $statuses = __('history.status');
        $reports = route('user.reports.index');
        $history = route('user.reports.history');
        $bite = $type === 'bite';
        $fields = __('sighting.fields') + __('bite.fields');
        $fields['description'] = $bite ? __('bite.fields.description') : __('sighting.fields.description');
        $photoAlt = $bite ? __('bite.preview') : __('history.photo');
    @endphp
    <div id="report-details" class="rh rd" data-report-type="{{ $type }}" data-report-id="{{ $id }}"
         data-login-url="{{ route('user.login') }}" data-history-url="{{ $history }}" data-storage-url="{{ asset('storage') }}">
        <script type="application/json" id="rd-labels">@json($t)</script>
        <script type="application/json" id="rd-statuses">@json($statuses)</script>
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
                <nav aria-label="{{ $t['title'] }}"><a href="{{ $reports }}"><i data-lucide="home" aria-hidden="true"></i> {{ __('history.reports') }}</a> / <a href="{{ $history }}">{{ __('history.title') }}</a> / <span aria-current="page">{{ $t['title'] }}</span></nav>
                <div class="rh-title">
                    <i data-lucide="file-search" aria-hidden="true"></i>
                    <div>
                        <div class="rh-heading"><h1>{{ $t['title'] }}</h1><span dir="ltr">WILDGUARD — REPORT DETAILS</span></div>
                        <p>{{ $t['intro'] }}</p>
                    </div>
                </div>
            </div>
        </header>

        <div class="site-container rd-body">
            <section id="details-guest" class="rh-panel rh-state" hidden>
                <i data-lucide="lock-keyhole" aria-hidden="true"></i>
                <h2>{{ $t['guest'] }}</h2>
                <a class="btn-primary" href="{{ route('user.login') }}">{{ __('history.login') }}</a>
            </section>
            <div id="details-loading" class="rd-layout" role="status" hidden>
                <span class="sr-only">{{ $t['loading'] }}</span>
                @foreach(['overview','status','content','side'] as $part)
                    <div class="rh-skeleton rh-panel rd-{{ $part }}" aria-hidden="true"></div>
                @endforeach
            </div>
            <section id="details-error" class="rh-panel rh-state" role="alert" hidden>
                <i data-lucide="circle-alert" aria-hidden="true"></i>
                <h2 id="details-error-title"></h2>
                <p id="details-error-message"></p>
                <button type="button" id="details-retry" class="btn-primary"><i data-lucide="refresh-cw" aria-hidden="true"></i> {{ __('history.retry') }}</button>
                <a href="{{ $history }}" class="rh-action"><i data-lucide="arrow-left" aria-hidden="true"></i> {{ $t['back'] }}</a>
            </section>

            <div id="details-workspace" class="rd-layout" hidden>
                <section class="rd-overview rh-panel" data-report-icon="{{ $type }}" data-type="{{ $type }}">
                    <div class="rd-thumbnail">
                        @if($bite)
                            <img src="{{ asset('assets/user/images/reports/first-aid.webp') }}" alt="{{ __('history.firstAid') }}">
                        @else
                            <span id="rd-fallback" role="img" aria-label="{{ __('history.symbol') }}"><i data-lucide="binoculars" aria-hidden="true"></i></span>
                            <img id="rd-photo" alt="{{ $photoAlt }}" hidden>
                        @endif
                    </div>
                    <div>
                        <span class="rh-kind"><i data-lucide="{{ $bite ? 'heart-pulse' : 'binoculars' }}"></i>{{ __("history.$type") }}</span>
                        <h2>{{ $bite ? __('history.injuryTitle') : __('history.sightingTitle') }} · <bdi id="details-creature-type"></bdi></h2>
                        <div class="rh-meta">
                            <span><i data-lucide="calendar-days" aria-hidden="true"></i> {{ $t['created'] }} <bdi data-detail="created_at"></bdi></span>
                            <span><i data-lucide="map-pin" aria-hidden="true"></i> <bdi data-detail="area"></bdi> · <bdi data-detail="governorate"></bdi></span>
                        </div>
                    </div>
                    <div class="rd-reference">
                        <span><i data-lucide="clipboard-list" aria-hidden="true"></i> {{ $t['reference'] }}</span>
                        <strong id="details-reference" dir="ltr"></strong>
                    </div>
                </section>

                <section class="rd-status rh-panel" aria-live="polite">
                    <h2><i data-lucide="clipboard-check" aria-hidden="true"></i> {{ $t['status'] }}</h2>
                    <div id="details-status-summary">
                        <span class="rh-status"><i id="details-status-icon" data-lucide="clock"></i><strong id="details-status-label"></strong></span>
                        <p id="details-status-description"></p>
                    </div>
                </section>

                <div class="rd-content">
                    <div class="rh-panel rd-tabs" role="tablist" aria-label="{{ $t['title'] }}">
                        <button type="button" role="tab" id="rd-info-tab" aria-selected="true" aria-controls="rd-info"><i data-lucide="info" aria-hidden="true"></i> {{ $t['info'] }}</button>
                        <button type="button" role="tab" id="rd-files-tab" aria-selected="false" tabindex="-1" aria-controls="rd-files">
                            <i data-lucide="image" aria-hidden="true"></i> {{ $t['attachments'] }} <span id="rd-count" hidden></span>
                        </button>
                    </div>
                    <div id="rd-info" role="tabpanel" aria-labelledby="rd-info-tab" tabindex="0" class="rh-panel rd-panel">
                        <div class="rd-facts">
                            <section class="rd-block">
                                <h2><i data-lucide="clipboard-list" aria-hidden="true"></i> {{ $bite ? $t['incident'] : $t['sighting'] }}</h2>
                                <dl>
                                    <div><dt><i data-lucide="binoculars" aria-hidden="true"></i> {{ $fields['creature_type'] }}</dt><dd data-detail="creature_type" dir="auto"></dd></div>
                                    @if($bite)
                                        <div><dt><i data-lucide="calendar-days" aria-hidden="true"></i> {{ $fields['incident_date'] }}</dt><dd data-detail="incident_date" dir="auto"></dd></div>
                                    @else
                                        <div><dt><i data-lucide="activity" aria-hidden="true"></i> {{ $fields['quantity'] }}</dt><dd data-detail="quantity" dir="auto"></dd></div>
                                        <div><dt><i data-lucide="calendar-days" aria-hidden="true"></i> {{ $fields['observed_at'] }}</dt><dd data-detail="observed_at" dir="auto"></dd></div>
                                    @endif
                                    <div><dt><i data-lucide="clipboard-check" aria-hidden="true"></i> {{ $fields['description'] }}</dt><dd data-detail="description" dir="auto"></dd></div>
                                </dl>
                            </section>
                            @if($bite)
                                <section class="rd-block">
                                    <h2><i data-lucide="stethoscope" aria-hidden="true"></i> {{ $t['medical'] }}</h2>
                                    <dl>
                                        <div>
                                            <dt><i data-lucide="heart-pulse" aria-hidden="true"></i> {{ __('history.care') }}</dt>
                                            <dd id="details-medical-care" data-care="unknown"><i id="details-medical-icon" data-lucide="circle-help"></i><span id="details-medical-label"></span></dd>
                                        </div>
                                        <div><dt><i data-lucide="activity" aria-hidden="true"></i> {{ $fields['symptoms'] }}</dt><dd data-detail="symptoms" dir="auto"></dd></div>
                                    </dl>
                                    <p class="rd-note">{{ $t['disclaimer'] }}</p>
                                </section>
                            @else
                                <p class="rd-note"><i data-lucide="shield-check" aria-hidden="true"></i> {{ $t['wildlife'] }}</p>
                            @endif
                        </div>
                        <section class="rd-block rd-location">
                            <h2><i data-lucide="map-pin" aria-hidden="true"></i> {{ $bite ? __('bite.place') : __('sighting.place') }}</h2>
                            <dl>
                                <div><dt><i data-lucide="map" aria-hidden="true"></i> {{ $fields['governorate'] }}</dt><dd data-detail="governorate" dir="auto"></dd></div>
                                <div><dt><i data-lucide="map-pin" aria-hidden="true"></i> {{ $fields['area'] }}</dt><dd data-detail="area" dir="auto"></dd></div>
                                <div><dt><i data-lucide="search" aria-hidden="true"></i> {{ $fields['landmark'] }}</dt><dd data-detail="landmark" dir="auto"></dd></div>
                            </dl>
                            <div id="details-map-empty" class="rd-placeholder" hidden><i data-lucide="map-pin-off" aria-hidden="true"></i> {{ $t['noMap'] }}</div>
                            <div id="details-map-wrapper" hidden>
                                <dl>
                                    <div>
                                        <dt><i data-lucide="map-pin" aria-hidden="true"></i> {{ $t['coordinates'] }}</dt>
                                        <dd dir="ltr"><span data-detail="latitude"></span>, <span data-detail="longitude"></span></dd>
                                    </div>
                                </dl>
                                <p id="rd-map-loading" role="status" hidden>{{ __('bite.loading') }}</p>
                                <div id="report-details-map" class="report-map" role="region" aria-label="{{ $t['location'] }}"></div>
                                <p class="rd-note">{{ $t['mapHint'] }}</p>
                            </div>
                            <p id="details-map-error" role="alert" hidden></p>
                        </section>
                    </div>
                    <section id="rd-files" class="rh-panel rd-panel" role="tabpanel" tabindex="0" aria-labelledby="rd-files-tab" hidden>
                        <h2>{{ $bite ? __('bite.injury') : __('sighting.photo') }}</h2>
                        <div id="details-image-empty" class="rd-placeholder" hidden><i data-lucide="image-off" aria-hidden="true"></i> {{ $t['empty'] }}</div>
                        @if($bite)
                            <div id="details-private-image" class="rd-placeholder" hidden>
                                <i data-lucide="lock-keyhole" aria-hidden="true"></i>
                                <h3>{{ $t['private'] }}</h3>
                                <p>{{ $t['notice'] }}</p>
                                <button type="button" class="btn-primary" id="details-show-image"><i data-lucide="eye" aria-hidden="true"></i> {{ $t['show'] }}</button>
                            </div>
                        @endif
                        <p id="details-image-loading" role="status" hidden>{{ $t['photoLoading'] }}</p>
                        <div id="details-image-wrapper" hidden>
                            <img id="details-image" alt="{{ $photoAlt }}">
                            @if($bite)
                                <button id="details-hide-image" type="button" class="btn-secondary"><i data-lucide="eye-off" aria-hidden="true"></i> {{ $t['hide'] }}</button>
                            @else
                                <button id="details-expand-image" type="button" class="btn-secondary"><i data-lucide="maximize-2" aria-hidden="true"></i> {{ $t['expand'] }}</button>
                            @endif
                        </div>
                        <p id="details-image-error" role="alert" hidden></p>
                        @if($bite)
                            <p class="rd-note"><i data-lucide="lock-keyhole" aria-hidden="true"></i> {{ $t['privacy'] }}</p>
                        @endif
                    </section>
                </div>

                <div class="rd-side">
                    <section class="rh-panel">
                        <h2><i data-lucide="history" aria-hidden="true"></i> {{ $t['tracking'] }}</h2>
                        <dl>
                            <div><dt><i data-lucide="calendar-days" aria-hidden="true"></i> {{ $t['created'] }}</dt><dd data-detail="created_at"></dd></div>
                            <div><dt><i data-lucide="activity" aria-hidden="true"></i> {{ $t['status'] }}</dt><dd id="details-status"></dd></div>
                            <div><dt><i data-lucide="clock" aria-hidden="true"></i> {{ __('history.updated') }}</dt><dd data-detail="updated_at"></dd></div>
                            <div><dt><i data-lucide="image" aria-hidden="true"></i> {{ $t['attachments'] }}</dt><dd data-detail="image_status"></dd></div>
                            <div><dt><i data-lucide="map-pin" aria-hidden="true"></i> {{ $t['location'] }}</dt><dd data-detail="location_status"></dd></div>
                        </dl>
                        <button id="details-refresh" class="rd-refresh" type="button"><i data-lucide="refresh-cw" aria-hidden="true"></i> {{ $t['refresh'] }}</button>
                        <p id="details-refresh-error" role="alert" hidden></p>
                    </section>
                    <nav class="rh-panel rd-actions" aria-label="{{ $t['actions'] }}">
                        <h2><i data-lucide="clipboard-list" aria-hidden="true"></i> {{ $t['actions'] }}</h2>
                        <a class="rh-action" href="{{ $history }}"><i data-lucide="arrow-left" aria-hidden="true"></i> {{ $t['back'] }}</a>
                        <a class="btn-primary" href="{{ $reports }}#report-choices"><i data-lucide="plus" aria-hidden="true"></i> {{ __('history.new') }}</a>
                    </nav>
                </div>
            </div>
            @unless($bite)
                <dialog id="details-image-dialog" aria-label="{{ $photoAlt }}">
                    <div>
                        <button id="details-close-dialog" type="button" aria-label="{{ $t['close'] }}"><i data-lucide="x" aria-hidden="true"></i></button>
                        <img id="details-full-image" alt="{{ $photoAlt }}">
                    </div>
                </dialog>
            @endunless
        </div>
    </div>
@endsection

@push('scripts')
    @vite('resources/js/user/reports/show.js')
@endpush
