/** 015 local browser proof. Build outside sandbox first. No install, seed or external calls. */
import { mkdir, writeFile } from 'node:fs/promises';
import { fileURLToPath } from 'node:url';

if (process.argv.includes('--help')) {
    console.log('node scripts/check-door-of-light.mjs [--screenshots] [--base=http://127.0.0.1:8091]\nRequires existing Playwright/Chromium (or PLAYWRIGHT_MODULE). 36 layout + 6 fallback cases; no build/seed/external requests.');
    process.exit(0);
}

// Serialized by Playwright; all helpers stay in the browser function.
function auditHero() {
    const issues = [];
    const hero = document.querySelector('[data-door-hero]');
    if (!hero) return {issues: ['missing-hero']};
    const copy = hero.querySelector('.door-hero__copy'), art = hero.querySelector('.door-hero__art');
    const css = getComputedStyle(hero);
    if (css.backgroundColor !== 'rgb(2, 9, 13)') issues.push('hero-css-missing-or-wrong-dark-palette');
    if (document.documentElement.scrollWidth > innerWidth + 1) issues.push('document-horizontal-scroll');
    if (hero.querySelectorAll('h1').length !== 1 || !hero.querySelector('h1')?.textContent.trim()) issues.push('missing-text-heading');
    for (const element of [copy, ...copy.querySelectorAll('h1,p,a')]) {
        const rect = element.getBoundingClientRect();
        if (rect.width <= 0 || rect.left < -1 || rect.right > innerWidth + 1 || element.scrollWidth > element.clientWidth + 1) issues.push(`clipped-${element.tagName}`);
        if (element.matches('a') && (rect.width < 44 || rect.height < 44)) issues.push('small-tap-target');
    }
    const c = copy.getBoundingClientRect(), a = art.getBoundingClientRect();
    if (innerWidth < 768 && a.bottom > c.top + 1) issues.push('mobile-art-overlaps-copy');
    if (innerWidth >= 768 && ((document.dir === 'rtl' && c.left < a.left) || (document.dir !== 'rtl' && c.left > a.left))) issues.push('wrong-scene-direction');
    const luminance = color => {
        const hex = color.trim().match(/^#([\da-f]{6})$/i);
        const channels = hex ? hex[1].match(/../g).map(v => parseInt(v, 16)) : color.match(/[\d.]+/g)?.slice(0, 3).map(Number);
        if (channels?.length !== 3 || channels.some(v => !Number.isFinite(v) || v < 0 || v > 255)) throw new Error(`Unsupported contrast color: ${color}`);
        const rgb = channels.map(v => v / 255).map(v => v <= .04045 ? v / 12.92 : ((v + .055) / 1.055) ** 2.4);
        return rgb[0] * .2126 + rgb[1] * .7152 + rgb[2] * .0722;
    };
    const contrast = [];
    for (const element of [...copy.querySelectorAll('h1,p,a'), hero.querySelector('blockquote')]) {
        const style = getComputedStyle(element);
        const background = style.backgroundColor === 'rgba(0, 0, 0, 0)' ? css.backgroundColor : style.backgroundColor;
        // Primary uses the shared gold gradient; assess its darkest endpoint separately below.
        if (style.backgroundImage !== 'none') continue;
        const foreground = luminance(style.color), behind = luminance(background);
        const ratio = (Math.max(foreground, behind) + .05) / (Math.min(foreground, behind) + .05);
        contrast.push({element: element.tagName, ratio});
        if (ratio < 4.5) issues.push(`contrast-${element.tagName}`);
    }
    const ink = luminance(css.getPropertyValue('--petrol-950').trim());
    const gold = luminance(css.getPropertyValue('--amber-600').trim());
    if ((gold + .05) / (ink + .05) < 4.5) issues.push('primary-gradient-contrast');
    return {issues, contrast, direction: document.dir, heroBackground: css.backgroundColor, heading: hero.querySelector('h1').textContent, heroHeight: hero.getBoundingClientRect().height};
}

async function main() {
    const base = new URL(process.argv.find(a => a.startsWith('--base='))?.slice(7) || 'http://127.0.0.1:8091');
    if (base.protocol !== 'http:' || !['127.0.0.1', 'localhost'].includes(base.hostname) || base.port !== '8091' || base.pathname !== '/' || base.username || base.password || base.search || base.hash) throw new Error('Use only local port 8091.');
    const screenshots = process.argv.includes('--screenshots');
    const folder = new URL('../design/screenshots/015/', import.meta.url);
    if (screenshots) await mkdir(folder, {recursive: true});
    const {chromium} = await import(process.env.PLAYWRIGHT_MODULE || 'playwright');
    const browser = await chromium.launch({headless: true});
    const results = [];
    let pagesCompleted = 0;
    const capture = async (page, name) => {
        if (screenshots) await page.screenshot({path: fileURLToPath(new URL(`${name}.png`, folder)), fullPage: false});
    };
    try {
        for (const locale of ['ar', 'en', 'fr']) for (const width of [360, 390, 768, 1024, 1280, 1536]) for (const theme of ['dark', 'light']) {
            const context = await browser.newContext({viewport: {width, height: width < 768 ? 844 : 1000}, colorScheme: theme, reducedMotion: 'no-preference'});
            try {
                await context.addInitScript(value => localStorage.setItem('afiidah-theme', value), theme);
                const page = await context.newPage();
                await page.route('**/*', route => new URL(route.request().url()).origin === base.origin ? route.continue() : route.abort());
                const response = await page.goto(new URL(`/${locale}`, base).href, {waitUntil: 'networkidle'});
                if (!response?.ok()) throw new Error(`HTTP ${response?.status()}`);
                await page.evaluate(() => document.fonts.ready);
                await page.waitForFunction(() => document.querySelector('[data-door-hero]')?.dataset.doorReady === 'true');
                await page.waitForTimeout(2600);
                const result = {locale, width, theme, kind: 'layout', ...await page.evaluate(auditHero)};
                results.push(result);
                if (await page.evaluate(() => document.documentElement.dataset.theme) !== theme) result.issues.push('wrong-saved-theme');
                if (await page.locator('h1').textContent() === 'public.door_title') result.issues.push('untranslated-heading');
                await capture(page, `${locale}-${width}-${theme}-final`);
                // Deterministic snapshots of the shipped entrance keyframes, not guessed wall-clock timings.
                if (['ar', 'en'].includes(locale) && [360, 1280].includes(width)) {
                    await page.evaluate(() => {
                        const hero = document.querySelector('[data-door-hero]');
                        hero.setAttribute('data-entering', '');
                        hero.getAnimations({subtree: true}).forEach(animation => animation.pause());
                    });
                    for (const [name, time] of [['start', 0], ['mid', 1200], ['end', 2600]]) {
                        await page.evaluate(time => document.querySelector('[data-door-hero]').getAnimations({subtree: true}).forEach(animation => { animation.currentTime = time; }), time);
                        await capture(page, `${locale}-${width}-${theme}-entrance-${name}`);
                    }
                    await page.evaluate(() => {
                        const hero = document.querySelector('[data-door-hero]');
                        hero.removeAttribute('data-entering');
                        hero.getAnimations({subtree: true}).forEach(animation => animation.play());
                    });
                }
                // Offscreen must pause, then resume. Live reduced motion must reset parallax.
                await page.locator('#impact').scrollIntoViewIfNeeded();
                await page.evaluate(() => window.scrollTo(0, document.querySelector('[data-door-hero]').getBoundingClientRect().height + 300));
                await page.waitForTimeout(100);
                if (await page.locator('[data-door-hero]').getAttribute('data-running') !== null) result.issues.push('offscreen-still-running');
                await page.evaluate(() => window.scrollTo(0, 0));
                await page.emulateMedia({reducedMotion: 'reduce'});
                await page.waitForTimeout(100);
                if (await page.locator('[data-door-hero]').getAttribute('data-running') !== null || await page.locator('.door-hero__parallax').evaluate(el => getComputedStyle(el).transform) !== 'none') result.issues.push('live-reduced-motion-not-static');
                pagesCompleted++;
            } finally { await context.close(); }
        }
        for (const locale of ['ar', 'en', 'fr']) for (const kind of ['reduced', 'no-js']) {
            const context = await browser.newContext({viewport: {width: 360, height: 844}, reducedMotion: 'reduce', javaScriptEnabled: kind !== 'no-js'});
            try {
                const page = await context.newPage();
                await page.route('**/*', route => new URL(route.request().url()).origin === base.origin ? route.continue() : route.abort());
                const response = await page.goto(new URL(`/${locale}`, base).href, {waitUntil: 'networkidle'});
                if (!response?.ok()) throw new Error(`HTTP ${response?.status()}`);
                const result = {locale, width: 360, kind, ...await page.evaluate(auditHero)};
                results.push(result);
                if (await page.locator('[data-door-hero]').getAttribute('data-running') !== null) result.issues.push('fallback-is-animated');
                await capture(page, `${locale}-360-${kind}`);
                pagesCompleted++;
            } finally { await context.close(); }
        }
    } finally {
        await browser.close();
        const destination = new URL('../storage/app/private/', import.meta.url);
        await mkdir(destination, {recursive: true});
        await writeFile(new URL('015-hero-audit.json', destination), JSON.stringify({generatedAt: new Date().toISOString(), complete: pagesCompleted === 42, pagesCompleted, pagesExpected: 42, results}, null, 2) + '\n');
    }
    const issues = results.reduce((n, result) => n + result.issues.length, 0);
    console.log(`Door hero: ${pagesCompleted}/42 pages, ${issues} issues; storage/app/private/015-hero-audit.json`);
    if (issues || pagesCompleted !== 42) process.exitCode = 1;
}
main().catch(error => { console.error(error.message); process.exitCode = 1; });
