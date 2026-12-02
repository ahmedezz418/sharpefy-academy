<script setup>
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import AppIcon from './AppIcon.vue';
import { ICON_GALLERY_GROUPS, DIRECTIONAL_ICONS } from './iconRegistry';

const { t } = useI18n();
const query = ref('');
const selectedTone = ref('gold');
const selectedAnim = ref('none');
const copiedName = ref('');

const tones = ['gold', 'inherit', 'muted', 'success', 'warning', 'error', 'info'];
const anims = ['none', 'pulse', 'float', 'pop'];

const filteredGroups = computed(() => {
    const q = query.value.trim().toLowerCase();
    return ICON_GALLERY_GROUPS.map((group) => ({
        ...group,
        icons: group.icons.filter((name) => !q || name.toLowerCase().includes(q)),
    })).filter((g) => g.icons.length > 0);
});

async function copyIcon(name) {
    copiedName.value = name;
    try {
        await navigator.clipboard.writeText(`<AppIcon name="${name}" />`);
    } catch {
        // Fallback when clipboard is restricted
    }
    setTimeout(() => {
        if (copiedName.value === name) copiedName.value = '';
    }, 1800);
}
</script>

<template>
    <div class="af-icon-gallery">
        <div class="af-icon-gallery__toolbar">
            <div class="af-icon-gallery__search-wrap">
                <AppIcon name="lucide:search" :size="18" tone="muted" />
                <input
                    v-model="query"
                    type="search"
                    class="af-icon-gallery__search"
                    :placeholder="t('design.search_icons')"
                >
            </div>
            <div class="af-icon-gallery__controls">
                <div class="af-icon-gallery__pill-group" role="group" :aria-label="t('design.icon_tone')">
                    <button
                        v-for="tone in tones"
                        :key="tone"
                        type="button"
                        class="af-icon-gallery__pill"
                        :class="{ 'is-active': selectedTone === tone }"
                        @click="selectedTone = tone"
                    >
                        {{ tone }}
                    </button>
                </div>
                <div class="af-icon-gallery__pill-group" role="group" :aria-label="t('design.icon_motion')">
                    <button
                        v-for="anim in anims"
                        :key="anim"
                        type="button"
                        class="af-icon-gallery__pill"
                        :class="{ 'is-active': selectedAnim === anim }"
                        @click="selectedAnim = anim"
                    >
                        {{ anim }}
                    </button>
                </div>
            </div>
        </div>

        <div v-for="group in filteredGroups" :key="group.id" class="af-icon-gallery__section">
            <h3 class="af-icon-gallery__heading">
                <span>{{ t(group.titleKey) }}</span>
                <span class="af-icon-gallery__count">{{ group.icons.length }}</span>
            </h3>
            <div class="af-icon-gallery__grid">
                <button
                    v-for="iconName in group.icons"
                    :key="iconName"
                    type="button"
                    class="af-icon-gallery__tile"
                    :class="{ 'is-copied': copiedName === iconName }"
                    @click="copyIcon(iconName)"
                >
                    <AppIcon :name="iconName" :size="26" :tone="selectedTone" :animated="selectedAnim" />
                    <span class="af-icon-gallery__name">{{ iconName.split(':')[1] }}</span>
                    <span class="af-icon-gallery__meta">
                        <span class="af-icon-gallery__set">{{ iconName.split(':')[0] }}</span>
                        <span v-if="DIRECTIONAL_ICONS.has(iconName)" class="af-icon-gallery__rtl-tag">RTL⇄</span>
                    </span>
                    <span v-if="copiedName === iconName" class="af-icon-gallery__copied-badge">
                        {{ t('design.copied') }}
                    </span>
                </button>
            </div>
        </div>
    </div>
</template>

<style scoped>
.af-icon-gallery {
    display: flex;
    flex-direction: column;
    gap: 24px;
}

.af-icon-gallery__toolbar {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    align-items: center;
    justify-content: space-between;
    padding: 14px 16px;
    border-radius: var(--r-md, 16px);
    background: var(--glass-petrol, rgba(8, 26, 36, 0.68));
    border: 1px solid var(--af-border);
}

.af-icon-gallery__search-wrap {
    display: flex;
    align-items: center;
    gap: 10px;
    flex: 1 1 240px;
    padding: 8px 14px;
    border-radius: var(--r-sm, 10px);
    background: rgba(255, 255, 255, 0.05);
    border: 1px solid var(--af-border);
}

.af-icon-gallery__search {
    inline-size: 100%;
    border: 0;
    background: transparent;
    color: var(--af-text);
    font: inherit;
    font-size: 16px;
    outline: none;
}

.af-icon-gallery__controls {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}

.af-icon-gallery__pill-group {
    display: flex;
    flex-wrap: wrap;
    gap: 4px;
    padding: 4px;
    border-radius: var(--r-pill, 9999px);
    background: rgba(255, 255, 255, 0.04);
    border: 1px solid var(--af-border);
}

.af-icon-gallery__pill {
    min-block-size: 34px;
    padding: 4px 12px;
    border-radius: var(--r-pill, 9999px);
    border: 0;
    background: transparent;
    color: var(--af-text-muted);
    font-size: 0.78rem;
    font-weight: 600;
    cursor: pointer;
    transition: all var(--dur-fast, 120ms) var(--ease-out);
}

.af-icon-gallery__pill.is-active {
    background: var(--grad-gold);
    color: var(--petrol-950);
}

.af-icon-gallery__heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    font-family: var(--font-display);
    font-size: 1rem;
    font-weight: 800;
    margin: 0 0 12px;
    color: var(--af-text);
}

.af-icon-gallery__count {
    font-size: 0.75rem;
    padding: 2px 10px;
    border-radius: var(--r-pill);
    background: rgba(242, 189, 104, 0.14);
    color: var(--af-amber-300);
}

.af-icon-gallery__grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(128px, 1fr));
    gap: 10px;
}

.af-icon-gallery__tile {
    position: relative;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 8px;
    min-block-size: 98px;
    padding: 12px 8px;
    border-radius: var(--r-md, 16px);
    background: var(--glass-white-6);
    border: 1px solid var(--af-border);
    color: var(--af-text);
    cursor: pointer;
    transition: transform var(--dur-fast) var(--ease-out),
                border-color var(--dur-fast) var(--ease-out),
                background var(--dur-fast) var(--ease-out);
}

.af-icon-gallery__tile:hover {
    transform: translateY(-2px);
    border-color: var(--border-gold-strong);
    background: var(--glass-white-12);
}

.af-icon-gallery__name {
    font-size: 0.72rem;
    font-weight: 600;
    color: var(--af-text);
    text-align: center;
    max-inline-size: 100%;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.af-icon-gallery__meta {
    display: flex;
    align-items: center;
    gap: 6px;
    font-size: 0.65rem;
    color: var(--af-text-subtle);
}

.af-icon-gallery__rtl-tag {
    padding: 1px 5px;
    border-radius: 6px;
    background: rgba(229, 164, 68, 0.16);
    color: var(--af-amber-300);
    font-weight: 700;
}

.af-icon-gallery__copied-badge {
    position: absolute;
    inset-block-start: 6px;
    inset-inline-end: 6px;
    padding: 2px 7px;
    border-radius: var(--r-pill);
    background: var(--grad-gold);
    color: var(--petrol-950);
    font-size: 0.65rem;
    font-weight: 800;
}
</style>
