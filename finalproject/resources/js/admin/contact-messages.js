
import api from './api';
import { layoutReady, reflectAppliedFilters } from './layout';

import {
    showSuccess,
    showError,
    confirmAction
} from './alerts';

import {
    renderDonutChart,
    showChartMessage
} from './charts';

import {
    createIcons,
    Mail,
    MailOpen,
    Reply,
    MessageSquare,
    Users,
    CalendarDays,
    Percent,
    Eye,
    Pencil,
    Trash2,
    X
} from 'lucide';


/* =========================================
   Configuration & State
========================================= */

const endpoint = '/contact-messages';

const responseMessages = new Map([
    ['Contact message status updated successfully', 'تم تحديث حالة الرسالة.'],
    ['Reply saved successfully', 'تم حفظ الرد.'],
    ['Reply updated successfully', 'تم تحديث الرد.'],
    ['Contact message deleted successfully', 'تم حذف الرسالة.'],
    ['Cannot change the status of a replied message', 'يتعذّر تغيير حالة رسالة تم الرد عليها.'],
    ['This message has already been replied to', 'تم الرد على هذه الرسالة مسبقًا.'],
    ['This message has not been replied to yet', 'لم يُرسل رد على هذه الرسالة بعد.']
]);


const $ = id => document.getElementById(id);

const filters = $('message-filters');
const tableBody = $('messages-table-body');

const detailsModal = $('message-details-modal');
const replyModal = $('reply-modal');

const messages = new Map();

let currentPage = 1;
let appliedParams = {};

let requestVersion = 0;
let detailsVersion = 0;
let searchTimer;

let currentMessage = null;
let replyMessage = null;

let busy = false;

const statusColors = {
    unread: 'warning',
    read: 'info',
    replied: 'success'
};


/* =========================================
   Helpers
========================================= */

function element(tag, className = '', text = '') {
    const node = document.createElement(tag);

    node.className = className;
    node.textContent = text ?? '—';

    return node;
}

function responseData(response) {
    if (!response.data.success) {
        throw new Error(
            response.data.message || 'تعذّر إتمام الطلب.'
        );
    }

    return response.data.data;
}

function errorMessage(error) {
    const body = error.response?.data;

    if (body?.errors) {
        return Object.values(body.errors)
            .flat()
            .join(' ');
    }

    return (responseMessages.get(body?.message) ?? body?.message) ||
        error.message ||
        'حدث خطأ غير متوقع.';
}

const labels = new Map([
    ['unread', 'غير مقروء'],
    ['read', 'مقروء'],
    ['replied', 'تم الرد']
]);

function label(value) {
    return labels.get(value) ?? String(value ?? 'غير معروف')
        .replace(/[_-]/g, ' ')
        .replace(/\b\w/g, char => char.toUpperCase());
}

function number(value) {
    return value == null
        ? '—'
        : Number(value).toLocaleString('ar-JO');
}

function date(value) {
    if (!value) return '—';

    const parsed = new Date(value);

    return Number.isNaN(parsed.getTime())
        ? '—'
        : parsed.toLocaleString('ar-JO', {
            year: 'numeric',
            month: 'short',
            day: 'numeric',
            hour: '2-digit',
            minute: '2-digit'
        });
}

function refreshIcons() {
    createIcons({
        icons: {
            Mail, MailOpen, Reply, MessageSquare,
            Users, CalendarDays, Percent,
            Eye, Pencil, Trash2, X
        }
    });
}

function hasReply(item) {
    return item.admin_reply != null ||
        item.status === 'replied';
}

function statusBadge(status) {
    return element(
        'span',
        `status-badge status-${statusColors[status] || 'neutral'}`,
        label(status)
    );
}

function cell(row, value) {
    const td = document.createElement('td');

    if (value instanceof Node) {
        td.appendChild(value);
    } else {
        td.textContent = value ?? '—';
    }

    row.appendChild(td);
}

function actionButton(action, icon, title, id) {
    const button = element(
        'button',
        `table-action table-action-${action}`
    );

    button.type = 'button';
    button.dataset.action = action;
    button.dataset.id = String(id);

    button.title = title;
    button.setAttribute('aria-label', title);

    const iconNode = element('i', 'h-4 w-4');

    iconNode.dataset.lucide = icon;

    button.appendChild(iconNode);

    return button;
}


