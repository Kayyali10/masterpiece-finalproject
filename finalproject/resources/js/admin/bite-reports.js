
import api from './api';

import { layoutReady, reflectAppliedFilters } from './layout';

import {
    showSuccess,
    showError
} from './alerts';

import {
    renderDonutChart,
    renderBarChart,
    showChartMessage
} from './charts';

import {
    createIcons,
    Eye,
    Pencil,
    X,
    Clock,
    Search,
    CheckCircle,
    CheckCheck,
    HeartPulse,
    AlertCircle,
    HelpCircle
} from 'lucide';


/* =========================================
   Configuration
========================================= */

const endpoint = '/bite-reports';

const responseMessages = new Map([
    ['Bite report status updated successfully', 'تم تحديث حالة بلاغ اللدغة.']
]);


const statuses = [
    'pending',
    'under_review',
    'reviewed',
    'closed'
];

const statusColors = {
    pending: 'warning',
    under_review: 'info',
    reviewed: 'success',
    closed: 'resolved'
};


/* =========================================
   DOM Elements & State
========================================= */

const $ = id => document.getElementById(id);

const filters = $('reports-filters');

const tableBody = $('reports-table-body');

const detailsModal = $('report-details-modal');

const statusModal = $('report-status-modal');

let currentPage = 1;

let requestVersion = 0;

let detailsVersion = 0;

let searchTimer;

let saving = false;

let selectedReport = null;

let appliedParams = {};

const reports = new Map();


/* =========================================
   Helpers
========================================= */

function element(tag, className = '', text = '') {

    const node = document.createElement(tag);

    node.className = className;

    node.textContent = text ?? '—';

    return node;

}

const labels = new Map([
    ['pending', 'قيد الانتظار'],
    ['under_review', 'قيد المراجعة'],
    ['reviewed', 'تمت المراجعة'],
    ['closed', 'مغلق']
]);

function label(value) {

    return labels.get(value) ?? String(value ?? 'غير معروف')
        .replace(/[_-]/g, ' ')
        .replace(/\b\w/g, char => char.toUpperCase());

}

function number(value) {

    return value == null
        ? '—'
        : Number(value).toLocaleString('ar-JO');

}

function date(value) {

    if (!value) return '—';

    const parsed = new Date(value);

    return Number.isNaN(parsed.getTime())

        ? '—'

        : parsed.toLocaleDateString('ar-JO', {
            year: 'numeric',
            month: 'short',
            day: 'numeric'
        });

}

function responseData(response) {

    if (!response.data.success) {

        throw new Error(
            response.data.message || 'تعذّر إتمام الطلب.'
        );

    }

    return response.data.data;

}

function refreshIcons() {

    createIcons({
        icons: {
            Eye,
            Pencil,
            X,
            Clock,
            Search,
            CheckCircle,
            CheckCheck,
            HeartPulse,
            AlertCircle,
            HelpCircle
        }
    });

}

function badge(text, color = 'neutral') {

    return element(
        'span',
        `status-badge status-${color}`,
        text
    );

}

function statusBadge(status) {

    return badge(
        label(status),
        statusColors[status] || 'neutral'
    );

}


/* =========================================
   Medical Care Badge
========================================= */

function medicalBadge(value) {

    if ([true, 1, '1'].includes(value)) {

        return badge(
            'تلقّى الرعاية',
            'success'
        );

    }

    if ([false, 0, '0'].includes(value)) {

        return badge(
            'لم تُتلقَّ الرعاية',
            'danger'
        );

    }

    return badge(
        'غير معروف',
        'neutral'
    );

}


/* =========================================
   Table Helpers
========================================= */

function cell(row, content) {

    const td = document.createElement('td');

    if (content instanceof Node) {

        td.appendChild(content);

    } else {

        td.textContent = content ?? '—';

    }

    row.appendChild(td);

}

function actionButton(action, icon, title, id) {

    const button = element(
        'button',
        `table-action table-action-${action}`
    );

    button.type = 'button';

    button.dataset.action = action;

    button.dataset.id = id;

    button.title = title;

    button.setAttribute('aria-label', title);

    const iconElement = element('i', 'h-4 w-4');

    iconElement.dataset.lucide = icon;

    button.appendChild(iconElement);

    return button;

}


