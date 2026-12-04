
import api from './api';
import { layoutReady } from './layout';
import { renderBarChart, renderDonutChart, showChartMessage } from './charts';
import { createIcons, Package, ShoppingCart, Clock, CheckCheck, AlertTriangle, Wallet, ChevronRight } from 'lucide';

const $ = id => document.getElementById(id);
const money = (value, currency = 'JOD') => `${Number(value ?? 0).toLocaleString('ar-JO', {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
})} ${label(currency)}`;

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
    ['JOD', 'دينار أردني'],
    ['in_stock', 'متوفر'],
    ['low_stock', 'مخزون منخفض'],
    ['out_of_stock', 'نفد المخزون']
]);

const label = value => value
    ? labels.get(value) ?? String(value).replaceAll('_', ' ').replace(/\b\w/g, char => char.toUpperCase())
    : '—';

const statusColors = {
    pending: 'warning',
    confirmed: 'info',
    processing: 'info',
    shipped: 'info',
    delivered: 'success',
    cancelled: 'danger',
    paid: 'success',
    failed: 'danger',
    refunded: 'neutral',
};

const chartIds = [
    'monthly-orders-chart',
    'monthly-revenue-chart',
    'orders-status-chart',
    'inventory-status-chart',
];

// Initialization
async function init() {
    if (!await layoutReady) return;

    createIcons({
        icons: { Package, ShoppingCart, Clock, CheckCheck, AlertTriangle, Wallet, ChevronRight }
    });

    await Promise.all([
        loadStoreStatistics(),
        loadRecentOrders(),
    ]);
}

// Store Statistics
async function loadStoreStatistics() {
    try {
        const { data } = await api.get('/dashboard/ecommerce');
        const stats = data.data;

        renderStatistics(stats);
        renderMonthlyCharts(stats);
        renderStatusCharts(stats);
        renderTopProducts(stats.top_selling_products ?? []);
    } catch (error) {
        chartIds.forEach(id => showChartMessage(id, 'تعذّر تحميل الإحصاءات'));
        setTableMessage('top-products-table-body', 4, 'تعذّر تحميل المنتجات.');
    }
}

function renderStatistics(stats) {
    document.querySelectorAll('[data-store-stat]').forEach(el => {
        const key = el.dataset.storeStat;
        el.textContent = key === 'total_revenue'
            ? money(stats[key], stats.currency ?? 'JOD')
            : Number(stats[key] ?? 0).toLocaleString('ar-JO');
    });
}

// Monthly Charts
const monthNames = new Map([
    ['Jan', 'كانون الثاني'],
    ['Feb', 'شباط'],
    ['Mar', 'آذار'],
    ['Apr', 'نيسان'],
    ['May', 'أيار'],
    ['Jun', 'حزيران'],
    ['Jul', 'تموز'],
    ['Aug', 'آب'],
    ['Sep', 'أيلول'],
    ['Oct', 'تشرين الأول'],
    ['Nov', 'تشرين الثاني'],
    ['Dec', 'كانون الأول']
]);

function renderMonthlyCharts(stats) {
    const orders = stats.monthly_orders ?? [];
    const revenue = stats.monthly_revenue ?? [];

    renderMonthlyChart('monthly-orders-chart', orders, 'الطلبات', 'total');

    renderMonthlyChart('monthly-revenue-chart', revenue,
        `الإيرادات (${label(stats.currency ?? 'JOD')})`, 'total_amount'
    );
}

function renderMonthlyChart(id, items, name, valueKey) {
    if (!items.some(item => Number(item[valueKey]) > 0)) {
        return showChartMessage(id, 'لا توجد بيانات متاحة');
    }

    renderBarChart(
        id,
        items.map(item => `${monthNames.get(item.month) ?? item.month} ${Number(item.year).toLocaleString('ar-JO', { useGrouping: false })}`),
        [{ name, data: items.map(item => Number(item[valueKey])) }]
    );
}

// Status Charts
function renderStatusCharts(stats) {
    renderStatusChart('orders-status-chart', stats.orders_by_status ?? {});
    renderStatusChart('inventory-status-chart', stats.stock_statistics ?? {});
}

function renderStatusChart(id, values) {
    const entries = Object.entries(values);

    if (!entries.some(([, total]) => Number(total) > 0)) {
        return showChartMessage(id, 'لا توجد بيانات متاحة');
    }

    renderDonutChart(
        id,
        entries.map(([key]) => label(key)),
        entries.map(([, total]) => Number(total))
    );
}

// Top Selling Products
function renderTopProducts(products) {
    const tbody = $('top-products-table-body');
    tbody.replaceChildren();

    if (!products.length) {
        return setTableMessage('top-products-table-body', 4, 'لا توجد مبيعات مسجّلة بعد.');
    }

    products.forEach((product, index) => {
        appendRow(tbody, [
            index + 1,
            product.id,
            product.name,
            Number(product.total_sold).toLocaleString('ar-JO'),
        ]);
    });
}

// Recent Orders
async function loadRecentOrders() {
    try {
        const { data } = await api.get('/dashboard/recent-activities');
        renderRecentOrders(data.data.latest_orders ?? []);
    } catch (error) {
        setTableMessage('recent-orders-table-body', 6, 'تعذّر تحميل آخر الطلبات.');
    }
}

function renderRecentOrders(orders) {
    const tbody = $('recent-orders-table-body');
    tbody.replaceChildren();

    if (!orders.length) {
        return setTableMessage('recent-orders-table-body', 6, 'لا توجد طلبات حديثة.');
    }

    orders.forEach(order => {
        appendRow(tbody, [
            order.order_number,
            order.user?.name ?? '—',
            money(order.total_amount),
            createStatusBadge(order.payment?.payment_status),
            createStatusBadge(order.status),
            order.created_at ? new Date(order.created_at).toLocaleDateString('ar-JO') : '—',
        ]);
    });
}

// Helpers
function createStatusBadge(status) {
    const badge = document.createElement('span');
    badge.className = `status-badge status-${statusColors[status] ?? 'neutral'}`;
    badge.textContent = label(status);
    return badge;
}

function appendRow(tbody, values) {
    const row = document.createElement('tr');

    values.forEach(value => {
        const cell = document.createElement('td');

        if (value instanceof HTMLElement) {
            cell.append(value);
        } else {
            cell.textContent = value ?? '—';
        }

        row.append(cell);
    });

    tbody.append(row);
}

function setTableMessage(id, colspan, message) {
    const row = document.createElement('tr');
    const cell = document.createElement('td');
    cell.colSpan = colspan;
    cell.className = 'table-state';
    cell.textContent = message;
    row.append(cell);
    $(id).replaceChildren(row);
}

init();
