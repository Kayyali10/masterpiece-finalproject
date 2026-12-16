import api from '../api';

import {
    createIcons,
    Home,
    FileSearch,
    Search,
    Hourglass,
    ArrowLeft,
    Binoculars,
    HeartPulse,
    LockKeyhole,
    CircleAlert,
    RefreshCw,
    CalendarDays,
    MapPin,
    Map,
    ClipboardList,
    Stethoscope,
    CircleHelp,
    MapPinOff,
    Image,
    ImageOff,
    Eye,
    EyeOff,
    Maximize2,
    Activity,
    Clock,
    Info,
    ShieldCheck,
    History,
    Plus,
    X,
    CheckCircle,
    CircleX,
    ClipboardCheck
} from 'lucide';

const icons = {
    Home,
    FileSearch,
    Search,
    Hourglass,
    ArrowLeft,
    Binoculars,
    HeartPulse,
    LockKeyhole,
    CircleAlert,
    RefreshCw,
    CalendarDays,
    MapPin,
    Map,
    ClipboardList,
    Stethoscope,
    CircleHelp,
    MapPinOff,
    Image,
    ImageOff,
    Eye,
    EyeOff,
    Maximize2,
    Activity,
    Clock,
    Info,
    ShieldCheck,
    History,
    Plus,
    X,
    CheckCircle,
    CircleX,
    ClipboardCheck
};

const $ = id => document.getElementById(id);

const root = $('report-details');

const reportType = root.dataset.reportType;
const reportId = root.dataset.reportId;

const REPORT_TYPES = {
    creature: {
        endpoint: '/creature-reports',

        statuses: [
            'pending',
            'under_review',
            'confirmed',
            'rejected',
            'resolved'
        ]
    },

    bite: {
        endpoint: '/bite-reports',

        statuses: [
            'pending',
            'under_review',
            'reviewed',
            'closed'
        ]
    }
};

const labels = JSON.parse($('rd-labels').textContent);
const statuses = JSON.parse($('rd-statuses').textContent);
const statusIcons = {
    pending: 'clock', under_review: 'hourglass', confirmed: 'shield-check',
    rejected: 'circle-x', resolved: 'check-circle', reviewed: 'clipboard-check',
    closed: 'lock-keyhole', unknown: 'circle-help'
};

const MEDICAL_CONFIG = {
    received: { label: labels.yes, icon: 'check-circle' },
    not_received: { label: labels.no, icon: 'circle-x' },
    unknown: { label: labels.unknown, icon: 'circle-help' },
    missing: { label: labels.missing, icon: 'circle-help' }
};

let currentReport = null;

let reportMap = null;
let mapRequestId = 0;

let reportController = null;
let imageController = null;

let reportRequestId = 0;
let imageRequestId = 0;

let privateImageUrl = null;
let publicImageUrl = null;

let loading = false;
let imageLoading = false;

/* =========================================
   Helpers
========================================= */

function refreshIcons() {
    createIcons({ icons, root });
}

function isLoggedIn() {
    return Boolean(
        sessionStorage.getItem('user_token')
    );
}

function setText(id, value) {
    const element = $(id);

    if (element) {
        element.textContent = value ?? '';
    }
}

function setHidden(id, hidden) {
    const element = $(id);

    if (element) {
        element.hidden = hidden;
    }
}

function setDetail(key, value) {
    root.querySelectorAll(
        `[data-detail="${key}"]`
    ).forEach(element => {
        element.textContent =
            value === null ||
            value === undefined ||
            value === ''
                ? labels.missing
                : String(value);
    });
}

function setIcon(id, name) {
    const currentIcon = $(id);

    if (!currentIcon) return;

    const icon = document.createElement('i');

    icon.id = id;

    icon.dataset.lucide = name;

    const classes = currentIcon.getAttribute('class');

    if (classes) {
        icon.setAttribute(
            'class',
            classes
                .split(/\s+/)
                .filter(className =>
                    !className.startsWith('lucide')
                )
                .join(' ')
        );
    }

    currentIcon.replaceWith(icon);
}

