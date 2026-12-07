
import api from './api';
import { layoutReady, reflectAppliedFilters } from './layout';
import { showSuccess, showError, confirmAction } from './alerts';
import { renderDonutChart, renderBarChart, showChartMessage } from './charts';
import { createIcons, icons } from 'lucide';

const $ = id => document.getElementById(id);
const endpoint = '/products';

const responseMessages = new Map([
    ['Please check the form fields.', 'يرجى التحقق من حقول النموذج.'],
    ['Product created successfully', 'تم إنشاء المنتج.'],
    ['Product updated successfully', 'تم تحديث المنتج.'],
    ['Product stock updated successfully', 'تم تحديث مخزون المنتج.'],
    ['Product deleted successfully', 'تم حذف المنتج.'],
    ['Product status updated successfully', 'تم تحديث حالة المنتج.'],
    ['Product not found', 'المنتج غير موجود.'],
    ['Cannot delete a product associated with existing orders', 'يتعذّر حذف منتج مرتبط بطلبات.'],
    ['Resulting stock must be between 0 and 1000000.', 'يجب أن تكون كمية المخزون بعد التحديث بين ٠ و١٬٠٠٠٬٠٠٠.'],
    ['Please select an active product category.', 'يرجى اختيار تصنيف منتجات نشط.'],
    ['Sale price must be less than the regular price.', 'يجب أن يكون سعر التخفيض أقل من السعر العادي.']
]);
const form = $('product-form');
const modal = $('product-form-modal');
const stockModal = $('stock-modal');
const detailsModal = $('product-details-modal');
const filters = $('product-filters');

let products = [], categories = [], appliedParams = {};
let currentPage = 1, lastPage = 1, requestVersion = 0;
let searchTimeout, previewUrl = null, removeImage = false;
let saving = false, mutating = false, opening = false, currentStock = 0;

const money = value => `${Number(value).toLocaleString('ar-JO', { minimumFractionDigits: 2, maximumFractionDigits: 2 })} دينار أردني`;
const errorMessage = (error, fallback) => (responseMessages.get(error.response?.data?.message) ?? error.response?.data?.message) || fallback;
const refreshIcons = () => createIcons({ icons });

const fields = {
    name: 'product-name',
    sku: 'product-sku',
    category_id: 'product-category',
    description: 'product-description',
    price: 'product-price',
    sale_price: 'product-sale-price',
    stock_quantity: 'product-stock',
    low_stock_threshold: 'stock-threshold',
    usage_instructions: 'usage-instructions',
    safety_warnings: 'safety-warnings',
};

// Initialization
async function init() {
    if (!await layoutReady) return;

    bindEvents();
    refreshIcons();
    await Promise.all([loadCategories(), loadStatistics(), loadProducts()]);
}

// Category Options
async function loadCategories() {
    try {
        const { data } = await api.get('/product-categories/options', {
            params: { active_only: 0 },
        });

        categories = data.data;
        fillCategories($('category-filter'), categories, 'جميع التصنيفات');
    } catch (error) {
        showError(errorMessage(error, 'تعذّر تحميل التصنيفات'));
    }
}

function fillCategories(select, items, placeholder, selected = '') {
    select.replaceChildren(new Option(placeholder, ''));

    items.forEach(category => {
        const name = category.name + (category.is_active ? '' : ' (Inactive)');
        select.add(new Option(name, category.id));
    });

    select.value = selected;
}

