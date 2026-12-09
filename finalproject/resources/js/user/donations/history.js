import api from '../api';

import {
    formatDonationAmount,
    formatDonationDate,
    formatPaymentMethod,
    createElement,
    createStatusBadge
} from './components';


/* =========================================
   Donation History Page
========================================= */

function initializeDonationHistory() {

    const page = document.getElementById('donation-history-page');

    if (!page) return;


    /* Authentication */

    if (!sessionStorage.getItem('user_token')) {

        window.location.replace('/login');

        return;

    }


    /* DOM Elements */

    const $ = (id) => document.getElementById(id);

    const filters = $('donation-filters');

    const list = $('donation-list');

    const loading = $('donation-loading');

    const empty = $('donation-empty');

    const error = $('donation-error');

    const pagination = $('donation-pagination');

    const paginationInfo = $('donation-pagination-info');

    const modal = $('donation-details-modal');


    /* State */

    let currentPage = 1;

    let listController = null;

    let detailsController = null;

    let statisticsController = null;


    /* =====================================
       Statistics
    ===================================== */

    async function loadStatistics() {

        statisticsController?.abort();

        const controller = new AbortController();

        statisticsController = controller;

        const errorElement = $('donation-statistics-error');

        errorElement.hidden = true;

        try {

            const response = await api.get('/donations/statistics', {
                signal: controller.signal
            });

            if (controller.signal.aborted) return;

            const data = response.data.data;

            const paidAmounts = Array.isArray(data.donated_amounts)
                ? data.donated_amounts
                : [];


            $('donation-paid-total').textContent = paidAmounts.length

                ? paidAmounts.map(item =>

                    formatDonationAmount(
                        item.total_amount,
                        item.currency
                    )

                ).join(' / ')

                : '0.000 JOD';


            $('donation-success-count').textContent =
                data.successful_donations;

            $('donation-month-count').textContent =
                data.this_month_donations;

            $('donation-total-count').textContent =
                data.total_donations;

        } catch (requestError) {

            if (controller.signal.aborted) return;

            if (requestError.response?.status === 401) return;

            errorElement.textContent =
                'تعذر تحميل إحصائيات التبرعات. يرجى المحاولة مجددًا.';

            errorElement.hidden = false;

        }

    }


    /* =====================================
       Build Filters
    ===================================== */

    function getFilterParams(pageNumber = 1) {

        const sortOptions = {

            latest: ['created_at', 'desc'],

            oldest: ['created_at', 'asc'],

            highest: ['amount', 'desc'],

            lowest: ['amount', 'asc']

        };

        const [sortBy, sortOrder] =
            sortOptions[$('donation-sort').value]
            || sortOptions.latest;


        return {

            page: pageNumber,

            per_page: 10,

            search:
                $('donation-search').value.trim()
                || undefined,

            payment_status:
                $('donation-status-filter').value
                || undefined,

            date_from:
                $('donation-date-from').value
                || undefined,

            date_to:
                $('donation-date-to').value
                || undefined,

            sort_by: sortBy,

            sort_order: sortOrder

        };

    }


    /* =====================================
       Filter Validation
    ===================================== */

    function validateFilters() {

        const from = $('donation-date-from').value;

        const toInput = $('donation-date-to');

        const to = toInput.value;

        toInput.setCustomValidity('');

        if (from && to && from > to) {

            toInput.setCustomValidity(
                'يجب أن يكون تاريخ النهاية بعد تاريخ البداية أو مساويًا له.'
            );

            toInput.reportValidity();

            return false;

        }

        return true;

    }


    /* =====================================
       Render Donation Card
    ===================================== */

    function renderDonation(donation) {

        const card = createElement(

            'article',

            'flex flex-col gap-4 rounded-xl border border-border bg-surface p-4 transition-colors hover:bg-surface-hover sm:flex-row sm:items-center sm:justify-between'

        );


        /* Donation Information */

        const information = createElement(
            'div',
            'min-w-0 flex-1'
        );

        const amount = createElement(

            'h3',

            'break-words text-lg font-extrabold text-heading',

            formatDonationAmount(
                donation.amount,
                donation.currency
            )

        );

        const date = createElement(

            'p',

            'mt-1 text-xs text-muted',

            formatDonationDate(donation.created_at)

        );

        const reference = createElement(

            'p',

            'mt-2 break-all text-xs text-muted',

            donation.transaction_reference
                ? `المرجع: ${donation.transaction_reference}`
                : `تبرع رقم #${donation.id}`

        );

        information.append(
            amount,
            date,
            reference
        );


        /* Donation Actions */

        const actions = createElement(

            'div',

            'flex flex-wrap items-center gap-3'

        );

        const status = createStatusBadge(
            donation.payment_status
        );

        const detailsButton = createElement(

            'button',

            'btn-secondary text-xs',

            'عرض التفاصيل'

        );

        detailsButton.type = 'button';

        detailsButton.addEventListener('click', () => {

            openDonationDetails(donation.id);

        });


        actions.append(
            status,
            detailsButton
        );

        card.append(
            information,
            actions
        );

        return card;

    }


    /* =====================================
       Pagination
    ===================================== */

    function renderPagination(data) {

        pagination.replaceChildren();

        paginationInfo.textContent = '';

        const pageNumber = Number(data.current_page);

        const lastPage = Number(data.last_page);


        if (data.total > 0) {

            paginationInfo.textContent =
                `عرض ${data.from} - ${data.to} من ${data.total} عملية`;

        }


        if (lastPage <= 1) return;


        function addPageButton(label, target, disabled = false, active = false) {

            const button = createElement(

                'button',

                active

                    ? 'min-w-10 rounded-lg bg-secondary px-3 py-2 text-sm font-bold text-background'

                    : 'min-w-10 rounded-lg border border-border bg-surface px-3 py-2 text-sm text-heading hover:bg-surface-hover',

                label

            );

            button.type = 'button';

            button.disabled = disabled || active;

            if (active) {

                button.setAttribute(
                    'aria-current',
                    'page'
                );

            }

            button.addEventListener('click', () => {

                loadDonations(target);

            });

            pagination.append(button);

        }


        addPageButton(
            'السابق',
            pageNumber - 1,
            pageNumber <= 1
        );


        const start = Math.max(1, pageNumber - 2);

        const end = Math.min(lastPage, pageNumber + 2);

        for (let i = start; i <= end; i++) {

            addPageButton(
                String(i),
                i,
                false,
                i === pageNumber
            );

        }


        addPageButton(
            'التالي',
            pageNumber + 1,
            pageNumber >= lastPage
        );

    }


    /* =====================================
       Load Donations API
    ===================================== */

    async function loadDonations(pageNumber = 1) {

        if (!validateFilters()) return;

        listController?.abort();

        const controller = new AbortController();

        listController = controller;

        currentPage = pageNumber;


        loading.hidden = false;

        empty.hidden = true;

        error.hidden = true;

        list.replaceChildren();

        pagination.replaceChildren();

        paginationInfo.textContent = '';


        try {

            const params = getFilterParams(pageNumber);

            const response = await api.get('/donations', {

                params,

                signal: controller.signal

            });

            if (controller.signal.aborted) return;


            const data = response.data.data;

            const donations = data.data;

            currentPage = Number(data.current_page);


            if (!donations.length) {

                const hasFilters = Boolean(

                    params.search ||

                    params.payment_status ||

                    params.date_from ||

                    params.date_to

                );

                $('donation-empty-title').textContent = hasFilters

                    ? 'لا توجد نتائج مطابقة'

                    : 'لا توجد تبرعات حتى الآن';


                $('donation-empty-description').textContent = hasFilters

                    ? 'جرّب تغيير الفلاتر أو إعادة ضبطها.'

                    : 'يمكنك المشاركة في دعم توفير الأمصال المضادة للسموم من خلال المبادرة.';


                empty.hidden = false;

                return;

            }


            const fragment = document.createDocumentFragment();

            donations.forEach(donation => {

                fragment.append(
                    renderDonation(donation)
                );

            });

            list.append(fragment);

            renderPagination(data);


        } catch (requestError) {

            if (controller.signal.aborted) return;

            if (requestError.response?.status === 401) return;


            $('donation-error-message').textContent =

                requestError.response?.status === 422

                    ? 'يرجى التأكد من صحة الفلاتر المدخلة.'

                    : 'تعذر تحميل سجل التبرعات. يرجى المحاولة مجددًا.';


            error.hidden = false;


        } finally {

            if (listController === controller) {

                loading.hidden = true;

            }

        }

    }


    /* =====================================
       Donation Details API
    ===================================== */

    async function openDonationDetails(id) {

        if (!Number.isSafeInteger(Number(id)) || Number(id) < 1) {

            return;

        }

        detailsController?.abort();

        const controller = new AbortController();

        detailsController = controller;


        const detailsLoading = $('donation-details-loading');

        const detailsContent = $('donation-details-content');

        const detailsError = $('donation-details-error');


        detailsLoading.hidden = false;

        detailsContent.hidden = true;

        detailsError.hidden = true;


        if (!modal.open) {

            modal.showModal();

        }


        try {

            const response = await api.get(

                `/donations/${Number(id)}`,

                {
                    signal: controller.signal
                }

            );

            if (controller.signal.aborted || !modal.open) {

                return;

            }

            const donation = response.data.data;


            $('donation-detail-amount').textContent =

                formatDonationAmount(
                    donation.amount,
                    donation.currency
                );


            $('donation-detail-status').replaceChildren(

                createStatusBadge(donation.payment_status)

            );


            $('donation-detail-id').textContent =
                `#${donation.id}`;


            $('donation-detail-date').textContent =

                formatDonationDate(donation.created_at);


            $('donation-detail-method').textContent =

                formatPaymentMethod(donation.payment_method);


            $('donation-detail-reference').textContent =

                donation.transaction_reference || 'غير متوفر';


            detailsContent.hidden = false;


        } catch (requestError) {

            if (controller.signal.aborted) return;

            if (requestError.response?.status === 401) return;


            detailsError.textContent =

                requestError.response?.status === 404

                    ? 'التبرع غير موجود أو غير متاح.'

                    : 'تعذر تحميل تفاصيل التبرع.';


            detailsError.hidden = false;


        } finally {

            if (detailsController === controller) {

                detailsLoading.hidden = true;

            }

        }

    }


    /* =====================================
       Events
    ===================================== */

    filters.addEventListener('submit', (event) => {

        event.preventDefault();

        loadDonations(1);

    });


    filters.addEventListener('reset', () => {

        $('donation-date-to').setCustomValidity('');

        setTimeout(() => {

            loadDonations(1);

        }, 0);

    });


    $('donation-date-from').addEventListener('input', () => {

        $('donation-date-to').setCustomValidity('');

    });


    $('donation-date-to').addEventListener('input', () => {

        $('donation-date-to').setCustomValidity('');

    });


    $('donation-refresh').addEventListener('click', () => {

        loadStatistics();

        loadDonations(1);

    });


    $('donation-retry').addEventListener('click', () => {

        loadDonations(currentPage);

    });


    modal.addEventListener('close', () => {

        detailsController?.abort();

    });


    /* =====================================
       Initial Loading
    ===================================== */

    loadStatistics();

    loadDonations(1);

}


/* Initialize */

if (document.readyState === 'loading') {

    document.addEventListener(

        'DOMContentLoaded',

        initializeDonationHistory,

        { once: true }

    );

} else {

    initializeDonationHistory();

}