function formatDate(value) {
    if (!value) return labels.missing;

    const date = new Date(value);

    if (Number.isNaN(date.getTime())) {
        return labels.missing;
    }

    return new Intl.DateTimeFormat(document.documentElement.lang + '-JO', {
        numberingSystem: 'latn',
        dateStyle: 'medium',
        timeStyle: 'short',
        timeZone: 'Asia/Amman'
    }).format(date);
}

function isCanceled(error) {
    return (
        error?.code === 'ERR_CANCELED' ||
        error?.name === 'CanceledError' ||
        error?.name === 'AbortError'
    );
}

function getEndpoint() {
    return `${REPORT_TYPES[reportType].endpoint}/${reportId}`;
}

function hasImage(report) {
    return typeof report?.image === 'string' &&
        report.image.trim() !== '';
}

/* =========================================
   Authentication
========================================= */

function initializeAuthentication() {
    const authenticated = isLoggedIn();

    setHidden('details-guest', authenticated);

    if (!authenticated) {
        setHidden('details-loading', true);
        setHidden('details-workspace', true);
        setHidden('details-error', true);
    }

    return authenticated;
}

/* =========================================
   Loading & Error States
========================================= */

function updateControls() {
    if ($('details-refresh')) {
        $('details-refresh').disabled = loading;
    }

    if ($('details-retry')) {
        $('details-retry').disabled = loading;
    }

    if ($('details-show-image')) {
        $('details-show-image').disabled =
            imageLoading || loading;
    }

    $('details-workspace').setAttribute(
        'aria-busy',
        String(loading)
    );
}

function setLoading(value) {
    loading = value;

    updateControls();
}

function showPageError(
    title,
    message,
    retry = true
) {
    clearReportData();

    setHidden('details-loading', true);
    setHidden('details-workspace', true);
    setHidden('details-error', false);
    setHidden('details-retry', !retry);

    setText('details-error-title', title);
    setText('details-error-message', message);
}

function showRefreshError(message) {
    setText('details-refresh-error', message);

    setHidden('details-refresh-error', false);
}

function clearRefreshError() {
    setText('details-refresh-error', '');

    setHidden('details-refresh-error', true);
}

/* =========================================
   Report Status
========================================= */

function renderStatus(status) {
    const allowedStatuses =
        REPORT_TYPES[reportType].statuses;

    const safeStatus = allowedStatuses.includes(status)
        ? status
        : 'unknown';

    const label = statuses[safeStatus] || labels.unknown;

    const badge = $('details-status');

    badge.dataset.status = safeStatus;
    badge.textContent = label;

    const summary = $('details-status-summary');

    summary.dataset.status = safeStatus;
    summary.querySelector('.rh-status').dataset.status = safeStatus;

    setText(
        'details-status-label',
        label
    );

    setText(
        'details-status-description',
        labels.explain[safeStatus]
    );

    setIcon(
        'details-status-icon',
        statusIcons[safeStatus]
    );
}

/* =========================================
   Medical Information
========================================= */

function renderMedicalInformation(report) {
    if (reportType !== 'bite') return;

    const value = report.received_medical_care;

    let care = Object.hasOwn(report, 'received_medical_care') ? 'unknown' : 'missing';

    if (
        value === true ||
        value === 1 ||
        value === '1'
    ) {
        care = 'received';

    } else if (
        value === false ||
        value === 0 ||
        value === '0'
    ) {
        care = 'not_received';
    }

    const config = MEDICAL_CONFIG[care];

    $('details-medical-care').dataset.care = care;

    setText(
        'details-medical-label',
        config.label
    );

    setIcon(
        'details-medical-icon',
        config.icon
    );

    setDetail(
        'symptoms',
        report.symptoms ||
        labels.missing
    );
}

/* =========================================
   Geographic Coordinates
========================================= */

function getCoordinates(report) {
    const latitude = report?.latitude;
    const longitude = report?.longitude;

    if (
        latitude === null ||
        latitude === undefined ||
        longitude === null ||
        longitude === undefined ||
        String(latitude).trim() === '' ||
        String(longitude).trim() === ''
    ) {
        return null;
    }

    const lat = Number(latitude);
    const lng = Number(longitude);

    if (
        !Number.isFinite(lat) ||
        !Number.isFinite(lng) ||
        lat < -90 ||
        lat > 90 ||
        lng < -180 ||
        lng > 180
    ) {
        return null;
    }

    return {
        latitude: lat,
        longitude: lng
    };
}

