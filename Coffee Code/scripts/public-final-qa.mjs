import { spawn, execFileSync } from 'node:child_process';
import { mkdirSync, writeFileSync } from 'node:fs';
import { resolve } from 'node:path';
const out=resolve('.visual-qa-public-final');mkdirSync(out,{recursive:true});
const chrome=spawn('C:/Program Files/Google/Chrome/Application/chrome.exe',['--headless=new','--disable-gpu','--no-sandbox','--disable-crash-reporter','--remote-debugging-port=9345',`--user-data-dir=${out}/chrome-profile`,'about:blank'],{windowsHide:true});
const wait=ms=>new Promise(r=>setTimeout(r,ms));let seq=0,ws;
async function call(method,params={}){const id=++seq;return new Promise((resolve,reject)=>{const listener=e=>{const m=JSON.parse(e.data);if(m.id!==id)return;ws.removeEventListener('message',listener);m.error?reject(m.error):resolve(m.result)};ws.addEventListener('message',listener);ws.send(JSON.stringify({id,method,params}))})}
async function evaluate(expression){const r=await call('Runtime.evaluate',{expression,returnByValue:true,awaitPromise:true});if(r.exceptionDetails)throw Error(JSON.stringify(r.exceptionDetails));return r.result.value}
const base=process.env.QA_URL||'http://127.0.0.1:8018/';
async function navigate(path=''){await call('Page.navigate',{url:base+path});await wait(1100)}
async function click(selector){const p=await evaluate(`(()=>{const e=document.querySelector(${JSON.stringify(selector)});if(!e)throw Error('Missing '+${JSON.stringify(selector)});e.scrollIntoView({block:'center',behavior:'instant'});const r=e.getBoundingClientRect();return {x:r.x+r.width/2,y:r.y+r.height/2}})()`);await wait(150);await call('Input.dispatchMouseEvent',{type:'mousePressed',button:'left',clickCount:1,...p});await call('Input.dispatchMouseEvent',{type:'mouseReleased',button:'left',clickCount:1,...p});await wait(350);}
async function shot(name){const s=await call('Page.captureScreenshot',{format:'png'});writeFileSync(out+'/'+name+'.png',Buffer.from(s.data,'base64'))}
const results=[];function check(name,value){results.push({name,value});if(!value)throw Error(name)}
try{
 for(let i=0;i<40;i++){try{const tabs=await fetch('http://127.0.0.1:9345/json').then(r=>r.json());ws=new WebSocket(tabs.find(t=>t.type==='page').webSocketDebuggerUrl);await new Promise(r=>ws.addEventListener('open',r,{once:true}));break}catch{await wait(200)}}
 await call('Page.enable');await call('Runtime.enable');
 await call('Emulation.setDeviceMetricsOverride',{width:1440,height:900,deviceScaleFactor:1,mobile:false});


 await call('Emulation.setDeviceMetricsOverride',{width:390,height:844,deviceScaleFactor:1,mobile:true});await navigate('gallery');
 check('Initial gallery limited to twelve',await evaluate(`document.querySelectorAll('.gallery-full figure').length===12`));await shot('gallery-390');await click('[data-gallery-more]');await wait(900);check('Load more appends next group',await evaluate(`document.querySelectorAll('.gallery-full figure').length>12`));await click('[data-lightbox-src]');const first=await evaluate(`document.querySelector('[data-lightbox] img').src`);
 await call('Input.dispatchTouchEvent',{type:'touchStart',touchPoints:[{x:290,y:400}]});await call('Input.dispatchTouchEvent',{type:'touchMove',touchPoints:[{x:100,y:402}]});await call('Input.dispatchTouchEvent',{type:'touchEnd',touchPoints:[]});await wait(400);check('Lightbox touch swipe changes image',await evaluate(`document.querySelector('[data-lightbox] img').src!==${JSON.stringify(first)}`));await shot('lightbox-swipe');
 await navigate();await shot('home-390');await evaluate(`document.querySelector('.bites').scrollIntoView({block:'center',behavior:'instant'})`);await wait(500);await shot('bites-390');await evaluate(`document.querySelector('.testimonial').scrollIntoView({block:'center',behavior:'instant'})`);await wait(500);await shot('reviews-390');
 console.log(JSON.stringify(results,null,2));
}finally{writeFileSync(out+'/results.json',JSON.stringify(results,null,2));ws?.close();chrome.kill()}
