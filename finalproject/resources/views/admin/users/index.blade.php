
@extends('admin.layouts.app')

@section('title', 'إدارة المستخدمين')

@section('content')

    {{-- Page Heading --}}
    <div class="mb-6 flex flex-wrap items-center
                justify-between gap-4">

        <div>

            <h1 class="text-2xl font-semibold
                       text-heading sm:text-3xl">
                إدارة المستخدمين
            </h1>

            <p class="mt-2 text-sm text-muted">
                إدارة حسابات مستخدمي WildGuard.
            </p>

        </div>

        <button id="add-user-button"
                type="button"
                class="btn-primary">

            <i data-lucide="plus" class="h-5 w-5"></i>

            إضافة مستخدم

        </button>

    </div>


    {{-- =========================================
         Statistics Cards
    ========================================= --}}

    @php

        $statistics = [
            [
                'id' => 'users-total',
                'label' => 'إجمالي المستخدمين',
                'icon' => 'users',
            ],
            [
                'id' => 'users-new-month',
                'label' => 'المستخدمون الجدد هذا الشهر',
                'icon' => 'user-plus',
            ],
            [
                'id' => 'users-verified',
                'label' => 'المستخدمون الذين تم التحقق منهم',
                'icon' => 'user-check',
            ],
            [
                'id' => 'users-deleted',
                'label' => 'المستخدمون المحذوفون',
                'icon' => 'user-x',
            ],
        ];

    @endphp

    @foreach ([array_slice($statistics, 0, 4, true), array_slice($statistics, 4, null, true)] as $groupIndex => $metrics)
    @continue(empty($metrics))
    <section class="{{ $groupIndex === 0 ? 'metric-grid' : 'metric-summary' }}" aria-label="{{ $groupIndex === 0 ? 'الإحصاءات الرئيسية' : 'إحصاءات إضافية' }}">
    @foreach ($metrics as $statistic)
        <div @class([$groupIndex === 0 ? 'dashboard-card statistics-card' : 'metric-inline'])>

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
@endforeach


    {{-- =========================================
         Users Table
    ========================================= --}}

    <section class="dashboard-card">

        {{-- Tabs --}}
        <div class="management-tabs mb-5"
             role="group"
             aria-label="نوع قائمة المستخدمين">

            <button type="button"
                    class="management-tab active"
                    data-user-tab="active"
                    aria-pressed="true">

                <i data-lucide="users" class="h-4 w-4"></i>

                المستخدمون النشطون

            </button>

            <button type="button"
                    class="management-tab"
                    data-user-tab="deleted"
                    aria-pressed="false">

                <i data-lucide="trash-2" class="h-4 w-4"></i>

                المستخدمون المحذوفون

            </button>

        </div>


        {{-- Filters --}}
        <div class="mb-5 flex flex-wrap items-center gap-3">

            {{-- Search --}}
            <div class="relative min-w-0 flex-1 basis-56">

                <i data-lucide="search"
                   class="pointer-events-none absolute
                          start-3 top-1/2 h-5 w-5
                          -translate-y-1/2 text-muted">
                </i>

                <input type="search"
                       id="users-search"
                       class="form-input ps-11"
                       maxlength="255"
                       aria-label="البحث عن مستخدمين"
                       placeholder="ابحث بالاسم أو البريد الإلكتروني أو الهاتف…">

            </div>


            {{-- Active User Filters --}}
            <div id="active-user-filters"
                 class="flex flex-wrap gap-3">

                <select id="verified-filter"
                        class="form-input w-auto"
                        aria-label="التحقق من البريد الإلكتروني">

                    <option value="">جميع حالات التحقق</option>

                    <option value="yes">تم التحقق</option>

                    <option value="no">غير متحقق منه</option>

                </select>

                <select id="account-type-filter"
                        class="form-input w-auto"
                        aria-label="نوع الحساب">

                    <option value="">جميع أنواع الحسابات</option>

                    <option value="email">البريد الإلكتروني</option>

                    <option value="google">Google</option>

                </select>

            </div>


            {{-- Reset Filters --}}
            <button id="reset-filters"
                    type="button"
                    class="btn-secondary">

                <i data-lucide="rotate-ccw"
                   class="h-4 w-4"></i>

                إعادة ضبط

            </button>

        </div>


        {{-- Responsive Table --}}
        <div class="management-table-wrapper">

            <table class="management-table">

                <thead>

                    <tr>

                        <th scope="col">المستخدم</th>

                        <th scope="col">الهاتف</th>

                        <th scope="col"
                            id="account-type-column">
                            نوع الحساب
                        </th>

                        <th scope="col">التحقق</th>

                        <th scope="col"
                            id="creature-count-column">
                            بلاغات الكائنات
                        </th>

                        <th scope="col"
                            id="bite-count-column">
                            بلاغات اللدغات
                        </th>

                        <th scope="col"
                            id="user-date-column">
                            تاريخ الانضمام
                        </th>

                        <th scope="col">الإجراءات</th>

                    </tr>

                </thead>

                <tbody id="users-table-body">

                    <tr>

                        <td colspan="8"
                            class="table-state">

                            جارٍ تحميل المستخدمين…

                        </td>

                    </tr>

                </tbody>

            </table>

        </div>


        {{-- Pagination --}}
        <div class="management-pagination">
            <select id="users-per-page"
                    class="form-input w-auto"
                    aria-label="عدد المستخدمين في الصفحة">

                <option value="10">١٠ لكل صفحة</option>

                <option value="25">٢٥ لكل صفحة</option>

                <option value="50">٥٠ لكل صفحة</option>

                <option value="100">١٠٠ لكل صفحة</option>

            </select>

            <p id="users-pagination-info"
               class="text-sm text-muted">
                جارٍ التحميل…
            </p>

            <nav id="users-pagination"
                 class="pagination-buttons"
                 aria-label="التنقل بين صفحات المستخدمين">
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

                    إضافة مستخدم

                </h2>

                <p id="user-form-description"
                   class="mt-1 text-sm text-muted">

                    إنشاء حساب جديد في WildGuard.

                </p>

            </div>

            <button type="button"
                    class="modal-close"
                    data-close-modal="user-form-modal"
                    aria-label="إغلاق النموذج">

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
                        الاسم الكامل
                        <span class="text-danger">*</span>
                    </label>

                    <input type="text"
                           id="user-name"
                           name="name"
                           class="form-input"
                           maxlength="255"
                           placeholder="أدخل الاسم الكامل"
                           required>

                    <p class="field-error"
                       data-field-error="name"
                       hidden></p>

                </div>


                {{-- Email --}}
                <div>

                    <label for="user-email"
                           class="form-label">
                        عنوان البريد الإلكتروني
                        <span class="text-danger">*</span>
                    </label>

                    <input type="email"
                           dir="ltr"
                           id="user-email"
                           name="email"
                           class="form-input"
                           maxlength="255"
                           placeholder="أدخل عنوان البريد الإلكتروني"
                           required>

                    <p id="google-email-notice"
                       class="mt-2 text-xs text-muted"
                       hidden>

                        يتعذّر تغيير البريد الإلكتروني لحساب مرتبط بـ Google.

                    </p>

                    <p class="field-error"
                       data-field-error="email"
                       hidden></p>

                </div>


                {{-- Phone --}}
                <div>

                    <label for="user-phone"
                           class="form-label">
                        رقم الهاتف
                    </label>

                    <input type="tel"
                           dir="ltr"
                           id="user-phone"
                           name="phone"
                           class="form-input"
                           maxlength="20"
                           placeholder="أدخل رقم الهاتف">

                    <p class="field-error"
                       data-field-error="phone"
                       hidden></p>

                </div>


                {{-- Password Fields: Create Only --}}
                <div id="password-fields" class="space-y-4">

                    <div>

                        <label for="user-password"
                               class="form-label">
                            كلمة المرور
                            <span class="text-danger">*</span>
                        </label>

                        <input type="password"
                               id="user-password"
                               name="password"
                               class="form-input"
                               minlength="8"
                               autocomplete="new-password"
                               placeholder="٨ أحرف على الأقل">

                        <p class="field-error"
                           data-field-error="password"
                           hidden></p>

                    </div>

                    <div>

                        <label for="user-password-confirmation"
                               class="form-label">
                            تأكيد كلمة المرور
                            <span class="text-danger">*</span>
                        </label>

                        <input type="password"
                               id="user-password-confirmation"
                               name="password_confirmation"
                               class="form-input"
                               minlength="8"
                               autocomplete="new-password"
                               placeholder="تأكيد كلمة المرور">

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

                    إلغاء

                </button>

                <button id="save-user-button"
                        type="submit"
                        class="btn-primary">

                    إنشاء المستخدم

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

                    تفاصيل المستخدم

                </h2>

                <p class="mt-1 text-sm text-muted">

                    معلومات الحساب ونشاطه.

                </p>

            </div>

            <button type="button"
                    class="modal-close"
                    data-close-modal="user-details-modal"
                    aria-label="إغلاق تفاصيل المستخدم">

                <i data-lucide="x" class="h-5 w-5"></i>

            </button>

        </div>

        <div id="user-details-content"
             class="modal-body">

            <p class="text-center text-muted">
                جارٍ تحميل تفاصيل المستخدم…
            </p>

        </div>

        <div class="modal-footer">

            <button type="button"
                    class="btn-secondary"
                    data-close-modal="user-details-modal">

                إغلاق

            </button>

        </div>

    </dialog>

@endsection


@push('scripts')

    @vite('resources/js/admin/users.js')

@endpush
