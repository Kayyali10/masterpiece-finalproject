import api from '../api';
import {
    createIcons, ArrowLeft, Binoculars, CalendarDays, CheckCircle, ChevronLeft, ChevronRight,
    CircleAlert, CircleX, ClipboardCheck, ClipboardList, Clock, ExternalLink, Headset, HeartPulse,
    Home, Hourglass, LayoutGrid, Lightbulb, List, LockKeyhole, MapPin, Plus, RefreshCw,
    RotateCcw, Search, ShieldCheck, SlidersHorizontal, User
} from 'lucide';

const icons = {
    ArrowLeft, Binoculars, CalendarDays, CheckCircle, ChevronLeft, ChevronRight, CircleAlert,
    CircleX, ClipboardCheck, ClipboardList, Clock, ExternalLink, Headset, HeartPulse, Home,
    Hourglass, LayoutGrid, Lightbulb, List, LockKeyhole, MapPin, Plus, RefreshCw, RotateCcw,
    Search, ShieldCheck, SlidersHorizontal, User
};
const $ = id => document.getElementById(id);
const root = $('reports-history');
const t = JSON.parse($('history-labels').textContent);
const form = $('history-filters');
const typeSelect = $('history-type');
const statusSelect = $('history-status');
const results = $('history-results');
const pagination = $('history-pagination');
const insights = root.querySelector('.rh-insights');
const statuses = {
    creature: ['pending', 'under_review', 'confirmed', 'rejected', 'resolved'],
    bite: ['pending', 'under_review', 'reviewed', 'closed']
};
const statusIcons = {
    pending: 'clock', under_review: 'hourglass', confirmed: 'shield-check', rejected: 'circle-x',
    resolved: 'check-circle', reviewed: 'clipboard-check', closed: 'lock-keyhole'
};
const types = Object.keys(statuses);
const dateFormat = new Intl.DateTimeFormat(document.documentElement.lang + '-JO', {
    dateStyle: 'medium', timeZone: 'Asia/Amman', numberingSystem: 'latn'
});
let request;
let statistics;
let applied;
let currentPage = 1;

function icon(name) {
    const el = document.createElement('i');
    el.dataset.lucide = name;
    el.setAttribute('aria-hidden', 'true');
    return el;
}

function updateOptions() {
    const selected = statusSelect.value;
    const options = statuses[typeSelect.value] || Object.keys(t.status);
    statusSelect.replaceChildren(new Option(t.statuses, ''));
    for (const key of options) statusSelect.add(new Option(t.status[key], key));
    if (options.includes(selected)) statusSelect.value = selected;

    const care = form.elements.received_medical_care;
    care.disabled = $('history-medical-filter').hidden = typeSelect.value !== 'bite';
    if (care.disabled) care.value = '';
}

function readFilters() {
    const params = {};
    for (const [key, raw] of new FormData(form)) {
        const value = raw.trim();
        if (value && !['sort', 'per_page'].includes(key)) params[key] = value;
    }
    const active = types.filter(type =>
        (!typeSelect.value || typeSelect.value === type) &&
        (!params.status || statuses[type].includes(params.status))
    );
    return {
        params, active, size: Number(form.elements.per_page.value),
        sort_by: form.elements.sort.value === 'updated' ? 'updated_at' : 'created_at',
        sort_order: form.elements.sort.value === 'oldest' ? 'asc' : 'desc'
    };
}

async function get(type, params, signal, stats = false) {
    const url = '/' + type + '-reports' + (stats ? '/statistics' : '');
    const { data } = await api.get(url, { params, signal, timeout: 30000 });
    const payload = data?.data;
    if (!data?.success || (stats ? !Number.isInteger(payload?.total_reports)
        : !Array.isArray(payload?.data) || !Number.isInteger(payload.total))) {
        throw new Error('Invalid report response');
    }
    return payload;
}

