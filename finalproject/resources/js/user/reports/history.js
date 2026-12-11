
import api from '../api';

import {
    createIcons,
    ArrowRight,
    ArrowLeft,
    History,
    LockKeyhole,
    RefreshCw,
    ClipboardList,
    Binoculars,
    HeartPulse,
    Clock,
    Search,
    CalendarDays,
    ChartPie,
    ChartBar,
    CheckCircle,
    CircleX,
    CircleHelp,
    Plus,
    SlidersHorizontal,
    ChevronDown,
    ChevronRight,
    ChevronLeft,
    RotateCcw,
    CircleAlert,
    MapPin,
    Calendar,
    Image
} from 'lucide';

const icons = {
    ArrowRight,
    ArrowLeft,
    History,
    LockKeyhole,
    RefreshCw,
    ClipboardList,
    Binoculars,
    HeartPulse,
    Clock,
    Search,
    CalendarDays,
    ChartPie,
    ChartBar,
    CheckCircle,
    CircleX,
    CircleHelp,
    Plus,
    SlidersHorizontal,
    ChevronDown,
    ChevronRight,
    ChevronLeft,
    RotateCcw,
    CircleAlert,
    MapPin,
    Calendar,
    Image
};

const $ = id => document.getElementById(id);

const root = $('reports-history');
const filtersForm = $('history-filters');

const tabs = [
    ...root.querySelectorAll('[data-history-tab]')
];

const STATUS_LABELS = {
    pending: 'قيد الانتظار',
    under_review: 'قيد المراجعة',
    confirmed: 'تم التأكيد',
    rejected: 'مرفوض',
    resolved: 'تمت المعالجة',
    reviewed: 'تمت المراجعة',
    closed: 'مغلق'
};

const REPORT_TYPES = {
    creature: {
        endpoint: '/creature-reports',
        label: 'بلاغ مشاهدة',
        icon: 'binoculars',

        statuses: [
            'pending',
            'under_review',
            'confirmed',
            'rejected',
            'resolved'
        ]
    },

    bite: {
        endpoint: '/bite-reports',
        label: 'بلاغ لدغ',
        icon: 'heart-pulse',

        statuses: [
            'pending',
            'under_review',
            'reviewed',
            'closed'
        ]
    }
};

const state = {
    activeType: 'creature',
    currentPage: 1,
    lastPage: 1,

    filters: {},

    statistics: {
        creature: null,
        bite: null
    },

    loading: false,
    statisticsLoading: false
};

let reportsController = null;
let statisticsController = null;

let reportsRequestId = 0;
let statisticsRequestId = 0;

/* =========================================
   Helpers
========================================= */

function refreshIcons() {
    createIcons({ icons });
}

function isLoggedIn() {
    return Boolean(
        sessionStorage.getItem('user_token')
    );
}

function setText(id, value) {
    const element = $(id);

    if (element) {
        element.textContent = value ?? '';
    }
}

function getCount(value) {
    const number = Number(value);

    return Number.isFinite(number) && number >= 0
        ? Math.trunc(number)
        : 0;
}

function formatNumber(value) {
    return new Intl.NumberFormat('en-US')
        .format(getCount(value));
}

function getStatusLabel(status) {
    return Object.hasOwn(STATUS_LABELS, status)
        ? STATUS_LABELS[status]
        : 'غير محدد';
}

function formatDate(value, includeTime = false) {
    if (!value) return 'غير محدد';

    const date = new Date(value);

    if (Number.isNaN(date.getTime())) {
        return 'غير محدد';
    }

    const options = {
        dateStyle: 'medium',
        timeZone: 'Asia/Amman'
    };

    if (includeTime) {
        options.timeStyle = 'short';
    }

    return new Intl.DateTimeFormat(
        'ar-JO',
        options
    ).format(date);
}

function isCanceled(error) {
    return (
        error.code === 'ERR_CANCELED' ||
        error.name === 'CanceledError' ||
        error.name === 'AbortError'
    );
}

/* =========================================
   Authentication
========================================= */

function initializeAuthentication() {
    const authenticated = isLoggedIn();

    $('history-guest').hidden = authenticated;
    $('history-workspace').hidden = !authenticated;

    return authenticated;
}

/* =========================================
   Statistics
========================================= */

function setStatistic(key, value) {
    const element = root.querySelector(
        `[data-stat="${key}"]`
    );

    if (!element) return;

    element.textContent = value === null
        ? '—'
        : formatNumber(value);
}