// Statistics
async function loadStatistics() {
    try {
        const { data } = await api.get(`${endpoint}/statistics`);
        const stats = data.data;

        document.querySelectorAll('[data-product-stat]').forEach(el => {
            el.textContent = Number(stats[el.dataset.productStat] ?? 0).toLocaleString('ar-JO');
        });

        const items = stats.products_by_category ?? [];

        if (items.some(item => Number(item.products_count) > 0)) {
            renderBarChart('product-category-chart',
                items.map(item => item.name),
                [{ name: 'المنتجات', data: items.map(item => Number(item.products_count)) }]
            );
        } else {
            showChartMessage('product-category-chart', 'لا توجد منتجات متاحة');
        }

        if (Number(stats.total_products) > 0) {
            renderDonutChart('product-stock-chart',
                ['متوفر', 'مخزون منخفض', 'نفد المخزون'],
                [stats.in_stock_products, stats.low_stock_products, stats.out_of_stock_products].map(Number)
            );
        } else {
            showChartMessage('product-stock-chart', 'لا توجد بيانات للمخزون');
        }
    } catch (error) {
        showChartMessage('product-category-chart', 'تعذّر تحميل الإحصاءات');
        showChartMessage('product-stock-chart', 'تعذّر تحميل الإحصاءات');
    }
}

// Products & Pagination
function applyFilters() {
    clearTimeout(searchTimeout);
    appliedParams = Object.fromEntries(
        [...new FormData(filters)].filter(([, value]) => String(value).trim() !== '')
    );
    return loadProducts(1);
}

async function loadProducts(page = 1) {
    reflectAppliedFilters(filters, appliedParams);
    const version = ++requestVersion;
    setTableMessage('جارٍ تحميل المنتجات…');
    $('prev-page').disabled = $('next-page').disabled = true;

    try {
        const { data } = await api.get(endpoint, {
            params: { ...appliedParams, page },
        });

        if (version !== requestVersion) return;

        const result = data.data;
        currentPage = result.current_page;
        lastPage = result.last_page;

        if (currentPage > lastPage) return loadProducts(lastPage);

        products = result.data;
        renderProducts();

        $('product-pagination-info').textContent =
            `عرض المنتجات من ${Number(result.from ?? 0).toLocaleString('ar-JO')} إلى ${Number(result.to ?? 0).toLocaleString('ar-JO')} من أصل ${Number(result.total).toLocaleString('ar-JO')}`;

        $('current-page').textContent = `${currentPage.toLocaleString('ar-JO')} / ${lastPage.toLocaleString('ar-JO')}`;
        $('prev-page').disabled = currentPage <= 1;
        $('next-page').disabled = currentPage >= lastPage;
    } catch (error) {
        if (version !== requestVersion) return;
        products = [];
        setTableMessage('تعذّر تحميل المنتجات.');
        $('product-pagination-info').textContent = '';
        $('current-page').textContent = '—';
        showError(errorMessage(error, 'تعذّر تحميل المنتجات'));
    }
}

function setTableMessage(message) {
    const row = document.createElement('tr');
    const cell = document.createElement('td');
    cell.colSpan = 9;
    cell.className = 'table-state';
    cell.textContent = message;
    row.append(cell);
    $('products-table-body').replaceChildren(row);
}

function getStockStatus(product) {
    if (Number(product.stock_quantity) === 0) return ['نفد المخزون', 'danger'];
    if (product.stock_quantity <= product.low_stock_threshold) return ['مخزون منخفض', 'warning'];
    return ['متوفر', 'success'];
}

