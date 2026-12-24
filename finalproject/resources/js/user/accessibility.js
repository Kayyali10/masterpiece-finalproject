// Shared focus clearance keeps controls usable around the sticky header and Raed.
const header = document.getElementById('site-header');
function measureHeader() {
    const height = Math.ceil(header?.getBoundingClientRect().height || 0);
    document.documentElement.style.setProperty('--wg-header-height', height + 'px');
}
measureHeader();
if (header && 'ResizeObserver' in window) new ResizeObserver(measureHeader).observe(header);
let focusFrame;
document.addEventListener('focusin', ({target}) => {
    cancelAnimationFrame(focusFrame);
    focusFrame = requestAnimationFrame(() => {
        if (document.activeElement !== target || target.id === 'main-content' || target.closest('#site-header,#wildguard-chatbot,dialog[open],.wg-skip-link')) return;
        const bounds = target.getBoundingClientRect();
        const launcher = document.getElementById('chatbot-launcher');
        const raed = launcher && !launcher.hidden ? launcher.getBoundingClientRect() : null;
        const covered = raed && bounds.left < raed.right && bounds.right > raed.left && bounds.bottom > raed.top && bounds.top < raed.bottom;
        const underHeader = bounds.top < (header?.getBoundingClientRect().bottom || 0) + 8;
        if (covered || underHeader) target.scrollIntoView({block:'center',behavior:'instant'});
    });
});