function setTabCount(type, value) {
    const element = root.querySelector(
        `[data-tab-count="${type}"]`
    );

    if (!element) return;

    element.textContent = value === null
        ? '—'
        : formatNumber(value);
}

function setStatisticsLoading(loading) {
    state.statisticsLoading = loading;

    $('history-statistics').setAttribute(
        'aria-busy',
        String(loading)
    );

    updateRefreshButton();
}

function showStatisticsError(message) {
    setText('statistics-error', message);

    $('statistics-error').hidden = false;
}

function clearStatisticsError() {
    $('statistics-error').hidden = true;

    setText('statistics-error', '');
}

function sumStatistics(creatureValue, biteValue) {
    if (
        !state.statistics.creature ||
        !state.statistics.bite
    ) {
        return null;
    }

    return getCount(creatureValue) +
        getCount(biteValue);
}

function renderStatisticsOverview() {
    const creature = state.statistics.creature;
    const bite = state.statistics.bite;

    setStatistic(
        'creature',
        creature ? creature.total_reports : null
    );

    setStatistic(
        'bite',
        bite ? bite.total_reports : null
    );

    setStatistic(
        'total',
        sumStatistics(
            creature?.total_reports,
            bite?.total_reports
        )
    );

    setStatistic(
        'pending',
        sumStatistics(
            creature?.by_status?.pending,
            bite?.by_status?.pending
        )
    );

    setStatistic(
        'under_review',
        sumStatistics(
            creature?.by_status?.under_review,
            bite?.by_status?.under_review
        )
    );

    setStatistic(
        'this_month',
        sumStatistics(
            creature?.this_month_reports,
            bite?.this_month_reports
        )
    );

    setTabCount(
        'creature',
        creature ? creature.total_reports : null
    );

    setTabCount(
        'bite',
        bite ? bite.total_reports : null
    );
}

/* =========================================
   Statistics Progress Bars
========================================= */

function createBreakdownItem(
    label,
    count,
    total,
    status = null
) {
    const safeCount = getCount(count);
    const safeTotal = getCount(total);

    const percentage = safeTotal > 0
        ? Math.min(100, safeCount / safeTotal * 100)
        : 0;

    const item = document.createElement('div');

    item.className = 'history-breakdown-item';

    const heading = document.createElement('div');

    heading.className =
        'history-breakdown-heading';

    const labelElement =
        document.createElement('span');

    labelElement.className =
        'history-breakdown-label';

    labelElement.textContent = label;

    const valueElement =
        document.createElement('span');

    valueElement.className =
        'history-breakdown-value';

    valueElement.textContent =
        `${formatNumber(safeCount)} (${Math.round(percentage)}%)`;

    heading.append(
        labelElement,
        valueElement
    );

    const track = document.createElement('div');

    track.className = 'history-progress-track';

    const fill = document.createElement('div');

    fill.className = 'history-progress-fill';

    if (status) {
        fill.dataset.status = status;
    }

    fill.style.width = `${percentage}%`;

    track.setAttribute('role', 'progressbar');

    track.setAttribute('aria-label', label);

    track.setAttribute('aria-valuemin', '0');
    track.setAttribute('aria-valuemax', '100');

    track.setAttribute(
        'aria-valuenow',
        String(Math.round(percentage))
    );

    track.setAttribute(
        'aria-valuetext',
        `${safeCount} من أصل ${safeTotal}`
    );

    track.appendChild(fill);

    item.append(heading, track);

    return item;
}

function renderBreakdownMessage(container, message) {
    container.replaceChildren();

    const element = document.createElement('p');

    element.className =
        'history-breakdown-empty';

    element.textContent = message;

    container.appendChild(element);
}

function renderStatusBreakdown(statistics) {
    const container = $('history-status-breakdown');

    container.replaceChildren();

    if (!statistics) {
        renderBreakdownMessage(
            container,
            state.statisticsLoading
                ? 'جاري تحميل الإحصائيات...'
                : 'تعذر استرجاع الإحصائيات.'
        );

        return;
    }

    const total = getCount(statistics.total_reports);

    if (!total) {
        renderBreakdownMessage(
            container,
            'لا توجد بلاغات لعرض إحصائياتها حتى الآن.'
        );

        return;
    }

    const statuses =
        REPORT_TYPES[state.activeType].statuses;

    const fragment =
        document.createDocumentFragment();

    statuses.forEach(status => {
        fragment.appendChild(
            createBreakdownItem(
                getStatusLabel(status),
                statistics.by_status?.[status] ?? 0,
                total,
                status
            )
        );
    });

    container.appendChild(fragment);
}

