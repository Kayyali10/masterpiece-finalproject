
import api from './api';
import { layoutReady } from './layout';
import { showError } from './alerts';

import {
    renderDonutChart,
    renderBarChart,
    showChartMessage
} from './charts';

import {
    createIcons,
    HandHeart,
    Users,
    Percent,
    Wallet,
    CheckCircle,
    XCircle,
    Eye,
    X
} from 'lucide';


/* =========================================
   Configuration & State
========================================= */

const endpoint = '/donations';

const $ = id => document.getElementById(id);

const filters = $('donation-filters');
const tableBody = $('donations-table-body');
const detailsModal = $('donation-details-modal');

let currentPage = 1;
let appliedParams = {};

let requestVersion = 0;
let monthlyVersion = 0;
let detailsVersion = 0;
let searchTimer;

const statusColors = {
    paid: 'success',
    failed: 'danger',
    cancelled: 'warning',
    refunded: 'info'
};


/* =========================================
   Helpers
========================================= */

function element(tag, className = '', text = '') {
    const node = document.createElement(tag);

    node.className = className;
    node.textContent = text ?? '—';

    return node;
}

function responseData(response) {
    if (!response.data.success) {
        throw new Error(
            response.data.message || 'Request failed.'
        );
    }

    return response.data.data;
}

