
import api from './api';
import { layoutReady } from './layout';
import { showSuccess, showError } from './alerts';
import { renderDonutChart, showChartMessage } from './charts';
import { createIcons, icons } from 'lucide';

const $ = id => document.getElementById(id);
const endpoint = '/orders';
const filters = $('order-filters');
const detailsModal = $('order-details-modal');
const statusModal = $('order-status-modal');
const cancelModal = $('cancel-order-modal');

let orders = [], appliedParams = {};
let currentPage = 1, lastPage = 1, requestVersion = 0;
let searchTimeout, saving = false, opening = false;

const transitions = {
    pending: 'confirmed',
    confirmed: 'processing',
    processing: 'shipped',
    shipped: 'delivered',
};

const statusColors = {
    pending: 'warning',
    confirmed: 'info',
    processing: 'info',
    shipped: 'info',
    delivered: 'success',
    paid: 'success',
    cancelled: 'danger',
    failed: 'danger',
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
    await Promise.all([loadStatistics(), applyFilters()]);
}

// Statistics
async function loadStatistics() {
    try {
        const { data } = await api.get(`${endpoint}/statistics`);
        const stats = data.data;
        const values = { total_orders: stats.total_orders, ...stats.by_status };

        document.querySelectorAll('[data-order-stat]').forEach(el => {
            el.textContent = Number(values[el.dataset.orderStat] ?? 0).toLocaleString();
        });

        const entries = Object.entries(stats.by_status);

        if (Number(stats.total_orders) > 0) {
            renderDonutChart('orders-status-chart',
                entries.map(([status]) => label(status)),
                entries.map(([, total]) => Number(total))
            );
        } else {
            showChartMessage('orders-status-chart', 'No orders available');
        }
    } catch {
        showChartMessage('orders-status-chart', 'Unable to load statistics');
    }
}

// Filters & Pagination
function applyFilters() {
    clearTimeout(searchTimeout);

    if ($('date-from').value && $('date-to').value
        && $('date-from').value > $('date-to').value) {
        showError('To date must be after or equal to from date.');
        return;
    }

    appliedParams = Object.fromEntries(
        [...new FormData(filters)].filter(([, value]) => String(value).trim() !== '')
    );

    return loadOrders(1);
}

async function loadOrders(page = 1) {
    const version = ++requestVersion;
    setTableMessage('Loading orders...');
    $('prev-page').disabled = $('next-page').disabled = true;

    try {
        const { data } = await api.get(endpoint, {
            params: { ...appliedParams, page },
        });

        if (version !== requestVersion) return;

        const result = data.data;
        currentPage = result.current_page;
        lastPage = result.last_page;

        if (currentPage > lastPage) return loadOrders(lastPage);

        orders = result.data;
        renderOrders();

        $('order-pagination-info').textContent =
            `Showing ${result.from ?? 0} to ${result.to ?? 0} of ${result.total} orders`;

        $('current-page').textContent = `${currentPage} / ${lastPage}`;
        $('prev-page').disabled = currentPage <= 1;
        $('next-page').disabled = currentPage >= lastPage;
    } catch (error) {
        if (version !== requestVersion) return;

        orders = [];
        setTableMessage('Unable to load orders.');
        $('order-pagination-info').textContent = '';
        $('current-page').textContent = '—';
        showError(errorMessage(error, 'Unable to load orders.'));
    }
}

function setTableMessage(message) {
    const row = document.createElement('tr');
    const cell = document.createElement('td');

    cell.colSpan = 9;
    cell.className = 'table-state';
    cell.textContent = message;

    row.append(cell);
    $('orders-table-body').replaceChildren(row);
}

// Order Rules
function canCancel(order) {
    return ['pending', 'confirmed', 'processing'].includes(order.status)
        && order.payment?.payment_status !== 'paid'
        && !(order.payment?.payment_method === 'online_payment'
            && order.payment?.payment_status === 'pending');
}

function getStatusRestriction(order) {
    const payment = order.payment;
    if (!payment) return 'Order payment record is missing.';

    const paid = payment.payment_status === 'paid';
    const pendingCash = payment.payment_method === 'cash_on_delivery'
        && payment.payment_status === 'pending';

    if (!paid && !pendingCash) {
        return 'Order payment is not eligible for processing.';
    }

    if (transitions[order.status] === 'delivered' && !paid) {
        return 'Confirm the collected payment before completing delivery.';
    }

    return '';
}

