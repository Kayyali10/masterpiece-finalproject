import { $, get, el, link, money, pager, retry } from './components';
import { requireUser } from './cart-service';
export const statuses={pending:'قيد الانتظار',confirmed:'مؤكد',processing:'قيد التجهيز',shipped:'تم الشحن',delivered:'تم التسليم',cancelled:'ملغى'};
export const paymentStates={pending:'بانتظار الدفع',paid:'مدفوع',failed:'فشل الدفع',cancelled:'ملغى',refunded:'مسترد'};
export const date=value=>new Date(value).toLocaleDateString('ar-JO');
if($('orders-list')&&requireUser()){
    const host=$('orders-list'),filter=$('order-filter');let sequence=0;
    for(const [key,label] of Object.entries(statuses))filter.add(new Option(label,key));
    async function load(page=1){
        const id=++sequence;
        try{
            const result=await get('/orders',{params:{page,status:filter.value||undefined}});
            if(id!==sequence)return;
            host.replaceChildren();
            for(const o of result.data){
                const box=el('article',null,'st-panel st-stack');
                box.append(link(o.order_number,'/store/orders/'+Number(o.id)),el('p',date(o.created_at)+' · '+statuses[o.status]+' · '+o.order_items_count+' بنود'),el('span',paymentStates[o.payment?.payment_status]||'حالة الدفع غير متاحة'),el('strong',money(o.total_amount)));
                host.append(box);
            }
            if(!result.data.length)host.append(el('p','لا توجد طلبات مطابقة.'),link('تصفح المتجر','/store','btn-secondary'));
            pager($('pages'),result,load);
        }catch{if(id===sequence)retry(host,()=>load(page));}
    }
    filter.onchange=()=>load();load();
}
