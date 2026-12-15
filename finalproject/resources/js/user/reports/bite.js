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
    HeartPulse,
    LockKeyhole,
    Camera,
    MapPin,
    ClipboardCheck,
    ClipboardList,
    CircleHelp,
    Stethoscope,
    Upload,
    X,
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
        HeartPulse,
        LockKeyhole,
        Camera,
        MapPin,
        ClipboardCheck,
        ClipboardList,
        CircleHelp,
        Stethoscope,
        Upload,
        X,
        LocateFixed,
        Trash2,
        Send,
        ShieldCheck,
        CheckCircle
    }
});

const $ = id => document.getElementById(id);

const messages = JSON.parse($('bite-messages').textContent);
const root = $('bite-report');
const form = $('bite-report-form');

const steps = [
    ...root.querySelectorAll('[data-report-step]')
];

const indicators = [
    ...root.querySelectorAll('[data-step-indicator]')
];

const creatureOptions = [
    ...root.querySelectorAll('[data-creature-type]')
];

const fieldsByStep = [
    ['creature_type', 'incident_date'],
    ['symptoms', 'received_medical_care', 'image'],
    ['governorate', 'area', 'landmark', 'latitude', 'longitude'],
    ['description']
];

let currentStep = 0;

let selectedImage = null;
let previewUrl = null;

let reportMap = null;
let mapLoading = false;

let processingImage = false;
let submitting = false;
let locating = false;
let submitted = false;

const isLoggedIn = () =>
    Boolean(sessionStorage.getItem('user_token'));

const isBusy = () =>
    processingImage || submitting;

function getField(name) {
    return form.elements.namedItem(name);
}

function getValue(name) {
    return getField(name)?.value?.trim() || '';
}

function setText(id, value) {
    $(id).textContent = value ?? '';
}

function resetConfirmation() {
    $('report-confirmation').checked = false;
}