function renderCreatureBreakdown(statistics) {
    const container =
        $('history-creature-breakdown');

    container.replaceChildren();

    if (!statistics) {
        renderBreakdownMessage(
            container,
            state.statisticsLoading
                ? 'جاري تحميل الإحصائيات...'
                : 'تعذر استرجاع الإحصائيات.'
        );

        return;
    }

    const creatures = Array.isArray(
        statistics.by_creature_type
    )
        ? statistics.by_creature_type
        : [];

    const total = getCount(statistics.total_reports);

    if (!creatures.length || !total) {
        renderBreakdownMessage(
            container,
            'لا توجد بيانات كافية عن أنواع الكائنات.'
        );

        return;
    }

    const sorted = [...creatures].sort(
        (a, b) => getCount(b.total) -
            getCount(a.total)
    );

    const topCreatures = sorted.slice(0, 5);

    const fragment =
        document.createDocumentFragment();

    topCreatures.forEach(creature => {
        fragment.appendChild(
            createBreakdownItem(
                creature.creature_type || 'غير معروف',
                creature.total,
                total
            )
        );
    });

    const remainingCount = sorted
        .slice(5)
        .reduce(
            (sum, creature) =>
                sum + getCount(creature.total),
            0
        );

    if (remainingCount > 0) {
        fragment.appendChild(
            createBreakdownItem(
                'كائنات أخرى',
                remainingCount,
                total
            )
        );
    }

    container.appendChild(fragment);
}

function renderMedicalStatistics(statistics) {
    const container =
        $('history-medical-statistics');

    container.hidden =
        state.activeType !== 'bite';

    if (container.hidden) return;

    const medicalCare = statistics?.medical_care;

    ['received', 'not_received', 'unknown']
        .forEach(key => {
            const element = container.querySelector(
                `[data-medical-stat="${key}"]`
            );

            if (!element) return;

            element.textContent = medicalCare
                ? formatNumber(medicalCare[key])
                : '—';
        });
}

function renderSelectedStatistics() {
    const statistics =
        hasActiveFilters() ? state.statistics.filtered : state.statistics[state.activeType];

    renderStatusBreakdown(statistics);
    renderCreatureBreakdown(statistics);
    renderMedicalStatistics(statistics);
}

/* =========================================
   Fetch Statistics
========================================= */

async function loadStatistics() {
    if (!isLoggedIn()) return;

    statisticsController?.abort();

    statisticsController = new AbortController();

    const signal = statisticsController.signal;

    const requestId = ++statisticsRequestId;

    clearStatisticsError();
    setStatisticsLoading(true);
    renderSelectedStatistics();

    try {
        const types = ['creature', 'bite'];
        const requests = types.map(type => api.get('/' + type + '-reports/statistics', { signal }));
        if (hasActiveFilters()) {
            types.push('filtered');
            requests.push(api.get('/' + state.activeType + '-reports/statistics', { params: state.filters, signal }));
        }
        const results = await Promise.allSettled(requests);

        if (requestId !== statisticsRequestId) {
            return;
        }

        let failed = 0;

        results.forEach((result, index) => {
            const type = types[index];

            if (
                result.status === 'fulfilled' &&
                result.value.data?.success &&
                result.value.data?.data &&
                typeof result.value.data.data === 'object' &&
                'total_reports' in result.value.data.data
            ) {
                state.statistics[type] =
                    result.value.data.data;

            } else {
                state.statistics[type] = null;

                failed++;
            }
        });

        if (failed > 0) {
            showStatisticsError(
                failed === 2
                    ? 'تعذر تحميل الإحصائيات. يمكنك تحديث البيانات وإعادة المحاولة.'
                    : 'تعذر تحميل بعض الإحصائيات. يتم عرض البيانات المتاحة فقط.'
            );
        }

    } catch (error) {
        if (
            requestId !== statisticsRequestId ||
            isCanceled(error)
        ) {
            return;
        }

        showStatisticsError(
            'حدث خطأ أثناء استرجاع الإحصائيات.'
        );

    } finally {
        if (requestId === statisticsRequestId) {
            setStatisticsLoading(false);

            renderStatisticsOverview();
            renderSelectedStatistics();
        }
    }
}