function renderProducts() {
    const tbody = $('products-table-body');
    tbody.replaceChildren();

    if (!products.length) return setTableMessage('لا توجد منتجات مطابقة.');

    products.forEach(product => {
        const row = document.createElement('tr');
        const [stockLabel, stockColor] = getStockStatus(product);
        row.dataset.id = product.id;

        row.innerHTML = `
            <td data-cell="id"></td>
            <td data-cell="image"></td>
            <td>
                <p class="table-user-name" data-cell="name"></p>
                <p class="table-subtitle" data-cell="sku"></p>
            </td>
            <td data-cell="category"></td>
            <td>
                <p class="font-semibold" data-cell="price"></p>
                <p class="text-xs text-muted line-through" data-cell="old-price"></p>
            </td>
            <td>
                <p class="font-semibold mb-1" data-cell="quantity"></p>
                <span class="status-badge status-${stockColor}">${stockLabel}</span>
            </td>
            <td data-cell="featured"></td>
            <td>
                <span class="status-badge status-${product.is_active ? 'success' : 'neutral'}">
                    ${product.is_active ? 'نشط' : 'غير نشط'}
                </span>
            </td>
            <td>
                <div class="table-actions">
                    ${actionButton('view', 'eye', 'عرض التفاصيل')}
                    ${actionButton('edit', 'pencil', 'تعديل المنتج', 'edit')}
                    ${actionButton('stock', 'boxes', 'إدارة المخزون')}
                    ${actionButton('featured', 'star', 'تغيير حالة التمييز', product.is_featured ? 'featured' : '')}
                    ${actionButton('toggle', 'power', 'تغيير الحالة', 'toggle')}
                    ${actionButton('delete', 'trash-2', 'حذف المنتج', 'delete')}
                </div>
            </td>
        `;

        const cell = name => row.querySelector(`[data-cell="${name}"]`);

        cell('id').textContent = product.id;
        cell('image').append(createProductImage(product.image, product.name));
        cell('name').textContent = product.name;
        cell('sku').textContent = product.sku;
        cell('category').textContent = product.category?.name ?? '—';
        cell('price').textContent = money(product.sale_price ?? product.price);
        cell('old-price').textContent = product.sale_price != null ? money(product.price) : '';
        cell('quantity').textContent = `عدد الوحدات: ${Number(product.stock_quantity).toLocaleString('ar-JO')}`;
        cell('featured').textContent = product.is_featured ? 'نعم' : 'لا';

        if (product.category && !product.category.is_active) {
            const notice = document.createElement('p');
            notice.className = 'text-xs text-warning';
            notice.textContent = 'تصنيف غير نشط';
            cell('category').append(notice);
        }

        const deleteBtn = row.querySelector('[data-action="delete"]');
        deleteBtn.disabled = Boolean(product.order_items_exists);

        if (deleteBtn.disabled) deleteBtn.title = 'المنتج مرتبط بطلبات سابقة';

        tbody.append(row);
    });

    refreshIcons();
}

function actionButton(action, icon, title, style = '') {
    return `<button type="button" class="table-action ${style ? `table-action-${style}` : ''}"
                    data-action="${action}" title="${title}" aria-label="${title}">
                <i data-lucide="${icon}"></i>
            </button>`;
}

function createProductImage(path, name, large = false) {
    const wrapper = document.createElement('div');

    function placeholder() {
        wrapper.innerHTML = '<div class="image-placeholder"><i data-lucide="package"></i></div>';
        refreshIcons();
    }

    if (!path) {
        placeholder();
        return wrapper;
    }

    const image = document.createElement('img');
    image.src = `/storage/${path}`;
    image.alt = name;
    image.className = large ? 'product-details-image' : 'table-thumbnail';
    image.onerror = placeholder;
    wrapper.append(image);

    return wrapper;
}

// Product Form
function resetForm() {
    form.reset();
    $('product-id').value = '';
    $('product-stock').disabled = false;
    $('initial-stock-wrapper').hidden = false;
    $('category-notice').hidden = true;
    $('product-form-error').hidden = true;
    removeImage = false;
    clearPreview();
    clearErrors();
}

