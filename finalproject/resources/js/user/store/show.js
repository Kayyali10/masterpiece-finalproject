import '../../../css/user/store-landing.css';
import '../../../css/user/store-details.css';
import { createIcons, ShoppingBag, ArrowLeft, Maximize2, X, Minus, Plus, CheckCircle2,
    Package, PackageX, Tag, BookOpen, ClipboardList, ShieldAlert, ChevronDown, Layers, Info, ImageOff } from 'lucide';
import { $, get, el, card, photo, price, addButton, button, link, categoryName, storeText as t } from './components';
import { cartEvents, snapshot } from './cart-service';
import { reveal } from './landing-motion';
import { createCartFeedback } from './product-feedback';

const root = $('product-page');
const host = $('product-detail');
const endpoint = '/products/' + encodeURIComponent(host.dataset.slug);
const initialSkeleton = [...host.children].map(node => node.cloneNode(true));
const viewer = $('pd-image-viewer');
const reduced = matchMedia('(prefers-reduced-motion: reduce)');
const icons = {ShoppingBag, ArrowLeft, Maximize2, X, Minus, Plus, CheckCircle2, Package, PackageX,
    Tag, BookOpen, ClipboardList, ShieldAlert, ChevronDown, Layers, Info, ImageOff};
const formatter = new Intl.NumberFormat(t('ar-JO','en-JO'));
let syncQuantity = () => {};
let viewerTrigger;

function icon(name) {
    const element = el('i');
    element.dataset.lucide = name;
    return element;
}
function paint(container) {
    createIcons({root: container, icons, attrs: {'aria-hidden': 'true'}});
}
const feedback = createCartFeedback(root, () => syncQuantity());
const categoryUrl = p => '/store?category_slug=' + encodeURIComponent(p.category.slug);
const description = value => typeof value === 'string' ? value.trim() : '';

function renderBreadcrumb(p) {
    const current = $('pd-crumb-product');
    current.textContent = p.name;
    const category = link(categoryName(p.category), categoryUrl(p));
    category.dir = 'auto';
    const separator = el('span', '/');
    separator.setAttribute('aria-hidden', 'true');
    $('pd-crumb-category')?.remove();
    $('pd-crumb-divider')?.remove();
    category.id = 'pd-crumb-category';
    separator.id = 'pd-crumb-divider';
    current.before(category, separator);
    current.dir = 'auto';
}

function gallery(p) {
    const figure = el('figure', null, 'pd-gallery');
    const box = photo(p.image, p.name, false);
    const image = box.querySelector('img');
    const trigger = button('', () => {
        if (!image?.naturalWidth || viewer.open) return;
        viewerTrigger = trigger;
        const enlarged = image.cloneNode();
        enlarged.removeAttribute('id');
        enlarged.loading = 'eager';
        enlarged.removeAttribute('fetchpriority');
        enlarged.width = image.naturalWidth;
        enlarged.height = image.naturalHeight;
        $('pd-viewer-title').textContent = p.name;
        $('pd-viewer-photo').replaceChildren(enlarged);
        viewer.showModal();
        $('pd-viewer-close').focus({preventScroll: true});
    }, 'pd-gallery-picture');
    trigger.id = 'pd-image-open';
    trigger.setAttribute('aria-haspopup', 'dialog');
    trigger.setAttribute('aria-controls', 'pd-image-viewer');
    trigger.setAttribute('aria-label', t('تكبير صورة ', 'Enlarge image of ') + p.name);
    trigger.disabled = true;
    const zoom = el('span', t('تكبير الصورة', 'Enlarge image'), 'pd-zoom-control');
    zoom.prepend(icon('maximize-2'));
    zoom.hidden = true;
    trigger.append(box, zoom);
    figure.append(trigger);
    function imageReady() {
        const available = Boolean(image?.naturalWidth);
        trigger.disabled = !available;
        zoom.hidden = !available;
        figure.classList.toggle('pd-image-missing', !available);
        trigger.setAttribute('aria-label', available ? t('تكبير صورة ', 'Enlarge image of ') + p.name : t('صورة المنتج غير متاحة', 'Product image unavailable'));
        if (available) {
            image.width = image.naturalWidth;
            image.height = image.naturalHeight;
        } else {
            box.classList.add('pd-photo-placeholder');
            box.replaceChildren(icon('image-off'), el('span', t('الصورة غير متاحة', 'Image unavailable')));
            paint(box);
        }
    }
    if (image) {
        image.fetchPriority = 'high';
        image.addEventListener('load', imageReady, {once: true});
        image.addEventListener('error', imageReady, {once: true});
        if (image.complete) imageReady();
    } else imageReady();
    return figure;
}

