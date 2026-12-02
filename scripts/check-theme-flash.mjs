/** Local-only 014 acceptance runner. Never installs, builds, seeds or deploys.
 * Requires existing Playwright/Chromium and private storage state for a local approved demo student.
 * Dashboard ?lang= changes that demo account's language preference; restore it after the audit.
 */
import { mkdir, writeFile } from 'node:fs/promises';
import { fileURLToPath } from 'node:url';

async function main() {
    if (process.argv.includes('--help')) {
        console.log('node scripts/check-theme-flash.mjs --student-state=storage/app/private/014-student.json [--screenshots]\nLocal http://127.0.0.1:8091 only. Existing Playwright (or PLAYWRIGHT_MODULE) and Chromium required. Visits home/programs/one actual program/categories/instructors/login/student/offline in ar/en/fr at 360/768/1280 with saved light and system dark. JSON: storage/app/private/014-theme-audit.json. Screenshots: design/screenshots/014/. Demo student locale is changed during the audit; restore afterwards.');
        return;
    }
    const state = process.argv.find(value => value.startsWith('--student-state='))?.split('=').slice(1).join('=');
    if (!state) throw Error('Supply --student-state for an existing local demo student; no account is created by this runner.');
    const base = new URL('http://127.0.0.1:8091');
    const { chromium } = await import(process.env.PLAYWRIGHT_MODULE || 'playwright');
    const browser = await chromium.launch({headless: true});
    const results = [];
    let error;
    const destination = new URL('../storage/app/private/014-theme-audit.json', import.meta.url);
    const shots = new URL('../design/screenshots/014/', import.meta.url);
    try {
        if (process.argv.includes('--screenshots')) await mkdir(shots, {recursive: true});
        for (const locale of ['ar', 'en', 'fr']) {
            for (const width of [360, 768, 1280]) {
                for (const authenticated of [false, true]) {
                    const context = await browser.newContext({viewport: {width, height: 900}, colorScheme: 'dark', ...(authenticated ? {storageState: state} : {})});
                    try {
                        await context.route('**/*', route => new URL(route.request().url()).origin === base.origin ? route.continue() : route.abort());
                        await context.addInitScript(() => {
                            localStorage.setItem('afiidah-theme', 'light');
                            window.__themeProof = {};
                            const sample = () => ({theme: document.documentElement.dataset.theme, background: getComputedStyle(document.documentElement).backgroundColor, colorScheme: getComputedStyle(document.documentElement).colorScheme});
                            // Register before the HTML is parsed; this also catches a bootstrap applied too late.
                            requestAnimationFrame(() => { window.__themeProof.firstFrame = sample(); });
                            document.addEventListener('DOMContentLoaded', () => { window.__themeProof.domContentLoaded = sample(); }, {once: true});
                        });
                        const page = await context.newPage();
                        const paths = authenticated ? [['student', `/student?lang=${locale}`]] : [
                            ['home', `/${locale}`], ['programs', `/${locale}/programs`],
                            ['program', null], ['categories', `/${locale}/categories`],
                            ['instructors', `/${locale}/instructors`], ['login', `/login?lang=${locale}`], ['offline', `/${locale}/offline`],
                        ];
                        for (const [name, fixedPath] of paths) {
                            let path = fixedPath;
                            if (!path) {
                                path = await page.locator(`a[href*="/${locale}/programs/"]`).first().getAttribute('href');
                                if (!path) throw Error(`No actual public program available for ${locale}; supply approved local catalogue data before auditing.`);
                            }
                            const url = new URL(path, base);
                            if (url.origin !== base.origin) throw Error('Non-local program URL refused.');
                            const response = await page.goto(url.href, {waitUntil: 'networkidle'});
                            if (!response?.ok()) throw Error(`${name}/${locale}/${width}: HTTP ${response?.status()}`);
                            await page.waitForFunction(() => window.__themeProof?.firstFrame && window.__themeProof?.domContentLoaded);
                            const result = await page.evaluate(() => ({
                                ...window.__themeProof, locale: document.documentElement.lang,
                                mountedBackground: getComputedStyle(document.documentElement).backgroundColor,
                                themeColor: document.querySelector('meta[name="theme-color"]')?.content,
                                overflow: document.documentElement.scrollWidth > innerWidth + 1,
                                hasToggle: !!document.querySelector('[data-af-slider-toggle]'),
                                // Auth redirects must never masquerade as a student dashboard pass.
                                sliders: [...document.querySelectorAll('[data-af-slider-track]')].map(track => {
                                    const frame = track.closest('.af-slider-frame');
                                    const bounds = track.getBoundingClientRect();
                                    return {width: bounds.width, arrows: [...(frame?.querySelectorAll('.af-slider-nav-btn') || [])].map(button => {
                                        const rect = button.getBoundingClientRect();
                                        return {kind: button.hasAttribute('data-af-slider-prev') ? 'previous' : 'next', x: rect.x, width: rect.width, height: rect.height, centerY: rect.y + rect.height / 2, trackCenterY: bounds.y + bounds.height / 2, disabled: button.disabled};
                                    })};
                                }),
                            }));
                            const issues = [];
                            for (const event of ['firstFrame', 'domContentLoaded']) {
                                if (result[event].theme !== 'light' || result[event].background !== 'rgb(245, 243, 238)' || result[event].colorScheme !== 'light') issues.push(`${event}: light not ready`);
                            }
                            if (result.mountedBackground !== 'rgb(245, 243, 238)' || result.themeColor !== 'rgb(245, 243, 238)') issues.push('light/chrome changed after mount');
                            if (result.locale !== locale) issues.push('wrong locale');
                            if (result.overflow) issues.push('document overflow');
                            if (result.hasToggle) issues.push('retired slider toggle');
                            if (authenticated && new URL(page.url()).pathname !== '/student') issues.push('student redirected');
                            if (authenticated && !await page.locator('.af-shell, .v-application').count()) issues.push('student runtime not mounted');
                            for (const slider of result.sliders) {
                                if (slider.arrows.length !== 2) issues.push('slider missing side arrows');
                                for (const arrow of slider.arrows) if (arrow.width < 44 || arrow.height < 44 || Math.abs(arrow.centerY - arrow.trackCenterY) > 16 || arrow.x < -1 || arrow.x + arrow.width > width + 1) issues.push('arrow geometry');
                                const prev = slider.arrows.find(arrow => arrow.kind === 'previous'), next = slider.arrows.find(arrow => arrow.kind === 'next');
                                if (prev && next && (locale === 'ar' ? prev.x < next.x : prev.x > next.x)) issues.push('arrow direction');
                            }
                            results.push({name, locale, width, ...result, issues});
                            if (process.argv.includes('--screenshots')) await page.screenshot({path: fileURLToPath(new URL(`${locale}-${width}-${name}-light.png`, shots)), fullPage: true});
                        }
                    } finally { await context.close(); }
                }
            }
        }
    } catch (failure) { error = failure.message; }
    finally {
        await browser.close();
        await mkdir(new URL('./', destination), {recursive: true});
        const issues = results.reduce((sum, item) => sum + item.issues.length, 0);
        await writeFile(destination, JSON.stringify({generatedAt: new Date().toISOString(), complete: !error && results.length === 72 && !issues, pagesCompleted: results.length, pagesExpected: 72, error, issues, results}, null, 2) + '\n');
        console.log(`014 theme: ${results.length}/72 pages, ${issues} issues${error ? '; '+error : ''}. storage/app/private/014-theme-audit.json`);
        if (error || results.length !== 72 || issues) process.exitCode = 1;
    }
}
main().catch(error => { console.error(error.message); process.exitCode = 1; });