// The two endpoints sort by timestamp, then descending id. A sighting wins a cross-type tie.
// Seek the split at the page boundary instead of downloading every preceding report.
async function readPage(filters, page, signal) {
    const { active, params, size, sort_by, sort_order } = filters;
    const offset = (page - 1) * size;
    const options = { ...params, sort_by, sort_order, per_page: size };
    if (active.length === 1) {
        const type = active[0];
        const data = await get(type, { ...options, page }, signal);
        return { total: data.total, rows: data.data.map(report => ({ type, report })) };
    }

    const cache = new Map();
    function chunk(type, index) {
        const page = Math.floor(index / size) + 1;
        const key = type + page;
        if (!cache.has(key)) cache.set(key, get(type, { ...options, page }, signal));
        return cache.get(key);
    }
    const [a, b] = await Promise.all(types.map(type => chunk(type, 0)));
    const total = a.total + b.total;
    if (offset >= total) return { total, rows: [] };

    async function item(type, index) {
        const data = await chunk(type, index);
        return data.data[index % size];
    }
    function compare(left, right) {
        const order = Date.parse(left[sort_by]) - Date.parse(right[sort_by]);
        return (sort_order === 'asc' ? order : -order) || right.id - left.id;
    }

    let low = Math.max(0, offset - b.total);
    let high = Math.min(offset, a.total);
    while (low < high) {
        const mid = Math.floor((low + high) / 2);
        const [sighting, bite] = await Promise.all([
            item('creature', mid), item('bite', offset - mid - 1)
        ]);
        if (compare(sighting, bite) <= 0) low = mid + 1;
        else high = mid;
    }

    const windows = await Promise.all(types.map(async (type, i) => {
        const start = i === 0 ? low : offset - low;
        const end = Math.min(start + size, i === 0 ? a.total : b.total);
        const rows = [];
        for (let index = start; index < end; index++) rows.push({ type, report: await item(type, index) });
        return rows;
    }));
    const rows = windows.flat().sort((x, y) => compare(x.report, y.report)).slice(0, size);
    return { total, rows };
}

function renderSummary(data) {
    const counts = {
        total: s => s.total_reports, month: s => s.this_month_reports,
        pending: s => s.by_status.pending, under_review: s => s.by_status.under_review
    };
    for (const [key, count] of Object.entries(counts)) {
        root.querySelector('[data-stat="' + key + '"]').textContent =
            data ? count(data.creature) + count(data.bite) : '—';
    }
}

function breakdown(type, data) {
    const section = document.createElement('section');
    const heading = document.createElement('h3');
    heading.textContent = t[type] + ' · ' + data.total_reports;
    section.append(heading);
    function group(title, entries) {
        const label = document.createElement('h4');
        label.textContent = title;
        section.append(label);
        for (const [name, count] of entries) {
            const row = document.createElement('div');
            const value = document.createElement('bdi');
            const percent = data.total_reports ? Math.round(count * 100 / data.total_reports) : 0;
            value.textContent = count + ' (' + percent + '%)';
            const bar = document.createElement('progress');
            bar.max = data.total_reports || 1;
            bar.value = count;
            bar.setAttribute('aria-label', name);
            row.append(name, value, bar);
            section.append(row);
        }
    }
    if (data.total_reports) {
        group(t.byStatus, statuses[type].map(key => [t.status[key], data.by_status[key]]));
        const animals = data.by_creature_type.map(item => [item.creature_type || t.unknown, Number(item.total)]);
        const top = animals.slice(0, 5);
        if (animals.length > 5) top.push([t.other, animals.slice(5).reduce((sum, item) => sum + item[1], 0)]);
        group(t.byCreature, top);
        if (type === 'bite') group(t.care, ['received', 'not_received', 'unknown'].map(key => [t[key], data.medical_care[key]]));
    }
    return section;
}

async function loadStatistics({ active, params }, signal) {
    const filtered = Object.keys(params).length > 0;
    $('statistics-error').hidden = true;
    insights.hidden = true;
    $('history-statistics').setAttribute('aria-busy', 'true');
    try {
        if (!statistics) {
            const totals = await Promise.all(types.map(type => get(type, {}, signal, true)));
            if (signal.aborted) return;
            statistics = { creature: totals[0], bite: totals[1] };
            renderSummary(statistics);
        }
        const data = await Promise.all(active.map(type =>
            filtered ? get(type, params, signal, true) : statistics[type]
        ));
        if (signal.aborted) return;
        $('history-breakdown').replaceChildren(...data.map((s, i) => breakdown(active[i], s)));
        insights.hidden = !data.some(s => s.total_reports);
    } catch {
        if (!signal.aborted) $('statistics-error').hidden = false;
    } finally {
        if (!signal.aborted) $('history-statistics').setAttribute('aria-busy', 'false');
    }
}

