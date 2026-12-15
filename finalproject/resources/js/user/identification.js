import api from './api';
import {
    createIcons, ScanLine, ImagePlus, Upload, Camera, X, Sparkles, Focus, Sun,
    ShieldCheck, LockKeyhole, RefreshCw, BookOpen, ShieldAlert, MapPin, ChevronDown, CircleCheck
} from 'lucide';

createIcons({ icons: {
    ScanLine, ImagePlus, Upload, Camera, X, Sparkles, Focus, Sun, ShieldCheck,
    LockKeyhole, RefreshCw, BookOpen, ShieldAlert, MapPin, ChevronDown, CircleCheck
} });

const english = document.documentElement.lang === 'en';
const t = (ar, en) => english ? en : ar;
const $ = id => document.getElementById(id);

const MAX_SIZE = 5 * 1024 * 1024;
const MAX_INPUT_SIZE = 20 * 1024 * 1024;
const MAX_DIMENSION = 2048;

const allowedTypes = [
    'image/jpeg',
    'image/png',
    'image/webp'
];

const rankLabels = {
    species: t('النوع', 'Species'),
    genus: t('الجنس', 'Genus'),
    family: t('الفصيلة', 'Family'),
    order: t('الرتبة', 'Order'),
    class: t('الطائفة', 'Class'),
    phylum: t('الشعبة', 'Phylum')
};

const verificationLabels = {
    verified: t('طابق GBIF الاسم العلمي فقط. لا تؤكد المطابقة هوية الكائن في الصورة.', 'GBIF matched the scientific name. The animal’s identity remains uncertain.'),
    approximate: t('المطابقة التصنيفية تقريبية وتحتاج إلى مراجعة.', 'The approximate taxonomic match needs review.'),
    not_found: t('لم يُعثر على مطابقة للاسم العلمي.', 'No scientific name match was found.'),
    unavailable: t('خدمة التحقق العلمي غير متاحة حاليًا.', 'Name verification is temporarily unavailable.'),
    skipped: t('لا يوجد اسم علمي للتحقق منه.', 'No scientific name was available to check.')
};

const risks = {
    low: t('خطورة منخفضة', 'Low risk'),
    medium: t('خطورة متوسطة', 'Medium risk'),
    high: t('خطورة عالية', 'High risk'),
    critical: t('خطورة حرجة', 'Critical risk')
};

let selectedImage = null;
let previewUrl = null;
let loading = false;
let processing = false;

const isLoggedIn = () =>
    Boolean(sessionStorage.getItem('user_token'));

function setText(id, value) {
    $(id).textContent = value ?? '';
}

function createElement(tag, className = '', text = '') {
    const element = document.createElement(tag);
    element.className = className;
    element.textContent = text;
    return element;
}

function showError(message) {
    setText('identify-error', message);
    $('identify-error').hidden = false;
}

function clearError() {
    $('identify-error').hidden = true;
}

function updateControls() {
    const busy = loading || processing;

    $('change-image').disabled = busy;
    $('browse-image').disabled = busy;
    $('capture-image').disabled = busy;
    $('remove-image').disabled = busy;
    $('analyze-button').disabled =
        busy || !selectedImage || !isLoggedIn();

    $('identify-guest').hidden = isLoggedIn();
}