async function openProductForm(product = null) {
    resetForm();

    $('product-form-title').textContent = product ? 'تعديل المنتج' : 'إضافة منتج';
    $('save-product').textContent = product ? 'حفظ التغييرات' : 'إنشاء المنتج';

    const selectedCategory = product?.category_id ?? '';
    const available = categories.filter(category =>
        category.is_active || Number(category.id) === Number(selectedCategory)
    );

    if (product?.category && !available.some(c => Number(c.id) === Number(selectedCategory))) {
        available.push(product.category);
    }

    fillCategories($('product-category'), available, 'اختر التصنيف', selectedCategory);

    if (product) {
        $('product-id').value = product.id;

        Object.entries(fields).forEach(([key, id]) => {
            $(id).value = product[key] ?? '';
        });

        $('product-active').checked = product.is_active;
        $('product-featured').checked = product.is_featured;
        $('initial-stock-wrapper').hidden = true;
        $('product-stock').disabled = true;

        if (product.category && !product.category.is_active) {
            $('category-notice').textContent = 'التصنيف الحالي غير نشط. يمكنك الإبقاء عليه أو اختيار تصنيف نشط.';
            $('category-notice').hidden = false;
        }

        if (product.image) showPreview(`/storage/${product.image}`);
    } else if (!available.length) {
        showError('أنشئ تصنيف منتجات نشطًا أولًا.');
        return;
    }

    modal.showModal();
}

// Image Preview
function clearPreview() {
    if (previewUrl) URL.revokeObjectURL(previewUrl);
    previewUrl = null;
    $('product-image-preview').replaceChildren();
    $('remove-product-image').hidden = true;
}

function showPreview(src) {
    const image = document.createElement('img');
    image.src = src;
    image.alt = 'معاينة صورة المنتج';
    image.className = 'product-details-image';
    $('product-image-preview').replaceChildren(image);
    $('remove-product-image').hidden = false;
}

function handleImageChange() {
    const file = $('product-image').files[0];
    if (!file) return;

    if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type)
        || file.size > 5 * 1024 * 1024) {
        $('product-image').value = '';
        clearPreview();
        showError('اختر صورة صالحة بحجم أقصى ٥ ميغابايت.');
        return;
    }

    clearPreview();
    removeImage = false;
    previewUrl = URL.createObjectURL(file);
    showPreview(previewUrl);
}

// Save Product
async function saveProduct(event) {
    event.preventDefault();
    if (saving || !form.reportValidity()) return;
    clearErrors();

    const id = $('product-id').value;
    const price = Number($('product-price').value);
    const salePrice = $('product-sale-price').value;

    if (salePrice !== '' && Number(salePrice) >= price) {
        return showValidationErrors({
            sale_price: ['يجب أن يكون سعر التخفيض أقل من السعر العادي.'],
        });
    }

    const payload = new FormData(form);
    payload.set('is_active', $('product-active').checked ? '1' : '0');
    payload.set('is_featured', $('product-featured').checked ? '1' : '0');

    if (!$('product-image').files.length) payload.delete('image');

    if (id) {
        payload.set('_method', 'PATCH');
        payload.set('remove_image', removeImage ? '1' : '0');
        payload.delete('stock_quantity');
    }

    saving = true;
    $('save-product').disabled = true;
    $('save-product').textContent = 'جارٍ الحفظ…';

    try {
        const { data } = await api.post(id ? `${endpoint}/${id}` : endpoint, payload);
        modal.close();
        showSuccess(responseMessages.get(data.message) ?? data.message);
        await refreshPage(id ? currentPage : 1);
    } catch (error) {
        showValidationErrors(error.response?.data?.errors ?? {},
            errorMessage(error, 'تعذّر حفظ المنتج.'));
    } finally {
        saving = false;
        $('save-product').disabled = false;
        $('save-product').textContent = id ? 'حفظ التغييرات' : 'إنشاء المنتج';
        if (!modal.open) resetForm();
    }
}

// Stock Management
function openStockModal(product) {
    currentStock = Number(product.stock_quantity);
    $('stock-form').reset();
    $('stock-product-id').value = product.id;
    $('stock-product-name').textContent = product.name;
    $('current-stock').textContent = currentStock;
    $('stock-form-error').hidden = true;
    updateStockPreview();
    stockModal.showModal();
}

function getQuantityChange() {
    const quantity = Number($('stock-quantity').value);
    return $('stock-operation').value === 'subtract' ? -quantity : quantity;
}

