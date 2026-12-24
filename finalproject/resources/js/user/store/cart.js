import { $, storeText, el, link, button, photo, money, action, summary, retry, confirmAction } from './components';
import { cartEvents, loadCart, changeCart, snapshot, requireUser } from './cart-service';

function line(item) {
    const row = el('article',null,'st-line');
    const info = el('div',null,'st-stack');
    info.append(el('strong',item.name || storeText('منتج غير متاح', 'Unavailable product')),el('span',money(item.unit_price)));
    if (!item.is_available) info.append(el('small',item.can_adjust_quantity ? storeText('غير متاح بهذه الكمية. عدّل الكمية أو احذف المنتج.', 'Adjust the quantity or remove this product.') : storeText('المنتج غير متاح. احذفه للمتابعة.', 'Remove this unavailable product to continue.')));
    const controls = el('div',null,'st-controls');
    for (const delta of [-1,1]) {
        const next = delta < 0 ? Math.min(item.quantity-1,item.stock_quantity) : item.quantity+1;
        const b = button(delta < 0 ? '−' : '+', b => action(b,()=>changeCart('patch','items/'+item.id,{quantity:next}),storeText('حُدّثت الكمية.', 'Quantity updated.')));
        b.setAttribute('aria-label',(delta < 0 ? storeText('تقليل كمية ', 'Decrease quantity of ') : storeText('زيادة كمية ', 'Increase quantity of '))+item.name);
        b.disabled = !item.can_adjust_quantity || next < 1 || next > Math.min(item.stock_quantity,1000000);
        if (delta > 0) controls.append(el('span',item.quantity));
        controls.append(b);
    }
    controls.append(button(storeText('حذف', 'Remove'), b => action(b,()=>changeCart('delete','items/'+item.id),storeText('حُذف المنتج.', 'Product removed.'))));
    info.append(controls);
    row.append(photo(item.image,item.name),info,el('strong',money(item.subtotal)));
    return row;
}
export function renderCart(host, full) {
    const cart = snapshot();
    if (!cart) return;
    host.replaceChildren();
    if (!cart.items.length) {
        host.append(el('h2',storeText('سلتك فارغة', 'Your cart is empty')),link(storeText('تصفح المنتجات', 'Browse products'),'/store','btn-primary'));
        return;
    }
    host.append(...cart.items.map(line),summary(cart));
    if (cart.has_unavailable_items) host.append(el('p',storeText('راجع المنتجات غير المتاحة قبل المتابعة.', 'Review unavailable items before proceeding.')));
    if (cart.can_checkout) host.append(link(storeText('متابعة إلى إتمام الطلب', 'Continue to checkout'),'/store/checkout','btn-primary'));
    if (!full) host.append(link(storeText('عرض السلة', 'View cart'),'/store/cart','btn-secondary'));
    else host.append(button('إفراغ السلة', async b => {
        if (await confirmAction('إفراغ سلة التسوق؟')) await action(b,()=>changeCart('delete','clear'),'أُفرغت السلة.');
    }));
}
export async function displayCart(host,full) {
    try { await loadCart(); renderCart(host,full); }
    catch { retry(host,()=>displayCart(host,full)); }
}

if ($('store-cart-page')) import('./cart-page').then(module => module.initializeCartPage());