// Only show messages authored for this form.
class ImageValidationError extends Error {}
async function compressImage(file) {
    const url = URL.createObjectURL(file);

    try {
        const image = new Image();
        image.src = url;

        try {
            await image.decode();
        } catch {
            throw new ImageValidationError(t('ملف الصورة تالف أو غير قابل للقراءة.', 'This image is damaged or unreadable.'));
        }

        if (image.width < 150 || image.height < 150) {
            throw new ImageValidationError(t('يجب ألا يقل كل بُعد عن 150 بكسل.', 'Each side must be at least 150 pixels.'));
        }

        if (image.width * image.height > 40000000) {
            throw new ImageValidationError(t('أبعاد الصورة كبيرة جدًا.', 'The photo exceeds 40 megapixels.'));
        }

        const scale = Math.min(
            1,
            MAX_DIMENSION / Math.max(image.width, image.height)
        );

        const canvas = document.createElement('canvas');
        canvas.width = Math.round(image.width * scale);
        canvas.height = Math.round(image.height * scale);

        if (canvas.width < 150 || canvas.height < 150) {
            throw new ImageValidationError(t('نسبة أبعاد الصورة غير مناسبة للتحليل.', 'This aspect ratio is too narrow for analysis.'));
        }

        const context = canvas.getContext('2d');

        if (!context) {
            throw new ImageValidationError(t('تعذر معالجة الصورة.', 'Could not process this image.'));
        }

        context.fillStyle = '#ffffff';
        context.fillRect(0, 0, canvas.width, canvas.height);

        context.drawImage(
            image,
            0,
            0,
            canvas.width,
            canvas.height
        );

        const blob = await new Promise(resolve =>
            canvas.toBlob(resolve, 'image/jpeg', 0.9)
        );

        canvas.width = 0;
        canvas.height = 0;

        if (!blob || blob.size > MAX_SIZE) {
            throw new ImageValidationError(t('تعذر ضغط الصورة إلى الحجم المطلوب.', 'Could not compress this photo to 5 MB.'));
        }

        return new File([blob], 'wildguard-image.jpg', {
            type: 'image/jpeg'
        });

    } finally {
        URL.revokeObjectURL(url);
    }
}

async function selectImage(file) {
    if (loading || processing) return;
    if (!file) {
        showError(t('يرجى اختيار صورة.', 'Choose an image first.'));
        return;
    }

    clearError();

    if (!allowedTypes.includes(file.type)) {
        showError(t('يرجى اختيار صورة بصيغة JPG أو PNG أو WEBP.', 'Choose a JPG, PNG or WebP image.'));
        return;
    }

    if (file.size > MAX_INPUT_SIZE) {
        showError(t('يجب ألا يتجاوز حجم الصورة الأصلية 20 ميجابايت.', 'Choose a file of 20 MB or less.'));
        return;
    }

    processing = true;
    updateControls();

    try {
        const compressed = await compressImage(file);

        if (previewUrl) {
            URL.revokeObjectURL(previewUrl);
        }

        selectedImage = compressed;
        previewUrl = URL.createObjectURL(compressed);

        setText('image-name', file.name);
        document.querySelector('#analyze-button span').textContent = t('تحليل الصورة', 'Analyze Image');
        $('image-preview').src = previewUrl;
        $('preview-wrapper').hidden = false;
        $('drop-zone').hidden = true;
        $('identify-result').hidden = true;
        $('preview-wrapper').focus({ preventScroll: true });
        $('preview-wrapper').scrollIntoView({ block: 'nearest' });

        setText(
            'image-size',
            `${(compressed.size / 1024 / 1024).toFixed(2)} MB`
        );

    } catch (error) {
        showError(error instanceof ImageValidationError ? error.message : t('تعذر قراءة الصورة.', 'Could not read this photo.'));
    } finally {
        processing = false;
        updateControls();
    }
}

function resetImage() {
    if (loading || processing) return;

    $('id-entry').hidden = false;
    $('image-preview').removeAttribute('src');
    $('result-image').removeAttribute('src');

    if (previewUrl) {
        URL.revokeObjectURL(previewUrl);
    }

    selectedImage = null;
    previewUrl = null;

    $('image-input').value = '';
    $('camera-input').value = '';
    $('preview-wrapper').hidden = true;
    $('drop-zone').hidden = false;
    $('identify-result').hidden = true;

    clearError();
    updateControls();
}

$('browse-image').addEventListener('click', () =>
    $('image-input').click()
);

$('capture-image').addEventListener('click', () =>
    $('camera-input').click()
);

['image-input', 'camera-input'].forEach(id => {
    $(id).addEventListener('change', event => {
        selectImage(event.target.files[0]);
        event.target.value = '';
    });
});

$('change-image').addEventListener('click', () => $('image-input').click());
$('remove-image').addEventListener('click', () => {
    resetImage();
    $('browse-image').focus();
});

// Drag & Drop
const dropZone = $('drop-zone');

