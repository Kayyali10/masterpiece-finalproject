
import api from './api';

import { layoutReady } from './layout';

import {
    showSuccess,
    showError,
    confirmAction
} from './alerts';

import {
    createIcons,
    Users,
    UserPlus,
    UserCheck,
    UserX,
    RotateCcw,
    Eye,
    Pencil,
    Trash2,
    ChevronLeft,
    ChevronRight
} from 'lucide';


/* =========================================
   DOM Elements
========================================= */

const responseMessages = new Map([
    ['User created successfully', 'تم إنشاء المستخدم.'],
    ['User updated successfully', 'تم تحديث المستخدم.'],
    ['User deleted successfully', 'تم حذف المستخدم.'],
    ['User restored successfully', 'تمت استعادة المستخدم.'],
    ['Cannot change the email of a Google-linked account', 'يتعذّر تغيير البريد الإلكتروني لحساب مرتبط بـ Google.']
]);

const tableBody = document.getElementById('users-table-body');

const searchInput = document.getElementById('users-search');

const verifiedFilter = document.getElementById('verified-filter');

const accountFilter = document.getElementById('account-type-filter');

const perPageSelect = document.getElementById('users-per-page');

const pagination = document.getElementById('users-pagination');

const paginationInfo = document.getElementById('users-pagination-info');

const formModal = document.getElementById('user-form-modal');

const detailsModal = document.getElementById('user-details-modal');

const detailsContent = document.getElementById('user-details-content');

const userForm = document.getElementById('user-form');

const saveButton = document.getElementById('save-user-button');

const nameInput = document.getElementById('user-name');

const emailInput = document.getElementById('user-email');

const phoneInput = document.getElementById('user-phone');

const passwordInput = document.getElementById('user-password');

const passwordConfirmation = document.getElementById(
    'user-password-confirmation'
);

const passwordFields = document.getElementById('password-fields');

const emailWarning = document.getElementById('email-change-warning');

const googleEmailNotice = document.getElementById('google-email-notice');


/* =========================================
   Page State
========================================= */

let currentTab = 'active';

let currentPage = 1;

let currentUsers = new Map();

let searchTimer = null;

let requestVersion = 0;

let detailsVersion = 0;

let isMutating = false;

let isSubmitting = false;

let formMode = 'create';

let editingUserId = null;

let originalEmail = '';


/* =========================================
   Helpers
========================================= */

function setText(id, value) {

    const element = document.getElementById(id);

    if (element) {
        element.textContent = value;
    }

}


function createElement(tag, className = '', text = null) {

    const element = document.createElement(tag);

    if (className) {
        element.className = className;
    }

    if (text !== null && text !== undefined) {
        element.textContent = text;
    }

    return element;

}


function createIcon(name, className = 'h-4 w-4') {

    const icon = document.createElement('i');

    icon.setAttribute('data-lucide', name);

    icon.setAttribute('aria-hidden', 'true');

    icon.className = className;

    return icon;

}


function refreshIcons() {

    createIcons({
        icons: {
            Users,
            UserPlus,
            UserCheck,
            UserX,
            RotateCcw,
            Eye,
            Pencil,
            Trash2,
            ChevronLeft,
            ChevronRight
        }
    });

}


function formatNumber(value) {

    if (value === null || value === undefined) {
        return '—';
    }

    const number = Number(value);

    return Number.isFinite(number)
        ? number.toLocaleString('ar-JO')
        : '—';

}


function formatDate(value) {

    if (!value) {
        return '—';
    }

    const date = new Date(value);

    if (Number.isNaN(date.getTime())) {
        return '—';
    }

    return date.toLocaleDateString('ar-JO', {
        month: 'short',
        day: 'numeric',
        year: 'numeric'
    });

}


function accountType(user) {

    if (user.account_type === 'google') {
        return 'Google';
    }

    if (user.account_type === 'email') {
        return 'البريد الإلكتروني';
    }

    return '—';

}


