import '../../../css/user/store-cart.css';
import '../../../css/user/store-checkout.css';
import { createIcons, CreditCard, Truck, ShoppingCart, UserRound, MapPin, Plus, Wallet, Package, ClipboardList, LoaderCircle } from 'lucide';
import api from '../api';
import { $, el, money, summary, confirmAction, feedback, link, retry, photo, storeText as t } from './components';
import { loadCart, snapshot, cartEvents, requireUser, resetCart } from './cart-service';
import { addresses } from './address';

const iconSet = {CreditCard,Truck,ShoppingCart,UserRound,MapPin,Plus,Wallet,Package,ClipboardList,LoaderCircle};
createIcons({root:$('checkout-page'),icons:iconSet,attrs:{'aria-hidden':'true'}});
if(requireUser()) {
    const form=$('checkout-form'),submit=$('place-order'),host=$('checkout-summary');
    let address, busy=false, uncertain=false;
    function sync(){
        submit.disabled=busy||uncertain||!address||!snapshot()?.can_checkout;
        submit.setAttribute('aria-busy',String(busy));
        const online=form.payment_method.value==='online_payment';
        submit.textContent=busy?t('جارٍ معالجة الطلب…','Processing order…'):online?t('متابعة إلى الدفع','Continue to Payment'):t('تأكيد الطلب','Confirm Order');
        $('co-payment-note').textContent=online?t('ستراجع مبلغ الخصم بالدولار ثم تنتقل إلى صفحة الدفع المستضافة.','Review the USD charge before continuing to the hosted payment page.'):t('ستدفع قيمة الطلب عند الاستلام.','Pay for your order upon delivery.');
        form.querySelectorAll('input[name=payment_method]').forEach(input=>input.disabled=busy||uncertain);
    }
    form.addEventListener('change',sync);
    form.addEventListener('invalid',event=>{
        const target=$('co-error-'+event.target.name);
        if(target)target.textContent=t('أكمل هذا الحقل بصيغة صحيحة.','Complete this field using the required format.');
    },true);
    form.addEventListener('input',event=>{
        const target=$('co-error-'+event.target.name);
        if(target)target.textContent='';
    });
    function render(){
        const cart=snapshot();sync();if(!cart)return;
        const box=el('div',null,'co-summary');
        box.append(el('h2',t('ملخص الطلب','Order Summary')));
        for(const item of cart.items) {
            const row=el('div',null,'co-summary-item'),info=el('div');
            info.append(el('strong',item.name),el('small',t('الكمية ', 'Quantity ')+item.quantity+' · '+t('سعر الوحدة ', 'Unit price ')+money(item.unit_price)),el('b',t('المجموع ', 'Subtotal ')+money(item.subtotal)));
            row.append(photo(item.image,item.name),info);box.append(row);
        }
        const totals=el('dl');
        const values=[[t('إجمالي المنتجات','Subtotal'),money(cart.subtotal)]];
        if(cart.can_checkout)values.push([t('الشحن','Shipping'),money(cart.shipping_fee)],[t('الإجمالي المتوقع','Estimated total'),money(cart.checkout_total)]);
        for(const [label,value] of values){const row=el('div');row.append(el('dt',label),el('dd',value));totals.append(row);}
        box.append(totals);
        if(!cart.can_checkout)box.append(el('p',cart.items.length?t('راجع المنتجات غير المتاحة.','Review unavailable items.'):t('سلتك فارغة.','Your cart is empty.')));
        box.append(link(t('مراجعة السلة','Review Cart'),'/store/cart','co-review'));host.replaceChildren(box);
    }
    async function read(){try{await loadCart();render();}catch{retry(host,read);}}
    cartEvents.addEventListener('change',render);read();addresses(id=>{address=id;sync();});
    form.onsubmit=async e=>{
        e.preventDefault();if(submit.disabled)return;
        busy=true;sync();
        $('checkout-error').textContent='';
        form.querySelectorAll('[id^=co-error-]').forEach(n=>n.textContent='');
        try{
            const method = form.payment_method.value;
            if (!await confirmAction(method === 'online_payment' ? t('إنشاء الطلب ومراجعة المبلغ بالدولار؟','Create order and review the USD charge?') : t('تأكيد الطلب والدفع عند الاستلام؟','Confirm order and pay on delivery?'))) return;
            const data={address_id:address,recipient_name:form.recipient_name.value.trim(),phone:form.phone.value.trim(),notes:form.notes.value,payment_method:method};
            const keyName = method === 'online_payment' ? 'store-checkout-key' : 'store-cash-checkout-key';
            data.checkout_key = sessionStorage.getItem(keyName) || crypto.randomUUID();
            sessionStorage.setItem(keyName, data.checkout_key);
            const {data:response,status}=await api.post('/orders',data);
            sessionStorage.removeItem(keyName);
            uncertain=true;
            if (method === 'online_payment') {
                location.assign(response.data.order_url);
                return;
            }
            resetCart(response.data.cart_count);
            location.assign('/store/orders/'+Number(response.data.order.id)+(status===201?'#created':''));
        }catch(error){
            uncertain=!error.response||error.response.status>=500;
            $('checkout-error').textContent=uncertain?t('تعذّر التأكد من إنشاء الطلب. راجع طلباتي قبل محاولة الشراء مجددًا.','Unable to verify order creation. Review My Orders before trying again.'):feedback(error);
            if(!uncertain && error.response.status !== 429)sessionStorage.removeItem(form.payment_method.value === 'online_payment' ? 'store-checkout-key' : 'store-cash-checkout-key');
            for(const [key,messages] of Object.entries(error.response?.data?.errors??{})){
                const target=$('co-error-'+key);
                if(target)target.textContent=t('تحقق من هذا الحقل.', 'Please check this field.');
            }
            $('checkout-error').focus({preventScroll:false});
            if(!uncertain)await loadCart(true).catch(()=>{});
        }finally{busy=false;sync();}
    };
}
