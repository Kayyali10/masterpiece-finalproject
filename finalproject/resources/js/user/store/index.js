import '../../../css/user/store-landing.css';
import '../../../css/user/store-catalog.css';
import { createIcons, Shield, Bug, Scan, Leaf, HardHat, House, Grid2X2, ShoppingBag,
    ShoppingCart, ArrowLeft, PackageSearch, BadgeCheck, Wallet, Headset, Layers,
    Star, ShieldCheck, SlidersHorizontal, BookOpen, Check, LoaderCircle, X, ChevronDown, PackageCheck, RefreshCw, Search, List, PackageOpen } from 'lucide';
import { $, get, card, button, el, retry, pager, money, categoryName, storeText as t } from './components';
import { reveal, stopReveal } from './landing-motion';
import { createCartFeedback } from './product-feedback';

const icons = { Shield, Bug, Scan, Leaf, HardHat, House, Grid2X2, ShoppingBag, ShoppingCart, ArrowLeft,
    PackageSearch, BadgeCheck, Wallet, Headset, Layers, Star, ShieldCheck, SlidersHorizontal, BookOpen, Check, LoaderCircle, X, ChevronDown, PackageCheck, RefreshCw, Search, List, PackageOpen };
function paint(root) { createIcons({root, icons, attrs: {'aria-hidden': 'true'}}); }
function icon(name) {
    const i = el('i');
    i.dataset.lucide = name;
    return i;
}
paint($('shop'));
const form = $('store-filter'), grid = $('product-grid'), dialog = $('mobile-filter');
const keys = ['category_slug','min_price','max_price','in_stock','search','sort','page'];
const numberFormatter = new Intl.NumberFormat(t('ar-JO', 'en-JO'));
const formatNumber = n => numberFormatter.format(n);
const filterKeys = ['category_slug','min_price','max_price','in_stock','search'];
const supportedSort = ['latest','oldest','price_asc','price_desc','name_asc','name_desc'];
const reducedMotion = matchMedia('(prefers-reduced-motion: reduce)');
const mobileLayout = matchMedia('(max-width: 900px)');
const categoryIcons = {'snake-protection':'shield','scorpion-control':'scan','spider-control':'bug','insect-control':'leaf','safety-equipment':'hard-hat','home-protection':'house'};
const categoryArt = {
    'snake-protection':'store/snake.webp', 'scorpion-control':'store/scorpion.webp',
    'spider-control':'store/spider.webp', 'safety-equipment':'reports/first-aid.webp',
    'insect-control':'/storage/products/WG-025.webp', 'home-protection':'/storage/products/WG-004.webp'
};