/* =========================================
   Report Image
========================================= */

let imageRequest;
let imageUrl;

function clearReportImage() {
    imageRequest?.abort();
    if (imageUrl) URL.revokeObjectURL(imageUrl);
    imageUrl = null;
}

function reportImage(report) {
    clearReportImage();
    const container = element('div', 'image-placeholder', 'لا توجد صورة متاحة');
    if (!report.image) return container;

    const controller = new AbortController();
    imageRequest = controller;
    container.textContent = 'جارٍ تحميل الصورة…';
    api.get('/bite-reports/' + report.id + '/image', { responseType: 'blob', signal: controller.signal })
        .then(({ data }) => {
            if (controller.signal.aborted) return;
            const image = document.createElement('img');
            image.alt = 'صورة بلاغ اللدغة';
            image.className = 'report-image';
            imageUrl = URL.createObjectURL(data);
            image.src = imageUrl;
            container.replaceChildren(image);
        }).catch(() => {
            if (!controller.signal.aborted) container.textContent = 'تعذر تحميل الصورة.';
        });
    return container;
}


/* =========================================
   Dynamic Filter Options
========================================= */

function fillFilter(id, items, key, placeholder) {

    const select = $(id);

    const previous = select.value;

    if (Object.keys(appliedParams).some(key => key !== 'per_page' && appliedParams[key] !== '')) return;
    select.replaceChildren(
        new Option(placeholder, '')
    );

    items.forEach(item => {

        if (item[key] != null) {

            select.add(
                new Option(label(item[key]), item[key])
            );

        }

    });

    if ([...select.options].some(
        option => option.value === previous
    )) {

        select.value = previous;

    }

}


/* =========================================
   Statistics & Charts
========================================= */

let statisticsVersion = 0;
async function loadStatistics() {
    const version = ++statisticsVersion;

    try {

        const response = await api.get(
            `${endpoint}/statistics`, { params: appliedParams }
        );

        if (version !== statisticsVersion) return;
        const data = responseData(response);


        // Statistics Values

        const values = {

            total_reports: data.total_reports,

            ...data.by_status,

            medical_received:
                data.medical_care.received,

            medical_not_received:
                data.medical_care.not_received,

            medical_unknown:
                data.medical_care.unknown

        };

        document.querySelectorAll('[data-report-stat]')
            .forEach(card => {

                card.textContent = number(
                    values[card.dataset.reportStat]
                );

            });


        // Populate Filters

        fillFilter(
            'report-creature',
            data.by_creature_type,
            'creature_type',
            'جميع الأنواع'
        );

        fillFilter(
            'report-governorate',
            data.by_governorate,
            'governorate',
            'جميع المحافظات'
        );


        // Render Charts

        await Promise.allSettled([

            renderDonutChart(

                'report-types-chart',

                data.by_creature_type.map(
                    item => label(item.creature_type)
                ),

                data.by_creature_type.map(
                    item => Number(item.total)
                )

            ),

            renderBarChart(

                'report-governorates-chart',

                data.by_governorate.map(
                    item => label(item.governorate)
                ),

                [{
                    name: 'بلاغات اللدغات',

                    data: data.by_governorate.map(
                        item => Number(item.total)
                    )
                }]

            )

        ]);

    } catch (error) {

        if (version !== statisticsVersion) return;
        console.error('Bite statistics error:', error);

        document.querySelectorAll('[data-report-stat]')
            .forEach(card => card.textContent = '—');

        showChartMessage(
            'report-types-chart',
            'تعذّر تحميل الإحصاءات.'
        );

        showChartMessage(
            'report-governorates-chart',
            'تعذّر تحميل الإحصاءات.'
        );

    }

}


/* =========================================
   Read Filters
========================================= */

function readFilters() {

    const params = {};

    for (const [key, value] of new FormData(filters)) {

        const cleanValue = String(value).trim();

        if (cleanValue !== '') {

            params[key] = cleanValue;

        }

    }

    // Medical care value "0" is preserved.

    return params;

}


