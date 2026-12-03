
import '@fontsource-variable/cairo';
import '@fontsource-variable/outfit';

const root = document.documentElement;
const themeToggle = document.getElementById('theme-toggle');

function setTheme(isDark) {
    root.classList.toggle('dark', isDark);
    localStorage.setItem('user_theme', isDark ? 'dark' : 'light');
    themeToggle?.setAttribute('aria-pressed', String(isDark));
}

themeToggle?.setAttribute('aria-pressed', String(root.classList.contains('dark')));

themeToggle?.addEventListener('click', () => {
    setTheme(!root.classList.contains('dark'));
});