function showMapError(message) {
    setText('details-map-error', message);

    setHidden('details-map-error', false);
}

function clearMapError() {
    setText('details-map-error', '');

    setHidden('details-map-error', true);
}

function destroyMap() {
    mapRequestId++;
    setHidden('rd-map-loading', true);

    if (reportMap) {
        reportMap.destroy();

        reportMap = null;
    }
}

/* =========================================
   Read-Only Leaflet Map
========================================= */

for (const event of ['load', 'error']) {
    $('report-details-map').addEventListener(event, ({ target }) => {
        if (!target.classList.contains('leaflet-tile') || !target.isConnected) return;
        setHidden('rd-map-loading', true);
        if (event === 'error') showMapError(labels.mapError);
    }, true);
}

async function renderMap(report) {
    const coordinates = getCoordinates(report);

    destroyMap();

    clearMapError();

    setHidden(
        'details-map-empty',
        Boolean(coordinates)
    );

    setHidden(
        'details-map-wrapper',
        !coordinates
    );

    if (!coordinates) {
        setDetail(
            'location_status',
            labels.noPin
        );

        setDetail('latitude', null);
        setDetail('longitude', null);

        return;
    }

    setDetail(
        'location_status',
        labels.pinned
    );

    setDetail(
        'latitude',
        coordinates.latitude.toFixed(7)
    );

    setDetail(
        'longitude',
        coordinates.longitude.toFixed(7)
    );

    setHidden('rd-map-loading', false);
    const requestId = ++mapRequestId;

    try {
        const { createReportMap } =
            await import('./map.js');

        if (
            requestId !== mapRequestId ||
            !currentReport ||
            !isLoggedIn()
        ) {
            return;
        }

        reportMap = createReportMap(
            'report-details-map',
            {
                readOnly: true,

                latitude: coordinates.latitude,

                longitude: coordinates.longitude,

                onError: showMapError
            }
        );

        reportMap.refresh();

    } catch {
        if (requestId !== mapRequestId) {
            return;
        }

        setHidden('rd-map-loading', true);
        showMapError(
            labels.mapError
        );
    }
}

/* =========================================
   Image State
========================================= */

function clearImageError() {
    setText('details-image-error', '');

    setHidden('details-image-error', true);
}

function showImageError(message) {
    setText('details-image-error', message);

    setHidden('details-image-error', false);
}

function setImageLoading(value) {
    imageLoading = value;

    setHidden('details-image-loading', !value);

    updateControls();
}

function releaseImage() {
    imageRequestId++;

    imageController?.abort();

    imageController = null;

    const image = $('details-image');

    image.onload = null;
    image.onerror = null;

    image.removeAttribute('src');

    if (privateImageUrl) {
        URL.revokeObjectURL(privateImageUrl);

        privateImageUrl = null;
    }

    publicImageUrl = null;
    $('rd-photo')?.removeAttribute('src');
    setHidden('rd-photo', true);
    setHidden('rd-fallback', false);

    const dialog = $('details-image-dialog');

    if (dialog?.open) {
        dialog.close();
    }

    $('details-full-image')
        ?.removeAttribute('src');

    setHidden('details-image-wrapper', true);

    setImageLoading(false);
}

/* =========================================
   Public Creature Image
========================================= */

function buildPublicImageUrl(path) {
    if (typeof path !== 'string') {
        return null;
    }

    const segments = path.split('/');

    if (
        segments.length < 2 ||
        segments[0] !== 'creature-reports' ||
        segments.some(segment =>
            !segment ||
            segment === '.' ||
            segment === '..' ||
            !/^[a-zA-Z0-9._-]+$/.test(segment)
        ) ||
        !/\.(jpg|jpeg|png|webp)$/i.test(path)
    ) {
        return null;
    }

    const base = new URL(
        root.dataset.storageUrl,
        window.location.origin
    );

    if (base.origin !== window.location.origin) {
        return null;
    }

    const encodedPath = segments
        .map(segment => encodeURIComponent(segment))
        .join('/');

    return `${base.href.replace(/\/+$/, '')}/${encodedPath}`;
}

