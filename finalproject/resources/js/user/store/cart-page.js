import '../../../css/user/store-cart.css';
import {createIcons, ShoppingCart, Truck, CreditCard, Trash2, Minus, Plus, ClipboardList, ArrowLeft, PackageCheck, CircleAlert, ShoppingBag} from 'lucide';
import { $, el, button, link, photo, money, feedback, notify, confirmAction, storeText as t } from './components';
import {cartEvents, loadCart, changeCart, snapshot, requireUser} from './cart-service';

const host = $('store-cart-page');
const reduced = matchMedia('(prefers-reduced-motion: reduce)');
const icons = {ShoppingCart, Truck, CreditCard, Trash2, Minus, Plus, ClipboardList, ArrowLeft, PackageCheck, CircleAlert, ShoppingBag};
let busy = false;
let summaryObserver;
function icon(name) { const n=el('i'); n.dataset.lucide=name; return n; }
function paint(root) { createIcons({root,icons,attrs:{'aria-hidden':'true'}}); }
function lock(value) {
    busy=value;
    host.setAttribute('aria-busy',String(value));
    $('wc-status').textContent=value?t('جارٍ تحديث السلة…','Updating cart…'):$('wc-status').textContent;
    host.querySelectorAll('button').forEach(b=>{
        if(value){b.dataset.disabled=String(b.disabled);b.disabled=true;}
        else if('disabled' in b.dataset){b.disabled=b.dataset.disabled==='true';delete b.dataset.disabled;}
    });
    host.querySelectorAll('a[href="/store/checkout"]').forEach(a=>{a.inert=value;a.setAttribute('aria-disabled',String(value));});
}
async function mutate(method,path,data,source) {
    if(busy)return;
    const focus=source?.dataset.focus;
    const before=snapshot();
    lock(true);
    try {
        await changeCart(method,path,data);
        const after=snapshot();
        if(!reduced.matches && method==='delete') {
            const removed=[...host.querySelectorAll('[data-line]')].filter(n=>!after.items.some(i=>String(i.id)===n.dataset.line));
            await Promise.all(removed.map(n=>n.animate([{opacity:1,transform:'translateX(0)'},{opacity:0,transform:'translateX(20px)'}],{duration:260}).finished.catch(()=>{})));
        }
        render(after, before);
        $('wc-status').textContent=method==='patch'?t('حُدّثت الكمية والمجموع.','Quantity and totals updated.'):t('تم تحديث السلة.','Cart updated.');
        if(focus) {
            const next=[...host.querySelectorAll('[data-focus]')].find(n=>n.dataset.focus===focus&&!n.disabled);
            (next||host.querySelector('button,a'))?.focus({preventScroll:true});
        }
    } catch(error) { notify(feedback(error)); $('wc-status').textContent=feedback(error); }
    finally {lock(false);}
}
function row(item) {
    const article=el('article',null,'wc-item');article.dataset.line=item.id;
    const image=photo(item.image,item.name);
    const title=item.name||t('منتج غير متاح','Unavailable product');
    const details=el('div',null,'wc-item-info');
    const heading=el('h3');
    if(item.slug&&item.can_adjust_quantity)heading.append(link(title,'/store/'+encodeURIComponent(item.slug)));
    else heading.textContent=title;
    heading.dir='auto';
    const available=el('p',item.is_available?t('متوفر بالمخزون','In stock'):item.can_adjust_quantity?t('الكمية المطلوبة غير متوفرة','Requested quantity unavailable'):t('غير متوفر حاليًا','Currently unavailable'),'wc-availability');
    available.dataset.available=item.is_available;
    available.prepend(icon(item.is_available?'package-check':'circle-alert'));
    details.append(heading,available,el('small',t('سعر الوحدة ', 'Unit price ')+money(item.unit_price)));
    const controls=el('div',null,'wc-stepper');
    for(const delta of [-1,1]){
        const next=delta<0?Math.min(item.quantity-1,item.stock_quantity):item.quantity+1;
        const b=button('',b=>mutate('patch','items/'+item.id,{quantity:next},b),'wc-icon');
        b.dataset.focus=item.id+'-'+delta;
        b.setAttribute('aria-label',(delta<0?t('تقليل كمية ','Decrease quantity of '):t('زيادة كمية ','Increase quantity of '))+title);
        b.append(icon(delta<0?'minus':'plus'));
        b.disabled=!item.can_adjust_quantity||next<1||next>Math.min(item.stock_quantity,1000000);
        if(delta>0)controls.append(el('strong',item.quantity));
        controls.append(b);
    }
    const total=el('div',null,'wc-line-total');total.append(el('small',t('المجموع','Line subtotal')),el('strong',money(item.subtotal)));
    const remove=button('',b=>mutate('delete','items/'+item.id,undefined,b),'wc-remove wc-icon');
    remove.setAttribute('aria-label',t('حذف ','Remove ')+title);remove.append(icon('trash-2'));remove.dataset.focus=item.id+'-remove';
    article.append(image,details,controls,total,remove);
    return article;
}
function summary(cart) {
    const box=el('aside',null,'wc-summary');
    const h=el('h2',t('ملخص الطلب','Order Summary'));h.prepend(icon('clipboard-list'));box.append(h);
    const dl=el('dl');
    for(const [label,value] of [[t('عدد المنتجات','Distinct products'),cart.total_items],[t('عدد القطع','Total quantity'),cart.total_quantity],[t('إجمالي المنتجات','Subtotal'),money(cart.subtotal)],[t('الشحن','Shipping'),money(cart.shipping_fee)]]){
        const r=el('div');r.append(el('dt',label),el('dd',value));dl.append(r);
    }
    const total=el('div',null,'wc-total');total.append(el('span',t('الإجمالي المتوقع','Estimated total')),el('strong',money(cart.checkout_total)));
    box.append(dl);
    if(cart.can_checkout) box.append(total,link(t('متابعة إلى إتمام الطلب','Proceed to Checkout'),'/store/checkout','btn-primary wc-checkout'));
    else box.append(el('p',t('راجع المنتجات غير المتاحة قبل المتابعة. المجموع يشمل المنتجات المتاحة فقط.','Review unavailable products before proceeding. The subtotal includes available products only.'),'wc-warning'));
    box.append(link(t('متابعة التسوق','Continue Shopping'),'/store','btn-secondary wc-continue'));
    return box;
}
function render(cart,previous) {
    if(!cart)return;
    host.replaceChildren();
    if(!cart.items.length){
        const empty=el('section',null,'wc-empty');
        empty.append(icon('shopping-cart'),el('h2',t('سلة التسوق فارغة','Your Cart Is Empty')),el('p',t('لم تضف أي منتجات إلى سلتك بعد. استكشف معدات WildGuard واختر ما تحتاجه لرحلتك القادمة.','You haven’t added any items yet. Explore WildGuard equipment and find what you need for your next outdoor adventure.')),link(t('ابدأ التسوق','Start Shopping'),'/store','btn-primary'));
        host.append(empty);paint(host);return;
    }
    const workspace=el('div',null,'wc-workspace'),items=el('section',null,'wc-items'),bar=el('div',null,'wc-items-heading');
    const h=el('h2',t('المنتجات في السلة','Items in Your Cart')+' ('+cart.total_items+')');
    const clear=button(t('تفريغ السلة','Clear Cart'),async b=>{
        if(busy)return;
        const yes=await confirmAction(t('تفريغ السلة؟','Clear cart?'),t('هل تريد إزالة جميع المنتجات من السلة؟','Remove all items from your cart?'),t('تفريغ السلة','Clear cart'));
        if(yes)await mutate('delete','clear',undefined,b);
    },'wc-remove st-button');clear.prepend(icon('trash-2'));
    bar.append(h,clear);items.append(bar,...cart.items.map(row));workspace.append(items,summary(cart));host.append(workspace);paint(host);
    const panel=workspace.querySelector('.wc-summary');
    summaryObserver?.disconnect();
    if(typeof ResizeObserver!=='undefined'){
        summaryObserver=new ResizeObserver(()=>{
            const top=($('site-header')?.offsetHeight||0)+20;
            panel.style.top=top+'px';
            panel.classList.toggle('wc-sticky',innerWidth>900&&panel.offsetHeight+top+20<innerHeight);
        });
        summaryObserver.observe(panel);
    }
    if(!previous)workspace.classList.add('wc-enter');
    if(previous&&!reduced.matches)host.querySelectorAll('.wc-line-total strong,.wc-summary dd,.wc-total strong').forEach(n=>n.animate([{opacity:.45},{opacity:1}],{duration:240}));
}
async function load() {
    host.setAttribute('aria-busy','true');
    try {render(await loadCart(true));}
    catch {host.replaceChildren(el('p',t('تعذّر تحميل السلة.','Unable to load your cart.')),button(t('إعادة المحاولة','Try again'),load));}
    finally{host.setAttribute('aria-busy','false');}
}
export function initializeCartPage() {
    paint($('cart-page'));
    if(!requireUser())return;
    cartEvents.addEventListener('change',()=>{if(!busy)render(snapshot());});
    $('cart-page').addEventListener('focusin',e=>{
        if(!e.target.matches(':focus-visible'))return;
        const a=document.querySelector('.chatbot-launcher')?.getBoundingClientRect(),b=e.target.getBoundingClientRect();
        if(a&&b.left<a.right&&b.right>a.left&&b.bottom>a.top&&b.top<a.bottom)e.target.scrollIntoView({block:'center',behavior:'instant'});
    });
    load();
    window.addEventListener('pagehide',()=>summaryObserver?.disconnect(),{once:true});
}

