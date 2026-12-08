import { $, get, el, card, photo, price, addButton, retry, button, link } from './components';
const host=$('product-detail'), endpoint='/products/'+encodeURIComponent(host.dataset.slug);
async function load() {
    try {
        const p=await get(endpoint);
        const image=button('',()=>zoom.showModal(),'st-zoom');
        image.setAttribute('aria-label','تكبير صورة المنتج'); image.append(photo(p.image,p.name,false));
        const zoom=el('dialog',null,'st-dialog'); zoom.setAttribute('aria-label',p.name);
        zoom.append(photo(p.image,p.name,false),button('إغلاق',()=>zoom.close()));
        const info=el('div',null,'st-stack');
        info.append(link(p.category.name,'/store?category_slug='+encodeURIComponent(p.category.slug)),el('h1',p.name),price(p));
        if(p.sku)info.append(el('small',p.sku));
        info.append(el('p',p.stock_quantity>0?'متوفر · '+p.stock_quantity+' قطعة':'نفد المخزون'));
        const label=el('label','الكمية'),qty=el('input');
        Object.assign(qty,{type:'number',value:'1',min:'1',max:String(Math.min(1000000,p.stock_quantity)),step:'1',disabled:!p.stock_quantity});
        label.append(qty);info.append(label,addButton(p,()=>qty.value));
        for(const [key,title] of [['description','الوصف'],['usage_instructions','طريقة الاستخدام'],['safety_warnings','تنبيهات السلامة']]){
            if(!p[key])continue;
            const d=el('details');d.open=key==='description';d.append(el('summary',title),el('p',p[key]));info.append(d);
        }
        host.replaceChildren(image,info,zoom);
    }catch(error){retry(host,load,error.response?.status===404?'المنتج غير متاح.':'تعذّر تحميل المنتج.');host.append(link('العودة إلى المتجر','/store'));}
}
load();
get(endpoint+'/related',{params:{limit:4}}).then(items=>{
    const related=items.filter(p=>p.slug!==host.dataset.slug);
    if(related.length){$('related-grid').replaceChildren(...related.map(card));$('related').hidden=false;}
}).catch(()=>{});
