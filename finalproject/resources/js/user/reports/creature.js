import { prepareSubmission } from './submission';

import api from '../api';

import {
    prepareReportImage,
    formatImageSize
} from './image';

import {
    createIcons,
    ArrowRight,
    ArrowLeft,
    Binoculars,
    LockKeyhole,
    ClipboardList,
    Camera,
    MapPin,
    ClipboardCheck,
    CircleHelp,
    ImagePlus,
    Upload,
    X,
    Sparkles,
    ScanLine,
    Check,
    LocateFixed,
    Trash2,
    Send,
    ShieldCheck,
    CheckCircle
} from 'lucide';

createIcons({
    icons: {
        ArrowRight,
        ArrowLeft,
        Binoculars,
        LockKeyhole,
        ClipboardList,
        Camera,
        MapPin,
        ClipboardCheck,
        CircleHelp,
        ImagePlus,
        Upload,
        X,
        Sparkles,
        ScanLine,
        Check,
        LocateFixed,
        Trash2,
        Send,
        ShieldCheck,
        CheckCircle
    }
});

const $ = id => document.getElementById(id);

const messages = JSON.parse($('sighting-messages').textContent);
const root = $('creature-report');
const form = $('creature-report-form');

const steps = [...root.querySelectorAll('[data-report-step]')];

const indicators = [
    ...root.querySelectorAll('[data-step-indicator]')
];

const creatureOptions = [
    ...root.querySelectorAll('[data-creature-type]')
];

const fieldsByStep = [
    ['creature_type', 'quantity'],
    ['image'],
    ['governorate', 'area', 'landmark', 'latitude', 'longitude'],
    ['observed_at', 'description']
];

let currentStep = 0;

let selectedImage = null;
let previewUrl = null;

let reportMap = null;
let mapLoading = false;

let processingImage = false;
let analyzing = false;
let submitting = false;
let locating = false;
let submitted = false;

let aiSuggestedName = null;

const isLoggedIn = () =>
    Boolean(sessionStorage.getItem('user_token'));

const isBusy = () =>
    processingImage || analyzing || submitting;

function getField(name) {
    return form.elements.namedItem(name);
}

function getValue(name) {
    return getField(name)?.value?.trim() || '';
}

function setText(id, value) {
    $(id).textContent = value ?? '';
}

// Keep a focused control clear of the shared fixed launcher without moving Raed.
root.addEventListener('focusin', ({ target }) => {
    if (!target.matches(':is(input, select, textarea, a, button):focus-visible')) return;

    const launcher = document.querySelector('.chatbot-launcher')?.getBoundingClientRect();
    const control = target.getBoundingClientRect();
    if (launcher?.width && control.left < launcher.right && control.bottom > launcher.top
        && control.top < launcher.bottom) {
        target.scrollIntoView({ block: 'center', behavior: 'instant' });
    }
});

function scrollToForm() {
    $('report-workspace').scrollIntoView({
        behavior: window.matchMedia(
            '(prefers-reduced-motion: reduce)'
        ).matches ? 'instant' : 'smooth',

        block: 'start'
    });
}

// Authentication

function initializeAuthentication() {
    const authenticated = isLoggedIn();

    $('report-guest').hidden = authenticated;
    $('report-workspace').hidden = !authenticated;

    return authenticated;
}

// Errors

function showError(message) {
    setText('report-error', message);

    $('report-error').hidden = false;
}

function clearError() {
    $('report-error').hidden = true;

    setText('report-error', '');
}

function showFieldError(name, message) {
    const error = root.querySelector(
        `[data-error-for="${name}"]`
    );

    if (error) {
        error.id = `sighting-error-${name}`;
        getField(name)?.setAttribute('aria-errormessage', error.id);
        error.textContent = message;
        error.hidden = false;
    }

    getField(name)?.setAttribute(
        'aria-invalid',
        'true'
    );
}

function clearFieldError(name) {
    const error = root.querySelector(
        `[data-error-for="${name}"]`
    );

    if (error) {
        error.hidden = true;
        error.textContent = '';
    }

    getField(name)?.removeAttribute('aria-invalid');
    getField(name)?.removeAttribute('aria-errormessage');
}