let categories = [], controller, timer, firstLoad = true;
const cartFeedback = createCartFeedback($('shop'));
function product(p) {
    const node = card(p, cartFeedback.onState);
    const add = node.querySelector('button');
    cartFeedback.prepare(add, p);
    node.querySelector('small').textContent = categoryName(p.category);
    node.querySelector('h3').dir = 'auto';
    if (p.is_featured) {
        const badge = el('span',t('مميز','Featured'),'shop-badge');
        badge.prepend(icon('star'));
        node.firstChild.append(badge);
    }
    if (!p.stock_quantity) node.classList.add('sold-out');
    node.dataset.enter = '';
    paint(node);
    return node;
}
function renderProducts(host, items, animate) {
    stopReveal(host);
    const cards = items.map(product);
    if (host === grid) cards.forEach(node => {
        const title = node.querySelector('h3 a');
        const details = el('a', t('عرض التفاصيل','View details'), 'catalog-detail');
        details.href = title.href;
        details.setAttribute('aria-label', t('عرض تفاصيل ', 'View details for ') + title.textContent);
        details.append(icon('arrow-left'));
        node.querySelector('.st-card-body').append(details);
        node.firstElementChild.setAttribute('aria-label', title.textContent);
        paint(details);
    });
    host.replaceChildren(...cards);
    if (animate) reveal(host);
    else host.classList.add('shop-updated');
}
function browse(patch) {
    change(patch);
    const catalog = $('catalog');
    catalog.focus({preventScroll:true});
    catalog.scrollIntoView({behavior:matchMedia('(prefers-reduced-motion: reduce)').matches ? 'instant' : 'smooth'});
}
const cleared = Object.fromEntries(keys.map(k=>[k,null]));
$('shop-all').onclick = () => browse(cleared);
$('shop-equipment').onclick = e => {
    e.preventDefault();
    browse({...cleared, category_slug:categories.find(c=>c.slug==='safety-equipment')?.slug});
};
function state() {
    const q = new URLSearchParams(location.search), p = {};
    for (const k of keys) if (q.get(k)) p[k] = q.get(k);
    for (const k of ['min_price','max_price']) {
        if (!p[k] || !/^\+?(?:\d+(?:\.\d*)?|\.\d+)(?:e[+-]?\d+)?$/i.test(p[k]) || !Number.isFinite(Number(p[k]))) delete p[k];
    }
    if (Number(p.max_price)<Number(p.min_price)) delete p.max_price;
    if (!['0','1'].includes(p.in_stock)) delete p.in_stock;
    if (!supportedSort.includes(p.sort)) delete p.sort;
    if (!/^[1-9]\d{0,6}$/.test(p.page)) delete p.page;
    if (p.search) p.search=p.search.slice(0,200);
    if (p.category_slug?.length>180) delete p.category_slug;
    return p;
}
function change(patch, replace = false) {
    clearTimeout(timer);
    const url = new URL(location.href);
    // Preserve the latest search draft when another control is used during debounce.
    const next = {...state(),search:$('store-search').value.trim(),page:null,...patch};
    for (const k of keys) {
        if (next[k]) url.searchParams.set(k,next[k]);
        else url.searchParams.delete(k);
    }
    if (url.href !== location.href) history[replace?'replaceState':'pushState']({},'',url);
    load();
}
function activeFilters(p) {
    const chips = [];
    if (p.category_slug) {
        const c = categories.find(c => c.slug === p.category_slug);
        chips.push([['category_slug'], c ? categoryName(c) : p.category_slug]);
    }
    if (p.min_price || p.max_price) {
        const min = p.min_price ? money(p.min_price) : '';
        const max = p.max_price ? money(p.max_price) : '';
        const value = min && max ? min + ' – ' + max : min ? t('من ', 'From ') + min : t('حتى ', 'Up to ') + max;
        chips.push([['min_price','max_price'], value]);
    }
    if (p.in_stock) chips.push([['in_stock'], p.in_stock === '1' ? t('متوفر', 'In stock') : t('نفد المخزون', 'Out of stock')]);
    if (p.search) chips.push([['search'], t('بحث: ', 'Search: ') + p.search]);

    const host = $('catalog-active');
    const focused = host.contains(document.activeElement) ? document.activeElement.dataset.remove : null;
    host.replaceChildren();
    host.hidden = !chips.length;
    $('catalog-filter-count').textContent = formatNumber(chips.length);
    $('catalog-filter-count').hidden = !chips.length;
    if (!chips.length && focused !== null) $('store-search').focus({preventScroll:true});
    for (const [fields, value] of chips) {
        const chip = button(value, () => change(Object.fromEntries(fields.map(field => [field, null]))), 'catalog-chip');
        chip.dataset.remove = fields.join(',');
        chip.dir = 'auto';
        chip.setAttribute('aria-label', t('إزالة فلتر ', 'Remove filter ') + value);
        chip.append(icon('x'));
        host.append(chip);
    }
    if (chips.length > 1) {
        const all = button(t('مسح الكل', 'Clear all'), reset, 'catalog-clear');
        all.dataset.remove = 'all';
        host.append(all);
    }
    paint(host);
    if (focused !== null && chips.length) {
        const next = [...host.querySelectorAll('button')].find(b => b.dataset.remove === focused) || host.querySelector('button');
        next?.focus({preventScroll:true});
    }
}

function syncForm(p) {
    const category = form.elements.category_slug;
    // Retain a deep-linked slug until options arrive, including if options fail.
    category.querySelectorAll('[data-provisional]').forEach(o => o.remove());
    if (p.category_slug && ![...category.options].some(o => o.value === p.category_slug)) {
        const option = new Option(p.category_slug,p.category_slug);
        option.dataset.provisional = '';
        category.add(option);
    }
    for (const field of form.elements) if (field.name) field.value=p[field.name] ?? '';
    for (const b of $('store-categories').querySelectorAll('button[data-slug]'))
        b.setAttribute('aria-pressed',String(b.dataset.slug===(p.category_slug||'')));
}

