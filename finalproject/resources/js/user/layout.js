
import './store/cart-drawer';
import '@fontsource-variable/cairo';
import '@fontsource-variable/outfit';
import {
    createIcons,
    ShieldCheck,
    Moon,
    Sun,
    ShoppingBag,
    UserRound,
    ChevronDown,
    Package,
    Bell,
    LogOut,
    Menu,
    Mail,
    HandHeart,
    Heart,
    ClipboardList,
    Binoculars,
    MapPin,
    HeartPulse,
    CheckCircle,
    ArrowLeft,
    History,
    ShieldAlert,
    Search,
    

    // Donations Icons
    Syringe,
    Hospital,
    HeartHandshake,
    HandCoins,
    MessageCircleQuestion,
    ReceiptText,
    LockKeyhole,
    Pencil,
    Plus,
    Minus,
    Info,
    Leaf,
    Wallet,
CalendarDays

} from 'lucide';

createIcons({
    icons: {
        ShieldCheck,
        Moon,
        Sun,
        ShoppingBag,
        UserRound,
        ChevronDown,
        Package,
        Bell,
        LogOut,
        Menu,
        Mail,
        HandHeart,
        Heart,
        ClipboardList,
        Binoculars,
        MapPin,
        HeartPulse,
        CheckCircle,
        ArrowLeft,
        History,
        ShieldAlert,
        Search,

        // Donations Icons
        Syringe,
        Hospital,
        HeartHandshake,
        HandCoins,
        MessageCircleQuestion,
        ReceiptText,
        LockKeyhole,
        Pencil,
        Plus,
        Minus,
        Info,
        Leaf,
        Wallet,
        CalendarDays
    }
});

const root = document.documentElement;
const header = document.getElementById('site-header');
const themeToggle = document.getElementById('theme-toggle');
const mobileToggle = document.getElementById('mobile-menu-toggle');
const mobileMenu = document.getElementById('mobile-menu');
const accountToggle = document.getElementById('account-toggle');
const accountMenu = document.getElementById('account-menu');
const logoutButton = document.getElementById('logout-button');

// Theme
themeToggle?.setAttribute('aria-pressed', String(root.classList.contains('dark')));

themeToggle?.addEventListener('click', () => {
    const dark = root.classList.toggle('dark');
    localStorage.setItem('user_theme', dark ? 'dark' : 'light');
    themeToggle.setAttribute('aria-pressed', String(dark));
});

// Header Scroll
if (header?.classList.contains('header-transparent')) {
    const updateHeader = () => {
        header.classList.toggle('is-scrolled', window.scrollY > 40);
    };

    updateHeader();
    window.addEventListener('scroll', updateHeader, { passive: true });
}

// Mobile Menu
function closeMobileMenu() {
    if (!mobileMenu) return;
    mobileMenu.hidden = true;
    header.classList.remove('is-menu-open');
    mobileToggle.setAttribute('aria-expanded', 'false');
}

mobileToggle?.addEventListener('click', () => {
    mobileMenu.hidden = !mobileMenu.hidden;
    header.classList.toggle('is-menu-open', !mobileMenu.hidden);
    mobileToggle.setAttribute('aria-expanded', String(!mobileMenu.hidden));
});

mobileMenu?.querySelectorAll('a').forEach(link => {
    link.addEventListener('click', closeMobileMenu);
});

window.matchMedia('(min-width: 1280px)').addEventListener('change', closeMobileMenu);

// Account
function renderAccount() {
    let user = null;
    const token = sessionStorage.getItem('user_token');

    try {
        user = JSON.parse(sessionStorage.getItem('user_data'));
    } catch { }

    const loggedIn = Boolean(token && user?.id);
    document.getElementById('guest-actions').hidden = loggedIn;
    document.getElementById('user-actions').hidden = !loggedIn;
    document.getElementById('mobile-login').hidden = loggedIn;

    if (loggedIn) {
        document.getElementById('header-user-name').textContent = user.name || 'حسابي';
        document.getElementById('account-email').textContent = user.email || '';
    }
}

renderAccount();
window.addEventListener('profile-updated', renderAccount);
if (document.querySelector('#profile-page')) import('./profile');
if (document.querySelector('#notification-page') || sessionStorage.getItem('user_token')) import('./notifications');

function closeAccountMenu() {
    accountMenu.hidden = true;
    accountToggle.setAttribute('aria-expanded', 'false');
}

accountToggle?.addEventListener('click', () => {
    accountMenu.hidden = !accountMenu.hidden;
    accountToggle.setAttribute('aria-expanded', String(!accountMenu.hidden));
});

document.addEventListener('click', event => {
    if (!event.target.closest('#user-actions')) closeAccountMenu();
});

document.addEventListener('keydown', event => {
    if (event.key === 'Escape') {
        closeAccountMenu();
        closeMobileMenu();
    }
});

// Logout
logoutButton?.addEventListener('click', async () => {
    logoutButton.disabled = true;

    try {
        const { default: api, clearAuth } = await import('./api');
        await api.post('/logout');
        clearAuth();
        window.location.replace('/');
    } catch {
        alert('تعذر تسجيل الخروج، يرجى المحاولة مرة أخرى.');
        logoutButton.disabled = false;
    }
});


const chatbotLauncher = document.getElementById('chatbot-launcher');

if (chatbotLauncher) {
    let chatbotLoading = false;

    async function loadChatbot() {
        if (chatbotLoading) return;

        chatbotLoading = true;
        chatbotLauncher.disabled = true;

        try {
            const chatbot = await import('./chatbot.js');

            chatbotLauncher.removeEventListener(
                'click',
                loadChatbot
            );

            chatbot.openChatbot();

        } catch {
            window.alert(
                'تعذر تشغيل المساعد الذكي، يرجى المحاولة مرة أخرى.'
            );

        } finally {
            chatbotLoading = false;
            chatbotLauncher.disabled = false;
        }
    }

    chatbotLauncher.addEventListener('click', loadChatbot);
}
