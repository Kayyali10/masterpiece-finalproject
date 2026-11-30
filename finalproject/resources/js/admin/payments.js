
import api from './api';
import { layoutReady } from './layout';
import { showSuccess, showError, confirmAction } from './alerts';
import { renderBarChart, showChartMessage } from './charts';
import { createIcons, icons } from 'lucide';

const $ = id => document.getElementById(id);
const endpoint = '/payments';
const filters = $('payment-filters');
const modal = $('payment-details-modal');

let payments = [], appliedParams = {};
let currentPage = 1, lastPage = 1, requestVersion = 0, chartVersion = 0;
let searchTimeout, busy = false;

const statusColors = {
    pending: 'warning',
    paid: 'success',
    failed: 'danger',
    cancelled: 'danger',
    refunded: 'neutral',
};

const label = value => value
    ? String(value).replaceAll('_', ' ').replace(/\b\w/g, char => char.toUpperCase())
    : '—';

const money = (value, currency = 'JOD') => `${Number(value ?? 0).toFixed(2)} ${currency}`;
const formatDate = value => value ? new Date(value).toLocaleString('en-GB') : '—';
const errorMessage = (error, fallback) => error.response?.data?.message || fallback;
const refreshIcons = () => createIcons({ icons });

// Initialization
async function init() {
    if (!await layoutReady) return;

    bindEvents();
    refreshIcons();
    await Promise.all([loadStatistics(), loadMonthlyRevenue(), applyFilters()]);
}

// Statistics
async function loadStatistics() {
    try {
        const { data } = await api.get(`${endpoint}/statistics`, {
            params: { currency: 'JOD' },
        });

        const stats = data.data;
        const financialFields = ['total_revenue', 'refunded_amount'];

        document.querySelectorAll('[data-payment-stat]').forEach(el => {
            const key = el.dataset.paymentStat;
            el.textContent = financialFields.includes(key)
                ? money(stats[key], stats.currency)
                : Number(stats[key] ?? 0).toLocaleString();
        });
    } catch (error) {
        showError(errorMessage(error, 'Unable to load payment statistics.'));
    }
}

// Monthly Revenue Chart
async function loadMonthlyRevenue() {
    const version = ++chartVersion;

    try {
        const { data } = await api.get(`${endpoint}/monthly-statistics`, {
            params: { year: $('revenue-year').value, currency: 'JOD' },
        });

        if (version !== chartVersion) return;

        const months = data.data.months ?? [];

        if (!months.some(item => Number(item.total_amount) > 0)) {
            return showChartMessage('monthly-revenue-chart', 'No revenue available for this year');
        }

        renderBarChart('monthly-revenue-chart',
            months.map(item => item.month_name),
            [{ name: 'Revenue (JOD)', data: months.map(item => Number(item.total_amount)) }]
        );
    } catch {
        if (version === chartVersion) {
            showChartMessage('monthly-revenue-chart', 'Unable to load monthly revenue');
        }
    }
}

// Filters & Pagination
function applyFilters() {
    clearTimeout(searchTimeout);

    if ($('date-from').value && $('date-to').value
        && $('date-from').value > $('date-to').value) {
        return showError('To date must be after or equal to from date.');
    }

    appliedParams = Object.fromEntries(
        [...new FormData(filters)].filter(([, value]) => String(value).trim() !== '')
    );

    return loadPayments(1);
}

async function loadPayments(page = 1) {
    const version = ++requestVersion;
    setTableMessage('Loading payments...');
    $('prev-page').disabled = $('next-page').disabled = true;

    try {
        const { data } = await api.get(endpoint, {
            params: { ...appliedParams, currency: 'JOD', page },
        });

        if (version !== requestVersion) return;

        const result = data.data;
        currentPage = result.current_page;
        lastPage = result.last_page;

        if (currentPage > lastPage) return loadPayments(lastPage);

        payments = result.data;
        renderPayments();

        $('payment-pagination-info').textContent =
            `Showing ${result.from ?? 0} to ${result.to ?? 0} of ${result.total} payments`;

        $('current-page').textContent = `${currentPage} / ${lastPage}`;
        $('prev-page').disabled = currentPage <= 1;
        $('next-page').disabled = currentPage >= lastPage;
    } catch (error) {
        if (version !== requestVersion) return;

        payments = [];
        setTableMessage('Unable to load payments.');
        $('payment-pagination-info').textContent = '';
        $('current-page').textContent = '—';
        showError(errorMessage(error, 'Unable to load payments.'));
    }
}

function setTableMessage(message) {
    const row = document.createElement('tr');
    const cell = document.createElement('td');

    cell.colSpan = 8;
    cell.className = 'table-state';
    cell.textContent = message;

    row.append(cell);
    $('payments-table-body').replaceChildren(row);
}

// Payment Rules
function canConfirm(payment) {
    return payment.payment_method === 'cash_on_delivery'
        && payment.payment_status === 'pending'
        && payment.order?.status === 'shipped';
}

