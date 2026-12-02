import { spawn } from 'node:child_process';
import fs from 'node:fs';
import path from 'node:path';
import http from 'node:http';

const chromePath = 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe';
const userDataDir = 'C:\\Users\\Work station\\.gemini\\antigravity\\brain\\9326c86d-5891-4375-9f66-7655711f289c\\scratch\\chrome-012';
const outDir = 'c:\\Users\\Work station\\Downloads\\work 2026\\sharpefy work\\afiidah-platform\\design\\screenshots\\012';

fs.mkdirSync(userDataDir, { recursive: true });
fs.mkdirSync(outDir, { recursive: true });

const debuggingPort = 9269;
const chrome = spawn(chromePath, [
    `--remote-debugging-port=${debuggingPort}`,
    `--user-data-dir=${userDataDir}`,
    '--headless=new',
    '--disable-gpu',
    '--no-first-run',
    '--no-default-browser-check',
    '--window-size=1280,900',
    'about:blank',
], { stdio: 'ignore' });

function sleep(ms) { return new Promise((r) => setTimeout(r, ms)); }

async function getWsUrl() {
    for (let i = 0; i < 30; i++) {
        try {
            const data = await new Promise((resolve, reject) => {
                http.get(`http://127.0.0.1:${debuggingPort}/json/list`, (res) => {
                    let body = '';
                    res.on('data', (c) => body += c);
                    res.on('end', () => resolve(JSON.parse(body)));
                }).on('error', reject);
            });
            const page = data.find((t) => t.type === 'page');
            if (page && page.webSocketDebuggerUrl) return page.webSocketDebuggerUrl;
        } catch {}
        await sleep(250);
    }
    throw new Error('Could not connect to Chrome');
}

const wsUrl = await getWsUrl();
const ws = new WebSocket(wsUrl);
await new Promise((resolve) => ws.addEventListener('open', resolve));

let msgId = 1;
const pending = new Map();
const consoleErrors = [];

ws.addEventListener('message', (ev) => {
    const msg = JSON.parse(ev.data);
    if (msg.id && pending.has(msg.id)) {
        const { resolve, reject } = pending.get(msg.id);
        pending.delete(msg.id);
        if (msg.error) reject(new Error(msg.error.message));
        else resolve(msg.result);
    }
    if (msg.method === 'Runtime.consoleAPICalled' && msg.params.type === 'error') {
        const text = msg.params.args.map((a) => a.value || a.description || '').join(' ');
        if (!text.includes('favicon.ico') && !text.includes('Failed to load resource: the server responded with a status of 404')) {
            consoleErrors.push(text);
        }
    }
});

function send(method, params = {}) {
    const id = msgId++;
    ws.send(JSON.stringify({ id, method, params }));
    return new Promise((resolve, reject) => pending.set(id, { resolve, reject }));
}

await send('Page.enable');
await send('Runtime.enable');
await send('Network.enable');

async function evalJs(expression) {
    const res = await send('Runtime.evaluate', { expression, returnByValue: true, awaitPromise: true });
    return res.result?.value;
}

const auditLog = [];

async function captureScreen(slug, pathUrl, locale, widths = [1280, 768, 360]) {
    await send('Page.navigate', { url: `http://127.0.0.1:8092${pathUrl}` });
    await sleep(1500);

    // Verify raw keys and overflow
    const docInfo = await evalJs(`(() => {
        const text = document.body.innerText || '';
        const rawMatches = text.match(/\\b[a-z_]+\\.[a-z_.]+\\b/g) || [];
        const filtered = rawMatches.filter(m => 
            !m.includes('@') && 
            !m.endsWith('.test') && 
            !m.endsWith('.com') && 
            !m.endsWith('.svg') && 
            !m.endsWith('.png') && 
            !m.endsWith('.jpg') && 
            !m.endsWith('.js') && 
            !m.endsWith('.css') &&
            !m.includes('schema.org')
        );
        return {
            title: document.title,
            pathname: location.pathname,
            rawKeys: filtered.slice(0, 5),
            rawKeyCount: filtered.length
        };
    })()`);

    for (const w of widths) {
        const h = w === 360 ? 740 : (w === 768 ? 1024 : 850);
        await send('Emulation.setDeviceMetricsOverride', {
            width: w,
            height: h,
            deviceScaleFactor: 1,
            mobile: w <= 768,
        });
        await sleep(400);

        const overflow = await evalJs(`(() => {
            const docWidth = document.documentElement.scrollWidth;
            const winWidth = window.innerWidth;
            return docWidth > winWidth + 1;
        })()`);

        const filename = `${slug}_${locale}_${w}px.png`;
        const filepath = path.join(outDir, filename);

        const capture = await send('Page.captureScreenshot', {
            format: 'png',
            captureBeyondViewport: false,
        });

        fs.writeFileSync(filepath, Buffer.from(capture.data, 'base64'));

        auditLog.push({
            slug,
            pathUrl,
            locale,
            width: w,
            filename,
            overflow,
            rawKeyCount: docInfo?.rawKeyCount || 0,
            rawKeys: docInfo?.rawKeys || [],
        });

        console.log(`[Captured] ${filename} - overflow: ${overflow ? 'FAIL' : 'OK'}, rawKeys: ${docInfo?.rawKeyCount || 0}`);
    }
}

const screens = [
    { slug: 'home', urlAr: '/ar', urlEn: '/en' },
    { slug: 'categories_index', urlAr: '/ar/categories', urlEn: '/en/categories' },
    { slug: 'category_detail', urlAr: '/ar/categories/arabic', urlEn: '/en/categories/arabic' },
    { slug: 'programs_catalog', urlAr: '/ar/programs', urlEn: '/en/programs' },
    { slug: 'program_detail', urlAr: '/ar/programs/ar02', urlEn: '/en/programs/ar02' },
    { slug: 'instructors', urlAr: '/ar/teachers', urlEn: '/en/teachers' },
];

for (const sc of screens) {
    await captureScreen(sc.slug, sc.urlAr, 'ar');
    await captureScreen(sc.slug, sc.urlEn, 'en');
}

fs.writeFileSync(
    path.join(outDir, 'audit_report.json'),
    JSON.stringify({ auditLog, consoleErrors }, null, 2),
    'utf8'
);

console.log(`\nAll screens captured! Console errors: ${consoleErrors.length}`);
chrome.kill();
process.exit(0);

