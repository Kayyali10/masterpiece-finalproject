import { createIcons, Shield, Bug, Scan, Leaf, HardHat, House, Grid2X2 } from 'lucide';
import { $, get, card, button, el, retry, pager } from './components';

const form = $('store-filter'), grid = $('product-grid'), dialog = $('mobile-filter');
const keys = ['category_slug','min_price','max_price','in_stock','search','sort','page'];
const labels = {min_price:'أقل سعر',max_price:'أعلى سعر',search:'بحث'};
const categoryIcons = {'snake-protection':'shield','scorpion-control':'scan','spider-control':'bug','insect-control':'leaf','safety-equipment':'hard-hat','home-protection':'house'};
let categories = [], controller, timer;
function state() {
    const q = new URLSearchParams(location.search), p = {};
    for (const k of keys) if (q.get(k)) p[k] = q.get(k);
    for (const k of ['min_price','max_price']) if (!/^\d+(\.\d+)?$/.test(p[k])) delete p[k];
    if (Number(p.max_price)<Number(p.min_price)) delete p.max_price;
    if (!['0','1'].includes(p.in_stock)) delete p.in_stock;
    if (!['latest','price_asc','price_desc','name_asc'].includes(p.sort)) delete p.sort;
    if (!/^[1-9]\d{0,6}$/.test(p.page)) delete p.page;
    if (p.search) p.search=p.search.slice(0,200);
    if (p.category_slug?.length>180) delete p.category_slug;
    return p;
}
function change(patch, replace = false) {
    clearTimeout(timer);
    const url = new URL(location.href);
    const next = {...state(),page:null,...patch};
    for (const k of keys) {
        if (next[k]) url.searchParams.set(k,next[k]);
        else url.searchParams.delete(k);
    }
    if (url.href !== location.href) history[replace?'replaceState':'pushState']({},'',url);
    load();
}
async function load() {
    clearTimeout(timer);
    controller?.abort();
    controller = new AbortController();
    const signal = controller.signal, p = state();
    $('store-search').value=p.search || '';
    $('store-sort').value=p.sort || 'latest';
    for (const field of form.elements) if (field.name) field.value=p[field.name] ?? '';
    for (const b of $('store-categories').querySelectorAll('button[data-slug]')) b.setAttribute('aria-pressed',String(b.dataset.slug===(p.category_slug||'')));
    $('result-count').textContent='جارٍ تحميل المنتجات…';
    try {
        const result = await get('/products',{params:{...p,per_page:12},signal});
        if (signal.aborted) return;
        if (result.current_page>result.last_page) {change({page:result.last_page},true);return;}
        grid.replaceChildren(...result.data.map(card));
        if (!result.data.length) grid.append(el('p','لا توجد منتجات مطابقة.'),button('مسح التصفية',reset));
        const active = Object.entries(labels).filter(([k])=>p[k]).map(([k,v])=>v+' '+p[k]);
        $('result-count').textContent=[result.total+' منتج',...active].join(' · ');
        pager($('pages'),result,n=>change({page:n}));
    } catch {
        if (!signal.aborted) { $('result-count').textContent=''; $('pages').replaceChildren(); retry(grid,load); }
    }
}
function reset() {change(Object.fromEntries(keys.map(k=>[k,null])));}
async function loadCategories() {
    try {
        categories=await get('/product-categories/options');
        const sel=form.elements.category_slug;
        const chips=$('store-categories');
        chips.replaceChildren();
        for (const c of [{slug:'',name:'كل المنتجات'},...categories]) {
            if(c.slug) sel.add(new Option(c.name,c.slug));
            const b=button(c.name,()=>change({category_slug:c.slug}));
            b.dataset.slug=c.slug;
            const icon=el('i'); icon.dataset.lucide=categoryIcons[c.slug]||'grid-2-x2';
            b.prepend(icon);b.setAttribute('aria-pressed',String((state().category_slug||'')===c.slug));chips.append(b);
        }
        createIcons({root:chips,icons:{Shield,Bug,Scan,Leaf,HardHat,House,Grid2X2}});
        sel.value=state().category_slug||'';
    } catch {retry($('store-categories'),loadCategories);}
}
$('store-search').oninput=e=>{const search=e.target.value;clearTimeout(timer);timer=setTimeout(()=>change({search}),350);};
$('store-sort').onchange=e=>change({sort:e.target.value});
form.onsubmit=e=>{
    e.preventDefault();
    const p=Object.fromEntries(new FormData(form));
    if(p.min_price && p.max_price && +p.min_price>+p.max_price){form.max_price.setCustomValidity('أعلى سعر يجب أن يساوي أقل سعر أو يزيد عليه.');form.reportValidity();return;}
    if(dialog.open) dialog.close();
    change(p);
};
form.oninput=()=>form.max_price.setCustomValidity('');
$('store-reset').onclick=()=>{if(dialog.open)dialog.close();reset();};
$('open-filter').onclick=()=>{dialog.append(form);dialog.showModal();};
$('close-filter').onclick=()=>dialog.close();
dialog.onclose=()=>$('filter-slot').append(form);
window.addEventListener('popstate',load);
load();loadCategories();
get('/products/featured',{params:{limit:4}}).then(items=>{
    if(items.length){$('featured-list').replaceChildren(...items.map(card));$('featured').hidden=false;}
}).catch(()=>{});
