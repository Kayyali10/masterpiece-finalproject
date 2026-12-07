
import api from './api';
import { layoutReady, reflectAppliedFilters } from './layout';

import {
    showSuccess,
    showError,
    confirmAction
} from './alerts';

import {
    renderDonutChart,
    renderBarChart,
    showChartMessage
} from './charts';

import {
    createIcons,
    Eye,
    EyeOff,
    Pencil,
    Trash2,
    Plus,
    X,
    Bug,
    Layers,
    BookOpen
} from 'lucide';


/* =========================================
   Configuration & State
========================================= */

const endpoint = '/species';

const responseMessages = new Map([
    ['Species created successfully', 'تم إنشاء النوع.'],
    ['Species updated successfully', 'تم تحديث النوع.'],
    ['Species published successfully', 'تم نشر النوع.'],
    ['Species unpublished successfully', 'تم إلغاء نشر النوع.'],
    ['Species deleted successfully', 'تم حذف النوع.'],
    ['Cannot assign species to an inactive category', 'يتعذّر إسناد النوع إلى تصنيف غير نشط.'],
    ['Cannot delete species with an associated article', 'يتعذّر حذف نوع مرتبط بمقال.']
]);


const categoriesEndpoint =
    '/species-categories/options';

const $ = id => document.getElementById(id);

const filters = $('species-filters');
const tableBody = $('species-table-body');

const form = $('species-form');
const formModal = $('species-form-modal');
const detailsModal = $('species-details-modal');

const imageInput = $('species-image');
const imagePreview = $('species-image-preview');

const speciesItems = new Map();

let allCategories = [];

let currentPage = 1;
let editingId = null;

let existingImage = null;
let previewUrl = null;

let requestVersion = 0;
let detailsVersion = 0;

let saving = false;
let mutating = false;
let openingForm = false;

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

const labels = new Map([
    ['low', 'منخفض'],
    ['medium', 'متوسط'],
    ['high', 'مرتفع'],
    ['critical', 'حرج']
]);

