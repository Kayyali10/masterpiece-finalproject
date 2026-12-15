@extends('user.layouts.app')

@section('title', __('sighting.title'))
@section('description', __('sighting.intro'))

@push('styles')
    @vite('resources/css/user/reports.css')
@endpush

@section('content')
    @php
        $images = asset('assets/user/images');
        $labels = __('sighting.fields') + __('bite.fields');
        $messages = __('sighting.messages') + __('bite.messages');
    @endphp
    <section class="bite-cover sighting-cover" style="--kit: url('{{ $images }}/reports/field-observer.webp'); --land: url('{{ $images }}/hero/hero-poster.webp')">
        <div class="site-container">
            <div class="bite-copy">
                <div class="bite-topline">
                    <span dir="ltr" class="font-english">WILDLIFE SIGHTING REPORT</span>
                    <a href="{{ route('user.reports.index') }}">{{ __('bite.back') }} <i data-lucide="arrow-left"></i></a>
                </div>
                <h1>{{ __('sighting.lead') }} <span>{{ __('sighting.accent') }}</span> {{ __('sighting.tail') }}</h1>
                <p>{{ __('sighting.intro') }}</p>
            </div>
        </div>
    </section>

    <div id="creature-report" class="site-container"
         data-login-url="{{ route('user.login') }}"
         data-history-url="{{ route('user.reports.history') }}"
         data-details-url="{{ route('user.reports.show', ['type' => 'creature', 'id' => 0]) }}">
        <script type="application/json" id="sighting-fields">@json($labels)</script>
        <script type="application/json" id="sighting-messages">@json($messages)</script>
        <section class="sighting-notice" role="note" aria-labelledby="sighting-safety">
            <i data-lucide="binoculars"></i>
            <h2 id="sighting-safety">{{ __('sighting.safety') }}</h2>
            <p>{{ __('sighting.distance') }}</p>
        </section>

        <div id="report-guest" class="report-guest-notice" hidden>
            <span class="icon-box"><i data-lucide="lock-keyhole"></i></span>
            <h2 class="mt-4 text-xl font-bold">{{ __('bite.login_title') }}</h2>
            <p class="mt-2 text-muted">{{ __('bite.login_hint') }}</p>
            <a href="{{ route('user.login') }}" class="btn-primary mt-5">{{ __('bite.login') }}</a>
        </div>

        <div id="report-workspace" class="report-workspace" hidden>
            <div class="report-main">
                <nav class="report-stepper" aria-label="{{ __('bite.progress') }}">
                    @foreach(__('sighting.steps') as $index => $label)
                        <div class="report-step" data-step-indicator="{{ $index }}">
                            <span class="report-step-icon font-english">
                                <span>0{{ $index + 1 }}</span>
                                <i data-lucide="check-circle" class="size-5"></i>
                            </span>
                            <span class="report-step-label">{{ $label }}</span>
                        </div>
                    @endforeach
                </nav>
                <form id="creature-report-form" novalidate>
                    <section class="report-form-card" data-report-step="0">
                        <h2 tabindex="-1"><i data-lucide="clipboard-list"></i>{{ __('sighting.incident') }}</h2>
                        <p>{{ __('sighting.identify') }}</p>
                        <fieldset>
                            <legend class="sr-only">{{ $labels['creature_type'] }}</legend>
                            <div class="report-creature-options">
                                @foreach(['أفعى' => 'snake', 'عقرب' => 'scorpion', 'عنكبوت' => 'spider', 'غير معروف' => 'unknown'] as $value => $kind)
                                    <button type="button" class="report-creature-option" data-creature-type="{{ $value }}" aria-pressed="false">
                                        @if($kind === 'unknown')
                                            <span class="bite-unknown" style="--terrain: url('{{ $images }}/reports/field-observer.webp')"><i data-lucide="circle-help"></i></span>
                                        @else
                                            <img src="{{ $images }}/donations/{{ $kind }}.jpg" alt="">
                                        @endif
                                        <span>{{ __("bite.$kind") }}</span>
                                        <i data-lucide="check-circle" class="bite-tick"></i>
                                    </button>
                                @endforeach
                            </div>
                        </fieldset>
                        <div class="report-location-grid">
                            <div>
                                <label for="creature-type">{{ $labels['creature_type'] }} <span class="text-danger">*</span></label>
                                <input id="creature-type" name="creature_type" type="text" class="form-input" maxlength="150"
                                       placeholder="{{ __('bite.example') }}" aria-describedby="sighting-tip" required>
                                <p class="report-field-error" data-error-for="creature_type" role="alert" hidden></p>
                            </div>
                            <div>
                                <label for="creature-quantity">{{ $labels['quantity'] }} <span class="report-optional">{{ __('bite.optional') }}</span></label>
                                <input id="creature-quantity" name="quantity" type="number" min="1" max="10000" step="1" class="form-input" placeholder="1">
                                <p class="report-field-error" data-error-for="quantity" role="alert" hidden></p>
                            </div>
                        </div>
                        <p class="bite-tip" id="sighting-tip"><i data-lucide="circle-help"></i>{{ __('sighting.tip') }}</p>
                    </section>

                    <section class="report-form-card" data-report-step="1" hidden>
                        <h2 tabindex="-1"><i data-lucide="camera"></i>{{ __('sighting.photo') }} <span class="report-optional">{{ __('bite.optional') }}</span></h2>
                        <p>{{ __('sighting.photo_hint') }}</p>
                        <input id="report-image-input" name="image" type="file" accept="image/jpeg,image/png,image/webp" hidden>
                        <input id="report-camera-input" type="file" accept="image/*" capture="environment" hidden>
                        <div id="report-drop-zone" class="report-drop-zone">
                            <i data-lucide="image-plus" class="report-upload-icon"></i>
                            <strong>{{ __('sighting.attach') }}</strong>
                            <p>{{ __('bite.limits') }}</p>
                            <div class="mt-3 flex flex-wrap justify-center gap-3">
                                <button id="report-browse-image" type="button" class="btn-primary"><i data-lucide="upload"></i>{{ __('bite.browse') }}</button>
                                <button id="report-capture-image" type="button" class="btn-secondary"><i data-lucide="camera"></i>{{ __('bite.capture') }}</button>
                            </div>
                        </div>
                        <p id="sighting-processing" role="status" hidden>{{ __('bite.processing') }}</p>
                        <div id="report-image-preview" class="report-image-preview" hidden>
                            <img id="report-preview-img" alt="{{ __('sighting.preview') }}">
                            <button id="report-remove-image" type="button" class="report-remove-image" aria-label="{{ __('bite.remove') }}"><i data-lucide="x"></i></button>
                            <div class="sighting-scan" aria-hidden="true"></div>
                            <span id="report-image-size" class="report-image-size"></span>
                        </div>
                        <button type="button" id="sighting-change" class="btn-secondary mt-3" hidden><i data-lucide="image-plus"></i>{{ __('sighting.change') }}</button>
                        <p class="report-field-error" data-error-for="image" role="alert" hidden></p>
                        <div class="report-ai-card">
                            <div>
                                <h3><i data-lucide="sparkles"></i>{{ __('sighting.ai') }}</h3>
                                <p>{{ __('sighting.ai_hint') }}</p>
                            </div>
                            <button id="report-ai-button" type="button" class="btn-primary" disabled>
                                <i data-lucide="scan-line"></i>{{ __('sighting.analyze') }}
                            </button>
                        </div>
                        <p id="report-ai-loading" class="report-ai-loading" role="status" hidden>
                            <span class="report-spinner" aria-hidden="true"></span>{{ __('sighting.scanning') }}
                        </p>
                        <div id="report-ai-result" class="report-ai-result" aria-live="polite" hidden>
                            <h3>{{ __('sighting.suggestion') }}</h3>
                            <strong id="report-ai-name" dir="auto"></strong>
                            <em id="report-ai-scientific-name" dir="ltr"></em>
                            <p id="report-ai-disclaimer"></p>
                            <button id="report-use-ai-result" type="button" class="btn-secondary mt-3" hidden>
                                <i data-lucide="check"></i>{{ __('sighting.apply') }}
                            </button>
                        </div>
                        <p id="report-ai-error" class="report-field-error" role="alert" hidden></p>
                    </section>

                    <section class="report-form-card" data-report-step="2" hidden>
                        <h2 tabindex="-1"><i data-lucide="map-pin"></i>{{ __('sighting.place') }}</h2>
                        <p>{{ __('sighting.where') }}</p>
                        <div class="report-location-grid">
                            <div>
                                <label for="report-governorate">{{ $labels['governorate'] }} <span class="text-danger">*</span></label>
                                <select id="report-governorate" name="governorate" class="form-input" required>
                                    <option value="">{{ __('bite.choose') }}</option>
                                    @foreach(__('bite.regions') as $value => $name)
                                        <option value="{{ $value }}">{{ $name }}</option>
                                    @endforeach
                                </select>
                                <p class="report-field-error" data-error-for="governorate" role="alert" hidden></p>
                            </div>
                            <div>
                                <label for="report-area">{{ $labels['area'] }} <span class="text-danger">*</span></label>
                                <input id="report-area" name="area" type="text" class="form-input" maxlength="150" placeholder="{{ __('bite.area_hint') }}" required>
                                <p class="report-field-error" data-error-for="area" role="alert" hidden></p>
                            </div>
                        </div>
                        <label for="report-landmark">{{ $labels['landmark'] }} <span class="report-optional">{{ __('bite.optional') }}</span></label>
                        <input id="report-landmark" name="landmark" type="text" class="form-input" maxlength="255" placeholder="{{ __('bite.near') }}">
                        <p class="report-field-error" data-error-for="landmark" role="alert" hidden></p>
                        <h3>{{ __('bite.pin') }} <span class="report-optional">{{ __('bite.optional') }}</span></h3>
                        <p>{{ __('sighting.pin_hint') }}</p>
                        <p id="sighting-loading" role="status" hidden>{{ __('bite.loading') }}</p>
                        <div id="report-map" class="report-map"></div>
                        <div class="mt-4 flex flex-wrap gap-3">
                            <button id="report-locate" type="button" class="btn-primary"><i data-lucide="locate-fixed"></i>{{ __('bite.locate') }}</button>
                            <button id="report-clear-location" type="button" class="btn-secondary" disabled><i data-lucide="trash-2"></i>{{ __('bite.clear') }}</button>
                        </div>
                        <div class="report-coordinate-grid" aria-live="polite">
                            @foreach(['latitude','longitude'] as $axis)
                                <div class="report-coordinate">
                                    <span>{{ $labels[$axis] }}</span>
                                    <strong id="report-{{ $axis }}-display" dir="ltr">—</strong>
                                    <input id="report-{{ $axis }}" name="{{ $axis }}" type="hidden">
                                    <p class="report-field-error" data-error-for="{{ $axis }}" role="alert" hidden></p>
                                </div>
                            @endforeach
                        </div>
                        <p id="report-map-error" class="report-field-error" role="alert" hidden></p>
                        <p class="report-field-hint">{{ __('bite.map_privacy') }}</p>
                    </section>

                    <section class="report-form-card" data-report-step="3" hidden>
                        <h2 tabindex="-1"><i data-lucide="clipboard-check"></i>{{ __('sighting.review') }}</h2>
                        <p>{{ __('bite.verify') }}</p>
                        <label for="report-observed-at">{{ $labels['observed_at'] }} <span class="report-optional">{{ __('bite.optional') }}</span></label>
                        <input id="report-observed-at" name="observed_at" type="datetime-local" dir="ltr" class="form-input">
                        <p class="report-field-error" data-error-for="observed_at" role="alert" hidden></p>
                        <label for="report-description">{{ $labels['description'] }} <span class="text-danger">*</span></label>
                        <textarea id="report-description" name="description" rows="4" maxlength="10000" class="form-input resize-y"
                                  placeholder="{{ __('sighting.describe') }}" required></textarea>
                        <div class="mt-2 flex justify-between gap-3 text-sm text-muted">
                            <p>{{ __('sighting.avoid') }}</p>
                            <span id="report-description-count" dir="ltr" class="shrink-0">0 / 10000</span>
                        </div>
                        <p class="report-field-error" data-error-for="description" role="alert" hidden></p>
                        <h3>{{ __('bite.summary') }}</h3>
                        @foreach([['creature_type','quantity'], ['image','observed_at'], ['governorate','area','landmark','location'], ['description']] as $group)
                            <dl class="bite-group">
                                @foreach($group as $field)
                                    <div>
                                        <dt>{{ $labels[$field] }}</dt>
                                        <dd dir="auto" data-review="{{ $field }}">—</dd>
                                    </div>
                                @endforeach
                            </dl>
                        @endforeach
                        <label class="report-confirmation">
                            <input id="report-confirmation" type="checkbox" required>
                            <span>{{ __('sighting.confirm') }}</span>
                        </label>
                    </section>

                    <div id="report-error" class="report-error" role="alert" hidden></div>
                    <div class="report-form-navigation">
                        <button id="report-prev" type="button" class="btn-secondary" disabled><i data-lucide="arrow-right"></i>{{ __('bite.prev') }}</button>
                        <span id="report-step-counter" dir="ltr" aria-live="polite">1 / 4</span>
                        <button id="report-next" type="button" class="btn-primary">{{ __('bite.next') }}<i data-lucide="arrow-left"></i></button>
                        <button id="report-submit" type="submit" class="btn-primary" hidden><i data-lucide="send"></i><span>{{ __('bite.messages.submit') }}</span></button>
                    </div>
                </form>
            </div>
            <aside class="report-sidebar">
                <h2><i data-lucide="shield-check"></i>{{ __('bite.before') }}</h2>
                <div class="bite-guide sighting-guide">
                    @foreach(__('sighting.guide') as $icon => [$title, $description])
                        <div>
                            <i data-lucide="{{ $icon }}"></i>
                            <div>
                                <h3>{{ $title }}</h3>
                                <p>{{ $description }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
                <p class="sighting-reminder">{{ __('sighting.reminder') }}</p>
                <img src="{{ $images }}/reports/field-observer.webp" alt="" loading="lazy">
            </aside>
        </div>
        <div id="report-success" class="report-success" tabindex="-1" hidden>
            <span class="report-success-icon"><i data-lucide="check-circle" class="size-12"></i></span>
            <h2 class="mt-4 text-2xl font-bold">{{ __('sighting.success') }}</h2>
            <p class="mx-auto mt-3 max-w-lg text-muted">{{ __('sighting.pending') }}</p>
            <div class="report-success-reference">
                <span>{{ __('bite.reference') }}</span>
                <strong id="report-reference" dir="ltr" class="font-english text-2xl"></strong>
            </div>
            <div class="mt-6 flex flex-wrap justify-center gap-3">
                <a id="report-details-link" class="btn-primary">{{ __('bite.details') }}</a>
                <a href="{{ route('user.reports.history') }}" class="btn-secondary">{{ __('bite.history') }}</a>
                <a href="{{ route('user.reports.index') }}" class="btn-secondary">{{ __('bite.back') }}</a>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    @vite('resources/js/user/reports/creature.js')
@endpush
