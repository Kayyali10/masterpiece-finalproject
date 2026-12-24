
import api from '../api';
import { categoryLabel } from './categories';
import {
    createIcons, ChevronLeft, ChevronDown, BookOpen, Layers,
    ShieldAlert, Clock, List, Share2, Link, Printer, ArrowRight
} from 'lucide';

createIcons({
    icons: {
        ChevronLeft, ChevronDown, BookOpen, Layers,
        ShieldAlert, Clock, List, Share2, Link, Printer, ArrowRight
    }
});

const english = document.documentElement.lang === 'en';
const t = (ar, en) => english ? en : ar;

const $ = id => document.getElementById(id);
const slug = encodeURIComponent($('species-page').dataset.slug);

const dangerLevels = {
    low: { label: t("منخفضة", "Low"), className: 'danger-low' },
    medium: { label: t("متوسطة", "Medium"), className: 'danger-medium' },
    high: { label: t("عالية", "High"), className: 'danger-high' },
    critical: { label: t("حرجة", "Critical"), className: 'danger-critical' }
};

let articleSections = [];
let tocLinks = [];
let loading = false;
let scrollScheduled = false;

function storageUrl(path) {
    const normalized = String(path)
        .replace(/^\/+/, '')
        .replace(/^storage\//, '');

    return '/storage/' + normalized.split('/').map(encodeURIComponent).join('/');
}

function getDanger(level) {
    return Object.hasOwn(dangerLevels, level)
        ? dangerLevels[level]
        : { label: t("غير محددة", "Not specified"), className: 'danger-unknown' };
}

function setText(id, value) {
    $(id).textContent = value ?? '';
}

function createElement(tag, className, text) {
    const element = document.createElement(tag);
    if (className) element.className = className;
    if (text !== undefined) element.textContent = text;
    return element;
}

// Species Information
function renderSpecies(species) {
    const category = categoryLabel(species.category);
    const danger = getDanger(species.danger_level);

    document.title = `${species.name} | WildGuard`;

    setText('breadcrumb-species', species.name);
    setText('species-name', species.name);
    setText('scientific-name', species.scientific_name);
    setText('species-category', category);
    const crumb = $('breadcrumb-category');
    if (species.category?.id) {
        crumb.textContent = category;
        crumb.href = '/encyclopedia?category_id=' + encodeURIComponent(species.category.id);
        crumb.hidden = false;
    }
    setText('info-category', category);
    setText('info-danger', danger.label);

    $('info-danger').className =
        `article-danger-label mt-1 ${danger.className}`;

    const image = $('species-image');
    image.hidden = true;

    if (species.image) {
        image.alt = species.name;
        image.src = storageUrl(species.image);
        image.hidden = false;
    }
}

$('species-image').addEventListener('error', event => {
    event.target.hidden = true;
});

// Reading Time
function calculateReadingTime(article, sections) {
    const content = [
        article?.title,
        article?.description,
        ...sections.map(section => `${section.title || ''} ${section.content || ''}`)
    ].filter(Boolean).join(' ');

    if (!content.trim()) return t("غير متاحة", "Unavailable");

    const words = content.trim().split(/\s+/u).length;
    const minutes = Math.max(1, Math.ceil(words / 180));

    return `${minutes.toLocaleString(english ? 'en-JO' : 'ar-JO')} ${t('دقيقة', 'min')}`;
}

// Table of Contents
function addTocLink(id, title) {
    const link = createElement('a', '', title);
    link.dir = 'auto';

    link.href = `#${id}`;
    $('article-toc').appendChild(link);
}

// Scientific Article
function renderArticle(article) {
    const sectionsContainer = $('article-sections');
    const toc = $('article-toc');

    sectionsContainer.replaceChildren();
    toc.replaceChildren();

    const sections = Array.isArray(article?.sections)
        ? [...article.sections].sort((a, b) =>
            (Number(a.sort_order) || 0) - (Number(b.sort_order) || 0)
            || (Number(a.id) || 0) - (Number(b.id) || 0)
        )
        : [];

    const hasArticle = Boolean(article);
    const hasDescription = Boolean(article?.description?.trim());

    setText('article-title', article?.title || t("معلومات الكائن", "Species information"));
    setText('article-description', article?.description);
    setText('reading-time', calculateReadingTime(article, sections));

    setText('specimen-intro', article?.description);
    $('article-introduction').hidden = !hasDescription;
    $('article-unavailable').hidden = hasArticle;

    if (hasDescription) {
        addTocLink('article-introduction', t("نبذة عن الكائن", "Species overview"));
    }

    const fragment = document.createDocumentFragment();

    sections.forEach((section, index) => {
        const id = `article-section-${index + 1}`;
        const title = section.title || `${t('القسم', 'Section')} ${index + 1}`;

        const wrapper = createElement('section', 'article-section');
        wrapper.id = id;

        const body = createElement('p', 'article-text');
        body.dir = 'auto';
        const content = section.content || '';
        if (/المراجع|المصادر|references/i.test(title)) {
            wrapper.classList.add('reference-section');
            let end = 0;
            for (const match of content.matchAll(/https?:\/\/[^\s<>"']+/gu)) {
                body.append(content.slice(end, match.index));
                const address = match[0].replace(/[.,،؛]+$/u, '');
                const link = createElement('a', 'source-link', address);
                link.href = address;
                link.dir = 'ltr';
                body.append(link, match[0].slice(address.length));
                end = match.index + match[0].length;
            }
            body.append(content.slice(end));
        } else {
            body.textContent = content;
        }
        const heading = createElement('h3', '', title);
        heading.dir = 'auto';
        wrapper.append(heading, body);

        fragment.appendChild(wrapper);
        addTocLink(id, title);
    });

    sectionsContainer.appendChild(fragment);

    $('article-toc-details').hidden = toc.children.length === 0;

    articleSections = [...document.querySelectorAll('.article-section:not([hidden])')];
    tocLinks = [...toc.querySelectorAll('a')];

    if (tocLinks.length) {
        tocLinks[0].classList.add('is-active');
        tocLinks[0].setAttribute('aria-current', 'location');
    }
}

// Reading Progress & Active Section
function updateReadingPosition() {
    scrollScheduled = false;

    if ($('article-content').hidden) return;

    const article = $('scientific-article');
    const rect = article.getBoundingClientRect();
    const headerOffset = document.getElementById('site-header').offsetHeight;

    const distance = Math.max(1, rect.height - window.innerHeight + headerOffset);
    const progress = Math.max(0, Math.min(1, (headerOffset - rect.top) / distance));

    $('reading-progress').style.top = headerOffset + 'px';
    $('reading-progress').style.transform = `scaleX(${progress})`;

    let activeIndex = 0;

    for (let i = 0; i < articleSections.length; i++) {
        if (articleSections[i].getBoundingClientRect().top <= headerOffset + 40) {
            activeIndex = i;
        } else {
            break;
        }
    }

    tocLinks.forEach((link, index) => {
        const active = index === activeIndex;
        link.classList.toggle('is-active', active);

        if (active) {
            link.setAttribute('aria-current', 'location');
        } else {
            link.removeAttribute('aria-current');
        }
    });
}

function scheduleReadingUpdate() {
    if (scrollScheduled) return;

    scrollScheduled = true;
    requestAnimationFrame(updateReadingPosition);
}

window.addEventListener('scroll', scheduleReadingUpdate, { passive: true });
window.addEventListener('resize', scheduleReadingUpdate);

// Related Species
function createRelatedCard(item) {
    const species = item.species || item;
    if (!species.slug || !species.name) return null;

    const danger = getDanger(species.danger_level);
    const detailsUrl = `/encyclopedia/${encodeURIComponent(species.slug)}`;

    const card = createElement('article', 'species-card');
    const imageWrapper = createElement('a', 'species-image');
    imageWrapper.href = detailsUrl;
    imageWrapper.setAttribute('aria-label', species.name);

    const placeholder = createElement('span', 'species-placeholder', t("لا توجد صورة", "No image available"));

    if (species.image) {
        const image = document.createElement('img');

        image.alt = species.name;
        image.loading = 'lazy';
        image.decoding = 'async';

        placeholder.hidden = true;

        image.addEventListener('error', () => {
            image.hidden = true;
            placeholder.hidden = false;
        });

        image.src = storageUrl(species.image);
        imageWrapper.appendChild(image);
    }

    imageWrapper.append(
        placeholder,
        createElement('span', `species-danger ${danger.className}`, danger.label)
    );

    const body = createElement('div', 'species-body');

    const category = createElement(
        'span',
        'species-category',
        categoryLabel(species.category)
    );

    const name = createElement('h3', 'mt-3 text-xl', species.name);

    const scientificName = createElement(
        'p',
        'species-scientific-name',
        species.scientific_name || ''
    );

    scientificName.dir = 'ltr';

    const footer = createElement('div', 'species-card-footer');
    const link = createElement('a', 'species-details-link', t("عرض التفاصيل والمقال ←", "View details and article →"));

    link.href = detailsUrl;
    footer.appendChild(link);

    body.append(
        category,
        name,
        scientificName,
        createElement('div', 'mt-6'),
        footer
    );

    card.append(imageWrapper, body);

    return card;
}

async function loadRelated() {
    try {
        const response = await api.get(`/species-articles/${slug}/related`, {
            params: { limit: 3 }
        });

        const data = response.data.data;
        const items = Array.isArray(data) ? data : data?.data;

        if (!Array.isArray(items) || !items.length) return;

        const cards = items
            .map(createRelatedCard)
            .filter(Boolean);

        if (!cards.length) return;

        $('related-grid').replaceChildren(...cards);
        $('related-section').hidden = false;
    } catch {
        // Related species must not block the main article.
        $('related-section').hidden = true;
    }
}

// API
async function fetchArticle() {
    let article = null;
    let species = null;

    try {
        const response = await api.get(`/species-articles/${slug}`);
        const data = response.data.data;

        if (!data) throw new Error('Invalid article response');

        article = data.article || data;
        species = data.species || article.species || null;

    } catch (error) {
        if (error.response?.status !== 404) throw error;
    }

    if (!species?.name || !species?.category?.name ||
        !Object.hasOwn(species, 'danger_level') ||
        !Object.hasOwn(species, 'image') ||
        !Object.hasOwn(species, 'scientific_name')) {

        const response = await api.get(`/species/${slug}`);
        const data = response.data.data;

        species = data.species || data;
    }

    if (!species?.name) throw new Error('Invalid species response');

    return { species, article };
}

function showError(error) {
    const notFound = error.response?.status === 404;

    setText('article-error-title', notFound ? t("الكائن غير موجود", "Species not found") : t("تعذر تحميل المقال", "Unable to load article"));

    setText('article-error-message', notFound
        ? t("هذا الكائن غير متاح حاليًا في الموسوعة.", "This species is currently unavailable in the encyclopedia.")
        : t("تحقق من الاتصال بالإنترنت وحاول مرة أخرى.", "Check your connection and try again."));

    $('retry-article').hidden = notFound;
    $('article-error').hidden = false;
}

async function loadArticle() {
    if (loading) return;

    loading = true;

    $('article-loading').hidden = false;
    $('article-error').hidden = true;
    $('article-content').hidden = true;

    try {
        const { species, article } = await fetchArticle();

        renderSpecies(species);
        renderArticle(article);

        $('article-content').hidden = false;
        $('article-loading').hidden = true;

        scheduleReadingUpdate();

        loadRelated();

    } catch (error) {
        showError(error);
    } finally {
        loading = false;
        $('article-loading').hidden = true;
    }
}

// Share, Copy & Print
async function copyArticleLink() {
    try {
        const url = new URL(window.location.href);
        url.hash = '';

        await navigator.clipboard.writeText(url.href);
        setText('article-action-result', t("تم نسخ رابط المقال.", "Article link copied."));

    } catch {
        setText('article-action-result', t("تعذر النسخ، يمكنك نسخ الرابط من المتصفح.", "Unable to copy. You can copy the address from your browser."));
    }
}

$('copy-article-link').addEventListener('click', copyArticleLink);

$('share-article').addEventListener('click', async () => {
    if (!navigator.share) {
        return copyArticleLink();
    }

    try {
        const url = new URL(window.location.href);
        url.hash = '';

        await navigator.share({
            title: document.title,
            url: url.href
        });
    } catch (error) {
        if (error.name !== 'AbortError') {
            copyArticleLink();
        }
    }
});

$('print-article').addEventListener('click', () => window.print());
$('retry-article').addEventListener('click', loadArticle);

// Initialize
$('article-toc-details').open = window.matchMedia('(min-width: 1024px)').matches;

loadArticle();