/* =========================================
   Table State
========================================= */

function tableState(message) {

    const row = document.createElement('tr');

    const td = element(
        'td',
        'table-state',
        message
    );

    td.colSpan = 9;

    row.appendChild(td);

    tableBody.replaceChildren(row);

}


/* =========================================
   Fetch Bite Reports
========================================= */

async function loadReports(page = 1) {
    reflectAppliedFilters(filters, appliedParams);

    const version = ++requestVersion;

    reports.clear();

    tableState('جارٍ تحميل البلاغات…');

    $('reports-pagination').replaceChildren();

    $('reports-pagination-info').textContent =
        'جارٍ التحميل…';

    try {

        const response = await api.get(endpoint, {

            params: {
                ...appliedParams,
                page
            }

        });

        if (version !== requestVersion) return;

        const data = responseData(response);

        if (page > data.last_page) {

            return loadReports(
                Math.max(1, data.last_page)
            );

        }

        currentPage = data.current_page;

        data.data.forEach(report => {

            reports.set(String(report.id), report);

        });

        renderTable(data.data);

        renderPagination(data);

    } catch (error) {

        if (version !== requestVersion) return;

        tableState(

            (responseMessages.get(error.response?.data?.message) ?? error.response?.data?.message) ||

            'تعذّر تحميل البلاغات.'

        );

        $('reports-pagination-info').textContent =
            'تعذّر إتمام الطلب';

        const retry = element(
            'button',
            'btn-secondary',
            'إعادة المحاولة'
        );

        retry.type = 'button';

        retry.addEventListener('click', () => {

            loadReports(page);

        });

        $('reports-pagination').appendChild(retry);

    }

}


/* =========================================
   Render Bite Reports Table
========================================= */

function renderTable(items) {

    tableBody.replaceChildren();

    if (!items.length) {

        tableState('لا توجد بلاغات مطابقة.');

        return;

    }

    items.forEach(report => {

        const row = document.createElement('tr');


        // Report ID

        cell(row, `#${report.id}`);


        // Reporter Information

        const reporter = element(
            'div',
            '',
            report.user?.name || 'مستخدم غير معروف'
        );

        if (report.user?.deleted_at) {

            reporter.appendChild(

                element(
                    'span',
                    'table-subtitle text-danger',
                    'حساب محذوف'
                )

            );

        }

        cell(row, reporter);


        // Creature Type

        cell(row, label(report.creature_type));


        // Location

        const location = element(
            'div',
            '',
            report.governorate || '—'
        );

        location.appendChild(

            element(
                'span',
                'table-subtitle',
                report.area
            )

        );

        cell(row, location);


        // Incident Date

        cell(row, date(report.incident_date));


        // Medical Care

        cell(
            row,
            medicalBadge(report.received_medical_care)
        );


        // Status

        cell(row, statusBadge(report.status));


        // Submitted Date

        cell(row, date(report.created_at));


        // Actions

        const actions = element(
            'div',
            'table-actions'
        );

        actions.append(

            actionButton(
                'view',
                'eye',
                'عرض البلاغ',
                report.id
            ),

            actionButton(
                'edit',
                'pencil',
                'تحديث الحالة',
                report.id
            )

        );

        cell(row, actions);

        tableBody.appendChild(row);

    });

    refreshIcons();

}


/* =========================================
   Pagination
========================================= */

function renderPagination(data) {

    const container = $('reports-pagination');

    container.replaceChildren();

    $('reports-pagination-info').textContent =

        `عرض البلاغات من ${number(data.from ?? 0)} إلى ${number(data.to ?? 0)} ` +

        `من أصل ${number(data.total)}`;

    if (!data.total) return;

    function addButton(
        text,
        target,
        disabled = false,
        active = false
    ) {

        const button = element(
            'button',
            `pagination-button${active ? ' active' : ''}`,
            text
        );

        button.type = 'button';

        button.disabled = disabled;

        if (active) {

            button.setAttribute(
                'aria-current',
                'page'
            );

        }

        button.addEventListener('click', () => {

            loadReports(target);

        });

        container.appendChild(button);

    }

    addButton(
        'السابق',
        currentPage - 1,
        currentPage <= 1
    );

    const start = Math.max(
        1,
        Math.min(currentPage - 2, data.last_page - 4)
    );

    const end = Math.min(
        data.last_page,
        start + 4
    );

    for (let i = start; i <= end; i++) {

        addButton(
            String(i),
            i,
            i === currentPage,
            i === currentPage
        );

    }

    addButton(
        'التالي',
        currentPage + 1,
        currentPage >= data.last_page
    );

}