function ensureSuccess(response) {

    if (!response.data.success) {

        throw new Error(
            response.data.message || 'تعذّر إتمام الطلب.'
        );

    }

    return response.data;

}


/* =========================================
   Statistics
========================================= */

async function loadStatistics() {

    try {

        const response = await api.get('/dashboard/users');

        const data = ensureSuccess(response).data;

        setText(
            'users-total',
            formatNumber(data.total_users)
        );

        setText(
            'users-new-month',
            formatNumber(data.new_users_this_month)
        );

        setText(
            'users-verified',
            formatNumber(data.verified_users)
        );

        setText(
            'users-deleted',
            formatNumber(data.deleted_users)
        );

    } catch (error) {

        [
            'users-total',
            'users-new-month',
            'users-verified',
            'users-deleted'
        ].forEach(id => setText(id, '—'));

        console.error('User statistics error:', error);

    }

}


/* =========================================
   Query Parameters
========================================= */

function getQueryParams(page) {

    const params = {

        page: page,

        per_page: Number(perPageSelect.value)

    };

    const search = searchInput.value.trim();

    if (search) {

        params.search = search;

    }

    if (currentTab === 'active') {

        if (verifiedFilter.value) {

            params.verified = verifiedFilter.value;

        }

        if (accountFilter.value) {

            params.account_type = accountFilter.value;

        }

    }

    return params;

}


/* =========================================
   Table State
========================================= */

function showTableState(message) {

    tableBody.replaceChildren();

    const row = document.createElement('tr');

    const cell = createElement(
        'td',
        'table-state',
        message
    );

    cell.colSpan = currentTab === 'deleted' ? 5 : 8;

    row.appendChild(cell);

    tableBody.appendChild(row);

}


/* =========================================
   Fetch Users
========================================= */

async function loadUsers(page = 1) {

    const version = ++requestVersion;

    currentUsers.clear();

    showTableState('جارٍ تحميل المستخدمين…');

    pagination.replaceChildren();

    paginationInfo.textContent = 'جارٍ التحميل…';

    try {

        const endpoint = currentTab === 'deleted'

            ? '/users/trashed'

            : '/users';

        const response = await api.get(endpoint, {

            params: getQueryParams(page)

        });

        // Ignore outdated requests
        if (version !== requestVersion) {
            return;
        }

        const data = ensureSuccess(response).data;

        if (!Array.isArray(data.data)) {

            throw new Error('استجابة ترقيم الصفحات غير صالحة.');

        }

        // Return to the last valid page after deletion
        if (page > data.last_page) {

            await loadUsers(
                Math.max(1, data.last_page)
            );

            return;

        }

        currentPage = data.current_page;

        data.data.forEach(function (user) {

            currentUsers.set(
                String(user.id),
                user
            );

        });

        renderUsers(data.data);

        renderPagination(data);

    } catch (error) {

        if (version !== requestVersion) {
            return;
        }

        showTableState('تعذّر تحميل المستخدمين.');

        paginationInfo.textContent = 'تعذّر إتمام الطلب';

        const retry = createElement(
            'button',
            'btn-secondary',
            'إعادة المحاولة'
        );

        retry.type = 'button';

        retry.addEventListener('click', function () {

            loadUsers(page);

        });

        pagination.appendChild(retry);

        console.error('Users API error:', error);

    }

}


/* =========================================
   Table Helpers
========================================= */

function createBadge(text, type) {

    return createElement(

        'span',

        `status-badge status-${type}`,

        text

    );

}


function appendCell(row, content) {

    const cell = document.createElement('td');

    if (content instanceof Node) {

        cell.appendChild(content);

    } else {

        cell.textContent = content ?? '—';

    }

    row.appendChild(cell);

}


function createUserIdentity(user) {

    const wrapper = createElement('div', 'table-user');

    const avatar = createElement(

        'div',

        'table-user-avatar',

        (user.name || 'م').charAt(0).toUpperCase()

    );

    const information = createElement('div', 'min-w-0');

    const name = createElement(

        'p',

        'table-user-name',

        user.name || 'مستخدم غير معروف'

    );

    const email = createElement(

        'p',

        'table-user-email',

        user.email || '—'

    );

    name.dir = 'auto';
    email.dir = 'ltr';
    email.classList.add('text-right');

    information.append(name, email);

    wrapper.append(avatar, information);

    return wrapper;

}


