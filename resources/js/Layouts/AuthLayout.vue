<script setup>
import { computed } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import Logo from '../Components/Brand/Logo.vue';

const props = defineProps({
    title: { type: String, default: '' },
    intro: { type: String, default: '' },
    /** 'learner' | 'teacher' | 'admin' */
    mood: { type: String, default: 'learner' },
    showPortalSwitch: { type: Boolean, default: false },
});

const page = usePage();
const { t, te } = useI18n();
const locales = [
    { code: 'ar', label: 'العربية' },
    { code: 'en', label: 'English' },
    { code: 'fr', label: 'Français' },
];

const flash = computed(() => {
    const s = page.props.flash?.status;
    return s ? (te(`flash.${s}`) ? t(`flash.${s}`) : s) : null;
});

const moodConfig = computed(() => (
    props.mood === 'teacher'
        ? { badge: t('auth_ui.teacher_badge'), headline: t('auth_ui.teacher_headline'), quote: t('auth_ui.teacher_quote') }
        : props.mood === 'admin'
        ? { badge: t('auth_ui.admin_badge'), headline: t('auth_ui.admin_headline'), quote: t('auth_ui.admin_quote') }
        : { badge: t('auth_ui.learner_badge'), headline: t('auth_ui.learner_headline'), quote: t('auth_ui.learner_quote') }
));

const portals = [
    { key: 'learner', href: '/login', labelKey: 'auth_ui.portal_learner' },
    { key: 'teacher', href: '/teacher/login', labelKey: 'auth_ui.portal_teacher' },
    { key: 'admin', href: '/admin/login', labelKey: 'auth_ui.portal_admin' },
];

function setLocale(code) {
    router.post('/locale', { locale: code }, { onSuccess: () => window.location.reload() });
}
</script>