/* =========================================
   Report Details Helpers
========================================= */

function detailField(title, value) {

    const field = element(
        'div',
        'detail-field'
    );

    field.appendChild(

        element(
            'p',
            'detail-label',
            title
        )

    );

    if (value instanceof Node) {

        field.appendChild(value);

    } else {

        field.appendChild(

            element(
                'p',
                'detail-value',
                value ?? '—'
            )

        );

    }

    return field;

}

function addDetailsSection(container, title, fields) {

    container.appendChild(

        element(
            'h3',
            'mb-3 mt-5 font-semibold text-heading',
            title
        )

    );

    const grid = element(
        'div',
        'details-grid'
    );

    fields.forEach(([name, value]) => {

        grid.appendChild(
            detailField(name, value)
        );

    });

    container.appendChild(grid);

}

function addDescription(container, title, value) {

    container.appendChild(

        element(
            'h3',
            'mb-3 mt-5 font-semibold text-heading',
            title
        )

    );

    container.appendChild(

        element(
            'p',
            'report-description',
            value || 'لم تُقدَّم هذه المعلومات.'
        )

    );

}


/* =========================================
   Render Bite Report Details
========================================= */

function renderDetails(report) {

    const container = $('report-details-content');

    container.replaceChildren();


    // Report Image

    container.appendChild(
        reportImage(report)
    );


    // Report Information

    addDetailsSection(container, 'معلومات البلاغ', [

        ['معرّف البلاغ', `#${report.id}`],

        ['نوع الكائن', label(report.creature_type)],

        ['الحالة', statusBadge(report.status)],

        ['تاريخ الحادثة', date(report.incident_date)],

        ['تاريخ التقديم', date(report.created_at)],

        ['آخر تحديث', date(report.updated_at)]

    ]);


    // Medical Information

    addDetailsSection(container, 'المعلومات الطبية', [

        [
            'الرعاية الطبية',
            medicalBadge(report.received_medical_care)
        ]

    ]);


    // Symptoms

    addDescription(
        container,
        'الأعراض',
        report.symptoms
    );


    // Location

    addDetailsSection(container, 'الموقع', [

        ['المحافظة', report.governorate],

        ['المنطقة', report.area],

        ['أقرب معلم', report.landmark || 'لم يُذكر'],
        ['الإحداثيات', report.latitude != null && report.longitude != null ? report.latitude + ', ' + report.longitude : 'لم تُذكر']

    ]);


    // Description

    addDescription(
        container,
        'الوصف',
        report.description
    );


    // Reporter Information

    addDetailsSection(container, 'معلومات مقدّم البلاغ', [

        ['الاسم', report.user?.name],

        ['البريد الإلكتروني', report.user?.email],

        ['الهاتف', report.user?.phone],

        ['حالة الحساب', report.user

            ? (report.user.deleted_at ? 'محذوف' : 'نشط')

            : 'غير معروف'

        ]

    ]);

}


/* =========================================
   View Bite Report
========================================= */

async function viewReport(id) {

    const version = ++detailsVersion;

    $('report-details-content').textContent =
        'جارٍ تحميل تفاصيل البلاغ…';

    detailsModal.showModal();

    try {

        const response = await api.get(
            `${endpoint}/${id}`
        );

        if (
            version !== detailsVersion ||
            !detailsModal.open
        ) {

            return;

        }

        renderDetails(
            responseData(response)
        );

    } catch (error) {

        if (
            version !== detailsVersion ||
            !detailsModal.open
        ) {

            return;

        }

        $('report-details-content').textContent =
            'تعذّر تحميل تفاصيل البلاغ.';

    }

}


