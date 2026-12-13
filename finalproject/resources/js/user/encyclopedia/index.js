
import api from '../api';
import { categoryLabel } from './categories';
import {
    createIcons, Layers, TriangleAlert, ArrowDownUp, RotateCcw, Search, SearchX, WifiOff, ShieldAlert
} from 'lucide';

createIcons({
    icons: { Layers, TriangleAlert, ArrowDownUp, RotateCcw, Search, SearchX, WifiOff, ShieldAlert }
});

const elements = {
    search: document.getElementById('species-search'),
    categories: document.getElementById('species-categories'),
    categoriesError: document.getElementById('categories-error'),
    danger: document.getElementById('danger-filter'),
    sort: document.getElementById('species-sort'),
    grid: document.getElementById('species-grid'),
    results: document.getElementById('species-results'),
    empty: document.getElementById('species-empty'),
    error: document.getElementById('species-error'),
    pagination: document.getElementById('species-pagination')
};

const english = document.documentElement.lang === 'en';
const dangerLevels = Object.fromEntries(
    Array.from(elements.danger.options).slice(1).map(option => [
        option.value, { label: option.text, className: 'danger-' + option.value }
    ])
);
const shortcuts = document.getElementById('species-shortcuts');
const categoryFilter = document.getElementById('category-filter');
const categoryArt = {
    snake: 'snake.jpg',
    scorpion: 'scorpion.jpg',
    spider: 'spider.jpg'
};

const params = new URLSearchParams(window.location.search);

const state = {
    search: (params.get('search') || '').slice(0, 100),
    category_id: params.get('category_id') || '',
    danger_level: params.get('danger_level') || '',
    sort: params.get('sort') || 'latest',
    page: Math.max(1, parseInt(params.get('page'), 10) || 1),
    per_page: 12
};

if (!/^\d+$/.test(state.category_id)) state.category_id = '';
if (!Object.hasOwn(dangerLevels, state.danger_level)) state.danger_level = '';
if (!['latest', 'oldest'].includes(state.sort)) state.sort = 'latest';

let speciesController;
let searchTimer;

