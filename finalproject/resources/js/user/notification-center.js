import '../../css/user/profile.css';
import '../../css/user/notifications.css';
import api from './api';
import { createIcons, Bell, ClipboardList, HeartPulse, HandHeart, Package, Trash2, LockKeyhole, UserRound, House, Pencil, ShieldCheck, Headset, LogOut, ArrowLeft, Settings, ChevronDown, Search, RotateCcw, CheckCheck, ExternalLink, Mail, UserPlus } from 'lucide';

const icons={Bell,ClipboardList,HeartPulse,HandHeart,Package,Trash2,LockKeyhole,UserRound,House,Pencil,ShieldCheck,Headset,LogOut,ArrowLeft,Settings,ChevronDown,Search,RotateCcw,CheckCheck,ExternalLink,Mail,UserPlus};
export default function createCenter({page,active,refresh,mutate,bulk,presentation,relativeTime,openReply}) {
    const en=document.documentElement.lang==='en',t=(ar,eng)=>en?eng:ar,fmt=new Intl.NumberFormat(en?'en-JO':'ar-JO');
    const q=selector=>page.querySelector(selector),list=q('#notification-list'),pager=q('#notification-pages');
    const search=q('#notification-search'),type=q('#notification-type'),filter=q('#notification-filter');
    const selectPage=q('#nt-select-page'),selected=new Set(),cards=new Map(),items=new Map(),leaving=new Set();
    let number=1,last=1,loading=false,writing=false,loaded=false,available=false,changing=false,debounce;
    const element=(tag,className,text)=>{const node=document.createElement(tag);node.className=className;if(text!==undefined)node.textContent=text;return node};
    const icon=name=>{const node=document.createElement('i');node.dataset.lucide=name;return node};
    const button=(className,text,handler)=>{const node=element('button',className,text);node.type='button';node.onclick=handler;return node};
    createIcons({root:page,icons,attrs:{'aria-hidden':'true'}});
    q('[data-account-section=notifications]').setAttribute('aria-current','page');
    q('#pf-logout').onclick=()=>document.getElementById('logout-button')?.click();
    q('#pf-nav-toggle').onclick=event=>{const node=event.currentTarget;node.setAttribute('aria-expanded',String(node.getAttribute('aria-expanded')!=='true'))};
    if(active())api.get('/profile').then(({data})=>{
        if(!active())return;
        const user=data.data;q('#pf-sidebar-name').textContent=user.name;
        sessionStorage.setItem('user_data',JSON.stringify({id:user.id,name:user.name,email:user.email,phone:user.phone}));
        window.dispatchEvent(new Event('profile-updated'));
    }).catch(()=>{});

    function controls(){
        const all=[...items.keys()],picked=all.filter(id=>selected.has(id)),busy=loading||writing||!available;
        selectPage.checked=all.length>0&&picked.length===all.length;
        selectPage.indeterminate=picked.length>0&&picked.length<all.length;
        selectPage.disabled=busy||all.length===0;
        q('#nt-selection-count').textContent=picked.length?t('المحدد: ','Selected: ')+fmt.format(picked.length):'';
        q('#nt-read-selected').hidden=!picked.length;q('#nt-dismiss-selected').hidden=!picked.length;
        q('#nt-read-selected').disabled=busy||!picked.some(id=>!items.get(id).is_read);
        q('#nt-dismiss-selected').disabled=busy||!picked.length||picked.some(id=>!items.get(id).is_read);
        page.querySelectorAll('[data-read-all],[data-clear-read]').forEach(node=>node.disabled=busy);
        for(const node of [search,type,filter,q('#nt-reset')])node.disabled=writing;
        q('#previous-page').disabled=busy||number<=1;q('#next-page').disabled=busy||number>=last;
        list.inert=busy;list.setAttribute('aria-busy',String(loading||writing));
        list.classList.toggle('nt-busy',loading);
        for(const [id,card]of cards){card.querySelector('input').checked=selected.has(id);card.classList.toggle('nt-selected',selected.has(id))}
    }
    function notice(message,level='info'){const node=q('#nt-status');node.textContent=message;node.dataset.level=level}
    function state(kind){
        const panel=q('#nt-state'),filtered=search.value.trim()||type.value||filter.value!=='all';
        panel.hidden=!kind;q('#nt-retry').hidden=kind!=='error';
        q('#nt-state-title').textContent=kind==='error'?t('تعذّر تحميل الإشعارات','Unable to load notifications'):filtered?t('لا توجد نتائج مطابقة','No matching notifications'):t('لا توجد إشعارات بعد','No notifications yet');
        q('#nt-state-copy').textContent=kind==='error'?t('حاول مجددًا لتحميل قائمتك.','Try again to load your list.'):filtered?t('جرّب تعديل البحث أو التصفية.','Try changing your search or filters.'):t('ستظهر هنا التحديثات المتعلقة بحسابك عند وصولها.','Updates related to your account will appear here when they arrive.');
    }
    function makeCard(item,index){
        const card=element('article','nt-card');card.dataset.id=item.id;card.style.setProperty('--nt-delay',Math.min(index,5)*65+'ms');
        const selection=element('label','nt-item-selection'),checkbox=element('input','');checkbox.type='checkbox';checkbox.dataset.select=item.id;
        selection.append(checkbox);checkbox.onchange=()=>{checkbox.checked?selected.add(item.id):selected.delete(item.id);controls()};
        const symbol=element('span','nt-symbol'),content=element('div','nt-content'),heading=element('h3',''),body=element('p','nt-message'),meta=element('div','nt-meta'),time=element('time',''),read=element('span','nt-read-label'),dot=element('span','nt-dot');dot.setAttribute('aria-hidden','true');
        const actions=element('div','nt-row-actions');
        const readButton=button('nt-button','',()=>mutate('/notifications/'+item.id+(items.get(item.id).is_read?'/unread':'/read')));readButton.dataset.read=item.id;
        const openButton=button('nt-button','',async()=>{
            const current=items.get(item.id),[,url]=presentation(current);
            if(current.type==='contact_message'){
                if(current.is_read||await mutate('/notifications/'+item.id+'/read'))await openReply(current);
            }else if(current.is_read){if(url)location.assign(url)}else await mutate('/notifications/'+item.id+'/read',url);
        });openButton.dataset.open=item.id;
        const dismiss=button('nt-button nt-danger','',()=>mutate('/notifications/'+item.id,null,true));dismiss.dataset.dismiss=item.id;dismiss.append(icon('trash-2'),element('span','',t('حذف','Dismiss')));dismiss.setAttribute('aria-describedby','nt-dismiss-help');
        const menu=element('details','nt-item-menu'),summary=element('summary','nt-button');summary.append(element('span','sr-only',t('إجراءات الإشعار: ','Notification actions: ')+item.title),element('span','', '⋮'));menu.append(summary,actions);
        actions.append(readButton,openButton,dismiss);meta.append(dot,read,time);content.append(heading,body,meta);card.append(selection,symbol,content,menu);
        card._parts={checkbox,symbol,heading,body,time,read,readButton,openButton,dismiss};
        cards.set(item.id,card);return card;
    }
    function updateCard(card,item){
        const part=card._parts,[name,url]=presentation(item);
        if(card.dataset.icon!==name){part.symbol.replaceChildren(icon(name));card.dataset.icon=name;createIcons({root:part.symbol,icons,attrs:{'aria-hidden':'true'}})}
        part.heading.textContent=item.title;part.body.textContent=item.message;
        part.checkbox.setAttribute('aria-label',t('تحديد إشعار: ','Select notification: ')+item.title);
        part.read.textContent=item.is_read?t('مقروء','Read'):t('غير مقروء','Unread');
        const date=new Date(item.created_at),valid=Number.isFinite(date.getTime());
        part.time.textContent=valid?relativeTime(date):t('التاريخ غير متاح','Date unavailable');
        if(valid){part.time.dateTime=item.created_at;part.time.title=date.toLocaleString(en?'en-JO':'ar-JO')}
        part.readButton.textContent=item.is_read?t('تحديد كغير مقروء','Mark unread'):t('تحديد كمقروء','Mark read');
        part.openButton.hidden=!url&&item.type!=='contact_message';part.openButton.textContent=t('عرض التفاصيل','View details');
        part.dismiss.disabled=!item.is_read;part.dismiss.title=item.is_read?t('حذف الإشعار المقروء','Dismiss read notification'):t('اقرأ الإشعار قبل حذفه','Read this notification before dismissing it');
        card.classList.toggle('nt-read',item.is_read);card.classList.toggle('nt-unread',!item.is_read);
    }
    function changed(){clearTimeout(debounce);selected.clear();number=1;changing=true;refresh()}
    search.oninput=()=>{clearTimeout(debounce);debounce=setTimeout(changed,300)};
    type.onchange=changed;filter.onchange=changed;
    q('#nt-reset').onclick=()=>{search.value='';type.value='';filter.value='all';changed()};
    selectPage.onchange=()=>{for(const id of items.keys())selectPage.checked?selected.add(id):selected.delete(id);controls()};
    q('#nt-read-selected').onclick=()=>bulk([...selected].filter(id=>items.has(id)&&!items.get(id).is_read),'read');
    q('#nt-dismiss-selected').onclick=()=>{const ids=[...selected].filter(id=>items.has(id));if(ids.length&&ids.every(id=>items.get(id).is_read))bulk(ids,'dismiss')};
    q('#previous-page').onclick=()=>{if(number>1){number--;selected.clear();changing=true;refresh()}};
    q('#next-page').onclick=()=>{if(number<last){number++;selected.clear();changing=true;refresh()}};
    q('#nt-retry').onclick=()=>refresh();
    document.addEventListener('click',event=>{for(const menu of list.querySelectorAll('details[open]'))if(!menu.contains(event.target))menu.open=false});
    list.addEventListener('keydown',event=>{if(event.key==='Escape'){const menu=event.target.closest('details[open]');if(menu){menu.open=false;menu.querySelector('summary').focus()}}});
    page.addEventListener('focusin',event=>{
        const launcher=document.querySelector('#chatbot-launcher');if(!launcher)return;
        const a=launcher.getBoundingClientRect(),b=event.target.getBoundingClientRect();
        if(b.left<a.right&&b.right>a.left&&b.bottom>a.top&&b.top<a.bottom)event.target.scrollIntoView({block:'center',behavior:'instant'});
    });
    controls();
    return {
        params(){const params={page:number,per_page:10};if(search.value.trim())params.search=search.value.trim();if(type.value)params.type=type.value;if(filter.value!=='all')params.is_read=filter.value==='read'?1:0;return params},
        begin(){loading=true;available=false;state(null);list.hidden=false;if(!loaded){list.replaceChildren(...Array.from({length:4},()=>element('div','nt-skeleton')));notice(t('جارٍ تحميل الإشعارات…','Loading notifications…'))}controls()},
        render(result){
            last=Math.max(1,result.last_page);if(number>last){number=last;return false}
            if(!loaded){list.replaceChildren();loaded=true}
            const incoming=new Set(result.data.map(item=>item.id));
            for(const [id,card]of cards)if(!incoming.has(id)&&!leaving.has(id)){card.remove();cards.delete(id)}
            items.clear();for(const [index,item]of result.data.entries()){
                items.set(item.id,item);const card=cards.get(item.id)||makeCard(item,index);updateCard(card,item);
                // Move only nodes whose actual order changed, preserving focus and read transitions.
                const before=[...list.children].filter(node=>!leaving.has(Number(node.dataset.id)))[index];if(before!==card)list.insertBefore(card,before||null);
            }
            for(const id of selected)if(!items.has(id))selected.delete(id);
            if(changing&&!matchMedia('(prefers-reduced-motion:reduce)').matches){list.classList.remove('nt-filter-change');void list.offsetWidth;list.classList.add('nt-filter-change')}
            changing=false;loading=false;available=true;controls();state(result.data.length?null:'empty');
            pager.hidden=result.last_page<=1;q('#page-number').textContent=fmt.format(number)+' / '+fmt.format(last);
            q('#nt-range').textContent=result.total?t('عرض ','Showing ')+fmt.format(result.from)+'–'+fmt.format(result.to)+t(' من ',' of ')+fmt.format(result.total):'';
            if(q('#nt-status').textContent===t('جارٍ تحميل الإشعارات…','Loading notifications…'))notice('');
            return true;
        },
        failure(){loading=false;available=false;list.hidden=true;pager.hidden=true;q('#nt-range').textContent='';state('error');notice('');controls()},
        setWriting(value){writing=value;controls()},
        count(count){q('#page-unread').textContent=t('غير المقروءة: ','Unread: ')+fmt.format(count)},
        countFailure(){q('#page-unread').textContent=t('تعذّر تحميل العدد','Count unavailable')},
        patch(item){if(items.has(item.id)){items.set(item.id,item);updateCard(cards.get(item.id),item);controls()}},
        markAll(){for(const item of items.values()){item.is_read=true;updateCard(cards.get(item.id),item)}controls()},
        dismiss(id){
            selected.delete(id);items.delete(id);const card=cards.get(id);if(!card)return;
            leaving.add(id);card.inert=true;card.classList.add('nt-dismissed');
            const finish=()=>{card.remove();cards.delete(id);leaving.delete(id)};
            if(matchMedia('(prefers-reduced-motion:reduce)').matches)finish();else Promise.allSettled(card.getAnimations().map(animation=>animation.finished)).then(finish);
            controls();
        },
        notice,
    };
}