// Render Orders
function renderOrders() {
    const tbody = $('orders-table-body');
    tbody.replaceChildren();

    if (!orders.length) return setTableMessage('No orders found.');

    orders.forEach(order => {
        const row = document.createElement('tr');
        row.dataset.id = order.id;

        row.innerHTML = `
            <td><p class="font-semibold" data-cell="number"></p></td>
            <td>
                <p class="table-user-name" data-cell="customer"></p>
                <p class="table-subtitle" data-cell="email"></p>
            </td>
            <td data-cell="items"></td>
            <td class="font-semibold" data-cell="amount"></td>
            <td data-cell="method"></td>
            <td data-cell="payment"></td>
            <td data-cell="status"></td>
            <td data-cell="date"></td>
            <td>
                <div class="table-actions">
                    <button class="table-action" data-action="view" title="View Details" aria-label="View Details">
                        <i data-lucide="eye"></i>
                    </button>
                    <button class="table-action table-action-edit" data-action="status"
                            title="Update Status" aria-label="Update Status">
                        <i data-lucide="refresh-cw"></i>
                    </button>
                    <button class="table-action table-action-delete" data-action="cancel"
                            title="Cancel Order" aria-label="Cancel Order">
                        <i data-lucide="x-circle"></i>
                    </button>
                </div>
            </td>
        `;

        const cell = name => row.querySelector(`[data-cell="${name}"]`);

        cell('number').textContent = order.order_number;
        cell('customer').textContent = order.user?.name ?? order.recipient_name;
        cell('email').textContent = order.user?.email ?? '—';
        cell('items').textContent = order.order_items_count ?? 0;
        cell('amount').textContent = money(order.total_amount, order.payment?.currency);
        cell('method').textContent = label(order.payment?.payment_method);
        cell('payment').append(statusBadge(order.payment?.payment_status));
        cell('status').append(statusBadge(order.status));
        cell('date').textContent = formatDate(order.created_at);

        row.querySelector('[data-action="status"]').disabled = !transitions[order.status];
        row.querySelector('[data-action="cancel"]').disabled = !canCancel(order);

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

// Order Details
function showOrderDetails(order) {
    const content = $('order-details-content');
    const payment = order.payment;
    const currency = payment?.currency ?? 'JOD';

    content.replaceChildren(
        detailsSection('Order Information', {
            'Order Number': order.order_number,
            'Order Status': label(order.status),
            'Created At': formatDate(order.created_at),
            'Delivered At': formatDate(order.delivered_at),
        }),
        detailsSection('Customer & Delivery', {
            'Customer': order.user?.name,
            'Email': order.user?.email,
            'Recipient Name': order.recipient_name,
            'Phone': order.phone,
            'Shipping Address': order.shipping_address,
            'Notes': order.notes,
        }),
        createItemsTable(order.order_items ?? [], currency),
        detailsSection('Order Summary', {
            'Subtotal': money(order.subtotal, currency),
            'Shipping Fee': money(order.shipping_fee, currency),
            'Total Amount': money(order.total_amount, currency),
        }),
        detailsSection('Payment Information', {
            'Payment Method': label(payment?.payment_method),
            'Payment Status': label(payment?.payment_status),
            'Amount': payment ? money(payment.amount, currency) : '—',
            'Transaction Reference': payment?.transaction_reference,
            'Paid At': formatDate(payment?.paid_at),
        })
    );

    if (order.status === 'cancelled') {
        content.append(detailsSection('Cancellation Information', {
            'Cancelled At': formatDate(order.cancelled_at),
            'Reason': order.cancellation_reason,
        }));
    }

    $('order-details-title').textContent = `Order #${order.order_number}`;
    detailsModal.showModal();
}

function detailsSection(title, fields) {
    const section = document.createElement('section');
    section.innerHTML = '<h3 class="order-section-title"></h3><div class="details-grid"></div>';
    section.firstElementChild.textContent = title;

    Object.entries(fields).forEach(([label, value]) => {
        const field = document.createElement('div');
        field.className = 'detail-field';
        field.innerHTML = '<p class="detail-label"></p><p class="detail-value whitespace-pre-wrap break-words"></p>';

        field.firstElementChild.textContent = label;
        field.lastElementChild.textContent = value ?? '—';
        section.lastElementChild.append(field);
    });

    return section;
}

function createItemsTable(items, currency) {
    const section = document.createElement('section');

    section.innerHTML = `
        <h3 class="order-section-title">Order Items</h3>
        <div class="management-table-wrapper">
            <table class="management-table order-items-table">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Quantity</th>
                        <th>Unit Price</th>
                        <th>Subtotal</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    `;

    const tbody = section.querySelector('tbody');

    items.forEach(item => {
        const row = document.createElement('tr');
        const values = [
            `${item.product_name} (${item.product_sku})`,
            item.quantity,
            money(item.unit_price, currency),
            money(item.subtotal, currency),
        ];

        values.forEach(value => {
            const cell = document.createElement('td');
            cell.textContent = value;
            row.append(cell);
        });

        tbody.append(row);
    });

    if (!items.length) {
        tbody.innerHTML = '<tr><td colspan="4" class="table-state">No order items.</td></tr>';
    }

    return section;
}

// Update Status
function openStatusModal(order) {
    const nextStatus = transitions[order.status];
    if (!nextStatus) return showError('This order cannot be updated.');

    $('status-order-id').value = order.id;
    $('status-order-number').textContent = `Order #${order.order_number}`;
    $('current-order-status').textContent = label(order.status);
    $('new-order-status').replaceChildren(new Option(label(nextStatus), nextStatus));
    $('status-form-error').hidden = true;

    const restriction = getStatusRestriction(order);

    $('payment-notice').textContent = restriction;
    $('payment-notice').hidden = !restriction;
    $('save-status').disabled = Boolean(restriction);

    statusModal.showModal();
}

// Cancel Order
function openCancelModal(order) {
    if (!canCancel(order)) return showError('This order cannot be cancelled.');

    $('cancel-order-form').reset();
    $('cancel-order-id').value = order.id;
    $('cancel-order-number').textContent = `Order #${order.order_number}`;
    $('cancel-form-error').hidden = true;

    cancelModal.showModal();
}

// Save Changes
async function submitAction(url, payload, modal, button, errorBox) {
    if (saving) return;

    saving = true;
    button.disabled = true;
    errorBox.hidden = true;

    const originalText = button.textContent;
    button.textContent = 'Please wait...';

    try {
        const { data } = await api.patch(url, payload);

        modal.close();
        showSuccess(data.message);
        await Promise.all([loadOrders(currentPage), loadStatistics()]);
    } catch (error) {
        const errors = error.response?.data?.errors;

        errorBox.textContent = Object.values(errors ?? {}).flat().join(' ')
            || errorMessage(error, 'Unable to complete action.');

        errorBox.hidden = false;
    } finally {
        saving = false;
        button.disabled = false;
        button.textContent = originalText;
    }
}

// Events
function bindEvents() {
    filters.addEventListener('submit', event => {
        event.preventDefault();
        applyFilters();
    });

    filters.addEventListener('reset', () => {
        clearTimeout(searchTimeout);
        setTimeout(applyFilters, 0);
    });

    $('order-search').addEventListener('input', () => {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(applyFilters, 400);
    });

    $('prev-page').addEventListener('click', () => {
        if (currentPage > 1) loadOrders(currentPage - 1);
    });

    $('next-page').addEventListener('click', () => {
        if (currentPage < lastPage) loadOrders(currentPage + 1);
    });

    $('orders-table-body').addEventListener('click', async event => {
        const button = event.target.closest('[data-action]');
        if (!button || button.disabled || saving || opening) return;

        const id = button.closest('tr').dataset.id;
        opening = true;

        try {
            const { data } = await api.get(`${endpoint}/${id}`);
            const order = data.data;

            if (button.dataset.action === 'view') showOrderDetails(order);
            if (button.dataset.action === 'status') openStatusModal(order);
            if (button.dataset.action === 'cancel') openCancelModal(order);
        } catch (error) {
            showError(errorMessage(error, 'Unable to load order.'));
        } finally {
            opening = false;
        }
    });

    $('order-status-form').addEventListener('submit', event => {
        event.preventDefault();
        if ($('save-status').disabled) return;

        submitAction(
            `${endpoint}/${$('status-order-id').value}/status`,
            { status: $('new-order-status').value },
            statusModal, $('save-status'), $('status-form-error')
        );
    });

    $('cancel-order-form').addEventListener('submit', event => {
        event.preventDefault();

        const reason = $('cancellation-reason').value.trim();
        if (!reason) return showError('Cancellation reason is required.');

        submitAction(
            `${endpoint}/${$('cancel-order-id').value}/cancel`,
            { cancellation_reason: reason },
            cancelModal, $('confirm-cancel'), $('cancel-form-error')
        );
    });

    document.querySelectorAll('[data-close-dialog]').forEach(button => {
        button.addEventListener('click', () => {
            if (!saving) $(button.dataset.closeDialog).close();
        });
    });

    [statusModal, cancelModal].forEach(modal => {
        modal.addEventListener('cancel', event => {
            if (saving) event.preventDefault();
        });
    });
}

init();