['dragenter', 'dragover'].forEach(eventName => {
    dropZone.addEventListener(eventName, event => {
        event.preventDefault();
        dropZone.classList.add('is-dragging');
    });
});

dropZone.addEventListener('dragleave', event => {
    if (!dropZone.contains(event.relatedTarget)) {
        dropZone.classList.remove('is-dragging');
    }
});

dropZone.addEventListener('drop', event => {
    event.preventDefault();
    dropZone.classList.remove('is-dragging');
    selectImage(event.dataTransfer.files[0]);
});

// Result Rendering
function renderTextField(id, value) {
    const element = $(id);
    const available = typeof value === 'string' && value.trim();

    element.textContent = available ? value : '';

    element.closest('[data-information-card]').hidden = !available;
}

function renderList(id, items = []) {
    const values = Array.isArray(items)
        ? items.filter(item => typeof item === 'string' && item.trim())
        : [];

    $(id).replaceChildren(
        ...values.map(item => createElement('li', '', item))
    );

    $(id).closest('[data-information-card]').hidden = values.length === 0;
}

function renderAlternatives(items = []) {
    const alternatives = Array.isArray(items) ? items : [];

    const cards = alternatives.filter(item => item && (item.common_name || item.scientific_name)).map(item => {
        const card = createElement('div', 'alternative-item');

        const name = createElement(
            'h4',
            'font-semibold',
            item.common_name || item.scientific_name || t('احتمال آخر', 'Another possibility')
        );

        const scientificName = createElement(
            'p',
            'mt-1 text-sm italic text-muted',
            item.scientific_name || ''
        );

        scientificName.dir = 'ltr';

        const reason = createElement(
            'p',
            'mt-3 text-sm leading-loose text-muted',
            item.reason || ''
        );

        card.append(name, scientificName, reason);

        return card;
    });

    $('alternatives-list').replaceChildren(...cards);
    $('result-alternatives').hidden = cards.length === 0;
}

function safeUrl(value, localOnly = false) {
    if (typeof value !== 'string' || !value.trim()) return null;
    try {
        const url = new URL(value, window.location.origin);

        if (!['http:', 'https:'].includes(url.protocol)) {
            return null;
        }

        if (localOnly && url.origin !== window.location.origin) {
            return null;
        }

        if (url.origin !== window.location.origin &&
            url.protocol !== 'https:') {
            return null;
        }

        return url.href;

    } catch {
        return null;
    }
}

function renderSources(sources = []) {
    const links = [];
    const seen = new Set();

    for (const source of sources) {
        const url = safeUrl(source?.url);

        if (!url || seen.has(url)) continue;

        seen.add(url);

        const link = createElement(
            'a',
            'source-link',
            source.name || t('عرض المصدر', 'View source')
        );

        link.href = url;
        link.target = '_blank';
        link.rel = 'noopener noreferrer';

        links.push(link);
    }

    $('sources-list').replaceChildren(...links);
    $('result-sources').hidden = links.length === 0;
}

// Grounding
function renderResearch(research) {
    $('result-research').hidden = true;

    if (!research || research.status === 'skipped') return [];

    $('result-research').hidden = false;

    if (research.status !== 'grounded') {
        setText(
            'research-status',
            t('لم تتوفر معلومات خارجية مدعومة بالمصادر حاليًا.', 'No external sources are available.')
        );

        return [];
    }

    // Keep grounded content disabled until its required
    // citation and search suggestion rendering is implemented.
    setText(
        'research-status',
        t('عرض نتائج البحث الخارجي غير متاح حاليًا.', 'External search results are currently unavailable.')
    );

    return [];
}

