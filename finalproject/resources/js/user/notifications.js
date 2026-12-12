import api from './api';
import { createIcons, Bell, ClipboardList, HeartPulse, HandHeart, Package, Trash2, LockKeyhole } from 'lucide';

const bell = document.querySelector('#notification-bell');
const page = document.querySelector('#notification-page');
const menu = bell.querySelector('#bell-menu');
const toggle = bell.querySelector('#bell-toggle');
const badge = bell.querySelector('#bell-count');
const filter = page?.querySelector('select');
const pager = page?.querySelector('nav');
const icons = { Bell, ClipboardList, HeartPulse, HandHeart, Package, Trash2, LockKeyhole };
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

async function openReply(item) {
    const dialog = document.querySelector('#contact-reply');
    const details = dialog.querySelector('[data-details]');
    const id = item.message.match(/contact message #(\d+)\.?$/i)?.[1];
    const version = ++replyVersion;
    details.textContent = 'جارٍ التحميل…';
    dialog.showModal();
    try {
        if (!id) throw new Error();
        const { data } = await api.get('/contact-messages/' + id);
        if (!active() || version !== replyVersion) return;
        const message = data.data;
        const statuses = { unread: 'غير مقروءة', read: 'مقروءة', replied: 'تم الرد' };
        details.replaceChildren();
        for (const [label, value] of [
            ['رسالتك', message.message], ['رد الإدارة', message.admin_reply || 'لم يُسجّل رد'],
            ['الحالة', statuses[message.status]], ['تاريخ الإرسال', message.created_at],
            ['تاريخ الرد', message.replied_at]
        ]) {
            if (!value) continue;
            const line = document.createElement('p');
            line.textContent = label + ' — ' + (label.startsWith('تاريخ') ? new Date(value).toLocaleString('ar') : value);
            details.append(line);
        }
    } catch {
        if (active() && version === replyVersion) details.textContent = 'تعذّر عرض رسالة الاتصال. قد تكون حُذفت أو غير متاحة حاليًا.';
    }
}

function row(item) {
    const [icon, url] = presentation(item);
    const button = document.createElement('button');
    button.type = 'button';
    const contact = item.type === 'contact_message';
    button.disabled = item.is_read && !url && !contact;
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
    button.addEventListener('click', async () => {
        if (contact) {
            if (item.is_read || await mutate('/notifications/' + item.id + '/read')) await openReply(item);
            return;
        }
        if (!item.is_read) mutate('/notifications/' + item.id + '/read', url);
        else if (url) location.assign(url);
    });
    if (!item.is_read) return button;
    const group = document.createElement('div');
    group.className = 'grid gap-1';
    const unread = document.createElement('button');
    unread.type = 'button';
    unread.textContent = 'تحديد كغير مقروء';
    unread.onclick = () => mutate('/notifications/' + item.id + '/unread');
    const remove = document.createElement('button');
    remove.type = 'button';
    remove.dataset.dismiss = '';
    remove.setAttribute('aria-label', 'حذف الإشعار');
    const iconNode = document.createElement('i');
    iconNode.dataset.lucide = 'trash-2';
    remove.append(iconNode);
    remove.onclick = () => mutate('/notifications/' + item.id, null, true);
    group.append(button, unread, remove);
    return group;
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

const account = sessionStorage.getItem('user_token');
const active = () => account && sessionStorage.getItem('user_token') === account;
let replyVersion = 0;
let loading = false;
let pending = false;
let timer;

async function refresh(countOnly = false) {
    const lightweight = countOnly === true;
    if (!active()) return;
    if (loading) {
        if (!lightweight) { pending = true; revision++; }
        return;
    }
    loading = true;
    try {
        await load(lightweight);
    } finally {
        loading = false;
        if (pending) { pending = false; await refresh(); }
    }
}

async function load(countOnly) {
    const version = ++revision;
    const recent = !countOnly && !menu.hidden;
    const bellList = bell.querySelector('#bell-list');
    if (recent) bellList.textContent = 'جارٍ التحميل…';
    const header = api.get('/notifications/' + (recent ? 'latest' : 'unread-count')).then(({ data }) => {
        if (!active() || version !== revision) return;
        showCount(data.data.unread_count);
        if (recent) render(bellList, data.data.notifications, 'لا توجد إشعارات جديدة');
    }).catch(() => {
        if (!active() || version !== revision) return;
        if (recent) failure(bellList);
        if (page) page.querySelector('#page-unread').textContent = 'تعذر تحميل عدد الإشعارات.';
    });
    if (page && !countOnly) {
        const list = page.querySelector('#notification-list');
        pager.hidden = true;
        list.textContent = 'جارٍ التحميل…';
        try {
            const params = { page: number, per_page: 10 };
            if (filter.value === 'unread') params.is_read = 0;
            const { data } = await api.get('/notifications', { params });
            if (!active() || version !== revision) return;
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
            if (active() && version === revision) failure(list);
        }
    }
    await header;
}

async function mutate(path, url, deleting = false) {
    if (writing || !active()) return false;
    writing = true;
    try {
        const actions = document.querySelectorAll('[data-dismiss], [data-clear-read]');
        actions.forEach(action => action.disabled = true);
        revision++;
        const response = deleting ? await api.delete(path) : await api.patch(path);
        if (!active()) return false;
        if (deleting) window.alert(response.data?.data?.deleted_count === 0 ? 'لا توجد إشعارات مقروءة لحذفها' : 'تم الحذف بنجاح');
        if (url) location.assign(url);
        else await refresh();
        return true;
    } catch (error) {
        if (!active()) return false;
        window.alert(error.response?.status === 409 ? 'يجب قراءة الإشعار قبل حذفه' : 'تعذر تحديث الإشعارات. يرجى إعادة المحاولة.');
    } finally {
        document.querySelectorAll('[data-dismiss], [data-clear-read]').forEach(action => action.disabled = false);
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
    document.querySelectorAll('[data-clear-read]').forEach(button => button.onclick = () => {
        if (window.confirm('هل أنت متأكد من حذف جميع الإشعارات المقروءة من قائمتك؟ ستبقى الإشعارات غير المقروءة دون تغيير.'))
            mutate('/notifications/clear-read', null, true);
    });
    function schedule() {
        clearTimeout(timer);
        if (!active() || document.hidden) return;
        timer = setTimeout(async () => {
            if (!document.hidden && active() && !writing) await refresh(true);
            schedule();
        }, 30000);
    }
    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) refresh();
        schedule();
    });
    schedule();
    window.addEventListener('pageshow', event => { if (event.persisted) refresh(); });
    refresh();
}