$('pd-viewer-close').onclick = () => viewer.close();
viewer.addEventListener('click', event => {
    if (event.target === viewer) viewer.close();
});
viewer.addEventListener('close', () => {
    $('pd-viewer-photo').replaceChildren();
    viewerTrigger?.focus({preventScroll: true});
    viewerTrigger = null;
});

function purchasePanel(p) {
    const info = el('div', null, 'pd-purchase');
    const category = link(categoryName(p.category), categoryUrl(p), 'pd-category');
    category.prepend(icon('tag'));
    const heading = el('h1', p.name, 'pd-title');
    heading.dir = 'auto';
    if (Array.from(p.name).length > 92) heading.classList.add('pd-title-long');
    const tags = el('div', null, 'pd-tags');
    tags.append(category);
    info.append(tags, heading);

    const text = description(p.description);
    if (text) {
        const points = Array.from(text);
        const preview = el('p', points.length > 190 ? points.slice(0,190).join('') + '…' : text, 'pd-preview');
        preview.dir = 'auto';
        info.append(preview, link(t('اقرأ وصف المنتج', 'Read product description'), '#product-information', 'pd-read-description'));
    }

    const pricing = el('div', null, 'pd-pricing');
    const amount = price(p);
    const stock = Number(p.stock_quantity);
    const available = stock > 0;
    const availability = el('span', available ? t('متوفر بالمخزون', 'In stock') : t('غير متوفر حاليًا', 'Currently unavailable'), 'pd-stock');
    availability.dataset.available = String(available);
    availability.prepend(icon(available ? 'check-circle-2' : 'package-x'));
    pricing.append(amount, availability);
    info.append(pricing);
    if (available) info.append(el('p', t('الكمية المتوفرة: ', 'Available quantity: ') + formatter.format(stock), 'pd-stock-count'));

    const quantityArea = el('div', null, 'pd-quantity-area');
    const label = el('label', t('الكمية', 'Quantity'), 'pd-quantity-label');
    label.htmlFor = 'pd-quantity';
    const quantity = el('input');
    Object.assign(quantity, {id:'pd-quantity', type:'number', inputMode:'numeric', min:'1', max:String(Math.max(1, Math.min(1000000, stock))), step:'1', value:'1', dir:'ltr'});
    const minus = button('', () => stepQuantity(-1), 'pd-icon-button');
    minus.id = 'pd-quantity-minus';
    minus.setAttribute('aria-label', t('تقليل الكمية', 'Decrease quantity'));
    minus.append(icon('minus'));
    const plus = button('', () => stepQuantity(1), 'pd-icon-button');
    plus.id = 'pd-quantity-plus';
    plus.setAttribute('aria-label', t('زيادة الكمية', 'Increase quantity'));
    plus.append(icon('plus'));
    const stepper = el('div', null, 'pd-stepper');
    stepper.append(minus, quantity, plus);
    const add = addButton(p, () => quantity.value, feedback.onState);
    add.id = 'pd-add';
    feedback.prepare(add, p);
    const controls = el('div', null, 'pd-purchase-controls');
    controls.append(stepper, add);
    const notice = el('p', null, 'pd-quantity-notice');
    notice.id = 'pd-quantity-notice';
    notice.setAttribute('role', 'status');
    quantity.setAttribute('aria-describedby', notice.id);
    quantityArea.append(label, controls, notice);
    info.append(quantityArea);

    function limit() {
        const already = snapshot()?.items.find(item => item.product_id === p.id)?.quantity ?? 0;
        return Math.max(0, Math.min(1000000, stock) - already);
    }
    function validateQuantity(adjust = false) {
        const max = limit();
        const busy = feedback.isPending(p);
        quantity.max = String(Math.max(1, max));
        if (adjust && max > 0 && Number(quantity.value) > max) quantity.value = String(max);
        const value = quantity.valueAsNumber;
        const valid = max > 0 && Number.isInteger(value) && value >= 1 && value <= max;
        quantity.disabled = busy || max === 0;
        quantity.setAttribute('aria-invalid', String(max > 0 && !valid));
        minus.disabled = busy || max === 0 || (valid && value <= 1);
        plus.disabled = busy || max === 0 || (valid && value >= max);
        add.disabled = busy || !valid;
        add.dataset.available = String(valid);
        notice.textContent = !available ? t('هذا المنتج غير متاح للشراء حاليًا.', 'This product is currently unavailable for purchase.')
            : max === 0 ? t('الكمية المتاحة موجودة في سلتك.', 'The available quantity is already in your cart.')
            : !valid ? t('اختر كمية من 1 إلى ', 'Choose a quantity from 1 to ') + formatter.format(max)
            : '';
        notice.hidden = !notice.textContent;
    }
    function stepQuantity(delta) {
        const max = limit();
        if (!max || feedback.isPending(p)) return;
        const value = quantity.valueAsNumber;
        quantity.value = String(Math.max(1, Math.min(max, Number.isInteger(value) ? value + delta : 1)));
        validateQuantity();
        if (!reduced.matches) quantity.animate([{opacity:.6},{opacity:1}], {duration:140});
    }
    quantity.addEventListener('input', () => validateQuantity());
    syncQuantity = () => validateQuantity(true);
    cartEvents.addEventListener('change', syncQuantity);
    window.addEventListener('pagehide', () => cartEvents.removeEventListener('change', syncQuantity), {once:true});
    validateQuantity();
    return info;
}

