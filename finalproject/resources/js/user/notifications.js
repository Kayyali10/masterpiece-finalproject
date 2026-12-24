import api from './api';
import { createIcons, Bell, ClipboardList, HeartPulse, HandHeart, Package, Trash2, LockKeyhole, Mail, UserPlus } from 'lucide';

const bell = document.querySelector('#notification-bell');
const page = document.querySelector('#notification-page');
const menu = bell.querySelector('#bell-menu');
const toggle = bell.querySelector('#bell-toggle');
const badge = bell.querySelector('#bell-count');
const en=document.documentElement.lang==='en',t=(ar,eng)=>en?eng:ar;
const icons = { Bell, ClipboardList, HeartPulse, HandHeart, Package, Trash2, LockKeyhole, Mail, UserPlus };
let revision = 0;
let writing = false;

function showCount(count) {
    const changed=badge.textContent!==String(count);
    badge.hidden = count === 0;
    badge.textContent = count;
    toggle.setAttribute('aria-label', t('الإشعارات غير المقروءة: ','Unread notifications: ') + count);
    document.querySelectorAll('[data-account-unread]').forEach(node=>{node.hidden=count===0;node.textContent=new Intl.NumberFormat(en?'en-JO':'ar-JO').format(count)});
    center?.count(count);
    if(changed&&!matchMedia('(prefers-reduced-motion:reduce)').matches){
        for(const node of [badge,...document.querySelectorAll('[data-account-unread],#page-unread')])if(!node.hidden)node.animate([{transform:'scale(1)'},{transform:'scale(1.08)'},{transform:'scale(1)'}],{duration:250});
    }
}

