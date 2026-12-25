'use strict';
const test=require('node:test');
const assert=require('node:assert/strict');
const fs=require('node:fs');
const path=require('node:path');
const zlib=require('node:zlib');
const sandbox={module:{exports:{}},setTimeout,clearTimeout,Uint8Array};
require('node:vm').runInNewContext(fs.readFileSync(path.join(__dirname,'code.js'),'utf8'),sandbox,{filename:'code.js'});
const {Engine,FILE,NS,samples}=sandbox.module.exports;
const bundle=()=>JSON.parse(zlib.gunzipSync(fs.readFileSync(path.join(__dirname,'wildguard-data.json.gz'))));
const clone=x=>JSON.parse(JSON.stringify(x));
function mock(data){
  let serial=100000,created=0;
  const all=new Map();
  class Node{
    constructor(type,id){this.type=type;this.id=id||`mock:${++serial}`;this.name=type;this.children=[];this.parent=null;
      this.x=0;this.y=0;this.width=100;this.height=100;this.fills=[];this.strokes=[];this.cornerRadius=0;this.opacity=1;
      this.clipsContent=false;this.constraints={};this.scrollBehavior='SCROLLS';this.reactions=[];this.store={};this.componentPropertyDefinitions={};all.set(this.id,this);}
    appendChild(n){if(n.parent){const old=n.parent.children,index=old.indexOf(n);if(index>=0)old.splice(index,1);}this.children.push(n);n.parent=this;}
    insertChild(i,n){this.appendChild(n);this.children.splice(this.children.indexOf(n),1);this.children.splice(i,0,n);}
    resize(w,h){assert.ok(Number.isFinite(w)&&w>0);assert.ok(Number.isFinite(h)&&h>0);this.width=w;this.height=h;}
    resizeWithoutConstraints(w,h){this.resize(w,h);}
    getSharedPluginData(ns,k){return this.store[ns+'/'+k]||'';}
    setSharedPluginData(ns,k,v){assert.ok(Buffer.byteLength(v)<100000);this.store[ns+'/'+k]=v;}
    async loadAsync(){}
    async setTextStyleIdAsync(id){this.textStyleId=id;}
    async setReactionsAsync(reactions){for(const r of reactions){assert.equal(r.trigger.type,'ON_CLICK');for(const a of r.actions){assert.equal(a.type,'NODE');assert.ok(all.has(a.destinationId));}}this.reactions=clone(reactions);}
    addComponentProperty(name,type,value){const k=name+'#'+this.id;this.componentPropertyDefinitions[k]={type,defaultValue:value};return k;}
    createInstance(){
      assert.equal(this.type,'COMPONENT');
      const duplicate=(source,root=false)=>{
        const n=new Node(root?'INSTANCE':source.type);created++;
        for(const k of ['name','x','y','width','height','fills','strokes','store','characters','fontName','fontSize','lineHeight','layoutMode','componentPropertyReferences'])if(source[k]!==undefined)n[k]=clone(source[k]);
        for(const c of source.children)n.appendChild(duplicate(c));return n;
      };
      const n=duplicate(this,true);n.mainComponent=this;return n;
    }
    remove(){throw Error('Deletion is forbidden');}
    detachInstance(){throw Error('Detaching is forbidden');}
  }
  const root=new Node('DOCUMENT','root'),pages={};
  for(const [name,id]of Object.entries(data.pages)){pages[name]=new Node('PAGE',id);pages[name].flowStartingPoints=[];root.appendChild(pages[name]);}
  const api={fileKey:FILE,root,variables:{
    getLocalVariableCollectionsAsync:async()=>clone(data.collections),
    getLocalVariablesAsync:async()=>data.semanticMapping.filter(m=>m.hex).map(m=>({id:m.id,name:m.name})),
    setBoundVariableForPaint:(p,field,v)=>({...p,boundVariables:{[field]:{type:'VARIABLE_ALIAS',id:v.id}}}),
    createVariable(){throw Error('Creating variables is forbidden');},createVariableCollection(){throw Error('Creating collections is forbidden');}
  },getLocalTextStylesAsync:async()=>data.styles.map(s=>({...s,remote:false})),
    listAvailableFontsAsync:async()=>['Cairo','Outfit'].flatMap(family=>['Regular','Medium','SemiBold','Bold','ExtraBold','Black'].map(style=>({fontName:{family,style}}))),
    loadFontAsync:async font=>assert.ok(font.family&&font.style),getNodeByIdAsync:async id=>all.get(id)||null,
    createImage:bytes=>{assert.ok(bytes.length>0);return{hash:'mock-image'};},
    combineAsVariants(nodes,parent){const n=this.createComponentSet();parent.appendChild(n);nodes.forEach(c=>n.appendChild(c));return n;},
    createTextStyle(){throw Error('Creating styles is forbidden');},createPage(){throw Error('Creating pages is forbidden');}
  };
  for(const [method,type]of Object.entries({createFrame:'FRAME',createSection:'SECTION',createComponent:'COMPONENT',createComponentSet:'COMPONENT_SET',createText:'TEXT'}))
    api[method]=()=>{created++;const n=new Node(type);pages.foundations.appendChild(n);return n;};
  api.createNodeFromSvg=svg=>{assert.match(svg,/<svg/);created++;const n=new Node('FRAME');pages.foundations.appendChild(n);const v=new Node('VECTOR');n.appendChild(v);return n;};
  for(const ref of data.knownReferences.filter(r=>r.id)){const n=new Node('FRAME',ref.id);n.name='Original / '+ref.name;n.width=ref.width;pages.screens.appendChild(n);}
  const protectedNode=new Node('FRAME','user:preserved');protectedNode.name='User artwork';protectedNode.characters='KEEP';pages.documentation.appendChild(protectedNode);
  return{api,pages,all,Node,protectedNode,count:()=>created};
}
function fixture(){
  const full=bundle(),ar=clone(full.screens.find(s=>s.name==='Home'&&s.width===1440&&s.locale==='ar'&&s.theme==='light'));
  const st={bg:[1,1,1,1],fg:[.1,.2,.1,1],border:0,radius:8,opacity:1,display:'flex',flex:'row',direction:'rtl',pad:[0,0,0,0],position:'static'};
  const text={key:'n3',tag:'#text',text:'الموسوعة',name:'label',x:20,y:20,w:130,h:28,font:{family:'Cairo',size:16,weight:400,line:28,align:'start'},style:st};
  const button={key:'n2',tag:'a',name:'Link',x:20,y:20,w:130,h:28,component:'ButtonPrimary',attrs:{href:'/encyclopedia'},style:st,children:[text]};
  ar.tree={key:'n1',tag:'body',x:0,y:0,w:1440,h:2000,style:st,children:[button]};ar.actions=[{key:'n2',text:'الموسوعة',href:'/encyclopedia'}];
  const en=clone(ar);en.key='Encyclopedia/1440/ar/light';en.name='Encyclopedia';en.route='/encyclopedia';en.tree.children[0].children[0].text='الرئيسية';en.tree.children[0].attrs.href='/';
  en.actions=[{key:'n2',text:'الرئيسية',href:'/'}];
  full.screens=[ar,en];full.knownReferences=[];full.protectedReferences=[];return full;
}
const options={foundations:true,components:true,wireframes:true,screens:true,flows:true,prototype:true,documentation:true,batch:20};
async function finish(e,opts=options){let r;for(let i=0;i<100;i++){r=await e.run(opts);if(!r.next)break;}return r;}
test('bundle is offline, deduplicated, and bound to approved sources',()=>{
  const p=bundle();assert.equal(p.fileKey,FILE);assert.equal(p.screens.length,113);assert.equal(Object.keys(p.assets).length,98);
  for(const hash of Object.values(p.assets))assert.ok(p.blobs[hash]?.base64);
  assert.equal(p.knownReferences.filter(r=>r.id).length,36);assert.equal(p.knownReferences.filter(r=>!r.id).length,12);assert.ok(samples(p).length>80);
  const manifest=JSON.parse(fs.readFileSync(path.join(__dirname,'manifest.json'),'utf8'));assert.deepEqual(manifest.networkAccess.allowedDomains,['none']);
});
test('wrong native file key rejected before creation',async()=>{
  const p=fixture(),m=mock(p);m.api.fileKey='other';await assert.rejects(new Engine(m.api,p).inspect(),/Wrong Figma file/);assert.equal(m.count(),0);
});
test('missing fileKey requires pasted URL and original local-style fingerprint',async()=>{
  const p=fixture(),m=mock(p);m.api.fileKey=undefined;const e=new Engine(m.api,p);
  await assert.rejects(e.inspect('https://www.figma.com/design/other'),/exact target/);
  m.api.getLocalTextStylesAsync=async()=>p.styles.map(s=>({...s,id:'copied:'+s.id}));
  await assert.rejects(e.inspect('https://www.figma.com/design/'+FILE),/fingerprint/);assert.equal(m.count(),0);
});
test('missing fonts or collections block mutation',async()=>{
  const p=fixture(),m=mock(p);m.api.listAvailableFontsAsync=async()=>[];
  await assert.rejects(new Engine(m.api,p).inspect(),/font unavailable/);assert.equal(m.count(),0);
  m.api.variables.getLocalVariableCollectionsAsync=async()=>[];
  await assert.rejects(new Engine(m.api,p).inspect(),/fingerprint/);assert.equal(m.count(),0);
});
test('inspection is read-only; complete rerun and restart create no duplicates',async()=>{
  const p=fixture(),m=mock(p),e=new Engine(m.api,p);const original=clone(m.protectedNode.store);await e.inspect();assert.equal(m.count(),0);
  const r=await finish(e);assert.match(r.lastRun,/Batch completed/,JSON.stringify(r.issues));
  assert.equal(r.counts.screens,2);assert.equal(r.counts.wireframes,2);assert.equal(r.counts.flows,9);assert.equal(r.counts.interactions,2);
  const after=m.count();await finish(e);assert.equal(m.count(),after);
  const restarted=new Engine(m.api,p);await restarted.inspect();await finish(restarted);assert.equal(m.count(),after);
  assert.equal(m.protectedNode.characters,'KEEP');assert.deepEqual(m.protectedNode.store,original);
});
test('pause retains partial work and resumes without duplicate source keys',async()=>{
  const p=fixture(),m=mock(p),e=new Engine(m.api,p);await e.inspect();let paused=false;
  const boundary=e.boundary.bind(e);e.boundary=async message=>{if(!paused){paused=true;e.cancelled=true;}return boundary(message);};
  const r=await e.run({screens:true,batch:1});assert.match(r.lastRun,/PAUSED/);
  e.boundary=boundary;await finish(e,{screens:true,batch:20});assert.equal(e.inventory().counts.screens,2);
});
test('verified references adopted unchanged; unresolved captures never re-imported',async()=>{
  const p=fixture();p.knownReferences=[{key:p.screens[0].key,id:'old:1',width:1440,name:'Home'},{key:p.screens[1].key,width:1440,name:'Encyclopedia'}];
  const m=mock(p),existing=m.all.get('old:1'),before=clone({name:existing.name,store:existing.store,children:existing.children});
  const e=new Engine(m.api,p);await e.inspect();const r=await e.run({screens:true});assert.equal(r.counts.screens,0);assert.equal(r.adopted.length,1);
  assert.ok(r.issues.some(i=>i.kind==='blocked-reference'));assert.deepEqual({name:existing.name,store:existing.store,children:existing.children},before);
});
test('unmanaged name collisions and components stop creation and remain intact',async()=>{
  const p=fixture(),m=mock(p),n=new m.Node('SECTION','manual:1');n.name='WG — Native Screens / Resume';m.pages.screens.appendChild(n);
  const e=new Engine(m.api,p);await e.inspect();const r=await e.run({screens:true});assert.match(r.lastRun,/Unmanaged name conflict/);assert.equal(m.count(),0);
  const m2=mock(p),c=new m2.Node('COMPONENT','manual:component');m2.pages.foundations.appendChild(c);
  const e2=new Engine(m2.api,p);await e2.inspect();const r2=await e2.run({components:true});assert.match(r2.lastRun,/unmanaged components/);assert.equal(m2.count(),0);
});
test('duplicate stable keys fail closed before writes',async()=>{
  const p=fixture(),m=mock(p);for(let i=0;i<2;i++){const n=new m.Node('FRAME','dup:'+i);n.setSharedPluginData(NS,'key','screen/duplicate');m.pages.screens.appendChild(n);}
  await assert.rejects(new Engine(m.api,p).inspect(),/Duplicate managed key/);assert.equal(m.count(),0);
});
test('native text remains editable and instances stay connected to masters',async()=>{
  const p=fixture(),m=mock(p),e=new Engine(m.api,p);await e.inspect();await finish(e);const nodes=[...m.all.values()];
  assert.ok(nodes.some(n=>n.type==='TEXT'&&n.characters==='الموسوعة'));assert.ok(nodes.some(n=>n.type==='INSTANCE'&&n.mainComponent.type==='COMPONENT'));
  assert.ok(nodes.some(n=>n.type==='TEXT'&&n.textStyleId));
});
test('real 113-source corpus renders offline, resumes and never deletes',async()=>{
  const p=bundle(),m=mock(p),e=new Engine(m.api,p,{image:async()=>new Uint8Array([137,80,78,71])});await e.inspect();e.boundary=async()=>{};const r=await finish(e);
  assert.match(r.lastRun,/Batch completed/,JSON.stringify(r.issues.slice(-5)));
  assert.equal(r.counts.wireframes,97);assert.equal(r.counts.screens,65);assert.equal(r.counts.components,114);assert.equal(r.counts.flows,9);
  assert.ok(r.counts.componentSets>10);assert.equal(r.issues.some(i=>i.kind==='execution'),false);
  const count=m.count(),restarted=new Engine(m.api,p,{image:async()=>new Uint8Array([137,80,78,71])});await restarted.inspect();restarted.boundary=async()=>{};await finish(restarted);assert.equal(m.count(),count);
});