function errorMessage(error) {
    const body = error.response?.data;

    return body?.errors
        ? Object.values(body.errors).flat().join(' ')
        : body?.message || error.message || 'Request failed.';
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

function money(amount, currency) {
    if (amount == null) return '—';

    const formatted = Number(amount).toLocaleString(
        'en-US',
        {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        }
    );

    return `${formatted} ${currency ?? ''}`.trim();
}

function date(value) {
    if (!value) return '—';

    const parsed = new Date(value);

    return Number.isNaN(parsed.getTime())
        ? '—'
        : parsed.toLocaleString('en-US', {
            year: 'numeric',
            month: 'short',
            day: 'numeric',
            hour: '2-digit',
            minute: '2-digit'
        });
}

function refreshIcons() {
    createIcons({
        icons: {
            HandHeart, Users, Percent, Wallet,
            CheckCircle, XCircle, Eye, X
        }
    });
}

function statusBadge(status) {
    return element(
        'span',
        `status-badge status-${statusColors[status] || 'neutral'}`,
        label(status)
    );
}

function cell(row, value) {
    const td = document.createElement('td');

    if (value instanceof Node) {
        td.appendChild(value);
    } else {
        td.textContent = value ?? '—';
    }

    row.appendChild(td);
}


/* =========================================
   Financial Summary
========================================= */

function renderAmounts(id, items, received = false) {
    const container = $(id);

    container.replaceChildren();

    if (!items.length) {
        container.appendChild(
            element(
                'div',
                'financial-empty',
                'No transactions recorded.'
            )
        );

        return;
    }

    items.forEach(item => {
        const card = element('div', 'financial-summary-card');

        card.append(
            element(
                'p',
                'text-sm font-medium text-muted',
                item.currency
            ),

            element(
                'h3',
                'mt-2 text-2xl font-semibold text-heading',
                money(item.total_amount, item.currency)
            ),

            element(
                'p',
                'mt-2 text-sm text-muted',
                `${number(item.donations_count)} donations`
            )
        );

        if (received) {
            const details = element(
                'div',
                'financial-summary-details'
            );

            [
                ['Average', item.average_amount],
                ['Highest', item.highest_amount]
            ].forEach(([title, amount]) => {
                const row = element(
                    'div',
                    'flex justify-between gap-3'
                );

                row.append(
                    element('span', 'text-muted', title),

                    element(
                        'span',
                        'font-medium text-heading',
                        money(amount, item.currency)
                    )
                );

                details.appendChild(row);
            });

            card.appendChild(details);
        }

        container.appendChild(card);
    });
}


/* =========================================
   Donation Statistics
========================================= */

async function loadStatistics() {
    try {
        const response = await api.get(
            `${endpoint}/statistics`
        );

        const data = responseData(response);

        const values = {
            ...data,
            ...data.by_status
        };

        document.querySelectorAll('[data-donation-stat]')
            .forEach(card => {
                const key = card.dataset.donationStat;
                const value = values[key];

                card.textContent =
                    key === 'success_rate'
                        ? `${number(value)}%`
                        : number(value);
            });

        renderAmounts(
            'received-amounts',
            data.received_amounts,
            true
        );

        renderAmounts(
            'refunded-amounts',
            data.refunded_amounts
        );

        const statuses = Object.entries(
            data.by_status
        );

        await renderDonutChart(
            'donation-status-chart',

            statuses.map(([key]) => label(key)),

            statuses.map(([, value]) => Number(value))
        );

    } catch (error) {
        showChartMessage(
            'donation-status-chart',
            'Unable to load donation statistics.'
        );

        ['received-amounts', 'refunded-amounts']
            .forEach(id => {
                if ($(id).textContent === 'Loading...') {
                    $(id).textContent =
                        'Unable to load financial data.';
                }
            });

        console.error(error);
    }
}


/* =========================================
   Payment Methods & Currency Options
========================================= */

function fillSelect(id, items, placeholder = null) {
    const select = $(id);
    const previous = select.value;

    select.replaceChildren();

    if (placeholder !== null) {
        select.add(new Option(placeholder, ''));
    }

    items.forEach(value => {
        select.add(new Option(label(value), value));
    });

    if ([...select.options].some(
        option => option.value === previous
    )) {
        select.value = previous;
    }
}

async function loadPaymentMethods() {
    try {
        const response = await api.get(
            `${endpoint}/payment-methods`
        );

        const data = responseData(response);

        const methods = new Map();
        const currencies = new Set();

        data.forEach(item => {
            if (item.payment_method) {
                const previous =
                    methods.get(item.payment_method) || 0;

                methods.set(
                    item.payment_method,
                    previous + Number(item.donations_count)
                );
            }

            if (item.currency) {
                currencies.add(item.currency);
            }
        });

        fillSelect(
            'donation-method',
            [...methods.keys()].sort(),
            'All Methods'
        );

        fillSelect(
            'donation-currency',
            [...currencies].sort(),
            'All Currencies'
        );

        fillSelect(
            'monthly-currency',
            [...new Set(['JOD', ...currencies])].sort()
        );

        await renderDonutChart(
            'payment-methods-chart',

            [...methods.keys()].map(label),

            [...methods.values()]
        );

    } catch (error) {
        showChartMessage(
            'payment-methods-chart',
            'Unable to load payment methods.'
        );

        console.error(error);
    }
}


/* =========================================
   Monthly Donation Statistics
========================================= */

async function loadMonthlyStatistics() {
    const version = ++monthlyVersion;

    const year = Number($('monthly-year').value);
    const currency = $('monthly-currency').value;

    if (
        !Number.isInteger(year) ||
        year < 2000 ||
        year > 2100 ||
        !currency
    ) {
        showError('Please select a valid year and currency.');
        return;
    }

    try {
        const response = await api.get(
            `${endpoint}/monthly-statistics`,
            {
                params: { year, currency }
            }
        );

        if (version !== monthlyVersion) return;

        const data = responseData(response);

        await renderBarChart(
            'monthly-donations-chart',

            data.months.map(
                item => item.month_name
            ),

            [{
                name: `Received (${data.currency})`,

                data: data.months.map(
                    item => Number(item.total_amount)
                )
            }]
        );

    } catch (error) {
        if (version !== monthlyVersion) return;

        showChartMessage(
            'monthly-donations-chart',
            'Unable to load monthly donations.'
        );

        console.error(error);
    }
}


/* =========================================
   Filters
========================================= */

function readFilters() {
    const params = {};

    for (const [key, value] of new FormData(filters)) {
        const clean = String(value).trim();

        if (clean !== '') {
            params[key] = clean;
        }
    }

    return params;
}

function validateFilters() {
    const from = $('donation-date-from').value;
    const to = $('donation-date-to').value;

    if (from && to && to < from) {
        showError(
            'End date must be after or equal to start date.'
        );

        return false;
    }

    const min = $('min-amount').value;
    const max = $('max-amount').value;

    if (
        min !== '' &&
        max !== '' &&
        Number(max) < Number(min)
    ) {
        showError(
            'Maximum amount must be greater than or equal to minimum amount.'
        );

        return false;
    }

    return true;
}


/* =========================================
   Fetch Donations
========================================= */

function tableState(message) {
    const row = document.createElement('tr');

    const td = element('td', 'table-state', message);

    td.colSpan = 8;

    row.appendChild(td);
    tableBody.replaceChildren(row);
}

async function loadDonations(page = 1) {
    const version = ++requestVersion;

    tableState('Loading donations...');

    $('donations-pagination').replaceChildren();

    $('donations-pagination-info').textContent =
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
            return loadDonations(
                Math.max(1, data.last_page)
            );
        }

        currentPage = data.current_page;

        renderTable(data.data);
        renderPagination(data);

    } catch (error) {
        if (version !== requestVersion) return;

        tableState(errorMessage(error));

        $('donations-pagination-info').textContent =
            'Request failed';

        const retry = element(
            'button',
            'btn-secondary',
            'Try Again'
        );

        retry.type = 'button';

        retry.addEventListener('click', () => {
            loadDonations(page);
        });

        $('donations-pagination').appendChild(retry);
    }
}


