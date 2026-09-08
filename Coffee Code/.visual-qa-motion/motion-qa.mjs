import { spawn } from 'node:child_process';
import { mkdirSync, writeFileSync } from 'node:fs';
import { resolve } from 'node:path';
const out=resolve('.visual-qa-motion');mkdirSync(out,{recursive:true});
const [width,height]=(process.env.QA_SIZE||'390x844').split('x').map(Number);
const base=process.env.QA_URL||'http://127.0.0.1:8019/';
const port=9400+(width%100);const chrome=spawn('C:/Program Files/Google/Chrome/Application/chrome.exe',['--headless=new','--disable-gpu','--no-sandbox','--disable-crash-reporter',`--remote-debugging-port=${port}`,`--user-data-dir=${out}/profile-${width}`,'about:blank'],{windowsHide:true});
const wait=ms=>new Promise(r=>setTimeout(r,ms));let seq=0,ws;
async function call(method,params={}){const id=++seq;return new Promise((resolve,reject)=>{const listener=e=>{const m=JSON.parse(e.data);if(m.id!==id)return;ws.removeEventListener('message',listener);m.error?reject(m.error):resolve(m.result)};ws.addEventListener('message',listener);ws.send(JSON.stringify({id,method,params}))})}
async function evaluate(expression){const r=await call('Runtime.evaluate',{expression,returnByValue:true,awaitPromise:true});if(r.exceptionDetails)throw Error(JSON.stringify(r.exceptionDetails));return r.result.value}
async function shot(name){const s=await call('Page.captureScreenshot',{format:'png'});writeFileSync(`${out}/${name}-${width}.png`,Buffer.from(s.data,'base64'))}
const results=[];function check(name,value){results.push({name,value});if(!value)throw Error(name)}
function record(name,value){results.push({name,value})}
try{
 for(let i=0;i<40;i++){try{const tabs=await fetch(`http://127.0.0.1:${port}/json`).then(r=>r.json());ws=new WebSocket(tabs.find(t=>t.type==='page').webSocketDebuggerUrl);await new Promise(r=>ws.addEventListener('open',r,{once:true}));break}catch{await wait(200)}}
 await call('Page.enable');await call('Runtime.enable');await call('Page.addScriptToEvaluateOnNewDocument',{source:`window.__motionCalls=[];window.__motionTotal=0;const nativeAnimate=Element.prototype.animate;Element.prototype.animate=function(...args){window.__motionCalls.push(this.className||this.tagName);window.__motionTotal++;return nativeAnimate.apply(this,args)}`});
 await call('Emulation.setDeviceMetricsOverride',{width,height,deviceScaleFactor:1,mobile:width<600});
 await call('Page.navigate',{url:`${base}?motion_qa=${Date.now()}`});for(let i=0;i<30;i++){if(await evaluate(`document.documentElement.classList.contains('js')`))break;await wait(100)}await wait(180);
 check('Public motion JavaScript initialized',await evaluate(`document.documentElement.classList.contains('js')`));
 check('Hero starts with active motion',await evaluate(`document.getAnimations().length>0||[...document.querySelectorAll('.hero-copy-block>*')].some(e=>getComputedStyle(e).opacity!=='1'||getComputedStyle(e).transform!=='none')`));await wait(1300);await shot('hero');
 for(const [name,selector] of [['menu','.menu-teaser'],['precision','[data-precision]'],['seasonal','.seasonal-new'],['signature','[data-signatures]'],['bean','[data-bean-moment]'],['bites','.bites'],['moments','.moments'],['visit','.visit-final'],['testimonials','.testimonial']]){
  await evaluate(`window.__motionCalls=[];document.querySelector(${JSON.stringify(selector)})?.scrollIntoView({block:'center',behavior:'instant'})`);await wait(90);
  record(`${name} initiates visible motion`,await evaluate(`document.getAnimations().some(a=>a.playState==='running')||window.__motionCalls.length>0`));await wait(520);await shot(name);
 }
 check('Section reveal API ran',await evaluate(`window.__motionTotal>=6`));
 await evaluate(`document.querySelector('[data-bean-moment]')?.scrollIntoView({block:'center',behavior:'instant'})`);const beanCount=await evaluate(`document.querySelectorAll('[data-story-slide]').length`);if(beanCount>1){const before=await evaluate(`document.querySelector('[data-story-slide].is-active')?.src`);await wait(2200);check('Bean slideshow advances automatically',await evaluate(`document.querySelector('[data-story-slide].is-active')?.src!==${JSON.stringify(before)}`))}
 await evaluate(`document.querySelector('[data-signatures]')?.scrollIntoView({block:'center',behavior:'instant'})`);await wait(300);const sig=await evaluate(`[...document.querySelectorAll('[data-signature-slide]')].findIndex(e=>e.classList.contains('active'))`);await wait(5300);check('Signature advances automatically',await evaluate(`[...document.querySelectorAll('[data-signature-slide]')].findIndex(e=>e.classList.contains('active'))!==${sig}`));
 await evaluate(`document.querySelector('.testimonial')?.scrollIntoView({block:'center',behavior:'instant'});document.querySelector('.testimonial-track').scrollLeft=0`);await wait(300);const testimonialBefore=await evaluate(`document.querySelector('.testimonial-track').scrollLeft`);await wait(6200);check('Testimonials advance automatically',await evaluate(`document.querySelector('.testimonial-track').scrollLeft>${testimonialBefore}`));
 if(width<=780){await evaluate(`scrollTo(0,0);document.querySelector('[data-nav-toggle]').click()`);await wait(80);check('Mobile nav is animating',await evaluate(`getComputedStyle(document.querySelector('[data-nav]')).opacity!=='0'&&getComputedStyle(document.querySelector('[data-nav-backdrop]')).opacity!=='0'`));await wait(300);await shot('nav');await evaluate(`document.querySelector('[data-nav-toggle]').click()`);}
 await evaluate(`document.querySelector('[data-add-item]').click();document.querySelector(${JSON.stringify(width<=780?'.mobile-cart':'.nav-order')}).click()`);await wait(90);check('Cart drawer is animating',await evaluate(`document.querySelector('[data-cart]').classList.contains('open')&&getComputedStyle(document.querySelector('[data-cart]')).transitionDuration!=='0s'`));await wait(400);await shot('cart');
 check('No horizontal overflow',await evaluate(`document.documentElement.scrollWidth<=innerWidth`));
 writeFileSync(`${out}/results-${width}.json`,JSON.stringify(results,null,2));console.log(JSON.stringify(results,null,2));
}finally{ws?.close();chrome.kill()}