function updateStockPreview() {
    const change = getQuantityChange();
    const expected = currentStock + change;
    const valid = Number.isInteger(change) && change !== 0
        && expected >= 0 && expected <= 1000000;

    $('expected-stock').textContent = expected;
    $('expected-stock').classList.toggle('text-danger', !valid);
    $('save-stock').disabled = !valid || saving;
}

async function saveStock(event) {
    event.preventDefault();
    if (saving || !$('stock-form').reportValidity()) return;

    const id = $('stock-product-id').value;
    const change = getQuantityChange();

    if (!Number.isInteger(change) || !change || currentStock + change < 0
        || currentStock + change > 1000000) return;

    saving = true;
    $('save-stock').disabled = true;
    $('save-stock').textContent = 'جارٍ التحديث…';
    $('stock-form-error').hidden = true;

    try {
        const { data } = await api.patch(`${endpoint}/${id}/stock`, {
            quantity_change: change,
        });

        stockModal.close();
        showSuccess(responseMessages.get(data.message) ?? data.message);
        await refreshPage();
    } catch (error) {
        const message = error.response?.data?.errors?.quantity_change?.[0];
        $('stock-form-error').textContent =
            (responseMessages.get(message) ?? message)
            || errorMessage(error, 'تعذّر تحديث المخزون.');

        $('stock-form-error').hidden = false;
    } finally {
        saving = false;
        $('save-stock').textContent = 'تحديث المخزون';
        updateStockPreview();
    }
}

// Product Details
function showProductDetails(product) {
    const content = $('product-details-content');
    const [stockLabel] = getStockStatus(product);

    const details = {
        'اسم المنتج': product.name,
        'رمز المخزون': product.sku,
        'التصنيف': product.category?.name,
        'معرّف الرابط': product.slug,
        'السعر العادي': money(product.price),
        'سعر التخفيض': product.sale_price != null ? money(product.sale_price) : 'بلا تخفيض',
        'كمية المخزون': product.stock_quantity,
        'حد المخزون المنخفض': product.low_stock_threshold,
        'حالة المخزون': stockLabel,
        'الحالة': product.is_active ? 'نشط' : 'غير نشط',
        'مميّز': product.is_featured ? 'نعم' : 'لا',
        'تاريخ الإنشاء': product.created_at ? new Date(product.created_at).toLocaleDateString('ar-JO') : '—',
    };

    const grid = document.createElement('div');
    grid.className = 'details-grid mt-4';

    Object.entries(details).forEach(([label, value]) => {
        grid.append(detailField(label, value));
    });

    content.replaceChildren(createProductImage(product.image, product.name, true), grid);

    [
        ['الوصف', product.description],
        ['تعليمات الاستخدام', product.usage_instructions],
        ['تحذيرات السلامة', product.safety_warnings],
    ].forEach(([label, value]) => {
        const field = detailField(label, value);
        field.classList.add('mt-4');
        content.append(field);
    });

    detailsModal.showModal();
}

function detailField(label, value) {
    const field = document.createElement('div');
    field.className = 'detail-field';
    field.innerHTML = '<p class="detail-label"></p><p class="detail-value whitespace-pre-wrap break-words"></p>';
    field.firstElementChild.textContent = label;
    field.lastElementChild.textContent = value ?? '—';
    return field;
}

// Status & Featured
async function updateFlag(product, featured = false) {
    const field = featured ? 'is_featured' : 'is_active';
    const value = !product[field];
    const action = featured
        ? (value ? 'تمييز المنتج' : 'إلغاء تمييز المنتج')
        : (value ? 'تنشيط المنتج' : 'إلغاء تنشيط المنتج');

    if (!await confirmAction(`${action}?`, product.name, action)) return;

    const { data } = await api.patch(
        `${endpoint}/${product.id}/${featured ? 'featured' : 'status'}`,
        { [field]: value }
    );

    showSuccess(responseMessages.get(data.message) ?? data.message);
    await refreshPage();
}

