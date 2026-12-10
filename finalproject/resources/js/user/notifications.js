import api from './api';
import { createIcons, Bell, ClipboardList, HeartPulse, HandHeart, Package, LockKeyhole } from 'lucide';

const bell = document.querySelector('#notification-bell');
const page = document.querySelector('#notification-page');
const menu = bell.querySelector('#bell-menu');
const toggle = bell.querySelector('#bell-toggle');
const badge = bell.querySelector('#bell-count');
const filter = page?.querySelector('select');
const pager = page?.querySelector('nav');
const icons = { Bell, ClipboardList, HeartPulse, HandHeart, Package, LockKeyhole };
let number = 1;
let revision = 0;
let writing = false;

function showCount(count) {
    badge.hidden = count === 0;
    badge.textContent = count;
    toggle.setAttribute('aria-label', 'الإشعارات غير المقروءة: ' + count);
    if (page) page.querySelector('#page-unread').textContent = 'غير المقروءة: ' + count;
}

function presentation(item) {
    const id = item.message.match(/(?:#|رقم )(\d{1,19})(?!\d)/u)?.[1];
    const destination = (detail, history) => id ? detail.replace(/0$/, id) : history;
    switch (item.type) {
        case 'order': return ['package', destination(bell.dataset.orderDetail, bell.dataset.order)];
        case 'donation': return ['hand-heart', bell.dataset.donation];
        case 'bite_report': return ['heart-pulse', destination(bell.dataset.biteDetail, bell.dataset.report)];
        case 'creature_report': return ['clipboard-list', destination(bell.dataset.creatureDetail, bell.dataset.report)];
        default:
            if (['Order Status Updated', 'Payment Confirmed'].includes(item.title)) return ['package', bell.dataset.order];
            if (item.title === 'أمان الحساب') return ['lock-keyhole', bell.dataset.profile];
            return ['bell', null];
    }
}

function relativeTime(date) {
    const minutes = Math.round((date.getTime() - Date.now()) / 60000);
    const fmt = new Intl.RelativeTimeFormat('ar', { numeric: 'auto' });
    if (Math.abs(minutes) < 60) return fmt.format(minutes, 'minute');
    if (Math.abs(minutes) < 1440) return fmt.format(Math.round(minutes / 60), 'hour');
    return fmt.format(Math.round(minutes / 1440), 'day');
}

function row(item) {
    const [icon, url] = presentation(item);
    const button = document.createElement('button');
    button.type = 'button';
    button.disabled = item.is_read && !url;
    button.className = 'grid w-full gap-1 rounded-lg border border-border p-3 text-start ' +
        (item.is_read ? 'bg-surface' : 'bg-accent-soft');
    const heading = document.createElement('strong');
    heading.className = 'flex items-center gap-2';
    const symbol = document.createElement('i');
    symbol.dataset.lucide = icon;
    symbol.className = 'size-4 shrink-0';
    heading.append(symbol, item.title);
    const body = document.createElement('span');
    body.textContent = item.message;
    const time = document.createElement('time');
    const date = new Date(item.created_at);
    time.dateTime = item.created_at;
    time.title = date.toLocaleString('ar');
    time.className = 'text-xs text-muted';
    time.textContent = relativeTime(date) + (item.is_read ? '' : ' · غير مقروء');
    button.append(heading, body, time);
    button.addEventListener('click', () => {
        if (!item.is_read) mutate('/notifications/' + item.id + '/read', url);
        else if (url) location.assign(url);
    });
    return button;
}

function render(list, items, empty) {
    list.replaceChildren(...items.map(row));
    if (!items.length) list.textContent = empty;
    createIcons({ icons, root: list });
}

function failure(list) {
    const retry = document.createElement('button');
    retry.type = 'button';
    retry.textContent = 'تعذر التحميل. إعادة المحاولة';
    retry.addEventListener('click', refresh);
    list.replaceChildren(retry);
}

async function refresh() {
    const version = ++revision;
    const recent = !menu.hidden;
    const bellList = bell.querySelector('#bell-list');
    if (recent) bellList.textContent = 'جارٍ التحميل…';
    const header = api.get('/notifications/' + (recent ? 'latest' : 'unread-count')).then(({ data }) => {
        if (version !== revision) return;
        showCount(data.data.unread_count);
        if (recent) render(bellList, data.data.notifications, 'لا توجد إشعارات جديدة');
    }).catch(() => {
        if (version !== revision) return;
        if (recent) failure(bellList);
        if (page) page.querySelector('#page-unread').textContent = 'تعذر تحميل عدد الإشعارات.';
    });
    if (page) {
        const list = page.querySelector('#notification-list');
        pager.hidden = true;
        list.textContent = 'جارٍ التحميل…';
        try {
            const params = { page: number, per_page: 10 };
            if (filter.value === 'unread') params.is_read = 0;
            const { data } = await api.get('/notifications', { params });
            if (version !== revision) return;
            const result = data.data;
            if (number > result.last_page) {
                number = result.last_page;
                return refresh();
            }
            render(list, result.data, 'لا توجد إشعارات لعرضها حاليًا.');
            pager.hidden = result.last_page <= 1;
            pager.querySelector('#previous-page').disabled = number <= 1;
            pager.querySelector('#next-page').disabled = number >= result.last_page;
            pager.querySelector('#page-number').textContent = number + ' / ' + result.last_page;
        } catch {
            if (version === revision) failure(list);
        }
    }
    await header;
}

async function mutate(path, url) {
    if (writing) return;
    writing = true;
    try {
        await api.patch(path);
        if (url) location.assign(url);
        else await refresh();
    } catch {
        window.alert('تعذر تحديث الإشعارات. يرجى إعادة المحاولة.');
    } finally {
        writing = false;
    }
}

function setOpen(open) {
    menu.hidden = !open;
    toggle.setAttribute('aria-expanded', String(open));
    if (open) refresh();
}
if (!sessionStorage.getItem('user_token')) {
    if (page) location.replace('/login');
} else {
    bell.hidden = false;
    toggle.addEventListener('click', () => setOpen(menu.hidden));
    document.addEventListener('click', event => {
        if (!menu.hidden && !bell.contains(event.target)) setOpen(false);
    });
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && !menu.hidden) { setOpen(false); toggle.focus(); }
    });
    document.querySelectorAll('[data-read-all]').forEach(button =>
        button.addEventListener('click', () => mutate('/notifications/mark-all-as-read')));
    filter?.addEventListener('change', () => { number = 1; refresh(); });
    pager?.querySelector('#previous-page').addEventListener('click', () => { number--; refresh(); });
    pager?.querySelector('#next-page').addEventListener('click', () => { number++; refresh(); });
    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) refresh();
    });
    window.addEventListener('pageshow', event => { if (event.persisted) refresh(); });
    refresh();
}