function clearStepErrors(step) {
    fieldsByStep[step].forEach(clearFieldError);
}

// Navigation & Controls

function updateControls() {
    const busy = isBusy();
    $('sighting-change').hidden = !selectedImage;
    $('sighting-change').disabled = busy;
    $('sighting-processing').hidden = !processingImage;
    $('sighting-loading').hidden = !mapLoading;
    $('report-image-preview').classList.toggle('is-scanning', analyzing);
    $('report-ai-button').setAttribute('aria-busy', String(analyzing));

    $('report-prev').disabled =
        busy || currentStep === 0;

    $('report-next').disabled = busy;

    $('report-next').hidden =
        currentStep === steps.length - 1;

    $('report-submit').hidden =
        currentStep !== steps.length - 1;

    $('report-submit').disabled =
        busy ||
        submitted ||
        !$('report-confirmation').checked;

    $('report-browse-image').disabled = busy;
    $('report-capture-image').disabled = busy;
    $('report-remove-image').disabled = busy;

    $('report-ai-button').disabled =
        busy || !selectedImage;

    $('report-use-ai-result').disabled =
        busy || !aiSuggestedName;

    $('report-locate').disabled =
        busy || locating || mapLoading || !reportMap;

    $('report-clear-location').disabled =
        busy ||
        !reportMap ||
        (!locating && !reportMap.getLocation());
}

function showStep(index, scroll = true) {
    currentStep = Math.max(
        0,
        Math.min(index, steps.length - 1)
    );

    steps.forEach((step, i) => {
        step.hidden = i !== currentStep;
    });

    indicators.forEach((indicator, i) => {
        indicator.classList.toggle(
            'is-active',
            i === currentStep
        );

        indicator.classList.toggle(
            'is-completed',
            i < currentStep
        );

        if (i === currentStep) {
            indicator.setAttribute('aria-current', 'step');
        } else {
            indicator.removeAttribute('aria-current');
        }
    });

    setText(
        'report-step-counter',
        `${currentStep + 1} / ${steps.length}`
    );

    if (currentStep === 2) {
        initializeMap();
    }

    if (currentStep === 3) {
        updateReview();
    }

    updateControls();

    if (scroll) {
        steps[currentStep].querySelector('h2').focus({ preventScroll: true });
        scrollToForm();
    }
}

// Validation

function validateStep(step) {
    clearStepErrors(step);

    let valid = true;

    function invalid(field, message) {
        showFieldError(field, message);
        valid = false;
    }

    if (step === 0) {
        const type = getValue('creature_type');
        const quantity = getValue('quantity');

        if (!type) {
            invalid(
                'creature_type',
                messages.type
            );
        } else if (type.length > 150) {
            invalid(
                'creature_type',
                messages.typeLimit
            );
        }

        if (quantity !== '') {
            const number = Number(quantity);

            if (
                !Number.isInteger(number) ||
                number < 1 ||
                number > 10000
            ) {
                invalid(
                    'quantity',
                    messages.quantity
                );
            }
        }

        if ($('creature-quantity').validity.badInput) {
            invalid('quantity', messages.badNumber);
        }
    }

    if (step === 2) {
        const governorate = getValue('governorate');
        const area = getValue('area');
        const landmark = getValue('landmark');

        const latitude = getValue('latitude');
        const longitude = getValue('longitude');

        if (!governorate) {
            invalid('governorate', messages.region);
        }

        if (!area || area.length > 150) {
            invalid('area', messages.area);
        }

        if (landmark.length > 255) {
            invalid(
                'landmark',
                messages.landmark
            );
        }

        if (Boolean(latitude) !== Boolean(longitude)) {
            invalid(
                'latitude',
                messages.pair
            );
        }

        if (latitude && (
            !Number.isFinite(Number(latitude)) ||
            Math.abs(Number(latitude)) > 90
        )) {
            invalid('latitude', messages.latitude);
        }

        if (longitude && (
            !Number.isFinite(Number(longitude)) ||
            Math.abs(Number(longitude)) > 180
        )) {
            invalid('longitude', messages.longitude);
        }
    }

    if (step === 3) {
        const observedAt = getValue('observed_at');
        const description = getValue('description');

        if (observedAt) {
            const date = new Date(observedAt);

            if (
                Number.isNaN(date.getTime()) ||
                date.getTime() > Date.now()
            ) {
                invalid(
                    'observed_at',
                    messages.future
                );
            }
        }

        if (!description) {
            invalid(
                'description',
                messages.description
            );
        } else if (description.length > 10000) {
            invalid(
                'description',
                messages.descriptionLimit
            );
        }
    }

    return valid;
}