// Keep a focused control clear of the shared fixed launcher without moving Raed.
root.addEventListener('focusin', ({ target }) => {
    if (!target.matches('input, select, textarea, a, button')) return;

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

/* =========================================
   Authentication
========================================= */

function initializeAuthentication() {
    const authenticated = isLoggedIn();

    $('report-guest').hidden = authenticated;
    $('report-workspace').hidden = !authenticated;

    return authenticated;
}

/* =========================================
   Error Handling
========================================= */

function showError(message) {
    setText('report-error', message);

    $('report-error').hidden = false;
}

function clearError() {
    $('report-error').hidden = true;

    setText('report-error', '');
}

function getFieldElements(name) {
    return [...form.querySelectorAll(`[name="${name}"]`)];
}

function showFieldError(name, message) {
    const error = root.querySelector(
        `[data-error-for="${name}"]`
    );

    if (error) {
        error.id = `bite-error-${name}`;
        error.textContent = message;
        error.hidden = false;
    }

    getFieldElements(name).forEach(field => {
        field.setAttribute('aria-invalid', 'true');
        if (error) field.setAttribute('aria-errormessage', error.id);
    });
}

function clearFieldError(name) {
    const error = root.querySelector(
        `[data-error-for="${name}"]`
    );

    if (error) {
        error.hidden = true;
        error.textContent = '';
    }

    getFieldElements(name).forEach(field => {
        field.removeAttribute('aria-invalid');
        field.removeAttribute('aria-errormessage');
    });
}

function clearStepErrors(step) {
    fieldsByStep[step].forEach(clearFieldError);
}

/* =========================================
   Navigation & Controls
========================================= */

function updateControls() {
    const busy = isBusy();
    $('bite-processing').hidden = !processingImage;
    $('bite-loading').hidden = !mapLoading;

    $('report-prev').disabled =
        busy || currentStep === 0;

    $('report-next').disabled =
        busy || locating;

    $('report-next').hidden =
        currentStep === steps.length - 1;

    $('report-submit').hidden =
        currentStep !== steps.length - 1;

    $('report-submit').disabled =
        busy ||
        locating ||
        submitted ||
        !$('report-confirmation').checked;

    $('report-browse-image').disabled = busy;
    $('report-capture-image').disabled = busy;
    $('report-remove-image').disabled = busy;

    $('report-locate').disabled =
        busy ||
        locating ||
        mapLoading ||
        !reportMap;

    $('report-clear-location').disabled =
        busy ||
        !reportMap ||
        (!locating && !reportMap.getLocation());

    creatureOptions.forEach(button => {
        button.disabled = busy;
    });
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
            indicator.setAttribute(
                'aria-current',
                'step'
            );
        } else {
            indicator.removeAttribute(
                'aria-current'
            );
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

/* =========================================
   Validation
========================================= */

function validateStep(step) {
    clearStepErrors(step);

    let valid = true;

    function invalid(field, message) {
        showFieldError(field, message);
        valid = false;
    }

    // Step 1: Incident Information

    if (step === 0) {
        const type = getValue('creature_type');
        const incidentDate = getValue('incident_date');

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

        if (!incidentDate) {
            invalid(
                'incident_date',
                messages.date
            );

        } else {
            const date = new Date(incidentDate);

            if (
                Number.isNaN(date.getTime()) ||
                date.getTime() > Date.now()
            ) {
                invalid(
                    'incident_date',
                    messages.future
                );
            }
        }
    }

    // Step 2: Medical Information

    if (step === 1) {
        const symptoms = getValue('symptoms');

        const medicalCare =
            getValue('received_medical_care');

        if (symptoms.length > 10000) {
            invalid(
                'symptoms',
                messages.symptoms
            );
        }

        if (!['', '0', '1'].includes(medicalCare)) {
            invalid(
                'received_medical_care',
                messages.care
            );
        }

        if (
            selectedImage &&
            selectedImage.size > 5 * 1024 * 1024
        ) {
            invalid(
                'image',
                messages.size
            );
        }
    }

    // Step 3: Incident Location

    if (step === 2) {
        const governorate = getValue('governorate');
        const area = getValue('area');
        const landmark = getValue('landmark');

        const latitude = getValue('latitude');
        const longitude = getValue('longitude');

        if (!governorate) {
            invalid(
                'governorate',
                messages.region
            );
        }

        if (governorate.length > 100) {
            invalid(
                'governorate',
                messages.regionLimit
            );
        }

        if (!area || area.length > 150) {
            invalid(
                'area',
                messages.area
            );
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

        if (
            latitude &&
            (
                !Number.isFinite(Number(latitude)) ||
                Math.abs(Number(latitude)) > 90
            )
        ) {
            invalid(
                'latitude',
                messages.latitude
            );
        }

        if (
            longitude &&
            (
                !Number.isFinite(Number(longitude)) ||
                Math.abs(Number(longitude)) > 180
            )
        ) {
            invalid(
                'longitude',
                messages.longitude
            );
        }
    }

    // Step 4: Details

    if (step === 3) {
        const description = getValue('description');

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
    if (isBusy() || locating) return;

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

/* =========================================
   Creature Selection
========================================= */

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
    const option = creatureOptions.find(button => button.dataset.creatureType === value);
    $('creature-type').dataset.preset = value;
    $('creature-type').value = document.documentElement.lang === 'en' ? option.textContent.trim() : value;

    clearFieldError('creature_type');

    resetConfirmation();

    updateCreatureOptions();
    updateControls();
}

creatureOptions.forEach(button => {
    button.addEventListener('click', () => {
        if (isBusy()) return;

        setCreatureType(
            button.dataset.creatureType
        );
    });
});

$('creature-type').addEventListener(
    'input',
    () => {
        delete $('creature-type').dataset.preset;
        updateCreatureOptions();
    }
);

/* =========================================
   Image Upload & Preview
========================================= */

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

        resetConfirmation();

    } catch (error) {
        showFieldError(
            'image',
            messages.shared[error.message] ||
            messages.process
        );

    } finally {
        processingImage = false;

        updateControls();
    }
}

function releaseImage() {
    $('report-preview-img').removeAttribute('src');

    if (previewUrl) {
        URL.revokeObjectURL(previewUrl);
    }

    selectedImage = null;
    previewUrl = null;
}

function removeImage() {
    if (isBusy()) return;

    releaseImage();

    $('report-image-input').value = '';
    $('report-camera-input').value = '';

    $('report-image-preview').hidden = true;
    $('report-drop-zone').hidden = false;

    clearFieldError('image');

    resetConfirmation();

    updateControls();
}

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

/* =========================================
   Drag & Drop
========================================= */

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

    if (isBusy()) return;

    selectImage(event.dataTransfer.files[0]);
});

/* =========================================
   Shared Map Service
========================================= */

function showMapError(message) {
    setText('report-map-error', messages.shared[message] || message);

    $('report-map-error').hidden = false;
}

function clearMapError() {
    $('report-map-error').hidden = true;

    setText('report-map-error', '');
}

function updateCoordinates(location) {
    if (submitting || submitted) return;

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

    resetConfirmation();

    if (currentStep === 3) {
        updateReview();
    }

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

    if (mapLoading || submitted) return;

    mapLoading = true;

    updateControls();

    try {
        const { createReportMap } =
            await import('./map.js');

        if (submitted) return;

        reportMap = createReportMap('report-map', {
            onChange: updateCoordinates,
            onError: showMapError
        });

        if (currentStep === 2) {
            reportMap.refresh();
        }

        clearMapError();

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

/* =========================================
   Date & Description
========================================= */

function updateMaximumDate() {
    const now = new Date();

    const local = new Date(
        now.getTime() -
        now.getTimezoneOffset() * 60000
    );

    $('report-incident-date').max =
        local.toISOString().slice(0, 16);
}

function updateDescriptionCount() {
    const length =
        $('report-description').value.length;

    setText(
        'report-description-count',
        `${length} / 10000`
    );
}

$('report-description').addEventListener(
    'input',
    updateDescriptionCount
);

$('report-incident-date').addEventListener(
    'focus',
    updateMaximumDate
);

/* =========================================
   Medical Care
========================================= */

function getMedicalCareLabel() {
    const value =
        getValue('received_medical_care');

    switch (value) {
        case '1':
            return messages.yes;

        case '0':
            return messages.no;

        default:
            return messages.unknown;
    }
}

/* =========================================
   Review Summary
========================================= */

function formatIncidentDate(value) {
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
        creature_type:
            getValue('creature_type'),

        incident_date:
            formatIncidentDate(
                getValue('incident_date')
            ),

        symptoms:
            getValue('symptoms') ||
            messages.noSymptoms,

        received_medical_care:
            getMedicalCareLabel(),

        governorate:
            getField('governorate').selectedOptions[0]?.textContent,

        area:
            getValue('area'),

        landmark:
            getValue('landmark'),

        location: latitude && longitude
            ? `${latitude}, ${longitude}`
            : messages.noLocation,

        image: selectedImage
            ? `${messages.attached} (${formatImageSize(selectedImage.size)})`
            : messages.noImage,

        description:
            getValue('description')
    };

    Object.entries(review).forEach(([key, value]) => {
        const element = root.querySelector(
            `[data-review="${key}"]`
        );

        if (!element) return;

        element.textContent =
            value || messages.missing;

        if (key === 'location') {
            element.dir =
                latitude && longitude
                    ? 'ltr'
                    : 'auto';
        }
    });
}

function handleFormChange(event) {
    const name = event.target.name;

    if (fieldsByStep.flat().includes(name)) {
        clearFieldError(name);
    }

    if (event.target.id !== 'report-confirmation') {
        resetConfirmation();
    }

    if (currentStep === 3) {
        updateReview();
    }

    updateControls();
}

form.addEventListener(
    'input',
    handleFormChange
);

form.addEventListener(
    'change',
    handleFormChange
);

/* =========================================
   Build API Payload
========================================= */

function buildFormData() {
    const formData = new FormData();

    const fields = [
        'creature_type',
        'symptoms',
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

    const incidentDate =
        getValue('incident_date');

    if (incidentDate) {
        formData.append(
            'incident_date',
            new Date(incidentDate).toISOString().slice(0, 19).replace('T', ' ')
        );
    }

    const medicalCare =
        getValue('received_medical_care');

    if (medicalCare === '1' || medicalCare === '0') {
        formData.append(
            'received_medical_care',
            medicalCare
        );
    }

    if (selectedImage) {
        formData.append(
            'image',
            selectedImage
        );
    }

    return formData;
}

/* =========================================
   API Validation Errors
========================================= */

const fieldLabels = JSON.parse($('bite-fields').textContent);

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

        if (
            firstStep === null ||
            index < firstStep
        ) {
            firstStep = index;
        }
    });

    resetConfirmation();

    if (firstStep !== null) {
        showStep(firstStep);
    }

    showError(
        messages.invalid
    );
}