/* =========================================
   Filters
========================================= */

function showFilterError(message) {
    setText('history-filter-error', message);

    $('history-filter-error').hidden = false;
}

function clearFilterError() {
    $('history-filter-error').hidden = true;

    setText('history-filter-error', '');
}

function updateStatusOptions() {
    const select = $('history-status');

    select.replaceChildren(
        new Option('جميع الحالات', '')
    );

    REPORT_TYPES[state.activeType]
        .statuses
        .forEach(status => {
            select.appendChild(
                new Option(
                    getStatusLabel(status),
                    status
                )
            );
        });
}

function updateTypeFilters() {
    const isBite = state.activeType === 'bite';

    $('history-medical-filter').hidden = !isBite;
    $('history-medical-care').disabled = !isBite;

    if (!isBite) {
        $('history-medical-care').value = '';
    }

    setText(
        'history-date-hint',
        isBite
            ? 'الفلترة حسب تاريخ حدوث اللدغ أو اللسع.'
            : 'الفلترة حسب تاريخ تقديم بلاغ المشاهدة.'
    );
}

function getFilters() {
    const formData = new FormData(filtersForm);

    const filters = {};

    const fields = [
        'search',
        'status',
        'governorate',
        'creature_type',
        'from_date',
        'to_date'
    ];

    fields.forEach(field => {
        const value = String(
            formData.get(field) ?? ''
        ).trim();

        if (value !== '') {
            filters[field] = value;
        }
    });

    const perPage = Number(
        formData.get('per_page')
    );

    filters.per_page =
        [10, 20, 50].includes(perPage)
            ? perPage
            : 10;

    const sort = $('history-sort').value;

    filters.sort_by = sort === 'updated'
        ? 'updated_at'
        : 'created_at';

    filters.sort_order = sort === 'oldest'
        ? 'asc'
        : 'desc';

    if (state.activeType === 'bite') {
        const medicalCare = String(
            formData.get('received_medical_care') ?? ''
        );

        if (['0', '1'].includes(medicalCare)) {
            filters.received_medical_care =
                medicalCare;
        }
    }

    return filters;
}

function validateFilters(filters) {
    clearFilterError();

    if (
        filters.from_date &&
        filters.to_date &&
        filters.from_date > filters.to_date
    ) {
        showFilterError(
            'يجب أن يكون تاريخ النهاية مساويًا لتاريخ البداية أو بعده.'
        );

        return false;
    }

    if (filters.search?.length > 255) {
        showFilterError(
            'يجب ألا يتجاوز نص البحث 255 حرفًا.'
        );

        return false;
    }

    if (filters.creature_type?.length > 150) {
        showFilterError(
            'يجب ألا يتجاوز اسم الكائن 150 حرفًا.'
        );

        return false;
    }

    return true;
}

function hasActiveFilters() {
    const fields = [
        'search',
        'status',
        'governorate',
        'creature_type',
        'from_date',
        'to_date',
        'received_medical_care'
    ];

    return fields.some(
        key => state.filters[key] !== undefined &&
            state.filters[key] !== ''
    );
}

function applyFilters() {
    const filters = getFilters();

    if (!validateFilters(filters)) return;

    state.filters = filters;
    state.currentPage = 1;

    loadReports(1);
    loadStatistics();
}

function resetFilters(load = true) {
    filtersForm.reset();

    updateStatusOptions();
    updateTypeFilters();

    clearFilterError();

    state.filters = getFilters();
    state.currentPage = 1;

    if (load) {
        loadReports(1);
        loadStatistics();
    }
}

filtersForm.addEventListener('submit', event => {
    event.preventDefault();

    applyFilters();
});

$('history-reset').addEventListener(
    'click',
    () => resetFilters()
);

$('history-empty-reset').addEventListener(
    'click',
    () => resetFilters()
);

/* =========================================
   Advanced Filters Toggle
========================================= */

$('history-advanced-toggle').addEventListener(
    'click',
    () => {
        const container =
            $('history-advanced-filters');

        container.hidden = !container.hidden;

        $('history-advanced-toggle')
            .setAttribute(
                'aria-expanded',
                String(!container.hidden)
            );
    }
);

/* =========================================
   Report Type Tabs
========================================= */

