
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
    BookOpen,
    Layers,
    Plus,
    Eye,
    EyeOff,
    Pencil,
    Trash2,
    X,
    CheckCircle,
    AlertCircle,
    Bug,
    ChevronUp,
    ChevronDown
} from 'lucide';


/* =========================================
   Configuration & State
========================================= */

const endpoint = '/species-articles';

const responseMessages = new Map([
    ['Article created successfully', 'تم إنشاء المقال.'],
    ['Article updated successfully', 'تم تحديث المقال.'],
    ['Article and its sections deleted successfully', 'تم حذف المقال وأقسامه.'],
    ['Section created successfully', 'تم إنشاء القسم.'],
    ['Section updated successfully', 'تم تحديث القسم.'],
    ['Section deleted successfully', 'تم حذف القسم.'],
    ['Sections reordered successfully', 'تم تغيير ترتيب الأقسام.']
]);


const $ = id => document.getElementById(id);

const filters = $('article-filters');
const tableBody = $('articles-table-body');

const articleForm = $('article-form');
const sectionForm = $('section-form');

const articleModal = $('article-form-modal');
const sectionsModal = $('sections-modal');
const sectionModal = $('section-form-modal');
const previewModal = $('article-preview-modal');

const articles = new Map();

let currentPage = 1;
let appliedParams = {};
let requestVersion = 0;
let previewVersion = 0;
let searchTimer;

let editingArticleId = null;
let editingSectionId = null;

let currentArticle = null;
let draftSections = [];

let busy = false;


/* =========================================
   Helpers
========================================= */

function element(tag, className = '', text = '') {
    const node = document.createElement(tag);

    node.className = className;
    node.textContent = text ?? '—';

    return node;
}

