(() => {
  'use strict';
  const cfg = window.SPPetBot;
  if (!cfg) return;
  const make = (tag, cls, text) => { const e = document.createElement(tag); if (cls) e.className=cls; if (text !== undefined) e.textContent=text; return e; };
  const root=make('section','spb-root'); root.setAttribute('aria-label','Asistente de compras SmartPet');
  const launcher=make('button','spb-launch','🐾  PetBot'); launcher.type='button'; launcher.setAttribute('aria-expanded','false'); launcher.setAttribute('aria-controls','spb-panel');
  const panel=make('div','spb-panel'); panel.id='spb-panel'; panel.hidden=true;
  const header=make('header','spb-header'); const brand=make('div','spb-brand'); brand.append(make('strong','','🐾 PetBot IA'),make('small','','Tu asesor de compras SmartPet'));
  const controls=make('div','spb-controls'); const reset=make('button','','↻'); reset.type='button'; reset.title='Nueva conversación'; reset.setAttribute('aria-label',reset.title);
  const close=make('button','','×'); close.type='button'; close.title='Cerrar chat'; close.setAttribute('aria-label',close.title); controls.append(reset,close); header.append(brand,controls);
  const log=make('div','spb-log'); log.setAttribute('role','log'); log.setAttribute('aria-live','polite'); log.setAttribute('aria-relevant','additions');
  const suggestions=make('div','spb-suggestions'); const quick=['¿Qué categorías tienen?','Alimentos para perro','Accesorios para gato','Tengo $25 de presupuesto','Cupones disponibles','¿Cómo compro?'];
  const status=make('div','spb-status',''); status.setAttribute('role','status');
  const form=make('form','spb-form'); const input=make('input',''); input.placeholder='Escribe tu consulta…'; input.type='text'; input.maxLength=400; input.required=true; input.setAttribute('aria-label','Mensaje para PetBot');
  const send=make('button','','Enviar'); send.type='submit'; form.append(input,send);
  const privacy=make('p','spb-privacy','No compartas datos personales ni bancarios. Precios y stock sujetos a cambios.');
  panel.append(header,log,suggestions,status,form,privacy); root.append(panel,launcher);
  let history=[], busy=false, current=null, generation=0;
  const scroll=()=>{log.scrollTop=log.scrollHeight;};
  function bubble(role,text){const e=make('div','spb-bubble '+(role==='user'?'spb-user':'spb-bot'),text); log.append(e); scroll(); return e;}
  function welcome(){bubble('assistant','¡Hola! Soy PetBot. 🐾 Cuéntame qué mascota tienes, qué producto necesitas o cuánto deseas gastar. Te ayudaré a encontrar opciones del catálogo y a completar tu compra.');}
  function open(state){panel.hidden=!state; launcher.setAttribute('aria-expanded',String(state)); if(state){scroll();input.focus();}else launcher.focus();}
  function link(label,url){const a=make('a','spb-link',label); a.href=url; return a;}
  function shopProduct(p){const url=new URL(cfg.shop,location.href);url.searchParams.set('search',p.name);return url.href;}
  function cards(products,actions){
    if(Array.isArray(products)&&products.length){const group=make('div','spb-cards');for(const p of products){const card=make('article','spb-card'); card.append(make('strong','',p.name),make('div','spb-price',new Intl.NumberFormat('es-PA',{style:'currency',currency:'USD'}).format(Number(p.price))),make('span',p.stock>0?'spb-stock':'spb-out',p.stock>0?`${p.stock} disponibles`:'Agotado')); if(p.description)card.append(make('p','',p.description));card.append(link('Ver en la tienda',shopProduct(p))); group.append(card);} log.append(group);}
    const routes={shop:['Abrir tienda',cfg.shop],checkout:['Ir a finalizar compra',cfg.checkout],vet:['Ver veterinaria',cfg.vet]}; if(Array.isArray(actions)&&actions.length){const row=make('div','spb-actions');for(const name of actions)if(Object.prototype.hasOwnProperty.call(routes,name))row.append(link(...routes[name]));log.append(row);}scroll();
  }
  function setBusy(state){busy=state;send.disabled=state; suggestions.querySelectorAll('button').forEach(b=>b.disabled=state);status.textContent=state?'PetBot está consultando…':'';}
  async function ask(text){text=text.trim().slice(0,400);if(!text||busy)return;const previous=history.slice(-8);bubble('user',text);input.value='';setBusy(true);const id=++generation; const ctrl=new AbortController(); current=ctrl;const timer=setTimeout(()=>ctrl.abort(),90000);
    try{const body=new URLSearchParams({action:'sp_petbot',nonce:cfg.nonce,payload:JSON.stringify({message:text,history:previous})});const r=await fetch(cfg.url,{method:'POST',credentials:'same-origin',body,signal:ctrl.signal});const j=await r.json(); if(id!==generation)return;if(!j.success)throw new Error(j.data?.message||'No pude procesar la consulta.');const d=j.data;bubble('assistant',d.text);cards(d.products,d.actions);if(!['model_error','catalog_error'].includes(d.mode)){const facts=(d.products||[]).map(p=>`${p.name} ($${p.price}, stock ${p.stock})`).join('; ');history.push({role:'user',content:text},{role:'assistant',content:(d.text+(facts?' Opciones mostradas: '+facts:'')).slice(0,700)});history=history.slice(-8);}}
    catch(e){if(id===generation)bubble('assistant',e.name==='AbortError'?'La consulta tardó demasiado. Comprueba que el servicio de IA esté activo e inténtalo nuevamente.':(e instanceof SyntaxError?'No se pudo conectar con PetBot. Actualiza la página e inténtalo de nuevo.':e.message));}
    finally{clearTimeout(timer);if(id===generation){current=null;setBusy(false);scroll();}}
  }
  for(const label of quick){const b=make('button','',label);b.type='button';b.addEventListener('click',()=>ask(label));suggestions.append(b);}
  launcher.addEventListener('click',()=>open(panel.hidden));close.addEventListener('click',()=>open(false));reset.addEventListener('click',()=>{generation++;current?.abort();current=null;history=[];log.replaceChildren();setBusy(false);welcome();input.focus();});
  panel.addEventListener('keydown',e=>{if(e.key==='Escape')open(false);});form.addEventListener('submit',e=>{e.preventDefault();ask(input.value);});welcome();
  // Only replace the original chatbot when the Angular customer layout exists.
  function sync(){const mount=document.querySelector('app-customer-layout app-chatbot');if(mount){if(!root.isConnected)document.body.append(root);mount.classList.add('spb-replaced');root.hidden=false;}else{root.hidden=true;if(root.isConnected)root.remove();}}
  function start(){sync();new MutationObserver(sync).observe(document.body,{childList:true,subtree:true});}
  if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',start,{once:true});else start();
})();