function selectTab(type) {
    if (
        !Object.hasOwn(REPORT_TYPES, type) ||
        type === state.activeType
    ) {
        return;
    }

    state.activeType = type;

    tabs.forEach(tab => {
        const active =
            tab.dataset.historyTab === type;

        tab.classList.toggle(
            'is-active',
            active
        );

        tab.setAttribute(
            'aria-selected',
            String(active)
        );

        tab.tabIndex = active ? 0 : -1;
    });

    $('history-results-panel').setAttribute(
        'aria-labelledby',
        `history-${type}-tab`
    );

    resetFilters(false);

    renderSelectedStatistics();

    loadReports(1);
    loadStatistics();
}

tabs.forEach(tab => {
    tab.addEventListener('click', () => {
        selectTab(tab.dataset.historyTab);
    });

    tab.addEventListener('keydown', event => {
        const keys = [
            'ArrowLeft',
            'ArrowRight',
            'Home',
            'End'
        ];

        if (!keys.includes(event.key)) return;

        event.preventDefault();

        const currentIndex = tabs.indexOf(tab);

        let nextIndex;

        if (event.key === 'Home') {
            nextIndex = 0;

        } else if (event.key === 'End') {
            nextIndex = tabs.length - 1;

        } else {
            const rtl =
                getComputedStyle(tab).direction === 'rtl';

            const direction =
                event.key === 'ArrowRight'
                    ? (rtl ? -1 : 1)
                    : (rtl ? 1 : -1);

            nextIndex =
                (currentIndex + direction + tabs.length)
                % tabs.length;
        }

        const nextTab = tabs[nextIndex];

        selectTab(nextTab.dataset.historyTab);

        nextTab.focus();
    });
});

/* =========================================
   Loading & Error States
========================================= */

function updateRefreshButton() {
    $('history-refresh').disabled =
        state.loading || state.statisticsLoading;
}

function setReportsLoading(loading) {
    state.loading = loading;

    $('history-loading').hidden = !loading;

    $('history-results').setAttribute(
        'aria-busy',
        String(loading)
    );

    if (loading) {
        $('history-error').hidden = true;
        $('history-empty').hidden = true;
        $('history-pagination').hidden = true;

        $('history-results').replaceChildren();

        setText(
            'history-result-count',
            'جاري تحميل البلاغات...'
        );
    }

    updateRefreshButton();
}

function showReportsError(message) {
    $('history-results').replaceChildren();

    $('history-pagination').hidden = true;
    $('history-empty').hidden = true;

    $('history-error').hidden = false;

    setText(
        'history-error-message',
        message
    );

    setText(
        'history-result-count',
        'تعذر استرجاع البلاغات'
    );
}

function showEmptyState() {
    const filtered = hasActiveFilters();

    $('history-empty').hidden = false;
    $('history-pagination').hidden = true;

    $('history-empty-create').hidden = filtered;
    $('history-empty-reset').hidden = !filtered;

    if (filtered) {
        setText(
            'history-empty-title',
            'لا توجد بلاغات مطابقة'
        );

        setText(
            'history-empty-description',
            'جرب تغيير نص البحث أو إزالة بعض عوامل التصفية.'
        );

    } else {
        setText(
            'history-empty-title',
            'لا توجد بلاغات حتى الآن'
        );

        setText(
            'history-empty-description',
            'يمكنك تقديم بلاغك الأول والمساهمة في حماية المجتمع والحياة البرية.'
        );

        $('history-empty-create').href =
            state.activeType === 'creature'
                ? root.dataset.creatureUrl
                : root.dataset.biteUrl;
    }
}

/* =========================================
   Render Report Cards
========================================= */

function buildDetailsUrl(type, id) {
    const baseUrl = type === 'creature'
        ? root.dataset.creatureDetailsUrl
        : root.dataset.biteDetailsUrl;

    return baseUrl.replace(
        /\/0(?=\/?$|\?)/,
        `/${id}`
    );
}