function createActionButton(action, iconName, title, id) {

    const button = createElement(

        'button',

        `table-action table-action-${action}`

    );

    button.type = 'button';

    button.dataset.action = action;

    button.dataset.userId = id;

    button.title = title;

    button.setAttribute('aria-label', title);

    button.appendChild(createIcon(iconName));

    return button;

}


/* =========================================
   Render Users Table
========================================= */

function renderUsers(users) {

    tableBody.replaceChildren();

    if (!users.length) {

        showTableState(

            currentTab === 'deleted'

                ? 'لا يوجد مستخدمون محذوفون مطابقون.'

                : 'لا يوجد مستخدمون مطابقون.'

        );

        return;

    }

    const fragment = document.createDocumentFragment();

    users.forEach(function (user) {

        const row = document.createElement('tr');


        // User Name & Email

        appendCell(row, createUserIdentity(user));


        // Phone

        appendCell(row, user.phone || '—');


        // Account Type: Active Users Only

        if (currentTab === 'active') {

            appendCell(

                row,

                createBadge(

                    accountType(user),

                    user.account_type === 'google'
                        ? 'info'
                        : 'neutral'

                )

            );

        }


        // Email Verification

        const verified = Boolean(user.email_verified_at);

        appendCell(

            row,

            createBadge(

                verified ? 'تم التحقق' : 'غير متحقق منه',

                verified ? 'success' : 'warning'

            )

        );


        // Reports Counts: Active Users Only

        if (currentTab === 'active') {

            appendCell(

                row,

                formatNumber(user.creature_reports_count)

            );

            appendCell(

                row,

                formatNumber(user.bite_reports_count)

            );

        }


        // Joined Date / Deleted Date

        appendCell(

            row,

            formatDate(

                currentTab === 'deleted'

                    ? user.deleted_at

                    : user.created_at

            )

        );


        // Actions

        const actions = createElement(
            'div',
            'table-actions'
        );

        if (currentTab === 'deleted') {

            actions.appendChild(

                createActionButton(
                    'restore',
                    'rotate-ccw',
                    'استعادة المستخدم',
                    user.id
                )

            );

        } else {

            actions.append(

                createActionButton(
                    'view',
                    'eye',
                    'عرض المستخدم',
                    user.id
                ),

                createActionButton(
                    'edit',
                    'pencil',
                    'تعديل المستخدم',
                    user.id
                ),

                createActionButton(
                    'delete',
                    'trash-2',
                    'حذف المستخدم',
                    user.id
                )

            );

        }

        appendCell(row, actions);

        fragment.appendChild(row);

    });

    tableBody.appendChild(fragment);

    refreshIcons();

}


/* =========================================
   Pagination
========================================= */

function createPaginationButton(
    text,
    page,
    disabled = false,
    active = false,
    icon = null
) {

    const button = createElement(

        'button',

        `pagination-button${active ? ' active' : ''}`,

        icon ? null : text

    );

    button.type = 'button';

    button.disabled = disabled;

    button.setAttribute('aria-label', text);

    if (active) {

        button.setAttribute('aria-current', 'page');

    }

    if (icon) {

        button.appendChild(createIcon(icon));

    }

    button.addEventListener('click', function () {

        loadUsers(page);

    });

    return button;

}