function responseData(response) {
    if (!response.data.success) {
        throw new Error(
            response.data.message || 'تعذّر إتمام الطلب.'
        );
    }

    return response.data.data;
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

function errorMessage(error) {
    const body = error.response?.data;

    if (body?.errors) {
        return Object.values(body.errors)
            .flat()
            .join(' ');
    }

    return (responseMessages.get(body?.message) ?? body?.message) ||
        error.message ||
        'حدث خطأ غير متوقع.';
}

function setError(id, error = null) {
    const box = $(id);

    box.hidden = !error;
    box.textContent = error ? errorMessage(error) : '';
}

function refreshIcons() {
    createIcons({
        icons: {
            BookOpen, Layers, Plus, Eye, EyeOff,
            Pencil, Trash2, X, CheckCircle,
            AlertCircle, Bug, ChevronUp, ChevronDown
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
    button.dataset.id = String(id);

    button.title = title;
    button.setAttribute('aria-label', title);

    const iconNode = element('i', 'h-4 w-4');

    iconNode.dataset.lucide = icon;

    button.appendChild(iconNode);

    return button;
}

function updateCounter(input, output, max) {
    output.textContent =
        `${number(input.value.length)} / ` +
        `${number(max)} حرفًا`;
}

function fillSelect(select, items, placeholder, getLabel) {
    const previous = select.value;

    select.replaceChildren(
        new Option(placeholder, '')
    );

    items.forEach(item => {
        select.add(
            new Option(
                getLabel(item),
                String(item.id)
            )
        );
    });

    if ([...select.options].some(
        option => option.value === previous
    )) {
        select.value = previous;
    }
}


/* =========================================
   Statistics & Charts
========================================= */

async function loadStatistics() {
    let data;

    try {
        const response = await api.get(
            `${endpoint}/statistics`
        );

        data = responseData(response);

        document.querySelectorAll('[data-article-stat]')
            .forEach(card => {
                card.textContent = number(
                    data[card.dataset.articleStat]
                );
            });

    } catch (error) {
        document.querySelectorAll('[data-article-stat]')
            .forEach(card => card.textContent = '—');

        showChartMessage(
            'articles-category-chart',
            'تعذّر تحميل الإحصاءات.'
        );

        showChartMessage(
            'articles-coverage-chart',
            'تعذّر تحميل الإحصاءات.'
        );

        console.error(error);

        return;
    }

    const chartTasks = [
        [
            'articles-category-chart',
            () => renderBarChart(
                'articles-category-chart',

                data.by_category.map(item => item.category),

                [{
                    name: 'المقالات',
                    data: data.by_category.map(
                        item => Number(item.total)
                    )
                }]
            )
        ],
        [
            'articles-coverage-chart',
            () => renderDonutChart(
                'articles-coverage-chart',
                ['لها مقالات', 'بلا مقالات'],
                [
                    Number(data.total_articles),
                    Number(data.species_without_articles)
                ]
            )
        ]
    ];

    await Promise.allSettled(
        chartTasks.map(async ([id, render]) => {
            try {
                await render();
            } catch (error) {
                showChartMessage(id, 'تعذّر عرض الرسم البياني.');
                console.error(error);
            }
        })
    );
}


/* =========================================
   Dynamic Filter Options
========================================= */

async function loadFilterOptions() {
    try {
        const [categoriesResponse, speciesResponse] =
            await Promise.all([

                api.get('/species-categories/options', {
                    params: {
                        active_only: 0
                    }
                }),

                api.get(`${endpoint}/species-options`, {
                    params: {
                        available_only: 0
                    }
                })

            ]);

        const categories = responseData(categoriesResponse);
        const species = responseData(speciesResponse);

        fillSelect(
            $('article-category-filter'),
            categories,
            'جميع التصنيفات',
            item => item.name
        );

        fillSelect(
            $('article-species-filter'),
            species,
            'جميع الأنواع',
            item => item.name
        );

    } catch (error) {
        showError(
            'تعذّر تحميل خيارات تصفية المقالات.'
        );

        console.error(error);
    }
}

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
   Fetch Articles
========================================= */

function tableState(message) {
    const row = document.createElement('tr');

    const td = element('td', 'table-state', message);

    td.colSpan = 8;

    row.appendChild(td);

    tableBody.replaceChildren(row);
}

async function loadArticles(page = 1) {
    reflectAppliedFilters(filters, appliedParams);
    const version = ++requestVersion;

    articles.clear();

    tableState('جارٍ تحميل المقالات…');

    $('articles-pagination').replaceChildren();

    $('articles-pagination-info').textContent =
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
            return loadArticles(
                Math.max(1, data.last_page)
            );
        }

        currentPage = data.current_page;

        data.data.forEach(item => {
            articles.set(String(item.id), item);
        });

        renderTable(data.data);
        renderPagination(data);

    } catch (error) {
        if (version !== requestVersion) return;

        tableState(errorMessage(error));

        $('articles-pagination-info').textContent =
            'تعذّر إتمام الطلب';

        const retry = element(
            'button', 'btn-secondary', 'إعادة المحاولة'
        );

        retry.type = 'button';

        retry.addEventListener('click', () => {
            loadArticles(page);
        });

        $('articles-pagination').appendChild(retry);
    }
}


/* =========================================
   Render Articles Table
========================================= */

function renderTable(items) {
    tableBody.replaceChildren();

    if (!items.length) {
        tableState('لا توجد مقالات مطابقة.');
        return;
    }

    items.forEach(item => {
        const row = document.createElement('tr');

        cell(row, `#${item.id}`);

        cell(
            row,
            element(
                'span',
                'table-user-name',
                item.title
            )
        );

        const species = element(
            'div',
            '',
            item.species?.name || 'غير معروف'
        );

        species.appendChild(
            element(
                'span',
                'table-subtitle italic',
                item.species?.scientific_name
            )
        );

        cell(row, species);

        cell(
            row,
            item.species?.category?.name || 'غير معروف'
        );

        cell(row, number(item.sections_count));

        cell(
            row,

            boolean(item.species?.is_published)
                ? badge('منشور', 'success')
                : badge('غير منشور', 'neutral')
        );

        cell(row, date(item.updated_at));

        const actions = element('div', 'table-actions');

        actions.append(
            actionButton(
                'preview',
                'eye',
                'معاينة المقال',
                item.id
            ),

            actionButton(
                'edit',
                'pencil',
                'تعديل المقال',
                item.id
            ),

            actionButton(
                'sections',
                'layers',
                'إدارة الأقسام',
                item.id
            ),

            actionButton(
                'delete',
                'trash-2',
                'حذف المقال',
                item.id
            )
        );

        cell(row, actions);

        tableBody.appendChild(row);
    });

    refreshIcons();
}


/* =========================================
   Pagination
========================================= */

function renderPagination(data) {
    const container = $('articles-pagination');

    container.replaceChildren();

    $('articles-pagination-info').textContent =
        `عرض المقالات من ${number(data.from ?? 0)} إلى ${number(data.to ?? 0)} ` +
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
            loadArticles(page);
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
   Draft Sections
========================================= */

function renderDraftSections() {
    const container = $('draft-sections-list');

    container.replaceChildren();

    $('draft-sections-counter').textContent =
        `${number(draftSections.length)} / ٥٠ قسمًا`;

    $('add-draft-section').disabled =
        draftSections.length >= 50 || busy;

    if (!draftSections.length) {
        container.appendChild(
            element(
                'div',
                'article-empty-state',
                'لم تُضف أقسام بعد.'
            )
        );

        return;
    }

    draftSections.forEach((section, index) => {
        const card = element(
            'div',
            'article-section-card space-y-3'
        );

        const header = element(
            'div',
            'article-section-header'
        );

        const heading = element(
            'h3',
            'font-semibold text-heading',
            `القسم ${number(index + 1)}`
        );

        const actions = element('div', 'table-actions');

        const up = actionButton(
            'draft-up',
            'chevron-up',
            'نقل القسم لأعلى',
            index
        );

        const down = actionButton(
            'draft-down',
            'chevron-down',
            'نقل القسم لأسفل',
            index
        );

        const remove = actionButton(
            'draft-delete',
            'trash-2',
            'إزالة القسم',
            index
        );

        up.disabled = index === 0;
        down.disabled = index === draftSections.length - 1;

        actions.append(up, down, remove);
        header.append(heading, actions);

        const title = document.createElement('input');

        title.type = 'text';
        title.className = 'form-input';
        title.placeholder = 'عنوان القسم';
        title.maxLength = 200;
        title.required = true;
        title.value = section.title;

        title.setAttribute(
            'aria-label',
            `عنوان القسم ${number(index + 1)}`
        );

        title.addEventListener('input', () => {
            section.title = title.value;
        });

        const content = document.createElement('textarea');

        content.className = 'form-input article-textarea';
        content.placeholder = 'اكتب محتوى القسم…';
        content.rows = 8;
        content.maxLength = 50000;
        content.required = true;
        content.value = section.content;

        content.setAttribute(
            'aria-label',
            `محتوى القسم ${number(index + 1)}`
        );

        const counter = element('p', 'article-counter');

        updateCounter(content, counter, 50000);

        content.addEventListener('input', () => {
            section.content = content.value;

            updateCounter(content, counter, 50000);
        });

        card.append(header, title, content, counter);

        container.appendChild(card);
    });

    refreshIcons();
}

function addDraftSection() {
    if (busy || draftSections.length >= 50) return;

    draftSections.push({
        title: '',
        content: ''
    });

    renderDraftSections();

    $('draft-sections-list')
        .lastElementChild
        ?.querySelector('input')
        ?.focus();
}

function handleDraftAction(event) {
    const button = event.target.closest(
        '[data-action][data-id]'
    );

    if (!button || button.disabled || busy) return;

    const index = Number(button.dataset.id);

    if (!draftSections[index]) return;

    switch (button.dataset.action) {

        case 'draft-up':
            if (index > 0) {
                [
                    draftSections[index - 1],
                    draftSections[index]
                ] = [
                    draftSections[index],
                    draftSections[index - 1]
                ];
            }
            break;

        case 'draft-down':
            if (index < draftSections.length - 1) {
                [
                    draftSections[index + 1],
                    draftSections[index]
                ] = [
                    draftSections[index],
                    draftSections[index + 1]
                ];
            }
            break;

        case 'draft-delete':
            if (
                (draftSections[index].title ||
                 draftSections[index].content) &&
                !window.confirm('إزالة هذا القسم غير المحفوظ؟')
            ) return;

            draftSections.splice(index, 1);
            break;

        default:
            return;
    }

    renderDraftSections();
}


/* =========================================
   Add / Edit Article
========================================= */

async function openArticleForm(item = null) {
    if (busy) return;

    busy = true;

    try {
        articleForm.reset();

        setError('article-form-error');

        editingArticleId = item?.id ?? null;
        draftSections = [];

        const select = $('article-species');

        $('article-form-title').textContent =
            item ? 'تعديل المقال' : 'إضافة مقال';

        $('save-article').textContent =
            item ? 'حفظ التغييرات' : 'إنشاء المقال';

        $('article-create-sections').hidden = Boolean(item);

        select.replaceChildren();

        if (item) {
            const response = await api.get(
                `${endpoint}/${item.id}`
            );

            const article = responseData(response);

            select.add(
                new Option(
                    article.species.name,
                    String(article.species_id)
                )
            );

            select.disabled = true;

            $('article-title').value = article.title;

            $('article-description').value =
                article.description ?? '';

            $('article-species-notice').textContent =
                'يتعذّر تغيير النوع المرتبط بالمقال.';

            $('save-article').disabled = false;

        } else {
            const response = await api.get(
                `${endpoint}/species-options`,
                {
                    params: {
                        available_only: 1
                    }
                }
            );

            const availableSpecies = responseData(response);

            select.disabled = false;

            fillSelect(
                select,
                availableSpecies,
                'اختر النوع',

                species =>
                    `${species.name} — ${species.scientific_name}`
            );

            $('article-species-notice').textContent =
                availableSpecies.length
                    ? 'تتوفر فقط الأنواع التي لا مقالات لها.'
                    : 'لا توجد أنواع متاحة. أضف نوعًا أولًا.';

            $('save-article').disabled =
                availableSpecies.length === 0;
        }

        updateCounter(
            $('article-description'),
            $('description-counter'),
            15000
        );

        articleModal.showModal();

    } catch (error) {
        showError(errorMessage(error));

    } finally {
        busy = false;

        renderDraftSections();
    }
}


/* =========================================
   Save Article
========================================= */

async function saveArticle(event) {
    event.preventDefault();

    if (busy) return;

    const creating = editingArticleId === null;

    const payload = {
        title: $('article-title').value.trim(),

        description:
            $('article-description').value.trim() || null
    };

    if (creating) {
        payload.species_id =
            Number($('article-species').value);

        payload.sections = draftSections.map(section => ({
            title: section.title.trim(),
            content: section.content.trim()
        }));

        if (payload.sections.some(
            section => !section.title || !section.content
        )) {
            setError(
                'article-form-error',
                new Error(
                    'يجب إدخال عنوان ومحتوى لكل قسم.'
                )
            );

            return;
        }
    }

    if (!payload.title) {
        setError(
            'article-form-error',
            new Error('عنوان المقال مطلوب.')
        );
        return;
    }

    busy = true;

    const button = $('save-article');

    button.disabled = true;
    button.textContent = 'جارٍ الحفظ…';

    setError('article-form-error');

    try {
        const response = creating
            ? await api.post(endpoint, payload)

            : await api.patch(
                `${endpoint}/${editingArticleId}`,
                payload
            );

        responseData(response);

        articleModal.close();

        draftSections = [];

        showSuccess(responseMessages.get(response.data.message) ?? response.data.message);

        await refreshPage(
            creating ? 1 : currentPage
        );

    } catch (error) {
        setError('article-form-error', error);

    } finally {
        busy = false;
        button.disabled = false;

        button.textContent = creating
            ? 'إنشاء المقال'
            : 'حفظ التغييرات';
    }
}


/* =========================================
   Manage Existing Sections
========================================= */

async function loadCurrentArticle(id) {
    const response = await api.get(`${endpoint}/${id}`);

    currentArticle = responseData(response);

    renderSections();
}

async function openSections(item) {
    if (busy) return;

    busy = true;

    currentArticle = null;

    $('sections-article-name').textContent =
        item.title;

    $('sections-counter').textContent =
        'جارٍ تحميل الأقسام…';

    $('article-sections-list').replaceChildren();

    $('add-section').disabled = true;

    setError('sections-error');

    sectionsModal.showModal();

    try {
        await loadCurrentArticle(item.id);

    } catch (error) {
        setError('sections-error', error);

    } finally {
        busy = false;

        renderSections();
    }
}

function renderSections() {
    const container = $('article-sections-list');

    container.replaceChildren();

    if (!currentArticle) {
        $('sections-counter').textContent =
            'الأقسام غير متاحة';

        $('add-section').disabled = true;
        return;
    }

    const sections = currentArticle.sections || [];

    $('sections-counter').textContent =
        `${number(sections.length)} / ٥٠ قسمًا`;

    $('add-section').disabled =
        busy || sections.length >= 50;

    if (!sections.length) {
        container.appendChild(
            element(
                'div',
                'article-empty-state',
                'لا توجد أقسام لهذا المقال بعد.'
            )
        );

        return;
    }

    sections.forEach((section, index) => {
        const card = element(
            'div',
            'article-section-card'
        );

        const header = element(
            'div',
            'article-section-header'
        );

        const identity = element(
            'div',
            'flex min-w-0 flex-1 items-center gap-3'
        );

        identity.append(
            element(
                'span',
                'article-section-number',
                index + 1
            ),

            element(
                'h3',
                'article-section-title',
                section.title
            )
        );

        const actions = element(
            'div',
            'table-actions'
        );

        const up = actionButton(
            'up',
            'chevron-up',
            'نقل لأعلى',
            section.id
        );

        const down = actionButton(
            'down',
            'chevron-down',
            'نقل لأسفل',
            section.id
        );

        up.disabled = busy || index === 0;
        down.disabled = busy || index === sections.length - 1;

        actions.append(
            up,
            down,

            actionButton(
                'edit',
                'pencil',
                'تعديل القسم',
                section.id
            ),

            actionButton(
                'delete',
                'trash-2',
                'حذف القسم',
                section.id
            )
        );

        header.append(identity, actions);

        const excerpt = element(
            'p',
            'article-section-excerpt',
            section.content
        );

        const counter = element(
            'p',
            'article-counter',
            `${number(section.content?.length || 0)} حرفًا`
        );

        card.append(header, excerpt, counter);

        container.appendChild(card);
    });

    refreshIcons();
}


/* =========================================
   Add / Edit Section
========================================= */

function openSectionForm(section = null) {
    if (busy || !currentArticle) return;

    if (!section && currentArticle.sections.length >= 50) {
        showError('الحد الأقصى ٥٠ قسمًا لكل مقال.');
        return;
    }

    sectionForm.reset();

    setError('section-form-error');

    editingSectionId = section?.id ?? null;

    $('section-form-title').textContent =
        section ? 'تعديل القسم' : 'إضافة قسم';

    $('section-title').value =
        section?.title ?? '';

    $('section-content').value =
        section?.content ?? '';

    updateCounter(
        $('section-content'),
        $('section-content-counter'),
        50000
    );

    sectionModal.showModal();
}

async function saveSection(event) {
    event.preventDefault();

    if (busy || !currentArticle) return;

    const payload = {
        title: $('section-title').value.trim(),
        content: $('section-content').value.trim()
    };

    if (!payload.title || !payload.content) {
        setError(
            'section-form-error',
            new Error('العنوان والمحتوى مطلوبان.')
        );

        return;
    }

    busy = true;

    const button = $('save-section');

    button.disabled = true;
    button.textContent = 'جارٍ الحفظ…';

    setError('section-form-error');

    const articleId = currentArticle.id;

    try {
        const response = editingSectionId === null

            ? await api.post(
                `${endpoint}/${articleId}/sections`,
                payload
            )

            : await api.patch(
                `${endpoint}/${articleId}/sections/${editingSectionId}`,
                payload
            );

        const savedSection = responseData(response);

        if (editingSectionId === null) {
            currentArticle.sections.push(savedSection);
        } else {
            currentArticle.sections =
                currentArticle.sections.map(section =>
                    section.id === savedSection.id
                        ? savedSection
                        : section
                );
        }

        sectionModal.close();

        showSuccess(responseMessages.get(response.data.message) ?? response.data.message);

        await refreshSections(articleId);

    } catch (error) {
        setError('section-form-error', error);

    } finally {
        busy = false;

        button.disabled = false;
        button.textContent = 'حفظ القسم';

        renderSections();
    }
}


/* =========================================
   Reorder Sections
========================================= */

async function moveSection(sectionId, direction) {
    if (busy || !currentArticle) return;

    const sections = [...currentArticle.sections];

    const index = sections.findIndex(
        section => String(section.id) === String(sectionId)
    );

    const target = index + direction;

    if (
        index < 0 ||
        target < 0 ||
        target >= sections.length
    ) return;

    [sections[index], sections[target]] =
        [sections[target], sections[index]];

    busy = true;

    setError('sections-error');

    try {
        const response = await api.patch(
            `${endpoint}/${currentArticle.id}/sections/reorder`,
            {
                section_ids: sections.map(
                    section => section.id
                )
            }
        );

        currentArticle.sections = responseData(response);

        showSuccess(responseMessages.get(response.data.message) ?? response.data.message);

        await loadArticles(currentPage);

    } catch (error) {
        setError('sections-error', error);

    } finally {
        busy = false;

        renderSections();
    }
}


/* =========================================
   Delete Section
========================================= */

async function deleteSection(section) {
    if (busy || !currentArticle) return;

    busy = true;

    setError('sections-error');

    try {
        // Native confirmation remains accessible over
        // the currently open native dialog.
        const confirmed = window.confirm(
            `هل تريد حذف القسم «\u2068${section.title}\u2069» نهائيًا؟`
        );

        if (!confirmed) return;

        const articleId = currentArticle.id;

        const response = await api.delete(
            `${endpoint}/${articleId}/sections/${section.id}`
        );

        responseData(response);

        currentArticle.sections =
            currentArticle.sections
                .filter(item => item.id !== section.id)
                .map((item, index) => ({
                    ...item,
                    sort_order: index + 1
                }));

        showSuccess(responseMessages.get(response.data.message) ?? response.data.message);

        await refreshSections(articleId);

    } catch (error) {
        setError('sections-error', error);

    } finally {
        busy = false;

        renderSections();
    }
}

async function refreshSections(articleId) {
    const results = await Promise.allSettled([
        loadCurrentArticle(articleId),
        refreshPage()
    ]);

    if (results[0].status === 'rejected') {
        setError(
            'sections-error',
            new Error(
                'حُفظت التغييرات وتعذّر تحديث قائمة الأقسام.'
            )
        );
    }
}


/* =========================================
   Delete Article
========================================= */

async function deleteArticle(item) {
    if (busy) return;

    busy = true;

    try {
        const confirmed = await confirmAction(
            'حذف المقال؟',
            `هل تريد حذف «\u2068${item.title}\u2069» وجميع أقسامه نهائيًا؟`,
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
        showError(errorMessage(error));

    } finally {
        busy = false;
    }
}


/* =========================================
   Article Cover Image
========================================= */

function coverImage(path) {
    if (!path) return null;

    const cleanPath = String(path)
        .replace(/^\/+/, '')
        .replace(/^storage\//, '');

    const segments = cleanPath.split('/');

    if (segments.some(
        part => part === '.' || part === '..'
    )) return null;

    const image = document.createElement('img');

    image.src = '/storage/' +
        segments.map(encodeURIComponent).join('/');

    image.className = 'article-cover-image';
    image.alt = 'صورة توضيحية للنوع';

    image.addEventListener('error', () => {
        image.remove();
    }, { once: true });

    return image;
}


/* =========================================
   Article Preview
========================================= */

function renderPreview(article) {
    const container = $('article-preview-content');

    container.replaceChildren();

    const image = coverImage(article.species?.image);

    if (image) {
        container.appendChild(image);
    }

    const metadata = element(
        'div',
        'mt-4 flex flex-wrap items-center gap-2'
    );

    metadata.append(
        badge(
            article.species?.category?.name || 'غير معروف',
            'success'
        ),

        badge(
            `عدد الأقسام: ${number(article.sections.length)}`,
            'info'
        ),

        boolean(article.species?.is_published)
            ? badge('الأنواع المنشورة', 'success')
            : badge('الأنواع غير المنشورة', 'neutral')
    );

    container.appendChild(metadata);

    container.appendChild(
        element(
            'h2',
            'article-preview-heading',
            article.title
        )
    );

    container.appendChild(
        element(
            'p',
            'mt-2 italic text-muted',
            article.species?.scientific_name
        )
    );

    if (article.description) {
        container.appendChild(
            element(
                'p',
                'article-preview-description',
                article.description
            )
        );
    }

    if (!article.sections.length) {
        container.appendChild(
            element(
                'div',
                'article-empty-state mt-5',
                'لا توجد أقسام لهذا المقال بعد.'
            )
        );

        return;
    }

    // Table of Contents

    const toc = element('nav', 'article-toc');

    toc.setAttribute(
        'aria-label',
        'جدول محتويات المقال'
    );

    toc.appendChild(
        element(
            'h3',
            'mb-3 text-lg font-semibold text-heading',
            'جدول المحتويات'
        )
    );

    container.appendChild(toc);

    // Article Sections

    article.sections.forEach((section, index) => {
        const block = element(
            'section',
            'article-preview-section'
        );

        block.id = `preview-section-${section.id}`;

        block.append(
            element(
                'h3',
                '',
                `${number(index + 1)}. \u2068${section.title}\u2069`
            ),

            element(
                'p',
                '',
                section.content
            )
        );

        const link = element(
            'button',
            'article-toc-link',
            `${number(index + 1)}. \u2068${section.title}\u2069`
        );

        link.type = 'button';

        link.addEventListener('click', () => {
            block.scrollIntoView({
                behavior: 'smooth',
                block: 'start'
            });
        });

        toc.appendChild(link);

        container.appendChild(block);
    });

    previewModal.scrollTop = 0;
}

async function previewArticle(id) {
    if (busy) return;

    const version = ++previewVersion;

    $('article-preview-content').textContent =
        'جارٍ تحميل معاينة المقال…';

    previewModal.showModal();

    try {
        const response = await api.get(
            `${endpoint}/${id}`
        );

        if (
            version !== previewVersion ||
            !previewModal.open
        ) return;

        renderPreview(responseData(response));

    } catch (error) {
        if (
            version !== previewVersion ||
            !previewModal.open
        ) return;

        $('article-preview-content').textContent =
            errorMessage(error);
    }
}


/* =========================================
   Refresh Data
========================================= */

async function refreshPage(page = currentPage) {
    await Promise.allSettled([
        loadArticles(page),
        loadStatistics()
    ]);
}


/* =========================================
   Event Listeners
========================================= */

function registerEvents() {

    // Search & Filters

    filters.addEventListener('submit', event => {
        event.preventDefault();

        clearTimeout(searchTimer);

        appliedParams = readFilters();

        loadArticles(1);
    });

    filters.addEventListener('reset', () => {
        clearTimeout(searchTimer);

        setTimeout(() => {
            appliedParams = readFilters();
            loadArticles(1);
        }, 0);
    });

    $('article-search').addEventListener('input', () => {
        clearTimeout(searchTimer);

        searchTimer = setTimeout(() => {
            filters.requestSubmit();
        }, 400);
    });


    // Add Article

    $('add-article').addEventListener('click', () => {
        openArticleForm();
    });

    articleForm.addEventListener(
        'submit',
        saveArticle
    );


    // Character Counters

    $('article-description').addEventListener('input', () => {
        updateCounter(
            $('article-description'),
            $('description-counter'),
            15000
        );
    });

    $('section-content').addEventListener('input', () => {
        updateCounter(
            $('section-content'),
            $('section-content-counter'),
            50000
        );
    });


    // Draft Sections

    $('add-draft-section').addEventListener(
        'click',
        addDraftSection
    );

    $('draft-sections-list').addEventListener(
        'click',
        handleDraftAction
    );


    // Articles Table Actions

    tableBody.addEventListener('click', event => {
        const button = event.target.closest(
            '[data-action][data-id]'
        );

        if (!button || button.disabled || busy) return;

        const item = articles.get(button.dataset.id);

        if (!item) return;

        switch (button.dataset.action) {

            case 'preview':
                previewArticle(item.id);
                break;

            case 'edit':
                openArticleForm(item);
                break;

            case 'sections':
                openSections(item);
                break;

            case 'delete':
                deleteArticle(item);
                break;
        }
    });


    // Existing Sections

    $('add-section').addEventListener('click', () => {
        openSectionForm();
    });

    sectionForm.addEventListener(
        'submit',
        saveSection
    );

    $('article-sections-list').addEventListener('click', event => {
        const button = event.target.closest(
            '[data-action][data-id]'
        );

        if (
            !button ||
            button.disabled ||
            busy ||
            !currentArticle
        ) return;

        const section = currentArticle.sections.find(
            item => String(item.id) === button.dataset.id
        );

        if (!section) return;

        switch (button.dataset.action) {

            case 'up':
                moveSection(section.id, -1);
                break;

            case 'down':
                moveSection(section.id, 1);
                break;

            case 'edit':
                openSectionForm(section);
                break;

            case 'delete':
                deleteSection(section);
                break;
        }
    });


    // Close Modals

    document.querySelectorAll('[data-close-dialog]')
        .forEach(button => {
            button.addEventListener('click', () => {
                if (busy) return;

                const dialog = $(button.dataset.closeDialog);

                dialog.close();
            });
        });

    [
        articleModal,
        sectionsModal,
        sectionModal
    ].forEach(dialog => {
        dialog.addEventListener('cancel', event => {
            if (busy) event.preventDefault();
        });
    });

    previewModal.addEventListener('close', () => {
        previewVersion++;
    });
}


/* =========================================
   Initialization
========================================= */

async function initializeArticles() {
    if (!(await layoutReady)) return;

    registerEvents();

    refreshIcons();

    appliedParams = readFilters();

    await Promise.allSettled([
        refreshPage(1),
        loadFilterOptions()
    ]);
}

initializeArticles();
