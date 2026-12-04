import '@fontsource-variable/cairo';
import '@fontsource-variable/plus-jakarta-sans';
import '../css/dashboard.css';

import { createApp, h } from 'vue';
import { createInertiaApp } from '@inertiajs/vue3';
import { createI18n } from 'vue-i18n';
import { makeVuetify } from './plugins/vuetify';

const LOCALES = ['ar', 'en', 'fr'];
const messageFiles = import.meta.glob('./locales/*.json');

// Only the active language is downloaded.
const lang = document.documentElement.lang;
const locale = LOCALES.includes(lang) ? lang : 'ar';
const messages = (await messageFiles[`./locales/${locale}.json`]()).default;

const vuetify = await makeVuetify(locale);

const pages = import.meta.glob('./Pages/**/*.vue');

createInertiaApp({
    title: (title) => (title ? `${title} | SHARPEFY Academy` : 'SHARPEFY Academy'),
    // One lazy chunk per page: a student never downloads admin code.
    resolve: (name) => pages[`./Pages/${name}.vue`](),
    setup({ el, App, props, plugin }) {
        const i18n = createI18n({ legacy: false, locale, fallbackLocale: 'ar', messages: { [locale]: messages } });

        createApp({ render: () => h(App, props) })
            .use(plugin)
            .use(i18n)
            .use(vuetify)
            .mount(el);
    },
    progress: { color: 'currentColor' },
});