// Render Payments
function renderPayments() {
    const tbody = $('payments-table-body');
    tbody.replaceChildren();

    if (!payments.length) return setTableMessage('No payments found.');

    payments.forEach(payment => {
        const row = document.createElement('tr');
        row.dataset.id = payment.id;

        row.innerHTML = `
            <td data-cell="id"></td>
            <td class="font-semibold" data-cell="order"></td>
            <td>
                <p class="table-user-name" data-cell="customer"></p>
                <p class="table-subtitle" data-cell="email"></p>
            </td>
            <td class="font-semibold" data-cell="amount"></td>
            <td data-cell="method"></td>
            <td data-cell="status"></td>
            <td data-cell="paid-at"></td>
            <td>
                <div class="table-actions">
                    <button class="table-action" data-action="view"
                            title="View Details" aria-label="View Details">
                        <i data-lucide="eye"></i>
                    </button>
                    <button class="table-action table-action-confirm" data-action="confirm"
                            title="Confirm Payment" aria-label="Confirm Payment">
                        <i data-lucide="check-circle"></i>
                    </button>
                </div>
            </td>
        `;

        const cell = name => row.querySelector(`[data-cell="${name}"]`);

        cell('id').textContent = payment.id;
        cell('order').textContent = payment.order?.order_number ?? '—';
        cell('customer').textContent = payment.order?.user?.name ?? payment.order?.recipient_name ?? '—';
        cell('email').textContent = payment.order?.user?.email ?? '—';
        cell('amount').textContent = money(payment.amount, payment.currency);
        cell('method').textContent = label(payment.payment_method);
        cell('status').append(statusBadge(payment.payment_status));
        cell('paid-at').textContent = formatDate(payment.paid_at);

        const confirmBtn = row.querySelector('[data-action="confirm"]');
        confirmBtn.disabled = !canConfirm(payment);

        if (confirmBtn.disabled) {
            confirmBtn.title = 'Only pending cash payments for shipped orders can be confirmed';
        }

        tbody.append(row);
    });

    refreshIcons();
}

function statusBadge(status) {
    const badge = document.createElement('span');
    badge.className = `status-badge status-${statusColors[status] ?? 'neutral'}`;
    badge.textContent = label(status);
    return badge;
}

// Payment Details
function showPaymentDetails(payment) {
    const order = payment.order;
    const content = $('payment-details-content');

    content.replaceChildren(
        detailsSection('Payment Information', {
            'Payment ID': payment.id,
            'Amount': money(payment.amount, payment.currency),
            'Currency': payment.currency,
            'Payment Method': label(payment.payment_method),
            'Payment Status': label(payment.payment_status),
            'Transaction Reference': payment.transaction_reference,
            'Paid At': formatDate(payment.paid_at),
            'Created At': formatDate(payment.created_at),
        }),
        detailsSection('Order Information', {
            'Order Number': order?.order_number,
            'Order Status': label(order?.status),
            'Order Total': order ? money(order.total_amount, payment.currency) : '—',
            'Order Date': formatDate(order?.created_at),
        }),
        detailsSection('Customer Information', {
            'Customer Name': order?.user?.name,
            'Email': order?.user?.email,
            'Recipient Name': order?.recipient_name,
            'Phone': order?.phone,
        })
    );

    $('payment-details-title').textContent = `Payment #${payment.id}`;
    modal.showModal();
}

function detailsSection(title, fields) {
    const section = document.createElement('section');
    section.innerHTML = '<h3 class="payment-section-title"></h3><div class="details-grid"></div>';
    section.firstElementChild.textContent = title;

    Object.entries(fields).forEach(([name, value]) => {
        const field = document.createElement('div');
        field.className = 'detail-field';
        field.innerHTML = '<p class="detail-label"></p><p class="detail-value break-words"></p>';
        field.firstElementChild.textContent = name;
        field.lastElementChild.textContent = value ?? '—';
        section.lastElementChild.append(field);
    });

    return section;
}

// Confirm Cash Payment
async function confirmPayment(payment) {
    if (!canConfirm(payment)) {
        return showError('This payment cannot be confirmed.');
    }

    const confirmed = await confirmAction(
        'Confirm Payment?',
        `Confirm that ${money(payment.amount, payment.currency)} has actually been collected for order ${payment.order?.order_number}?`,
        'Confirm Payment'
    );

    if (!confirmed) return;

    const { data } = await api.patch(`${endpoint}/${payment.id}/confirm`);

    showSuccess(data.message);
    await Promise.all([
        loadPayments(currentPage),
        loadStatistics(),
        loadMonthlyRevenue(),
    ]);
}

// Events
function bindEvents() {
    $('revenue-year').addEventListener('change', loadMonthlyRevenue);

    filters.addEventListener('submit', event => {
        event.preventDefault();
        applyFilters();
    });

    filters.addEventListener('reset', () => {
        clearTimeout(searchTimeout);
        setTimeout(applyFilters, 0);
    });

    $('payment-search').addEventListener('input', () => {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(applyFilters, 400);
    });

    $('prev-page').addEventListener('click', () => {
        if (currentPage > 1) loadPayments(currentPage - 1);
    });

    $('next-page').addEventListener('click', () => {
        if (currentPage < lastPage) loadPayments(currentPage + 1);
    });

    $('close-payment-modal').addEventListener('click', () => modal.close());
    $('close-details-btn').addEventListener('click', () => modal.close());

    $('payments-table-body').addEventListener('click', async event => {
        const button = event.target.closest('[data-action]');
        if (!button || button.disabled || busy) return;

        const id = button.closest('tr').dataset.id;
        busy = true;

        try {
            const { data } = await api.get(`${endpoint}/${id}`);
            const payment = data.data;

            if (button.dataset.action === 'view') showPaymentDetails(payment);
            if (button.dataset.action === 'confirm') await confirmPayment(payment);
        } catch (error) {
            const errors = error.response?.data?.errors;
            showError(Object.values(errors ?? {}).flat().join(' ')
                || errorMessage(error, 'Unable to complete payment action.'));
        } finally {
            busy = false;
        }
    });
}

init();