function loadPublicImage(path) {
    const url = buildPublicImageUrl(path);

    if (!url) {
        showImageError(
            labels.invalidImage
        );

        return;
    }

    const requestId = ++imageRequestId;

    const image = $('details-image');

    setImageLoading(true);

    image.onload = () => {
        if (requestId !== imageRequestId) {
            return;
        }

        publicImageUrl = url;
        $('rd-photo').src = url;
        setHidden('rd-photo', false);
        setHidden('rd-fallback', true);

        setImageLoading(false);

        setHidden(
            'details-image-wrapper',
            false
        );
    };

    image.onerror = () => {
        if (requestId !== imageRequestId) {
            return;
        }

        setImageLoading(false);

        showImageError(
            labels.photoError
        );
    };

    image.src = url;
}

/* =========================================
   Private Bite Image
========================================= */

async function loadPrivateImage() {
    if (
        reportType !== 'bite' ||
        !currentReport ||
        !hasImage(currentReport) ||
        imageLoading ||
        loading
    ) {
        return;
    }

    if (!isLoggedIn()) {
        window.location.href =
            root.dataset.loginUrl;

        return;
    }

    releaseImage();

    clearImageError();

    setHidden('details-private-image', true);

    setImageLoading(true);

    const requestId = ++imageRequestId;

    imageController = new AbortController();

    try {
        const response = await api.get(
            `${getEndpoint()}/image`,
            {
                responseType: 'blob',

                signal: imageController.signal,

                timeout: 30000
            }
        );

        if (
            requestId !== imageRequestId ||
            !currentReport ||
            !isLoggedIn()
        ) {
            return;
        }

        const blob = response.data;

        const contentType =
            blob?.type ||
            response.headers['content-type'] ||
            '';

        const allowedTypes = [
            'image/jpeg',
            'image/png',
            'image/webp'
        ];

        if (
            !(blob instanceof Blob) ||
            blob.size === 0 ||
            blob.size > 5 * 1024 * 1024 ||
            !allowedTypes.includes(
                contentType.split(';')[0]
                    .trim()
                    .toLowerCase()
            )
        ) {
            throw new Error(
                'Invalid image response.'
            );
        }

        privateImageUrl =
            URL.createObjectURL(blob);

        const image = $('details-image');

        image.src = privateImageUrl;

        await image.decode();

        if (
            requestId !== imageRequestId ||
            !isLoggedIn()
        ) {
            return;
        }

        setHidden(
            'details-image-wrapper',
            false
        );

    } catch (error) {
        if (
            requestId !== imageRequestId ||
            isCanceled(error)
        ) {
            return;
        }

        releaseImage();

        setHidden(
            'details-private-image',
            false
        );

        const status = error.response?.status;

        switch (status) {
            case 401:
                showImageError(
                    labels.expired
                );
                break;

            case 403:
                showImageError(
                    labels.forbidden
                );
                break;

            case 404:
                showImageError(
                    labels.unavailableImage
                );
                break;

            default:
                showImageError(
                    labels.imageError
                );
        }

    } finally {
        if (requestId === imageRequestId) {
            setImageLoading(false);
        }
    }
}

function hidePrivateImage() {
    if (reportType !== 'bite') return;

    releaseImage();

    clearImageError();

    setHidden(
        'details-private-image',
        !hasImage(currentReport)
    );
}

$('details-show-image')?.addEventListener(
    'click',
    loadPrivateImage
);

$('details-hide-image')?.addEventListener(
    'click',
    hidePrivateImage
);

/* =========================================
   Render Report Image
========================================= */

function renderReportImage(report) {
    releaseImage();

    clearImageError();

    setHidden('details-image-empty', true);
    setHidden('details-private-image', true);

    if (!hasImage(report)) {
        setDetail(
            'image_status',
            labels.noImage
        );

        setHidden(
            'details-image-empty',
            false
        );

        return;
    }

    if (reportType === 'bite') {
        setDetail(
            'image_status',
            labels.privateImage
        );

        setHidden(
            'details-private-image',
            false
        );

        return;
    }

    setDetail(
        'image_status',
        labels.attached
    );

    loadPublicImage(report.image);
}

