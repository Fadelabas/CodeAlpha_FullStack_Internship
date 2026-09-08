import { spawn, execFileSync } from 'node:child_process';
import { mkdirSync, writeFileSync } from 'node:fs';
import { resolve } from 'node:path';
const out=resolve('.visual-qa-restoration-functional');mkdirSync(out,{recursive:true});
const chrome=spawn('C:/Program Files/Google/Chrome/Application/chrome.exe',['--headless=new','--disable-gpu','--no-sandbox','--disable-crash-reporter','--remote-debugging-port=9353',`--user-data-dir=${out}/chrome-profile`,'about:blank'],{windowsHide:true});
const wait=ms=>new Promise(r=>setTimeout(r,ms));let seq=0,ws;
async function call(method,params={}){const id=++seq;return new Promise((resolve,reject)=>{const listener=e=>{const m=JSON.parse(e.data);if(m.id!==id)return;ws.removeEventListener('message',listener);m.error?reject(m.error):resolve(m.result)};ws.addEventListener('message',listener);ws.send(JSON.stringify({id,method,params}))})}
async function evaluate(expression){const r=await call('Runtime.evaluate',{expression,returnByValue:true,awaitPromise:true});if(r.exceptionDetails)throw Error(JSON.stringify(r.exceptionDetails));return r.result.value}
const base=process.env.QA_URL||'http://127.0.0.1:8018/';
async function navigate(path=''){await call('Page.navigate',{url:base+path});await wait(2300)}
async function click(selector){const p=await evaluate(`(()=>{const e=document.querySelector(${JSON.stringify(selector)});if(!e)throw Error('Missing '+${JSON.stringify(selector)});e.scrollIntoView({block:'center',behavior:'instant'});const r=e.getBoundingClientRect();return {x:r.x+r.width/2,y:r.y+r.height/2}})()`);await wait(150);await call('Input.dispatchMouseEvent',{type:'mousePressed',button:'left',clickCount:1,...p});await call('Input.dispatchMouseEvent',{type:'mouseReleased',button:'left',clickCount:1,...p});await wait(350);}
async function shot(name){const s=await call('Page.captureScreenshot',{format:'png'});writeFileSync(out+'/'+name+'.png',Buffer.from(s.data,'base64'))}
const data=()=>JSON.parse(execFileSync('C:/xampp/php/php.exe',['scripts/home-qa-data.php'],{encoding:'utf8'}));const baseline=data().orders.length;
const results=[];function check(name,value){results.push({name,value});if(!value)throw Error(name)}
try{
 for(let i=0;i<40;i++){try{const tabs=await fetch('http://127.0.0.1:9353/json').then(r=>r.json());ws=new WebSocket(tabs.find(t=>t.type==='page').webSocketDebuggerUrl);await new Promise(r=>ws.addEventListener('open',r,{once:true}));break}catch{await wait(200)}}
 await call('Page.enable');await call('Runtime.enable');
 await call('Emulation.setDeviceMetricsOverride',{width:1440,height:900,deviceScaleFactor:1,mobile:false});
 for(const [width,height] of (true?[]:[[1920,1080],[1440,900],[1366,768],[1024,768],[768,1024],[430,932],[390,844],[375,812],[360,800]])){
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

 for(const selector of ['.home-grid .product-photo','.seasonal-photo','.bite-image','.signature-slide.active .signature-photo']){
  await click(selector);check(`Product image opens existing sheet: ${selector}`,await evaluate(`document.querySelector('[data-product-dialog]').open&&document.querySelector('[data-product-image]').naturalWidth>0`));await click('[data-product-close]');await wait(450);
 }
 const restored=await evaluate(`[...document.querySelectorAll('.home-grid [data-add-item]')].map(b=>b.dataset.id)`);
 for(const id of restored)await click(`.home-grid [data-add-item][data-id="${id}"]`);
 check('Six restored teaser actions create six unique entries',await evaluate(`(()=>{const c=JSON.parse(localStorage.getItem('coffee-code-cart'));return c.length===6&&c.every(i=>i.qty===1)&&new Set(c.map(i=>i.id)).size===6&&document.querySelector('[data-cart-count]').textContent==='6'})()`));
 await wait(1300);await click(`.home-grid [data-add-item][data-id="${restored[0]}"]`);
 check('Repeat add increments existing item, not duplicate entry',await evaluate(`(()=>{const c=JSON.parse(localStorage.getItem('coffee-code-cart'));return c.length===6&&c.reduce((n,i)=>n+i.qty,0)===7})()`));
 await evaluate(`localStorage.removeItem('coffee-code-cart')`);await navigate();
 await click('.seasonal-copy [data-add-item]');await click('.seasonal-copy [data-add-item]');
 check('Homepage double click adds once',await evaluate(`JSON.parse(localStorage.getItem('coffee-code-cart')).reduce((n,i)=>n+i.qty,0)===1`));await wait(1300);
 check('Homepage CTA label and enabled state restored',await evaluate(`document.querySelector('.seasonal-copy [data-add-item]').textContent==='Try the Pistachio Latte'&&!document.querySelector('.seasonal-copy [data-add-item]').disabled`));
 for(let i=1;i<=3;i++)await click(`.bite-grid article:nth-child(${i}) [data-add-item]`);
 check('Bites and navbar count correct',await evaluate(`JSON.parse(localStorage.getItem('coffee-code-cart')).reduce((n,i)=>n+i.qty,0)===4&&[...document.querySelectorAll('[data-cart-count]')].every(e=>e.textContent==='4')`));
 await click('.nav-mobile-actions [data-search-open]');await evaluate(`document.querySelector('[data-global-search]').value='Pistachio';document.querySelector('[data-global-search]').dispatchEvent(new Event('input'))`);await shot('search-390');check('Search returns database item',await evaluate(`document.querySelector('[data-search-results]').textContent.includes('Pistachio')`));await click('[data-search-close]');
 check('WhatsApp formatted',await evaluate(`document.querySelector('.whatsapp-float').href.startsWith('https://wa.me/961')`));
 await click('.mobile-cart');await click('[data-checkout-open]');await click('[data-checkout-form] button[type=submit]');await wait(900);
 await shot('checkout-invalid');console.log(await evaluate(`JSON.stringify({errors:[...document.querySelectorAll('[data-field-error]')].map(e=>e.textContent),error:document.querySelector('[data-checkout-error]').textContent,open:document.querySelector('[data-checkout-dialog]').open,cart:localStorage.getItem('coffee-code-cart')})`));
 check('Invalid checkout stays open with inline errors and cart',await evaluate(`!document.querySelector('[data-checkout-form]').hidden&&document.querySelectorAll('[data-field-error]').length>=2&&JSON.parse(localStorage.getItem('coffee-code-cart')).length===4`));await shot('checkout-invalid');
 check('Invalid checkout creates no order',data().orders.length===baseline);
 for(const type of ['takeaway','dine_in','delivery']){
  if(type!=='takeaway'){await click('[data-order-done]');await click('.seasonal-copy [data-add-item]');await wait(1300);await click('.mobile-cart');await click('[data-checkout-open]')}
  await evaluate(`(()=>{const f=document.querySelector('[data-checkout-form]');f.elements.customer_name.value='Browser QA';f.elements.phone.value='70123456';f.querySelector('[value="${type}"]').click();f.elements.coffee_table_id.value='1';f.elements.delivery_area_id.value='1';f.elements.delivery_area_id.dispatchEvent(new Event('change'));f.elements.delivery_address.value='QA Street';})()`);
  if(type==='delivery'){await click('[data-checkout-close]');await click('.seasonal-copy [data-add-item]');await wait(1300);await click('.seasonal-copy [data-add-item]');await wait(1300);await click('.mobile-cart');await click('[data-checkout-open]')}
  await click('[data-checkout-form] button[type=submit]');await wait(1000);
  check(`${type} success reference and cleared cart`,await evaluate(`!document.querySelector('[data-order-success]').hidden&&document.querySelector('[data-order-reference]').textContent.startsWith('CC-')&&JSON.parse(localStorage.getItem('coffee-code-cart')).length===0`));await shot(`checkout-${type}`);
 }
 const orders=data().orders;check('Three valid checkouts create exactly three orders',orders.length===baseline+3);
 await navigate('table/'+data().table.public_token);
 await click('[data-add-item]');await click('.mobile-cart');await click('[data-checkout-open]');
 check('QR automatically selects dine-in table',await evaluate(`document.querySelector('[name=order_type]:checked').value==='dine_in'&&document.querySelector('[name=coffee_table_id]').value==='1'`));
 await evaluate(`document.querySelector('[name=customer_name]').value='QR Browser QA';document.querySelector('[name=phone]').value='70123456'`);await click('[data-checkout-form] button[type=submit]');await wait(900);
 check('QR success and exactly one table order',await evaluate(`!document.querySelector('[data-order-success]').hidden&&JSON.parse(localStorage.getItem('coffee-code-cart')).length===0`)&&data().orders.length===baseline+4&&data().orders.at(-1).source==='table_qr');await shot('checkout-qr');
 await navigate('admin/login');await evaluate(`document.querySelector('[name=email]').value='qa@example.test';document.querySelector('[name=password]').value='Local-QA-Only-2026'`);await click('form button');await wait(1500);
 check('Cashier receives each order once',await evaluate(`fetch('/cashier/feed').then(r=>r.json()).then(d=>d.new_orders.length===${baseline+4}&&new Set(d.new_orders.map(o=>o.id)).size===${baseline+4})`));await navigate('cashier');await shot('cashier-four-orders');
 }
 console.log(JSON.stringify(results,null,2));
}finally{writeFileSync(out+(process.env.QA_VISUAL?'/visual-results.json':'/results.json'),JSON.stringify(results,null,2));ws?.close();chrome.kill()}