function information(p) {
    const fields = [
        ['description', t('وصف المنتج','Product Description'), 'book-open'],
        ['usage_instructions', t('طريقة الاستخدام','Usage Instructions'), 'clipboard-list'],
        ['safety_warnings', t('تنبيهات السلامة','Safety Information'), 'shield-alert'],
    ];
    const sections = fields.flatMap(([key, title, glyph]) => {
        const value = description(p[key]);
        if (!value) return [];
        const item = el('details', null, 'pd-information-item');
        item.dataset.enter = '';
        item.open = key === 'description';
        const summary = el('summary');
        summary.append(icon(glyph), el('span', title), icon('chevron-down'));
        const body = el('div', null, 'pd-information-content');
        const text = el('p', value);
        text.dir = 'auto';
        body.append(text);
        if (key === 'safety_warnings') {
            const more = link(t('استكشف الموسوعة العلمية', 'Explore the Encyclopedia'), '/encyclopedia', 'pd-back');
            more.append(icon('arrow-left'));
            body.append(more);
        }
        item.append(summary, body);
        return [item];
    });
    $('pd-information-body').replaceChildren(...sections);
    $('product-information').hidden = !sections.length;
    paint($('product-information'));
    if (sections.length) reveal($('product-information'));
}

async function related(p) {
    const section = $('related'), grid = $('related-grid');
    $('pd-related-link').href = categoryUrl(p);
    try {
        const items = (await get(endpoint + '/related', {params:{limit:4}})).filter(item => item.id !== p.id);
        if (!items.length) {
            section.hidden = true;
            return;
        }
        grid.dataset.count = String(items.length);
        grid.replaceChildren(...items.map(item => {
            const node = card(item, feedback.onState);
            feedback.prepare(node.querySelector('button'), item);
            node.querySelector('small').textContent = categoryName(item.category);
            node.querySelector('h3').dir = 'auto';
            node.dataset.enter = '';
            return node;
        }));
        section.hidden = false;
        reveal(section);
    } catch {
        section.hidden = false;
        delete grid.dataset.count;
        const error = el('div', null, 'pd-related-error');
        error.append(el('p', t('تعذّر تحميل المنتجات المرتبطة.', 'Unable to load related products.')),
            button(t('إعادة المحاولة', 'Try again'), () => related(p)));
        grid.replaceChildren(error);
    }
}