function presentation(item) {
    const id = item.message.match(/(?:#|رقم )(\d{1,19})(?!\d)/u)?.[1];
    const destination = (detail, history) => id ? detail.replace(/0$/, id) : history;
    switch (item.type) {
        case 'order': return ['package', destination(bell.dataset.orderDetail, bell.dataset.order)];
        case 'donation': return ['hand-heart', bell.dataset.donation];
        case 'bite_report': return ['heart-pulse', destination(bell.dataset.biteDetail, bell.dataset.report)];
        case 'creature_report': return ['clipboard-list', destination(bell.dataset.creatureDetail, bell.dataset.report)];
        case 'contact_message': return ['mail', null];
        case 'new_user': return ['user-plus', null];
        default:
            if (['Order Status Updated', 'Payment Confirmed'].includes(item.title)) return ['package', bell.dataset.order];
            if (item.title === 'أمان الحساب') return ['lock-keyhole', bell.dataset.profile];
            return ['bell', null];
    }
}

function relativeTime(date) {
    const minutes = Math.round((date.getTime() - Date.now()) / 60000);
    const fmt = new Intl.RelativeTimeFormat(en?'en':'ar', { numeric: 'auto' });
    if (Math.abs(minutes) < 60) return fmt.format(minutes, 'minute');
    if (Math.abs(minutes) < 1440) return fmt.format(Math.round(minutes / 60), 'hour');
    return fmt.format(Math.round(minutes / 1440), 'day');
}

async function openReply(item) {
    const dialog = document.querySelector('#contact-reply');
    const details = dialog.querySelector('[data-details]');
    const id = item.message.match(/contact message #(\d+)\.?$/i)?.[1];
    const version = ++replyVersion;
    details.textContent = t('جارٍ التحميل…','Loading…');
    dialog.showModal();
    try {
        if (!id) throw new Error();
        const { data } = await api.get('/contact-messages/' + id);
        if (!active() || version !== replyVersion) return;
        const message = data.data;
        const statuses = { unread: t('غير مقروءة','Unread'), read: t('مقروءة','Read'), replied: t('تم الرد','Replied') };
        details.replaceChildren();
        for (const [label, value] of [
            [t('رسالتك','Your message'), message.message], [t('رد الإدارة','Admin reply'), message.admin_reply || t('لم يُسجّل رد','No reply recorded')],
            [t('الحالة','Status'), statuses[message.status]], [t('تاريخ الإرسال','Sent date'), message.created_at],
            [t('تاريخ الرد','Reply date'), message.replied_at]
        ]) {
            if (!value) continue;
            const line = document.createElement('p');
            line.textContent = label + ' — ' + (/^(تاريخ|Sent date|Reply date)/.test(label) ? new Date(value).toLocaleString(en?'en-JO':'ar-JO') : value);
            details.append(line);
        }
    } catch {
        if (active() && version === replyVersion) details.textContent = t('تعذّر عرض رسالة الاتصال. قد تكون حُذفت أو غير متاحة حاليًا.','This contact message is unavailable or may have been deleted.');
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
    time.title = date.toLocaleString(en?'en-JO':'ar-JO');
    time.className = 'text-xs text-muted';
    time.textContent = relativeTime(date) + (item.is_read ? '' : t(' · غير مقروء',' · Unread'));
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
    unread.textContent = t('تحديد كغير مقروء','Mark unread');
    unread.onclick = () => mutate('/notifications/' + item.id + '/unread');
    const remove = document.createElement('button');
    remove.type = 'button';
    remove.dataset.dismiss = '';
    remove.setAttribute('aria-label', t('حذف الإشعار','Dismiss notification'));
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
    retry.textContent = t('تعذر التحميل. إعادة المحاولة','Unable to load. Try again');
    retry.addEventListener('click', refresh);
    list.replaceChildren(retry);
}

const account = sessionStorage.getItem('user_token');
const active = () => account && sessionStorage.getItem('user_token') === account;
let replyVersion = 0;
let loading = false;
let pending = false;
let timer;
const center=page?(await import('./notification-center')).default({page,active,refresh,mutate,bulk,presentation,relativeTime,openReply}):null;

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
    if (recent) bellList.textContent = t('جارٍ التحميل…','Loading…');
    const header = api.get('/notifications/' + (recent ? 'latest' : 'unread-count')).then(({ data }) => {
        if (!active() || version !== revision) return;
        showCount(data.data.unread_count);
        if (recent) render(bellList, data.data.notifications, t('لا توجد إشعارات جديدة','No notifications'));
    }).catch(() => {
        if (!active() || version !== revision) return;
        if (recent) failure(bellList);
        center?.countFailure();
    });
    if (center && !countOnly) {
        center.begin();
        try {
            const { data } = await api.get('/notifications', { params:center.params() });
            if (!active() || version !== revision) return;
            if(!center.render(data.data))pending=true;
        } catch {
            if (active() && version === revision) center.failure();
        }
    }
    await header;
}

async function mutate(path, url, deleting = false) {
    return perform([{path,deleting}],url);
}

async function bulk(ids,action){
    if(!ids.length||ids.length>10)return false;
    return perform(ids.map(id=>({path:'/notifications/'+id+(action==='read'?'/read':''),deleting:action==='dismiss'})));
}

async function perform(operations,url){
    if (writing || !active()) return false;
    const focused=document.activeElement;
    writing = true;
    center?.setWriting(true);
    let completed=0,failed=0,conflict=false;
    try {
        const actions = bell.querySelectorAll('[data-read-all], [data-clear-read]');
        actions.forEach(action => action.disabled = true);
        bell.querySelector('#bell-list').inert=true;
        revision++;
        for(const {path,deleting}of operations){
            if(!active())return false;
            try{
                const response=deleting?await api.delete(path):await api.patch(path);
                if(!active())return false;
                completed++;
                if(path==='/notifications/mark-all-as-read')center?.markAll();
                const id=path.match(/^\/notifications\/(\d+)(?:\/(?:read|unread))?$/)?.[1];
                if(id&&deleting)center?.dismiss(Number(id));
                else if(id)center?.patch(response.data.data);
            }catch(error){failed++;conflict ||= error.response?.status===409}
        }
        if(!active())return false;
        if(url&&completed&&!failed)location.assign(url);
        else await refresh();
        const message=failed?(conflict?t('يجب قراءة الإشعار قبل حذفه.','Read the notification before dismissing it.'):t('تعذّر تحديث بعض الإشعارات.','Some notifications could not be updated.'))+(completed?t(' تم تحديث ',' Updated ')+completed+t(' إشعار.',' notification(s).'):''):t('تم تحديث الإشعارات بنجاح.','Notifications updated successfully.');
        if(center)center.notice(message,failed?'error':'success');
        else if(failed||operations.some(item=>item.deleting))window.alert(message);
        return failed===0;
    } finally {
        bell.querySelectorAll('[data-read-all], [data-clear-read]').forEach(action => action.disabled = false);
        bell.querySelector('#bell-list').inert=false;
        writing = false;
        center?.setWriting(false);
        if(center){
            if(focused?.isConnected&&!focused.closest('.nt-dismissed'))focused.focus({preventScroll:true});
            else page.querySelector('#nt-status').focus({preventScroll:true});
        }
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
    document.querySelectorAll('[data-clear-read]').forEach(button => button.onclick = () => {
        if (window.confirm(t('هل تريد حذف جميع إشعارات حسابك المقروءة، بما فيها خارج هذه الصفحة والتصفية؟ ستبقى غير المقروءة دون تغيير.','Dismiss all read notifications in your account, including outside this page and filter? Unread notifications will remain.')))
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
