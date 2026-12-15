import { Camera, NotebookPen, Send, Users, createIcons } from 'lucide';

const center = document.querySelector('.report-center');
createIcons({ root: center, icons: { Camera, NotebookPen, Send, Users } });

for (const details of center.querySelectorAll('details')) {
    const summary = details.querySelector('summary');
    const syncExpanded = () => summary.setAttribute('aria-expanded', String(details.open));
    syncExpanded();
    details.addEventListener('toggle', syncExpanded);
}

if ('IntersectionObserver' in window && !matchMedia('(prefers-reduced-motion: reduce)').matches) {
    const observer = new IntersectionObserver(entries => {
        for (const entry of entries) {
            if (!entry.isIntersecting) continue;
            entry.target.classList.add('report-revealed');
            observer.unobserve(entry.target);
        }
    }, { rootMargin: '0px 0px 40px' });

    center.querySelectorAll('[data-reveal]').forEach(section => observer.observe(section));
}