function createReportCard(report, type) {
    const template =
        $('history-report-template');

    const fragment =
        template.content.cloneNode(true);

    const card = fragment.querySelector(
        '.history-report-card'
    );

    const config = REPORT_TYPES[type];

    const id = String(report.id ?? '');

    if (!/^[1-9]\d*$/.test(id)) {
        return null;
    }

    card.dataset.reportType = type;

    function setCardText(selector, value) {
        const element = card.querySelector(selector);

        if (element) {
            element.textContent = value ?? '';
        }
    }

    setCardText(
        '[data-card-reference]',
        `Report #${id}`
    );

    const statusBadge = card.querySelector(
        '[data-card-status]'
    );

    const status = config.statuses.includes(report.status)
        ? report.status
        : 'unknown';

    statusBadge.dataset.status = status;

    statusBadge.textContent =
        getStatusLabel(status);

    const icon = card.querySelector(
        '[data-card-icon]'
    );

    icon.dataset.lucide = config.icon;

    setCardText(
        '[data-card-type]',
        config.label
    );

    setCardText(
        '[data-card-title]',
        report.creature_type || 'كائن غير معروف'
    );

    setCardText(
        '[data-card-description]',
        report.description || 'لا يوجد وصف مرفق.'
    );

    const location = [
        report.governorate,
        report.area
    ].filter(Boolean).join(' — ');

    setCardText(
        '[data-card-location]',
        location || 'الموقع غير محدد'
    );

    const date = type === 'bite'
        ? report.incident_date
        : report.created_at;

    const dateLabel = type === 'bite'
        ? 'تاريخ الحادثة'
        : 'تاريخ التقديم';

    setCardText(
        '[data-card-date]',
        `${dateLabel}: ${formatDate(date)}`
    );

    const imageRow = card.querySelector(
        '[data-card-image-row]'
    );

    imageRow.hidden = !report.image;

    if (type === 'bite' && report.image) {
        imageRow.querySelector('span').textContent =
            'يحتوي على صورة خاصة';

        imageRow.querySelector('i').dataset.lucide =
            'lock-keyhole';
    }

    setCardText(
        '[data-card-updated]',
        `آخر تحديث: ${formatDate(report.updated_at)}`
    );

    card.querySelector('[data-card-link]').href =
        buildDetailsUrl(type, id);

    return fragment;
}

function renderReports(reports) {
    const container = $('history-results');

    container.replaceChildren();

    if (!reports.length) {
        showEmptyState();

        return;
    }

    const fragment =
        document.createDocumentFragment();

    reports.forEach(report => {
        const card = createReportCard(
            report,
            state.activeType
        );

        if (card) {
            fragment.appendChild(card);
        }
    });

    container.appendChild(fragment);

    refreshIcons();
}

/* =========================================
   Pagination
========================================= */

function getPaginationItems(current, last) {
    if (last <= 7) {
        return Array.from(
            { length: last },
            (_, index) => index + 1
        );
    }

    const pages = new Set([
        1,
        last,
        current - 1,
        current,
        current + 1
    ]);

    if (current <= 3) {
        pages.add(2);
        pages.add(3);
        pages.add(4);
    }

    if (current >= last - 2) {
        pages.add(last - 3);
        pages.add(last - 2);
        pages.add(last - 1);
    }

    const sorted = [...pages]
        .filter(page => page >= 1 && page <= last)
        .sort((a, b) => a - b);

    const items = [];

    sorted.forEach((page, index) => {
        if (
            index > 0 &&
            page - sorted[index - 1] > 1
        ) {
            items.push('...');
        }

        items.push(page);
    });

    return items;
}

function scrollToResults() {
    $('history-results-panel').scrollIntoView({
        behavior: window.matchMedia(
            '(prefers-reduced-motion: reduce)'
        ).matches
            ? 'instant'
            : 'smooth',

        block: 'start'
    });
}

function goToPage(page) {
    if (
        state.loading ||
        page < 1 ||
        page > state.lastPage ||
        page === state.currentPage
    ) {
        return;
    }

    loadReports(page);

    scrollToResults();
}

function renderPagination(data) {
    state.currentPage = Math.max(
        1,
        getCount(data.current_page)
    );

    state.lastPage = Math.max(
        1,
        getCount(data.last_page)
    );

    const container = $('history-page-numbers');

    container.replaceChildren();

    $('history-pagination').hidden =
        state.lastPage <= 1 ||
        getCount(data.total) === 0;

    if ($('history-pagination').hidden) return;

    $('history-prev-page').disabled =
        state.currentPage <= 1;

    $('history-next-page').disabled =
        state.currentPage >= state.lastPage;

    const fragment =
        document.createDocumentFragment();

    const items = getPaginationItems(
        state.currentPage,
        state.lastPage
    );

    items.forEach(item => {
        if (item === '...') {
            const ellipsis =
                document.createElement('span');

            ellipsis.className =
                'history-pagination-ellipsis';

            ellipsis.textContent = '…';

            fragment.appendChild(ellipsis);

            return;
        }

        const button =
            document.createElement('button');

        button.type = 'button';

        button.className = 'history-page-button';

        button.textContent = item;

        button.setAttribute(
            'aria-label',
            `الصفحة ${item}`
        );

        if (item === state.currentPage) {
            button.classList.add('is-active');

            button.setAttribute(
                'aria-current',
                'page'
            );
        }

        button.addEventListener('click', () => {
            goToPage(item);
        });

        fragment.appendChild(button);
    });

    container.appendChild(fragment);
}