function handleSubmitError(error) {
    const status = error.response?.status;

    switch (status) {
        case 401:
            showError(
                messages.expired
            );
            break;

        case 403:
            showError(
                messages.denied
            );
            break;

        case 422:
            handleValidationErrors(
                error.response?.data?.errors || {}
            );
            break;

        case 413:
            showError(
                messages.tooLarge
            );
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

/* =========================================
   Success State
========================================= */

function renderSuccess(report) {
    submitted = true;

    if (reportMap) {
        reportMap.destroy();

        reportMap = null;
    }

    releaseImage();

    setText(
        'report-reference',
        `#${report.id}`
    );

    $('report-details-link').href =
        root.dataset.detailsUrl.replace(
            /\/0(?=\/?$|\?)/,
            `/${report.id}`
        );

    $('report-workspace').hidden = true;
    $('report-success').hidden = false;

    // Remove sensitive information from the form.

    form.reset();

    root.querySelectorAll('[data-review]')
        .forEach(element => {
            element.textContent = '—';
        });

    $('report-success').focus({ preventScroll: true });
    $('report-success').scrollIntoView({
        behavior: window.matchMedia(
            '(prefers-reduced-motion: reduce)'
        ).matches ? 'instant' : 'smooth'
    });
}

/* =========================================
   Submit Report
========================================= */

form.addEventListener('submit', async event => {
    event.preventDefault();

    if (
        isBusy() ||
        locating ||
        submitted ||
        currentStep !== steps.length - 1
    ) return;

    clearError();

    if (!isLoggedIn()) {
        window.location.href =
            root.dataset.loginUrl;

        return;
    }

    if (!validateAllSteps()) return;

    const formData = buildFormData();

    submitting = true;

    updateControls();

    form.setAttribute('aria-busy', 'true');

    const submitLabel =
        $('report-submit').querySelector('span');

    submitLabel.textContent =
        messages.sending;

    const enabledFields = [
        ...form.querySelectorAll(
            'input, select, textarea'
        )
    ].filter(field => !field.disabled);

    enabledFields.forEach(field => {
        field.disabled = true;
    });

    try {
        const completed = await prepareSubmission('bite', formData);
        const response = await api.post(
            '/bite-reports',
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
            throw new Error(
                'Invalid report response.'
            );
        }

        completed();
        renderSuccess(report);

    } catch (error) {
        handleSubmitError(error);
        if (!$('report-error').hidden && error.response?.status !== 422) {
            $('report-error').scrollIntoView({ block: 'center' });
        }

    } finally {
        submitting = false;

        enabledFields.forEach(field => {
            field.disabled = false;
        });

        submitLabel.textContent =
            messages.submit;

        form.setAttribute('aria-busy', 'false');

        updateControls();
    }
});

/* =========================================
   Initialization
========================================= */

if (initializeAuthentication()) {
    updateMaximumDate();
    updateDescriptionCount();
    updateCreatureOptions();

    showStep(0, false);
}