function label(value) {
    return labels.get(value) ?? String(value ?? 'غير معروف')
        .replace(/[_-]/g, ' ')
        .replace(/\b\w/g, char => char.toUpperCase());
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
            Eye, EyeOff, Pencil, Trash2, Plus,
            X, Bug, Layers, BookOpen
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

function publishedBadge(value) {
    return boolean(value)
        ? badge('منشور', 'success')
        : badge('غير منشور', 'neutral');
}

function dangerBadge(level) {
    const levels = ['low', 'medium', 'high', 'critical'];

    return element(
        'span',
        `status-badge ${
            levels.includes(level)
                ? `danger-${level}`
                : 'status-neutral'
        }`,
        label(level)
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
   Species Images
========================================= */

function imageElement(path, thumbnail = false) {
    const fallback = element(
        'div',
        'image-placeholder',
        'لا توجد صورة'
    );

    if (!path) return fallback;

    const cleanPath = String(path)
        .replace(/^\/+/, '')
        .replace(/^storage\//, '');

    const segments = cleanPath.split('/');

    if (segments.some(
        part => part === '..' || part === '.'
    )) return fallback;

    const image = document.createElement('img');

    image.src = '/storage/' +
        segments.map(encodeURIComponent).join('/');

    image.alt = 'صورة النوع';
    image.loading = 'lazy';

    image.className = thumbnail
        ? 'table-thumbnail'
        : 'report-image';

    image.addEventListener('error', () => {
        image.replaceWith(fallback);
    }, { once: true });

    return image;
}


/* =========================================
   Load Dynamic Categories
========================================= */

async function loadCategories() {
    const response = await api.get(
        categoriesEndpoint,
        {
            params: {
                active_only: 0
            }
        }
    );

    const data = responseData(response);

    if (!Array.isArray(data)) {
        throw new Error('استجابة التصنيفات غير صالحة.');
    }

    allCategories = data;

    populateCategoryFilter();

    return data;
}


/* =========================================
   Category Filter
========================================= */

function populateCategoryFilter() {
    const select = $('category-filter');

    const previous = select.value;

    select.replaceChildren(
        new Option('جميع التصنيفات', '')
    );

    allCategories.forEach(category => {
        const active = boolean(category.is_active);

        const name = active
            ? category.name
            : `${category.name} (غير نشط)`;

        select.add(
            new Option(name, String(category.id))
        );
    });

    if ([...select.options].some(
        option => option.value === previous
    )) {
        select.value = previous;
    }
}


/* =========================================
   Category Form Options
========================================= */

function populateCategoryOptions(item = null) {
    const select = $('species-category');

    const currentCategoryId = item
        ? String(item.category_id)
        : null;

    select.replaceChildren(
        new Option('اختر التصنيف', '')
    );

    const allowedCategories = allCategories.filter(
        category =>
            boolean(category.is_active) ||
            String(category.id) === currentCategoryId
    );

    allowedCategories.forEach(category => {
        const name = boolean(category.is_active)
            ? category.name
            : `${category.name} (الحالي، غير نشط)`;

        select.add(
            new Option(name, String(category.id))
        );
    });

    // Keep the currently assigned category when editing.
    if (
        item &&
        item.category &&
        ![...select.options].some(
            option => option.value === currentCategoryId
        )
    ) {
        select.add(
            new Option(
                `${item.category.name} (الحالي)`,
                currentCategoryId
            )
        );
    }

    select.value = currentCategoryId ?? '';

    $('inactive-category-notice').hidden = !(
        item?.category &&
        !boolean(item.category.is_active)
    );

    const hasActiveCategory = allCategories.some(
        category => boolean(category.is_active)
    );

    $('no-categories-notice').hidden =
        hasActiveCategory || Boolean(currentCategoryId);

    $('save-species').disabled =
        select.options.length <= 1;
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

        document.querySelectorAll('[data-species-stat]')
            .forEach(card => {
                card.textContent = number(
                    data[card.dataset.speciesStat]
                );
            });

        const categories = data.by_category;

        const levels = Object.entries(
            data.by_danger_level
        );

        await Promise.allSettled([

            renderDonutChart(
                'species-category-chart',

                categories.map(
                    item => item.category
                ),

                categories.map(
                    item => Number(item.total)
                )
            ),

            renderBarChart(
                'species-danger-chart',

                levels.map(
                    ([key]) => label(key)
                ),

                [{
                    name: 'الأنواع',

                    data: levels.map(
                        ([, value]) => Number(value)
                    )
                }]
            )

        ]);

    } catch (error) {
        document.querySelectorAll('[data-species-stat]')
            .forEach(card => card.textContent = '—');

        showChartMessage(
            'species-category-chart',
            'تعذّر تحميل الإحصاءات.'
        );

        showChartMessage(
            'species-danger-chart',
            'تعذّر تحميل الإحصاءات.'
        );

        console.error('Species statistics error:', error);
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
   Fetch Species
========================================= */

function tableState(message) {
    const row = document.createElement('tr');

    const td = element('td', 'table-state', message);

    td.colSpan = 8;

    row.appendChild(td);

    tableBody.replaceChildren(row);
}

async function loadSpecies(page = 1) {
    reflectAppliedFilters(filters, appliedParams);
    const version = ++requestVersion;

    speciesItems.clear();

    tableState('جارٍ تحميل الأنواع…');

    $('species-pagination').replaceChildren();

    $('species-pagination-info').textContent =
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
            return loadSpecies(
                Math.max(1, data.last_page)
            );
        }

        currentPage = data.current_page;

        data.data.forEach(item => {
            speciesItems.set(String(item.id), item);
        });

        renderTable(data.data);
        renderPagination(data);

    } catch (error) {
        if (version !== requestVersion) return;

        tableState(
            (responseMessages.get(error.response?.data?.message) ?? error.response?.data?.message) ||
            'تعذّر تحميل الأنواع.'
        );

        $('species-pagination-info').textContent =
            'تعذّر إتمام الطلب';

        const retry = element(
            'button', 'btn-secondary', 'إعادة المحاولة'
        );

        retry.type = 'button';

        retry.addEventListener('click', () => {
            loadSpecies(page);
        });

        $('species-pagination').appendChild(retry);
    }
}


/* =========================================
   Render Species Table
========================================= */

function renderTable(items) {
    tableBody.replaceChildren();

    if (!items.length) {
        tableState('لا توجد أنواع مطابقة.');
        return;
    }

    items.forEach(item => {
        const row = document.createElement('tr');

        // Species ID
        cell(row, `#${item.id}`);

        // Image
        cell(row, imageElement(item.image, true));

        // Common & Scientific Names
        const identity = element(
            'div',
            'table-user-name',
            item.name
        );

        identity.appendChild(
            element(
                'span',
                'table-subtitle italic',
                item.scientific_name
            )
        );

        cell(row, identity);

        // Dynamic Category
        const category = element(
            'div',
            '',
            item.category?.name ?? 'غير معروف'
        );

        if (
            item.category &&
            !boolean(item.category.is_active)
        ) {
            category.appendChild(
                element(
                    'span',
                    'table-subtitle text-warning',
                    'تصنيف غير نشط'
                )
            );
        }

        cell(row, category);

        // Danger Level
        cell(row, dangerBadge(item.danger_level));

        // Article
        cell(
            row,
            boolean(item.article_exists)
                ? badge('متاح', 'success')
                : badge('بلا مقال', 'neutral')
        );

        // Published Status
        cell(row, publishedBadge(item.is_published));

        // Actions
        const actions = element('div', 'table-actions');

        actions.append(
            actionButton(
                'view',
                'eye',
                'عرض النوع',
                item.id
            ),

            actionButton(
                'edit',
                'pencil',
                'تعديل النوع',
                item.id
            ),

            actionButton(
                'publish',
                boolean(item.is_published)
                    ? 'eye-off'
                    : 'eye',

                boolean(item.is_published)
                    ? 'إلغاء نشر النوع'
                    : 'نشر النوع',

                item.id
            )
        );

        const deleteButton = actionButton(
            'delete',
            'trash-2',
            'حذف النوع',
            item.id
        );

        if (boolean(item.article_exists)) {
            deleteButton.disabled = true;

            deleteButton.title =
                'يتعذّر حذف نوع مرتبط بمقال';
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
    const container = $('species-pagination');

    container.replaceChildren();

    $('species-pagination-info').textContent =
        `عرض الأنواع من ${number(data.from ?? 0)} إلى ${number(data.to ?? 0)} ` +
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
            loadSpecies(page);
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
   Form Errors
========================================= */

function clearErrors() {
    $('species-form-error').hidden = true;

    $('species-form-error').textContent = '';

    form.querySelectorAll('[data-field-error]')
        .forEach(node => {
            node.hidden = true;
            node.textContent = '';
        });

    form.querySelectorAll('.is-invalid')
        .forEach(node => {
            node.classList.remove('is-invalid');
        });
}

function displayErrors(error) {
    const body = error.response?.data;

    $('species-form-error').textContent =
        (responseMessages.get(body?.message) ?? body?.message) ||
        error.message ||
        'تعذّر حفظ النوع.';

    $('species-form-error').hidden = false;

    Object.entries(body?.errors || {})
        .forEach(([field, messages]) => {

            const input = form.elements.namedItem(field);

            input?.classList.add('is-invalid');

            const message = [
                ...form.querySelectorAll('[data-field-error]')
            ].find(node =>
                node.dataset.fieldError === field
            );

            if (message) {
                message.textContent = Array.isArray(messages)
                    ? messages.join(' ')
                    : String(messages);

                message.hidden = false;
            }
        });
}


/* =========================================
   Image Preview
========================================= */

function clearPreviewUrl() {
    if (previewUrl) {
        URL.revokeObjectURL(previewUrl);
        previewUrl = null;
    }
}

function showCurrentImage() {
    clearPreviewUrl();

    imagePreview.replaceChildren();

    if (existingImage) {
        imagePreview.appendChild(
            imageElement(existingImage)
        );
    }
}

function validImage(file) {
    const allowedTypes = [
        'image/jpeg',
        'image/png',
        'image/webp'
    ];

    return allowedTypes.includes(file.type) &&
        file.size <= 5 * 1024 * 1024;
}

function previewImage() {
    const file = imageInput.files[0];

    clearErrors();
    showCurrentImage();

    if (!file) return;

    if (!validImage(file)) {
        displayErrors(
            new Error(
                'اختر صورة بصيغة JPG أو PNG أو WEBP بحجم لا يتجاوز ٥ ميغابايت.'
            )
        );

        imageInput.value = '';

        return;
    }

    previewUrl = URL.createObjectURL(file);

    const image = document.createElement('img');

    image.src = previewUrl;
    image.alt = 'صورة النوع المختارة';
    image.className = 'report-image';

    imagePreview.replaceChildren(image);
}


/* =========================================
   Open Add / Edit Modal
========================================= */

async function openForm(item = null) {
    if (saving || mutating || openingForm) return;

    openingForm = true;

    try {
        // Always retrieve the latest categories.
        await loadCategories();

        form.reset();
        clearErrors();

        editingId = item?.id ?? null;

        existingImage = item?.image ?? null;

        $('species-form-title').textContent =
            item ? 'تعديل النوع' : 'إضافة نوع';

        $('save-species').textContent =
            item ? 'حفظ التغييرات' : 'إنشاء النوع';

        $('species-slug-wrapper').hidden = !item;

        $('species-slug').value = item?.slug ?? '';

        populateCategoryOptions(item);

        if (item) {
            $('species-name').value = item.name;

            $('scientific-name').value =
                item.scientific_name;

            $('species-danger').value =
                item.danger_level;

            $('species-published').checked =
                boolean(item.is_published);
        }

        showCurrentImage();

        formModal.showModal();

    } catch (error) {
        showError(
            (responseMessages.get(error.response?.data?.message) ?? error.response?.data?.message) ||
            'تعذّر تحميل تصنيفات الأنواع.'
        );

    } finally {
        openingForm = false;
    }
}


/* =========================================
   Create / Update Species
========================================= */

async function saveSpecies(event) {
    event.preventDefault();

    if (saving || mutating) return;

    clearErrors();

    const categoryId = $('species-category').value;

    if (!categoryId) {
        displayErrors(
            new Error('يرجى اختيار تصنيف.')
        );
        return;
    }

    const file = imageInput.files[0];

    if (file && !validImage(file)) {
        displayErrors(
            new Error('صيغة الصورة أو حجمها غير مدعوم.')
        );
        return;
    }

    const creating = editingId === null;

    const button = $('save-species');

    saving = true;
    mutating = true;

    button.disabled = true;
    button.textContent = 'جارٍ الحفظ…';

    // Multipart payload
    const payload = new FormData();

    payload.append(
        'name',
        $('species-name').value.trim()
    );

    payload.append(
        'scientific_name',
        $('scientific-name').value.trim()
    );

    payload.append(
        'category_id',
        categoryId
    );

    payload.append(
        'danger_level',
        $('species-danger').value
    );

    payload.append(
        'is_published',
        $('species-published').checked ? '1' : '0'
    );

    if (file) {
        payload.append('image', file);
    }

    try {
        let response;

        if (creating) {
            response = await api.post(
                endpoint,
                payload
            );

        } else {
            // Method Spoofing for multipart requests.
            payload.append('_method', 'PATCH');

            response = await api.post(
                `${endpoint}/${editingId}`,
                payload
            );
        }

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
            ? 'إنشاء النوع'
            : 'حفظ التغييرات';
    }
}


/* =========================================
   Species Details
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

async function viewSpecies(id) {
    const version = ++detailsVersion;

    const content = $('species-details-content');

    content.textContent =
        'جارٍ تحميل تفاصيل النوع…';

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

        content.appendChild(
            imageElement(item.image)
        );

        content.appendChild(
            element(
                'h3',
                'mt-5 text-xl font-semibold text-heading',
                item.name
            )
        );

        content.appendChild(
            element(
                'p',
                'mt-1 text-sm italic text-muted',
                item.scientific_name
            )
        );

        const grid = element(
            'div',
            'details-grid mt-5'
        );

        const fields = [
            ['معرّف النوع', `#${item.id}`],

            ['التصنيف', item.category?.name],

            [
                'حالة التصنيف',
                item.category
                    ? badge(
                        boolean(item.category.is_active)
                            ? 'نشط'
                            : 'غير نشط',

                        boolean(item.category.is_active)
                            ? 'success'
                            : 'danger'
                    )
                    : 'غير معروف'
            ],

            ['مستوى الخطورة', dangerBadge(item.danger_level)],

            ['حالة النشر', publishedBadge(item.is_published)],

            ['معرّف الرابط', item.slug],

            [
                'المقال المرتبط',
                item.article?.title || 'لا يوجد مقال متاح'
            ],

            ['تاريخ الإنشاء', date(item.created_at)],

            ['آخر تحديث', date(item.updated_at)]
        ];

        fields.forEach(([title, value]) => {
            grid.appendChild(
                detailField(title, value)
            );
        });

        content.appendChild(grid);

        if (item.article?.description) {
            content.appendChild(
                element(
                    'h3',
                    'mb-3 mt-5 font-semibold text-heading',
                    'وصف المقال'
                )
            );

            content.appendChild(
                element(
                    'p',
                    'report-description',
                    item.article.description
                )
            );
        }

    } catch (error) {
        if (
            version !== detailsVersion ||
            !detailsModal.open
        ) return;

        content.textContent =
            'تعذّر تحميل تفاصيل النوع.';
    }
}


/* =========================================
   Publish / Unpublish Species
========================================= */

async function togglePublished(item) {
    if (mutating) return;

    mutating = true;

    const publish = !boolean(item.is_published);

    const action = publish ? 'نشر' : 'إلغاء النشر';

    try {
        const confirmed = await confirmAction(
            `${action} النوع؟`,
            `هل تريد ${action} \u2068${item.name}\u2069؟`,
            `${action}`
        );

        if (!confirmed) return;

        const response = await api.patch(
            `${endpoint}/${item.id}/publish-status`,
            { is_published: publish }
        );

        responseData(response);

        showSuccess(responseMessages.get(response.data.message) ?? response.data.message);

        await refreshPage();

    } catch (error) {
        showError(
            (responseMessages.get(error.response?.data?.message) ?? error.response?.data?.message) ||
            'تعذّر تغيير حالة النشر.'
        );

    } finally {
        mutating = false;
    }
}


/* =========================================
   Delete Species
========================================= */

async function deleteSpecies(item) {
    if (mutating) return;

    if (boolean(item.article_exists)) {
        showError(
            'يتعذّر حذف نوع مرتبط بمقال.'
        );
        return;
    }

    mutating = true;

    try {
        const confirmed = await confirmAction(
            'حذف النوع؟',
            `هل تريد حذف \u2068${item.name}\u2069 نهائيًا؟ لا يمكن التراجع عن هذا الإجراء.`,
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
            'تعذّر حذف النوع.'
        );

    } finally {
        mutating = false;
    }
}


/* =========================================
   Refresh Page
========================================= */

async function refreshPage(page = currentPage) {
    await Promise.allSettled([
        loadSpecies(page),
        loadStatistics()
    ]);
}


/* =========================================
   Event Listeners
========================================= */

function registerEvents() {
    filters.addEventListener('submit', event => {
        event.preventDefault();

        clearTimeout(searchTimer);

        appliedParams = readFilters();

        loadSpecies(1);
    });

    filters.addEventListener('reset', () => {
        clearTimeout(searchTimer);

        setTimeout(() => {
            appliedParams = readFilters();
            loadSpecies(1);
        }, 0);
    });

    $('species-search').addEventListener('input', () => {
        clearTimeout(searchTimer);

        searchTimer = setTimeout(() => {
            filters.requestSubmit();
        }, 400);
    });

    $('add-species').addEventListener('click', () => {
        openForm();
    });

    form.addEventListener('submit', saveSpecies);

    imageInput.addEventListener('change', previewImage);

    tableBody.addEventListener('click', event => {
        const button = event.target.closest(
            '[data-action][data-id]'
        );

        if (
            !button ||
            button.disabled ||
            mutating ||
            openingForm
        ) return;

        const item = speciesItems.get(button.dataset.id);

        if (!item) return;

        switch (button.dataset.action) {
            case 'view':
                viewSpecies(item.id);
                break;

            case 'edit':
                openForm(item);
                break;

            case 'publish':
                togglePublished(item);
                break;

            case 'delete':
                deleteSpecies(item);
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

    formModal.addEventListener('close', () => {
        clearPreviewUrl();

        imagePreview.replaceChildren();

        form.reset();

        editingId = null;
        existingImage = null;
    });

    detailsModal.addEventListener('close', () => {
        detailsVersion++;
    });
}


/* =========================================
   Initialization
========================================= */

async function initializeSpecies() {
    if (!(await layoutReady)) return;

    refreshIcons();
    registerEvents();

    appliedParams = readFilters();

    await Promise.allSettled([

        loadCategories().catch(error => {
            showError(
                'تعذّر تحميل عوامل تصفية التصنيفات.'
            );

            console.error(error);
        }),

        refreshPage(1)

    ]);
}

initializeSpecies();