function card({ type, report }) {
    const el = $('history-report-template').content.firstElementChild.cloneNode(true);
    const find = selector => el.querySelector(selector);
    const bite = type === 'bite';
    el.dataset.type = type;
    find('.rh-kind').append(icon(bite ? 'heart-pulse' : 'binoculars'), t[type]);
    const status = statuses[type].includes(report.status) ? report.status : 'unknown';
    find('.rh-status').dataset.status = status;
    find('.rh-status').append(icon(statusIcons[status] || 'circle-alert'), t.status[status] || t.unknown);
    const name = report.creature_type || t.unknown;
    const title = bite ? t.injuryTitle + ' · ' + name : t.sightingTitle + ' · ' + name;
    find('h2').textContent = title;
    find('h2').title = title + ' · #' + report.id;
    if (report.updated_at) el.title = t.updated + ' ' + dateFormat.format(new Date(report.updated_at));
    find('[data-location]').textContent = [report.area, report.governorate].filter(Boolean).join(document.documentElement.dir === 'rtl' ? '، ' : ', ') || t.unknown;
    const date = bite ? report.incident_date : report.observed_at;
    const label = date ? (bite ? t.incident : t.observed) : t.submitted;
    const time = Date.parse(date || report.created_at);
    find('[data-date]').textContent = Number.isFinite(time) ? label + ' ' + dateFormat.format(time) : t.unknown;
    const link = find('a');
    link.href = root.dataset[type + 'DetailsUrl'].replace(/\/0$/, '/' + Number(report.id));
    el.onclick = event => {
        if (!event.target.closest('a') && !window.getSelection()?.toString()) link.click();
    };
    link.setAttribute('aria-label', t.details + ' · ' + title + ' #' + report.id);

    // Only public sighting files may supply thumbnails. Never resolve an injury image path.
    const image = find('img');
    const fallback = find('.rh-thumb span');
    if (bite || /^creature-reports\/[a-z0-9_-]+\.(jpe?g|png|webp)$/i.test(report.image)) {
        if (bite) {
            fallback.replaceChildren(icon('heart-pulse'));
            fallback.setAttribute('aria-label', t.firstAid);
        }
        image.alt = bite ? t.firstAid : t.photo + ' · ' + name;
        image.onerror = () => { image.hidden = true; fallback.hidden = false; };
        image.hidden = false;
        fallback.hidden = true;
        image.src = bite ? root.dataset.aid : root.dataset.storageUrl + '/' + report.image;
    }
    return el;
}

function renderPages(page, last) {
    pagination.hidden = last <= 1;
    pagination.replaceChildren();
    if (last <= 1) return;
    function add(number, label, arrow) {
        const button = document.createElement('button');
        button.type = 'button';
        button.setAttribute('aria-label', label);
        button.append(arrow ? icon(arrow) : String(number));
        if (number === page) button.setAttribute('aria-current', 'page');
        button.disabled = number < 1 || number > last;
        button.onclick = () => {
            if (page === number) return;
            load(number, false);
            $('history-results-panel').focus();
        };
        pagination.append(button);
    }
    add(page - 1, t.prev, 'chevron-right');
    const start = Math.max(1, Math.min(page - 2, last - 4));
    for (let i = start; i <= Math.min(last, start + 4); i++) add(i, t.page + ' ' + i);
    add(page + 1, t.next, 'chevron-left');
}

