<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import AppIcon from '../Design/AppIcon.vue';

const props = defineProps({
    modelValue: { type: Boolean, default: false },
    groups: { type: Array, default: () => [] },
    actions: { type: Array, default: () => [] },
});

const emit = defineEmits(['update:modelValue', 'select-item', 'select-action']);
const { t } = useI18n();

const query = ref('');
const activeIndex = ref(0);
const searchInputRef = ref(null);

const flatResults = computed(() => {
    const q = query.value.trim().toLowerCase();
    const list = [];

    for (const group of props.groups) {
        for (const item of group.items || []) {
            const haystack = [
                item.label,
                group.label,
                item.key,
                ...(item.keywords || []),
                item.labels ? Object.values(item.labels).join(' ') : '',
            ]
                .filter(Boolean)
                .join(' ')
                .toLowerCase();

            if (!q || haystack.includes(q)) {
                list.push({
                    type: 'nav',
                    id: `nav:${group.key}:${item.key}`,
                    groupLabel: group.label,
                    label: item.label,
                    icon: item.icon || 'solar:widget-2-bold-duotone',
                    badge: item.badge || 0,
                    href: item.href,
                    raw: item,
                });
            }
        }
    }

    for (const act of props.actions) {
        const haystack = [act.label, act.subtitle, ...(act.keywords || [])]
            .filter(Boolean)
            .join(' ')
            .toLowerCase();
        if (!q || haystack.includes(q)) {
            list.push({
                type: 'action',
                id: `action:${act.key}`,
                groupLabel: t('shell.command_quick_actions'),
                label: act.label,
                subtitle: act.subtitle,
                icon: act.icon || 'solar:bolt-bold-duotone',
                raw: act,
            });
        }
    }

    return list;
});

watch(query, () => {
    activeIndex.value = 0;
});

watch(
    () => props.modelValue,
    (open) => {
        if (open) {
            query.value = '';
            activeIndex.value = 0;
            nextTick(() => {
                setTimeout(() => searchInputRef.value?.focus(), 40);
            });
        }
    }
);

function close() {
    emit('update:modelValue', false);
}

function triggerResult(entry) {
    if (!entry) return;
    close();
    if (entry.type === 'nav') {
        emit('select-item', entry.raw);
    } else if (entry.type === 'action') {
        emit('select-action', entry.raw);
    }
}

function onInputKeydown(e) {
    const count = flatResults.value.length;
    if (e.key === 'ArrowDown') {
        e.preventDefault();
        if (count > 0) activeIndex.value = (activeIndex.value + 1) % count;
    } else if (e.key === 'ArrowUp') {
        e.preventDefault();
        if (count > 0) activeIndex.value = (activeIndex.value - 1 + count) % count;
    } else if (e.key === 'Enter') {
        e.preventDefault();
        if (count > 0) triggerResult(flatResults.value[activeIndex.value]);
    } else if (e.key === 'Escape') {
        e.preventDefault();
        close();
    }
}

function onGlobalKeydown(e) {
    if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'k') {
        e.preventDefault();
        emit('update:modelValue', !props.modelValue);
    }
}

onMounted(() => window.addEventListener('keydown', onGlobalKeydown));
onBeforeUnmount(() => window.removeEventListener('keydown', onGlobalKeydown));
</script>

<template>
    <v-dialog
        :model-value="modelValue"
        max-width="620"
        scrollable
        @update:model-value="emit('update:modelValue', $event)"
    >
        <div class="cmd-palette" role="dialog" :aria-label="t('shell.command_title')">
            <div class="cmd-palette__search">
                <AppIcon name="lucide:search" :size="20" class="cmd-palette__search-icon" />
                <input
                    ref="searchInputRef"
                    v-model="query"
                    type="search"
                    class="cmd-palette__input"
                    :placeholder="t('shell.command_placeholder')"
                    :aria-label="t('shell.command_placeholder')"
                    autocomplete="off"
                    @keydown="onInputKeydown"
                />
                <kbd class="cmd-palette__kbd">ESC</kbd>
            </div>

            <div class="cmd-palette__body">
                <div v-if="flatResults.length === 0" class="cmd-palette__empty">
                    <AppIcon name="solar:magnifer-bold-duotone" :size="36" class="text-gold mb-2" />
                    <div class="font-weight-bold">{{ t('shell.command_empty') }}</div>
                    <div class="text-caption text-medium-emphasis">{{ t('shell.command_empty_hint') }}</div>
                </div>

                <div v-else class="cmd-palette__list" role="listbox">
                    <button
                        v-for="(entry, idx) in flatResults"
                        :key="entry.id"
                        type="button"
                        role="option"
                        :aria-selected="idx === activeIndex"
                        class="cmd-palette__item"
                        :class="{ 'cmd-palette__item--active': idx === activeIndex }"
                        @mouseenter="activeIndex = idx"
                        @click="triggerResult(entry)"
                    >
                        <span class="cmd-palette__item-icon">
                            <AppIcon :name="entry.icon" :size="20" />
                        </span>
                        <span class="cmd-palette__item-main">
                            <span class="cmd-palette__item-label">{{ entry.label }}</span>
                            <span class="cmd-palette__item-group">{{ entry.groupLabel }}</span>
                        </span>
                        <span v-if="entry.badge" class="cmd-palette__badge">{{ entry.badge }}</span>
                        <AppIcon name="lucide:arrow-right" :size="16" class="cmd-palette__arrow" />
                    </button>
                </div>
            </div>

            <div class="cmd-palette__footer">
                <span><kbd>↑</kbd> <kbd>↓</kbd> {{ t('shell.command_navigate') }}</span>
                <span><kbd>↵</kbd> {{ t('shell.command_open') }}</span>
                <span><kbd>ESC</kbd> {{ t('common.close') }}</span>
            </div>
        </div>
    </v-dialog>
