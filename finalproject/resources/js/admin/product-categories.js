
import api from './api';
import { layoutReady } from './layout';
import { showSuccess, showError, confirmAction } from './alerts';
import { renderDonutChart, renderBarChart, showChartMessage } from './charts';
import { createIcons, icons } from 'lucide';

const $ = id => document.getElementById(id);
const endpoint = '/product-categories';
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
            $(id).textContent = Number(stats[key] ?? 0).toLocaleString();
        });

        const items = stats.products_by_category ?? [];

        if (items.some(item => Number(item.products_count) > 0)) {
            renderBarChart(
                'productsByCategoryChart',
                items.map(item => item.name),
                [{ name: 'Products', data: items.map(item => Number(item.products_count)) }]
            );
        } else {
            showChartMessage('productsByCategoryChart', 'No products available');
        }

        if (Number(stats.total_categories) > 0) {
            renderDonutChart(
                'categoryStatusChart',
                ['Active', 'Inactive'],
                [Number(stats.active_categories), Number(stats.inactive_categories)]
            );
        } else {
            showChartMessage('categoryStatusChart', 'No categories available');
        }
    } catch (error) {
        showChartMessage('productsByCategoryChart', 'Unable to load statistics');
        showChartMessage('categoryStatusChart', 'Unable to load statistics');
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
    setTableMessage('Loading categories...');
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
        setTableMessage('Unable to load categories.');
        $('paginationInfo').textContent = '';
        $('currentPage').textContent = '-';
        showError(error.response?.data?.message || 'Unable to load categories');
    }
}

// Render Categories Table
function renderCategories() {
    const tbody = $('categoriesTableBody');
    tbody.replaceChildren();

    if (!categories.length) {
        setTableMessage('No categories found.');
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
                            title="Edit Category" aria-label="Edit Category">
                        <i data-lucide="pencil"></i>
                    </button>
                    <button class="table-action table-action-toggle" data-action="toggle"
                            title="Change Status" aria-label="Change Status">
                        <i data-lucide="power"></i>
                    </button>
                    <button class="table-action table-action-delete" data-action="delete"
                            title="Delete Category" aria-label="Delete Category">
                        <i data-lucide="trash-2"></i>
                    </button>
                </div>
            </td>
        `;

        row.dataset.id = category.id;
        row.querySelector('.category-name').textContent = category.name;
        row.querySelector('.category-description').textContent =
            category.description?.slice(0, 65) || 'No description';
        row.querySelector('.category-slug').textContent = category.slug;
        row.querySelector('.category-products').textContent = category.products_count;
        row.querySelector('.category-date').textContent = formatDate(category.created_at);

        const badge = row.querySelector('.status-badge');
        badge.textContent = category.is_active ? 'Active' : 'Inactive';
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
            deleteBtn.title = 'Category contains products';
        }

        row.querySelector('[data-action="toggle"]').title =
            category.is_active ? 'Deactivate Category' : 'Activate Category';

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
        `Showing ${data.from ?? 0} to ${data.to ?? 0} of ${data.total} categories`;

    $('currentPage').textContent = `${currentPage} / ${lastPage}`;
    $('prevPageBtn').disabled = currentPage <= 1;
    $('nextPageBtn').disabled = currentPage >= lastPage;
}

// Create / Edit Modal
function openCreateModal() {
    editVersion++;
    resetForm();
    $('modalTitle').textContent = 'Add Category';
    modal.showModal();
}

async function openEditModal(id) {
    const version = ++editVersion;

    try {
        const { data } = await api.get(`${endpoint}/${id}`);
        if (version !== editVersion || modal.open) return;

        const category = data.data;

        resetForm();
        $('modalTitle').textContent = 'Edit Category';
        $('categoryId').value = category.id;
        $('categoryName').value = category.name;
        $('categoryDescription').value = category.description ?? '';
        $('categoryStatus').value = category.is_active ? '1' : '0';

        if (category.image) {
            showPreview(`/storage/${category.image}`);
        }

        modal.showModal();
    } catch (error) {
        showError(error.response?.data?.message || 'Unable to load category');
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
        showError('Select a valid image up to 5 MB');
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
        showValidationErrors({ name: ['Category name is required.'] });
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
    $('saveCategoryBtn').textContent = 'Saving...';

    try {
        const url = id ? `${endpoint}/${id}` : endpoint;
        const { data } = await api.post(url, payload);

        modal.close();
        showSuccess(data.message);
        await refreshPage(id ? currentPage : 1);
    } catch (error) {
        const response = error.response?.data;

        if (error.response?.status === 422) {
            showValidationErrors(response?.errors ?? {}, response?.message);
        } else {
            $('formError').textContent = response?.message || 'Unable to save category.';
            $('formError').classList.remove('hidden');
        }
    } finally {
        isSaving = false;
        $('saveCategoryBtn').disabled = false;
        $('saveCategoryBtn').textContent = 'Save Category';
        if (!modal.open) resetForm();
    }
}

// Toggle Status
async function toggleStatus(category) {
    const active = !category.is_active;

    const confirmed = await confirmAction(
        active ? 'Activate Category?' : 'Deactivate Category?',
        active
            ? `Activate "${category.name}"?`
            : `Products in "${category.name}" will be hidden from the store.`,
        active ? 'Activate' : 'Deactivate'
    );

    if (!confirmed) return;

    try {
        const { data } = await api.patch(`${endpoint}/${category.id}/status`, {
            is_active: active,
        });

        showSuccess(data.message);
        await refreshPage();
    } catch (error) {
        showError(error.response?.data?.message || 'Unable to update status');
    }
}

// Delete Category
async function deleteCategory(category) {
    if (Number(category.products_count) > 0) {
        showError('Cannot delete a category that contains products');
        return;
    }

    const confirmed = await confirmAction(
        'Delete Category?',
        `Are you sure you want to delete "${category.name}"?`,
        'Delete'
    );

    if (!confirmed) return;

    try {
        const { data } = await api.delete(`${endpoint}/${category.id}`);
        showSuccess(data.message);
        await refreshPage();
    } catch (error) {
        showError(error.response?.data?.message || 'Unable to delete category');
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
        el.textContent = errors[el.dataset.error]?.[0] ?? '';
    });

    $('formError').textContent = message;
    $('formError').classList.remove('hidden');
}

function formatDate(date) {
    return date ? new Date(date).toLocaleDateString('en-GB') : '-';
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
