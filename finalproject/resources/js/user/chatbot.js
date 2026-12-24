
import api from './api';

import {
    createIcons,
    RotateCcw,
    X,
    BookOpen,
    ShieldCheck,
    ScanLine,
    HeartPulse,
    Send
} from 'lucide';

const english = document.documentElement.lang === 'en';
const t = (ar, en) => english ? en : ar;

const $ = id => document.getElementById(id);

const root = $('wildguard-chatbot');

const launcher = $('chatbot-launcher');
const panel = $('chatbot-panel');
const messages = $('chatbot-messages');
const conversation = $('chatbot-conversation');
const input = $('chatbot-input');
const sendButton = $('chatbot-send');
const form = $('chatbot-form');

const avatarUrl = launcher.querySelector('img').src;
const historyLimit = Number(root.dataset.historyLimit) || 6;
const messageLimit = input.maxLength || 1000;
const maxStoredMessages = 40;

let history = [];
let loading = false;

function isLoggedIn() {
    return Boolean(sessionStorage.getItem('user_token'));
}

function storageKey() {
    if (!isLoggedIn()) return null;

    try {
        const user = JSON.parse(
            sessionStorage.getItem('user_data') || 'null'
        );

        return user?.id
            ? `wildguard_chatbot_${user.id}`
            : null;

    } catch {
        return null;
    }
}

function createElement(tag, className = '', text = '') {
    const element = document.createElement(tag);

    element.className = className;
    element.textContent = text;

    return element;
}

function truncate(text, limit) {
    return Array.from(text).slice(0, limit).join('');
}

function scrollToBottom() {
    messages.scrollTop = messages.scrollHeight;
}

function showError(message) {
    $('chatbot-error').textContent = message;
    $('chatbot-error').hidden = false;
}

function clearError() {
    $('chatbot-error').textContent = '';
    $('chatbot-error').hidden = true;
}

// Authentication & Controls

function updateControls() {
    const authenticated = isLoggedIn();

    $('chatbot-guest').hidden = authenticated;
    form.hidden = !authenticated;

    input.disabled = !authenticated || loading;

    sendButton.disabled =
        !authenticated ||
        loading ||
        !input.value.trim();

    $('chatbot-reset').disabled = loading;

    root.querySelectorAll(
        '.chatbot-quick-action, .chatbot-suggestion'
    ).forEach(button => {
        button.disabled = !authenticated || loading;
    });
}

function toggleWelcome() {
    const empty = history.length === 0;

    $('chatbot-welcome').hidden = !empty;
    $('chatbot-quick-actions').hidden = !empty;
}

// Conversation Storage

function saveConversation() {
    const key = storageKey();

    if (!key) return;

    try {
        sessionStorage.setItem(
            key,
            JSON.stringify(history.slice(-maxStoredMessages))
        );
    } catch {
        // Continue without session storage.
    }
}

function restoreConversation() {
    const key = storageKey();

    if (!key) return;

    try {
        const stored = JSON.parse(
            sessionStorage.getItem(key) || '[]'
        );

        if (!Array.isArray(stored)) return;

        history = stored
            .filter(item =>
                item &&
                ['user', 'assistant'].includes(item.role) &&
                typeof item.content === 'string'
            )
            .slice(-maxStoredMessages);

        renderConversation();

    } catch {
        history = [];
    }
}

function getConversationContext() {
    return history
        .slice(-historyLimit)
        .map(item => ({
            role: item.role,
            content: truncate(
                item.content,
                item.role === 'user' ? messageLimit : 2000
            )
        }));
}

// Message Rendering

function formatTime(timestamp) {
    const date = new Date(timestamp || Date.now());

    if (Number.isNaN(date.getTime())) return '';

    return new Intl.DateTimeFormat(english ? 'en-JO' : 'ar-JO', {
        hour: 'numeric',
        minute: '2-digit'
    }).format(date);
}

function safeUrl(value) {
    if (typeof value !== 'string' || !value.trim()) {
        return null;
    }

    try {
        const url = new URL(value, window.location.origin);

        if (!['http:', 'https:'].includes(url.protocol)) {
            return null;
        }

        if (url.origin !== window.location.origin) {
            return null;
        }

        return url.href;

    } catch {
        return null;
    }
}

