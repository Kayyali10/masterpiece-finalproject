import api from '../api';
import { $, el, get, money, retry, link, notify, action, confirmAction } from './components';
import { statuses, paymentStates, date } from './orders';
import { requireUser } from './cart-service';
const host=$('order-detail'),url='/orders/'+Number(host.dataset.id);
async function load(){
    try{
        render(await get(url));
        if(location.hash==='#created'){
            notify('تم إنشاء طلبك بنجاح.');
            history.replaceState(history.state,'',location.pathname+location.search);
        }
    }
    catch{retry(host,load,'تعذّر عرض هذا الطلب.');host.append(link('العودة إلى طلباتي','/store/orders'));}
}
function render(o){
    host.replaceChildren(el('h2',o.order_number),el('p',date(o.created_at)+' · '+statuses[o.status]));
    const timeline=el('ol',null,'st-timeline');
    const steps=o.status==='cancelled'?['cancelled']:Object.keys(statuses).filter(s=>s!=='cancelled');
    for(const s of steps){const li=el('li',statuses[s]);if(s===o.status)li.setAttribute('aria-current','step');timeline.append(li);}
    host.append(timeline,el('h3','منتجات الطلب'));
    for(const item of o.order_items){
        const row=el('div',null,'st-address');row.append(el('strong',item.product_name),el('p',item.product_sku+' · '+item.quantity+' × '+money(item.unit_price)),el('strong',money(item.subtotal)));host.append(row);
    }
    for(const [label,value] of [['المجموع الفرعي',money(o.subtotal)],['التوصيل',money(o.shipping_fee)],['الإجمالي',money(o.total_amount)],['طريقة الدفع',o.payment?.payment_method==='cash_on_delivery'?'نقدًا عند الاستلام':o.payment?.payment_method],['حالة الدفع',paymentStates[o.payment?.payment_status]],['المستلم',o.recipient_name],['الهاتف',o.phone],['عنوان التوصيل',o.shipping_address],['ملاحظات الطلب',o.notes],['سبب الإلغاء',o.cancellation_reason]])if(value)host.append(el('p',label+' · '+value));
    if(o.status==='pending' && o.payment?.payment_status==='pending' && o.payment?.payment_method==='cash_on_delivery'){
        const form=el('form',null,'st-stack'),label=el('label','سبب الإلغاء'),reason=el('textarea'),b=el('button','إلغاء الطلب','st-button');
        reason.maxLength=2000;reason.required=true;label.append(reason);form.append(label,b);host.append(form);
        form.onsubmit=async e=>{e.preventDefault();if(b.disabled)return;b.disabled=true;
            if(!await confirmAction('هل تريد إلغاء هذا الطلب؟')){b.disabled=false;return;}
            await action(b,async()=>{
                await api.patch(url+'/cancel',{cancellation_reason:reason.value.trim()});
                // Cancellation returns the order without its historical lines and payment.
                await load();
            },'أُلغي الطلب.');
        };
    }
}
if(requireUser())load();
