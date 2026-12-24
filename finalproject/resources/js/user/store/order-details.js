import '../../../css/user/store-checkout.css';
import '../../../css/user/store-orders.css';
import {createIcons, CheckCircle2, CircleAlert, Clock, CircleX, Package, ClipboardList, MapPin, CalendarDays, ArrowLeft, CreditCard, Truck, ShieldCheck} from 'lucide';
import api from '../api';
import { $, el, get, money, retry, link, notify, action, confirmAction, storeText as t, photo, button } from './components';
import { statuses, paymentStates, date, statusBadge, orderFocus } from './orders';
import { requireUser } from './cart-service';
const host=$('order-detail'),url='/orders/'+Number(host.dataset.id);
let timer, refundReads = 0;
window.addEventListener('pagehide', () => clearInterval(timer));
async function load(){
    host.setAttribute('aria-busy','true');
    try{
        render(await get(url));
        if(location.hash==='#created'){
            notify(t('تم إنشاء طلبك بنجاح.','Order created successfully.'));
            history.replaceState(history.state,'',location.pathname+location.search);
        }
    }
    catch{host.setAttribute('aria-busy','false');retry(host,load,t('تعذّر عرض هذا الطلب.','Unable to display this order.'));host.append(link(t('العودة إلى طلباتي','Back to My Orders'),'/store/orders'));}
}
function detailSection(title,kind){
    const section=el('section',null,'or-panel'),heading=el('h2',title),glyph=el('i');
    glyph.dataset.lucide=kind;heading.prepend(glyph);section.append(heading);return section;
}
function detailsRows(section,fields){
    const dl=el('dl',null,'or-fields');
    for(const [label,value]of fields)if(value!==null&&value!==undefined&&value!==''){
        const row=el('div');row.append(el('dt',label),el('dd',value));dl.append(row);
    }
    section.append(dl);
}
function render(o){
    clearInterval(timer);
    host.replaceChildren();
    const overview=el('div',null,'or-overview'),reference=el('div'),heading=el('h2',o.order_number);
    reference.append(el('small',t('رقم الطلب','Order reference')),heading,el('p',date(o.created_at)));
    overview.append(reference,statusBadge(o.status),link(t('العودة إلى طلباتي','Back to My Orders'),'/store/orders','st-button'));
    const layout=el('div',null,'or-detail-grid'),main=el('div',null,'or-detail-main'),side=el('div',null,'or-detail-side');
    const tracking=detailSection(t('متابعة الطلب','Order Tracking'),'truck');
    const timeline=el('ol',null,'or-tracking');
    const steps=o.status==='cancelled'?['cancelled']:Object.keys(statuses).filter(value=>value!=='cancelled');
    for(const step of steps){
        const li=el('li',statuses[step]);
        if(step===o.status)li.setAttribute('aria-current','step');
        timeline.append(li);
    }
    tracking.append(timeline,el('p',t('تعرض المراحل الحالة الحالية للطلب.','The stages show the current order status.'),'or-muted'));
    const products=detailSection(t('منتجات الطلب','Order Items'),'package');
    for(const item of o.order_items){
        const row=el('article',null,'or-purchased');
        const info=el('div'),title=el('h3',item.product_name);
        title.dir='auto';info.append(title,el('small',item.product_sku||''));
        const amounts=el('div',null,'or-purchased-amounts');
        amounts.append(el('span',t('الكمية ','Quantity ')+item.quantity),
            el('span',t('سعر الوحدة ','Unit price ')+money(item.unit_price)),
            el('strong',t('المجموع ','Subtotal ')+money(item.subtotal)));
        row.append(photo(item.product?.image,item.product_name),info,amounts);products.append(row);
    }
    const delivery=detailSection(t('معلومات التوصيل','Delivery Information'),'map-pin');
    detailsRows(delivery,[[t('المستلم','Recipient'),o.recipient_name],[t('الهاتف','Phone'),o.phone],[t('عنوان التوصيل','Delivery address'),o.shipping_address],[t('ملاحظات الطلب','Order notes'),o.notes]]);
    const summary=detailSection(t('ملخص الطلب','Order Summary'),'clipboard-list');
    detailsRows(summary,[[t('المجموع الفرعي','Subtotal'),money(o.subtotal)],[t('الشحن','Shipping'),money(o.shipping_fee)],[t('الإجمالي','Total'),money(o.total_amount)]]);
    const payment=detailSection(t('معلومات الدفع','Payment Information'),'credit-card');
    detailsRows(payment,[[t('طريقة الدفع','Payment method'),o.payment?.payment_method==='cash_on_delivery'?t('الدفع عند الاستلام','Cash on delivery'):o.payment?.payment_method==='online_payment'?t('الدفع بالبطاقة البنكية','Credit / Debit Card'):t('غير متاح','Unavailable')],[t('حالة الدفع','Payment status'),paymentStates[o.payment?.payment_status]||t('غير متاح','Unavailable')],[t('تاريخ الدفع','Paid at'),o.payment?.paid_at?date(o.payment.paid_at):null],[t('تاريخ التسليم','Delivered at'),o.delivered_at?date(o.delivered_at):null],[t('تاريخ الإلغاء','Cancelled at'),o.cancelled_at?date(o.cancelled_at):null],[t('سبب الإلغاء','Cancellation reason'),o.cancellation_reason]]);
    const actions=detailSection(t('إجراءات الطلب','Order Actions'),'shield-check');
    main.append(tracking,products,delivery);side.append(summary,payment);layout.append(main,side);host.append(overview,layout);
    const state=o.payment?.payment_status;
    if(state==='paid'||state==='failed'||o.status==='cancelled'){
        const notice=el('div',null,'payment-state');
        notice.dataset.state=state==='paid'?'paid':state==='failed'?'failed':'pending';
        notice.append(el('strong',state==='paid'?t('تم تأكيد الدفع','Payment confirmed'):state==='failed'?t('تعذّر إتمام الدفع','Payment failed'):t('تم إلغاء الطلب','Order cancelled')));
        payment.append(notice);
    }
    if(o.stripe_payment)renderStripe(o,actions);
    if(o.status==='pending' && o.payment?.payment_status==='pending' && o.payment?.payment_method==='cash_on_delivery'){
        const form=el('form',null,'st-stack'),label=el('label',t('سبب الإلغاء','Cancellation reason')),reason=el('textarea'),b=el('button',t('إلغاء الطلب','Cancel order'),'st-button');
        reason.maxLength=2000;reason.required=true;label.append(reason);form.append(label,b);actions.append(form);
        form.onsubmit=async e=>{e.preventDefault();if(b.disabled)return;b.disabled=true;
            if(!await confirmAction(t('هل تريد إلغاء هذا الطلب؟','Cancel this order?'))){b.disabled=false;return;}
            await action(b,async()=>{
                await api.patch(url+'/cancel',{cancellation_reason:reason.value.trim()});
                // Cancellation returns the order without its historical lines and payment.
                await load();
            },t('أُلغي الطلب.','Order cancelled.'));
        };
    }

    if(actions.children.length>1)side.append(actions);
    createIcons({root:host,icons:{Package,ClipboardList,MapPin,CalendarDays,ArrowLeft,CreditCard,Truck,ShieldCheck},attrs:{'aria-hidden':'true'}});
    host.setAttribute('aria-busy','false');
}
const refundText = {
    pending: t('تم إلغاء الطلب، وجارٍ معالجة استرداد المبلغ.','Order cancelled. Refund processing.'),
    succeeded: t('تم إلغاء الطلب واسترداد المبلغ بنجاح.','Order cancelled and refunded.'),
    failed: t('تعذر إتمام عملية استرداد المبلغ. يرجى مراجعة حالة الطلب أو التواصل مع الدعم.','Refund could not be completed. Review the order or contact support.'),
    review: t('الاسترداد قيد المراجعة. يرجى التواصل مع الدعم.','Refund under review. Please contact support.'),
};
function renderStripe(order,host) {
    const info = order.stripe_payment;
    const amount = (info.charge_minor / 100).toFixed(2) + ' ' + info.currency;
    host.append(el('p',t('مبلغ البطاقة · ','Card charge · ') + amount));
    if (order.payment.paid_at) host.append(el('p',t('تاريخ الدفع · ','Payment date · ') + new Date(order.payment.paid_at).toLocaleString(t('ar-JO','en-JO'))));
    if (info.refund_status) {
        const externalPending = info.refund_status === 'pending' && order.status !== 'cancelled';
        let message = refundText[info.refund_status];
        if (externalPending) message = t('جارٍ معالجة استرداد المبلغ.','Refund processing.');
        if (info.refund_status === 'succeeded' && order.status !== 'cancelled') message = t('تم استرداد المبلغ بنجاح.','Refund completed.');
        host.append(el('p',message));
        if (info.refund_amount_minor != null) host.append(el('p',t('مبلغ الاسترداد · ','Refund amount · ') + (info.refund_amount_minor / 100).toFixed(2) + ' ' + info.refund_currency.toUpperCase()));
        if (info.refund_status === 'succeeded') host.append(el('p',t('قد يستغرق ظهور المبلغ المسترد في حسابك البنكي بعض الوقت، حسب البنك أو جهة إصدار البطاقة.','Your bank or card issuer may take time to display the refund.')));
        if (info.refund_status === 'pending') {
            const refresh = el('button',t('تحديث حالة الاسترداد','Refresh refund status'),'st-button');
            refresh.onclick = load;
            if (refundReads++ < 3) timer = setTimeout(load,5000);
            host.append(refresh);
        }
        return;
    }
    if (order.payment.payment_status === 'pending') {
        const b = el('button',t('متابعة الدفع بالبطاقة · ','Continue card payment · ') + amount,'btn-primary');
        b.onclick = async () => {
            b.disabled = true;
            try {
                const {data} = await api.post(url+'/resume-payment');
                if (data.data.checkout_url) location.assign(data.data.checkout_url);
                else await load();
            } catch { notify(t('تعذر فتح جلسة الدفع.','Unable to open payment session.')); }
            finally { b.disabled = false; }
        };
        host.append(el('p',t('إجمالي الطلب · ','Order total · ') + money(order.total_amount)),b);
        if (new URLSearchParams(location.search).has('checkout')) host.append(el('p',t('لم يتم تأكيد الدفع.','Payment has not been confirmed.')));
        return;
    }
    if (!info.deadline) return;
    host.append(el('p',t('آخر موعد للإلغاء · ','Cancellation deadline · ') + new Date(info.deadline).toLocaleString('ar-JO')));
    if (!info.can_cancel) {
        if (Date.parse(info.deadline) <= Date.parse(info.server_time)) host.append(el('p',t('انتهت مدة إلغاء الطلب.','The cancellation period has ended.')));
        return;
    }
    const countdown = el('p'), b = el('button',t('إلغاء الطلب واسترداد المبلغ','Cancel order and refund'),'st-button');
    host.append(el('h3',t('إلغاء الطلب واسترداد المبلغ','Cancel order and refund')),el('p',t('يمكنك إلغاء طلبك واسترداد كامل المبلغ خلال 24 ساعة من إتمام الدفع، ما دام الطلب لم يتم شحنه.','You can cancel and request a full refund within 24 hours of payment while the order has not shipped.')), countdown,b);
    const end = performance.now() + Date.parse(info.deadline) - Date.parse(info.server_time);
    const tick = () => {
        const minutes = Math.ceil((end-performance.now())/60000);
        if (minutes <= 0) { clearInterval(timer); b.disabled = true; countdown.textContent = t('انتهت مدة إلغاء الطلب.','The cancellation period has ended.'); }
        else countdown.textContent = t('الوقت المتبقي للإلغاء: ','Cancellation time remaining: ')+Math.floor(minutes/60)+t(' ساعة و',' hours, ')+minutes%60+t(' دقيقة',' minutes');
    };
    timer = setInterval(tick,1000); tick();
    b.onclick = async () => {
        b.disabled = true;
        if (await confirmAction(t('هل أنت متأكد من إلغاء الطلب؟','Cancel this order?'),t('سيتم إلغاء طلبك وطلب استرداد كامل المبلغ إلى وسيلة الدفع الأصلية. قد يستغرق ظهور المبلغ المسترد في حسابك البنكي بعض الوقت.','The order will be cancelled and a full refund requested to the original payment method. Your bank may take time to display it.'),t('تأكيد الإلغاء والاسترداد','Confirm cancellation and refund'))) await cancelRequest(b);
        else b.disabled = false;
    };
}
async function cancelRequest(button) {
    button.disabled = true;
    try { await api.patch(url+'/cancel'); }
    catch (error) { notify(error.response?.data?.message || t('تعذر تحديث حالة الاسترداد.','Unable to update refund status.')); }
    await load();
}
async function start() {
    const sid = new URLSearchParams(location.search).get('session_id');
    if (!sid) return load();
    host.textContent = t('جارٍ تأكيد عملية الدفع.','Verifying payment…');
    for (let i = 0; i < 3; i++) {
        try {
            const {data} = await api.post(url+'/confirm-payment',{session_id:sid});
            if (data.data.payment.payment_status !== 'pending') {
                render(data.data);
                if (data.data.payment.payment_status === 'paid' && !data.data.stripe_payment.refund_status)
                    $('order-detail').querySelector('.payment-state')?.setAttribute('aria-live','polite');
                history.replaceState(history.state,'',location.pathname);
                return;
            }
        } catch (error) { if ([403,404,422].includes(error.response?.status)) break; }
        if (i < 2) await new Promise(resolve => setTimeout(resolve,1500));
    }
    await load();
    host.prepend(el('p',t('تعذر تأكيد عملية الدفع.','Unable to confirm payment.')));
}
createIcons({root:$('payment-page'),icons:{ClipboardList},attrs:{'aria-hidden':'true'}});
orderFocus($('payment-page'));
if(requireUser())start();
