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

                        <!-- Role-Specific Tech, Coding & Live Teaching SVG Art -->
                        <div class="af-auth__art" aria-hidden="true">
                            <svg viewBox="0 0 380 170" class="af-auth__art-svg" fill="none">
                                <defs>
                                    <linearGradient id="sp-auth-grad" x1="0" y1="0" x2="1" y2="1">
                                        <stop offset="0%" stop-color="#6C63FF" />
                                        <stop offset="52%" stop-color="#A855F7" />
                                        <stop offset="100%" stop-color="#FF6584" />
                                    </linearGradient>
                                    <linearGradient id="sp-auth-cyan" x1="0" y1="0" x2="1" y2="0">
                                        <stop offset="0%" stop-color="#00F5D4" />
                                        <stop offset="100%" stop-color="#6C63FF" />
                                    </linearGradient>
                                </defs>

                                <!-- Learner: Live Coding IDE + AI Lab & Skill Mastery -->
                                <g v-if="mood === 'learner'">
                                    <!-- Code Editor Window -->
                                    <rect x="14" y="14" width="212" height="142" rx="14" fill="#070326" stroke="url(#sp-auth-grad)" stroke-opacity=".55" stroke-width="1.5" />
                                    <path d="M14 40H226" stroke="#8B84FF" stroke-opacity=".22" stroke-width="1" />
                                    <circle cx="30" cy="27" r="3.5" fill="#FF6584" />
                                    <circle cx="42" cy="27" r="3.5" fill="#FFB547" />
                                    <circle cx="54" cy="27" r="3.5" fill="#00F5D4" />
                                    <rect x="74" y="22" width="72" height="10" rx="5" fill="#6C63FF" fill-opacity=".22" />
                                    <!-- Syntax Code Lines -->
                                    <rect x="28" y="52" width="34" height="7" rx="3.5" fill="#FF6584" fill-opacity=".85" />
                                    <rect x="68" y="52" width="66" height="7" rx="3.5" fill="#D8D5FF" fill-opacity=".75" />
                                    <rect x="140" y="52" width="44" height="7" rx="3.5" fill="#00F5D4" fill-opacity=".8" />

                                    <rect x="40" y="70" width="52" height="7" rx="3.5" fill="#8B84FF" fill-opacity=".8" />
                                    <rect x="98" y="70" width="84" height="7" rx="3.5" fill="#D8D5FF" fill-opacity=".45" />

                                    <rect x="40" y="88" width="44" height="7" rx="3.5" fill="#00F5D4" fill-opacity=".85" />
                                    <rect x="90" y="88" width="56" height="7" rx="3.5" fill="#FF6584" fill-opacity=".75" />
                                    <rect x="152" y="88" width="26" height="7" rx="3.5" fill="#8B84FF" fill-opacity=".6" />

                                    <rect x="28" y="106" width="86" height="7" rx="3.5" fill="#D8D5FF" fill-opacity=".4" />
                                    <rect class="sp-svg-blink" x="120" y="104" width="3" height="11" rx="1.5" fill="#00F5D4" />

                                    <!-- Terminal Passed Pill -->
                                    <rect x="28" y="126" width="128" height="18" rx="9" fill="#00F5D4" fill-opacity=".14" stroke="#00F5D4" stroke-opacity=".45" />
                                    <path d="M39 135l3.5 3.5 6.5-7" stroke="#00F5D4" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" />
                                    <rect x="56" y="132" width="84" height="6" rx="3" fill="#00F5D4" fill-opacity=".65" />

                                    <!-- Right Side: Live Cohort Skill Nodes -->
                                    <path d="M254 38V132" stroke="url(#sp-auth-grad)" stroke-opacity=".45" stroke-width="2" stroke-dasharray="4 4" />
                                    <circle cx="254" cy="38" r="10" fill="#0C0633" stroke="#00F5D4" stroke-width="2" />
                                    <path d="M250 38l3 3 5.5-5.5" stroke="#00F5D4" stroke-width="1.8" stroke-linecap="round" />
                                    <rect x="274" y="28" width="88" height="20" rx="8" fill="#6C63FF" fill-opacity=".18" stroke="#8B84FF" stroke-opacity=".35" />
                                    <rect x="284" y="35" width="54" height="6" rx="3" fill="#D8D5FF" fill-opacity=".8" />

                                    <circle cx="254" cy="85" r="10" fill="#0C0633" stroke="#FF6584" stroke-width="2" />
                                    <circle cx="254" cy="85" r="3.5" fill="#FF6584" />
                                    <rect x="274" y="75" width="88" height="20" rx="8" fill="#FF6584" fill-opacity=".14" stroke="#FF6584" stroke-opacity=".38" />
                                    <rect x="284" y="82" width="62" height="6" rx="3" fill="#FFD1DC" fill-opacity=".8" />

                                    <circle cx="254" cy="132" r="11" fill="url(#sp-auth-grad)" />
                                    <path d="M250 132h8M254 128v8" stroke="#FFFFFF" stroke-width="1.8" stroke-linecap="round" />
                                    <rect x="274" y="122" width="88" height="20" rx="8" fill="#00F5D4" fill-opacity=".12" stroke="#00F5D4" stroke-opacity=".38" />
                                    <rect x="284" y="129" width="48" height="6" rx="3" fill="#00F5D4" fill-opacity=".8" />
                                </g>

                                <!-- Teacher: Live Teaching Broadcast & Interactive Classroom -->
                                <g v-else-if="mood === 'teacher'">
                                    <rect x="18" y="18" width="186" height="134" rx="16" fill="#070326" stroke="url(#sp-auth-grad)" stroke-width="1.6" />
                                    <rect x="32" y="32" width="44" height="16" rx="8" fill="#FF6584" fill-opacity=".22" stroke="#FF6584" stroke-opacity=".6" />
                                    <circle cx="42" cy="40" r="3" fill="#FF6584" />
                                    <rect x="50" y="37" width="18" height="6" rx="3" fill="#FFFFFF" fill-opacity=".9" />
                                    <!-- Lecture Slide / Code Board -->
                                    <rect x="32" y="60" width="158" height="54" rx="10" fill="#6C63FF" fill-opacity=".14" stroke="#8B84FF" stroke-opacity=".3" />
                                    <path d="M46 78h72M46 92h104M46 104h56" stroke="#D8D5FF" stroke-opacity=".75" stroke-width="2.5" stroke-linecap="round" />
                                    <!-- Student Avatars Row -->
                                    <circle cx="44" cy="134" r="9" fill="#6C63FF" />
                                    <circle cx="64" cy="134" r="9" fill="#FF6584" />
                                    <circle cx="84" cy="134" r="9" fill="#00F5D4" />
                                    <rect x="104" y="129" width="84" height="10" rx="5" fill="#FFFFFF" fill-opacity=".12" />
                                    <!-- Live Audio / Engagement Equalizer -->
                                    <path d="M232 76v22M248 56v62M264 38v98M280 62v50M296 44v86M312 30v114M328 58v58M344 70v34M360 78v18" stroke="url(#sp-auth-grad)" stroke-width="4" stroke-linecap="round" />
                                </g>

                                <!-- Admin: Global Academy Command & Security Matrix -->
                                <g v-else>
                                    <rect x="44" y="36" width="94" height="94" rx="18" stroke="url(#sp-auth-grad)" stroke-opacity=".55" stroke-width="1.6" />
                                    <rect x="44" y="36" width="94" height="94" rx="18" transform="rotate(45 91 83)" stroke="url(#sp-auth-cyan)" stroke-opacity=".45" stroke-width="1.4" />
                                    <path d="M91 48l30 12v26c0 22-14 36-30 44-16-8-30-22-30-44V60z" fill="#6C63FF" fill-opacity=".22" stroke="url(#sp-auth-grad)" stroke-width="2" />
                                    <path d="M81 85l7 7 15-16" stroke="#00F5D4" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round" />
                                    <!-- Analytics Sparkline & Metrics -->
                                    <rect x="178" y="24" width="184" height="122" rx="16" fill="#070326" stroke="#8B84FF" stroke-opacity=".3" />
                                    <path d="M196 112L224 94L252 102L284 68L314 74L344 46" stroke="url(#sp-auth-cyan)" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round" />
                                    <circle cx="344" cy="46" r="5" fill="#00F5D4" />
                                    <rect x="196" y="124" width="64" height="8" rx="4" fill="#6C63FF" fill-opacity=".5" />
                                    <rect x="270" y="124" width="74" height="8" rx="4" fill="#FF6584" fill-opacity=".45" />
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
                        <Logo variant="gold" :size="58" animated />
                        <span v-if="page.props.locale !== 'ar'" class="af-auth__brand-name" style="letter-spacing: 0.06em; font-weight: 800;">
                            <span style="color: #6C63FF">S</span>HARPE<span style="color: #6C63FF">F</span>Y
                            <span style="display: block; font-size: 0.78em; letter-spacing: 0.14em; opacity: 0.88;">ACADEMY</span>
                        </span>
                        <span v-else class="af-auth__brand-name">{{ t('app.name') }}</span>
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
    background: rgba(108, 99, 255, 0.12);
    border: 1px solid rgba(139, 132, 255, 0.30);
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
    background: rgba(16, 9, 61, 0.88);
    border: 1px solid rgba(139, 132, 255, 0.34);
    border-radius: 12px;
    cursor: pointer;
}

