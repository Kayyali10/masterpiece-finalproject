
import api from './api';
import { layoutReady } from './layout';
import { showSuccess, showError, confirmAction } from './alerts';
import { renderDonutChart, renderBarChart, showChartMessage } from './charts';
import { createIcons, icons } from 'lucide';

const $ = id => document.getElementById(id);
const endpoint = '/product-categories';

const responseMessages = new Map([
    ['Please check the form fields.', 'يرجى التحقق من حقول النموذج.'],
    ['Product category created successfully', 'تم إنشاء تصنيف المنتجات.'],
    ['Product category updated successfully', 'تم تحديث تصنيف المنتجات.'],
    ['Product category deleted successfully', 'تم حذف تصنيف المنتجات.'],
    ['Product category status updated successfully', 'تم تحديث حالة تصنيف المنتجات.'],
    ['Product category not found', 'تصنيف المنتجات غير موجود.'],
    ['Unable to create product category', 'تعذّر إنشاء تصنيف المنتجات.'],
    ['Unable to update product category', 'تعذّر تحديث تصنيف المنتجات.'],
    ['Unable to delete product category', 'تعذّر حذف تصنيف المنتجات.'],
    ['Cannot upload and remove an image at the same time', 'يتعذّر رفع صورة وإزالتها في الوقت نفسه.']
]);
const modal = $('categoryModal');
const form = $('categoryForm');

let categories = [];
let currentPage = 1;
let lastPage = 1;
let searchTimeout;
let requestVersion = 0;
let appliedParams = {};
let removeImage = false;
let previewUrl = null;
let isSaving = false;
let isMutating = false;
let editVersion = 0;

// Initialize Page
async function init() {
    const layout = await layoutReady;
    if (!layout) return;

    bindEvents();
    applyFilters();
    await loadStatistics();
    createIcons({ icons });
}

// Statistics
async function loadStatistics() {
    try {
        const { data } = await api.get(`${endpoint}/statistics`);
        const stats = data.data;

        const fields = {
            totalCategories: 'total_categories',
            activeCategories: 'active_categories',
            inactiveCategories: 'inactive_categories',
            categoriesWithProducts: 'categories_with_products',
            emptyCategories: 'empty_categories',
        };

        Object.entries(fields).forEach(([id, key]) => {
            $(id).textContent = Number(stats[key] ?? 0).toLocaleString('ar-JO');
        });

        const items = stats.products_by_category ?? [];

        if (items.some(item => Number(item.products_count) > 0)) {
            renderBarChart(
                'productsByCategoryChart',
                items.map(item => item.name),
                [{ name: 'المنتجات', data: items.map(item => Number(item.products_count)) }]
            );
        } else {
            showChartMessage('productsByCategoryChart', 'لا توجد منتجات متاحة');
        }

        if (Number(stats.total_categories) > 0) {
            renderDonutChart(
                'categoryStatusChart',
                ['نشط', 'غير نشط'],
                [Number(stats.active_categories), Number(stats.inactive_categories)]
            );
        } else {
            showChartMessage('categoryStatusChart', 'لا توجد تصنيفات متاحة');
        }
    } catch (error) {
        showChartMessage('productsByCategoryChart', 'تعذّر تحميل الإحصاءات');
        showChartMessage('categoryStatusChart', 'تعذّر تحميل الإحصاءات');
    }
}

// Filters & Pagination
function applyFilters() {
    appliedParams = {
        search: $('searchInput').value.trim() || undefined,
        is_active: $('statusFilter').value || undefined,
        per_page: $('perPageFilter').value,
    };

    loadCategories(1);
}

async function loadCategories(page = 1) {
    const version = ++requestVersion;
    setTableMessage('جارٍ تحميل التصنيفات…');
    $('prevPageBtn').disabled = true;
    $('nextPageBtn').disabled = true;

    try {
        const { data } = await api.get(endpoint, {
            params: { ...appliedParams, page },
        });

        if (version !== requestVersion) return;

        const result = data.data;
        currentPage = result.current_page;
        lastPage = result.last_page;

        if (currentPage > lastPage) {
            return loadCategories(lastPage);
        }

        categories = result.data;
        renderCategories();
        renderPagination(result);
    } catch (error) {
        if (version !== requestVersion) return;
        categories = [];
        setTableMessage('تعذّر تحميل التصنيفات.');
        $('paginationInfo').textContent = '';
        $('currentPage').textContent = '-';
        showError((responseMessages.get(error.response?.data?.message) ?? error.response?.data?.message) || 'تعذّر تحميل التصنيفات');
    }
}

