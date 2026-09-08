import { spawn } from 'node:child_process';
import { mkdirSync, writeFileSync } from 'node:fs';
import { resolve } from 'node:path';

const output = resolve('.visual-qa-mobile-hero');
mkdirSync(output, { recursive: true });
const chrome = spawn('C:/Program Files/Google/Chrome/Application/chrome.exe', [
    '--headless=new', '--disable-gpu', '--no-sandbox', '--disable-crash-reporter',
    '--remote-debugging-port=9360', `--user-data-dir=${output}/chrome-profile`, 'about:blank',
], { windowsHide: true });
const wait = ms => new Promise(resolveWait => setTimeout(resolveWait, ms));
let socket;
let sequence = 0;
const call = (method, params = {}) => new Promise((resolveCall, reject) => {
    const id = ++sequence;
    const listener = event => {
        const message = JSON.parse(event.data);
        if (message.id !== id) return;
        socket.removeEventListener('message', listener);
        message.error ? reject(message.error) : resolveCall(message.result);
    };
    socket.addEventListener('message', listener);
    socket.send(JSON.stringify({ id, method, params }));
});
const evaluate = async expression => (await call('Runtime.evaluate', {
    expression, returnByValue: true, awaitPromise: true,
})).result.value;

const results = [];
try {
    for (let attempt = 0; attempt < 40; attempt++) {
        try {
            const tabs = await fetch('http://127.0.0.1:9360/json').then(response => response.json());
            socket = new WebSocket(tabs.find(tab => tab.type === 'page').webSocketDebuggerUrl);
            await new Promise(opened => socket.addEventListener('open', opened, { once: true }));
            break;
        } catch { await wait(200); }
    }
    await call('Page.enable');
    await call('Runtime.enable');
    for (const [width, height] of [[360, 800], [390, 844], [430, 932]]) {
        await call('Emulation.setDeviceMetricsOverride', { width, height, deviceScaleFactor: 1, mobile: true });
        await call('Page.navigate', { url: 'http://127.0.0.1:8019/' });
        await wait(1500);
        const layout = await evaluate(`(() => {
            const header=document.querySelector('.site-header').getBoundingClientRect();
            const hero=document.querySelector('.home-hero').getBoundingClientRect();
            const eyebrow=document.querySelector('.hero-kicker').getBoundingClientRect();
            const heading=document.querySelector('.hero-copy-block h1').getBoundingClientRect();
            const buttons=document.querySelector('.hero-buttons').getBoundingClientRect();
            const image=document.querySelector('.hero-photo img');
            return {headerBottom:header.bottom,heroHeight:hero.height,eyebrowTop:eyebrow.top,
                headingRight:heading.right,buttonsBottom:buttons.bottom,viewportWidth:innerWidth,
                scrollWidth:document.documentElement.scrollWidth,imageLoaded:image.complete&&image.naturalWidth>0};
        })()`);
        const checks = {
            noNavbarOverlap: layout.eyebrowTop >= layout.headerBottom + 36,
            textAppearsEarly: layout.eyebrowTop <= 155,
            headingNotClipped: layout.headingRight <= layout.viewportWidth,
            buttonsVisibleInHero: layout.buttonsBottom <= layout.heroHeight,
            noHorizontalOverflow: layout.scrollWidth <= layout.viewportWidth,
            backgroundLoaded: layout.imageLoaded,
        };
        const screenshot = await call('Page.captureScreenshot', { format: 'png' });
        writeFileSync(`${output}/hero-${width}x${height}.png`, Buffer.from(screenshot.data, 'base64'));
        results.push({ viewport: `${width}x${height}`, layout, checks });
        if (!Object.values(checks).every(Boolean)) throw new Error(`Hero check failed at ${width}x${height}`);
    }
    writeFileSync(`${output}/results.json`, JSON.stringify(results, null, 2));
    console.log(JSON.stringify(results, null, 2));
} finally {
    socket?.close();
    chrome.kill();
}