function makeSticky(panel) {
    const header = $('site-header');
    const update = () => {
        const headerHeight = header?.offsetHeight ?? 0;
        host.style.setProperty('--pd-header-offset', headerHeight + 24 + 'px');
        panel.classList.toggle('pd-sticky', innerWidth >= 1024 && panel.offsetHeight + headerHeight + 48 <= innerHeight);
    };
    const observer = typeof ResizeObserver !== 'undefined' ? new ResizeObserver(update) : null;
    observer?.observe(panel);
    if (header) observer?.observe(header);
    window.addEventListener('resize', update, {passive:true});
    window.addEventListener('pagehide', () => {
        observer?.disconnect();
        window.removeEventListener('resize', update);
    }, {once:true});
    update();
}

function showError(notFound) {
    const box = el('div', null, 'pd-error');
    const glyph = icon(notFound ? 'package-x' : 'info');
    const title = el('h1', notFound ? t('المنتج غير متاح', 'Product unavailable') : t('تعذّر تحميل المنتج', 'Unable to load product'));
    const message = el('p', notFound ? t('قد يكون المنتج غير متاح أو لم يعد ضمن المتجر.', 'This product may no longer be available in the store.')
        : t('تحقق من الاتصال وحاول مجددًا.', 'Check your connection and try again.'));
    const actions = el('div', null, 'pd-error-actions');
    actions.append(link(t('العودة إلى المتجر','Back to Store'), '/store', 'btn-primary'));
    if (!notFound) actions.append(button(t('إعادة المحاولة','Try again'), load));
    box.append(glyph, title, message, actions);
    host.replaceChildren(box);
    host.classList.add('pd-failed');
    root.querySelector('.pd-footer-link').hidden = true;
    $('pd-loading-status').textContent = title.textContent;
    paint(box);
}

async function load() {
    host.classList.remove('pd-failed', 'pd-ready');
    // The imported stylesheet now reserves the full skeleton layout.
    host.style.removeProperty('min-height');
    $('pd-information-skeleton').hidden = false;
    root.querySelector('.pd-footer-link').hidden = false;
    host.setAttribute('aria-busy', 'true');
    $('pd-loading-status').textContent = t('جارٍ تحميل المنتج…', 'Loading product…');
    host.replaceChildren(...initialSkeleton.map(node => node.cloneNode(true)));
    try {
        const p = await get(endpoint);
        renderBreadcrumb(p);
        document.title = p.name + ' | WildGuard';
        const panel = purchasePanel(p);
        host.replaceChildren(gallery(p), panel);
        paint(host);
        host.classList.add('pd-ready');
        $('pd-loading-status').textContent = t('تم تحميل تفاصيل المنتج', 'Product details loaded');
        information(p);
        makeSticky(panel);
        related(p);
    } catch (error) {
        showError(error.response?.status === 404);
    } finally {
        $('pd-information-skeleton').hidden = true;
        host.setAttribute('aria-busy', 'false');
    }
}

root.addEventListener('focusin', event => {
    if (!event.target.matches(':focus-visible') || viewer.open) return;
    const raed = document.querySelector('.chatbot-launcher')?.getBoundingClientRect();
    const rect = event.target.getBoundingClientRect();
    if (raed?.width && rect.left < raed.right && rect.right > raed.left && rect.bottom > raed.top && rect.top < raed.bottom)
        event.target.scrollIntoView({block:'center',behavior:'instant'});
});
paint(root);
load();