function renderLinks(links) {
    const wrapper = createElement('div', 'chatbot-links');

    if (!Array.isArray(links)) return wrapper;

    const seen = new Set();

    links.slice(0, 4).forEach(item => {
        const url = safeUrl(item?.url);

        if (!url || seen.has(url)) return;

        seen.add(url);

        const link = createElement(
            'a',
            'chatbot-link',
            item.title || t("عرض التفاصيل", "View details")
        );

        link.href = url;

        wrapper.append(link);
    });

    return wrapper;
}

function renderSuggestions(suggestions) {
    const wrapper = createElement(
        'div',
        'chatbot-suggestions'
    );

    if (!Array.isArray(suggestions)) return wrapper;

    suggestions.slice(0, 3).forEach(suggestion => {
        if (
            typeof suggestion !== 'string' ||
            !suggestion.trim()
        ) return;

        const button = createElement(
            'button',
            'chatbot-suggestion',
            suggestion
        );

        button.type = 'button';
        button.dataset.message = suggestion;
        button.disabled = loading || !isLoggedIn();

        wrapper.append(button);
    });

    return wrapper;
}

function renderMessage(item, showSuggestions = false) {
    const assistant = item.role === 'assistant';

    const wrapper = createElement(
        'div',
        `chatbot-message chatbot-message-${item.role}`
    );

    if (item.status === 'emergency') {
        wrapper.classList.add('chatbot-message-emergency');
    }

    if (assistant) {
        const avatar = createElement(
            'div',
            'chatbot-message-avatar'
        );

        const image = document.createElement('img');

        image.src = avatarUrl;
        image.alt = '';
        image.width = 32;
        image.height = 32;
        image.loading = 'lazy';

        avatar.append(image);
        wrapper.append(avatar);
    }

    const content = createElement(
        'div',
        'chatbot-message-content'
    );

    const bubble = createElement(
        'div',
        'chatbot-bubble',
        item.content
    );

    bubble.dir = 'auto';

    const time = createElement(
        'div',
        'chatbot-message-time',
        formatTime(item.timestamp)
    );

    content.append(bubble);

    if (assistant) {
        const links = renderLinks(item.links);

        if (links.childElementCount) {
            content.append(links);
        }
    }

    content.append(time);

    if (assistant && showSuggestions) {
        const suggestions = renderSuggestions(item.suggestions);

        if (suggestions.childElementCount) {
            content.append(suggestions);
        }
    }

    wrapper.append(content);
    conversation.append(wrapper);

    return wrapper;
}

function renderConversation() {
    conversation.replaceChildren();

    history.forEach((item, index) => {
        renderMessage(item, index === history.length - 1);
    });

    toggleWelcome();
    scrollToBottom();
    updateControls();
}

// API Request

async function sendMessage(value) {
    const message = value.trim();

    if (!message || loading) return;

    if (!isLoggedIn()) {
        showError(t("يرجى تسجيل الدخول لبدء المحادثة.", "Sign in to start a conversation."));
        updateControls();
        return;
    }

    if (Array.from(message).length > messageLimit) {
        showError(t(`يجب ألا تتجاوز الرسالة ${messageLimit} حرف.`, `Use no more than ${messageLimit} characters.`));
        return;
    }

    clearError();

    const context = getConversationContext();

    const userMessage = {
        role: 'user',
        content: message,
        timestamp: Date.now()
    };

    loading = true;

    input.value = '';
    resizeInput();

    history.push(userMessage);
    renderConversation();

    $('chatbot-typing').hidden = false;

    form.setAttribute('aria-busy', 'true');

    updateControls();
    scrollToBottom();

    try {
        const response = await api.post(
            '/chatbot/messages',
            {
                message,
                history: context
            },
            {
                timeout: 40000
            }
        );

        const data = response.data?.data;

        if (
            !response.data?.success ||
            typeof data?.answer !== 'string' ||
            !data.answer.trim()
        ) {
            throw new Error('Invalid chatbot response.');
        }

        history.push({
            role: 'assistant',
            content: data.answer,
            status: data.status,
            topic: data.topic,
            links: Array.isArray(data.links) ? data.links : [],
            suggestions: Array.isArray(data.suggestions)
                ? data.suggestions
                : [],
            timestamp: Date.now()
        });

        history = history.slice(-maxStoredMessages);

        saveConversation();

    } catch (error) {
        history.pop();

        input.value = message;
        resizeInput();

        handleError(error);

    } finally {
        loading = false;

        $('chatbot-typing').hidden = true;

        form.setAttribute('aria-busy', 'false');

        renderConversation();
    }
}