<template>
    <div class="af-auth-root">
        <main class="af-auth" :class="`af-auth--${mood}`">
            <div class="af-auth__pattern" aria-hidden="true" />
            <div class="af-auth__glow af-auth__glow--1" aria-hidden="true" />
            <div class="af-auth__glow af-auth__glow--2" aria-hidden="true" />

            <!-- Top utility bar: Back to public home + Native Language Select -->
            <header class="af-auth__topbar">
                <a :href="`/${page.props.locale || 'ar'}`" class="af-auth__home-link">
                    <Logo variant="gold" :size="28" />
                    <span>{{ t('app.name') }}</span>
                </a>

                <div class="af-auth__top-controls">
                    <label class="auth-language">
                        <span class="auth-language__label">{{ t('common.language') }}</span>
                        <select :value="page.props.locale" @change="setLocale($event.target.value)">
                            <option v-for="l in locales" :key="l.code" :value="l.code">{{ l.label }}</option>
                        </select>
                    </label>
                </div>
            </header>

            <!-- Split Grid: Role Mood Showcase + Liquid Glass Form Card -->
            <div class="af-auth__shell">
                <aside class="af-auth__showcase" aria-hidden="false">
                    <div class="af-auth__showcase-inner">
                        <div class="af-auth__verse-pill">
                            <span class="af-auth__verse-dot" aria-hidden="true" />
                            <span class="af-auth__verse-text">{{ t('auth_ui.sacred_verse') }}</span>
                        </div>

                        <div class="af-auth__role-badge">{{ moodConfig.badge }}</div>
                        <h2 class="af-auth__showcase-title">{{ moodConfig.headline }}</h2>
                        <p class="af-auth__showcase-quote">{{ moodConfig.quote }}</p>

                        <!-- Role-Specific Bespoke Geometric SVG Art -->
                        <div class="af-auth__art" aria-hidden="true">
                            <svg viewBox="0 0 360 160" class="af-auth__art-svg" fill="none">
                                <defs>
                                    <linearGradient id="af-auth-gold" x1="0" y1="0" x2="1" y2="1">
                                        <stop offset="0%" stop-color="#6C63FF" />
                                        <stop offset="55%" stop-color="#FF6584" />
                                        <stop offset="100%" stop-color="#00F5D4" />
                                    </linearGradient>
                                </defs>
                                <g v-if="mood === 'learner'">
                                    <rect x="36" y="24" width="120" height="122" rx="18" stroke="url(#af-auth-gold)" stroke-opacity=".55" stroke-width="1.6" fill="#6C63FF" fill-opacity=".08" />
                                    <path d="M70 100l26 10 26-10V78l-26 10-26-10z" fill="#6C63FF" fill-opacity=".22" stroke="url(#af-auth-gold)" stroke-width="1.8" />
                                    <path d="M96 88v22M78 124l18-14 18 14" stroke="url(#af-auth-gold)" stroke-width="1.8" stroke-linecap="round" />
                                    <path d="M205 36h120M205 84h120M205 132h120M205 36v96" stroke="url(#af-auth-gold)" stroke-opacity=".55" stroke-width="2" />
                                    <circle cx="205" cy="36" r="7" fill="#05001F" stroke="#00F5D4" stroke-width="2" />
                                    <circle cx="205" cy="84" r="7" fill="#05001F" stroke="#FF6584" stroke-width="2" />
                                    <circle cx="205" cy="132" r="9" fill="url(#af-auth-gold)" />
                                    <rect x="224" y="28" width="96" height="15" rx="7" fill="#6C63FF" fill-opacity=".24" />
                                    <rect x="224" y="76" width="82" height="15" rx="7" fill="#FF6584" fill-opacity=".22" />
                                    <rect x="224" y="124" width="104" height="15" rx="7" fill="#00F5D4" fill-opacity=".22" />
                                </g>
                                <g v-else-if="mood === 'teacher'">
                                    <rect x="34" y="26" width="124" height="114" rx="16" fill="#6C63FF" fill-opacity=".10" stroke="url(#af-auth-gold)" stroke-width="1.6" />
                                    <path d="M54 54h84M54 74h72M54 94h60" stroke="#B3AEFF" stroke-width="2" stroke-linecap="round" />
                                    <circle cx="126" cy="114" r="10" fill="url(#af-auth-gold)" />
                                    <path d="M196 72v24M212 52v64M228 36v96M244 60v48M260 42v84M276 28v112M292 54v60M308 68v32M324 76v16" stroke="url(#af-auth-gold)" stroke-width="3" stroke-linecap="round" />
                                </g>
                                <g v-else>
                                    <rect x="52" y="37" width="90" height="90" rx="14" stroke="url(#af-auth-gold)" stroke-opacity=".55" stroke-width="1.6" />
                                    <rect x="52" y="37" width="90" height="90" rx="14" transform="rotate(45 97 82)" stroke="url(#af-auth-gold)" stroke-opacity=".55" stroke-width="1.6" />
                                    <path d="M97 48l28 11v25c0 20-13 34-28 41-15-7-28-21-28-41V59z" fill="#6C63FF" fill-opacity=".18" stroke="url(#af-auth-gold)" stroke-width="2" />
                                    <path d="M88 84l6 6 14-15" stroke="#00F5D4" stroke-width="2.6" stroke-linecap="round" />
                                    <rect x="190" y="38" width="136" height="22" rx="7" fill="#6C63FF" fill-opacity=".18" stroke="#8B84FF" stroke-opacity=".38" />
                                    <rect x="190" y="72" width="112" height="22" rx="7" fill="#FF6584" fill-opacity=".16" stroke="#FF6584" stroke-opacity=".38" />
                                    <rect x="190" y="106" width="144" height="22" rx="7" fill="#00F5D4" fill-opacity=".16" stroke="#00F5D4" stroke-opacity=".42" />
                                </g>
                            </svg>
                        </div>

                        <!-- Three Pillars Row -->
                        <div class="af-auth__pillars">
                            <div class="af-auth__pillar">
                                <span class="af-auth__pillar-dot" />
                                <span>{{ t('auth_ui.learner_pillar_1') }}</span>
                            </div>
                            <div class="af-auth__pillar">
                                <span class="af-auth__pillar-dot" />
                                <span>{{ t('auth_ui.learner_pillar_2') }}</span>
                            </div>
                            <div class="af-auth__pillar">
                                <span class="af-auth__pillar-dot" />
                                <span>{{ t('auth_ui.learner_pillar_3') }}</span>
                            </div>
                        </div>
                    </div>
                </aside>

                <!-- Form Column -->
                <div class="af-auth__form-col">
                    <div class="af-auth__brand-head">
                        <Logo variant="gold" :size="52" animated />
                        <span class="af-auth__brand-name">{{ t('app.name') }}</span>
                    </div>

                    <!-- Role Portal Switcher Tabs when on Login -->
                    <nav v-if="showPortalSwitch" class="af-auth__portal-tabs" :aria-label="t('auth_ui.switch_portal')">
                        <Link
                            v-for="p in portals"
                            :key="p.key"
                            :href="p.href"
                            class="af-auth__portal-tab"
                            :class="{ 'is-active': mood === p.key }"
                            :aria-current="mood === p.key ? 'page' : undefined"
                        >
                            {{ t(p.labelKey) }}
                        </Link>
                    </nav>

                    <section class="af-auth__card">
                        <div class="af-auth__card-head">
                            <h1 class="af-auth__title">{{ title }}</h1>
                            <p v-if="intro" class="af-auth__intro">{{ intro }}</p>
                        </div>

                        <p v-if="flash" class="af-auth__flash" role="status">{{ flash }}</p>

                        <slot />
                    </section>

                    <div v-if="$slots.footer" class="auth-foot af-auth__foot">
                        <slot name="footer" />
                    </div>
                </div>
            </div>
        </main>
    </div>
