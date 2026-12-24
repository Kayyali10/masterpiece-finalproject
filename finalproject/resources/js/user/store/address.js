import api from '../api';
import { $, get, el, button, retry, notify, feedback, action, storeText as t } from './components';

export function addresses(onSelect) {
    const host=$('address-list'), dialog=$('address-dialog'), form=$('address-form');
    let selected, editing, sequence=0;
    function open(a) {
        editing=a?.id; form.reset();
        for(const field of form.elements) {
            if(!field.name)continue;
            if(field.type==='checkbox')field.checked=Boolean(a?.is_default);
            else {field.value=a?.[field.name]??''; $('err-'+field.name).textContent='';}
        }
        $('address-error').textContent='';dialog.showModal();
    }
    $('add-address').onclick=()=>open();
    $('address-close').onclick=()=>dialog.close();
    async function load(preferred=selected) {
        const id=++sequence;
        try {
            const list=[];
            let page=1, result;
            do {
                result=await get('/addresses',{params:{page,per_page:50}});
                list.push(...result.data);page++;
            }while(page<=result.last_page);
            if(id!==sequence)return;
            selected=(list.find(a=>a.id===preferred)||list.find(a=>a.is_default)||list[0])?.id;
            onSelect(selected);host.replaceChildren();
            if(!list.length)host.append(el('p',t('أضف عنوانًا لتوصيل طلبك.','Add a delivery address.')));
            for(const a of list) {
                const box=el('div',null,'st-address'), label=el('label'),radio=el('input');
                Object.assign(radio,{type:'radio',name:'address_id',value:a.id,checked:a.id===selected});
                radio.onchange=()=>{selected=a.id;onSelect(selected);};
                label.append(radio,' '+a.label+(a.is_default?t(' · الافتراضي',' · Default'):''));
                box.append(label,el('p',[a.governorate,a.city,a.area,a.street,a.building_number,a.additional_details].filter(Boolean).join('، ')),button(t('تعديل','Edit'),()=>open(a)));
                if(!a.is_default)box.append(button(t('تعيين كافتراضي','Set as default'),b=>action(b,async()=>{await api.patch('/addresses/'+a.id+'/default');await load(a.id);},t('حُدّث العنوان الافتراضي.','Default address updated.'))));
                host.append(box);
            }
        } catch {if(id===sequence){onSelect(null);retry(host,()=>load());}}
    }
    form.onsubmit=async e=>{
        e.preventDefault();const b=form.querySelector('button:not([type])');if(b.disabled)return;b.disabled=true;
        const data=Object.fromEntries(new FormData(form));data.is_default=form.elements.is_default.checked;
        try {
            const res=editing?await api.patch('/addresses/'+editing,data):await api.post('/addresses',data);
            dialog.close();notify(t('حُفظ العنوان.','Address saved.'));await load(res.data.data.id);
        }catch(err){
            $('address-error').textContent=feedback(err);
            for(const [key,messages] of Object.entries(err.response?.data?.errors??{})){
                const field=$('err-'+key);if(field)field.textContent=messages.join(' ');
            }
        }finally{b.disabled=false;}
    };
    return load();
}
