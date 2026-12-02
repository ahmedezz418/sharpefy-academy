import { spawn, execSync } from 'node:child_process';
import fs from 'node:fs';
import path from 'node:path';
import http from 'node:http';

const chromePath = 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe';
const userDataDir = 'C:\\Users\\Work station\\.gemini\\antigravity\\brain\\9326c86d-5891-4375-9f66-7655711f289c\\scratch\\chrome-011';
const outDir = 'c:\\Users\\Work station\\Downloads\\work 2026\\sharpefy work\\afiidah-platform\\design\\screenshots\\011';

fs.mkdirSync(userDataDir, { recursive: true });
fs.mkdirSync(outDir, { recursive: true });

const debuggingPort = 9268;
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

function getOtp(who) {
    const out = execSync(`C:\\xampp\\php\\php.exe artisan tinker --execute="putenv('WHO=${who}'); require base_path('scripts/dev/otp.php');"`, {
        cwd: 'c:\\Users\\Work station\\Downloads\\work 2026\\sharpefy work\\afiidah-platform',
        encoding: 'utf8',
    });
    const match = out.match(/\b(\d{6})\b/);
    return match ? match[1] : '';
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

async function setLocale(locale) {
    await evalJs(`fetch('/locale', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
        },
        body: JSON.stringify({ locale: '${locale}' })
    })`);
    await sleep(400);
}

const auditLog = [];

async function captureScreen(slug, pathUrl, locale, widths = [1280, 768, 360]) {
    await send('Page.navigate', { url: `http://127.0.0.1:8092${pathUrl}` });
    await sleep(1200);

    // Verify raw keys and overflow
    const docInfo = await evalJs(`(() => {
        const text = document.body.innerText || '';
        const rawMatches = text.match(/\\b[a-z_]+\\.[a-z_.]+\\b/g) || [];
        const filtered = rawMatches.filter(m => !m.includes('@') && !m.endsWith('.test') && !m.endsWith('.com') && !m.endsWith('.svg') && !m.endsWith('.png') && !m.endsWith('.jpg') && !m.endsWith('.js') && !m.endsWith('.css'));
        return {
            title: document.title,
            pathname: location.pathname,
            rawKeys: filtered.slice(0, 5),
            rawKeyCount: filtered.length
        };
    })()`);

    for (const width of widths) {
        await send('Emulation.setDeviceMetricsOverride', {
            width,
            height: 900,
            deviceScaleFactor: 1,
            mobile: width < 768,
        });
        await sleep(400);

        const overflow = await evalJs(`(() => {
            const el = document.documentElement;
            return el.scrollWidth > el.clientWidth + 2;
        })()`);

        const filename = `${slug}-${locale}-${width}.png`;
        const shot = await send('Page.captureScreenshot', { format: 'png' });
        fs.writeFileSync(path.join(outDir, filename), Buffer.from(shot.data, 'base64'));

        auditLog.push({
            slug,
            locale,
            width,
            filename,
            overflowX: overflow,
            rawKeyCount: docInfo?.rawKeyCount || 0,
            rawKeys: docInfo?.rawKeys || [],
        });
    }
}

async function loginAs(email, loginPath = '/login', otpWho = null) {
    await send('Network.clearBrowserCookies');
    await sleep(200);
    await send('Emulation.setDeviceMetricsOverride', { width: 1280, height: 900, deviceScaleFactor: 1, mobile: false });
    await send('Page.navigate', { url: `http://127.0.0.1:8092${loginPath}` });
    await sleep(1200);
    await evalJs(`(() => {
        function setVal(sel, val) {
            const el = document.querySelector(sel);
            if (!el) return;
            const setter = Object.getOwnPropertyDescriptor(window.HTMLInputElement.prototype, 'value').set;
            setter.call(el, val);
            el.dispatchEvent(new Event('input', { bubbles: true }));
        }
        setVal('input[type="email"]', '${email}');
        setVal('input[type="password"]', 'p8ZNycQNfU927u');
        const form = document.querySelector('form');
        if (form) form.requestSubmit();
    })()`);
    await sleep(1800);
    const pathAfter = await evalJs('location.pathname');
    if (otpWho && pathAfter && pathAfter.includes('two-factor')) {
        const otp = getOtp(otpWho);
        await evalJs(`(() => {
            const el = document.querySelector('input[autocomplete="one-time-code"], input[type="text"]');
            if (!el) return;
            const setter = Object.getOwnPropertyDescriptor(window.HTMLInputElement.prototype, 'value').set;
            setter.call(el, '${otp}');
            el.dispatchEvent(new Event('input', { bubbles: true }));
            const form = document.querySelector('form');
            if (form) form.requestSubmit();
        })()`);
        await sleep(1800);
    }
}

console.log('--- 1. Capturing Public Screens ---');
for (const loc of ['ar', 'en']) {
    await captureScreen('public-home', `/${loc}`, loc);
    await captureScreen('instructor-finder', `/${loc}/teachers`, loc);
    await captureScreen('public-program', `/${loc}/programs/my-arabic-preschool-i-listen-and-communicate`, loc);
}

console.log('--- 2. Capturing Student Screens ---');
await loginAs('student@afiidah.test', '/login', null);
for (const loc of ['ar', 'en']) {
    await setLocale(loc);
    await captureScreen('learning', '/learning', loc);
    await captureScreen('programs', '/programs', loc);
}

console.log('--- 3. Capturing Admin Inertia Screens ---');
await loginAs('super@afiidah.test', '/admin/login', 'super');

const adminScreens = [
    { slug: 'admin-categories', url: '/admin/categories' },
    { slug: 'admin-home-sections', url: '/admin/home-sections' },
    { slug: 'admin-reports', url: '/admin/reports' },
    { slug: 'admin-settings', url: '/admin/settings' },
    { slug: 'admin-roles', url: '/admin/roles' },
    { slug: 'admin-notification-templates', url: '/admin/notification-templates' },
    { slug: 'admin-pages', url: '/admin/pages' },
    { slug: 'admin-audit', url: '/admin/audit' },
    { slug: 'admin-reviews', url: '/admin/reviews' },
    { slug: 'admin-instructor-profiles', url: '/admin/instructor-profiles' },
    { slug: 'admin-users-import', url: '/admin/users/import' },
];

for (const loc of ['ar', 'en']) {
    await setLocale(loc);
    for (const screen of adminScreens) {
        console.log(`Capturing ${screen.slug} in ${loc}...`);
        await captureScreen(screen.slug, screen.url, loc);
    }
}

fs.writeFileSync(path.join(outDir, 'audit-summary.json'), JSON.stringify({ auditLog, consoleErrors }, null, 2));

console.log('All screenshots captured and saved to design/screenshots/011/');
console.log(`Total captured: ${auditLog.length}`);
console.log(`Console errors: ${consoleErrors.length}`);

ws.close();
chrome.kill();
process.exit(0);