function validateAllSteps() {
    for (let i = 0; i < steps.length; i++) {
        if (!validateStep(i)) {
            showStep(i);
            return false;
        }
    }

    if (!$('report-confirmation').checked) {
        showStep(3);

        showError(
            messages.confirm
        );

        return false;
    }

    return true;
}

$('report-next').addEventListener('click', () => {
    if (isBusy()) return;

    clearError();

    if (!validateStep(currentStep)) {
        steps[currentStep].querySelector('[aria-invalid="true"]')?.focus();
        return;
    }

    showStep(currentStep + 1);
});

$('report-prev').addEventListener('click', () => {
    if (isBusy()) return;

    clearError();

    showStep(currentStep - 1);
});

// Creature Selection

function updateCreatureOptions() {
    const value = getValue('creature_type');

    creatureOptions.forEach(button => {
        const selected =
            button.dataset.creatureType === value ||
            (document.documentElement.lang === 'en' && button.textContent.trim() === value);

        button.classList.toggle(
            'is-selected',
            selected
        );

        button.setAttribute(
            'aria-pressed',
            String(selected)
        );
    });
}

function setCreatureType(value) {
    delete $('creature-type').dataset.preset;
    $('creature-type').value = value;

    clearFieldError('creature_type');

    updateCreatureOptions();
}

creatureOptions.forEach(button => {
    button.addEventListener('click', () => {
        if (isBusy()) return;

        const preset = button.dataset.creatureType;
        setCreatureType(document.documentElement.lang === 'en' ? button.textContent.trim() : preset);
        $('creature-type').dataset.preset = preset;
    });
});

$('creature-type').addEventListener(
    'input',
    () => {
        delete $('creature-type').dataset.preset;
        updateCreatureOptions();
    }
);

// AI State

function resetAIResult() {
    aiSuggestedName = null;

    $('report-ai-result').hidden = true;
    $('report-ai-error').hidden = true;
    $('report-use-ai-result').hidden = true;

    setText('report-ai-name', '');
    setText('report-ai-scientific-name', '');
    setText('report-ai-disclaimer', '');
}

// Image Upload

async function selectImage(file) {
    if (!file || isBusy()) return;

    clearFieldError('image');

    processingImage = true;

    updateControls();

    try {
        const preparedImage =
            await prepareReportImage(file);

        if (previewUrl) {
            URL.revokeObjectURL(previewUrl);
        }

        selectedImage = preparedImage;

        previewUrl = URL.createObjectURL(
            selectedImage
        );

        $('report-preview-img').src = previewUrl;

        $('report-image-preview').hidden = false;
        $('report-drop-zone').hidden = true;

        setText(
            'report-image-size',
            formatImageSize(selectedImage.size)
        );

        resetAIResult();

    } catch (error) {
        showFieldError(
            'image',
            messages.shared[error.message] || messages.process
        );

    } finally {
        processingImage = false;

        updateControls();
    }
}

function removeImage() {
    if (isBusy()) return;

    $('report-preview-img').removeAttribute('src');

    if (previewUrl) {
        URL.revokeObjectURL(previewUrl);
    }

    selectedImage = null;
    previewUrl = null;

    $('report-image-input').value = '';
    $('report-camera-input').value = '';

    $('report-image-preview').hidden = true;
    $('report-drop-zone').hidden = false;

    clearFieldError('image');

    resetAIResult();

    updateControls();
}

