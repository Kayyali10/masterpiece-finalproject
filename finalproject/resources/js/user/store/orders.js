import '../../../css/user/store-orders.css';
import {createIcons, Package, UserRound, Bell, ShoppingBag, ArrowLeft, CalendarDays, CreditCard} from 'lucide';
import { $, get, el, link, money, pager, button, storeText as t } from './components';
import { requireUser } from './cart-service';

export const statuses={
    pending:t('قيد الانتظار','Pending'),confirmed:t('مؤكد','Confirmed'),processing:t('قيد التجهيز','Processing'),
    shipped:t('تم الشحن','Shipped'),delivered:t('تم التسليم','Delivered'),cancelled:t('ملغى','Cancelled')
};
export const paymentStates={pending:t('بانتظار الدفع','Awaiting payment'),paid:t('مدفوع','Paid'),failed:t('فشل الدفع','Payment failed'),cancelled:t('ملغى','Cancelled'),refunded:t('مسترد','Refunded')};
export const date=value=>value?new Date(value).toLocaleDateString(t('ar-JO','en-JO'),{year:'numeric',month:'short',day:'numeric'}):'—';
export function statusBadge(value,payment=false){
    const n=el('span',(payment?paymentStates:statuses)[value]||t('غير متاح','Unavailable'),'or-status');
    n.dataset.status=value;
    return n;
}
const icons={Package,UserRound,Bell,ShoppingBag,ArrowLeft,CalendarDays,CreditCard};
export function orderIcons(root){createIcons({root,icons,attrs:{'aria-hidden':'true'}});}
export function orderIcon(name){const n=el('i');n.dataset.lucide=name;return n;}
export function orderFocus(root){
    root?.addEventListener('focusin',e=>{
        if(!e.target.matches(':focus-visible'))return;
        const a=document.querySelector('.chatbot-launcher')?.getBoundingClientRect(),b=e.target.getBoundingClientRect();
        if(a&&b.left<a.right&&b.right>a.left&&b.bottom>a.top&&b.top<a.bottom)e.target.scrollIntoView({block:'center',behavior:'instant'});
    });
}
if($('orders-list')&&requireUser()){
    const root=$('orders-page'),host=$('orders-list'),filter=$('order-filter');let sequence=0,controller,hasLoaded=false;
    orderIcons(root);orderFocus(root);
    for(const [key,label]of Object.entries(statuses))filter.add(new Option(label,key));
    const query=new URLSearchParams(location.search);
    if(Object.hasOwn(statuses,query.get('status')))filter.value=query.get('status');
    async function load(page=1){
        const id=++sequence;controller?.abort();controller=new AbortController();
        host.setAttribute('aria-busy','true');host.inert=true;$('pages').inert=true;
        $('orders-count').textContent=t('جارٍ تحميل الطلبات…','Loading orders…');
        const params=new URLSearchParams();
        if(filter.value)params.set('status',filter.value);
        if(page>1)params.set('page',page);
        history.replaceState(null,'',location.pathname+(params.size?'?'+params:''));
        try{
            const result=await get('/orders',{params:{page,status:filter.value||undefined},signal:controller.signal});
            if(id!==sequence)return;
            if(result.current_page>result.last_page){load(result.last_page);return;}
            const cards=result.data.map((o,index)=>{
                const box=el('article',null,'or-order');
                box.style.setProperty('--or-index',Math.min(index,4));
                const symbol=el('span',null,'or-symbol');symbol.append(orderIcon('package'));
                const info=el('div',null,'or-order-info'),heading=el('h2');
                heading.append(link(o.order_number,'/store/orders/'+Number(o.id)));
                info.append(el('time',date(o.created_at)),heading,el('small',t('عدد البنود: ','Order lines: ')+o.order_items_count));
                const amounts=el('div',null,'or-order-amounts');
                amounts.append(el('strong',money(o.total_amount)),statusBadge(o.status),el('small',(paymentStates[o.payment?.payment_status]||t('حالة الدفع غير متاحة','Payment status unavailable'))));
                const more=link(t('عرض التفاصيل','View Details'),'/store/orders/'+Number(o.id),'st-button or-more');
                more.append(orderIcon('arrow-left'));
                box.append(symbol,info,amounts,more);return box;
            });
            host.classList.toggle('or-updated',hasLoaded);
            host.replaceChildren(...cards);
            hasLoaded=true;
            if(!cards.length){
                const empty=el('div',null,'or-empty');empty.append(orderIcon('package'),el('h2',filter.value?t('لا توجد طلبات بهذه الحالة','No orders with this status'):t('لم تقدم طلبات بعد','You haven’t placed an order yet')));
                if(filter.value)empty.append(button(t('إعادة ضبط التصفية','Reset filter'),()=>{filter.value='';load();}));
                empty.append(link(t('تصفح المتجر','Browse Store'),'/store','btn-primary'));host.append(empty);
            }
            $('orders-count').textContent=result.total?t('عرض ','Showing ')+result.from+'–'+result.to+t(' من ',' of ')+result.total+t(' طلبات',' orders'):t('٠ طلبات','0 orders');
            pager($('pages'),result,n=>{load(n);host.scrollIntoView({block:'start',behavior:matchMedia('(prefers-reduced-motion: reduce)').matches?'instant':'smooth'});});
            orderIcons(host);
        }catch(error){
            if(id!==sequence||error.code==='ERR_CANCELED')return;
            host.replaceChildren(el('p',t('تعذّر تحميل الطلبات.','Unable to load orders.')),button(t('إعادة المحاولة','Try again'),()=>load(page)));
            $('orders-count').textContent='';$('pages').replaceChildren();
        }finally{if(id===sequence){host.setAttribute('aria-busy','false');host.inert=false;$('pages').inert=false;}}
    }
    filter.onchange=()=>load();
    load(Math.max(1,Number(query.get('page'))||1));
}