/* =========================================
   Contact Message Statistics
========================================= */

async function loadStatistics() {
    let data;

    try {
        const response = await api.get(
            `${endpoint}/statistics`
        );

        data = responseData(response);

        document.querySelectorAll('[data-message-stat]')
            .forEach(card => {
                const key = card.dataset.messageStat;

                card.textContent =
                    key === 'reply_rate'
                        ? `${number(data[key])}%`
                        : number(data[key]);
            });

    } catch (error) {
        document.querySelectorAll('[data-message-stat]')
            .forEach(card => card.textContent = '—');

        showChartMessage(
            'message-status-chart',
            'تعذّر تحميل إحصاءات الرسائل.'
        );

        showChartMessage(
            'message-reply-chart',
            'تعذّر تحميل إحصاءات الردود.'
        );

        console.error(error);
        return;
    }

    const charts = [
        {
            id: 'message-status-chart',

            labels: [
                'غير مقروء',
                'مقروء',
                'تم الرد'
            ],

            values: [
                Number(data.unread_messages),
                Number(data.read_messages),
                Number(data.replied_messages)
            ]
        },
        {
            id: 'message-reply-chart',

            labels: [
                'تم الرد',
                'بانتظار الرد'
            ],

            values: [
                Number(data.replied_messages),
                Number(data.unanswered_messages)
            ]
        }
    ];

    await Promise.allSettled(
        charts.map(async chart => {
            try {
                await renderDonutChart(
                    chart.id,
                    chart.labels,
                    chart.values
                );
            } catch (error) {
                showChartMessage(
                    chart.id,
                    'تعذّر عرض الرسم البياني.'
                );

                console.error(error);
            }
        })
    );
}


/* =========================================
   Filters
========================================= */

function readFilters() {
    const params = {};

    for (const [key, value] of new FormData(filters)) {
        const clean = String(value).trim();

        if (clean !== '') {
            params[key] = clean;
        }
    }

    return params;
}

function validateFilters() {
    const from = $('message-date-from').value;
    const to = $('message-date-to').value;

    if (from && to && to < from) {
        showError(
            'يجب أن يكون تاريخ الانتهاء في تاريخ البدء أو بعده.'
        );

        return false;
    }

    return true;
}


/* =========================================
   Fetch Messages
========================================= */

function tableState(message) {
    const row = document.createElement('tr');

    const td = element('td', 'table-state', message);

    td.colSpan = 7;

    row.appendChild(td);
    tableBody.replaceChildren(row);
}

async function loadMessages(page = 1) {
    reflectAppliedFilters(filters, appliedParams);
    const version = ++requestVersion;

    messages.clear();

    tableState('جارٍ تحميل الرسائل…');

    $('messages-pagination').replaceChildren();

    $('messages-pagination-info').textContent =
        'جارٍ التحميل…';

    try {
        const response = await api.get(endpoint, {
            params: {
                ...appliedParams,
                page
            }
        });

        if (version !== requestVersion) return;

        const data = responseData(response);

        if (page > data.last_page) {
            return loadMessages(
                Math.max(1, data.last_page)
            );
        }

        currentPage = data.current_page;

        data.data.forEach(item => {
            messages.set(String(item.id), item);
        });

        renderTable(data.data);
        renderPagination(data);

    } catch (error) {
        if (version !== requestVersion) return;

        tableState(errorMessage(error));

        $('messages-pagination-info').textContent =
            'تعذّر إتمام الطلب';

        const retry = element(
            'button',
            'btn-secondary',
            'إعادة المحاولة'
        );

        retry.type = 'button';

        retry.addEventListener('click', () => {
            loadMessages(page);
        });

        $('messages-pagination').appendChild(retry);
    }
}


/* =========================================
   Render Messages Table
========================================= */