.auth-language select option {
    background: #0C0633;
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
    background: radial-gradient(120% 100% at 0% 0%, rgba(108, 99, 255, 0.20) 0%, transparent 58%),
                radial-gradient(90% 90% at 100% 100%, rgba(255, 101, 132, 0.14) 0%, transparent 58%),
                rgba(14, 9, 54, 0.78);
    border: 1px solid rgba(139, 132, 255, 0.28);
    box-shadow: var(--shadow-card);
    backdrop-filter: blur(22px);
}

.af-auth__verse-pill {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 6px 14px;
    border-radius: var(--r-pill);
    background: rgba(108, 99, 255, 0.14);
    border: 1px solid rgba(139, 132, 255, 0.34);
    margin-block-end: 16px;
}

.af-auth__verse-dot, .af-auth__pillar-dot {
    inline-size: 7px;
    block-size: 7px;
    border-radius: 50%;
    background: #00F5D4;
    box-shadow: 0 0 8px rgba(0, 245, 212, 0.7);
}

.af-auth__verse-text {
    font-family: var(--font-display);
    font-size: 0.82rem;
    font-weight: 700;
    color: #00F5D4;
}

.af-auth__role-badge {
    font: 800 0.78rem var(--font-display);
    letter-spacing: 0.08em;
    text-transform: uppercase;
    color: #B3AEFF;
    margin-block-end: 8px;
}

.af-auth__showcase-title {
    margin: 0 0 12px;
    font: 800 clamp(1.45rem, 2.5vw, 2.15rem)/1.35 var(--font-display);
    background: var(--grad-gold-text);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
}

.af-auth__showcase-quote {
    margin: 0 0 20px;
    font-size: 0.96rem;
    line-height: 1.75;
    color: #D4D2F0;
}

.af-auth__art {
    margin-block-end: 18px;
    padding: 12px;
    border-radius: var(--r-lg, 20px);
    background: rgba(5, 0, 31, 0.62);
    border: 1px solid rgba(139, 132, 255, 0.22);
}

.af-auth__art-svg {
    display: block;
    inline-size: 100%;
    max-block-size: 168px;
}

.sp-svg-blink {
    animation: sp-auth-blink 1.1s step-end infinite;
}

@keyframes sp-auth-blink {
    0%, 100% { opacity: 1; }
    50% { opacity: 0; }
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
    grid-template-columns: repeat(2, minmax(0, 1fr));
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