function handleError(error) {
    const status = error.response?.status;

    switch (status) {
        case 401:
            showError(t("انتهت جلسة تسجيل الدخول.", "Your session has expired."));
            break;

        case 403:
            showError(t("ليس لديك صلاحية لاستخدام المساعد الذكي.", "You do not have permission to use the assistant."));
            break;

        case 422:
            showError(
                error.response.data.errors?.message?.[0] ||
                t("الرسالة أو سياق المحادثة غير صالح.", "The message or conversation context is invalid.")
            );
            break;

        case 429:
            showError(
                error.response.data.message ||
                t("لقد تجاوزت الحد المسموح للرسائل، حاول لاحقًا.", "The message limit has been reached. Please try later.")
            );
            break;

        case 503:
            showError(t("رائد غير متاح حاليًا، يرجى المحاولة لاحقًا.", "Raed is currently unavailable. Please try again later."));
            break;

        default:
            if (error.code === 'ECONNABORTED') {
                showError(t("استغرقت الإجابة وقتًا طويلًا، حاول مرة أخرى.", "The reply took too long. Please try again."));
            } else {
                showError(t("تعذر إرسال الرسالة، يرجى المحاولة مرة أخرى.", "Unable to send your message. Please try again."));
            }
    }
}

// Chatbot Panel

export function openChatbot() {
    panel.hidden = false;
    launcher.hidden = true;

    launcher.setAttribute('aria-expanded', 'true');

    updateControls();
    scrollToBottom();

    $('chatbot-close').focus();
}

function closeChatbot() {
    panel.hidden = true;
    launcher.hidden = false;

    launcher.setAttribute('aria-expanded', 'false');

    launcher.focus();
}

function resetConversation() {
    if (loading) return;

    if (
        history.length &&
        !window.confirm(t("هل تريد بدء محادثة جديدة مع رائد؟", "Start a new conversation with Raed?"))
    ) return;

    history = [];

    const key = storageKey();

    if (key) {
        sessionStorage.removeItem(key);
    }

    input.value = '';

    clearError();
    resizeInput();
    renderConversation();

    if (isLoggedIn()) {
        input.focus();
    }
}

function resizeInput() {
    input.style.height = 'auto';

    input.style.height = `${Math.min(input.scrollHeight, 100)}px`;
}

// Event Listeners

launcher.addEventListener('click', openChatbot);

$('chatbot-close').addEventListener('click', closeChatbot);

$('chatbot-reset').addEventListener('click', resetConversation);

form.addEventListener('submit', event => {
    event.preventDefault();

    sendMessage(input.value);
});

input.addEventListener('input', () => {
    resizeInput();
    updateControls();
});

input.addEventListener('keydown', event => {
    if (
        event.key === 'Enter' &&
        !event.shiftKey &&
        !event.isComposing
    ) {
        event.preventDefault();

        if (!sendButton.disabled) {
            form.requestSubmit();
        }
    }
});

root.addEventListener('click', event => {
    const button = event.target.closest(
        'button[data-message]'
    );

    if (!button || button.disabled) return;

    sendMessage(button.dataset.message || '');
});

document.addEventListener('keydown', event => {
    if (event.key === 'Escape' && !panel.hidden) {
        closeChatbot();
    }
});

// Initialization

createIcons({
    icons: {
        RotateCcw,
        X,
        BookOpen,
        ShieldCheck,
        ScanLine,
        HeartPulse,
        Send
    }
});

restoreConversation();
toggleWelcome();
updateControls();
