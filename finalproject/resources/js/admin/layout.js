
import { initializeNotifications } from './notifications';

import '@fontsource-variable/outfit';

import api from './api';

import {
    showError,
    confirmAction
} from './alerts';

import {
    createIcons,
    LayoutDashboard,
    Users,
    ClipboardList,
    HeartPulse,
    Bug,
    BookOpen,
    HandHeart,
    Mail,
    Bell,
    Search,
    Menu,
    Moon,
    Sun,
    ChevronDown,
    ChevronLeft,
    ChevronRight,
    User,
    LogOut,
    Settings,
    X,
    Check,
    Plus,
    Trash2,
    Pencil,
    Eye,
    Wallet,
    CreditCard,
    TrendingUp,
    Percent,
    MailOpen,
    Reply,
    MessageSquare,
    CalendarDays,
    Layers,
    Package,    
    ShoppingCart,
ChartNoAxesCombined,
} from 'lucide';


/* =========================================
   Initialize Icons
========================================= */

createIcons({
    icons: {
        LayoutDashboard,
        Users,
        ClipboardList,
        HeartPulse,
        Bug,
        BookOpen,
        HandHeart,
        Mail,
        Bell,
        Search,
        Menu,
        Moon,
        Sun,
        ChevronDown,
        ChevronLeft,
        ChevronRight,
        User,
        LogOut,
        Settings,
        X,
        Check,
        Plus,
        Trash2,
        Pencil,
        Eye,
        Wallet,
        CreditCard,
        TrendingUp,
        Percent,
        MailOpen,
        Reply,
        MessageSquare,
        CalendarDays,
        Layers,
        Package,
        ShoppingCart,
        ChartNoAxesCombined,

    }
});


/* =========================================
   DOM Elements
========================================= */

const adminShell = document.getElementById('admin-shell');

const adminLoading = document.getElementById('admin-loading');

const loadingMessage = document.getElementById(
    'admin-loading-message'
);

const retryButton = document.getElementById('admin-retry');

const sidebarToggle = document.getElementById(
    'sidebar-toggle'
);

const sidebarOverlay = document.getElementById(
    'sidebar-overlay'
);

const themeToggle = document.getElementById('theme-toggle');

const adminDropdown = document.getElementById(
    'admin-dropdown'
);

const logoutButton = document.getElementById('logout-button');

const menuSearch = document.getElementById('menu-search');

const desktopScreen = window.matchMedia(
    '(min-width: 1024px)'
);


/* =========================================
   Authentication Helpers
========================================= */

function clearAuth() {

    sessionStorage.removeItem('admin_token');

    sessionStorage.removeItem('admin_data');

}

function redirectToLogin() {

    clearAuth();

    window.location.replace('/admin/login');

}


/* =========================================
   Sidebar
========================================= */

function updateSidebarState() {

    const isExpanded = desktopScreen.matches

        ? !document.body.classList.contains(
            'sidebar-collapsed'
        )

        : document.body.classList.contains(
            'sidebar-mobile-open'
        );

    sidebarToggle.setAttribute(
        'aria-expanded',
        String(isExpanded)
    );

}

function closeMobileSidebar() {

    document.body.classList.remove('sidebar-mobile-open');

    sidebarOverlay.hidden = true;

    updateSidebarState();

}

function toggleSidebar() {

    if (desktopScreen.matches) {

        document.body.classList.toggle(
            'sidebar-collapsed'
        );

    } else {

        const isOpen = document.body.classList.toggle(
            'sidebar-mobile-open'
        );

        sidebarOverlay.hidden = !isOpen;

    }

    updateSidebarState();

}

sidebarToggle.addEventListener('click', toggleSidebar);

sidebarOverlay.addEventListener('click', closeMobileSidebar);

desktopScreen.addEventListener('change', function () {

    closeMobileSidebar();

    updateSidebarState();

});

updateSidebarState();


/* =========================================
   Dark Mode
========================================= */

function updateThemeButton() {

    const isDark = document.documentElement
        .classList.contains('dark');

    themeToggle.setAttribute(
        'aria-pressed',
        String(isDark)
    );

}

themeToggle.addEventListener('click', function () {

    const isDark = document.documentElement
        .classList.toggle('dark');

    localStorage.setItem(
        'admin_theme',
        isDark ? 'dark' : 'light'
    );

    updateThemeButton();

});

updateThemeButton();


/* =========================================
   Menu Search
========================================= */

