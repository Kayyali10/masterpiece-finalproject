
import api from './api';
import {
    createIcons, ScanLine, ImagePlus, Upload, Camera, X,
    Sparkles, Focus, Sun, ShieldCheck, LockKeyhole,
    RefreshCw, Database, BookOpen, Trees, Activity,
    Globe, ShieldAlert, Link
} from 'lucide';

createIcons({
    icons: {
        ScanLine, ImagePlus, Upload, Camera, X,
        Sparkles, Focus, Sun, ShieldCheck, LockKeyhole,
        RefreshCw, Database, BookOpen, Trees, Activity,
        Globe, ShieldAlert, Link
    }
});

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
    species: 'النوع',
    genus: 'الجنس',
    family: 'الفصيلة',
    order: 'الرتبة',
    class: 'الطائفة',
    phylum: 'الشعبة'
};

const verificationLabels = {
    verified: 'تمت مطابقة الاسم العلمي عبر GBIF، وليس تأكيد هوية الكائن في الصورة.',
    approximate: 'تم العثور على مطابقة تصنيفية تقريبية تحتاج إلى مراجعة.',
    not_found: 'لم يتم العثور على مطابقة للاسم العلمي.',
    unavailable: 'خدمة التحقق العلمي غير متاحة حاليًا.',
    skipped: 'لا يوجد اسم علمي للتحقق منه.'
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

    $('browse-image').disabled = busy;
    $('capture-image').disabled = busy;
    $('remove-image').disabled = busy;
    $('analyze-button').disabled =
        busy || !selectedImage || !isLoggedIn();

    $('identify-guest').hidden = isLoggedIn();
}

// Image Processing
async function compressImage(file) {
    const url = URL.createObjectURL(file);

    try {
        const image = new Image();
        image.src = url;

        await image.decode();

        if (image.width < 150 || image.height < 150) {
            throw new Error('أبعاد الصورة صغيرة جدًا.');
        }

        if (image.width * image.height > 40000000) {
            throw new Error('أبعاد الصورة كبيرة جدًا.');
        }

        const scale = Math.min(
            1,
            MAX_DIMENSION / Math.max(image.width, image.height)
        );

        const canvas = document.createElement('canvas');
        canvas.width = Math.round(image.width * scale);
        canvas.height = Math.round(image.height * scale);

        if (canvas.width < 150 || canvas.height < 150) {
            throw new Error('نسبة أبعاد الصورة غير مناسبة للتحليل.');
        }

        const context = canvas.getContext('2d');

        if (!context) {
            throw new Error('تعذر معالجة الصورة.');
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
            throw new Error('تعذر ضغط الصورة إلى الحجم المطلوب.');
        }

        return new File([blob], 'wildguard-image.jpg', {
            type: 'image/jpeg'
        });

    } finally {
        URL.revokeObjectURL(url);
    }
}

async function selectImage(file) {
    if (!file || loading || processing) return;

    clearError();

    if (!allowedTypes.includes(file.type)) {
        showError('يرجى اختيار صورة بصيغة JPG أو PNG أو WEBP.');
        return;
    }

    if (file.size > MAX_INPUT_SIZE) {
        showError('يجب ألا يتجاوز حجم الصورة الأصلية 20 ميجابايت.');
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

        $('image-preview').src = previewUrl;
        $('preview-wrapper').hidden = false;
        $('drop-zone').hidden = true;
        $('identify-result').hidden = true;

        setText(
            'image-size',
            `${(compressed.size / 1024 / 1024).toFixed(2)} MB`
        );

    } catch (error) {
        showError(error.message || 'تعذر قراءة الصورة.');
    } finally {
        processing = false;
        updateControls();
    }
}

