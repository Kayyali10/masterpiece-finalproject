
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

function updateVideoButton() {
    const paused = video.paused;

    document.getElementById('hero-play-icon')?.toggleAttribute('hidden', !paused);
    document.getElementById('hero-pause-icon')?.toggleAttribute('hidden', paused);

    videoToggle.setAttribute('aria-label', paused ? 'تشغيل الفيديو' : 'إيقاف الفيديو');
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
    video.paused ? playVideo() : video.pause();
});

reducedMotion.addEventListener('change', event => {
    if (event.matches) video.pause();
});

function initializeHero() {
    videoToggle.hidden = false;

    if (!reducedMotion.matches && !navigator.connection?.saveData) {
        playVideo();
    }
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
        showContactResult('يرجى كتابة رسالتك.');
        return;
    }

    if (Array.from(message).length > 10000) {
        showContactResult('الحد الأقصى للرسالة ١٠٬٠٠٠ حرف.');
        return;
    }

    const buttonText = contactSubmit.querySelector('span');

    contactSubmit.disabled = true;
    buttonText.textContent = 'جاري الإرسال...';

    try {
        const { default: api } = await import('./api');
        const response = await api.post('/contact-messages', { message });

        if (!response.data.success) {
            throw new Error('Unable to send message');
        }

        contactMessage.value = '';
        showContactResult('تم إرسال رسالتك بنجاح، شكرًا لتواصلك معنا.', true);

    } catch (error) {
        if (error.response?.status === 422) {
            showContactResult('يرجى التأكد من صحة الرسالة وطولها.');
        } else if (error.response?.status === 429) {
            showContactResult('يرجى الانتظار قليلًا قبل إرسال رسالة أخرى.');
        } else {
            showContactResult('تعذر إرسال الرسالة، يرجى المحاولة مرة أخرى.');
        }
    } finally {
        contactSubmit.disabled = false;
        buttonText.textContent = 'إرسال الرسالة';
    }
});

initializeContact();
