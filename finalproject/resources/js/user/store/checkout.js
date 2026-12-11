import api from '../api';
import { $, el, money, summary, confirmAction, feedback, link, retry } from './components';
import { loadCart, snapshot, cartEvents, requireUser, resetCart } from './cart-service';
import { addresses } from './address';

if(requireUser()) {
    const form=$('checkout-form'),submit=$('place-order'),host=$('checkout-summary');
    let address, busy=false, uncertain=false;
    function sync(){submit.disabled=busy||uncertain||!address||!snapshot()?.can_checkout;}
    function render(){
        const cart=snapshot();sync();if(!cart)return;
        const box=summary(cart);
        for(const item of cart.items)box.append(el('p',item.name+' × '+item.quantity+' · '+money(item.subtotal)));
        if(cart.can_checkout)box.append(el('p','التوصيل المتوقع: '+money(cart.shipping_fee)),el('strong','الإجمالي التقديري: '+money(cart.checkout_total)));
        else box.append(el('p',cart.items.length?'راجع المنتجات غير المتاحة.':'سلتك فارغة.'));
        box.append(link('مراجعة السلة','/store/cart'));host.replaceChildren(box);
    }
    async function read(){try{await loadCart();render();}catch{retry(host,read);}}
    cartEvents.addEventListener('change',render);read();addresses(id=>{address=id;sync();});
    form.onsubmit=async e=>{
        e.preventDefault();if(submit.disabled)return;
        busy=true;sync();
        try{
            const method = form.payment_method.value;
            if (!await confirmAction(method === 'online_payment' ? 'إنشاء الطلب ومراجعة المبلغ بالدولار؟' : 'تأكيد الطلب والدفع عند الاستلام؟')) return;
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
            $('checkout-error').textContent=uncertain?'تعذّر التأكد من إنشاء الطلب. راجع طلباتي قبل محاولة الشراء مجددًا.':feedback(error);
            if(!uncertain && error.response.status !== 429)sessionStorage.removeItem(form.payment_method.value === 'online_payment' ? 'store-checkout-key' : 'store-cash-checkout-key');
            if(!uncertain)await loadCart(true).catch(()=>{});
        }finally{busy=false;sync();}
    };
}
