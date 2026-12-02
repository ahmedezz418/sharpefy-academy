/** Local browser acceptance runner; does not build or install dependencies.
 * Driver: node scripts/check-public-header.mjs
 * Optional: PLAYWRIGHT_MODULE=file:///absolute/path/to/playwright/index.mjs
 * Evidence: storage/app/private/013-header-audit.json (no screenshots here).
 * Claude owns screenshots in design/screenshots/013 after frontend integration.
 */
import { mkdir, writeFile } from 'node:fs/promises';
import { fileURLToPath, pathToFileURL } from 'node:url';

// Self-contained so Playwright can serialize this into the page context.
export function auditHeader() {
    const issues = [];
    const header = document.querySelector('header');
    const menuButton = document.querySelector('#mobileMenuBtn, [data-public-menu-toggle]');
    const menuId = menuButton?.getAttribute('aria-controls');
    const menu = menuId ? document.getElementById(menuId) : null;
    const visible = (element) => {
        const rect = element.getBoundingClientRect();
        if (rect.width <= 0 || rect.height <= 0) return false;
        for (let node = element; node; node = node.parentElement) {
            const style = getComputedStyle(node);
            if (style.display === 'none' || style.visibility === 'hidden' || style.visibility === 'collapse' || Number(style.opacity) === 0 || node.hidden || node.inert) return false;
        }
        return true;
    };
    const label = (element) => element.id ? `#${element.id}` : `${element.tagName.toLowerCase()} ${(element.getAttribute('aria-label') || element.textContent || '').trim().replace(/\s+/g, ' ').slice(0, 70)}`;
    const add = (kind, element, detail = '') => issues.push({ kind, element: element ? label(element) : 'document', detail });
    if (!header) add('missing-header');
    // The open full-screen panel obscures the header; do not report overlap
    // between background header actions and the panel's visible controls.
    const roots = menu && visible(menu) ? [menu] : [header].filter(Boolean);
    const elements = [...new Set(roots.flatMap(root => [root, ...root.querySelectorAll('*')]))].filter(visible);
    for (const element of elements) {
        if (element.closest('svg')) continue;
        const rect = element.getBoundingClientRect();
        if (rect.left < -1 || rect.right > innerWidth + 1) add('outside-viewport', element);
        if (element.clientWidth > 0 && element.scrollWidth > element.clientWidth + 1) add('content-overflow', element, `${element.scrollWidth} > ${element.clientWidth}`);
        // Detect clipped text even when overflow:hidden makes scrollWidth look acceptable.
        const textRects = [];
        for (const node of element.childNodes) {
            if (node.nodeType !== Node.TEXT_NODE || !node.textContent.trim()) continue;
            const range = document.createRange();
            range.selectNodeContents(node);
            textRects.push(...[...range.getClientRects()].filter(item => item.width > 0 && item.height > 0));
        }
        // Inline text spans have no clientWidth; compare text against their first block container.
        let box = element;
        while (box.parentElement && getComputedStyle(box).display === 'inline') box = box.parentElement;
        const bounds = box.getBoundingClientRect();
        if (textRects.some(item => item.left < bounds.left - 1 || item.right > bounds.right + 1 || item.top < bounds.top - 1 || item.bottom > bounds.bottom + 1)) add('text-outside-box', element);
        if (element.matches('nav a, nav button, [data-public-tagline]')) {
            const walker = document.createTreeWalker(element, NodeFilter.SHOW_TEXT);
            const lines = [];
            while (walker.nextNode()) {
                const node = walker.currentNode;
                if (!node.textContent.trim() || node.parentElement.closest('svg')) continue;
                const range = document.createRange();
                range.selectNodeContents(node);
                lines.push(...[...range.getClientRects()].filter(item => item.width > 0 && item.height > 0));
            }
            if (lines.length && Math.max(...lines.map(item => item.top)) > Math.min(...lines.map(item => item.bottom)) + 1) add('wrapped-navigation-or-tagline', element);
        }
        if (element.matches('a, button, select, input') && !element.matches('input[type="hidden"]') && (rect.width < 43.99 || rect.height < 43.99)) add('small-tap-target', element, `${rect.width.toFixed(1)} × ${rect.height.toFixed(1)}`);
    }
    const controls = elements.filter(element => element.matches('a, button, select, input'));
    for (let first = 0; first < controls.length; first++) {
        for (let second = first + 1; second < controls.length; second++) {
            const a = controls[first], b = controls[second];
            if (a.contains(b) || b.contains(a)) continue;
            const ar = a.getBoundingClientRect(), br = b.getBoundingClientRect();
            if (Math.min(ar.right, br.right) - Math.max(ar.left, br.left) > 1 && Math.min(ar.bottom, br.bottom) - Math.max(ar.top, br.top) > 1) add('overlapping-controls', a, label(b));
        }
    }
    if (document.documentElement.scrollWidth > innerWidth + 1) add('page-horizontal-scroll', null, `${document.documentElement.scrollWidth} > ${innerWidth}`);
    return { locale: document.documentElement.lang, direction: document.documentElement.dir, width: innerWidth, menuVisible: !!menu && visible(menu), toggleVisible: !!menuButton && visible(menuButton), elementsChecked: elements.length, issues };
}