// Render Categories Table
function renderCategories() {
    const tbody = $('categoriesTableBody');
    tbody.replaceChildren();

    if (!categories.length) {
        setTableMessage('لا توجد تصنيفات مطابقة.');
        return;
    }

    categories.forEach(category => {
        const row = document.createElement('tr');

        row.innerHTML = `
            <td>
                <div class="flex items-center gap-3">
                    <img class="table-thumbnail hidden" alt="">
                    <div class="image-placeholder">
                        <i data-lucide="layers"></i>
                    </div>
                    <div>
                        <p class="table-user-name category-name"></p>
                        <p class="table-subtitle category-description"></p>
                    </div>
                </div>
            </td>
            <td class="category-slug"></td>
            <td class="category-products"></td>
            <td><span class="status-badge"></span></td>
            <td class="category-date"></td>
            <td>
                <div class="table-actions">
                    <button class="table-action table-action-edit" data-action="edit"
                            title="تعديل التصنيف" aria-label="تعديل التصنيف">
                        <i data-lucide="pencil"></i>
                    </button>
                    <button class="table-action table-action-toggle" data-action="toggle"
                            title="تغيير الحالة" aria-label="تغيير الحالة">
                        <i data-lucide="power"></i>
                    </button>
                    <button class="table-action table-action-delete" data-action="delete"
                            title="حذف التصنيف" aria-label="حذف التصنيف">
                        <i data-lucide="trash-2"></i>
                    </button>
                </div>
            </td>
        `;

        row.dataset.id = category.id;
        row.querySelector('.category-name').textContent = category.name;
        row.querySelector('.category-description').textContent =
            category.description?.slice(0, 65) || 'لا يوجد وصف';
        row.querySelector('.category-slug').textContent = category.slug;
        row.querySelector('.category-products').textContent = category.products_count;
        row.querySelector('.category-date').textContent = formatDate(category.created_at);

        const badge = row.querySelector('.status-badge');
        badge.textContent = category.is_active ? 'نشط' : 'غير نشط';
        badge.classList.add(category.is_active ? 'status-success' : 'status-neutral');

        if (category.image) {
            const image = row.querySelector('img');
            const placeholder = row.querySelector('.image-placeholder');

            image.src = `/storage/${category.image}`;
            image.alt = category.name;
            image.classList.remove('hidden');
            placeholder.classList.add('hidden');

            image.onerror = () => {
                image.classList.add('hidden');
                placeholder.classList.remove('hidden');
            };
        }

        const deleteBtn = row.querySelector('[data-action="delete"]');
        deleteBtn.disabled = Number(category.products_count) > 0;

        if (deleteBtn.disabled) {
            deleteBtn.title = 'يضم التصنيف منتجات';
        }

        row.querySelector('[data-action="toggle"]').title =
            category.is_active ? 'إلغاء تنشيط التصنيف' : 'تنشيط التصنيف';

        tbody.appendChild(row);
    });

    createIcons({ icons });
}

function setTableMessage(message) {
    const row = document.createElement('tr');
    const cell = document.createElement('td');

    cell.colSpan = 6;
    cell.className = 'text-center py-8 text-muted';
    cell.textContent = message;

    row.appendChild(cell);
    $('categoriesTableBody').replaceChildren(row);
}

function renderPagination(data) {
    $('paginationInfo').textContent =
        `عرض التصنيفات من ${Number(data.from ?? 0).toLocaleString('ar-JO')} إلى ${Number(data.to ?? 0).toLocaleString('ar-JO')} من أصل ${Number(data.total).toLocaleString('ar-JO')}`;

    $('currentPage').textContent = `${currentPage.toLocaleString('ar-JO')} / ${lastPage.toLocaleString('ar-JO')}`;
    $('prevPageBtn').disabled = currentPage <= 1;
    $('nextPageBtn').disabled = currentPage >= lastPage;
}