/* =========================================
   Public Image Dialog
========================================= */

const imageDialog = $('details-image-dialog');

$('details-expand-image')?.addEventListener(
    'click',
    () => {
        if (
            reportType !== 'creature' ||
            !publicImageUrl ||
            !imageDialog ||
            imageDialog.open
        ) {
            return;
        }

        $('details-full-image').src =
            publicImageUrl;

        imageDialog.showModal();
    }
);

$('details-close-dialog')?.addEventListener(
    'click',
    () => imageDialog?.close()
);

imageDialog?.addEventListener(
    'click',
    event => {
        if (event.target === imageDialog) {
            imageDialog.close();
        }
    }
);

imageDialog?.addEventListener(
    'close',
    () => {
        $('details-full-image')
            ?.removeAttribute('src');
    }
);

/* =========================================
   Render Report Details
========================================= */

const tabs = [...root.querySelectorAll('[role="tab"]')];

function selectPanel(index, focus = false) {
    if (index === 0 && reportType === 'bite') hidePrivateImage();
    tabs.forEach((tab, i) => {
        tab.setAttribute('aria-selected', String(i === index));
        tab.tabIndex = i === index ? 0 : -1;
        setHidden(tab.getAttribute('aria-controls'), i !== index);
    });
    if (focus) tabs[index].focus();
    if (index === 0) reportMap?.refresh();
}

tabs.forEach((tab, i) => {
    tab.addEventListener('click', () => selectPanel(i));
    tab.addEventListener('keydown', event => {
        const forward = document.documentElement.dir === 'rtl' ? 'ArrowLeft' : 'ArrowRight';
        if (!['ArrowLeft', 'ArrowRight', 'Home', 'End'].includes(event.key)) return;
        event.preventDefault();
        let index = (i + (event.key === forward ? 1 : -1) + tabs.length) % tabs.length;
        if (event.key === 'Home') index = 0;
        if (event.key === 'End') index = tabs.length - 1;
        selectPanel(index, true);
    });
});

root.addEventListener('focusin', ({ target }) => {
    if (!target.matches('a:focus-visible,button:focus-visible')) return;
    const launcher = document.querySelector('.chatbot-launcher')?.getBoundingClientRect();
    const rect = target.getBoundingClientRect();
    if (launcher?.width && rect.left < launcher.right && rect.bottom > launcher.top) {
        target.scrollIntoView({ block: 'center', behavior: 'instant' });
    }
});

function renderReport(report) {
    currentReport = report;

    const creatureType =
        report.creature_type ||
        labels.creatureFallback;

    setText(
        'details-creature-type',
        creatureType
    );

    setText(
        'details-reference',
        `#${report.id}`
    );

    setDetail(
        'creature_type',
        creatureType
    );

    setDetail(
        'created_at',
        formatDate(report.created_at)
    );

    setDetail(
        'updated_at',
        formatDate(report.updated_at)
    );

    setDetail(
        'governorate',
        report.governorate
    );

    setDetail(
        'area',
        report.area
    );

    setDetail(
        'landmark',
        report.landmark
    );

    setDetail(
        'description',
        report.description ||
        labels.noDescription
    );

    if (reportType === 'creature') {
        setDetail(
            'quantity',
            report.quantity
        );

        setDetail(
            'observed_at',
            formatDate(report.observed_at)
        );

    } else {
        setDetail(
            'incident_date',
            formatDate(report.incident_date)
        );

        renderMedicalInformation(report);
    }

    renderStatus(report.status);

    setHidden('details-guest', true);
    setHidden('details-error', true);
    setHidden('details-loading', true);
    setHidden('details-workspace', false);

    setText('rd-count', hasImage(report) ? '1' : '');
    setHidden('rd-count', !hasImage(report));
    renderReportImage(report);

    if ($('rd-info').hidden) selectPanel(0);
    renderMap(report);

    refreshIcons();
}

/* =========================================
   Clear Sensitive Report Data
========================================= */