function renderTable(items) {
    tableBody.replaceChildren();

    if (!items.length) {
        tableState('لا توجد رسائل مطابقة.');
        return;
    }

    items.forEach(item => {
        const row = document.createElement('tr');

        if (item.status === 'unread') {
            row.classList.add('contact-unread-row');
        }

        cell(row, `#${item.id}`);

        // Sender Information

        const sender = element(
            'div',
            'table-user-name',
            item.name
        );

        sender.appendChild(
            element(
                'span',
                'table-subtitle',
                item.email
            )
        );

        if (item.user?.deleted_at) {
            sender.appendChild(
                element(
                    'span',
                    'table-subtitle text-danger',
                    'حساب محذوف'
                )
            );
        }

        cell(row, sender);

        // Message Preview

        cell(
            row,
            element(
                'p',
                'contact-message-excerpt',
                item.message
            )
        );

        cell(row, statusBadge(item.status));

        cell(row, date(item.created_at));

        cell(row, date(item.replied_at));

        // Actions

        const actions = element('div', 'table-actions');

        actions.appendChild(
            actionButton(
                'view',
                'eye',
                'عرض الرسالة',
                item.id
            )
        );

        // Only unread and read messages can change status.

        if (!hasReply(item)) {
            actions.appendChild(
                actionButton(
                    'status',

                    item.status === 'unread'
                        ? 'mail-open'
                        : 'mail',

                    item.status === 'unread'
                        ? 'تحديد كمقروء'
                        : 'تحديد كغير مقروء',

                    item.id
                )
            );
        }

        // Reply or Edit Reply

        actions.appendChild(
            actionButton(
                'reply',

                hasReply(item)
                    ? 'pencil'
                    : 'reply',

                hasReply(item)
                    ? 'تعديل الرد'
                    : 'الرد على الرسالة',

                item.id
            )
        );

        actions.appendChild(
            actionButton(
                'delete',
                'trash-2',
                'حذف الرسالة',
                item.id
            )
        );

        cell(row, actions);

        tableBody.appendChild(row);
    });

    refreshIcons();
}


/* =========================================
   Pagination
========================================= */

function renderPagination(data) {
    const container = $('messages-pagination');

    container.replaceChildren();

    $('messages-pagination-info').textContent =
        `عرض الرسائل من ${number(data.from ?? 0)} إلى ${number(data.to ?? 0)} ` +
        `من أصل ${number(data.total)}`;

    if (!data.total) return;

    function addButton(text, page, disabled, active = false) {
        const button = element(
            'button',
            `pagination-button${active ? ' active' : ''}`,
            text
        );

        button.type = 'button';
        button.disabled = disabled;

        if (active) {
            button.setAttribute('aria-current', 'page');
        }

        button.addEventListener('click', () => {
            loadMessages(page);
        });

        container.appendChild(button);
    }

    addButton(
        'السابق',
        currentPage - 1,
        currentPage <= 1
    );

    const start = Math.max(
        1,
        Math.min(currentPage - 2, data.last_page - 4)
    );

    const end = Math.min(data.last_page, start + 4);

    for (let i = start; i <= end; i++) {
        addButton(
            String(i),
            i,
            i === currentPage,
            i === currentPage
        );
    }

    addButton(
        'التالي',
        currentPage + 1,
        currentPage >= data.last_page
    );
}


/* =========================================
   Message Details
========================================= */

function detailField(title, value) {
    const field = element('div', 'detail-field');

    field.appendChild(
        element('p', 'detail-label', title)
    );

    field.appendChild(
        value instanceof Node
            ? value
            : element('p', 'detail-value', value ?? '—')
    );

    return field;
}

function renderMessageDetails(item) {
    const content = $('message-details-content');

    content.replaceChildren();

    const grid = element('div', 'details-grid');

    const fields = [
        ['معرّف الرسالة', `#${item.id}`],
        ['معرّف المستخدم', item.user_id],
        ['اسم المرسل', item.name],
        ['عنوان البريد الإلكتروني', item.email],
        ['الحالة', statusBadge(item.status)],
        ['تاريخ الاستلام', date(item.created_at)],
        ['آخر تحديث', date(item.updated_at)],
        ['تاريخ الرد', date(item.replied_at)],

        [
            'حالة الحساب',
            item.user
                ? item.user.deleted_at
                    ? 'محذوف'
                    : 'نشط'
                : 'غير متاح'
        ]
    ];

    fields.forEach(([title, value]) => {
        grid.appendChild(
            detailField(title, value)
        );
    });

    content.appendChild(grid);

    // Original User Message

    content.append(
        element(
            'h3',
            'mb-3 mt-5 font-semibold text-heading',
            'رسالة المستخدم'
        ),

        element(
            'div',
            'contact-message-content',
            item.message
        )
    );

    // Existing Administration Reply

    content.appendChild(
        element(
            'h3',
            'mb-3 mt-5 font-semibold text-heading',
            'رد الإدارة'
        )
    );

    if (item.admin_reply != null) {
        content.appendChild(
            element(
                'div',
                'contact-reply-content',
                item.admin_reply
            )
        );
    } else {
        content.appendChild(
            element(
                'div',
                'article-empty-state',
                'لم يُرسل رد بعد.'
            )
        );
    }

    $('details-reply-label').textContent =
        hasReply(item) ? 'تعديل الرد' : 'الرد';

    $('reply-from-details').disabled = false;
}