function resetImage() {
    if (loading || processing) return;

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

$('remove-image').addEventListener('click', resetImage);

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

    const cards = alternatives.map(item => {
        const card = createElement('div', 'alternative-item');

        const name = createElement(
            'h4',
            'font-semibold',
            item.common_name || item.scientific_name || 'احتمال آخر'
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
        const url = safeUrl(source.url);

        if (!url || seen.has(url)) continue;

        seen.add(url);

        const link = createElement(
            'a',
            'source-link',
            source.name || 'عرض المصدر'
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
    $('research-summary').replaceChildren();
    $('research-entry-point').replaceChildren();
    $('research-entry-point').hidden = true;
    $('result-research').hidden = true;

    if (!research || research.status === 'skipped') return [];

    $('result-research').hidden = false;

    if (research.status !== 'grounded') {
        setText(
            'research-status',
            'لم تتوفر معلومات خارجية مدعومة بالمصادر حاليًا.'
        );

        return [];
    }

    // Keep grounded content disabled until its required
    // citation and search suggestion rendering is implemented.
    setText(
        'research-status',
        'عرض نتائج البحث الخارجي غير متاح حاليًا.'
    );

    return [];
}

function renderResult(data) {
    const identification = data.identification || {};
    const verification = data.verification || {};
    const localSpecies = data.local_species;
    const status = data.status;

    const hasIdentification = ['identified', 'uncertain'].includes(status);

    let statusText;
    let statusClass;
    let name;

    if (status === 'no_animal') {
        statusText = 'لم يتم العثور على كائن';
        statusClass = 'result-status-uncertain';
        name = 'لا يظهر حيوان في الصورة';

    } else if (status === 'invalid_image') {
        statusText = 'الصورة غير مناسبة للتحليل';
        statusClass = 'result-status-uncertain';
        name = 'تعذر تحليل الصورة بوضوح';

    } else if (status === 'uncertain') {
        statusText = 'التعرف غير مؤكد';
        statusClass = 'result-status-uncertain';
        name = identification.common_name || 'كائن غير محدد';

    } else if (localSpecies) {
        statusText = 'تطابق محتمل مع كائن في الموسوعة';
        statusClass = 'result-status-local';
        name = localSpecies.name;

    } else {
        statusText = 'تعرف محتمل خارج الموسوعة';
        statusClass = 'result-status-external';
        name = identification.common_name || 'كائن محتمل';
    }

    $('result-status').className = `result-status ${statusClass}`;
    $('result-image').src = previewUrl;

    setText('result-status', statusText);
    setText('result-name', name);

    setText(
        'result-scientific-name',
        hasIdentification ? identification.scientific_name : ''
    );

    setText(
        'result-category',
        hasIdentification
            ? localSpecies?.category?.name || identification.category || 'غير محدد'
            : 'غير محدد'
    );

    setText(
        'result-rank',
        hasIdentification
            ? rankLabels[identification.taxonomic_rank] || 'غير محدد'
            : 'غير محدد'
    );

    setText(
        'result-verification-text',
        verificationLabels[verification.status] ||
        'لم يتم التحقق من الاسم العلمي.'
    );

    setText('result-uncertainty', identification.uncertainty);
    $('result-uncertainty').hidden = !identification.uncertainty;

    setText('result-disclaimer', data.disclaimer);

    const articleLink = $('local-article-link');
    const articleUrl = localSpecies?.details_url
        ? safeUrl(localSpecies.details_url, true)
        : null;

    articleLink.hidden = !articleUrl;
    articleLink.removeAttribute('href');

    if (articleUrl) {
        articleLink.href = articleUrl;

        articleLink.lastChild.textContent = localSpecies.has_article
            ? ' قراءة المقال العلمي'
            : ' عرض معلومات الكائن';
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

    $('identify-result').hidden = false;

    $('identify-result').scrollIntoView({
        behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches
            ? 'instant' : 'smooth'
    });
}

// API Request
$('identify-form').addEventListener('submit', async event => {
    event.preventDefault();

    if (loading || processing || !selectedImage) return;

    if (!isLoggedIn()) {
        showError('يرجى تسجيل الدخول أولًا.');
        return;
    }

    clearError();

    loading = true;
    updateControls();

    $('identify-result').hidden = true;
    $('identify-loading').hidden = false;
    $('identify-form').setAttribute('aria-busy', 'true');

    const formData = new FormData();
    formData.append('image', selectedImage);

    try {
        const response = await api.post('/identify', formData, {
            timeout: 90000
        });

        if (!response.data.success || !response.data.data?.identification) {
            throw new Error('Invalid response');
        }

        renderResult(response.data.data);

    } catch (error) {
        const status = error.response?.status;

        if (status === 422) {
            showError(
                error.response.data.errors?.image?.[0] ||
                'الصورة المرفقة غير صالحة.'
            );
        } else if (status === 429) {
            showError('لقد تجاوزت الحد المسموح للتحليل، حاول لاحقًا.');
        } else if (status === 401) {
            showError('يرجى تسجيل الدخول مجددًا.');
        } else if (status === 413) {
            showError('حجم الصورة أكبر من الحد المسموح.');
        } else if (error.code === 'ECONNABORTED') {
            showError('استغرقت عملية التحليل وقتًا طويلًا. تحقق من الاتصال.');
        } else {
            showError('تعذر تحليل الصورة حاليًا، يرجى المحاولة مرة أخرى.');
        }

    } finally {
        loading = false;

        $('identify-loading').hidden = true;
        $('identify-form').setAttribute('aria-busy', 'false');

        updateControls();
    }
});

$('analyze-again').addEventListener('click', () => {
    resetImage();

    $('identify-form').scrollIntoView({
        behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches
            ? 'instant' : 'smooth'
    });
});

updateControls();