$('history-prev-page').addEventListener(
    'click',
    () => goToPage(state.currentPage - 1)
);

$('history-next-page').addEventListener(
    'click',
    () => goToPage(state.currentPage + 1)
);

/* =========================================
   Result Count
========================================= */

function renderResultCount(data) {
    const total = getCount(data.total);

    if (total === 0) {
        setText(
            'history-result-count',
            'لا توجد نتائج'
        );

        return;
    }

    const from = getCount(data.from);
    const to = getCount(data.to);

    setText(
        'history-result-count',
        `عرض ${formatNumber(from)} - ${formatNumber(to)} من أصل ${formatNumber(total)} بلاغ`
    );
}

/* =========================================
   Fetch Reports
========================================= */

async function loadReports(
    page = state.currentPage,
    allowPageCorrection = true
) {
    if (!isLoggedIn()) {
        window.location.href =
            root.dataset.loginUrl;

        return;
    }

    reportsController?.abort();

    reportsController = new AbortController();

    const requestId = ++reportsRequestId;

    const type = state.activeType;

    const endpoint = REPORT_TYPES[type].endpoint;

    state.currentPage = page;

    setReportsLoading(true);

    const params = {
        ...state.filters,
        page
    };

    try {
        const response = await api.get(
            endpoint,
            {
                params,

                signal:
                    reportsController.signal,

                timeout: 30000
            }
        );

        if (
            requestId !== reportsRequestId ||
            type !== state.activeType
        ) {
            return;
        }

        const pagination = response.data?.data;

        if (
            !response.data?.success ||
            !Array.isArray(pagination?.data)
        ) {
            throw new Error(
                'Invalid reports response.'
            );
        }

        const lastPage = Math.max(
            1,
            getCount(pagination.last_page)
        );

        if (
            allowPageCorrection &&
            page > lastPage
        ) {
            return loadReports(
                lastPage,
                false
            );
        }

        renderReports(pagination.data);

        renderResultCount(pagination);

        renderPagination(pagination);

    } catch (error) {
        if (
            requestId !== reportsRequestId ||
            isCanceled(error)
        ) {
            return;
        }

        const status = error.response?.status;

        switch (status) {
            case 401:
                showReportsError(
                    'انتهت جلسة تسجيل الدخول.'
                );
                break;

            case 403:
                showReportsError(
                    'ليس لديك صلاحية لعرض البلاغات.'
                );
                break;

            case 422:
                showReportsError(
                    'بعض عوامل التصفية غير صالحة. يرجى مراجعة الخيارات والمحاولة مرة أخرى.'
                );
                break;

            case 429:
                showReportsError(
                    'تم تجاوز الحد المسموح للطلبات. حاول لاحقًا.'
                );
                break;

            default:
                showReportsError(
                    'تعذر تحميل البلاغات. تحقق من الاتصال وحاول مرة أخرى.'
                );
        }

    } finally {
        if (requestId === reportsRequestId) {
            setReportsLoading(false);
        }
    }
}

/* =========================================
   Refresh & Retry
========================================= */

$('history-refresh').addEventListener(
    'click',
    async () => {
        if (
            state.loading ||
            state.statisticsLoading
        ) {
            return;
        }

        await Promise.allSettled([
            loadStatistics(),
            loadReports(state.currentPage)
        ]);
    }
);

$('history-retry').addEventListener(
    'click',
    () => loadReports(state.currentPage)
);

/* =========================================
   Initialization
========================================= */

function initialize() {
    refreshIcons();

    if (!initializeAuthentication()) {
        return;
    }

    updateStatusOptions();
    updateTypeFilters();

    state.filters = getFilters();

    Promise.allSettled([
        loadStatistics(),
        loadReports(1)
    ]);
}

initialize();