// Delete Product
async function deleteProduct(product) {
    if (product.order_items_exists) {
        return showError('يتعذّر حذف منتج مرتبط بطلبات سابقة.');
    }

    if (!await confirmAction('حذف المنتج؟', `هل تريد حذف «\u2068${product.name}\u2069» نهائيًا؟`, 'حذف')) return;

    const { data } = await api.delete(`${endpoint}/${product.id}`);
    showSuccess(responseMessages.get(data.message) ?? data.message);
    await refreshPage();
}

// Helpers
function clearErrors() {
    form.querySelectorAll('[data-field-error]').forEach(el => {
        el.textContent = '';
        el.hidden = true;
    });

    $('product-form-error').hidden = true;
}

function showValidationErrors(errors, message = 'Please check the form fields.') {
    clearErrors();

    form.querySelectorAll('[data-field-error]').forEach(el => {
        const error = errors[el.dataset.fieldError]?.[0];
        if (error) {
            el.textContent = responseMessages.get(error) ?? error;
            el.hidden = false;
        }
    });

    $('product-form-error').textContent = responseMessages.get(message) ?? message;
    $('product-form-error').hidden = false;
}

function refreshPage(page = currentPage) {
    return Promise.all([loadProducts(page), loadStatistics()]);
}

// Events
function bindEvents() {
    $('add-product').addEventListener('click', async () => {
        if (opening || saving || mutating) return;
        opening = true;

        try {
            await loadCategories();
            await openProductForm();
        } finally {
            opening = false;
        }
    });

    form.addEventListener('submit', saveProduct);
    $('stock-form').addEventListener('submit', saveStock);

    $('product-image').addEventListener('change', handleImageChange);
    $('remove-product-image').addEventListener('click', () => {
        removeImage = true;
        $('product-image').value = '';
        clearPreview();
    });

    $('stock-operation').addEventListener('change', updateStockPreview);
    $('stock-quantity').addEventListener('input', updateStockPreview);

    filters.addEventListener('submit', event => {
        event.preventDefault();
        applyFilters();
    });

    filters.addEventListener('reset', () => {
        clearTimeout(searchTimeout);
        setTimeout(applyFilters, 0);
    });

    $('product-search').addEventListener('input', () => {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(applyFilters, 400);
    });

    $('prev-page').addEventListener('click', () => {
        if (currentPage > 1) loadProducts(currentPage - 1);
    });

    $('next-page').addEventListener('click', () => {
        if (currentPage < lastPage) loadProducts(currentPage + 1);
    });

    document.querySelectorAll('[data-close-dialog]').forEach(button => {
        button.addEventListener('click', () => {
            if (!saving) $(button.dataset.closeDialog).close();
        });
    });

    [modal, stockModal].forEach(dialog => {
        dialog.addEventListener('cancel', event => {
            if (saving) event.preventDefault();
        });
    });

    modal.addEventListener('close', () => {
        if (!saving) resetForm();
    });

    $('products-table-body').addEventListener('click', async event => {
        const button = event.target.closest('[data-action]');
        if (!button || button.disabled || saving || mutating || opening) return;

        const id = Number(button.closest('tr').dataset.id);
        const product = products.find(item => Number(item.id) === id);
        if (!product) return;

        mutating = true;

        try {
            const action = button.dataset.action;

            if (['view', 'edit', 'stock'].includes(action)) {
                const { data } = await api.get(`${endpoint}/${id}`);
                const item = data.data;

                if (action === 'view') showProductDetails(item);
                if (action === 'stock') openStockModal(item);

                if (action === 'edit') {
                    await loadCategories();
                    await openProductForm(item);
                }
            }

            if (action === 'toggle') await updateFlag(product);
            if (action === 'featured') await updateFlag(product, true);
            if (action === 'delete') await deleteProduct(product);
        } catch (error) {
            showError(errorMessage(error, 'تعذّر إتمام الإجراء.'));
        } finally {
            mutating = false;
        }
    });
}

init();
