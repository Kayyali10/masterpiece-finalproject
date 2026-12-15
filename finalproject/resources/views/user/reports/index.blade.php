@extends('user.layouts.app')

@section('title', __('navigation.reports'))
@section('description', __('reports.intro'))

@push('styles')
    @vite('resources/css/user/reports.css')
@endpush

@section('content')
    @php
        $images = asset('assets/user/images/reports');
        $history = route('user.reports.history');
        $cards = [
            ['bite', 'heart-pulse', 'first-aid', route('user.reports.bite')],
            ['creature', 'binoculars', 'sighting', route('user.reports.creature')],
        ];
        $stepIcons = ['clipboard-list', 'notebook-pen', 'send', 'history'];
    @endphp
    <div class="report-center">
        <section class="report-cover" aria-labelledby="center-title">
            <img class="report-observer" src="{{ $images }}/field-observer.webp"
                 width="1600" height="1071" fetchpriority="high" alt="{{ __('reports.observer') }}">
            <div class="site-container">
                <div class="report-lead">
                    <span class="report-kicker"><i data-lucide="map-pin"></i>{{ __('reports.center') }}</span>
                    <h1 id="center-title">{{ __('reports.title') }} <em>{{ __('reports.highlight') }}</em></h1>
                    <p>{{ __('reports.intro') }}</p>
                    <div class="report-actions">
                        <a href="#report-choices" class="btn-accent">
                            <i data-lucide="clipboard-list"></i>{{ __('reports.start') }}
                        </a>
                        <a href="{{ $history }}" class="btn-secondary">
                            <i data-lucide="history"></i>{{ __('navigation.my_reports') }}
                        </a>
                    </div>
                </div>
                <div class="report-cues" aria-hidden="true">
                    <span><i data-lucide="camera"></i>{{ __('reports.photo') }}</span>
                    <span><i data-lucide="map-pin"></i>{{ __('reports.place') }}</span>
                    <span><i data-lucide="shield-check"></i>{{ __('reports.safety') }}</span>
                </div>
            </div>
        </section>

        <div class="site-container">
            <aside class="report-emergency" aria-labelledby="emergency-heading">
                <i data-lucide="heart-pulse"></i>
                <div>
                    <h2 id="emergency-heading">{{ __('reports.urgent') }}</h2>
                    <p>{{ __('reports.warning') }}</p>
                </div>
            </aside>

            <section id="report-choices" tabindex="-1" aria-labelledby="choice-heading">
                <header>
                    <span class="report-kicker">{{ __('reports.choose') }}</span>
                    <h2 id="choice-heading">{{ __('reports.question') }}</h2>
                </header>
                <div class="report-options">
                    @foreach ($cards as [$type, $icon, $photo, $url])
                        <article class="report-choice" data-reveal>
                            <div class="choice-photo">
                                <img src="{{ $images }}/{{ $photo }}.webp" alt="{{ __("reports.$type.alt") }}" loading="lazy">
                            </div>
                            <div class="choice-copy">
                                <h3><i data-lucide="{{ $icon }}"></i>{{ __("reports.$type.title") }}</h3>
                                <p>{{ __("reports.$type.text") }}</p>
                                <ul>
                                    @foreach (__("reports.$type.fields") as $field)
                                        <li><i data-lucide="check-circle"></i>{{ $field }}</li>
                                    @endforeach
                                </ul>
                                <a class="btn-primary" href="{{ $url }}">
                                    {{ __("reports.$type.action") }}<i data-lucide="arrow-left"></i>
                                </a>
                            </div>
                        </article>
                    @endforeach
                </div>
                <p class="report-distance"><i data-lucide="shield-check"></i>{{ __('reports.distance') }}</p>
            </section>

            <section class="report-journey" data-reveal>
                <h2>{{ __('reports.process') }}</h2>
                <ol>
                    @foreach (__('reports.steps') as [$title, $description])
                        <li>
                            <span><i data-lucide="{{ $stepIcons[$loop->index] }}"></i><b>0{{ $loop->iteration }}</b></span>
                            <h3>{{ $title }}</h3>
                            <p>{{ $description }}</p>
                        </li>
                    @endforeach
                </ol>
            </section>
        </div>

        <section class="report-impact" data-reveal>
            <img src="{{ asset('assets/user/images/hero/hero-poster.webp') }}" alt="" loading="lazy" width="1280" height="720">
            <div class="site-container">
                <h2>{{ __('reports.impact') }}</h2>
                <p>{{ __('reports.contribution') }}</p>
                <ul>
                    @foreach (['community' => 'users', 'distribution' => 'map-pin', 'safety' => 'shield-check'] as $benefit => $icon)
                        <li><i data-lucide="{{ $icon }}"></i>{{ __("reports.$benefit") }}</li>
                    @endforeach
                </ul>
            </div>
        </section>

        <div class="site-container">
            <section class="report-follow" data-reveal>
                <div>
                    <h2>{{ __('reports.track') }}</h2>
                    <p>{{ __('reports.history') }}</p>
                    <a class="btn-primary" href="{{ $history }}">
                        {{ __('reports.go') }}<i data-lucide="arrow-left"></i>
                    </a>
                </div>
                <figure>
                    <img src="{{ $images }}/my-reports.webp" width="1012" height="538" loading="lazy"
                         alt="{{ __('reports.preview') }}">
                    <figcaption>{{ __('reports.preview') }}</figcaption>
                </figure>
            </section>

            <section class="report-questions" data-reveal>
                <div>
                    <h2>{{ __('reports.faq') }}</h2>
                    @foreach (__('reports.answers') as [$question, $answer])
                        <details>
                            <summary>{{ $question }}<i data-lucide="chevron-down"></i></summary>
                            <p>{{ $answer }}</p>
                        </details>
                    @endforeach
                </div>
                <img loading="lazy" src="{{ asset('assets/user/images/donations/scorpion.jpg') }}" alt="{{ __('reports.faq_image') }}">
            </section>
        </div>
    </div>
@endsection

@push('scripts')
    @vite('resources/js/user/reports/index.js')
@endpush