function renderResult(data) {
    const identification = data.identification || {};
    const verification = data.verification || {};
    const localSpecies = data.status === 'identified' ? data.local_species : null;
    const status = data.status;

    const hasIdentification = ['identified', 'uncertain'].includes(status);

    let statusText;
    let statusClass;
    let name;

    if (status === 'no_animal') {
        statusText = t('لم يتم العثور على كائن', 'No animal detected');
        statusClass = 'result-status-uncertain';
        name = t('لا يظهر حيوان في الصورة', 'Try an existing photo with a visible animal.');

    } else if (status === 'invalid_image') {
        statusText = t('الصورة غير مناسبة للتحليل', 'Unsuitable image');
        statusClass = 'result-status-uncertain';
        name = t('تعذر تحليل الصورة بوضوح', 'Choose a clearer existing photo.');

    } else if (status === 'uncertain') {
        statusText = t('التعرف غير مؤكد', 'Uncertain identification');
        statusClass = 'result-status-uncertain';
        name = identification.common_name || t('كائن غير محدد', 'Unknown animal');

    } else if (localSpecies) {
        statusText = t('تطابق محتمل مع كائن في الموسوعة', 'Possible encyclopedia match');
        statusClass = 'result-status-local';
        name = localSpecies.name;

    } else {
        statusText = t('تعرف محتمل خارج الموسوعة', 'Possible match outside the encyclopedia');
        statusClass = 'result-status-external';
        name = identification.common_name || t('كائن محتمل', 'Possible animal');
    }

    $('possible-label').hidden = !hasIdentification;
    const risk = localSpecies?.danger_level;
    $('risk').removeAttribute('class');
    if (Object.hasOwn(risks, risk)) {
        $('risk').classList.add('danger-' + risk);
        setText('risk-label', t('تصنيف الموسوعة للنوع المحتمل — ', 'Encyclopedia risk for the possible match — ') + risks[risk]);
    } else {
        setText('risk-label', t('مستوى الخطورة غير معروف. حافظ على مسافة آمنة.', 'Risk is unknown. Keep a safe distance.'));
    }

    $('result-status').className = `result-status ${statusClass}`;
    $('result-image').src = previewUrl;

    setText('result-status', statusText);
    setText('result-name', name);

    setText(
        'result-scientific-name',
        hasIdentification ? identification.scientific_name : ''
    );

    const category = localSpecies?.category?.name || identification.category;
    const rank = Object.hasOwn(rankLabels, identification.taxonomic_rank) ? rankLabels[identification.taxonomic_rank] : null;
    setText('result-category', hasIdentification && category ? t('الفئة — ', 'Category — ') + category : '');
    setText('result-rank', hasIdentification && rank ? t('المرتبة التصنيفية — ', 'Taxonomic rank — ') + rank : '');
    setText('result-verification-text', hasIdentification ? verificationLabels[verification.status] : '');
    setText('result-uncertainty', identification.uncertainty);
    $('result-uncertainty').hidden = !identification.uncertainty;

    setText('result-disclaimer', data.disclaimer);

    const articleLink = $('local-article-link');
    const articleUrl = safeUrl(localSpecies?.details_url, true);
    const showArticle = localSpecies?.has_article === true && localSpecies.slug && articleUrl &&
        new URL(articleUrl).pathname === '/encyclopedia/' + encodeURIComponent(localSpecies.slug);
    articleLink.hidden = !showArticle;
    articleLink.removeAttribute('href');
    if (showArticle) {
        articleLink.href = articleUrl;
        articleLink.textContent = t('عرض المقال العلمي الكامل', 'View Scientific Article');
    }

    renderTextField('result-description', identification.description);
    renderTextField('result-habitat', identification.habitat);
    renderTextField('result-behavior', identification.behavior);
    renderList('result-characteristics', identification.physical_characteristics);

    const visibleCards = document.querySelectorAll(
        '[data-information-card]:not([hidden])'
    );

    $('result-information').hidden =
        !hasIdentification || visibleCards.length === 0;

    renderAlternatives(
        hasIdentification ? identification.alternatives : []
    );

    const researchSources = renderResearch(
        hasIdentification ? data.external_research : null
    );

    renderSources([
        ...(Array.isArray(data.sources) ? data.sources : []),
        ...researchSources
    ]);

    $('id-entry').hidden = true;
    $('identify-result').hidden = false;
    $('result-heading').focus({ preventScroll: true });

    $('identify-result').scrollIntoView({
        behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches
            ? 'instant' : 'smooth'
    });
}