</template>

<style scoped>
.cmd-palette {
    background: var(--af-surface-elevated, #09202C);
    border: 1px solid var(--af-border-gold, rgba(229, 169, 60, 0.32));
    border-radius: var(--af-radius-xl, 22px);
    box-shadow: var(--af-shadow-lg), var(--af-glow-gold);
    overflow: hidden;
    color: var(--af-text-primary, #F5F2EB);
}
.cmd-palette__search {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 16px 20px;
    border-block-end: 1px solid var(--af-border-subtle, rgba(245, 242, 235, 0.1));
    background: var(--af-light-control-bg, rgba(5, 22, 31, 0.65));
}
.cmd-palette__search-icon {
    color: var(--af-amber-300, #EFC270);
    flex-shrink: 0;
}
.cmd-palette__input {
    flex: 1;
    background: transparent;
    border: 0;
    outline: none;
    color: inherit;
    font-size: 1rem;
    font-weight: 600;
    min-block-size: 32px;
}
.cmd-palette__input::placeholder {
    color: var(--af-text-muted, #8A9BA5);
    font-weight: 500;
}
.cmd-palette__kbd {
    padding: 3px 8px;
    border-radius: 6px;
    font-size: 0.72rem;
    font-weight: 700;
    background: rgba(245, 242, 235, 0.08);
    border: 1px solid rgba(245, 242, 235, 0.14);
    color: var(--af-text-secondary, #C2CCD1);
}
.cmd-palette__body {
    max-block-size: 380px;
    overflow-y: auto;
    padding: 10px;
}
.cmd-palette__empty {
    padding: 36px 20px;
    text-align: center;
}
.cmd-palette__list {
    display: flex;
    flex-direction: column;
    gap: 4px;
}
.cmd-palette__item {
    display: flex;
    align-items: center;
    gap: 12px;
    inline-size: 100%;
    padding: 10px 14px;
    border-radius: var(--af-radius-md, 14px);
    border: 1px solid transparent;
    background: transparent;
    color: inherit;
    text-align: start;
    cursor: pointer;
    transition: background var(--af-duration-fast, 120ms) var(--af-ease-standard),
                border-color var(--af-duration-fast, 120ms) var(--af-ease-standard);
}
.cmd-palette__item--active {
    background: rgba(229, 169, 60, 0.14);
    border-color: rgba(229, 169, 60, 0.35);
}
.cmd-palette__item-icon {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    inline-size: 38px;
    block-size: 38px;
    border-radius: 10px;
    background: rgba(229, 169, 60, 0.12);
    color: var(--af-amber-300, #EFC270);
    flex-shrink: 0;
}
.cmd-palette__item-main {
    display: flex;
    flex-direction: column;
    flex: 1;
    min-inline-size: 0;
}
.cmd-palette__item-label {
    font-size: 0.95rem;
    font-weight: 700;
    line-height: 1.3;
}
.cmd-palette__item-group {
    font-size: 0.76rem;
    color: var(--af-text-muted, #8A9BA5);
}
.cmd-palette__badge {
    padding: 2px 8px;
    border-radius: 999px;
    background: var(--af-gradient-gold);
    color: #05161F;
    font-size: 0.75rem;
    font-weight: 800;
}
.cmd-palette__arrow {
    color: var(--af-text-muted, #8A9BA5);
    opacity: 0.7;
}
.cmd-palette__footer {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
    padding: 10px 18px;
    background: var(--af-light-control-bg, rgba(2, 9, 13, 0.55));
    border-block-start: 1px solid var(--af-border-subtle, rgba(245, 242, 235, 0.08));
    font-size: 0.75rem;
    color: var(--af-text-muted, #8A9BA5);
}
.cmd-palette__footer kbd {
    padding: 1px 6px;
    border-radius: 4px;
    background: rgba(245, 242, 235, 0.08);
    border: 1px solid rgba(245, 242, 235, 0.14);
    font-weight: 700;
}
</style>