/* =========================================
   Donations Table
========================================= */

function renderTable(items) {
    tableBody.replaceChildren();

    if (!items.length) {
        tableState('No donations found.');
        return;
    }

    items.forEach(item => {
        const row = document.createElement('tr');

        cell(row, `#${item.id}`);

        // Donor Information

        const donor = element(
            'div',
            'table-user-name',

            item.user?.name ||
            `User #${item.user_id ?? '—'}`
        );

        donor.appendChild(
            element(
                'span',
                'table-subtitle',
                item.user?.email || 'Account unavailable'
            )
        );

        if (item.user?.deleted_at) {
            donor.appendChild(
                element(
                    'span',
                    'table-subtitle text-danger',
                    'Deleted account'
                )
            );
        }

        cell(row, donor);

        // Amount

        cell(
            row,
            element(
                'span',
                'font-semibold text-heading whitespace-nowrap',
                money(item.amount, item.currency)
            )
        );

        cell(row, label(item.payment_method));

        cell(row, statusBadge(item.payment_status));

        cell(
            row,
            element(
                'span',
                'transaction-reference',
                item.transaction_reference || '—'
            )
        );

        cell(row, date(item.created_at));

        // View Action

        const actions = element('div', 'table-actions');

        const view = element(
            'button',
            'table-action table-action-view'
        );

        view.type = 'button';
        view.dataset.id = String(item.id);

        view.title = 'View donation';
        view.setAttribute('aria-label', 'View donation');

        const icon = element('i', 'h-4 w-4');

        icon.dataset.lucide = 'eye';

        view.appendChild(icon);
        actions.appendChild(view);

        cell(row, actions);

        tableBody.appendChild(row);
    });

    refreshIcons();
}


/* =========================================
   Pagination
========================================= */