async function viewMessage(id) {
    const version = ++detailsVersion;

    currentMessage = null;

    $('reply-from-details').disabled = true;

    const content = $('message-details-content');

    content.textContent =
        'جارٍ تحميل تفاصيل الرسالة…';

    detailsModal.showModal();

    try {
        const response = await api.get(
            `${endpoint}/${id}`
        );

        if (
            version !== detailsVersion ||
            !detailsModal.open
        ) return;

        currentMessage = responseData(response);

        renderMessageDetails(currentMessage);

    } catch (error) {
        if (
            version !== detailsVersion ||
            !detailsModal.open
        ) return;

        content.textContent = errorMessage(error);
    }
}


/* =========================================
   Update Read / Unread Status
========================================= */

async function toggleStatus(item) {
    if (busy || hasReply(item)) return;

    const status =
        item.status === 'unread'
            ? 'read'
            : 'unread';

    busy = true;

    try {
        const response = await api.patch(
            `${endpoint}/${item.id}/status`,
            { status }
        );

        responseData(response);

        showSuccess(responseMessages.get(response.data.message) ?? response.data.message);

        await refreshPage();

    } catch (error) {
        showError(errorMessage(error));

        // Reload in case another admin changed the message.
        await refreshPage();

    } finally {
        busy = false;
    }
}


/* =========================================
   Reply Character Counter
========================================= */

function updateReplyCounter() {
    $('reply-counter').textContent =
        `${number($('admin-reply').value.length)} ` +
        '/ ١٠٬٠٠٠ حرف';
}

function setReplyError(error = null) {
    const box = $('reply-error');

    box.hidden = !error;

    box.textContent =
        error ? errorMessage(error) : '';
}


/* =========================================
   Open Reply Modal
========================================= */

async function openReply(id) {
    if (busy) return;

    busy = true;

    try {
        // Retrieve latest message before editing.
        const response = await api.get(
            `${endpoint}/${id}`
        );

        const item = responseData(response);

        replyMessage = item;

        $('reply-form').reset();

        setReplyError();

        $('reply-modal-title').textContent =
            hasReply(item)
                ? 'تعديل الرد'
                : 'الرد على الرسالة';

        $('save-reply').textContent =
            hasReply(item)
                ? 'حفظ التغييرات'
                : 'إرسال الرد';

        $('reply-recipient').textContent =
            `\u2068${item.name}\u2069 — \u2068${item.email}\u2069`;

        $('reply-original-message').textContent =
            item.message;

        $('admin-reply').value =
            item.admin_reply ?? '';

        updateReplyCounter();

        if (detailsModal.open) {
            detailsModal.close();
        }

        replyModal.showModal();

    } catch (error) {
        showError(errorMessage(error));

    } finally {
        busy = false;
    }
}


/* =========================================
   Send / Update Reply
========================================= */

