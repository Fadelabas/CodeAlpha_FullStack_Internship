import { spawn, execFileSync } from 'node:child_process';
import { mkdirSync, writeFileSync } from 'node:fs';
import { resolve } from 'node:path';
const out=resolve('.visual-qa-home');mkdirSync(out,{recursive:true});
const chrome=spawn('C:/Program Files/Google/Chrome/Application/chrome.exe',['--headless=new','--disable-gpu','--no-sandbox','--disable-crash-reporter','--remote-debugging-port=9341',`--user-data-dir=${out}/chrome-profile`,'about:blank'],{windowsHide:true});
const wait=ms=>new Promise(r=>setTimeout(r,ms));let seq=0,ws;
async function call(method,params={}){const id=++seq;return new Promise((resolve,reject)=>{const listener=e=>{const m=JSON.parse(e.data);if(m.id!==id)return;ws.removeEventListener('message',listener);m.error?reject(m.error):resolve(m.result)};ws.addEventListener('message',listener);ws.send(JSON.stringify({id,method,params}))})}
async function evaluate(expression){const r=await call('Runtime.evaluate',{expression,returnByValue:true,awaitPromise:true});if(r.exceptionDetails)throw Error(JSON.stringify(r.exceptionDetails));return r.result.value}
const base=process.env.QA_URL||'http://127.0.0.1:8018/';
async function navigate(path=''){await call('Page.navigate',{url:base+path});await wait(2300)}
async function click(selector){const p=await evaluate(`(()=>{const e=document.querySelector(${JSON.stringify(selector)});if(!e)throw Error('Missing '+${JSON.stringify(selector)});e.scrollIntoView({block:'center',behavior:'instant'});const r=e.getBoundingClientRect();return {x:r.x+r.width/2,y:r.y+r.height/2}})()`);await wait(150);await call('Input.dispatchMouseEvent',{type:'mousePressed',button:'left',clickCount:1,...p});await call('Input.dispatchMouseEvent',{type:'mouseReleased',button:'left',clickCount:1,...p});await wait(350);}
async function shot(name){const s=await call('Page.captureScreenshot',{format:'png'});writeFileSync(out+'/'+name+'.png',Buffer.from(s.data,'base64'))}
const results=[];function check(name,value){results.push({name,value});if(!value)throw Error(name)}
try{
 for(let i=0;i<40;i++){try{const tabs=await fetch('http://127.0.0.1:9341/json').then(r=>r.json());ws=new WebSocket(tabs.find(t=>t.type==='page').webSocketDebuggerUrl);await new Promise(r=>ws.addEventListener('open',r,{once:true}));break}catch{await wait(200)}}
 await call('Page.enable');await call('Runtime.enable');
 await call('Emulation.setDeviceMetricsOverride',{width:1440,height:900,deviceScaleFactor:1,mobile:false});
 for(const [width,height] of (process.env.QA_FUNCTIONAL?[]:[[1920,1080],[1440,900],[1366,768],[1024,768],[768,1024],[430,932],[390,844],[375,812],[360,800]])){
  await call('Emulation.setDeviceMetricsOverride',{width,height,deviceScaleFactor:1,mobile:width<600});await navigate();
  check(`${width} hero visible`,await evaluate(`[...document.querySelectorAll('.hero-buttons a')].length===2&&[...document.querySelectorAll('.hero-buttons a')].every(e=>getComputedStyle(e).opacity==='1'&&e.getBoundingClientRect().width>44)`));
  check(`${width} closed checkout stays hidden`,await evaluate(`getComputedStyle(document.querySelector('[data-checkout-dialog]')).display==='none'`));
  check(`${width} no horizontal overflow`,await evaluate(`document.documentElement.scrollWidth<=innerWidth`));
  await shot(`hero-${width}`);
  for(const [name,selector] of [['pistachio','.seasonal-new'],['bean','.story-compact'],['bites','.bites'],['footer','.footer']]){await evaluate(`document.querySelector('${selector}').scrollIntoView({block:'start',behavior:'instant'})`);await wait(550);await shot(`${name}-${width}`)}
  if(width<=780){await click('[data-nav-toggle]');check(`${width} nav opens`,await evaluate(`document.querySelector('[data-nav-toggle]').getAttribute('aria-expanded')==='true'`));await shot(`nav-${width}`);await click('[data-nav-toggle]')}
 }
 if(!process.env.QA_VISUAL){
 await call('Emulation.setDeviceMetricsOverride',{width:390,height:844,deviceScaleFactor:1,mobile:true});await navigate();
 await evaluate(`localStorage.removeItem('coffee-code-cart')`);await navigate();
 await click('.seasonal-copy [data-add-item]');await click('.seasonal-copy [data-add-item]');
 check('Pistachio double click adds once',await evaluate(`JSON.parse(localStorage.getItem('coffee-code-cart')).reduce((n,i)=>n+i.qty,0)===1`));await wait(1300);
 check('Pistachio label and enabled state restored',await evaluate(`document.querySelector('.seasonal-copy [data-add-item]').textContent==='Try the Pistachio Latte'&&!document.querySelector('.seasonal-copy [data-add-item]').disabled`));
 for(let i=1;i<=3;i++)await click(`.bite-grid article:nth-child(${i}) [data-add-item]`);
 check('Bites and navbar count correct',await evaluate(`JSON.parse(localStorage.getItem('coffee-code-cart')).reduce((n,i)=>n+i.qty,0)===4&&[...document.querySelectorAll('[data-cart-count]')].every(e=>e.textContent==='4')`));
 await click('.nav-mobile-actions [data-search-open]');await evaluate(`document.querySelector('[data-global-search]').value='Pistachio';document.querySelector('[data-global-search]').dispatchEvent(new Event('input'))`);await shot('search-390');check('Search returns database item',await evaluate(`document.querySelector('[data-search-results]').textContent.includes('Pistachio')`));await click('[data-search-close]');
 check('WhatsApp formatted',await evaluate(`document.querySelector('.whatsapp-float').href.startsWith('https://wa.me/961')`));
 await click('.mobile-cart');await click('[data-checkout-open]');await click('[data-checkout-form] button[type=submit]');await wait(900);
 await shot('checkout-invalid');console.log(await evaluate(`JSON.stringify({errors:[...document.querySelectorAll('[data-field-error]')].map(e=>e.textContent),error:document.querySelector('[data-checkout-error]').textContent,open:document.querySelector('[data-checkout-dialog]').open,cart:localStorage.getItem('coffee-code-cart')})`));
 check('Invalid checkout stays open with inline errors and cart',await evaluate(`!document.querySelector('[data-checkout-form]').hidden&&document.querySelectorAll('[data-field-error]').length>=2&&JSON.parse(localStorage.getItem('coffee-code-cart')).length===4`));await shot('checkout-invalid');
 const data=()=>JSON.parse(execFileSync('C:/xampp/php/php.exe',['scripts/home-qa-data.php'],{encoding:'utf8'}));check('Invalid checkout creates no order',data().orders.length===0);
 for(const type of ['takeaway','dine_in','delivery']){
  if(type!=='takeaway'){await click('[data-order-done]');await click('.seasonal-copy [data-add-item]');await wait(1300);await click('.mobile-cart');await click('[data-checkout-open]')}
  await evaluate(`(()=>{const f=document.querySelector('[data-checkout-form]');f.elements.customer_name.value='Browser QA';f.elements.phone.value='70123456';f.querySelector('[value="${type}"]').click();f.elements.coffee_table_id.value='1';f.elements.delivery_area_id.value='1';f.elements.delivery_area_id.dispatchEvent(new Event('change'));f.elements.delivery_address.value='QA Street';})()`);
  if(type==='delivery'){await click('[data-checkout-close]');await click('.seasonal-copy [data-add-item]');await wait(1300);await click('.seasonal-copy [data-add-item]');await wait(1300);await click('.mobile-cart');await click('[data-checkout-open]')}
  await click('[data-checkout-form] button[type=submit]');await wait(1000);
  check(`${type} success reference and cleared cart`,await evaluate(`!document.querySelector('[data-order-success]').hidden&&document.querySelector('[data-order-reference]').textContent.startsWith('CC-')&&JSON.parse(localStorage.getItem('coffee-code-cart')).length===0`));await shot(`checkout-${type}`);
 }
 const orders=data().orders;check('Three valid checkouts create exactly three orders',orders.length===3);
 await navigate('table/'+data().table.public_token);
 await click('[data-add-item]');await click('.mobile-cart');await click('[data-checkout-open]');
 check('QR automatically selects dine-in table',await evaluate(`document.querySelector('[name=order_type]:checked').value==='dine_in'&&document.querySelector('[name=coffee_table_id]').value==='1'`));
 await evaluate(`document.querySelector('[name=customer_name]').value='QR Browser QA';document.querySelector('[name=phone]').value='70123456'`);await click('[data-checkout-form] button[type=submit]');await wait(900);
 check('QR success and exactly one table order',await evaluate(`!document.querySelector('[data-order-success]').hidden&&JSON.parse(localStorage.getItem('coffee-code-cart')).length===0`)&&data().orders.length===4&&data().orders[3].source==='table_qr');await shot('checkout-qr');
 await navigate('admin/login');await evaluate(`document.querySelector('[name=email]').value='qa@example.test';document.querySelector('[name=password]').value='Local-QA-Only-2026'`);await click('form button');await wait(1500);
 check('Cashier receives each order once',await evaluate(`fetch('/cashier/feed').then(r=>r.json()).then(d=>d.new_orders.length===4&&new Set(d.new_orders.map(o=>o.id)).size===4)`));await navigate('cashier');await shot('cashier-four-orders');
 await navigate('admin/content/bean-moment/create');await evaluate(`document.querySelector('[name=alt_text]').value='Coffee preparation';document.querySelector('[name=story_stage_id]').value='1'`);
 const doc=await call('DOM.getDocument');const input=await call('DOM.querySelector',{nodeId:doc.root.nodeId,selector:'input[type=file]'});await call('DOM.setFileInputFiles',{nodeId:input.nodeId,files:[resolve('public/images/brand/precision-pour.webp'),resolve('public/images/menu/cappuccino.webp')]});await click('.form-actions button');await wait(1500);await shot('admin-images');check('CMS bulk upload saved two images',data().images.length===2);
 await navigate();await evaluate(`document.querySelector('.story-compact').scrollIntoView({block:'center',behavior:'instant'})`);await wait(800);const first=await evaluate(`document.querySelector('[data-story-slide].is-active').src`);await wait(2100);check('CMS images crossfade automatically',await evaluate(`document.querySelector('[data-story-slide].is-active').src!==${JSON.stringify(first)}`));await shot('slideshow');
 await call('Emulation.setEmulatedMedia',{features:[{name:'prefers-reduced-motion',value:'reduce'}]});await wait(700);const reducedImage=await evaluate(`document.querySelector('[data-story-slide].is-active').src`);await wait(2300);check('Reduced motion pauses slideshow',await evaluate(`document.querySelector('[data-story-slide].is-active').src===${JSON.stringify(reducedImage)}`));
 await call('Emulation.setEmulatedMedia',{features:[{name:'prefers-reduced-motion',value:'no-preference'}]});
 await navigate('admin/content/bean-moment/'+data().images[0].id+'/edit');await evaluate(`document.querySelector('[name=active]').checked=false`);await click('.form-actions button');await wait(700);await navigate();
 check('One image has no slideshow control',await evaluate(`document.querySelectorAll('[data-story-slide]').length===1&&!document.querySelector('[data-story-pause]')`));
 await navigate('admin/content/bean-moment/'+data().images[1].id+'/edit');await evaluate(`document.querySelector('[name=active]').checked=false`);await click('.form-actions button');await wait(700);await navigate();
 check('Zero images uses original fallback',await evaluate(`!document.querySelector('[data-story-slide]')&&document.querySelector('.story-frame img').src.endsWith('/images/menu/cappuccino.webp')`));
 await navigate('menu?category=fresh-bites');check('See all bites selects proper category',await evaluate(`document.querySelector('[data-menu-filter].active').dataset.menuFilter==='fresh-bites'`));
 }
 console.log(JSON.stringify(results,null,2));
}finally{writeFileSync(out+(process.env.QA_VISUAL?'/visual-results.json':'/results.json'),JSON.stringify(results,null,2));ws?.close();chrome.kill()}