// Utilities
function escapeHtml(value = '') {
    const characters = {
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#39;'
    };

    return String(value ?? '').replace(/[&<>"']/g, char => characters[char]);
}

function storageUrl(path) {
    const normalized = String(path)
        .replace(/^\/+/, '')
        .replace(/^storage\//, '');

    return '/storage/' + normalized.split('/').map(encodeURIComponent).join('/');
}

function syncUrl() {
    const query = new URLSearchParams();

    if (state.search) query.set('search', state.search);
    if (state.category_id) query.set('category_id', state.category_id);
    if (state.danger_level) query.set('danger_level', state.danger_level);
    if (state.sort !== 'latest') query.set('sort', state.sort);
    if (state.page > 1) query.set('page', state.page);

    const suffix = query.toString();
    const url = window.location.pathname + (suffix ? `?${suffix}` : '');

    window.history.replaceState(null, '', url);
}

function syncInputs() {
    elements.search.value = state.search;
    elements.danger.value = state.danger_level;
    elements.sort.value = state.sort;

    updateActiveCategory();
}

function updateActiveCategory() {
    categoryFilter.value = state.category_id;
    elements.categories.querySelectorAll('[data-category]').forEach(button => {
        const active = button.dataset.category === state.category_id;

        button.classList.toggle('is-active', active);
        button.setAttribute('aria-pressed', String(active));
    });
}

// Categories
async function loadCategories() {
    elements.categoriesError.hidden = true;

    try {
        const response = await api.get('/species-categories', { params: { per_page: 100 } });
        const categories = response.data.data.data;

        if (!Array.isArray(categories)) {
            throw new Error('Invalid categories response');
        }

        elements.categories.replaceChildren();
        categoryFilter.length = 1;
        const order = Object.keys(categoryArt);
        const rank = category => order.includes(category.slug) ? order.indexOf(category.slug) : order.length;
        categories.sort((a, b) => rank(a) - rank(b));
        for (const category of categories) {
            const art = categoryArt[category.slug];
            const name = categoryLabel(category);
            categoryFilter.add(new Option(name, category.id));
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'category-tab';
            button.dataset.category = category.id;
            if (art) {
                const image = document.createElement('img');
                image.src = '/assets/user/images/donations/' + art;
                image.alt = '';
                image.className = 'category-' + category.slug;
                button.append(image);
            }
            const label = document.createElement('strong');
            label.textContent = name;
            const count = document.createElement('span');
            const total = category.published_species_count;
            count.textContent = english ? total + ' species' : total + (total >= 3 && total <= 10 ? ' أنواع' : ' نوع');
            const action = document.createElement('span');
            action.className = 'category-action';
            action.textContent = english ? 'Explore' : 'استكشف';
            const arrow = document.createElement('b');
            arrow.setAttribute('aria-hidden', 'true');
            arrow.textContent = english ? '→' : '←';
            action.append(arrow);
            button.append(label, count, action);
            elements.categories.append(button);
        }
        updateActiveCategory();
    } catch {
        elements.categoriesError.hidden = false;
    }
}

// Loading
function renderSkeleton() {
    elements.empty.hidden = true;
    elements.error.hidden = true;
    elements.pagination.hidden = true;
    elements.results.textContent = english ? 'Loading species…' : 'جاري تحميل الكائنات...';
    elements.grid.setAttribute('aria-busy', 'true');

    elements.grid.innerHTML = Array.from({ length: 3 }, () => `
        <article class="species-card" aria-hidden="true">
            <div class="skeleton aspect-[4/3] rounded-none"></div>

            <div class="space-y-4 p-6">
                <div class="skeleton h-3 w-20"></div>
                <div class="skeleton h-6 w-3/4"></div>
                <div class="skeleton h-4 w-1/2"></div>
                <div class="skeleton h-5 w-28"></div>
            </div>
        </article>
    `).join('');
}

// Species Cards
function renderSpecies(species) {
    elements.grid.innerHTML = species.map(item => {
        const danger = Object.hasOwn(dangerLevels, item.danger_level)
            ? dangerLevels[item.danger_level]
            : { label: english ? 'Unknown risk' : 'غير محددة', className: 'danger-unknown' };

        const image = item.image
            ? `<img src="${escapeHtml(storageUrl(item.image))}"
                    alt="${escapeHtml(item.name)}"
                    loading="lazy" decoding="async">`
            : '';

        const detailsUrl = `/encyclopedia/${encodeURIComponent(item.slug)}`;

        return `
            <article class="species-card">
                <a href="${detailsUrl}" class="species-image"
                    aria-label="${escapeHtml(item.name)}">

                    <span class="species-placeholder" ${image ? 'hidden' : ''}>
                        ${english ? 'No image available' : 'لا توجد صورة'}
                    </span>

                    ${image}

                    <span class="species-danger ${danger.className}">
                        ${danger.label}
                    </span>
                </a>

                <div class="species-body">
                    <span class="species-category">
                        ${escapeHtml(categoryLabel(item.category))}
                    </span>

                    <h3 dir="auto">
                        ${escapeHtml(item.name)}
                    </h3>

                    <p class="species-scientific-name" dir="ltr">
                        ${escapeHtml(item.scientific_name)}
                    </p>


                    <div class="species-card-footer">
                        <a href="${detailsUrl}" class="species-details-link">
                            ${english ? 'Explore Species' : 'عرض التفاصيل'}
                        </a>

                        <span class="text-secondary" aria-hidden="true">${english ? "→" : "←"}</span>
                    </div>
                </div>
            </article>
        `;
    }).join('');
}

elements.grid.addEventListener('error', event => {
    if (event.target.tagName !== 'IMG') return;

    event.target.hidden = true;
    event.target.parentElement.querySelector('.species-placeholder').hidden = false;
}, true);

// Pagination
function renderPagination(currentPage, lastPage) {
    elements.pagination.hidden = lastPage <= 1;
    elements.pagination.innerHTML = '';

    if (lastPage <= 1) return;

    function pageButton(label, page, active = false, disabled = false) {
        return `
            <button type="button"
                class="pagination-button ${active ? 'is-active' : ''}"
                data-page="${page}"
                ${active ? 'aria-current="page"' : ''}
                ${disabled ? 'disabled' : ''}>
                ${label}
            </button>
        `;
    }

    let html = pageButton(english ? 'Previous' : 'السابق', currentPage - 1, false, currentPage === 1);

    const pages = [...new Set([
        1,
        currentPage - 1,
        currentPage,
        currentPage + 1,
        lastPage
    ])].filter(page => page >= 1 && page <= lastPage)
      .sort((a, b) => a - b);

    pages.forEach((page, index) => {
        if (index > 0 && page - pages[index - 1] > 1) {
            html += '<span class="px-2 text-muted">…</span>';
        }

        html += pageButton(page, page, page === currentPage);
    });

    html += pageButton(english ? 'Next' : 'التالي', currentPage + 1, false, currentPage === lastPage);

    elements.pagination.innerHTML = html;
}

// API Request
async function loadSpecies() {
    speciesController?.abort();

    const controller = new AbortController();
    speciesController = controller;

    syncUrl();
    renderSkeleton();

    const query = Object.fromEntries(
        Object.entries(state).filter(([key, value]) => key !== 'sort' && value !== '')
    );

    query.sort_by = 'created_at';
    query.sort_order = state.sort === 'latest' ? 'desc' : 'asc';

    try {
        const response = await api.get('/species', {
            params: query,
            signal: controller.signal
        });

        if (controller.signal.aborted) return;

        const pagination = response.data.data;

        if (!Array.isArray(pagination?.data)) {
            throw new Error('Invalid species response');
        }

        const species = pagination.data;
        const currentPage = Number(pagination.current_page) || 1;
        const lastPage = Math.max(1, Number(pagination.last_page) || 1);
        const total = Number(pagination.total) || 0;

        if (state.page > lastPage) {
            state.page = lastPage;
            return loadSpecies();
        }

        elements.results.textContent = english ? `Results: ${total}` : `عدد النتائج: ${total}`;

        if (shortcuts.hidden && !state.search && !state.category_id && !state.danger_level && state.page === 1) {
            const examples = new Map();
            for (const item of species) {
                if (!examples.has(item.category_id)) examples.set(item.category_id, item);
            }
            for (const item of [...examples.values()].slice(0, 3)) {
                const button = document.createElement('button');
                button.type = 'button';
                button.textContent = english ? item.scientific_name : item.name;
                button.addEventListener('click', () => {
                    state.search = button.textContent;
                    elements.search.value = state.search;
                    applyFilters();
                    showResults();
                });
                shortcuts.append(button);
            }
            shortcuts.hidden = !examples.size;
        }
        renderSpecies(species);
        renderPagination(currentPage, lastPage);

        elements.empty.hidden = species.length !== 0;

    } catch {
        if (controller.signal.aborted) return;

        elements.grid.innerHTML = '';
        elements.results.textContent = '';
        elements.error.hidden = false;
    } finally {
        if (speciesController === controller) {
            elements.grid.setAttribute('aria-busy', 'false');
        }
    }
}

// Filters
function applyFilters() {
    clearTimeout(searchTimer);
    state.page = 1;

    updateActiveCategory();
    loadSpecies();
}

function resetFilters() {
    state.search = '';
    state.category_id = '';
    state.danger_level = '';
    state.sort = 'latest';

    syncInputs();
    applyFilters();
}

elements.search.addEventListener('input', event => {
    clearTimeout(searchTimer);
    speciesController?.abort();

    state.search = event.target.value.trim();
    state.page = 1;

    searchTimer = setTimeout(applyFilters, 350);
});

elements.categories.addEventListener('click', event => {
    const button = event.target.closest('[data-category]');

    if (!button) return;

    state.category_id = button.dataset.category;
    applyFilters();
    showResults();
});

categoryFilter.addEventListener('change', () => {
    state.category_id = categoryFilter.value;
    applyFilters();
});

elements.danger.addEventListener('change', event => {
    state.danger_level = event.target.value;
    applyFilters();
});

elements.sort.addEventListener('change', event => {
    state.sort = event.target.value;
    applyFilters();
});

elements.pagination.addEventListener('click', event => {
    const button = event.target.closest('[data-page]');

    if (!button || button.disabled) return;

    const page = Number(button.dataset.page);

    if (page < 1 || page === state.page) return;

    clearTimeout(searchTimer);
    state.page = page;

    loadSpecies();

    showResults();
});

elements.search.addEventListener('keydown', event => {
    if (event.key === 'Enter' && !event.isComposing) {
        applyFilters();
        showResults();
    }
});

function showResults() {
    document.querySelector('.explorer-intro').scrollIntoView({
        behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches
            ? 'instant' : 'smooth'
    });
}

document.getElementById('reset-filters').addEventListener('click', resetFilters);
document.getElementById('empty-reset').addEventListener('click', resetFilters);
document.getElementById('retry-species').addEventListener('click', loadSpecies);
document.getElementById('retry-categories').addEventListener('click', loadCategories);

// Initialize
syncInputs();

Promise.all([
    loadCategories(),
    loadSpecies()
]);
