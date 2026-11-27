
import api from './api';

import { layoutReady } from './layout';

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

function label(value) {

    return String(value ?? 'Unknown')
        .replace(/[_-]/g, ' ')
        .replace(/\b\w/g, char => char.toUpperCase());

}

function number(value) {

    return value == null
        ? '—'
        : Number(value).toLocaleString('en-US');

}

function date(value) {

    if (!value) return '—';

    const parsed = new Date(value);

    return Number.isNaN(parsed.getTime())

        ? '—'

        : parsed.toLocaleDateString('en-US', {
            year: 'numeric',
            month: 'short',
            day: 'numeric'
        });

}

function responseData(response) {

    if (!response.data.success) {

        throw new Error(
            response.data.message || 'Request failed.'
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
            'Received',
            'success'
        );

    }

    if ([false, 0, '0'].includes(value)) {

        return badge(
            'Not Received',
            'danger'
        );

    }

    return badge(
        'Unknown',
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

function reportImage(path) {

    const fallback = element(
        'div',
        'image-placeholder',
        'No image available'
    );

    if (!path) return fallback;

    const cleanPath = String(path)
        .replace(/^\/+/, '')
        .replace(/^storage\//, '');

    const segments = cleanPath.split('/');

    if (segments.some(part => part === '..' || part === '.')) {

        return fallback;

    }

    const image = document.createElement('img');

    image.src = '/storage/' +
        segments.map(encodeURIComponent).join('/');

    image.alt = 'Bite report image';

    image.loading = 'lazy';

    image.className = 'report-image';

    image.addEventListener('error', () => {

        image.replaceWith(fallback);

    }, { once: true });

    return image;

}


/* =========================================
   Dynamic Filter Options
========================================= */

function fillFilter(id, items, key, placeholder) {

    const select = $(id);

    const previous = select.value;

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

async function loadStatistics() {

    try {

        const response = await api.get(
            `${endpoint}/statistics`
        );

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
            'All Types'
        );

        fillFilter(
            'report-governorate',
            data.by_governorate,
            'governorate',
            'All Governorates'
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
                    name: 'Bite Reports',

                    data: data.by_governorate.map(
                        item => Number(item.total)
                    )
                }]

            )

        ]);

    } catch (error) {

        console.error('Bite statistics error:', error);

        document.querySelectorAll('[data-report-stat]')
            .forEach(card => card.textContent = '—');

        showChartMessage(
            'report-types-chart',
            'Unable to load statistics.'
        );

        showChartMessage(
            'report-governorates-chart',
            'Unable to load statistics.'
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

    const version = ++requestVersion;

    reports.clear();

    tableState('Loading reports...');

    $('reports-pagination').replaceChildren();

    $('reports-pagination-info').textContent =
        'Loading...';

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

            error.response?.data?.message ||

            'Unable to load reports.'

        );

        $('reports-pagination-info').textContent =
            'Request failed';

        const retry = element(
            'button',
            'btn-secondary',
            'Try Again'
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

        tableState('No reports found.');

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
            report.user?.name || 'Unknown user'
        );

        if (report.user?.deleted_at) {

            reporter.appendChild(

                element(
                    'span',
                    'table-subtitle text-danger',
                    'Deleted account'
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
                'View report',
                report.id
            ),

            actionButton(
                'edit',
                'pencil',
                'Update status',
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

        `Showing ${data.from ?? 0}–${data.to ?? 0} ` +

        `of ${data.total} reports`;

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
        'Previous',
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
        'Next',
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
            value || 'Not provided.'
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
        reportImage(report.image)
    );


    // Report Information

    addDetailsSection(container, 'Report Information', [

        ['Report ID', `#${report.id}`],

        ['Creature Type', label(report.creature_type)],

        ['Status', statusBadge(report.status)],

        ['Incident Date', date(report.incident_date)],

        ['Submitted Date', date(report.created_at)],

        ['Last Updated', date(report.updated_at)]

    ]);


    // Medical Information

    addDetailsSection(container, 'Medical Information', [

        [
            'Medical Care',
            medicalBadge(report.received_medical_care)
        ]

    ]);


    // Symptoms

    addDescription(
        container,
        'Symptoms',
        report.symptoms
    );


    // Location

    addDetailsSection(container, 'Location', [

        ['Governorate', report.governorate],

        ['Area', report.area],

        ['Landmark', report.landmark || 'Not provided']

    ]);


    // Description

    addDescription(
        container,
        'Description',
        report.description
    );


    // Reporter Information

    addDetailsSection(container, 'Reporter Information', [

        ['Name', report.user?.name],

        ['Email', report.user?.email],

        ['Phone', report.user?.phone],

        ['Account Status', report.user

            ? (report.user.deleted_at ? 'Deleted' : 'Active')

            : 'Unknown'

        ]

    ]);

}


/* =========================================
   View Bite Report
========================================= */

async function viewReport(id) {

    const version = ++detailsVersion;

    $('report-details-content').textContent =
        'Loading report details...';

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
            'Unable to load report details.';

    }

}


/* =========================================
   Open Status Modal
========================================= */

function openStatusModal(report) {

    selectedReport = report;

    $('report-current-status').textContent =

        `Report #${report.id} — ` +

        `Current status: ${label(report.status)}`;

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

    button.textContent = 'Saving...';

    errorBox.hidden = true;

    try {

        const response = await api.patch(

            `${endpoint}/${selectedReport.id}/status`,

            { status }

        );

        responseData(response);

        statusModal.close();

        showSuccess(response.data.message);

        await Promise.allSettled([

            loadReports(currentPage),

            loadStatistics()

        ]);

    } catch (error) {

        errorBox.textContent =

            error.response?.data?.message ||

            'Unable to update report status.';

        errorBox.hidden = false;

    } finally {

        saving = false;

        button.disabled = false;

        button.textContent = 'Save Changes';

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
                'End date must be after the start date.'
            );

            return;

        }

        appliedParams = readFilters();

        loadReports(1);

    });


    // Reset Filters

    filters.addEventListener('reset', () => {

        clearTimeout(searchTimer);

        setTimeout(() => {

            appliedParams = readFilters();

            loadReports(1);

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