async function load(page, reloadStatistics = true) {
    if (!sessionStorage.getItem('user_token')) return location.reload();
    request?.abort();
    request = new AbortController();
    const { signal } = request;
    currentPage = page;
    const filters = applied;
    const count = $('history-result-count');
    results.replaceChildren();
    results.setAttribute('aria-busy', 'true');
    count.textContent = '';
    pagination.hidden = $('history-empty').hidden = $('history-error').hidden = true;
    $('history-loading').hidden = false;
    if (reloadStatistics || $('history-statistics').getAttribute('aria-busy') === 'true') {
        loadStatistics(filters, signal);
    }
    try {
        const { total, rows } = await readPage(filters, page, signal);
        if (signal.aborted) return;
        const last = Math.max(1, Math.ceil(total / filters.size));
        if (page > last) return load(last, false);
        if (!total) {
            const filtered = filters.active.length !== 2 || Object.keys(filters.params).length > 0;
            $('history-empty').hidden = false;
            $('history-empty-title').textContent = filtered ? t.none : t.empty;
            $('history-empty-create').hidden = filtered;
            $('history-empty-reset').hidden = !filtered;
            $('history-empty').setAttribute('role', 'status');
            return;
        }
        results.replaceChildren(...rows.map(card));
        renderPages(page, last);
        createIcons({ icons, root });
        const first = (page - 1) * filters.size + 1;
        count.textContent = t.range.replace(':from', first).replace(':to', first + rows.length - 1).replace(':total', total);
    } catch (error) {
        if (signal.aborted) return;
        const errors = { 403: t.denied, 422: t.invalid, 429: t.limit };
        $('history-error-message').textContent = errors[error.response?.status] || t.error;
        $('history-error').hidden = false;
    } finally {
        if (!signal.aborted) {
            results.setAttribute('aria-busy', 'false');
            $('history-loading').hidden = true;
        }
    }
}

let timer;
function apply() {
    clearTimeout(timer);
    const filters = readFilters();
    const { from_date, to_date } = filters.params;
    const invalid = from_date && to_date && from_date > to_date;
    $('history-filter-error').hidden = !invalid;
    if (invalid) return;
    applied = filters;
    load(1);
}

function switchView(view) {
    results.dataset.view = view;
    for (const button of form.querySelectorAll('[data-view]')) {
        button.setAttribute('aria-pressed', String(button.dataset.view === view));
    }
}

function reset() {
    form.reset();
    statusSelect.value = '';
    updateOptions();
    switchView('list');
    apply();
}

function initialize() {
    createIcons({ icons, root });
    const signedIn = Boolean(sessionStorage.getItem('user_token'));
    $('history-guest').hidden = signedIn;
    $('history-workspace').hidden = !signedIn;
    if (!signedIn) return;
    try {
        const name = JSON.parse(sessionStorage.getItem('user_data'))?.name;
        if (name) $('history-name').textContent = ' ' + name;
    } catch { /* Keep the neutral greeting when the cached profile is unavailable. */ }

    root.addEventListener('focusin', ({ target }) => {
        if (!target.matches(':focus-visible') || target.id === 'history-results-panel') return;
        const launcher = document.querySelector('.chatbot-launcher')?.getBoundingClientRect();
        const rect = target.getBoundingClientRect();
        if (launcher?.width && rect.left < launcher.right && rect.bottom > launcher.top) {
            target.scrollIntoView({ block: 'center', behavior: 'instant' });
        }
    });
    form.onsubmit = event => { event.preventDefault(); apply(); };
    $('history-search').oninput = () => {
        clearTimeout(timer);
        timer = setTimeout(apply, 300);
    };
    typeSelect.onchange = () => { updateOptions(); apply(); };
    statusSelect.onchange = apply;
    $('history-reset').onclick = $('history-empty-reset').onclick = reset;
    $('history-retry').onclick = () => load(currentPage);
    $('history-refresh').onclick = () => {
        statistics = null;
        renderSummary(null);
        load(currentPage);
    };
    $('history-advanced-toggle').onclick = event => {
        const panel = $('history-advanced-filters');
        panel.hidden = !panel.hidden;
        event.currentTarget.setAttribute('aria-expanded', String(!panel.hidden));
    };
    form.querySelectorAll('[data-view]').forEach(button => {
        button.onclick = () => switchView(button.dataset.view);
    });
    reset();
}

initialize();