function renderPagination(data) {

    pagination.replaceChildren();

    if (data.total === 0) {

        paginationInfo.textContent = 'لا يوجد مستخدمون للعرض';

        return;

    }

    paginationInfo.textContent =

        `عرض المستخدمين من ${formatNumber(data.from)} ` +

        `إلى ${formatNumber(data.to)} ` +

        `من أصل ${formatNumber(data.total)}`;

    const page = data.current_page;

    const lastPage = data.last_page;


    // Previous Button

    pagination.appendChild(

        createPaginationButton(
            'الصفحة السابقة',
            page - 1,
            page <= 1,
            false,
            'chevron-right'
        )

    );


    // Visible Page Numbers

    const start = Math.max(

        1,

        Math.min(page - 2, lastPage - 4)

    );

    const end = Math.min(lastPage, start + 4);


    if (start > 1) {

        pagination.appendChild(

            createPaginationButton('1', 1)

        );

        if (start > 2) {

            pagination.appendChild(

                createElement('span', 'text-muted', '…')

            );

        }

    }


    for (let number = start; number <= end; number++) {

        pagination.appendChild(

            createPaginationButton(

                String(number),

                number,

                number === page,

                number === page

            )

        );

    }


    if (end < lastPage) {

        if (end < lastPage - 1) {

            pagination.appendChild(

                createElement('span', 'text-muted', '…')

            );

        }

        pagination.appendChild(

            createPaginationButton(

                String(lastPage),

                lastPage

            )

        );

    }


    // Next Button

    pagination.appendChild(

        createPaginationButton(
            'الصفحة التالية',
            page + 1,
            page >= lastPage,
            false,
            'chevron-left'
        )

    );

    refreshIcons();

}


/* =========================================
   Active / Deleted Tabs
========================================= */

function switchTab(tab) {

    if (currentTab === tab) {
        return;
    }

    clearTimeout(searchTimer);

    currentTab = tab;

    currentPage = 1;

    const deleted = tab === 'deleted';

    document.querySelectorAll('[data-user-tab]')
        .forEach(function (button) {

            const active = button.dataset.userTab === tab;

            button.classList.toggle('active', active);

            button.setAttribute(
                'aria-pressed',
                String(active)
            );

        });

    document.getElementById(
        'active-user-filters'
    ).hidden = deleted;

    document.getElementById(
        'account-type-column'
    ).hidden = deleted;

    document.getElementById(
        'creature-count-column'
    ).hidden = deleted;

    document.getElementById(
        'bite-count-column'
    ).hidden = deleted;

    setText(

        'user-date-column',

        deleted ? 'تاريخ الحذف' : 'تاريخ الانضمام'

    );

    verifiedFilter.value = '';

    accountFilter.value = '';

    searchInput.value = '';

    loadUsers(1);

}


/* =========================================
   Form Validation Errors
========================================= */

function clearFormErrors() {

    const errorBox = document.getElementById(
        'user-form-error'
    );

    errorBox.hidden = true;

    errorBox.textContent = '';

    userForm.querySelectorAll('[data-field-error]')
        .forEach(function (element) {

            element.textContent = '';

            element.hidden = true;

        });

    userForm.querySelectorAll('.is-invalid')
        .forEach(function (input) {

            input.classList.remove('is-invalid');

            input.removeAttribute('aria-invalid');

        });

}


function displayFormErrors(error) {

    const response = error.response?.data;

    const errors = response?.errors;

    const errorBox = document.getElementById(
        'user-form-error'
    );

    errorBox.textContent =

        (responseMessages.get(response?.message) ?? response?.message) ||

        error.message ||

        'تعذّر حفظ المستخدم.';

    errorBox.hidden = false;

    if (!errors) {
        return;
    }

    Object.entries(errors)
        .forEach(function ([field, messages]) {

            const input = userForm.elements.namedItem(field);

            const errorElement = Array.from(

                userForm.querySelectorAll(
                    '[data-field-error]'
                )

            ).find(element =>

                element.dataset.fieldError === field

            );

            if (input) {

                input.classList.add('is-invalid');

                input.setAttribute('aria-invalid', 'true');

            }

            if (errorElement) {

                errorElement.textContent = Array.isArray(messages)

                    ? messages.join(' ')

                    : String(messages);

                errorElement.hidden = false;

            }

        });

}


/* =========================================
   Add User Modal
========================================= */