/* =========================================
   Open Status Modal
========================================= */

function openStatusModal(report) {

    selectedReport = report;

    $('report-current-status').textContent =

        `بلاغ رقم ${number(report.id)} — ` +

        `الحالة الحالية: ${label(report.status)}`;

    const select = $('new-report-status');

    select.replaceChildren();

    statuses.forEach(status => {

        select.add(
            new Option(label(status), status)
        );

    });

    select.value = report.status;

    $('report-status-error').hidden = true;

    statusModal.showModal();

}


/* =========================================
   Update Bite Report Status
========================================= */

async function updateStatus(event) {

    event.preventDefault();

    if (saving || !selectedReport) return;

    const status = $('new-report-status').value;

    if (!statuses.includes(status)) return;

    if (status === selectedReport.status) {

        statusModal.close();

        return;

    }

    const button = $('save-report-status');

    const errorBox = $('report-status-error');

    saving = true;

    button.disabled = true;

    button.textContent = 'جارٍ الحفظ…';

    errorBox.hidden = true;

    try {

        const response = await api.patch(

            `${endpoint}/${selectedReport.id}/status`,

            { status, expected_status: selectedReport.status }

        );

        responseData(response);

        statusModal.close();

        showSuccess(responseMessages.get(response.data.message) ?? response.data.message);

        await Promise.allSettled([

            loadReports(currentPage),

            loadStatistics()

        ]);

    } catch (error) {

        errorBox.textContent =

            (responseMessages.get(error.response?.data?.message) ?? error.response?.data?.message) ||

            'تعذّر تحديث حالة البلاغ.';

        errorBox.hidden = false;

    } finally {

        saving = false;

        button.disabled = false;

        button.textContent = 'حفظ التغييرات';

    }

}


/* =========================================
   Event Listeners
========================================= */

function registerEvents() {

    // Apply Filters

    filters.addEventListener('submit', event => {

        event.preventDefault();

        clearTimeout(searchTimer);

        const from = $('report-from').value;

        const to = $('report-to').value;

        if (from && to && to < from) {

            showError(
                'يجب أن يكون تاريخ الانتهاء بعد تاريخ البدء.'
            );

            return;

        }

        appliedParams = readFilters();

        loadReports(1);
            loadStatistics();

    });


    // Reset Filters

    filters.addEventListener('reset', () => {

        clearTimeout(searchTimer);

        setTimeout(() => {

            appliedParams = readFilters();

            loadReports(1);
            loadStatistics();

        }, 0);

    });


    // Search Debounce

    $('report-search').addEventListener('input', () => {

        clearTimeout(searchTimer);

        searchTimer = setTimeout(() => {

            filters.requestSubmit();

        }, 400);

    });


    // Table Actions

    tableBody.addEventListener('click', event => {

        const button = event.target.closest(
            '[data-action][data-id]'
        );

        if (!button || saving) return;

        const report = reports.get(
            button.dataset.id
        );

        if (!report) return;

        if (button.dataset.action === 'view') {

            viewReport(report.id);

        }

        if (button.dataset.action === 'edit') {

            openStatusModal(report);

        }

    });


    // Status Form

    $('report-status-form')
        .addEventListener('submit', updateStatus);


    // Close Modals

    document.querySelectorAll('[data-close-dialog]')
        .forEach(button => {

            button.addEventListener('click', () => {

                const dialog = $(button.dataset.closeDialog);

                if (dialog === statusModal && saving) {

                    return;

                }

                dialog.close();

            });

        });


    // Prevent Closing During Update

    statusModal.addEventListener('cancel', event => {

        if (saving) {

            event.preventDefault();

        }

    });


    // Ignore Outdated Detail Requests

    detailsModal.addEventListener('close', () => {
        clearReportImage();

        detailsVersion++;

    });

}


/* =========================================
   Initialize Bite Reports Page
========================================= */

async function initializeBiteReports() {

    if (!(await layoutReady)) return;

    registerEvents();

    refreshIcons();

    appliedParams = readFilters();

    await Promise.allSettled([

        loadReports(1),

        loadStatistics()

    ]);

}

initializeBiteReports();
