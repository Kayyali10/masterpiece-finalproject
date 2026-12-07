
import api from './api';
import { layoutReady, reflectAppliedFilters } from './layout';
import { showSuccess, showError, confirmAction } from './alerts';
import { renderBarChart, showChartMessage } from './charts';
import { createIcons, icons } from 'lucide';

const $ = id => document.getElementById(id);
const endpoint = '/payments';

const responseMessages = new Map([
    ['Payment confirmed successfully', 'تم تأكيد الدفع.'],
    ['Payment not found', 'الدفعة غير موجودة.'],
    ['Only cash on delivery payments can be confirmed manually.', 'يمكن تأكيد الدفع عند الاستلام يدويًا فقط.'],
    ['Only pending payments can be confirmed.', 'يمكن تأكيد المدفوعات قيد الانتظار فقط.'],
    ['Payment can only be confirmed for shipped orders.', 'يمكن تأكيد الدفع للطلبات المشحونة فقط.'],
    ['Payment amount does not match the order total.', 'مبلغ الدفعة لا يطابق إجمالي الطلب.']
]);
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

const labels = new Map([
    ['pending', 'قيد الانتظار'],
    ['confirmed', 'مؤكد'],
    ['processing', 'قيد التجهيز'],
    ['shipped', 'تم الشحن'],
    ['delivered', 'تم التسليم'],
    ['cancelled', 'ملغى'],
    ['paid', 'مدفوع'],
    ['failed', 'فشل الدفع'],
    ['refunded', 'مسترد'],
    ['cash_on_delivery', 'الدفع عند الاستلام'],
    ['online_payment', 'الدفع الإلكتروني'],
    ['JOD', 'دينار أردني']
]);

const label = value => value
    ? labels.get(value) ?? String(value).replaceAll('_', ' ').replace(/\b\w/g, char => char.toUpperCase())
    : '—';

const money = (value, currency = 'JOD') => `${Number(value ?? 0).toLocaleString('ar-JO', { minimumFractionDigits: 2, maximumFractionDigits: 2 })} ${label(currency)}`;
const monthFormatter = new Intl.DateTimeFormat('ar-JO', { month: 'long', timeZone: 'UTC' });
const formatDate = value => value ? new Date(value).toLocaleString('ar-JO') : '—';
const errorMessage = (error, fallback) => (responseMessages.get(error.response?.data?.message) ?? error.response?.data?.message) || fallback;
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
                : Number(stats[key] ?? 0).toLocaleString('ar-JO');
        });
    } catch (error) {
        showError(errorMessage(error, 'تعذّر تحميل إحصاءات المدفوعات.'));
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
            return showChartMessage('monthly-revenue-chart', 'لا توجد إيرادات لهذه السنة');
        }

        renderBarChart('monthly-revenue-chart',
            months.map(item => monthFormatter.format(new Date(Date.UTC(2000, item.month - 1, 1)))),
            [{ name: 'الإيرادات (دينار أردني)', data: months.map(item => Number(item.total_amount)) }]
        );
    } catch {
        if (version === chartVersion) {
            showChartMessage('monthly-revenue-chart', 'تعذّر تحميل الإيرادات الشهرية');
        }
    }
}

// Filters & Pagination
function applyFilters() {
    clearTimeout(searchTimeout);

    if ($('date-from').value && $('date-to').value
        && $('date-from').value > $('date-to').value) {
        return showError('يجب أن يكون تاريخ الانتهاء في تاريخ البدء أو بعده.');
    }

    appliedParams = Object.fromEntries(
        [...new FormData(filters)].filter(([, value]) => String(value).trim() !== '')
    );

    return loadPayments(1);
}

async function loadPayments(page = 1) {
    reflectAppliedFilters(filters, appliedParams);
    const version = ++requestVersion;
    setTableMessage('جارٍ تحميل المدفوعات…');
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
            `عرض المدفوعات من ${Number(result.from ?? 0).toLocaleString('ar-JO')} إلى ${Number(result.to ?? 0).toLocaleString('ar-JO')} من أصل ${Number(result.total).toLocaleString('ar-JO')}`;

        $('current-page').textContent = `${currentPage.toLocaleString('ar-JO')} / ${lastPage.toLocaleString('ar-JO')}`;
        $('prev-page').disabled = currentPage <= 1;
        $('next-page').disabled = currentPage >= lastPage;
    } catch (error) {
        if (version !== requestVersion) return;

        payments = [];
        setTableMessage('تعذّر تحميل المدفوعات.');
        $('payment-pagination-info').textContent = '';
        $('current-page').textContent = '—';
        showError(errorMessage(error, 'تعذّر تحميل المدفوعات.'));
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

    if (!payments.length) return setTableMessage('لا توجد مدفوعات مطابقة.');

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
                            title="عرض التفاصيل" aria-label="عرض التفاصيل">
                        <i data-lucide="eye"></i>
                    </button>
                    <button class="table-action table-action-confirm" data-action="confirm"
                            title="تأكيد الدفع" aria-label="تأكيد الدفع">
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
            confirmBtn.title = 'يمكن تأكيد المدفوعات النقدية قيد الانتظار للطلبات المشحونة فقط';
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
        detailsSection('معلومات الدفع', {
            'معرّف الدفعة': payment.id,
            'المبلغ': money(payment.amount, payment.currency),
            'العملة': label(payment.currency),
            'طريقة الدفع': label(payment.payment_method),
            'حالة الدفع': label(payment.payment_status),
            'الرقم المرجعي للعملية': payment.transaction_reference,
            'تاريخ الدفع': formatDate(payment.paid_at),
            'تاريخ الإنشاء': formatDate(payment.created_at),
        }),
        detailsSection('معلومات الطلب', {
            'رقم الطلب': order?.order_number,
            'حالة الطلب': label(order?.status),
            'إجمالي الطلب': order ? money(order.total_amount, payment.currency) : '—',
            'تاريخ الطلب': formatDate(order?.created_at),
        }),
        detailsSection('معلومات العميل', {
            'اسم العميل': order?.user?.name,
            'البريد الإلكتروني': order?.user?.email,
            'اسم المستلم': order?.recipient_name,
            'الهاتف': order?.phone,
        })
    );

    $('payment-details-title').textContent = `الدفعة رقم ${Number(payment.id).toLocaleString('ar-JO', { useGrouping: false })}`;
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
        return showError('يتعذّر تأكيد هذه الدفعة.');
    }

    const confirmed = await confirmAction(
        'تأكيد الدفع؟',
        `هل تؤكد استلام مبلغ ${money(payment.amount, payment.currency)} للطلب رقم \u2068${payment.order?.order_number}\u2069؟`,
        'تأكيد الدفع'
    );

    if (!confirmed) return;

    const { data } = await api.patch(`${endpoint}/${payment.id}/confirm`);

    showSuccess(responseMessages.get(data.message) ?? data.message);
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
            showError(Object.values(errors ?? {}).flat().map(message => responseMessages.get(message) ?? message).join(' ')
                || errorMessage(error, 'تعذّر إتمام إجراء الدفع.'));
        } finally {
            busy = false;
        }
    });
}

init();