menuSearch.addEventListener('input', function () {

    const search = menuSearch.value
        .trim()
        .toLowerCase();

    const menuItems = document.querySelectorAll(
        '[data-sidebar-item]'
    );

    menuItems.forEach(function (item) {

        const label = item.dataset.label.toLowerCase();

        item.hidden = !label.includes(search);

    });

    const menuGroups = document.querySelectorAll(
        '.sidebar-group'
    );

    menuGroups.forEach(function (group) {

        const visibleItems = group.querySelectorAll(
            '[data-sidebar-item]:not([hidden])'
        );

        group.hidden = visibleItems.length === 0;

    });

    if (search && desktopScreen.matches) {

        document.body.classList.remove(
            'sidebar-collapsed'
        );

        updateSidebarState();

    }

    if (search && !desktopScreen.matches) {

        document.body.classList.add(
            'sidebar-mobile-open'
        );

        sidebarOverlay.hidden = false;

        updateSidebarState();

    }

});


/* =========================================
   Account Dropdown
========================================= */

document.addEventListener('click', function (event) {

    if (!adminDropdown.contains(event.target)) {

        adminDropdown.open = false;

    }

});

document.addEventListener('keydown', function (event) {

    if (event.key === 'Escape') {

        if (adminDropdown.open) {

            adminDropdown.open = false;

            adminDropdown.querySelector('summary').focus();

        }

        if (
            document.body.classList.contains(
                'sidebar-mobile-open'
            )
        ) {

            closeMobileSidebar();

            sidebarToggle.focus();

        }

    }

});


/* =========================================
   Display Admin Information
========================================= */

function renderAdminInformation(admin) {

    const name = admin.name || 'Admin';

    const email = admin.email || '';

    const initial = name.charAt(0).toUpperCase();

    document.getElementById(
        'header-admin-name'
    ).textContent = name;

    document.getElementById(
        'dropdown-admin-name'
    ).textContent = name;

    document.getElementById(
        'dropdown-admin-email'
    ).textContent = email;

    document.getElementById(
        'admin-avatar'
    ).textContent = initial;

}


/* =========================================
   Authentication & Layout Initialization
========================================= */

async function initializeLayout() {
    const token = sessionStorage.getItem('admin_token');

    if (!token) {
        redirectToLogin();
        return null;
    }

    try {
        const isDashboard = window.location.pathname.replace(/\/+$/, '') === '/admin/dashboard';

        const response = await api.get(isDashboard ? '/dashboard' : '/me');

        if (!response.data.success) {
            throw new Error('Unable to verify authentication.');
        }

        let admin = {};

        if (isDashboard) {
            try {
                admin = JSON.parse(sessionStorage.getItem('admin_data') || '{}') || {};
            } catch {
                admin = {};
            }
        } else {
            admin = response.data.data;
            sessionStorage.setItem('admin_data', JSON.stringify(admin));
        }

        renderAdminInformation(admin);

        adminLoading.hidden = true;
        adminShell.hidden = false;

        return {
            admin,
            dashboard: isDashboard ? response.data.data : null
        };
    } catch (error) {
        const status = error.response?.status;

        if (status === 401 || status === 403) {
            redirectToLogin();
            return null;
        }

        loadingMessage.textContent = 'Unable to connect to the server.';

        const spinner = adminLoading.querySelector('.animate-spin');
        if (spinner) spinner.hidden = true;

        retryButton.hidden = false;
        return null;
    }
}


/* =========================================
   Admin Logout
========================================= */

logoutButton.addEventListener('click', async function () {

    logoutButton.disabled = true;

    try {

        const confirmed = await confirmAction(

            'Logout?',

            'Are you sure you want to log out?',

            'Yes, logout'

        );

        if (!confirmed) {

            return;

        }

        const response = await api.post('/logout');

        if (response.data.success) {

            redirectToLogin();

        } else {

            showError('Unable to log out.');

        }

    } catch (error) {

        if (
            error.response?.status === 401 ||
            error.response?.status === 403
        ) {

            redirectToLogin();

        } else {

            showError(
                error.response?.data?.message ||
                'Logout failed. Please try again.'
            );

        }

    } finally {

        logoutButton.disabled = false;

    }

});


/* =========================================
   Start Admin Layout
========================================= */

export const layoutReady = initializeLayout();

layoutReady.then(function (result) {

    if (result) {

        initializeNotifications();

    }

});