async function main() {
    if (process.argv.includes('--help')) {
        console.log('Local-only header audit: node scripts/check-public-header.mjs [http://127.0.0.1:8091] [--screenshots]\nRequires an available Playwright module and Chromium; never installs or builds. Saves private JSON and optional design/screenshots/013 images.');
        return;
    }
    const base = new URL(process.argv.slice(2).find(argument => !argument.startsWith('--')) || 'http://127.0.0.1:8091');
    const screenshots = process.argv.includes('--screenshots');
    const screenshotDirectory = new URL('../design/screenshots/013/', import.meta.url);
    if (screenshots) await mkdir(screenshotDirectory, { recursive: true });
    if (base.protocol !== 'http:' || !['127.0.0.1', 'localhost'].includes(base.hostname) || base.port !== '8091' || base.username || base.password || base.pathname !== '/' || base.search || base.hash) throw new Error('Only the local root at http://127.0.0.1:8091 (or localhost:8091) is allowed.');
    const { chromium } = await import(process.env.PLAYWRIGHT_MODULE || 'playwright');
    const browser = await chromium.launch({ headless: true });
    const results = [];
    let pagesCompleted = 0;
    try {
        for (const locale of ['ar', 'en', 'fr']) {
            for (const width of [360, 390, 768, 1024, 1280, 1536]) {
                for (const scheme of ['dark', 'light']) {
                    const context = await browser.newContext({ viewport: { width, height: 900 }, colorScheme: scheme });
                    try {
                        // Exercise the implemented theme preference, not merely the browser media query.
                        await context.addInitScript(theme => localStorage.setItem('afiidah-theme', theme), scheme);
                        const page = await context.newPage();
                        // No analytics, font CDN, provider or other external requests.
                        await page.route('**/*', route => new URL(route.request().url()).origin === base.origin ? route.continue() : route.abort());
                        const response = await page.goto(new URL(`/${locale}`, base).href, { waitUntil: 'networkidle' });
                        if (!response?.ok()) throw new Error(`${locale}/${width}: HTTP ${response?.status()}`);
                        await page.evaluate(async () => { await document.fonts.ready; });
                        const capture = async (state) => {
                            const result = await page.evaluate(auditHeader);
                            if (result.locale !== locale || result.direction !== (locale === 'ar' ? 'rtl' : 'ltr')) result.issues.push({ kind: 'wrong-language-direction' });
                            const background = await page.evaluate(() => getComputedStyle(document.body).backgroundColor);
                            if (await page.evaluate(() => document.documentElement.dataset.theme) !== scheme) result.issues.push({kind: 'theme-not-applied'});
                            results.push({ schemeEmulation: scheme, bodyBackground: background, state, ...result });
                            return result;
                        };
                        const closed = await capture('closed');
                        if (screenshots && [360, 768, 1280].includes(width)) await page.screenshot({path: fileURLToPath(new URL(`${locale}-${width}-${scheme}.png`, screenshotDirectory)), fullPage: true});
                        if (closed.toggleVisible) {
                            await page.locator('#mobileMenuBtn, [data-public-menu-toggle]').first().click();
                            await page.waitForFunction(() => {
                                const toggle = document.querySelector('#mobileMenuBtn, [data-public-menu-toggle]');
                                return toggle?.getAttribute('aria-expanded') === 'true';
                            }, null, { timeout: 3000 });
                            const opened = await capture('open');
                            if (!opened.menuVisible) opened.issues.push({ kind: 'menu-did-not-open' });
                            if (!await page.evaluate(() => document.getElementById('mobileDrawer')?.contains(document.activeElement))) opened.issues.push({kind: 'focus-outside-menu'});
                            await page.keyboard.press('Escape');
                            const escaped = await capture('escape');
                            if (escaped.menuVisible) escaped.issues.push({ kind: 'escape-did-not-close-menu' });
                            if (!await page.evaluate(() => document.activeElement?.id === 'mobileMenuBtn')) escaped.issues.push({kind: 'focus-not-restored'});
                        } else if (width < 1024) closed.issues.push({ kind: 'missing-mobile-toggle' });
                        pagesCompleted++;
                    } finally { await context.close(); }
                }
            }
        }
    } finally {
        await browser.close();
        const destination = new URL('../storage/app/private/', import.meta.url);
        await mkdir(destination, { recursive: true });
        await writeFile(new URL('013-header-audit.json', destination), JSON.stringify({ generatedAt: new Date().toISOString(), complete: pagesCompleted === 36, pagesCompleted, pagesExpected: 36, results }, null, 2) + '\n');
    }
    const failures = results.reduce((sum, result) => sum + result.issues.length, 0);
    console.log(`Header: ${results.length} states, ${failures} issues; storage/app/private/013-header-audit.json`);
    if (failures) process.exitCode = 1;
}

if (process.argv[1] && import.meta.url === pathToFileURL(process.argv[1]).href) {
    main().catch(error => { console.error(error.message); process.exitCode = 1; });
}