function pendingResults() {
    if (grid.inert) return;
    grid.setAttribute('aria-busy','true');
    grid.inert = true;
    $('pages').inert = true;
    $('catalog-paging').dataset.loading = 'true';
    $('result-count').textContent=t('جارٍ تحميل المنتجات…','Loading products…');
    if (!grid.querySelector('.st-card')) {
        const skeletons = Array.from({length:6}, () => {
            const skeleton = el('div',null,'catalog-skeleton st-card');
            skeleton.setAttribute('aria-hidden','true');
            skeleton.append(el('div'),el('span'),el('span'),el('span'));
            return skeleton;
        });
        grid.replaceChildren(...skeletons);
    }
}

function catalogMessage(kind, message, actionLabel, action) {
    const box = el('div', null, 'catalog-message');
    box.append(icon(kind === 'error' ? 'refresh-cw' : 'package-open'), el('p', message));
    if (action) box.append(button(actionLabel, action, 'st-button'));
    stopReveal(grid);
    grid.replaceChildren(box);
    paint(box);
}

async function load() {
    clearTimeout(timer);
    form.max_price.setCustomValidity('');
    controller?.abort();
    controller = new AbortController();
    const signal = controller.signal, p = state();
    $('store-search').value=p.search || '';
    $('store-sort').value=p.sort || 'latest';
    syncForm(p);
    activeFilters(p);
    pendingResults();
    try {
        const result = await get('/products',{params:{...p,per_page:12},signal});
        if (signal.aborted) return;
        if (result.current_page>result.last_page) {change({page:result.last_page},true);return;}
        if (!result.data.length) {
            const filtered = filterKeys.some(key => p[key]);
            catalogMessage('empty',filtered ? t('لا توجد منتجات مطابقة لبحثك','No products match your search.')
                : t('لا توجد منتجات متاحة حاليًا','No products are currently available.'),
                filtered ? t('إعادة ضبط الفلاتر','Reset Filters') : t('إعادة المحاولة','Try again'), filtered ? reset : load);
        } else {
            renderProducts(grid,result.data,firstLoad);
            firstLoad = false;
        }
        $('result-count').textContent = result.total
            ? t('عرض ', 'Showing ') + formatNumber(result.from) + '–' + formatNumber(result.to) + t(' من ', ' of ') + formatNumber(result.total) + t(' منتجًا', ' products')
            : t('٠ منتجات', '0 products');
        $('catalog-page-range').textContent = t('صفحة ', 'Page ') + formatNumber(result.current_page) + t(' من ', ' of ') + formatNumber(result.last_page);
        pager($('pages'),result,n=>{
            $('catalog-title').scrollIntoView({behavior:reducedMotion.matches ? 'instant' : 'smooth',block:'start'});
            $('catalog').focus({preventScroll:true});
            change({page:n});
        });
        $('catalog-paging').hidden = result.last_page < 2;
    } catch {
        if (!signal.aborted) {
            $('result-count').textContent=t('تعذّر تحميل المنتجات','Unable to load products');
            $('pages').replaceChildren();
            $('catalog-paging').hidden = true;
            catalogMessage('error', t('حدث خطأ أثناء تحميل المنتجات. حاول مجددًا.','Something went wrong while loading products. Try again.'), t('إعادة المحاولة','Try again'), load);
        }
    } finally {
        if (!signal.aborted) {
            grid.setAttribute('aria-busy','false');
            grid.inert = false;
            $('pages').inert = false;
            delete $('catalog-paging').dataset.loading;
        }
    }
}
function reset() {
    form.max_price.setCustomValidity('');
    change(cleared);
}
async function loadCategories() {
    const chips = $('store-categories');
    try {
        categories = await get('/product-categories/options');
        const sel = form.elements.category_slug;
        const selected = sel.value;
        sel.querySelectorAll('option:not([value=""])').forEach(o=>o.remove());
        chips.replaceChildren();
        for (const c of categories) {
            const title = categoryName(c);
            sel.add(new Option(title,c.slug));
            const b = button(title,()=>browse({category_slug:c.slug}), 'shop-category');
            b.dataset.slug = c.slug;
            b.dataset.enter = '';
            const img = el('img');
            const art = Object.hasOwn(categoryArt,c.slug) ? categoryArt[c.slug] : 'reports/field-observer.webp';
            img.src = art.startsWith('/') ? art : '/assets/user/images/'+art;
            img.loading = 'lazy';
            img.alt = '';
            img.onerror = () => img.remove();
            b.prepend(img,icon(Object.hasOwn(categoryIcons,c.slug) ? categoryIcons[c.slug] : 'grid-2-x2'));
            b.append(icon('arrow-left'));
            b.setAttribute('aria-pressed',String(state().category_slug===c.slug));
            chips.append(b);
        }
        $('categories').hidden = !categories.length;
        document.querySelector('.shop-actions a[href="#categories"]').hidden = !categories.length;
        paint(chips);
        reveal(chips);
        const slug = selected || state().category_slug || '';
        if (slug && ![...sel.options].some(o => o.value===slug)) {
            const option = new Option(slug,slug);
            option.dataset.provisional = '';
            sel.add(option);
        }
        sel.value = slug;
        $('catalog-category-error').hidden = true;
        activeFilters(state());
    } catch {
        retry(chips,loadCategories);
        $('catalog-category-error').hidden = false;
        $('catalog-category-error').textContent = t('تعذّر تحميل التصنيفات.','Unable to load categories.');
        $('catalog-category-error').append(button(t('إعادة المحاولة','Try again'), loadCategories));
    }
}
$('store-search').oninput=e=>{const search=e.target.value.trim();controller?.abort();pendingResults();clearTimeout(timer);timer=setTimeout(()=>change({search}),300);};
$('store-sort').onchange=e=>change({sort:e.target.value});
form.onsubmit=e=>{
    e.preventDefault();
    const p=Object.fromEntries(new FormData(form));
    if(p.min_price && p.max_price && +p.min_price>+p.max_price){form.max_price.closest('details').open=true;form.max_price.setCustomValidity(t('أعلى سعر يجب أن يساوي أقل سعر أو يزيد عليه.','Maximum price must be at least the minimum.'));form.reportValidity();return;}
    if(dialog.open) dialog.close();
    change(p);
};
form.oninput=()=>form.max_price.setCustomValidity('');
form.addEventListener('invalid', e=> { const group=e.target.closest('details'); if(group) group.open=true; },true);
$('store-reset').onclick=()=>{if(dialog.open)dialog.close();reset();};
$('open-filter').onclick=()=>{
    syncForm(state());
    dialog.append(form);
    dialog.showModal();
    $('close-filter').focus({preventScroll:true});
};
$('close-filter').onclick=()=>dialog.close();
dialog.addEventListener('click', event => {
    if (event.target === dialog) dialog.close();
});
dialog.onclose=()=>{
    $('filter-slot').append(form);
    if (mobileLayout.matches) $('open-filter').focus({preventScroll:true});
};
mobileLayout.addEventListener('change', event => {
    if (!event.matches && dialog.open) dialog.close();
});
document.querySelectorAll('.catalog-view button').forEach(b => b.onclick=()=>{
    if (grid.dataset.view === b.dataset.view) return;
    grid.dataset.view = b.dataset.view;
    document.querySelectorAll('.catalog-view button').forEach(other => other.setAttribute('aria-pressed',String(other===b)));
    if (!reducedMotion.matches) grid.animate([{opacity:.65},{opacity:1}],{duration:200});
});
window.addEventListener('popstate',load);
load();loadCategories();
async function featured() {
    try {
        const items = await get('/products/featured',{params:{limit:4}});
        $('featured').hidden = !items.length;
        renderProducts($('featured-list'),items,true);
    } catch {
        $('featured').hidden = false;
        retry($('featured-list'), featured);
    }
}
featured();
$('shop').addEventListener('focusin', e => {
    if (!e.target.matches(':focus-visible')) return;
    const launcher = document.querySelector('.chatbot-launcher')?.getBoundingClientRect();
    const rect = e.target.getBoundingClientRect();
    if (launcher?.width && rect.left < launcher.right && rect.bottom > launcher.top)
        e.target.scrollIntoView({block:'center',behavior:'instant'});
});
