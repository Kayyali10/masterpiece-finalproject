
import api from './api';
import { layoutReady } from './layout';

import {
    showSuccess,
    showError,
    confirmAction
} from './alerts';

import {
    renderBarChart,
    showChartMessage
} from './charts';

import {
    createIcons,
    Layers,
    Plus,
    Eye,
    Pencil,
    Trash2,
    Power,
    X,
    CheckCircle,
    XCircle,
    Bug,
    Folder
} from 'lucide';


/* =========================================
   Configuration & State
========================================= */

const endpoint = '/species-categories';

const responseMessages = new Map([
    ['Species category created successfully', 'تم إنشاء تصنيف الأنواع.'],
    ['Species category updated successfully', 'تم تحديث تصنيف الأنواع.'],
    ['Species category deleted successfully', 'تم حذف تصنيف الأنواع.'],
    ['Species category activated successfully', 'تم تنشيط تصنيف الأنواع.'],
    ['Species category deactivated successfully', 'تم إلغاء تنشيط تصنيف الأنواع.'],
    ['Cannot delete a category with associated species', 'يتعذّر حذف تصنيف مرتبط بأنواع.']
]);


const $ = id => document.getElementById(id);

const filters = $('category-filters');
const tableBody = $('categories-table-body');
const form = $('category-form');

const formModal = $('category-form-modal');
const detailsModal = $('category-details-modal');

const categories = new Map();

let currentPage = 1;
let editingId = null;
let requestVersion = 0;
let detailsVersion = 0;

let saving = false;
let mutating = false;

let searchTimer;
let appliedParams = {};


/* =========================================
   Helpers
========================================= */

function element(tag, className = '', text = '') {
    const node = document.createElement(tag);

    node.className = className;
    node.textContent = text ?? '—';

    return node;
}

function boolean(value) {
    return [true, 1, '1'].includes(value);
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
            Layers, Plus, Eye, Pencil, Trash2,
            Power, X, CheckCircle, XCircle,
            Bug, Folder
        }
    });
}