// Create / Edit Modal
function openCreateModal() {
    editVersion++;
    resetForm();
    $('modalTitle').textContent = 'إضافة تصنيف';
    modal.showModal();
}

async function openEditModal(id) {
    const version = ++editVersion;

    try {
        const { data } = await api.get(`${endpoint}/${id}`);
        if (version !== editVersion || modal.open) return;

        const category = data.data;

        resetForm();
        $('modalTitle').textContent = 'تعديل التصنيف';
        $('categoryId').value = category.id;
        $('categoryName').value = category.name;
        $('categoryDescription').value = category.description ?? '';
        $('categoryStatus').value = category.is_active ? '1' : '0';

        if (category.image) {
            showPreview(`/storage/${category.image}`);
        }

        modal.showModal();
    } catch (error) {
        showError((responseMessages.get(error.response?.data?.message) ?? error.response?.data?.message) || 'تعذّر تحميل التصنيف');
    }
}

function resetForm() {
    form.reset();
    $('categoryId').value = '';
    $('categoryStatus').value = '1';
    removeImage = false;
    clearPreview();
    clearErrors();
}

function closeModal() {
    if (isSaving) return;
    modal.close();
}

// Image Preview
function showPreview(src) {
    $('imagePreview').src = src;
    $('imagePreviewWrapper').classList.remove('hidden');
    $('removeImageBtn').classList.remove('hidden');
}

function clearPreview() {
    if (previewUrl) URL.revokeObjectURL(previewUrl);

    previewUrl = null;
    $('imagePreview').removeAttribute('src');
    $('imagePreviewWrapper').classList.add('hidden');
    $('removeImageBtn').classList.add('hidden');
}

function handleImageChange() {
    const file = $('categoryImage').files[0];
    if (!file) return;

    if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type)
        || file.size > 5 * 1024 * 1024) {
        $('categoryImage').value = '';
        showError('اختر صورة صالحة بحجم أقصى ٥ ميغابايت');
        return;
    }

    clearPreview();
    removeImage = false;
    previewUrl = URL.createObjectURL(file);
    showPreview(previewUrl);
}

// Save Category
async function saveCategory(event) {
    event.preventDefault();
    if (isSaving) return;
    clearErrors();

    const id = $('categoryId').value;
    const name = $('categoryName').value.trim();

    if (!name) {
        showValidationErrors({ name: ['اسم التصنيف مطلوب.'] });
        return;
    }

    const payload = new FormData();
    payload.append('name', name);
    payload.append('description', $('categoryDescription').value.trim());
    payload.append('is_active', $('categoryStatus').value);

    const image = $('categoryImage').files[0];

    if (image) payload.append('image', image);

    if (id) {
        payload.append('_method', 'PATCH');
        payload.append('remove_image', removeImage ? '1' : '0');
    }

    isSaving = true;
    $('saveCategoryBtn').disabled = true;
    $('saveCategoryBtn').textContent = 'جارٍ الحفظ…';

    try {
        const url = id ? `${endpoint}/${id}` : endpoint;
        const { data } = await api.post(url, payload);

        modal.close();
        showSuccess(responseMessages.get(data.message) ?? data.message);
        await refreshPage(id ? currentPage : 1);
    } catch (error) {
        const response = error.response?.data;

        if (error.response?.status === 422) {
            showValidationErrors(response?.errors ?? {}, response?.message);
        } else {
            $('formError').textContent = (responseMessages.get(response?.message) ?? response?.message) || 'تعذّر حفظ التصنيف.';
            $('formError').classList.remove('hidden');
        }
    } finally {
        isSaving = false;
        $('saveCategoryBtn').disabled = false;
        $('saveCategoryBtn').textContent = 'حفظ التصنيف';
        if (!modal.open) resetForm();
    }
}