function clearReportData() {
    currentReport = null;
    setText('rd-count', '');

    destroyMap();

    releaseImage();

    root.querySelectorAll('[data-detail]')
        .forEach(element => {
            element.textContent = '—';
        });

    [
        'details-creature-type',
        'details-reference',
        'details-status',
        'details-status-label',
        'details-status-description',
        'details-medical-label'
    ].forEach(id => {
        setText(id, '—');
    });

    setHidden('details-workspace', true);
}

/* =========================================
   API Error Handling
========================================= */

function handleReportError(
    error,
    refreshing = false
) {
    const status = error.response?.status;

    switch (status) {
        case 401:
            showPageError(
                labels.session,
                labels.login,
                false
            );

            break;

        case 403:
        case 404:
            showPageError(
                labels.unavailable,
                labels.concealed,
                false
            );

            break;

        case 429:
            if (refreshing && currentReport) {
                showRefreshError(
                    labels.rate
                );

            } else {
                showPageError(
                    labels.failed,
                    labels.rate
                );
            }

            break;

        default:
            if (refreshing && currentReport) {
                showRefreshError(
                    labels.refreshError
                );

            } else {
                showPageError(
                    labels.failed,
                    labels.network
                );
            }
    }
}

/* =========================================
   Fetch Report Details
========================================= */

async function loadReport(refreshing = false) {
    if (!isLoggedIn()) {
        clearReportData();

        initializeAuthentication();

        return;
    }

    if (
        !Object.hasOwn(REPORT_TYPES, reportType) ||
        !/^[1-9]\d*$/.test(reportId)
    ) {
        showPageError(
            labels.invalid,
            labels.invalidId,
            false
        );

        return;
    }

    reportController?.abort();

    reportController = new AbortController();

    const requestId = ++reportRequestId;

    clearRefreshError();

    // Hide any previously displayed private image.

    if (reportType === 'bite') {
        hidePrivateImage();
    }

    setLoading(true);

    if (!refreshing || !currentReport) {
        setHidden('details-loading', false);
        setHidden('details-error', true);
        setHidden('details-workspace', true);
    }

    try {
        const response = await api.get(
            getEndpoint(),
            {
                signal: reportController.signal,

                timeout: 30000
            }
        );

        if (requestId !== reportRequestId) {
            return;
        }

        if (!isLoggedIn()) {
            clearReportData();

            initializeAuthentication();

            return;
        }

        const report = response.data?.data;

        if (
            !response.data?.success ||
            !report ||
            String(report.id) !== reportId
        ) {
            throw new Error(
                'Invalid report response.'
            );
        }

        renderReport(report);

    } catch (error) {
        if (
            requestId !== reportRequestId ||
            isCanceled(error)
        ) {
            return;
        }

        handleReportError(
            error,
            refreshing
        );

    } finally {
        if (requestId === reportRequestId) {
            setHidden(
                'details-loading',
                true
            );

            setLoading(false);
        }
    }
}

/* =========================================
   Refresh & Retry
========================================= */

$('details-refresh')?.addEventListener(
    'click',
    () => {
        if (loading) return;

        loadReport(true);
    }
);

$('details-retry')?.addEventListener(
    'click',
    () => {
        if (loading) return;

        loadReport(false);
    }
);

/* =========================================
   Page Lifecycle & Cleanup
========================================= */

window.addEventListener('pagehide', () => {
    reportRequestId++;

    reportController?.abort();

    clearReportData();

    setLoading(false);
});

window.addEventListener('pageshow', event => {
    if (!event.persisted) return;

    if (initializeAuthentication()) {
        loadReport();
    }
});

document.addEventListener(
    'visibilitychange',
    () => {
        if (
            document.hidden &&
            reportType === 'bite'
        ) {
            hidePrivateImage();
        }

        if (
            !document.hidden &&
            !isLoggedIn()
        ) {
            reportRequestId++;

            reportController?.abort();

            clearReportData();

            setLoading(false);

            initializeAuthentication();
        }
    }
);

/* =========================================
   Initialization
========================================= */

function initialize() {
    refreshIcons();

    if (!initializeAuthentication()) {
        return;
    }

    loadReport();
}

initialize();