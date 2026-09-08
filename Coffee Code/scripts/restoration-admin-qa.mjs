import { spawn, execFileSync } from 'node:child_process';
import { mkdirSync, writeFileSync } from 'node:fs';
import { resolve } from 'node:path';
const out=resolve('.visual-qa-restoration-admin');mkdirSync(out,{recursive:true});
const chrome=spawn('C:/Program Files/Google/Chrome/Application/chrome.exe',['--headless=new','--disable-gpu','--no-sandbox','--disable-crash-reporter','--remote-debugging-port=9354',`--user-data-dir=${out}/chrome-profile`,'about:blank'],{windowsHide:true});
const wait=ms=>new Promise(r=>setTimeout(r,ms));let seq=0,ws;
async function call(method,params={}){const id=++seq;return new Promise((resolve,reject)=>{const listener=e=>{const m=JSON.parse(e.data);if(m.id!==id)return;ws.removeEventListener('message',listener);m.error?reject(m.error):resolve(m.result)};ws.addEventListener('message',listener);ws.send(JSON.stringify({id,method,params}))})}
async function evaluate(expression){const r=await call('Runtime.evaluate',{expression,returnByValue:true,awaitPromise:true});if(r.exceptionDetails)throw Error(JSON.stringify(r.exceptionDetails));return r.result.value}
const base=process.env.QA_URL||'http://127.0.0.1:8018/';
async function navigate(path=''){await call('Page.navigate',{url:base+path});await wait(1100)}
async function click(selector){const p=await evaluate(`(()=>{const e=document.querySelector(${JSON.stringify(selector)});if(!e)throw Error('Missing '+${JSON.stringify(selector)});e.scrollIntoView({block:'center',behavior:'instant'});const r=e.getBoundingClientRect();return {x:r.x+r.width/2,y:r.y+r.height/2}})()`);await wait(150);await call('Input.dispatchMouseEvent',{type:'mousePressed',button:'left',clickCount:1,...p});await call('Input.dispatchMouseEvent',{type:'mouseReleased',button:'left',clickCount:1,...p});await wait(350);}
async function shot(name){const s=await call('Page.captureScreenshot',{format:'png'});writeFileSync(out+'/'+name+'.png',Buffer.from(s.data,'base64'))}
const results=[];function check(name,value){results.push({name,value});if(!value)throw Error(name)}
try{
 for(let i=0;i<40;i++){try{const tabs=await fetch('http://127.0.0.1:9354/json').then(r=>r.json());ws=new WebSocket(tabs.find(t=>t.type==='page').webSocketDebuggerUrl);await new Promise(r=>ws.addEventListener('open',r,{once:true}));break}catch{await wait(200)}}
 await call('Page.enable');await call('Runtime.enable');
 await call('Emulation.setDeviceMetricsOverride',{width:1440,height:900,deviceScaleFactor:1,mobile:false});


 await call('Emulation.setDeviceMetricsOverride',{width:390,height:844,deviceScaleFactor:1,mobile:true});
 await navigate('admin/login');await evaluate(`document.querySelector('[name=email]').value='qa@example.test';document.querySelector('[name=password]').value='Local-QA-Only-2026'`);await click('form button');await wait(500);
 await navigate('admin/settings');check('Seasonal selector defaults to original Pistachio',await evaluate(`document.querySelector('[name=home_seasonal_item_id] option:checked').textContent==='Pistachio Latte'`));
 const original=await evaluate(`document.querySelector('[name=home_seasonal_item_id]').value`);const cappuccino=await evaluate(`[...document.querySelector('[name=home_seasonal_item_id]').options].find(o=>o.textContent==='Cappuccino').value`);
 await evaluate(`document.querySelector('[name=home_seasonal_item_id]').value=${JSON.stringify(cappuccino)}`);await click('.admin-form button');await navigate();check('Admin seasonal choice is honored',await evaluate(`document.querySelector('.seasonal-copy [data-add-item]').dataset.name==='Cappuccino'`));
 await navigate('admin/settings');await evaluate(`document.querySelector('[name=home_seasonal_item_id]').value=${JSON.stringify(original)}`);await click('.admin-form button');
 await navigate('admin/menu-items/'+cappuccino+'/edit');await evaluate(`document.querySelector('[name=featured]').checked=false`);await click('.form-actions button');await navigate();check('Admin can deselect restored teaser item',await evaluate(`!document.querySelector('[data-home-product][data-id="${cappuccino}"]')`));
 await navigate('admin/menu-items/'+cappuccino+'/edit');await evaluate(`document.querySelector('[name=featured]').checked=true`);await click('.form-actions button');await navigate();check('Admin can reselect original product',await evaluate(`!!document.querySelector('[data-home-product][data-id="${cappuccino}"]')`));
 check('Original teaser order restored',await evaluate(`[...document.querySelectorAll('[data-home-product]')].map(e=>e.dataset.name).join('|')==='Cappuccino|Iced Spanish Latte|Pistachio Latte|Iced Matcha Latte|Butter Croissant|Cheesecake Slice'`));
 await evaluate(`document.querySelector('.menu-teaser').scrollIntoView({block:'start',behavior:'instant'})`);await wait(650);await shot('restored-teaser-390');
 await navigate();check('Deferred slideshow sources preserved',await evaluate(`[...document.querySelectorAll('[data-story-slide]')].slice(1).every(i=>!i.hasAttribute('src'))`));await evaluate(`document.querySelector('[data-bean-moment]').scrollIntoView({block:'center',behavior:'instant'})`);await wait(2600);check('Mobile image crossfade still runs',await evaluate(`document.querySelectorAll('[data-story-slide][src]').length>=2`));
 console.log(JSON.stringify(results,null,2));
}finally{writeFileSync(out+'/results.json',JSON.stringify(results,null,2));ws?.close();chrome.kill()}