$('sighting-change').addEventListener('click', () => $('report-image-input').click());

$('report-browse-image').addEventListener('click', () => {
    $('report-image-input').click();
});

$('report-capture-image').addEventListener('click', () => {
    $('report-camera-input').click();
});

[
    'report-image-input',
    'report-camera-input'
].forEach(id => {
    $(id).addEventListener('change', event => {
        const file = event.target.files[0];

        event.target.value = '';

        selectImage(file);
    });
});

$('report-remove-image').addEventListener(
    'click',
    removeImage
);

// Drag & Drop

const dropZone = $('report-drop-zone');

['dragenter', 'dragover'].forEach(eventName => {
    dropZone.addEventListener(eventName, event => {
        event.preventDefault();

        if (!isBusy()) {
            dropZone.classList.add('is-dragging');
        }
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

// AI Identification

function showAIError(message) {
    setText('report-ai-error', message);

    $('report-ai-error').hidden = false;
}

async function analyzeImage() {
    if (!selectedImage || isBusy()) return;

    if (!isLoggedIn()) {
        showAIError(messages.login);
        return;
    }

    resetAIResult();

    analyzing = true;

    $('report-ai-loading').hidden = false;

    updateControls();

    const formData = new FormData();

    formData.append('image', selectedImage);

    try {
        const response = await api.post(
            '/identify',
            formData,
            {
                timeout: 90000
            }
        );

        const data = response.data?.data;

        if (
            !response.data?.success ||
            !data?.identification
        ) {
            throw new Error('Invalid identification response.');
        }

        const identification = data.identification;
        const localSpecies = data.local_species;

        const name =
            localSpecies?.name ||
            identification.common_name ||
            identification.scientific_name ||
            messages.unidentified;

        const scientificName =
            localSpecies?.scientific_name ||
            identification.scientific_name ||
            '';

        setText('report-ai-name', name);

        setText(
            'report-ai-scientific-name',
            scientificName
        );

        setText(
            'report-ai-disclaimer',
            data.disclaimer ||
            messages.estimate
        );

        $('report-ai-result').hidden = false;

        if (
            data.status === 'identified' &&
            identification.taxonomic_rank === 'species' &&
            (identification.common_name ||
                identification.scientific_name ||
                localSpecies?.name)
        ) {
            aiSuggestedName = name;

            $('report-use-ai-result').hidden = false;

        } else {
            setText(
                'report-ai-disclaimer',
                messages.uncertainAI
            );
        }

    } catch (error) {
        const status = error.response?.status;

        if (status === 429) {
            showAIError(
                messages.rate
            );

        } else if (status === 422) {
            showAIError(
                messages.invalidAI
            );

        } else {
            showAIError(
                messages.failure
            );
        }

    } finally {
        analyzing = false;

        $('report-ai-loading').hidden = true;

        updateControls();
    }
}

$('report-ai-button').addEventListener(
    'click',
    analyzeImage
);

$('report-use-ai-result').addEventListener('click', () => {
    if (!aiSuggestedName || isBusy()) return;

    const name = Array.from(aiSuggestedName)
        .slice(0, 150)
        .join('');

    setCreatureType(name);

    $('report-use-ai-result').hidden = true;

    setText(
        'report-ai-disclaimer',
        messages.applied
    );
});

// Shared Map

function showMapError(message) {
    setText('report-map-error', messages.shared[message] || message);

    $('report-map-error').hidden = false;
}

function clearMapError() {
    $('report-map-error').hidden = true;
}

function updateCoordinates(location) {
    const latitude = location
        ? Number(location.latitude).toFixed(7)
        : '';

    const longitude = location
        ? Number(location.longitude).toFixed(7)
        : '';

    $('report-latitude').value = latitude;
    $('report-longitude').value = longitude;

    setText(
        'report-latitude-display',
        latitude || '—'
    );

    setText(
        'report-longitude-display',
        longitude || '—'
    );

    clearFieldError('latitude');
    clearFieldError('longitude');

    clearMapError();

    updateControls();
}

$('report-map').addEventListener('error', event => {
    if (event.target.classList.contains('leaflet-tile')) showMapError(messages.tiles);
}, true);

async function initializeMap() {
    if (reportMap) {
        reportMap.refresh();
        return;
    }

    if (mapLoading) return;

    mapLoading = true;

    updateControls();

    try {
        const { createReportMap } =
            await import('./map.js');

        reportMap = createReportMap('report-map', {
            onChange: updateCoordinates,
            onError: showMapError
        });

        if (currentStep === 2) {
            reportMap.refresh();
        }

    } catch {
        showMapError(
            messages.map
        );

    } finally {
        mapLoading = false;

        updateControls();
    }
}

$('report-locate').addEventListener('click', async () => {
    if (!reportMap || locating || isBusy()) return;

    locating = true;

    clearMapError();

    updateControls();

    try {
        await reportMap.locate();

    } catch {
        showMapError(
            messages.locate
        );

    } finally {
        locating = false;

        updateControls();
    }
});

$('report-clear-location').addEventListener('click', () => {
    if (!reportMap || isBusy()) return;

    reportMap.clearLocation();
});

// Date & Description

function updateMaximumDate() {
    const now = new Date();

    const local = new Date(
        now.getTime() -
        now.getTimezoneOffset() * 60000
    );

    $('report-observed-at').max =
        local.toISOString().slice(0, 16);
}

function updateDescriptionCount() {
    const length = $('report-description').value.length;

    setText(
        'report-description-count',
        `${length} / 10000`
    );
}

$('report-description').addEventListener(
    'input',
    updateDescriptionCount
);

$('report-observed-at').addEventListener(
    'focus',
    updateMaximumDate
);

// Review

function formatObservedDate(value) {
    if (!value) return messages.missing;

    const date = new Date(value);

    if (Number.isNaN(date.getTime())) {
        return messages.missing;
    }

    return new Intl.DateTimeFormat(document.documentElement.lang === 'en' ? 'en-JO' : 'ar-JO', {
        dateStyle: 'medium',
        timeStyle: 'short'
    }).format(date);
}

function updateReview() {
    const latitude = getValue('latitude');
    const longitude = getValue('longitude');

    const review = {
        creature_type: getValue('creature_type'),
        quantity: getValue('quantity'),
        governorate: getField('governorate').selectedOptions[0]?.textContent,
        area: getValue('area'),
        landmark: getValue('landmark'),

        location: latitude && longitude
            ? `${latitude}, ${longitude}`
            : messages.noLocation,

        image: selectedImage
            ? `${messages.attached} (${formatImageSize(selectedImage.size)})`
            : messages.noImage,

        observed_at: formatObservedDate(
            getValue('observed_at')
        ),

        description: getValue('description')
    };

    Object.entries(review).forEach(([key, value]) => {
        const element = root.querySelector(
            `[data-review="${key}"]`
        );

        if (element) {
            element.textContent = value || messages.missing;

            if (key === 'location' && latitude && longitude) {
                element.dir = 'ltr';
            }
        }
    });
}

form.addEventListener('input', event => {
    const name = event.target.name;

    if (fieldsByStep.flat().includes(name)) {
        clearFieldError(name);
    }

    if (event.target.id !== 'report-confirmation') {
        $('report-confirmation').checked = false;
    }

    if (currentStep === 3) {
        updateReview();
    }

    updateControls();
});

$('report-confirmation').addEventListener(
    'change',
    updateControls
);

// Build API Payload

function buildFormData() {
    const formData = new FormData();

    const fields = [
        'creature_type',
        'quantity',
        'governorate',
        'area',
        'landmark',
        'latitude',
        'longitude',
        'description'
    ];

    fields.forEach(name => {
        const value = name === 'creature_type'
            ? getField(name).dataset.preset || getValue(name)
            : getValue(name);

        if (value !== '') {
            formData.append(name, value);
        }
    });

    const observedAt = getValue('observed_at');

    if (observedAt) {
        formData.append(
            'observed_at',
            new Date(observedAt).toISOString().slice(0, 19).replace('T', ' ')
        );
    }

    if (selectedImage) {
        formData.append('image', selectedImage);
    }

    return formData;
}

// API Validation Errors

const fieldLabels = JSON.parse($('sighting-fields').textContent);

function handleValidationErrors(errors = {}) {
    let firstStep = null;

    Object.entries(errors).forEach(([field]) => {
        const index = fieldsByStep.findIndex(
            fields => fields.includes(field)
        );

        if (index === -1) return;

        showFieldError(
            field,
            `${messages.check} ${fieldLabels[field] || field}.`
        );

        if (firstStep === null || index < firstStep) {
            firstStep = index;
        }
    });

    if (firstStep !== null) {
        showStep(firstStep);
    }

    $('report-confirmation').checked = false;

    showError(
        messages.invalid
    );
}

function handleSubmitError(error) {
    const status = error.response?.status;

    switch (status) {
        case 401:
            showError(messages.expired);
            break;

        case 403:
            showError(messages.denied);
            break;

        case 422:
            handleValidationErrors(
                error.response.data.errors || {}
            );
            break;

        case 413:
            showError(messages.tooLarge);
            break;

        case 429:
            showError(
                messages.limit
            );
            break;

        default:
            if (
                error.code === 'ECONNABORTED' ||
                !error.response
            ) {
                showError(
                    messages.uncertain
                );

            } else {
                showError(
                    messages.failed
                );
            }
    }
}

// Success State

function renderSuccess(report) {
    submitted = true;

    if (reportMap) {
        reportMap.destroy();
        reportMap = null;
    }

    $('report-preview-img').removeAttribute('src');

    if (previewUrl) {
        URL.revokeObjectURL(previewUrl);
    }

    previewUrl = null;
    selectedImage = null;

    setText(
        'report-reference',
        `#${report.id}`
    );

    const detailsUrl = root.dataset.detailsUrl;

    $('report-details-link').href =
        detailsUrl.replace(
            /\/0(?=\/?$|\?)/,
            `/${report.id}`
        );

    $('report-workspace').hidden = true;
    $('report-success').hidden = false;

    $('report-success').focus({ preventScroll: true });
    $('report-success').scrollIntoView({
        behavior: window.matchMedia(
            '(prefers-reduced-motion: reduce)'
        ).matches ? 'instant' : 'smooth'
    });
}

// Submit Report

form.addEventListener('submit', async event => {
    event.preventDefault();

    if (
        isBusy() ||
        submitted ||
        currentStep !== steps.length - 1
    ) return;

    clearError();

    if (!isLoggedIn()) {
        window.location.href = root.dataset.loginUrl;
        return;
    }

    if (!validateAllSteps()) return;

    const formData = buildFormData();

    submitting = true;

    updateControls();

    form.setAttribute('aria-busy', 'true');

    const submitLabel =
        $('report-submit').querySelector('span');

    submitLabel.textContent = messages.sending;

    const enabledFields = [
        ...form.querySelectorAll('input, select, textarea')
    ].filter(field => !field.disabled);

    enabledFields.forEach(field => {
        field.disabled = true;
    });

    try {
        const completed = await prepareSubmission('creature', formData);
        const response = await api.post(
            '/creature-reports',
            formData,
            {
                timeout: 30000
            }
        );

        const report = response.data?.data;

        if (
            !response.data?.success ||
            !report?.id
        ) {
            throw new Error('Invalid report response.');
        }

        completed();
        renderSuccess(report);

    } catch (error) {
        handleSubmitError(error);
        if (error.response?.status !== 422) $('report-error').scrollIntoView({ block: 'center' });

    } finally {
        submitting = false;

        enabledFields.forEach(field => {
            field.disabled = false;
        });

        submitLabel.textContent = messages.submit;

        form.setAttribute('aria-busy', 'false');

        updateControls();
    }
});

// Initialization

if (initializeAuthentication()) {
    updateMaximumDate();
    updateDescriptionCount();
    updateCreatureOptions();

    showStep(0, false);
}
