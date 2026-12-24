import '../../../css/user/store.css';
import { $, storeText, link, el } from './components';
import { cartEvents, loadCount, signedIn, snapshot, resetCart } from './cart-service';
import { displayCart, renderCart } from './cart';

const drawer = $('store-cart-drawer');
const host = $('store-drawer-body');
function counter(value) {
    const badge = $('store-count');
    badge.hidden = !(value > 0);
    badge.textContent = value ?? '';
    $('store-bag').setAttribute('aria-label',value > 0 ? storeText('سلة التسوق، عدد القطع ', 'Shopping cart, items: ')+value : storeText('سلة التسوق', 'Shopping cart'));
}
cartEvents.addEventListener('change', e => {
    counter(snapshot()?.total_quantity ?? e.detail);
    if (drawer.open) renderCart(host,false);
});
if (signedIn() && !$('store-cart-page') && !$('checkout-form')) loadCount().then(counter).catch(()=>{});
$('store-bag').onclick = () => {
    drawer.showModal();
    if (signedIn()) displayCart(host,false);
    else host.replaceChildren(el('p',storeText('سجّل الدخول لعرض سلة التسوق.', 'Sign in to view your shopping cart.')),link(storeText('تسجيل الدخول', 'Sign in'),'/login','btn-primary'));
};
$('store-close').onclick = () => drawer.close();
drawer.onclick = e => { if (e.target === drawer && !e.target.closest('.st-drawer-inner') && (e.clientX < drawer.getBoundingClientRect().left || e.clientX > drawer.getBoundingClientRect().right)) drawer.close(); };
window.addEventListener('pageshow', e => { if (e.persisted) location.reload(); });
window.addEventListener('pagehide',()=>{resetCart(); host.replaceChildren();});