// Toggle Status
async function toggleStatus(category) {
    const active = !category.is_active;

    const confirmed = await confirmAction(
        active ? 'تنشيط التصنيف؟' : 'إلغاء تنشيط التصنيف؟',
        active
            ? `هل تريد تنشيط «\u2068${category.name}\u2069»؟`
            : `ستُخفى منتجات تصنيف «\u2068${category.name}\u2069» من المتجر.`,
        active ? 'تنشيط' : 'إلغاء التنشيط'
    );

    if (!confirmed) return;

    try {
        const { data } = await api.patch(`${endpoint}/${category.id}/status`, {
            is_active: active,
        });

        showSuccess(responseMessages.get(data.message) ?? data.message);
        await refreshPage();
    } catch (error) {
        showError((responseMessages.get(error.response?.data?.message) ?? error.response?.data?.message) || 'تعذّر تحديث الحالة');
    }
}

// Delete Category
async function deleteCategory(category) {
    if (Number(category.products_count) > 0) {
        showError('يتعذّر حذف تصنيف يضم منتجات');
        return;
    }

    const confirmed = await confirmAction(
        'حذف التصنيف؟',
        `هل تريد حذف «\u2068${category.name}\u2069»؟`,
        'حذف'
    );

    if (!confirmed) return;

    try {
        const { data } = await api.delete(`${endpoint}/${category.id}`);
        showSuccess(responseMessages.get(data.message) ?? data.message);
        await refreshPage();
    } catch (error) {
        showError((responseMessages.get(error.response?.data?.message) ?? error.response?.data?.message) || 'تعذّر حذف التصنيف');
    }
}

// Helpers
function clearErrors() {
    document.querySelectorAll('[data-error]').forEach(el => el.textContent = '');
    $('formError').classList.add('hidden');
    $('formError').textContent = '';
}

function showValidationErrors(errors, message = 'Please check the form fields.') {
    clearErrors();

    document.querySelectorAll('[data-error]').forEach(el => {
        const error = errors[el.dataset.error]?.[0];
        el.textContent = responseMessages.get(error) ?? error ?? '';
    });

    $('formError').textContent = responseMessages.get(message) ?? message;
    $('formError').classList.remove('hidden');
}

function formatDate(date) {
    return date ? new Date(date).toLocaleDateString('ar-JO') : '-';
}

async function refreshPage(page = currentPage) {
    await Promise.all([loadCategories(page), loadStatistics()]);
}

// Events
function bindEvents() {
    $('addCategoryBtn').addEventListener('click', openCreateModal);
    $('closeModalBtn').addEventListener('click', closeModal);
    $('cancelModalBtn').addEventListener('click', closeModal);

    form.addEventListener('submit', saveCategory);
    $('categoryImage').addEventListener('change', handleImageChange);

    $('removeImageBtn').addEventListener('click', () => {
        removeImage = true;
        $('categoryImage').value = '';
        clearPreview();
    });

    $('searchInput').addEventListener('input', () => {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(applyFilters, 400);
    });

    ['statusFilter', 'perPageFilter'].forEach(id => {
        $(id).addEventListener('change', () => {
            clearTimeout(searchTimeout);
            applyFilters();
        });
    });

    $('prevPageBtn').addEventListener('click', () => {
        if (currentPage > 1) loadCategories(currentPage - 1);
    });

    $('nextPageBtn').addEventListener('click', () => {
        if (currentPage < lastPage) loadCategories(currentPage + 1);
    });

    $('categoriesTableBody').addEventListener('click', async event => {
        const button = event.target.closest('[data-action]');
        if (!button || button.disabled || isMutating || isSaving) return;

        const id = Number(button.closest('tr').dataset.id);
        const category = categories.find(item => Number(item.id) === id);
        if (!category) return;

        if (button.dataset.action === 'edit') {
            return openEditModal(id);
        }

        isMutating = true;

        try {
            if (button.dataset.action === 'toggle') await toggleStatus(category);
            if (button.dataset.action === 'delete') await deleteCategory(category);
        } finally {
            isMutating = false;
        }
    });

    modal.addEventListener('cancel', event => {
        if (isSaving) event.preventDefault();
    });

    modal.addEventListener('close', () => {
        if (!isSaving) resetForm();
    });
}

init();
