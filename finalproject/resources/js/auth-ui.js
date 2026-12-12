import '@fontsource-variable/cairo';
import '@fontsource-variable/outfit';
import '../css/auth.css';
import { createIcons, BookOpen, ClipboardList, Users, ScanLine, ShoppingBag, UserPlus, LogIn, Mail, LockKeyhole, Phone, UserRound, ArrowRight, ShieldCheck, Moon, Sun, Eye, EyeOff } from 'lucide';

createIcons({ icons: { BookOpen, ClipboardList, Users, ScanLine, ShoppingBag, UserPlus, LogIn, Mail, LockKeyhole, Phone, UserRound, ArrowRight, ShieldCheck, Moon, Sun, Eye, EyeOff },
    attrs: { 'aria-hidden': 'true' } });

const root = document.documentElement;
function bindPreference(id, className, key, enabled, disabled) {
    const button = document.getElementById(id);
    button.setAttribute('aria-pressed', String(root.classList.contains(className)));
    button.addEventListener('click', () => {
        const active = root.classList.toggle(className);
        button.setAttribute('aria-pressed', String(active));
        try { localStorage.setItem(key, active ? enabled : disabled); } catch {}
    });
}

bindPreference('auth-theme', 'dark', root.dataset.themeKey, 'dark', 'light');

for (const button of document.querySelectorAll('.auth-password button')) {
    button.addEventListener('click', () => {
        const input = document.getElementById(button.getAttribute('aria-controls'));
        const visible = input.type === 'password';
        input.type = visible ? 'text' : 'password';
        button.setAttribute('aria-pressed', String(visible));
    });
}
