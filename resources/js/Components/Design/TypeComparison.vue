<script setup>
import { ref } from 'vue';
import { useI18n } from 'vue-i18n';
import { typographyPairs } from '../../theme/tokens';
import AppIcon from './AppIcon.vue';

const { t } = useI18n();
const selectedPair = ref('kufi_plex');

function applyPair(pairKey) {
    selectedPair.value = pairKey;
    const pair = typographyPairs[pairKey];
    if (!pair) return;
    document.documentElement.style.setProperty('--font-ar-display', pair.arDisplay);
    document.documentElement.style.setProperty('--font-ar-body', pair.arBody);
    try {
        localStorage.setItem('afiidah-type-pair', pairKey);
    } catch {
        // Ignore storage error
    }
}
</script>

<template>
    <div class="af-type-comp">
        <p class="af-type-comp__intro">{{ t('design.type_comparison_intro') }}</p>

        <div class="af-type-comp__grid">
            <article
                v-for="(pair, key) in typographyPairs"
                :key="key"
                class="af-type-comp__card"
                :class="{ 'is-selected': selectedPair === key }"
                @click="applyPair(key)"
            >
                <header class="af-type-comp__header">
                    <span class="af-type-comp__badge">
                        <AppIcon
                            :name="selectedPair === key ? 'solar:check-circle-bold-duotone' : 'solar:stars-bold-duotone'"
                            :size="18"
                            tone="gold"
                        />
                        <span>{{ pair.label }}</span>
                    </span>
                    <span v-if="key === 'kufi_plex'" class="af-type-comp__recommended">
                        {{ t('design.recommended') }}
                    </span>
                </header>

                <div class="af-type-comp__sample" dir="rtl" lang="ar">
                    <h4 class="af-type-comp__ar-h" :style="{ fontFamily: pair.arDisplay }">
                        أكاديمية أفئدة للقرآن الكريم والعلوم الشرعية
                    </h4>
                    <p class="af-type-comp__ar-p" :style="{ fontFamily: pair.arBody }">
                        صرحٌ قرآني وتعليمي يُعنى برعاية الفطرة، وبناء الروح، ومدارسة كتاب الله بالسند المتصل على أيدي معلمين مجازين.
                    </p>
                    <p class="af-type-comp__quran" :style="{ fontFamily: pair.quran }">
                        ﴿ إِنَّ هَٰذَا الْقُرْآنَ يَهْدِي لِلَّتِي هِيَ أَقْوَمُ ﴾
                    </p>
                </div>

                <div class="af-type-comp__sample af-type-comp__sample--latin" dir="ltr" lang="en">
                    <div class="af-type-comp__la-h" :style="{ fontFamily: pair.latinDisplay }">
                        Afiidah Sacred Learning Platform · 1,240 Active Seats · €48,900
                    </div>
                </div>
            </article>
        </div>
    </div>
</template>

<style scoped>
.af-type-comp {
    display: flex;
    flex-direction: column;
    gap: 16px;
}

.af-type-comp__intro {
    font-size: 0.9rem;
    color: var(--af-text-muted);
    margin: 0;
}

.af-type-comp__grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
    gap: 16px;
}

.af-type-comp__card {
    padding: 18px;
    border-radius: var(--r-lg, 20px);
    background: var(--grad-petrol-card);
    border: 1px solid var(--af-border);
    box-shadow: var(--shadow-card);
    cursor: pointer;
    transition: transform var(--dur-normal) var(--ease-out),
                border-color var(--dur-normal) var(--ease-out);
}

.af-type-comp__card:hover,
.af-type-comp__card.is-selected {
    transform: translateY(-2px);
    border-color: var(--border-gold-strong);
}

.af-type-comp__header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    margin-block-end: 14px;
}

.af-type-comp__badge {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    font-size: 0.8rem;
    font-weight: 700;
    color: var(--af-amber-300);
}

.af-type-comp__recommended {
    padding: 2px 9px;
    border-radius: var(--r-pill);
    background: var(--grad-gold);
    color: var(--petrol-950);
    font-size: 0.7rem;
    font-weight: 800;
}

.af-type-comp__sample {
    padding: 12px;
    border-radius: var(--r-sm, 10px);
    background: rgba(255, 255, 255, 0.04);
    margin-block-end: 10px;
}

.af-type-comp__ar-h {
    margin: 0 0 8px;
    font-size: 1.2rem;
    font-weight: 800;
    line-height: 1.5;
    color: var(--af-text);
}

.af-type-comp__ar-p {
    margin: 0 0 10px;
    font-size: 0.92rem;
    font-weight: 500;
    line-height: 1.75;
    color: var(--af-text-muted);
}

.af-type-comp__quran {
    margin: 0;
    font-size: 1.05rem;
    font-weight: 700;
    color: var(--af-amber-300);
}

.af-type-comp__sample--latin {
    margin-block-end: 0;
}

.af-type-comp__la-h {
    font-size: 0.84rem;
    font-weight: 700;
    color: var(--af-text);
}
</style>