async function saveReply(event) {
    event.preventDefault();

    if (busy || !replyMessage) return;

    const adminReply =
        $('admin-reply').value.trim();

    if (!adminReply) {
        setReplyError(
            new Error('محتوى الرد مطلوب.')
        );

        return;
    }

    if (adminReply.length > 10000) {
        setReplyError(
            new Error(
                'يجب ألا يتجاوز الرد ١٠٬٠٠٠ حرف.'
            )
        );

        return;
    }

    const editing = hasReply(replyMessage);

    if (
        editing &&
        adminReply === replyMessage.admin_reply
    ) {
        replyModal.close();
        return;
    }

    const button = $('save-reply');

    busy = true;

    button.disabled = true;
    button.textContent = 'جارٍ الحفظ…';

    setReplyError();

    try {
        const url =
            `${endpoint}/${replyMessage.id}/reply`;

        const payload = {
            admin_reply: adminReply
        };

        // POST for a new reply.
        // PATCH for an existing reply.

        const response = editing

            ? await api.patch(url, payload)

            : await api.post(url, payload);

        responseData(response);

        replyModal.close();

        showSuccess(responseMessages.get(response.data.message) ?? response.data.message);

        await refreshPage();

    } catch (error) {
        setReplyError(error);

    } finally {
        busy = false;

        button.disabled = false;

        button.textContent = editing
            ? 'حفظ التغييرات'
            : 'إرسال الرد';
    }
}


/* =========================================
   Delete Contact Message
========================================= */

async function deleteMessage(item) {
    if (busy) return;

    busy = true;

    try {
        const confirmed = await confirmAction(

            'حذف رسالة التواصل؟',

            `هل تريد حذف الرسالة رقم ${item.id} من \u2068${item.name}\u2069 مع ردّها؟`,

            'نعم، احذف'
        );

        if (!confirmed) return;

        const response = await api.delete(
            `${endpoint}/${item.id}`
        );

        responseData(response);

        showSuccess(responseMessages.get(response.data.message) ?? response.data.message);

        await refreshPage();

    } catch (error) {
        showError(errorMessage(error));

    } finally {
        busy = false;
    }
}


/* =========================================
   Refresh Page
========================================= */

async function refreshPage(page = currentPage) {
    await Promise.allSettled([
        loadMessages(page),
        loadStatistics()
    ]);
}


/* =========================================
   Events
========================================= */

function registerEvents() {

    // Search & Filters

    filters.addEventListener('submit', event => {
        event.preventDefault();

        clearTimeout(searchTimer);

        if (!validateFilters()) return;

        appliedParams = readFilters();

        loadMessages(1);
    });

    filters.addEventListener('reset', () => {
        clearTimeout(searchTimer);

        setTimeout(() => {
            appliedParams = readFilters();
            loadMessages(1);
        }, 0);
    });

    $('message-search').addEventListener('input', () => {
        clearTimeout(searchTimer);

        searchTimer = setTimeout(() => {
            filters.requestSubmit();
        }, 400);
    });


    // Table Actions

    tableBody.addEventListener('click', event => {
        const button = event.target.closest(
            '[data-action][data-id]'
        );

        if (!button || button.disabled || busy) return;

        const item = messages.get(button.dataset.id);

        if (!item) return;

        switch (button.dataset.action) {

            case 'view':
                if (!detailsModal.open) {
                    viewMessage(item.id);
                }
                break;

            case 'status':
                toggleStatus(item);
                break;

            case 'reply':
                openReply(item.id);
                break;

            case 'delete':
                deleteMessage(item);
                break;
        }
    });


    // Reply Form

    $('reply-form')
        .addEventListener('submit', saveReply);

    $('admin-reply')
        .addEventListener('input', updateReplyCounter);

    $('reply-from-details')
        .addEventListener('click', () => {

            if (currentMessage && !busy) {
                openReply(currentMessage.id);
            }

        });


    // Close Modals

    document.querySelectorAll('[data-close-dialog]')
        .forEach(button => {

            button.addEventListener('click', () => {

                if (busy) return;

                const dialog = $(button.dataset.closeDialog);

                dialog.close();

            });
        });

    detailsModal.addEventListener('cancel', event => {
        if (busy) event.preventDefault();
    });

    replyModal.addEventListener('cancel', event => {
        if (busy) event.preventDefault();
    });

    detailsModal.addEventListener('close', () => {
        detailsVersion++;

        currentMessage = null;
    });

    replyModal.addEventListener('close', () => {
        replyMessage = null;
    });
}


/* =========================================
   Initialization
========================================= */

async function initializeContactMessages() {
    if (!(await layoutReady)) return;

    registerEvents();
    refreshIcons();

    appliedParams = readFilters();

    await refreshPage(1);
}

initializeContactMessages();
