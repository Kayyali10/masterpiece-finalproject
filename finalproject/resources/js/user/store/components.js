import api from '../api';
import { changeCart, requireUser, snapshot } from './cart-service';

export const $ = id => document.getElementById(id);
const englishStore = document.documentElement.lang === 'en';
export const storeText = (ar, en) => englishStore ? en : ar;
const names = {
    'snake-protection':'Snake protection', 'scorpion-control':'Scorpion control',
    'spider-control':'Spider control', 'insect-control':'Insect control',
    'safety-equipment':'Safety equipment', 'home-protection':'Home protection'
};
export const categoryName = c => storeText(c.name, Object.hasOwn(names,c.slug) ? names[c.slug] : c.name);
export const get = async (url, config) => (await api.get(url, config)).data.data;
export const money = value => value == null || !Number.isFinite(Number(value)) ? '—' :
    new Intl.NumberFormat(storeText('ar-JO', 'en-JO'), {style:'currency', currency:'JOD', minimumFractionDigits:2, maximumFractionDigits:2}).format(value);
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
    img.onerror = () => box.replaceChildren(el('span', storeText('الصورة غير متاحة', 'Image unavailable')));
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
    if (error.message === 'busy') return storeText('انتظر اكتمال تحديث السلة.', 'Wait until the cart update finishes.');
    const message = error.response?.data?.message;
    if (typeof message === 'string' && message.startsWith('Insufficient stock for ')) return storeText('تغيّر المخزون. راجع كميات المنتجات في سلتك.', 'Stock changed. Review your cart quantities.');
    const messages = new Map([
        ['Requested quantity exceeds available stock', storeText('الكمية المطلوبة تتجاوز المخزون المتاح.', 'Requested quantity exceeds available stock.')],
        ['Cart cannot contain more than 50 different products', storeText('تتسع السلة لخمسين منتجًا مختلفًا.', 'Your cart can hold 50 distinct products.')],
        ['Your cart contains unavailable products', storeText('تحتوي السلة على منتجات غير متاحة.', 'Your cart contains unavailable products.')],
        ['Product is not available', storeText('هذا المنتج غير متاح.', 'Product unavailable.')],
        ['Delivery address not found', storeText('لم يُعثر على عنوان التوصيل. اختر عنوانًا صالحًا.', 'Delivery address not found. Choose a valid address.')],
        ['Your cart is empty', storeText('سلة التسوق فارغة.', 'Your cart is empty.')],
        ['Only pending orders can be cancelled', storeText('تغيّرت حالة الطلب وتعذّر إلغاؤه.', 'The order status changed and it cannot be cancelled.')],
        ['This order payment cannot be cancelled', storeText('حالة الدفع الحالية لا تسمح بإلغاء الطلب.', 'The current payment status does not allow cancellation.')]
    ]);
    if (messages.has(message)) return messages.get(message);
    if (error.response?.status === 422) return storeText('تعذّر تنفيذ الطلب. تحقّق من البيانات والكمية المتاحة.', 'Check the submitted details and available quantity.');
    if (error.response?.status === 404) return storeText('لم يعد هذا العنصر متاحًا.', 'This item is no longer available.');
    return storeText('تعذّر الاتصال بالخدمة. حاول مجددًا.', 'Unable to connect. Please try again.');
}
export async function action(b, fn, message) {
    b.disabled = true;
    try {
        await fn();
        if (message) notify(message);
        return true;
    } catch (error) { notify(feedback(error)); return false; }
    finally { b.disabled = false; }
}
export function addButton(p, quantity = () => 1, onState) {
    const b = button(storeText('أضف إلى السلة', 'Add to Cart'), async b => {
        if (!requireUser()) return;
        const n = Number(quantity());
        const already = snapshot()?.items.find(item => item.product_id === p.id)?.quantity ?? 0;
        if (!Number.isInteger(n) || n < 1 || n > 1000000 || n + already > p.stock_quantity) {
            notify(storeText('اختر كمية ضمن المخزون المتاح.', 'Choose a quantity within available stock.')); return;
        }
        onState?.(b, 'pending');
        const added = await action(b, () => changeCart('post','items',{product_id:p.id,quantity:n}), storeText('أُضيف المنتج إلى السلة.', 'Added to Cart'));
        onState?.(b, added ? 'added' : 'idle');
    }, 'btn-primary');
    b.disabled = !p.stock_quantity || p.is_active === false;
    return b;
}
export function card(p, onState) {
    const article = el('article', null, 'st-card');
    const imageLink = link('', productUrl(p.slug));
    imageLink.append(photo(p.image,p.name));
    const body = el('div', null, 'st-card-body');
    const heading = el('h3');
    heading.append(link(p.name,productUrl(p.slug)));
    body.append(el('small',p.category?.name),heading,price(p),el('small',p.stock_quantity > 0 ? storeText('متوفر', 'In stock') : storeText('نفد المخزون', 'Out of stock')),addButton(p, undefined, typeof onState === 'function' ? onState : undefined));
    article.append(imageLink,body);
    return article;
}
export function retry(host, fn, message = storeText('تعذّر تحميل البيانات.', 'Unable to load data.')) {
    host.replaceChildren(el('p',message),button(storeText('إعادة المحاولة', 'Try again'),fn));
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
    add(storeText('السابق', 'Previous'),page.current_page-1);
    for (let i=Math.max(1,page.current_page-2); i<=Math.min(page.last_page,page.current_page+2); i++) add(String(i),i);
    add(storeText('التالي', 'Next'),page.current_page+1);
}
export function summary(cart) {
    const box = el('section',null,'st-panel st-stack');
    box.append(el('h2',storeText('ملخص الطلب', 'Order summary')),el('p',storeText('عدد القطع: ', 'Items: ')+cart.total_quantity),el('strong',storeText('المجموع الفرعي: ', 'Subtotal: ')+money(cart.subtotal)));
    return box;
}
export function confirmAction(title, message = '', confirmLabel = storeText('تأكيد', 'Confirm')) {
    const d = el('dialog',null,'st-dialog');
    d.setAttribute('aria-label',title);
    d.append(el('h2',title));
    if (message) d.append(el('p',message));
    d.append(button(storeText('تراجع', 'Cancel'),()=>d.close()),button(confirmLabel,()=>d.close('yes'),'btn-primary'));
    document.body.append(d);
    return new Promise(resolve => {
        d.onclose = () => { resolve(d.returnValue === 'yes'); d.remove(); };
        d.showModal();
    });
}