function statusBadge(value) {
    const active = boolean(value);

    return element(
        'span',
        `status-badge status-${active ? 'success' : 'danger'}`,
        active ? 'نشط' : 'غير نشط'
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

    const iconNode = element('i', 'h-4 w-4');
    iconNode.dataset.lucide = icon;

    button.appendChild(iconNode);

    return button;
}


/* =========================================
   Statistics
========================================= */

async function loadStatistics() {
    try {
        const response = await api.get(
            `${endpoint}/statistics`
        );

        const data = responseData(response);

        document.querySelectorAll('[data-category-stat]')
            .forEach(card => {
                card.textContent = number(
                    data[card.dataset.categoryStat]
                );
            });

        const items = data.species_by_category;

        await renderBarChart(
            'categories-chart',
            items.map(item => item.name),
            [{
                name: 'الأنواع',
                data: items.map(
                    item => Number(item.species_count)
                )
            }]
        );

    } catch (error) {
        document.querySelectorAll('[data-category-stat]')
            .forEach(card => card.textContent = '—');

        showChartMessage(
            'categories-chart',
            'تعذّر تحميل الإحصاءات.'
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


/* =========================================
   Fetch Categories
========================================= */

function tableState(message) {
    const row = document.createElement('tr');

    const td = element('td', 'table-state', message);
    td.colSpan = 7;

    row.appendChild(td);
    tableBody.replaceChildren(row);
}

async function loadCategories(page = 1) {
    const version = ++requestVersion;

    categories.clear();

    tableState('جارٍ تحميل التصنيفات…');

    $('categories-pagination').replaceChildren();
    $('categories-pagination-info').textContent = 'جارٍ التحميل…';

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
            return loadCategories(
                Math.max(1, data.last_page)
            );
        }

        currentPage = data.current_page;

        data.data.forEach(item => {
            categories.set(String(item.id), item);
        });

        renderTable(data.data);
        renderPagination(data);

    } catch (error) {
        if (version !== requestVersion) return;

        tableState(
            (responseMessages.get(error.response?.data?.message) ?? error.response?.data?.message) ||
            'تعذّر تحميل التصنيفات.'
        );

        $('categories-pagination-info').textContent =
            'تعذّر إتمام الطلب';

        const retry = element(
            'button', 'btn-secondary', 'إعادة المحاولة'
        );

        retry.type = 'button';
        retry.addEventListener('click', () => {
            loadCategories(page);
        });

        $('categories-pagination').appendChild(retry);
    }
}


/* =========================================
   Render Table
========================================= */

function renderTable(items) {
    tableBody.replaceChildren();

    if (!items.length) {
        tableState('لا توجد تصنيفات مطابقة.');
        return;
    }

    items.forEach(item => {
        const row = document.createElement('tr');

        cell(row, `#${item.id}`);

        cell(
            row,
            element('span', 'table-user-name', item.name)
        );

        cell(row, item.slug);
        cell(row, number(item.species_count));
        cell(row, statusBadge(item.is_active));
        cell(row, date(item.created_at));

        const actions = element('div', 'table-actions');

        actions.append(
            actionButton(
                'view', 'eye', 'عرض التصنيف', item.id
            ),

            actionButton(
                'edit', 'pencil', 'تعديل التصنيف', item.id
            ),

            actionButton(
                'toggle',
                'power',
                boolean(item.is_active)
                    ? 'إلغاء تنشيط التصنيف'
                    : 'تنشيط التصنيف',
                item.id
            )
        );

        const deleteButton = actionButton(
            'delete', 'trash-2', 'حذف التصنيف', item.id
        );

        if (Number(item.species_count) > 0) {
            deleteButton.disabled = true;

            deleteButton.title =
                'يتعذّر حذف تصنيف مرتبط بأنواع';
        }

        actions.appendChild(deleteButton);
        cell(row, actions);

        tableBody.appendChild(row);
    });

    refreshIcons();
}


/* =========================================
   Pagination
========================================= */

function renderPagination(data) {
    const container = $('categories-pagination');

    container.replaceChildren();

    $('categories-pagination-info').textContent =
        `عرض التصنيفات من ${number(data.from ?? 0)} إلى ${number(data.to ?? 0)} ` +
        `من أصل ${number(data.total)}`;

    if (!data.total) return;

    function addButton(text, page, disabled, active = false) {
        const button = element(
            'button',
            `pagination-button${active ? ' active' : ''}`,
            text
        );

        button.type = 'button';
        button.disabled = Boolean(disabled);

        if (active) {
            button.setAttribute('aria-current', 'page');
        }

        button.addEventListener('click', () => {
            loadCategories(page);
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

    const end = Math.min(data.last_page, start + 4);

    for (let i = start; i <= end; i++) {
        addButton(
            String(i), i,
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
   Form Errors
========================================= */

function clearErrors() {
    $('category-form-error').hidden = true;
    $('category-name-error').hidden = true;

    $('category-name').classList.remove('is-invalid');
}

function displayErrors(error) {
    const body = error.response?.data;

    $('category-form-error').textContent =
        (responseMessages.get(body?.message) ?? body?.message) ||
        error.message ||
        'تعذّر حفظ التصنيف.';

    $('category-form-error').hidden = false;

    if (body?.errors?.name) {
        $('category-name-error').textContent =
            body.errors.name.join(' ');

        $('category-name-error').hidden = false;

        $('category-name').classList.add('is-invalid');
    }
}


/* =========================================
   Add / Edit Category
========================================= */

function openForm(item = null) {
    if (mutating || saving) return;

    form.reset();
    clearErrors();

    editingId = item?.id ?? null;

    $('category-form-title').textContent =
        item ? 'تعديل التصنيف' : 'إضافة تصنيف';

    $('save-category').textContent =
        item ? 'حفظ التغييرات' : 'إنشاء التصنيف';

    $('category-slug-wrapper').hidden = !item;

    $('category-name').value = item?.name ?? '';
    $('category-slug').value = item?.slug ?? '';

    $('category-active').checked =
        item ? boolean(item.is_active) : true;

    formModal.showModal();
}

async function saveCategory(event) {
    event.preventDefault();

    if (saving || mutating) return;

    clearErrors();

    const payload = {
        name: $('category-name').value.trim(),
        is_active: $('category-active').checked
    };

    const creating = editingId === null;
    const button = $('save-category');

    saving = true;
    mutating = true;

    button.disabled = true;
    button.textContent = 'جارٍ الحفظ…';

    try {
        const response = creating
            ? await api.post(endpoint, payload)
            : await api.patch(
                `${endpoint}/${editingId}`,
                payload
            );

        responseData(response);

        formModal.close();

        showSuccess(responseMessages.get(response.data.message) ?? response.data.message);

        await refreshPage(creating ? 1 : currentPage);

    } catch (error) {
        displayErrors(error);

    } finally {
        saving = false;
        mutating = false;

        button.disabled = false;
        button.textContent = creating
            ? 'إنشاء التصنيف'
            : 'حفظ التغييرات';
    }
}


/* =========================================
   Category Details
========================================= */

function detailField(title, value) {
    const field = element('div', 'detail-field');

    field.appendChild(
        element('p', 'detail-label', title)
    );

    if (value instanceof Node) {
        field.appendChild(value);
    } else {
        field.appendChild(
            element('p', 'detail-value', value ?? '—')
        );
    }

    return field;
}

async function viewCategory(id) {
    const version = ++detailsVersion;

    const content = $('category-details-content');

    content.textContent = 'جارٍ تحميل تفاصيل التصنيف…';

    detailsModal.showModal();

    try {
        const response = await api.get(`${endpoint}/${id}`);

        if (
            version !== detailsVersion ||
            !detailsModal.open
        ) return;

        const item = responseData(response);

        content.replaceChildren();

        content.appendChild(
            element(
                'h3',
                'mb-5 text-xl font-semibold text-heading',
                item.name
            )
        );

        const grid = element('div', 'details-grid');

        const fields = [
            ['معرّف التصنيف', `#${item.id}`],
            ['الاسم', item.name],
            ['معرّف الرابط', item.slug],
            ['الحالة', statusBadge(item.is_active)],
            ['إجمالي الأنواع', number(item.species_count)],
            ['الأنواع المنشورة', number(item.published_species_count)],
            ['الأنواع غير المنشورة', number(item.unpublished_species_count)],
            ['تاريخ الإنشاء', date(item.created_at)],
            ['آخر تحديث', date(item.updated_at)]
        ];

        fields.forEach(([title, value]) => {
            grid.appendChild(detailField(title, value));
        });

        content.appendChild(grid);

    } catch (error) {
        if (
            version !== detailsVersion ||
            !detailsModal.open
        ) return;

        content.textContent =
            'تعذّر تحميل تفاصيل التصنيف.';
    }
}


/* =========================================
   Activate / Deactivate Category
========================================= */

async function toggleStatus(item) {
    if (mutating) return;

    mutating = true;

    const active = !boolean(item.is_active);
    const action = active ? 'تنشيط' : 'إلغاء تنشيط';

    try {
        const confirmed = await confirmAction(
            `${action} التصنيف؟`,
            `هل تريد ${action} \u2068${item.name}\u2069؟ ستبقى الأنواع الحالية وحالة نشرها كما هي.`,
            `${action}`
        );

        if (!confirmed) return;

        const response = await api.patch(
            `${endpoint}/${item.id}/status`,
            { is_active: active }
        );

        responseData(response);

        showSuccess(responseMessages.get(response.data.message) ?? response.data.message);

        await refreshPage();

    } catch (error) {
        showError(
            (responseMessages.get(error.response?.data?.message) ?? error.response?.data?.message) ||
            'تعذّر تحديث حالة التصنيف.'
        );

    } finally {
        mutating = false;
    }
}


/* =========================================
   Delete Category
========================================= */

async function deleteCategory(item) {
    if (mutating) return;

    if (Number(item.species_count) > 0) {
        showError(
            'يتعذّر حذف تصنيف مرتبط بأنواع.'
        );

        return;
    }

    mutating = true;

    try {
        const confirmed = await confirmAction(
            'حذف التصنيف؟',
            `هل تريد حذف \u2068${item.name}\u2069 نهائيًا؟`,
            'نعم، احذف'
        );

        if (!confirmed) return;

        const response = await api.delete(
            `${endpoint}/${item.id}`
        );

        responseData(response);

        showSuccess(responseMessages.get(response.data.message) ?? response.data.message);

        await refreshPage();

    } catch (error) {
        showError(
            (responseMessages.get(error.response?.data?.message) ?? error.response?.data?.message) ||
            'تعذّر حذف التصنيف.'
        );

    } finally {
        mutating = false;
    }
}


/* =========================================
   Refresh Data
========================================= */

async function refreshPage(page = currentPage) {
    await Promise.allSettled([
        loadCategories(page),
        loadStatistics()
    ]);
}


/* =========================================
   Events
========================================= */

function registerEvents() {
    filters.addEventListener('submit', event => {
        event.preventDefault();

        clearTimeout(searchTimer);

        appliedParams = readFilters();

        loadCategories(1);
    });

    filters.addEventListener('reset', () => {
        clearTimeout(searchTimer);

        setTimeout(() => {
            appliedParams = readFilters();
            loadCategories(1);
        }, 0);
    });

    $('category-search').addEventListener('input', () => {
        clearTimeout(searchTimer);

        searchTimer = setTimeout(() => {
            filters.requestSubmit();
        }, 400);
    });

    $('add-category').addEventListener('click', () => {
        openForm();
    });

    form.addEventListener('submit', saveCategory);

    tableBody.addEventListener('click', event => {
        const button = event.target.closest(
            '[data-action][data-id]'
        );

        if (!button || button.disabled || mutating) return;

        const item = categories.get(button.dataset.id);

        if (!item) return;

        switch (button.dataset.action) {
            case 'view':
                viewCategory(item.id);
                break;

            case 'edit':
                openForm(item);
                break;

            case 'toggle':
                toggleStatus(item);
                break;

            case 'delete':
                deleteCategory(item);
                break;
        }
    });

    document.querySelectorAll('[data-close-dialog]')
        .forEach(button => {
            button.addEventListener('click', () => {
                const dialog = $(button.dataset.closeDialog);

                if (dialog === formModal && saving) return;

                dialog.close();
            });
        });

    formModal.addEventListener('cancel', event => {
        if (saving) event.preventDefault();
    });

    detailsModal.addEventListener('close', () => {
        detailsVersion++;
    });
}


/* =========================================
   Initialization
========================================= */

async function initializeCategories() {
    if (!(await layoutReady)) return;

    registerEvents();
    refreshIcons();

    appliedParams = readFilters();

    await refreshPage(1);
}

initializeCategories();
