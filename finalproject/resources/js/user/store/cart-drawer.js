import '../../../css/user/store.css';
import { $, link, el } from './components';
import { cartEvents, loadCount, signedIn, snapshot, resetCart } from './cart-service';
import { displayCart, renderCart } from './cart';

const drawer = $('store-cart-drawer');
const host = $('store-drawer-body');
function counter(value) {
    const badge = $('store-count');
    badge.hidden = !(value > 0);
    badge.textContent = value ?? '';
    $('store-bag').setAttribute('aria-label',value > 0 ? 'سلة التسوق، عدد القطع '+value : 'سلة التسوق');
}
cartEvents.addEventListener('change', e => {
    counter(snapshot()?.total_quantity ?? e.detail);
    if (drawer.open) renderCart(host,false);
});
if (signedIn() && !$('store-cart-page') && !$('checkout-form')) loadCount().then(counter).catch(()=>{});
$('store-bag').onclick = () => {
    drawer.showModal();
    if (signedIn()) displayCart(host,false);
    else host.replaceChildren(el('p','سجّل الدخول لعرض سلة التسوق.'),link('تسجيل الدخول','/login','btn-primary'));
};
$('store-close').onclick = () => drawer.close();
drawer.onclick = e => { if (e.target === drawer && !e.target.closest('.st-drawer-inner') && (e.clientX < drawer.getBoundingClientRect().left || e.clientX > drawer.getBoundingClientRect().right)) drawer.close(); };
window.addEventListener('pageshow', e => { if (e.persisted) location.reload(); });
window.addEventListener('pagehide',()=>{resetCart(); host.replaceChildren();});
