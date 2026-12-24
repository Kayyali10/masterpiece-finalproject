
import {
    createIcons, Leaf, ScanLine, BookOpen, Play, Pause,
    ChevronDown, MapPin, HeartPulse, ShoppingBag, ShieldCheck,
    ArrowUpLeft, ArrowLeft, Sparkles, Camera, Lightbulb,
    CircleHelp, House, Trees, ShieldAlert, Package,
    HandHeart, Plus, Mail, Send
} from 'lucide';

createIcons({
    icons: {
        Leaf, ScanLine, BookOpen, Play, Pause, ChevronDown,
        MapPin, HeartPulse, ShoppingBag, ShieldCheck,
        ArrowUpLeft, ArrowLeft, Sparkles, Camera, Lightbulb,
        CircleHelp, House, Trees, ShieldAlert, Package,
        HandHeart, Plus, Mail, Send
    }
});

const english = document.documentElement.lang === 'en';
const t = (ar, en) => english ? en : ar;

// The shared masthead wraps at intermediate widths and can resize after fonts load.
const header = document.getElementById('site-header');
const hero = document.getElementById('hero');
function syncHeroHeight() {
    hero.style.setProperty('--home-header-height', header.getBoundingClientRect().height + 'px');
}
syncHeroHeight();
new ResizeObserver(syncHeroHeight).observe(header);

// Hero Video
const video = document.getElementById('hero-video');
const videoToggle = document.getElementById('hero-video-toggle');
const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
let heroVisible = true;
let videoInitialized = false;
let userPaused = false;

function syncVideoPlayback() {
    if (!videoInitialized) return;
    if (document.hidden || !heroVisible || reducedMotion.matches || navigator.connection?.saveData || userPaused) video.pause();
    else playVideo();
}

function updateVideoButton() {
    const paused = video.paused;

    document.getElementById('hero-play-icon')?.toggleAttribute('hidden', !paused);
    document.getElementById('hero-pause-icon')?.toggleAttribute('hidden', paused);

    videoToggle.setAttribute('aria-label', paused ? t("تشغيل الفيديو", "Play video") : t("إيقاف الفيديو", "Pause video"));
}

async function playVideo() {
    if (!video.getAttribute('src')) {
        video.src = video.dataset.src;
    }

    try {
        await video.play();
    } catch {
        updateVideoButton();
    }
}

video.addEventListener('playing', () => {
    video.classList.add('is-ready');
    updateVideoButton();
});

video.addEventListener('pause', updateVideoButton);

video.addEventListener('error', () => {
    video.classList.remove('is-ready');
    updateVideoButton();
});

videoToggle.addEventListener('click', () => {
    userPaused = !video.paused;
    video.paused ? playVideo() : video.pause();
});

reducedMotion.addEventListener('change', syncVideoPlayback);
document.addEventListener('visibilitychange', syncVideoPlayback);
if ('IntersectionObserver' in window) new IntersectionObserver(([entry]) => {
    heroVisible = entry.isIntersecting;
    syncVideoPlayback();
}).observe(hero);

function initializeHero() {
    videoToggle.hidden = false;
    videoInitialized = true;
    syncVideoPlayback();
}

if (document.readyState === 'complete') {
    initializeHero();
} else {
    window.addEventListener('load', initializeHero, { once: true });
}

// Contact Form
const contactForm = document.getElementById('contact-form');
const contactGuest = document.getElementById('contact-guest');
const contactResult = document.getElementById('contact-result');
const contactSubmit = document.getElementById('contact-submit');
const contactMessage = document.getElementById('contact-message');

function initializeContact() {
    let user = null;

    try {
        user = JSON.parse(sessionStorage.getItem('user_data'));
    } catch {}

    const loggedIn = Boolean(sessionStorage.getItem('user_token') && user?.id);

    contactGuest.hidden = loggedIn;
    contactSubmit.disabled = !loggedIn;
    contactMessage.disabled = !loggedIn;

    document.getElementById('contact-name').value = loggedIn ? user.name || '' : '';
    document.getElementById('contact-email').value = loggedIn ? user.email || '' : '';
}

function showContactResult(message, success = false) {
    contactResult.classList.remove('contact-result-success', 'contact-result-error');
    contactResult.classList.add(success ? 'contact-result-success' : 'contact-result-error');
    contactResult.textContent = message;
    contactResult.hidden = false;
}

contactForm.addEventListener('submit', async event => {
    event.preventDefault();

    const message = contactMessage.value.trim();
    contactResult.hidden = true;

    if (!message) {
        showContactResult(t("يرجى كتابة رسالتك.", "Please enter your message."));
        return;
    }

    if (Array.from(message).length > 10000) {
        showContactResult(t("الحد الأقصى للرسالة ١٠٬٠٠٠ حرف.", "Messages can contain up to 10,000 characters."));
        return;
    }

    const buttonText = contactSubmit.querySelector('span');

    contactSubmit.disabled = true;
    buttonText.textContent = t("جاري الإرسال...", "Sending…");

    try {
        const { default: api } = await import('./api');
        const response = await api.post('/contact-messages', { message });

        if (!response.data.success) {
            throw new Error('Unable to send message');
        }

        contactMessage.value = '';
        showContactResult(t("تم إرسال رسالتك بنجاح، شكرًا لتواصلك معنا.", "Your message was sent. Thank you for contacting us."), true);

    } catch (error) {
        if (error.response?.status === 422) {
            showContactResult(t("يرجى التأكد من صحة الرسالة وطولها.", "Check your message and its length."));
        } else if (error.response?.status === 429) {
            showContactResult(t("يرجى الانتظار قليلًا قبل إرسال رسالة أخرى.", "Please wait before sending another message."));
        } else {
            showContactResult(t("تعذر إرسال الرسالة، يرجى المحاولة مرة أخرى.", "Unable to send your message. Please try again."));
        }
    } finally {
        contactSubmit.disabled = false;
        buttonText.textContent = t("إرسال الرسالة", "Send message");
    }
});

initializeContact();