function openCreateModal() {

    formMode = 'create';

    editingUserId = null;

    originalEmail = '';

    userForm.reset();

    clearFormErrors();

    emailInput.readOnly = false;

    passwordFields.hidden = false;

    passwordInput.disabled = false;

    passwordConfirmation.disabled = false;

    passwordInput.required = true;

    passwordConfirmation.required = true;

    googleEmailNotice.hidden = true;

    emailWarning.hidden = true;

    setText('user-form-title', 'إضافة مستخدم جديد');

    setText(

        'user-form-description',

        'إنشاء حساب جديد في WildGuard.'

    );

    saveButton.textContent = 'إنشاء المستخدم';

    formModal.showModal();

}


/* =========================================
   Edit User Modal
========================================= */

function openEditModal(user) {

    formMode = 'edit';

    editingUserId = user.id;

    originalEmail = user.email || '';

    userForm.reset();

    clearFormErrors();

    nameInput.value = user.name || '';

    emailInput.value = originalEmail;

    phoneInput.value = user.phone || '';

    const googleAccount = user.account_type === 'google';

    emailInput.readOnly = googleAccount;

    googleEmailNotice.hidden = !googleAccount;

    emailWarning.hidden = true;


    // Password editing is not supported

    passwordFields.hidden = true;

    passwordInput.required = false;

    passwordConfirmation.required = false;

    passwordInput.disabled = true;

    passwordConfirmation.disabled = true;

    setText('user-form-title', 'تعديل المستخدم');

    setText(

        'user-form-description',

        'تحديث معلومات الحساب.'

    );

    saveButton.textContent = 'حفظ التغييرات';

    formModal.showModal();

}


/* =========================================
   Create / Update User
========================================= */

async function saveUser(event) {

    event.preventDefault();

    if (isSubmitting || isMutating) {
        return;
    }

    clearFormErrors();

    const payload = {

        name: nameInput.value.trim(),

        phone: phoneInput.value.trim() || null

    };


    // Include Email Unless Google Account

    if (!emailInput.readOnly) {

        payload.email = emailInput.value.trim();

    }


    // Include Password On Create Only

    if (formMode === 'create') {

        if (
            passwordInput.value !==
            passwordConfirmation.value
        ) {

            const errorElement = userForm.querySelector(

                '[data-field-error="password_confirmation"]'

            );

            errorElement.textContent =
                'كلمتا المرور غير متطابقتين.';

            errorElement.hidden = false;

            passwordConfirmation.classList.add(
                'is-invalid'
            );

            return;

        }

        payload.password = passwordInput.value;

        payload.password_confirmation =
            passwordConfirmation.value;

    }


    isSubmitting = true;

    isMutating = true;

    saveButton.disabled = true;

    saveButton.textContent = 'جارٍ الحفظ…';

    const creating = formMode === 'create';

    try {

        const response = creating

            ? await api.post('/users', payload)

            : await api.patch(

                `/users/${editingUserId}`,

                payload

            );

        const body = ensureSuccess(response);

        formModal.close();

        userForm.reset();

        showSuccess(responseMessages.get(body.message) ?? body.message);

        if (creating && currentTab === 'deleted') {

            switchTab('active');

            await loadStatistics();

        } else {

            await Promise.allSettled([

                loadUsers(creating ? 1 : currentPage),

                loadStatistics()

            ]);

        }

    } catch (error) {

        displayFormErrors(error);

    } finally {

        isSubmitting = false;

        isMutating = false;

        saveButton.disabled = false;

        saveButton.textContent = creating

            ? 'إنشاء المستخدم'

            : 'حفظ التغييرات';

    }

}


/* =========================================
   User Details
========================================= */

function createDetailField(label, value) {

    const field = createElement('div', 'detail-field');

    field.append(

        createElement('p', 'detail-label', label),

        createElement('p', 'detail-value', value ?? '—')

    );

    return field;

}


