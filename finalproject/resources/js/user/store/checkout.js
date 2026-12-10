import api from '../api';
import { $, el, money, summary, confirmAction, feedback, link, retry } from './components';
import { loadCart, snapshot, cartEvents, requireUser, resetCart } from './cart-service';
import { addresses } from './address';

// OrderController uses 300 minor units. The order response supplies the final charge.
const expectedShipping=3;
if(requireUser()) {
    const form=$('checkout-form'),submit=$('place-order'),host=$('checkout-summary');
    let address, busy=false, uncertain=false;
    function sync(){submit.disabled=busy||uncertain||!address||!snapshot()?.can_checkout;}
    function render(){
        const cart=snapshot();sync();if(!cart)return;
        const box=summary(cart);
        for(const item of cart.items)box.append(el('p',item.name+' × '+item.quantity+' · '+money(item.subtotal)));
        if(cart.can_checkout)box.append(el('p','التوصيل المتوقع: '+money(expectedShipping)),el('strong','الإجمالي التقديري: '+money((Math.round(Number(cart.subtotal)*100)+expectedShipping*100)/100)));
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
            if (method === 'online_payment') {
                data.checkout_key = sessionStorage.getItem('store-checkout-key') || crypto.randomUUID();
                sessionStorage.setItem('store-checkout-key', data.checkout_key);
            }
            const {data:response}=await api.post('/orders',data);
            uncertain=true;
            if (method === 'online_payment') {
                sessionStorage.removeItem('store-checkout-key');
                location.assign(response.data.order_url);
                return;
            }
            resetCart(response.data.cart_count);
            location.assign('/store/orders/'+Number(response.data.order.id)+'#created');
        }catch(error){
            uncertain=!error.response||error.response.status>=500;
            $('checkout-error').textContent=uncertain?'تعذّر التأكد من إنشاء الطلب. راجع طلباتي قبل محاولة الشراء مجددًا.':feedback(error);
            if(!uncertain)sessionStorage.removeItem('store-checkout-key');
            if(!uncertain)await loadCart(true).catch(()=>{});
        }finally{busy=false;sync();}
    };
}
