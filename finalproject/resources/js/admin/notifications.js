
import api from './api';

import { showError } from './alerts';

import {
    createIcons,
    Users,
    ClipboardList,
    HeartPulse,
    HandHeart,
    Trash2,
    Mail,
    Bell
} from 'lucide';


/* =========================================
   Configuration
========================================= */

const POLLING_INTERVAL = 15000;

const notificationTitles = new Map([
    ['New Bite Report', 'بلاغ لدغة جديد'],
    ['New Creature Report', 'بلاغ عن كائن جديد'],
    ['New Contact Message', 'رسالة تواصل جديدة'],
    ['New Order', 'طلب جديد'],
    ['Order Cancelled', 'إلغاء طلب'],
    ['Low Product Stock', 'انخفاض مخزون منتج']
]);

const notificationIcons = {

    new_user: 'users',
    creature_report: 'clipboard-list',
    bite_report: 'heart-pulse',
    donation: 'hand-heart',
    contact_message: 'mail',
    system: 'bell'

};


/* =========================================
   Initialize Notifications
========================================= */

export function initializeNotifications() {

    // HTML Elements
    const wrapper = document.getElementById(
        'notification-wrapper'
    );

    const toggle = document.getElementById(
        'notification-toggle'
    );

    const dropdown = document.getElementById(
        'notification-dropdown'
    );

    const closeButton = document.getElementById(
        'notification-close'
    );

    const badge = document.getElementById(
        'notification-badge'
    );

    const unreadText = document.getElementById(
        'notification-unread-text'
    );

    const notificationList = document.getElementById(
        'notification-list'
    );

    const loadingState = document.getElementById(
        'notification-loading'
    );

    const emptyState = document.getElementById(
        'notification-empty'
    );

    const errorState = document.getElementById(
        'notification-error'
    );

    const retryButton = document.getElementById(
        'notification-retry'
    );

    const markAllButton = document.getElementById(
        'mark-all-notifications'
    );


    /* =========================================
       State
    ========================================= */

    let unreadCount = 0;

    let hasLoaded = false;

    let isLoading = false;

    let isUpdating = false;

    let refreshRequested = false;

    let stopped = false;

    let pollingTimer = null;


    /* =========================================
       Format Notification Time
    ========================================= */

    function formatTime(value) {

        if (!value) {
            return '';
        }

        const date = new Date(value);

        if (Number.isNaN(date.getTime())) {
            return '';
        }

        const seconds = Math.max(
            0,
            Math.floor((Date.now() - date.getTime()) / 1000)
        );

        const minutes = Math.floor(seconds / 60);
        const hours = Math.floor(minutes / 60);
        const days = Math.floor(hours / 24);

        const formatter = new Intl.RelativeTimeFormat(
            'ar-JO',
            { numeric: 'auto' }
        );

        if (seconds < 60) {
            return 'الآن';
        }

        if (minutes < 60) {
            return formatter.format(-minutes, 'minute');
        }

        if (hours < 24) {
            return formatter.format(-hours, 'hour');
        }

        if (days < 7) {
            return formatter.format(-days, 'day');
        }

        return date.toLocaleDateString('ar-JO', {
            month: 'short',
            day: 'numeric',
            year: 'numeric'
        });

    }


    /* =========================================
       Update Unread Count
    ========================================= */

    function updateUnreadCount(value) {

        unreadCount = Number(value);

        if (
            !Number.isFinite(unreadCount) ||
            unreadCount < 0
        ) {
            unreadCount = 0;
        }

        badge.textContent =
            unreadCount > 99 ? '99+' : unreadCount;

        badge.hidden = unreadCount === 0;

        unreadText.textContent = unreadCount === 0

            ? 'لا توجد إشعارات غير مقروءة.'

            : `عدد الإشعارات غير المقروءة: ${unreadCount.toLocaleString('ar-JO')}`;

        toggle.setAttribute(
            'aria-label',
            `الإشعارات، عدد غير المقروءة: ${unreadCount}`
        );

        markAllButton.disabled =
            unreadCount === 0 || isUpdating;

    }


    /* =========================================
       Display State
    ========================================= */

    function showState(state) {

        loadingState.hidden = state !== 'loading';

        emptyState.hidden = state !== 'empty';

        errorState.hidden = state !== 'error';

        notificationList.hidden = state !== 'list';

    }


    /* =========================================
       Create Notification Element
    ========================================= */

    function createNotificationItem(notification) {

        const isRead = Boolean(notification.is_read);

        const item = document.createElement('button');

        item.type = 'button';

        item.className = 'notification-item';

        item.dataset.notificationId = notification.id;

        item.dataset.isRead = isRead ? 'true' : 'false';

        if (!isRead) {

            item.classList.add('is-unread');

        }


        // Icon Wrapper
        const iconWrapper = document.createElement('div');

        iconWrapper.className = 'notification-icon';

        const icon = document.createElement('i');

        icon.setAttribute(
            'data-lucide',
            notificationIcons[notification.type] || 'bell'
        );

        icon.setAttribute('aria-hidden', 'true');

        icon.className = 'h-5 w-5';

        iconWrapper.appendChild(icon);


        // Notification Content
        const content = document.createElement('div');

        content.className = 'notification-content';


        // Title
        const title = document.createElement('p');

        title.className = 'notification-title';

        title.textContent =
            (notificationTitles.get(notification.title) ?? notification.title) || 'إشعار';


        // Message
        const message = document.createElement('p');

        message.className = 'notification-message';

        const order = notification.message?.match(/^A new order (.+) has been placed\.$/);
        const cancellation = notification.message?.match(/^Order (.+) has been cancelled by the customer\.$/);
        const lowStock = notification.message?.match(/^([\s\S]+) has only (\d+) units remaining\.$/);
        const submission = notification.message?.match(/^A new (bite report|creature report|contact message) #(\d+) has been submitted by ([\s\S]+)\.$/);

        message.textContent = notification.message || '';
        message.dir = 'auto';

        if (order && notification.title === 'New Order') {
            message.textContent = `تم تقديم طلب جديد برقم \u2068${order[1]}\u2069.`;
        } else if (cancellation && notification.title === 'Order Cancelled') {
            message.textContent = `ألغى العميل الطلب رقم \u2068${cancellation[1]}\u2069.`;
        } else if (lowStock && notification.title === 'Low Product Stock') {
            message.textContent = `الكمية المتبقية من \u2068${lowStock[1]}\u2069: ${lowStock[2]}.`;
        } else if (submission && notificationTitles.has(notification.title)) {
            const [, , id, name] = submission;
            message.textContent = `${notificationTitles.get(notification.title)} برقم \u2068${id}\u2069، مقدّم من \u2068${name}\u2069.`;
        }


        // Time
        const time = document.createElement('span');

        time.className = 'notification-time';

        time.textContent = formatTime(
            notification.created_at
        );


        content.append(title, message, time);

        item.append(iconWrapper, content);


        // Unread Dot
        if (!isRead) {

            const dot = document.createElement('span');

            dot.className = 'notification-dot';

            dot.setAttribute('aria-label', 'غير مقروء');

            item.appendChild(dot);

        }

        if (!isRead) return item;
        const row = document.createElement('div');
        const remove = document.createElement('button');
        remove.type = 'button';
        remove.className = 'notification-action';
        remove.dataset.dismiss = notification.id;
        remove.setAttribute('aria-label', 'حذف الإشعار');
        const iconNode = document.createElement('i');
        iconNode.dataset.lucide = 'trash-2';
        remove.append(iconNode);
        remove.onclick = () => dismiss(notification.id);
        row.append(item, remove);
        return row;

    }


    /* =========================================
       Render Notifications
    ========================================= */

    function renderNotifications(notifications) {

        notificationList.replaceChildren();

        if (notifications.length === 0) {

            showState('empty');

            return;

        }

        const fragment = document.createDocumentFragment();

        notifications.forEach(function (notification) {

            fragment.appendChild(
                createNotificationItem(notification)
            );

        });

        notificationList.appendChild(fragment);

        showState('list');


        // Render Icons For Dynamic Elements
        createIcons({

            icons: {
                Trash2,
                Users,
                ClipboardList,
                HeartPulse,
                HandHeart,
                Mail,
                Bell
            }

        });

    }


    /* =========================================
       Handle Authentication Errors
    ========================================= */

    function handleAuthError(error) {

        const status = error.response?.status;

        if (status === 401 || status === 403) {

            stopped = true;

            clearTimeout(pollingTimer);

            sessionStorage.removeItem('admin_token');

            sessionStorage.removeItem('admin_data');

            window.location.replace('/admin/login');

            return true;

        }

        return false;

    }


    /* =========================================
       Fetch Notifications From API
    ========================================= */

    async function refreshNotifications(
        forceList = false
    ) {

        if (stopped) {
            return;
        }

        if (isLoading || isUpdating) {

            if (forceList) {
                refreshRequested = true;
            }

            return;

        }

        isLoading = true;

        const loadList = forceList || !dropdown.hidden;

        try {

            if (loadList) {

                if (!hasLoaded) {

                    showState('loading');

                }

                const response = await api.get(
                    '/notifications/latest'
                );

                const body = response.data;

                if (!body.success) {

                    throw new Error(
                        'تعذّر تحميل الإشعارات.'
                    );

                }

                // Extract notification list
                const notifications = Array.isArray(body.data)

                    ? body.data

                    : body.data?.notifications
                        ?? body.notifications;

                if (!Array.isArray(notifications)) {

                    throw new Error(
                        'Unexpected notification response.'
                    );

                }

                renderNotifications(notifications);

                hasLoaded = true;


                // Latest endpoint may include unread_count
                const count =

                    body.data?.unread_count

                    ?? body.unread_count;

                if (count !== undefined && count !== null) {

                    updateUnreadCount(count);

                    return;

                }

            }


            // Fetch Unread Count
            const response = await api.get(
                '/notifications/unread-count'
            );

            const body = response.data;

            if (!body.success) {

                throw new Error(
                    'Unable to load unread count.'
                );

            }

            const count = typeof body.data === 'number'

                ? body.data

                : body.data?.unread_count
                    ?? body.unread_count
                    ?? body.data?.count
                    ?? body.count;

            if (count === undefined || count === null) {

                throw new Error(
                    'Unexpected unread count response.'
                );

            }

            updateUnreadCount(count);

        } catch (error) {

            if (handleAuthError(error)) {
                return;
            }

            console.error(
                'Notification API error:',
                error.message
            );

            if (!hasLoaded && loadList) {

                showState('error');

                unreadText.textContent =
                    'تعذّر تحميل الإشعارات.';

            }

        } finally {

            isLoading = false;

            if (
                refreshRequested &&
                !isUpdating &&
                !stopped
            ) {

                refreshRequested = false;

                await refreshNotifications(!dropdown.hidden);

            }

        }

    }


    /* =========================================
       Mark Notification As Read
    ========================================= */

    async function markAsRead(id, item) {

        if (
            isUpdating ||
            isLoading ||
            item.dataset.isRead === 'true'
        ) {
            return;
        }

        isUpdating = true;

        item.disabled = true;

        markAllButton.disabled = true;

        try {

            const response = await api.patch(
                `/notifications/${id}/read`
            );

            if (!response.data.success) {

                throw new Error(
                    response.data.message ||
                    'تعذّر تحديد الإشعار كمقروء.'
                );

            }

            item.dataset.isRead = 'true';

            item.classList.remove('is-unread');

            item.querySelector(
                '.notification-dot'
            )?.remove();

            updateUnreadCount(
                Math.max(0, unreadCount - 1)
            );

        } catch (error) {

            if (!handleAuthError(error)) {

                showError(

                    error.response?.data?.message ||

                    'تعذّر تحديد الإشعار كمقروء.'

                );

            }

        } finally {

            isUpdating = false;

            item.disabled = false;

            markAllButton.disabled = unreadCount === 0;

            await refreshNotifications(!dropdown.hidden);

        }

    }


    /* =========================================
       Mark All Notifications As Read
    ========================================= */

    async function markAllAsRead() {

        if (
            isUpdating ||
            isLoading ||
            unreadCount === 0
        ) {
            return;
        }

        isUpdating = true;

        markAllButton.disabled = true;

        try {

            const response = await api.patch(
                '/notifications/mark-all-as-read'
            );

            if (!response.data.success) {

                throw new Error(
                    response.data.message ||
                    'تعذّر تحديد الإشعارات كمقروءة.'
                );

            }

            notificationList.querySelectorAll(
                '.notification-item'
            ).forEach(function (item) {

                item.dataset.isRead = 'true';

                item.classList.remove('is-unread');

                item.querySelector(
                    '.notification-dot'
                )?.remove();

            });

            updateUnreadCount(0);

        } catch (error) {

            if (!handleAuthError(error)) {

                showError(

                    error.response?.data?.message ||

                    'تعذّر تحديث الإشعارات.'

                );

            }

        } finally {

            isUpdating = false;

            markAllButton.disabled = unreadCount === 0;

            await refreshNotifications(!dropdown.hidden);

        }

    }


    /* =========================================
       Dropdown Controls
    ========================================= */

    function closeDropdown() {

        dropdown.hidden = true;

        toggle.setAttribute(
            'aria-expanded',
            'false'
        );

    }

    function openDropdown() {

        dropdown.hidden = false;

        toggle.setAttribute(
            'aria-expanded',
            'true'
        );

        // Close Admin Account Dropdown
        const accountDropdown = document.getElementById(
            'admin-dropdown'
        );

        if (accountDropdown) {

            accountDropdown.open = false;

        }

        refreshNotifications(true);

    }


    toggle.addEventListener('click', function () {

        if (dropdown.hidden) {

            openDropdown();

        } else {

            closeDropdown();

        }

    });


    closeButton.addEventListener('click', function () {

        closeDropdown();

        toggle.focus();

    });


    // Close when clicking outside
    document.addEventListener('click', function (event) {

        if (!wrapper.contains(event.target)) {

            closeDropdown();

        }

    });


    // Close using Escape
    document.addEventListener('keydown', function (event) {

        if (
            event.key === 'Escape' &&
            !dropdown.hidden
        ) {

            closeDropdown();

            toggle.focus();

        }

    });


    /* =========================================
       Notification Click Events
    ========================================= */

    notificationList.addEventListener(
        'click',
        function (event) {

            const item = event.target.closest(
                '[data-notification-id]'
            );

            if (!item) {
                return;
            }

            markAsRead(
                item.dataset.notificationId,
                item
            );

        }
    );


    const clearRead = document.getElementById('clear-read-notifications');
    const feedback = document.getElementById('dismiss-feedback');
    async function dismiss(id) {
        if (isUpdating || stopped) return;
        if (!id && !window.confirm('هل أنت متأكد من حذف جميع الإشعارات المقروءة من قائمتك؟ ستبقى الإشعارات غير المقروءة دون تغيير.')) return;
        isUpdating = true;
        const actions = [clearRead, ...notificationList.querySelectorAll('[data-dismiss]')];
        actions.forEach(action => action.disabled = true);
        feedback.textContent = 'جارٍ الحذف…';
        try {
            const response = await api.delete('/notifications/' + (id || 'clear-read'));
            feedback.textContent = response.data?.data?.deleted_count === 0 ? 'لا توجد إشعارات مقروءة لحذفها' : 'تم الحذف بنجاح';
        } catch (error) {
            feedback.textContent = error.response?.status === 409 ? 'يجب قراءة الإشعار قبل حذفه' : 'تعذر حذف الإشعارات';
        } finally {
            isUpdating = false;
            actions.forEach(action => action.disabled = false);
            await refreshNotifications(true);
        }
    }
    clearRead.onclick = () => dismiss();

    markAllButton.addEventListener(
        'click',
        markAllAsRead
    );


    retryButton.addEventListener('click', function () {

        refreshNotifications(true);

    });


    /* =========================================
       Notification Polling
    ========================================= */

    async function pollNotifications() {

        if (stopped) {
            return;
        }

        if (!document.hidden) {

            await refreshNotifications();

        }

        if (!stopped) {

            pollingTimer = setTimeout(
                pollNotifications,
                POLLING_INTERVAL
            );

        }

    }


    /* =========================================
       Refresh When Returning To The Tab
    ========================================= */

    document.addEventListener(
        'visibilitychange',
        function () {

            if (!document.hidden && !stopped) {

                refreshNotifications(!dropdown.hidden);

            }

        }
    );


    /* =========================================
       Start Notification System
    ========================================= */

    pollNotifications();

}