function renderUserDetails(user) {

    detailsContent.replaceChildren();

    const profile = createElement(
        'div',
        'details-profile'
    );

    const avatar = createElement(

        'div',

        'details-avatar',

        (user.name || 'م').charAt(0).toUpperCase()

    );

    const information = createElement('div', 'min-w-0');

    information.append(

        createElement(

            'h3',

            'text-xl font-semibold text-heading',

            user.name

        ),

        createElement(

            'p',

            'mt-1 text-sm text-muted break-all',

            user.email

        ),

        createBadge(

            user.email_verified_at
                ? 'تم التحقق'
                : 'غير متحقق منه',

            user.email_verified_at
                ? 'success'
                : 'warning'

        )

    );

    profile.append(avatar, information);

    detailsContent.appendChild(profile);


    // Account Information

    const accountHeading = createElement(

        'h3',

        'mb-3 font-semibold text-heading',

        'معلومات الحساب'

    );

    const accountGrid = createElement(
        'div',
        'details-grid'
    );

    const accountFields = [

        ['معرّف المستخدم', `#${user.id}`],

        ['رقم الهاتف', user.phone || 'لم يُذكر'],

        ['نوع الحساب', accountType(user)],

        ['تاريخ الانضمام', formatDate(user.created_at)],

        ['آخر تحديث', formatDate(user.updated_at)],

        ['تاريخ التحقق', formatDate(user.email_verified_at)]

    ];

    accountFields.forEach(function ([label, value]) {

        accountGrid.appendChild(
            createDetailField(label, value)
        );

    });

    detailsContent.append(
        accountHeading,
        accountGrid
    );


    // Activity Statistics

    const activityHeading = createElement(

        'h3',

        'mb-3 mt-6 font-semibold text-heading',

        'نشاط المستخدم'

    );

    const activityGrid = createElement(
        'div',
        'details-grid'
    );

    const activityFields = [

        ['بلاغات الكائنات', user.creature_reports_count],

        ['بلاغات اللدغات', user.bite_reports_count],

        ['العناوين', user.addresses_count],

        ['الطلبات', user.orders_count],

        ['التبرعات', user.donations_count],

        ['رسائل التواصل', user.contact_messages_count]

    ];

    activityFields.forEach(function ([label, value]) {

        activityGrid.appendChild(

            createDetailField(

                label,

                formatNumber(value)

            )

        );

    });

    detailsContent.append(
        activityHeading,
        activityGrid
    );

}


async function viewUser(id) {

    const version = ++detailsVersion;

    detailsContent.textContent = 'جارٍ تحميل تفاصيل المستخدم…';

    detailsModal.showModal();

    try {

        const response = await api.get(`/users/${id}`);

        const user = ensureSuccess(response).data;

        if (
            version !== detailsVersion ||
            !detailsModal.open
        ) {
            return;
        }

        renderUserDetails(user);

    } catch (error) {

        if (
            version !== detailsVersion ||
            !detailsModal.open
        ) {
            return;
        }

        detailsContent.textContent =

            (responseMessages.get(error.response?.data?.message) ?? error.response?.data?.message) ||

            'تعذّر تحميل تفاصيل المستخدم.';

    }

}


/* =========================================
   Soft Delete User
========================================= */

async function deleteUser(user) {

    if (isMutating) {
        return;
    }

    isMutating = true;

    try {

        const confirmed = await confirmAction(

            'حذف المستخدم؟',

            `هل تريد حذف حساب \u2068${user.name}\u2069؟ سيُعطّل الحساب ` +
            `وتُلغى رموز تسجيل الدخول الحالية. ` +
            `يمكنك استعادة الحساب لاحقًا.`,

            'نعم، احذف'

        );

        if (!confirmed) {
            return;
        }

        const response = await api.delete(

            `/users/${user.id}`

        );

        const body = ensureSuccess(response);

        showSuccess(responseMessages.get(body.message) ?? body.message);

        await Promise.allSettled([

            loadUsers(currentPage),

            loadStatistics()

        ]);

    } catch (error) {

        showError(

            (responseMessages.get(error.response?.data?.message) ?? error.response?.data?.message) ||

            'تعذّر حذف المستخدم.'

        );

    } finally {

        isMutating = false;

    }

}