function renderPagination(data) {
    const container = $('donations-pagination');

    container.replaceChildren();

    $('donations-pagination-info').textContent =
        `Showing ${data.from ?? 0}–${data.to ?? 0} ` +
        `of ${data.total} donations`;

    if (!data.total) return;

    function addButton(text, page, disabled, active = false) {
        const button = element(
            'button',
            `pagination-button${active ? ' active' : ''}`,
            text
        );

        button.type = 'button';
        button.disabled = disabled;

        if (active) {
            button.setAttribute('aria-current', 'page');
        }

        button.addEventListener('click', () => {
            loadDonations(page);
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

    const end = Math.min(data.last_page, start + 4);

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
   Donation Details
========================================= */

function detailField(title, value) {
    const field = element('div', 'detail-field');

    field.appendChild(
        element('p', 'detail-label', title)
    );

    field.appendChild(
        value instanceof Node
            ? value
            : element('p', 'detail-value', value ?? '—')
    );

    return field;
}

function detailsSection(container, title, fields) {
    container.appendChild(
        element(
            'h3',
            'mb-3 mt-5 font-semibold text-heading',
            title
        )
    );

    const grid = element('div', 'details-grid');

    fields.forEach(([name, value]) => {
        grid.appendChild(detailField(name, value));
    });

    container.appendChild(grid);
}

async function viewDonation(id) {
    const version = ++detailsVersion;

    const content = $('donation-details-content');

    content.textContent = 'Loading donation details...';

    detailsModal.showModal();

    try {
        const response = await api.get(
            `${endpoint}/${id}`
        );

        if (
            version !== detailsVersion ||
            !detailsModal.open
        ) return;

        const item = responseData(response);

        content.replaceChildren();

        const amountCard = element(
            'div',
            'financial-summary-card text-center'
        );

        amountCard.append(
            element(
                'p',
                'text-sm text-muted',
                'Donation Amount'
            ),

            element(
                'h3',
                'my-3 text-3xl font-semibold text-heading',
                money(item.amount, item.currency)
            ),

            statusBadge(item.payment_status)
        );

        content.appendChild(amountCard);

        detailsSection(content, 'Transaction Information', [
            ['Donation ID', `#${item.id}`],
            ['Currency', item.currency],
            ['Payment Method', label(item.payment_method)],
            ['Payment Status', statusBadge(item.payment_status)],
            ['Transaction Reference', item.transaction_reference],
            ['Created Date', date(item.created_at)],
            ['Last Updated', date(item.updated_at)]
        ]);

        detailsSection(content, 'Donor Information', [
            ['User ID', item.user_id],
            ['Name', item.user?.name],
            ['Email', item.user?.email],
            ['Phone', item.user?.phone],

            [
                'Account Status',
                item.user
                    ? item.user.deleted_at
                        ? 'Deleted'
                        : 'Active'
                    : 'Unavailable'
            ]
        ]);

    } catch (error) {
        if (
            version !== detailsVersion ||
            !detailsModal.open
        ) return;

        content.textContent = errorMessage(error);
    }
}


/* =========================================
   Events
========================================= */

function registerEvents() {
    filters.addEventListener('submit', event => {
        event.preventDefault();

        clearTimeout(searchTimer);

        if (!validateFilters()) return;

        appliedParams = readFilters();

        loadDonations(1);
    });

    filters.addEventListener('reset', () => {
        clearTimeout(searchTimer);

        setTimeout(() => {
            appliedParams = readFilters();
            loadDonations(1);
        }, 0);
    });

    $('donation-search').addEventListener('input', () => {
        clearTimeout(searchTimer);

        searchTimer = setTimeout(() => {
            filters.requestSubmit();
        }, 400);
    });

    $('monthly-filters').addEventListener('submit', event => {
        event.preventDefault();

        loadMonthlyStatistics();
    });

    tableBody.addEventListener('click', event => {
        const button = event.target.closest(
            'button[data-id]'
        );

        if (!button || detailsModal.open) return;

        viewDonation(button.dataset.id);
    });

    $('close-donation-details')
        .addEventListener('click', () => {
            detailsModal.close();
        });

    $('close-donation-modal')
        .addEventListener('click', () => {
            detailsModal.close();
        });

    detailsModal.addEventListener('close', () => {
        detailsVersion++;
    });
}


/* =========================================
   Initialization
========================================= */

async function initializeDonations() {
    if (!(await layoutReady)) return;

    registerEvents();
    refreshIcons();

    appliedParams = readFilters();

    await Promise.allSettled([
        loadDonations(1),
        loadStatistics(),
        loadPaymentMethods(),
        loadMonthlyStatistics()
    ]);
}

initializeDonations();
