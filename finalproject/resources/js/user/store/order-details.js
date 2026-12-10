import api from '../api';
import { $, el, get, money, retry, link, notify, action, confirmAction } from './components';
import { statuses, paymentStates, date } from './orders';
import { requireUser } from './cart-service';
const host=$('order-detail'),url='/orders/'+Number(host.dataset.id);
let timer, refundReads = 0;
window.addEventListener('pagehide', () => clearInterval(timer));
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
    clearInterval(timer);
    host.replaceChildren(el('h2',o.order_number),el('p',date(o.created_at)+' · '+statuses[o.status]));
    const timeline=el('ol',null,'st-timeline');
    const steps=o.status==='cancelled'?['cancelled']:Object.keys(statuses).filter(s=>s!=='cancelled');
    for(const s of steps){const li=el('li',statuses[s]);if(s===o.status)li.setAttribute('aria-current','step');timeline.append(li);}
    host.append(timeline,el('h3','منتجات الطلب'));
    for(const item of o.order_items){
        const row=el('div',null,'st-address');row.append(el('strong',item.product_name),el('p',item.product_sku+' · '+item.quantity+' × '+money(item.unit_price)),el('strong',money(item.subtotal)));host.append(row);
    }
    for(const [label,value] of [['المجموع الفرعي',money(o.subtotal)],['التوصيل',money(o.shipping_fee)],['الإجمالي',money(o.total_amount)],['طريقة الدفع',o.payment?.payment_method==='cash_on_delivery'?'نقدًا عند الاستلام':'الدفع الإلكتروني عبر البطاقة'],['حالة الدفع',paymentStates[o.payment?.payment_status]],['المستلم',o.recipient_name],['الهاتف',o.phone],['عنوان التوصيل',o.shipping_address],['ملاحظات الطلب',o.notes],['سبب الإلغاء',o.cancellation_reason]])if(value)host.append(el('p',label+' · '+value));
    if (o.stripe_payment) renderStripe(o);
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
const refundText = {
    pending: 'تم إلغاء الطلب، وجارٍ معالجة استرداد المبلغ.',
    succeeded: 'تم إلغاء الطلب واسترداد المبلغ بنجاح.',
    failed: 'تعذر إتمام عملية استرداد المبلغ. يرجى مراجعة حالة الطلب أو التواصل مع الدعم.',
    review: 'الاسترداد قيد المراجعة. يرجى التواصل مع الدعم.',
};
function renderStripe(order) {
    const info = order.stripe_payment;
    const amount = (info.charge_minor / 100).toFixed(2) + ' ' + info.currency;
    host.append(el('p','مبلغ البطاقة · ' + amount));
    if (order.payment.paid_at) host.append(el('p','تاريخ الدفع · ' + new Date(order.payment.paid_at).toLocaleString('ar-JO')));
    if (info.refund_status) {
        const externalPending = info.refund_status === 'pending' && order.status !== 'cancelled';
        let message = refundText[info.refund_status];
        if (externalPending) message = 'جارٍ معالجة استرداد المبلغ.';
        if (info.refund_status === 'succeeded' && order.status !== 'cancelled') message = 'تم استرداد المبلغ بنجاح.';
        host.append(el('p',message));
        if (info.refund_amount_minor != null) host.append(el('p','مبلغ الاسترداد · ' + (info.refund_amount_minor / 100).toFixed(2) + ' ' + info.refund_currency.toUpperCase()));
        if (info.refund_status === 'succeeded') host.append(el('p','قد يستغرق ظهور المبلغ المسترد في حسابك البنكي بعض الوقت، حسب البنك أو جهة إصدار البطاقة.'));
        if (info.refund_status === 'pending') {
            const refresh = el('button','تحديث حالة الاسترداد','st-button');
            refresh.onclick = load;
            if (refundReads++ < 3) timer = setTimeout(load,5000);
            host.append(refresh);
        }
        return;
    }
    if (order.payment.payment_status === 'pending') {
        const b = el('button','الدفع عبر Stripe · ' + amount,'btn-primary');
        b.onclick = async () => {
            b.disabled = true;
            try {
                const {data} = await api.post(url+'/resume-payment');
                if (data.data.checkout_url) location.assign(data.data.checkout_url);
                else await load();
            } catch { notify('تعذر فتح جلسة الدفع.'); }
            finally { b.disabled = false; }
        };
        host.append(el('p','إجمالي الطلب · ' + money(order.total_amount)),b);
        if (new URLSearchParams(location.search).has('checkout')) host.append(el('p','لم يتم تأكيد الدفع.'));
        return;
    }
    if (!info.deadline) return;
    host.append(el('p','آخر موعد للإلغاء · ' + new Date(info.deadline).toLocaleString('ar-JO')));
    if (!info.can_cancel) {
        if (Date.parse(info.deadline) <= Date.parse(info.server_time)) host.append(el('p','انتهت مدة إلغاء الطلب.'));
        return;
    }
    const countdown = el('p'), b = el('button','إلغاء الطلب واسترداد المبلغ','st-button');
    host.append(el('h3','إلغاء الطلب واسترداد المبلغ'),el('p','يمكنك إلغاء طلبك واسترداد كامل المبلغ خلال 24 ساعة من إتمام الدفع، ما دام الطلب لم يتم شحنه.'), countdown,b);
    const end = performance.now() + Date.parse(info.deadline) - Date.parse(info.server_time);
    const tick = () => {
        const minutes = Math.ceil((end-performance.now())/60000);
        if (minutes <= 0) { clearInterval(timer); b.disabled = true; countdown.textContent = 'انتهت مدة إلغاء الطلب.'; }
        else countdown.textContent = 'الوقت المتبقي للإلغاء: '+Math.floor(minutes/60)+' ساعة و'+minutes%60+' دقيقة';
    };
    timer = setInterval(tick,1000); tick();
    b.onclick = async () => {
        b.disabled = true;
        if (await confirmAction('هل أنت متأكد من إلغاء الطلب؟','سيتم إلغاء طلبك وطلب استرداد كامل المبلغ إلى وسيلة الدفع الأصلية. قد يستغرق ظهور المبلغ المسترد في حسابك البنكي بعض الوقت.','تأكيد الإلغاء والاسترداد')) await cancelRequest(b);
        else b.disabled = false;
    };
}
async function cancelRequest(button) {
    button.disabled = true;
    try { await api.patch(url+'/cancel'); }
    catch (error) { notify(error.response?.data?.message || 'تعذر تحديث حالة الاسترداد.'); }
    await load();
}
async function start() {
    const sid = new URLSearchParams(location.search).get('session_id');
    if (!sid) return load();
    host.textContent = 'جارٍ تأكيد عملية الدفع.';
    for (let i = 0; i < 3; i++) {
        try {
            const {data} = await api.post(url+'/confirm-payment',{session_id:sid});
            if (data.data.payment.payment_status !== 'pending') {
                render(data.data);
                if (data.data.payment.payment_status === 'paid' && !data.data.stripe_payment.refund_status)
                    host.prepend(el('h2','تمت عملية الدفع بنجاح!'),el('p','تم تأكيد طلبك بنجاح، ويمكنك متابعة حالة الطلب من صفحة طلباتي.'));
                history.replaceState(history.state,'',location.pathname);
                return;
            }
        } catch (error) { if ([403,404,422].includes(error.response?.status)) break; }
        if (i < 2) await new Promise(resolve => setTimeout(resolve,1500));
    }
    await load();
    host.prepend(el('p','تعذر تأكيد عملية الدفع.'));
}
if(requireUser())start();
