import api from '../api';
import { changeCart, requireUser, snapshot } from './cart-service';

export const $ = id => document.getElementById(id);
export const get = async (url, config) => (await api.get(url, config)).data.data;
export const money = value => value == null || !Number.isFinite(Number(value)) ? '—' :
    new Intl.NumberFormat('ar-JO', {style:'currency', currency:'JOD', minimumFractionDigits:2, maximumFractionDigits:2}).format(value);
export function el(tag, text, cls) {
    const node = document.createElement(tag);
    if (text != null) node.textContent = text;
    if (cls) node.className = cls;
    return node;
}
export function link(text, url, cls) {
    const a = el('a', text, cls);
    a.href = url;
    return a;
}
export function button(text, fn, cls = 'st-button') {
    const b = el('button', text, cls);
    b.type = 'button';
    b.onclick = () => fn(b);
    return b;
}
export const productUrl = slug => '/store/' + encodeURIComponent(slug);
export function photo(path, name, lazy = true) {
    const box = el('span', null, 'st-photo');
    const img = el('img');
    img.alt = name ?? '';
    img.loading = lazy ? 'lazy' : 'eager';
    img.onerror = () => box.replaceChildren(el('span', 'الصورة غير متاحة'));
    if (/^products\/[\w.-]+\.(webp|png|jpe?g)$/i.test(path)) {
        img.src = '/storage/' + path;
        box.append(img);
    } else img.onerror();
    return box;
}
export function price(p) {
    const wrap = el('strong', money(p.sale_price ?? p.price), 'st-price');
    if (p.sale_price != null && Number(p.sale_price) < Number(p.price)) wrap.append(' ', el('del', money(p.price)));
    return wrap;
}
export function notify(text) {
    const host = $('store-cart-drawer').open ? $('drawer-feedback') : $('store-feedback');
    $('drawer-feedback').textContent = '';
    $('store-feedback').textContent = '';
    host.textContent = text;
    clearTimeout(notify.timer);
    notify.timer = setTimeout(() => { host.textContent = ''; }, 4500);
}
export function feedback(error) {
    if (error.message === 'busy') return 'انتظر اكتمال تحديث السلة.';
    const message = error.response?.data?.message;
    if (typeof message === 'string' && message.startsWith('Insufficient stock for ')) return 'تغيّر المخزون. راجع كميات المنتجات في سلتك.';
    const messages = new Map([
        ['Requested quantity exceeds available stock', 'الكمية المطلوبة تتجاوز المخزون المتاح.'],
        ['Cart cannot contain more than 50 different products', 'تتسع السلة لخمسين منتجًا مختلفًا.'],
        ['Your cart contains unavailable products', 'تحتوي السلة على منتجات غير متاحة.'],
        ['Product is not available', 'هذا المنتج غير متاح.'],
        ['Delivery address not found', 'لم يُعثر على عنوان التوصيل. اختر عنوانًا صالحًا.'],
        ['Your cart is empty', 'سلة التسوق فارغة.'],
        ['Only pending orders can be cancelled', 'تغيّرت حالة الطلب وتعذّر إلغاؤه.'],
        ['This order payment cannot be cancelled', 'حالة الدفع الحالية لا تسمح بإلغاء الطلب.']
    ]);
    if (messages.has(message)) return messages.get(message);
    if (error.response?.status === 422) return 'تعذّر تنفيذ الطلب. تحقّق من البيانات والكمية المتاحة.';
    if (error.response?.status === 404) return 'لم يعد هذا العنصر متاحًا.';
    return 'تعذّر الاتصال بالخدمة. حاول مجددًا.';
}
export async function action(b, fn, message) {
    b.disabled = true;
    try {
        await fn();
        if (message) notify(message);
    } catch (error) { notify(feedback(error)); }
    finally { b.disabled = false; }
}
export function addButton(p, quantity = () => 1) {
    const b = button('أضف إلى السلة', b => {
        if (!requireUser()) return;
        const n = Number(quantity());
        const already = snapshot()?.items.find(item => item.product_id === p.id)?.quantity ?? 0;
        if (!Number.isInteger(n) || n < 1 || n > 1000000 || n + already > p.stock_quantity) {
            notify('اختر كمية ضمن المخزون المتاح.'); return;
        }
        action(b, () => changeCart('post','items',{product_id:p.id,quantity:n}), 'أُضيف المنتج إلى السلة.');
    }, 'btn-primary');
    b.disabled = !p.stock_quantity || p.is_active === false;
    return b;
}
export function card(p) {
    const article = el('article', null, 'st-card');
    const imageLink = link('', productUrl(p.slug));
    imageLink.append(photo(p.image,p.name));
    const body = el('div', null, 'st-card-body');
    const heading = el('h3');
    heading.append(link(p.name,productUrl(p.slug)));
    body.append(el('small',p.category?.name),heading,price(p),el('small',p.stock_quantity > 0 ? 'متوفر' : 'نفد المخزون'),addButton(p));
    article.append(imageLink,body);
    return article;
}
export function retry(host, fn, message = 'تعذّر تحميل البيانات.') {
    host.replaceChildren(el('p',message),button('إعادة المحاولة',fn));
}
export function pager(host, page, select) {
    host.replaceChildren();
    if (page.last_page < 2) return;
    const add = (label,n) => {
        const b = button(label, () => select(n));
        b.disabled = n < 1 || n > page.last_page;
        if (label === String(page.current_page)) b.setAttribute('aria-current','page');
        host.append(b);
    };
    add('السابق',page.current_page-1);
    for (let i=Math.max(1,page.current_page-2); i<=Math.min(page.last_page,page.current_page+2); i++) add(String(i),i);
    add('التالي',page.current_page+1);
}
export function summary(cart) {
    const box = el('section',null,'st-panel st-stack');
    box.append(el('h2','ملخص الطلب'),el('p','عدد القطع: '+cart.total_quantity),el('strong','المجموع الفرعي: '+money(cart.subtotal)));
    return box;
}
export function confirmAction(title, message = '', confirmLabel = 'تأكيد') {
    const d = el('dialog',null,'st-dialog');
    d.setAttribute('aria-label',title);
    d.append(el('h2',title));
    if (message) d.append(el('p',message));
    d.append(button('تراجع',()=>d.close()),button(confirmLabel,()=>d.close('yes'),'btn-primary'));
    document.body.append(d);
    return new Promise(resolve => {
        d.onclose = () => { resolve(d.returnValue === 'yes'); d.remove(); };
        d.showModal();
    });
}