/* =========================================
   Restore User
========================================= */

async function restoreUser(user) {

    if (isMutating) {
        return;
    }

    isMutating = true;

    try {

        const confirmed = await confirmAction(

            'استعادة المستخدم؟',

            `هل تريد استعادة حساب \u2068${user.name}\u2069؟`,

            'نعم، استعد'

        );

        if (!confirmed) {
            return;
        }

        const response = await api.patch(

            `/users/${user.id}/restore`

        );

        const body = ensureSuccess(response);

        showSuccess(responseMessages.get(body.message) ?? body.message);

        await Promise.allSettled([

            loadUsers(currentPage),

            loadStatistics()

        ]);

    } catch (error) {

        showError(

            (responseMessages.get(error.response?.data?.message) ?? error.response?.data?.message) ||

            'تعذّر استعادة المستخدم.'

        );

    } finally {

        isMutating = false;

    }

}


/* =========================================
   Event Listeners
========================================= */

function registerEvents() {

    // Tabs

    document.querySelectorAll('[data-user-tab]')
        .forEach(function (button) {

            button.addEventListener('click', function () {

                switchTab(button.dataset.userTab);

            });

        });


    // Search With Debounce

    searchInput.addEventListener('input', function () {

        clearTimeout(searchTimer);

        searchTimer = setTimeout(function () {

            loadUsers(1);

        }, 400);

    });


    // Filters

    [
        verifiedFilter,
        accountFilter,
        perPageSelect

    ].forEach(function (select) {

        select.addEventListener('change', function () {

            clearTimeout(searchTimer);

            loadUsers(1);

        });

    });


    // Reset Filters

    document.getElementById('reset-filters')
        .addEventListener('click', function () {

            clearTimeout(searchTimer);

            searchInput.value = '';

            verifiedFilter.value = '';

            accountFilter.value = '';

            perPageSelect.value = '10';

            loadUsers(1);

        });


    // Add User

    document.getElementById('add-user-button')
        .addEventListener('click', openCreateModal);


    // Table Actions

    tableBody.addEventListener('click', function (event) {

        const button = event.target.closest(
            '[data-action][data-user-id]'
        );

        if (!button || isMutating) {
            return;
        }

        const user = currentUsers.get(
            button.dataset.userId
        );

        if (!user) {
            return;
        }

        switch (button.dataset.action) {

            case 'view':

                viewUser(user.id);

                break;

            case 'edit':

                openEditModal(user);

                break;

            case 'delete':

                deleteUser(user);

                break;

            case 'restore':

                restoreUser(user);

                break;

        }

    });


    // Form Submit

    userForm.addEventListener('submit', saveUser);


    // Email Change Warning

    emailInput.addEventListener('input', function () {

        emailWarning.hidden =

            formMode !== 'edit' ||

            emailInput.readOnly ||

            emailInput.value.trim() === originalEmail;

    });


    // Close Modals

    document.querySelectorAll('[data-close-modal]')
        .forEach(function (button) {

            button.addEventListener('click', function () {

                const modal = document.getElementById(

                    button.dataset.closeModal

                );

                if (modal === formModal && isSubmitting) {
                    return;
                }

                modal.close();

            });

        });


    // Prevent Closing While Saving

    formModal.addEventListener('cancel', function (event) {

        if (isSubmitting) {

            event.preventDefault();

        }

    });


    // Clear Passwords After Closing

    formModal.addEventListener('close', function () {

        passwordInput.value = '';

        passwordConfirmation.value = '';

    });


    // Ignore Old User Details Requests

    detailsModal.addEventListener('close', function () {

        detailsVersion++;

    });

}


/* =========================================
   Initialize Users Page
========================================= */

async function initializeUsersPage() {

    const result = await layoutReady;

    if (!result) {
        return;
    }

    registerEvents();

    refreshIcons();

    await Promise.allSettled([

        loadStatistics(),

        loadUsers(1)

    ]);

}


initializeUsersPage();
