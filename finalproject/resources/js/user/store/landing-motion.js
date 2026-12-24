const reduced = matchMedia('(prefers-reduced-motion: reduce)');
const fine = matchMedia('(hover: hover) and (pointer: fine) and (min-width: 901px)');
const hero = document.querySelector('.shop-hero');
let frame, visible = true, flight;

const observer = 'IntersectionObserver' in window ? new IntersectionObserver(entries => {
    for (const {target, isIntersecting} of entries) {
        if (target === hero) {
            visible = isIntersecting;
            updateMotion();
        } else if (isIntersecting) {
            observer.unobserve(target);
            target.classList.remove('shop-wait');
            target.classList.add('shop-enter');
        }
    }
}) : null;

export function stopReveal(root) {
    root.querySelectorAll('.shop-wait').forEach(node => observer?.unobserve(node));
}

export function reveal(root) {
    if (!root || !observer || reduced.matches) return;
    const targets = root.matches('[data-enter]') ? [root] : root.querySelectorAll('[data-enter]');
    targets.forEach((node, i) => {
        node.style.setProperty('--order', Math.min(i, 4));
        node.classList.add('shop-wait');
        observer.observe(node);
    });
}

function move(event) {
    cancelAnimationFrame(frame);
    const {clientX, clientY} = event;
    frame = requestAnimationFrame(() => {
        hero.style.setProperty('--mx', (clientX / innerWidth - .5) * 14 + 'px');
        hero.style.setProperty('--my', (clientY / innerHeight - .5) * 12 + 'px');
    });
}
function center() {
    cancelAnimationFrame(frame);
    hero.style.removeProperty('--mx');
    hero.style.removeProperty('--my');
}
function updateMotion() {
    const active = visible && !document.hidden && fine.matches && !reduced.matches;
    if (hero) {
        hero.classList.toggle('shop-paused', !active);
        if (active) hero.addEventListener('pointermove', move);
        else {
            hero.removeEventListener('pointermove', move);
            center();
        }
    }
    if (reduced.matches) {
        flight?.cancel();
        document.querySelectorAll('.shop-wait').forEach(node => {
            observer?.unobserve(node);
            node.classList.remove('shop-wait');
        });
    }
}
hero?.addEventListener('pointerleave', center);
document.querySelectorAll('.shop-actions a').forEach(link => {
    link.addEventListener('click', event => {
        if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        const section = document.querySelector(link.hash);
        section.focus({preventScroll:true});
        section.scrollIntoView({behavior:reduced.matches ? 'instant' : 'smooth'});
    });
});
document.addEventListener('visibilitychange', updateMotion);
for (const query of [fine, reduced]) query.addEventListener('change', updateMotion);
updateMotion();
if (hero) observer?.observe(hero);
reveal(document.querySelector('.shop-benefits'));
document.querySelectorAll('#shop section').forEach(reveal);

export function fly(button) {
    if (reduced.matches || !Element.prototype.animate) return;
    const bag = document.getElementById('store-bag');
    const image = button.closest('article')?.querySelector('img');
    if (!bag || !button.isConnected) return;
    flight?.cancel();
    const end = bag.getBoundingClientRect();
    const start = image?.getBoundingClientRect();
    const pulse = () => document.getElementById('store-count')?.animate(
        [{transform:'scale(1)'},{transform:'scale(1.32)'},{transform:'scale(1)'}], 310);
    if (!start?.width || !end.width || end.bottom < 0 || start.bottom < 0 || start.top > innerHeight) return pulse();
    const clone = image.cloneNode();
    clone.removeAttribute('id');
    clone.alt = '';
    clone.loading = 'eager';
    clone.setAttribute('aria-hidden','true');
    clone.className = 'shop-flight';
    Object.assign(clone.style, {left:start.x+'px',top:start.y+'px',width:start.width+'px',height:start.height+'px'});
    document.body.append(clone);
    const dx = end.x + end.width/2 - start.x - start.width/2;
    const dy = end.y + end.height/2 - start.y - start.height/2;
    const animation = clone.animate([
        {transform:'translate(0,0) scale(1)',opacity:.92},
        {transform:`translate(${dx*.44}px,${dy*.58-40}px) scale(.55)`,opacity:.85},
        {transform:`translate(${dx}px,${dy}px) scale(.08)`,opacity:0}
    ], {duration:580,easing:'cubic-bezier(.2,.7,.2,1)'});
    flight = animation;
    const stop = () => animation.cancel();
    for (const event of ['scroll','resize','pagehide']) window.addEventListener(event,stop,{passive:true});
    animation.finished.then(pulse, () => {}).finally(() => {
        clone.remove();
        if (flight === animation) flight = null;
        for (const event of ['scroll','resize','pagehide']) window.removeEventListener(event,stop);
    });
}
