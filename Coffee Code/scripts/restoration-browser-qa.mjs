import { spawn, execFileSync } from 'node:child_process';
import { mkdirSync, writeFileSync } from 'node:fs';
import { resolve } from 'node:path';
const out=resolve('.visual-qa-restoration');mkdirSync(out,{recursive:true});
const chrome=spawn('C:/Program Files/Google/Chrome/Application/chrome.exe',['--headless=new','--disable-gpu','--no-sandbox','--disable-crash-reporter','--remote-debugging-port=9352',`--user-data-dir=${out}/chrome-profile`,'about:blank'],{windowsHide:true});
const wait=ms=>new Promise(r=>setTimeout(r,ms));let seq=0,ws;
async function call(method,params={}){const id=++seq;return new Promise((resolve,reject)=>{const listener=e=>{const m=JSON.parse(e.data);if(m.id!==id)return;ws.removeEventListener('message',listener);m.error?reject(m.error):resolve(m.result)};ws.addEventListener('message',listener);ws.send(JSON.stringify({id,method,params}))})}
async function evaluate(expression){const r=await call('Runtime.evaluate',{expression,returnByValue:true,awaitPromise:true});if(r.exceptionDetails)throw Error(JSON.stringify(r.exceptionDetails));return r.result.value}
const base=process.env.QA_URL||'http://127.0.0.1:8018/';
async function navigate(path=''){await call('Page.navigate',{url:base+path});await wait(1100)}
async function click(selector){const p=await evaluate(`(()=>{const e=document.querySelector(${JSON.stringify(selector)});if(!e)throw Error('Missing '+${JSON.stringify(selector)});e.scrollIntoView({block:'center',behavior:'instant'});const r=e.getBoundingClientRect();return {x:r.x+r.width/2,y:r.y+r.height/2}})()`);await wait(150);await call('Input.dispatchMouseEvent',{type:'mousePressed',button:'left',clickCount:1,...p});await call('Input.dispatchMouseEvent',{type:'mouseReleased',button:'left',clickCount:1,...p});await wait(350);}
async function shot(name){const s=await call('Page.captureScreenshot',{format:'png'});writeFileSync(out+'/'+name+'.png',Buffer.from(s.data,'base64'))}
const results=[];function check(name,value){results.push({name,value});if(!value)throw Error(name)}
try{
 for(let i=0;i<40;i++){try{const tabs=await fetch('http://127.0.0.1:9352/json').then(r=>r.json());ws=new WebSocket(tabs.find(t=>t.type==='page').webSocketDebuggerUrl);await new Promise(r=>ws.addEventListener('open',r,{once:true}));break}catch{await wait(200)}}
 await call('Page.enable');await call('Runtime.enable');
 await call('Emulation.setDeviceMetricsOverride',{width:1440,height:900,deviceScaleFactor:1,mobile:false});

 for(const [width,height] of [[390,844],[430,932],[768,1024],[1366,768],[1920,1080]]){
  await call('Emulation.setDeviceMetricsOverride',{width,height,deviceScaleFactor:1,mobile:width<600});
  for(const path of ['', 'menu','our-story','gallery','visit-us','contact']){
   await navigate(path);check(`${width} ${path||'home'} renders`,await evaluate(`!!document.querySelector('main')&&!document.title.includes('Error')`));
   check(`${width} ${path||'home'} no overflow`,await evaluate(`document.documentElement.scrollWidth<=innerWidth`));
   await shot(`${path||'home'}-${width}`);
   if(path===''){
    check(`${width} six original teaser products`,await evaluate(`document.querySelectorAll('[data-home-product]').length===6&&['Cappuccino','Iced Spanish Latte','Pistachio Latte','Iced Matcha Latte','Butter Croissant','Cheesecake Slice'].every(name=>[...document.querySelectorAll('[data-home-product]')].some(e=>e.dataset.name===name))`));
    check(`${width} original signature and bites counts`,await evaluate(`document.querySelectorAll('[data-signature-slide]').length===4&&document.querySelectorAll('.bite-grid article').length===3`));
    check(`${width} correct Pistachio image and copy`,await evaluate(`document.querySelector('.seasonal-photo img').src.endsWith('/images/menu/pistachio-latte-v2.webp')&&document.querySelector('.seasonal-copy h2').textContent==='Your summer code.'`));
    check(`${width} original Moments photography`,await evaluate(`['hero-coffee-code-v2.webp','iced-spanish-latte.webp','butter-croissant.webp','precision-pour.webp'].every((file,i)=>document.querySelectorAll('.moments-grid img')[i].src.endsWith(file))`));
    for(const [name,selector] of [['teaser','.menu-teaser'],['signature','.signatures'],['pistachio','.seasonal-new'],['bean','.story-compact'],['bites','.bites'],['moments','.moments'],['reviews','.testimonial']]){await evaluate(`document.querySelector('${selector}').scrollIntoView({block:'center',behavior:'instant'})`);await wait(450);await shot(`${name}-${width}`);check(`${width} ${name} images load`,await evaluate(`Promise.all([...document.querySelector('${selector}').querySelectorAll('img[src]')].filter(i=>i.getBoundingClientRect().width>0).map(i=>i.decode().then(()=>true).catch(()=>false))).then(values=>values.every(Boolean))`));}
    await evaluate(`scrollTo(0,0)`);if(width<=780){await click('[data-nav-toggle]');await shot(`nav-${width}`);check(`${width} nav open`,await evaluate(`document.querySelector('[data-nav-toggle]').getAttribute('aria-expanded')==='true'`));await click('[data-nav-close]');}
    await click('.seasonal-copy [data-add-item]');await click(width<=780?'.mobile-cart':'.nav-order');await shot(`cart-${width}`);await click('[data-checkout-open]');await shot(`checkout-${width}`);await click('[data-checkout-close]');
   }
  }
 }
 console.log(JSON.stringify(results,null,2));
}finally{writeFileSync(out+'/responsive-results.json',JSON.stringify(results,null,2));ws?.close();chrome.kill()}