// API Request
$('identify-form').addEventListener('submit', async event => {
    event.preventDefault();

    if (loading || processing) return;
    if (!selectedImage) {
        showError(t('يرجى اختيار صورة.', 'Choose an image first.'));
        return;
    }

    if (!isLoggedIn()) {
        showError(t('يرجى تسجيل الدخول أولًا.', 'Sign in first.'));
        return;
    }

    clearError();

    loading = true;
    updateControls();

    $('identify-result').hidden = true;
    $('preview-actions').hidden = true;
    $('scan-overlay').hidden = false;
    $('identify-loading').hidden = false;
    $('preview-wrapper').setAttribute('aria-busy', 'true');

    const formData = new FormData();
    formData.append('image', selectedImage);

    try {
        const response = await api.post('/identify', formData, {
            timeout: 90000
        });

        if (!response.data.success || !response.data.data?.identification ||
            typeof response.data.data.identification !== 'object' ||
            !['identified', 'uncertain', 'no_animal', 'invalid_image'].includes(response.data.data.status)) {
            throw new Error('Invalid response');
        }

        renderResult(response.data.data);

    } catch (error) {
        const status = error.response?.status;

        document.querySelector('#analyze-button span').textContent = t('إعادة التحليل', 'Retry Analysis');
        if (error.code === 'ERR_NETWORK') {
            showError(t('تعذر الاتصال بالخدمة. تحقق من اتصالك وأعد المحاولة.', 'Check your connection and retry.'));
        } else if (status === 422) {
            showError(
                t('الصورة المرفقة غير صالحة.', 'Invalid image. Check the format and dimensions.')
            );
        } else if (status === 429) {
            showError(t('لقد تجاوزت الحد المسموح للتحليل، حاول لاحقًا.', 'Analysis limit reached. Try again later.'));
        } else if (status === 401) {
            showError(t('يرجى تسجيل الدخول مجددًا.', 'Sign in again.'));
        } else if (status === 413) {
            showError(t('حجم الصورة أكبر من الحد المسموح.', 'The upload exceeds the size limit.'));
        } else if (error.code === 'ECONNABORTED') {
            showError(t('استغرقت عملية التحليل وقتًا طويلًا. تحقق من الاتصال.', 'Analysis timed out. Check your connection and retry.'));
        } else {
            showError(t('تعذر تحليل الصورة حاليًا، يرجى المحاولة مرة أخرى.', 'Analysis is unavailable. Please try again later.'));
        }

    } finally {
        loading = false;

        $('preview-actions').hidden = false;
        $('scan-overlay').hidden = true;
        $('identify-loading').hidden = true;
        $('preview-wrapper').setAttribute('aria-busy', 'false');

        updateControls();
    }
});

$('analyze-again').addEventListener('click', () => {
    resetImage();

    $('browse-image').focus({ preventScroll: true });
    $('identify-form').scrollIntoView({
        behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches
            ? 'instant' : 'smooth'
    });
});

updateControls();


document.querySelector('a[href="#studio"]').addEventListener('click', event => {
    event.preventDefault();
    $('studio').focus({ preventScroll: true });
    $('studio').scrollIntoView({
        behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'instant' : 'smooth'
    });
});

for (const button of document.querySelectorAll('.id-question button')) {
    button.addEventListener('click', () => {
        const expanded = button.getAttribute('aria-expanded') === 'true';
        button.setAttribute('aria-expanded', String(!expanded));
        $(button.getAttribute('aria-controls')).inert = expanded;
    });
}

if ('IntersectionObserver' in window) {
    const observer = new IntersectionObserver(entries => {
        for (const entry of entries) {
            if (!entry.isIntersecting) continue;
            entry.target.classList.add('id-visible');
            observer.unobserve(entry.target);
        }
    });
    document.querySelectorAll('.id-section').forEach(section => observer.observe(section));
}

// The general encyclopedia link remains usable when the category list is unavailable.
async function linkCategories() {
    try {
        const { data } = await api.get('/species-categories', { params: { per_page: 100 } });
        for (const link of document.querySelectorAll('.id-wildlife')) {
            const category = data.data.data.find(item => item.slug === link.dataset.category);
            if (category) link.search = new URLSearchParams({ category_id: category.id });
        }
    } catch {
        // Keep the shared destination.
    }
}

linkCategories();
