import fs from 'node:fs';
import path from 'node:path';
import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import vue from '@vitejs/plugin-vue';
import vuetify from 'vite-plugin-vuetify';
import tailwindcss from '@tailwindcss/vite';
import Icons from 'unplugin-icons/vite';
import { selectiveVuetify } from './scripts/vuetify-css.mjs';

function afiidahLocaleUsageGuard() {
    function flatten(obj, prefix = '') {
        return Object.entries(obj).flatMap(([k, v]) =>
            v && typeof v === 'object' ? flatten(v, `${prefix}${k}.`) : [[`${prefix}${k}`, v]],
        );
    }

    function walk(dir) {
        const res = [];
        for (const f of fs.readdirSync(dir, { withFileTypes: true })) {
            const p = path.join(dir, f.name);
            if (f.isDirectory()) res.push(...walk(p));
            else if (/\.(vue|js)$/.test(f.name) && !p.includes('locales')) res.push(p);
        }
        return res;
    }

    return {
        name: 'afiidah-locale-usage-guard',
        buildStart() {
            const locales = ['ar', 'en', 'fr'].map((lang) => ({
                lang,
                keys: new Map(
                    flatten(JSON.parse(fs.readFileSync(`resources/js/locales/${lang}.json`, 'utf8'))),
                ),
            }));

            const missing = [];
            const record = (key, file) => {
                if (!key || key.endsWith('_') || key.endsWith('.')) return;
                for (const { lang, keys } of locales) {
                    const val = keys.get(key);
                    if (typeof val !== 'string' || !val.trim()) {
                        missing.push(`${key} [${lang}] in ${file}`);
                    }
                }
            };

            for (const file of walk('resources/js')) {
                const src = fs.readFileSync(file, 'utf8');
                let m;
                const reDirect = /(?:\$?\b(?:t|te))\(\s*['"]([a-zA-Z0-9_]+(?:\.[a-zA-Z0-9_]+)+)['"]\s*(?:,|\))/g;
                while ((m = reDirect.exec(src)) !== null) record(m[1], file);

                const reTernary =
                    /(?:\$?\b(?:t|te))\([^)]*\?\s*['"]([a-zA-Z0-9_]+(?:\.[a-zA-Z0-9_]+)+)['"]\s*:\s*['"]([a-zA-Z0-9_]+(?:\.[a-zA-Z0-9_]+)+)['"]/g;
                while ((m = reTernary.exec(src)) !== null) {
                    record(m[1], file);
                    record(m[2], file);
                }

                const reKeyProp = /\b[a-zA-Z0-9_]*Key\s*:\s*['"]([a-zA-Z0-9_]+(?:\.[a-zA-Z0-9_]+)+)['"]/g;
                while ((m = reKeyProp.exec(src)) !== null) record(m[1], file);
            }

            if (missing.length > 0) {
                throw new Error(
                    `Missing Vue translation keys (${missing.length}):\n  ` + missing.slice(0, 25).join('\n  '),
                );
            }
        },
    };
}

// The dashboards are a Vue app (Vuetify). The public site is plain Blade + its own CSS
// and never loads this bundle.
export default defineConfig({
    plugins: [
        afiidahLocaleUsageGuard(),
        selectiveVuetify(),
        laravel({ input: ['resources/js/app.js', 'resources/css/public.css'], refresh: true }),
        tailwindcss(),
        vue(),
        vuetify({ autoImport: true }),
        Icons({
            compiler: 'vue3',
            defaultClass: 'af-iconify-svg',
        }),
    ],
    build: {
        target: 'es2022', // top-level await in app.js
        chunkSizeWarningLimit: 600,
        emptyOutDir: false,
    },
    server: { watch: { ignored: ['**/storage/framework/views/**'] } },
});