</template>

<style scoped>
.af-auth {
    position: relative;
    min-block-size: 100dvh;
    background: linear-gradient(155deg, #05001F 0%, #0C0633 50%, #191054 100%);
    color: var(--af-text);
    overflow-x: clip;
    isolation: isolate;
}

.af-auth--teacher {
    background: radial-gradient(90% 80% at 15% 10%, rgba(108, 99, 255, 0.28) 0%, transparent 65%),
                linear-gradient(155deg, #05001F 0%, #0E0738 52%, #1D125E 100%);
}

.af-auth--admin {
    background: radial-gradient(90% 80% at 80% 0%, rgba(255, 101, 132, 0.20) 0%, transparent 65%),
                linear-gradient(160deg, #04001A 0%, #0C0633 55%, #190F52 100%);
}

.af-auth__pattern {
    position: absolute;
    inset: 0;
    background-image: var(--pattern-kufic);
    background-size: 64px 64px;
    opacity: 0.9;
    pointer-events: none;
    z-index: -1;
}

.af-auth__glow {
    position: absolute;
    inline-size: 440px;
    block-size: 440px;
    border-radius: 50%;
    filter: blur(110px);
    pointer-events: none;
    z-index: -1;
}

.af-auth__glow--1 {
    inset-block-start: -120px;
    inset-inline-start: -80px;
    background: rgba(108, 99, 255, 0.30);
}

.af-auth__glow--2 {
    inset-block-end: -140px;
    inset-inline-end: -100px;
    background: rgba(255, 101, 132, 0.24);
}

.af-auth__topbar {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    max-inline-size: 1240px;
    margin-inline: auto;
    padding: 16px 20px;
}

.af-auth__home-link {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    min-block-size: 44px;
    padding: 6px 14px;
    border-radius: var(--r-pill, 9999px);
    background: rgba(255, 255, 255, 0.05);
    border: 1px solid rgba(242, 189, 104, 0.24);
    color: var(--af-text);
    font-family: var(--font-display);
    font-size: 0.95rem;
    font-weight: 800;
    text-decoration: none;
}

.auth-language {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    font-size: 0.85rem;
    font-weight: 700;
    color: var(--af-text-muted);
}

.auth-language select {
    font: inherit;
    font-size: 16px;
    font-weight: 700;
    min-block-size: 44px;
    padding: 8px 14px;
    color: var(--af-text);
    background: rgba(7, 23, 32, 0.85);
    border: 1px solid rgba(242, 189, 104, 0.35);
    border-radius: 12px;
    cursor: pointer;
}

.auth-language select option {
    background: #040F15;
    color: var(--af-text);
}

.af-auth__shell {
    display: grid;
    grid-template-columns: minmax(0, 1fr);
    gap: 28px;
    align-items: center;
    max-inline-size: 1180px;
    margin-inline: auto;
    padding: 12px 20px 48px;
}

@media (min-width: 960px) {
    .af-auth__shell {
        grid-template-columns: 1.08fr 0.92fr;
        gap: 48px;
        padding-block: 24px 64px;
    }
}

.af-auth__showcase {
    padding: 28px;
    border-radius: var(--r-xl, 24px);
    background: radial-gradient(120% 100% at 0% 0%, rgba(229, 164, 68, 0.14) 0%, transparent 60%), rgba(8, 26, 36, 0.62);
    border: 1px solid rgba(242, 189, 104, 0.24);
    box-shadow: var(--shadow-card);
    backdrop-filter: blur(20px);
}

.af-auth__verse-pill {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 6px 14px;
    border-radius: var(--r-pill);
    background: rgba(242, 189, 104, 0.1);
    border: 1px solid rgba(242, 189, 104, 0.32);
    margin-block-end: 16px;
}

.af-auth__verse-dot, .af-auth__pillar-dot {
    inline-size: 7px;
    block-size: 7px;
    border-radius: 50%;
    background: var(--amber-400);
}

.af-auth__verse-text {
    font-family: var(--font-quran);
    font-size: 0.95rem;
    font-weight: 700;
    color: var(--af-amber-300);
}

.af-auth__role-badge {
    font: 800 0.78rem var(--font-display);
    letter-spacing: 0.05em;
    text-transform: uppercase;
    color: var(--af-amber-400);
    margin-block-end: 8px;
}

.af-auth__showcase-title {
    margin: 0 0 12px;
    font: 800 clamp(1.45rem, 2.5vw, 2.15rem)/1.45 var(--font-display);
    background: var(--grad-gold-text);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
}

.af-auth__showcase-quote {
    margin: 0 0 20px;
    font-size: 0.96rem;
    line-height: 1.75;
    color: #D0DCE2;
}

.af-auth__art {
    margin-block-end: 18px;
    padding: 12px;
    border-radius: var(--r-lg, 20px);
    background: var(--af-light-control-bg, rgba(2, 9, 13, 0.42));
    border: 1px solid rgba(242, 189, 104, 0.16);
}

.af-auth__art-svg {
    display: block;
    inline-size: 100%;
    max-block-size: 150px;
}

.af-auth__pillars {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
}

.af-auth__pillar {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 7px 14px;
    border-radius: var(--r-pill);
    background: rgba(255, 255, 255, 0.05);
    border: 1px solid rgba(255, 255, 255, 0.1);
    font-size: 0.8rem;
    font-weight: 700;
}

.af-auth__form-col {
    inline-size: 100%;
    max-inline-size: 480px;
    margin-inline: auto;
    min-inline-size: 0;
}

.af-auth__brand-head {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 8px;
    margin-block-end: 18px;
    text-align: center;
}

.af-auth__brand-name {
    font: 800 1.35rem var(--font-display);
    color: var(--af-text);
}

.af-auth__portal-tabs {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 6px;
    padding: 5px;
    margin-block-end: 16px;
    border-radius: var(--r-lg, 20px);
    background: rgba(12, 6, 51, 0.80);
    border: 1px solid rgba(139, 132, 255, 0.26);
}

.af-auth__portal-tab {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-block-size: 44px;
    padding: 6px 8px;
    border-radius: 14px;
    font: 700 0.78rem var(--font-display);
    text-align: center;
    color: var(--af-text-muted);
    text-decoration: none;
}

.af-auth__portal-tab.is-active {
    background: var(--grad-gold);
    color: #FFFFFF;
    font-weight: 800;
    box-shadow: var(--shadow-gold-btn);
}

.af-auth__card {
    padding: 28px 26px;
    border-radius: var(--r-xl, 24px);
    background: rgba(12, 6, 51, 0.84);
    border: 1px solid rgba(139, 132, 255, 0.30);
    box-shadow: var(--shadow-card-hover);
    backdrop-filter: blur(24px);
}

.af-auth__card-head {
    margin-block-end: 20px;
}

.af-auth__title {
    margin: 0 0 6px;
    font-family: var(--font-display);
    font-size: 1.45rem;
    font-weight: 800;
    line-height: 1.45;
    color: var(--af-text);
}

.af-auth__intro {
    margin: 0;
    font-size: 0.9rem;
    font-weight: 500;
    line-height: 1.65;
    color: var(--af-text-muted);
}

.af-auth__flash {
    margin: 0 0 16px;
    padding: 12px 14px;
    border-radius: var(--r-md, 16px);
    background: rgba(122, 217, 166, 0.14);
    border: 1px solid rgba(122, 217, 166, 0.38);
    color: #7AD9A6;
    font-size: 0.88rem;
    font-weight: 600;
}

.af-auth__foot {
    margin-block-start: 18px;
    text-align: center;
    font-size: 0.9rem;
    color: var(--af-text-muted);
}

@media (max-width: 600px) {
    .af-auth__topbar {
        padding: 12px 16px;
    }
    .af-auth__shell {
        padding: 8px 16px 36px;
    }
    .af-auth__showcase {
        padding: 20px 18px;
        order: 2;
    }
    .af-auth__form-col {
        order: 1;
    }
    .af-auth__card {
        padding: 22px 18px;
    }
    .auth-language__label {
        position: absolute;
        inline-size: 1px;
        block-size: 1px;
        overflow: hidden;
        clip: rect(0, 0, 0, 0);
    }
}
/* The auth shell must preserve the head's selected light palette after mounting. */
html[data-theme='light'] .af-auth { background: var(--af-bg); color: var(--af-text); }
html[data-theme='light'] .af-auth :is(.af-auth__card, .af-auth__showcase, .af-auth__portal-tabs, .af-auth__art, .auth-language select, .auth-language select option) {
    background: var(--af-surface); color: var(--af-text); border-color: var(--af-border);
}
html[data-theme='light'] .af-auth :is(.af-auth__home-link, .af-auth__brand-name, .af-auth__title) { color: var(--af-text); }
html[data-theme='light'] .af-auth :is(.auth-language__label, .af-auth__showcase-quote, .af-auth__intro, .af-auth__foot, .af-auth__portal-tab) { color: var(--af-text-muted); }
html[data-theme='light'] .af-auth :is(.af-auth__verse-text, .af-auth__role-badge) { color: var(--af-amber-300); }
html[data-theme='light'] .af-auth__showcase-title { background: none; color: var(--af-text); -webkit-text-fill-color: currentColor; }
html[data-theme='light'] .af-auth__portal-tab.is-active { color: #FFFFFF; }
html[data-theme='light'] .af-auth__flash { color: var(--af-success); }
</style>
