import { $, el, link, button, photo, money, action, summary, retry, confirmAction } from './components';
import { cartEvents, loadCart, changeCart, snapshot, requireUser } from './cart-service';

function line(item) {
    const row = el('article',null,'st-line');
    const info = el('div',null,'st-stack');
    info.append(el('strong',item.name || 'منتج غير متاح'),el('span',money(item.unit_price)));
    if (!item.is_available) info.append(el('small',item.can_adjust_quantity ? 'غير متاح بهذه الكمية. عدّل الكمية أو احذف المنتج.' : 'المنتج غير متاح. احذفه للمتابعة.'));
    const controls = el('div',null,'st-controls');
    for (const delta of [-1,1]) {
        const next = delta < 0 ? Math.min(item.quantity-1,item.stock_quantity) : item.quantity+1;
        const b = button(delta < 0 ? '−' : '+', b => action(b,()=>changeCart('patch','items/'+item.id,{quantity:next}),'حُدّثت الكمية.'));
        b.setAttribute('aria-label',(delta < 0 ? 'تقليل كمية ' : 'زيادة كمية ')+item.name);
        b.disabled = !item.can_adjust_quantity || next < 1 || next > Math.min(item.stock_quantity,1000000);
        if (delta > 0) controls.append(el('span',item.quantity));
        controls.append(b);
    }
    controls.append(button('حذف', b => action(b,()=>changeCart('delete','items/'+item.id),'حُذف المنتج.')));
    info.append(controls);
    row.append(photo(item.image,item.name),info,el('strong',money(item.subtotal)));
    return row;
}
export function renderCart(host, full) {
    const cart = snapshot();
    if (!cart) return;
    host.replaceChildren();
    if (!cart.items.length) {
        host.append(el('h2','سلتك فارغة'),link('تصفح المنتجات','/store','btn-primary'));
        return;
    }
    host.append(...cart.items.map(line),summary(cart));
    if (cart.has_unavailable_items) host.append(el('p','راجع المنتجات غير المتاحة قبل المتابعة.'));
    if (cart.can_checkout) host.append(link('متابعة إلى إتمام الطلب','/store/checkout','btn-primary'));
    if (!full) host.append(link('عرض السلة','/store/cart','btn-secondary'));
    else host.append(button('إفراغ السلة', async b => {
        if (await confirmAction('إفراغ سلة التسوق؟')) await action(b,()=>changeCart('delete','clear'),'أُفرغت السلة.');
    }));
}
export async function displayCart(host,full) {
    try { await loadCart(); renderCart(host,full); }
    catch { retry(host,()=>displayCart(host,full)); }
}
if ($('store-cart-page') && requireUser()) {
    const host = $('store-cart-page');
    cartEvents.addEventListener('change',()=>renderCart(host,true));
    displayCart(host,true);
}
