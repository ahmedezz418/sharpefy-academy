<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import AppShell from '../../Layouts/AppShell.vue';
import AppCard from '../../Components/Design/AppCard.vue';
import AppButton from '../../Components/Design/AppButton.vue';
import AppChip from '../../Components/Design/AppChip.vue';
import AppIcon from '../../Components/Design/AppIcon.vue';
import EmptyState from '../../Components/Design/EmptyState.vue';
import {
    deleteCategory,
    fetchCategoryTree,
    flattenCategoryTree,
    reorderCategories,
    saveCategory,
} from '../../adapters/categoriesAdapter';
import { pick } from '../../utils/format';

const props = defineProps({
    data: { type: [Array, Object], default: () => [] },
    abilities: { type: Object, default: () => ({}) },
});

const { t } = useI18n();
const loading = ref(false);
const saving = ref(false);
const tree = ref(Array.isArray(props.data) ? props.data : props.data?.categories || []);
const errorMsg = ref('');
const successMsg = ref('');
const editingId = ref(null);
const langTab = ref('ar');
const dragIndex = ref(null);
const dragChildIndex = ref(null);
const dragParentId = ref(null);

const iconChoices = [
    { key: 'solar:code-circle-bold-duotone', label: 'Software & Code / البرمجة' },
    { key: 'solar:cpu-bolt-bold-duotone', label: 'AI & Data / الذكاء الاصطناعي' },
    { key: 'solar:palette-bold-duotone', label: 'Design & UX / التصميم' },
    { key: 'solar:chart-square-bold-duotone', label: 'Business / الأعمال' },
    { key: 'solar:graph-up-bold-duotone', label: 'Marketing / التسويق' },
    { key: 'solar:shield-check-bold-duotone', label: 'Cloud & Security / السحابة والأمن' },
    { key: 'solar:square-academic-cap-bold-duotone', label: 'Career Tracks / المسارات المهنية' },
    { key: 'solar:diploma-verified-bold-duotone', label: 'UK Accredited / شهادات معتمدة' },
    { key: 'solar:users-group-rounded-bold-duotone', label: 'Leadership / القيادة' },
];

const colourPresets = [
    '#6C63FF',
    '#FF6584',
    '#00F5D4',
    '#A855F7',
    '#38BDF8',
    '#34D399',
    '#F59E0B',
    '#F43F5E',
];

const form = reactive({
    slug: '',
    parent_id: null,
    names: { ar: '', en: '', fr: '' },
    descriptions: { ar: '', en: '', fr: '' },
    icon_key: 'solar:book-bookmark-bold-duotone',
    colour: '#d9a426',
    active: true,
    show_on_home: true,
    featured: false,
    image: null,
});

const flatList = computed(() => flattenCategoryTree(tree.value));

const parentOptions = computed(() => [
    { id: null, label: t('categories.no_parent') },
    ...flatList.value
        .filter((c) => c.id !== editingId.value && c.parent_id !== editingId.value)
        .map((c) => ({
            id: c.id,
            label: `${'— '.repeat(c.depth || 0)}${pick(c.names) || c.slug}`,
        })),
]);

async function loadTree() {
    loading.value = true;
    errorMsg.value = '';
    try {
        tree.value = await fetchCategoryTree();
    } catch (e) {
        errorMsg.value = e.message || t('common.error');
    } finally {
        loading.value = false;
    }
}

onMounted(() => {
    if (!tree.value.length) loadTree();
});

function resetForm() {
    editingId.value = null;
    form.slug = '';
    form.parent_id = null;
    form.names = { ar: '', en: '', fr: '' };
    form.descriptions = { ar: '', en: '', fr: '' };
    form.icon_key = 'solar:book-bookmark-bold-duotone';
    form.colour = '#d9a426';
    form.active = true;
    form.show_on_home = true;
    form.featured = false;
    form.image = null;
}

function selectCategory(cat) {
    editingId.value = cat.id;
    errorMsg.value = '';
    successMsg.value = '';
    form.slug = cat.slug || '';
    form.parent_id = cat.parent_id ?? null;
    form.names = {
        ar: cat.names?.ar || '',
        en: cat.names?.en || '',
        fr: cat.names?.fr || '',
    };
    form.descriptions = {
        ar: cat.descriptions?.ar || '',
        en: cat.descriptions?.en || '',
        fr: cat.descriptions?.fr || '',
    };
    form.icon_key = cat.icon_key || 'solar:book-bookmark-bold-duotone';
    form.colour = cat.colour || '#d9a426';
    form.active = cat.active ?? true;
    form.show_on_home = cat.show_on_home ?? true;
    form.featured = cat.featured ?? false;
    form.image = null;
}

function autoSlug() {
    if (editingId.value || form.slug) return;
    const base = (form.names.en || form.names.fr || form.names.ar || '')
        .toLowerCase()
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/^-+|-+$/g, '');
    if (base) form.slug = base;
}

async function submitCategory() {
    saving.value = true;
    errorMsg.value = '';
    successMsg.value = '';
    try {
        await saveCategory(form, editingId.value);
        await loadTree();
        successMsg.value = t('categories.saved');
        if (!editingId.value) resetForm();
    } catch (e) {
        errorMsg.value = e.message || t('common.error');
    } finally {
        saving.value = false;
    }
}

async function moveSibling(siblings, index, direction) {
    const target = index + direction;
    if (target < 0 || target >= siblings.length) return;
    const ids = siblings.map((s) => s.id);
    const [moved] = ids.splice(index, 1);
    ids.splice(target, 0, moved);
    errorMsg.value = '';
    try {
        await reorderCategories(ids);
        await loadTree();
        successMsg.value = t('categories.reordered');
    } catch (e) {
        errorMsg.value = e.message || t('common.error');
    }
}

function onRootDragStart(index) {
    dragIndex.value = index;
    dragParentId.value = null;
}

async function onRootDrop(targetIndex) {
    if (dragIndex.value === null || dragIndex.value === targetIndex || dragParentId.value !== null) return;
    const ids = tree.value.map((s) => s.id);
    const [moved] = ids.splice(dragIndex.value, 1);
    ids.splice(targetIndex, 0, moved);
    dragIndex.value = null;
    try {
        await reorderCategories(ids);
        await loadTree();
        successMsg.value = t('categories.reordered');
    } catch (e) {
        errorMsg.value = e.message || t('common.error');
    }
}

function onChildDragStart(parentId, index) {
    dragParentId.value = parentId;
    dragChildIndex.value = index;
}

async function onChildDrop(parent, targetIndex) {
    if (dragParentId.value !== parent.id || dragChildIndex.value === null || dragChildIndex.value === targetIndex) return;
    const ids = (parent.children || []).map((s) => s.id);
    const [moved] = ids.splice(dragChildIndex.value, 1);
    ids.splice(targetIndex, 0, moved);
    dragChildIndex.value = null;
    dragParentId.value = null;
    try {
        await reorderCategories(ids);
        await loadTree();
        successMsg.value = t('categories.reordered');
    } catch (e) {
        errorMsg.value = e.message || t('common.error');
    }
}

async function removeCategory(cat) {
    errorMsg.value = '';
    successMsg.value = '';
    try {
        await deleteCategory(cat.id);
        if (editingId.value === cat.id) resetForm();
        await loadTree();
        successMsg.value = t('categories.deleted');
    } catch (e) {
        errorMsg.value = e.message || t('categories.safe_delete_hint');
    }
}
</script>

<template>
    <AppShell :title="t('categories.title')">
        <div class="d-flex align-center justify-space-between flex-wrap ga-3 mb-6">
            <div>
                <h1 class="text-h5 font-weight-bold mb-1">{{ t('categories.title') }}</h1>
                <p class="text-body-2 text-medium-emphasis mb-0">{{ t('categories.subtitle') }}</p>
            </div>
            <div class="d-flex align-center ga-2">
                <AppButton
                    variant="ghost"
                    size="sm"
                    icon="solar:refresh-bold-duotone"
                    :loading="loading"
                    @click="loadTree"
                >
                    {{ t('common.refresh') }}
                </AppButton>
                <AppButton
                    v-if="abilities.create !== false"
                    variant="gold"
                    size="sm"
                    icon="lucide:plus"
                    @click="resetForm"
                >
                    {{ t('categories.add_btn') }}
                </AppButton>
            </div>
        </div>

        <v-alert
            v-if="errorMsg"
            type="error"
            variant="tonal"
            closable
            class="mb-4"
            @click:close="errorMsg = ''"
        >
            {{ errorMsg }}
        </v-alert>
        <v-alert
            v-if="successMsg"
            type="success"
            variant="tonal"
            closable
            class="mb-4"
            @click:close="successMsg = ''"
        >
            {{ successMsg }}
        </v-alert>

        <v-row>
            <!-- Left Column: Category Tree & Drag-Reorder -->
            <v-col cols="12" md="6">
                <AppCard>
                    <div class="d-flex align-center justify-space-between mb-3">
                        <h2 class="text-subtitle-1 font-weight-bold mb-0">
                            {{ t('categories.all') }} ({{ flatList.length }})
                        </h2>
                        <span class="text-caption text-medium-emphasis">{{ t('wizard.drag_hint') }}</span>
                    </div>

                    <div class="pa-3 mb-4 rounded-lg af-safe-delete-note text-caption">
                        <AppIcon name="solar:shield-check-bold-duotone" :size="16" class="text-gold me-1" />
                        {{ t('categories.safe_delete_hint') }}
                    </div>

                    <div v-if="loading" class="py-8 text-center text-medium-emphasis">
                        {{ t('common.loading') }}
                    </div>
                    <EmptyState
                        v-else-if="!tree.length"
                        icon="solar:folder-with-files-bold-duotone"
                        :title="t('categories.empty')"
                        :description="t('categories.subtitle')"
                    />

                    <div v-else class="af-cat-tree">
                        <div
                            v-for="(root, rIdx) in tree"
                            :key="root.id"
                            class="af-cat-node"
                            draggable="true"
                            @dragstart="onRootDragStart(rIdx)"
                            @dragover.prevent
                            @drop="onRootDrop(rIdx)"
                        >
                            <div
                                class="af-cat-row"
                                :class="{ 'af-cat-row--active': editingId === root.id }"
                                @click="selectCategory(root)"
                            >
                                <AppIcon name="lucide:grip-vertical" :size="16" class="text-medium-emphasis" />
                                <span
                                    class="af-cat-swatch"
                                    :style="{ background: root.colour || '#d9a426' }"
                                >
                                    <AppIcon :name="root.icon_key || 'solar:book-bookmark-bold-duotone'" :size="16" />
                                </span>
                                <div class="flex-grow-1 min-w-0">
                                    <div class="font-weight-bold text-truncate">
                                        {{ pick(root.names) || root.slug }}
                                    </div>
                                    <div class="text-caption text-medium-emphasis d-flex flex-wrap ga-1 align-center">
                                        <span dir="ltr">/{{ root.slug }}</span>
                                        <AppChip v-if="root.show_on_home" size="sm" variant="gold">
                                            {{ t('categories.show_on_home') }}
                                        </AppChip>
                                        <AppChip v-if="root.featured" size="sm" variant="success">
                                            {{ t('categories.featured') }}
                                        </AppChip>
                                        <AppChip v-if="!root.active" size="sm" variant="neutral">
                                            {{ t('common.hidden') }}
                                        </AppChip>
                                    </div>
                                </div>
                                <div class="d-flex align-center ga-1" @click.stop>
                                    <button
                                        type="button"
                                        class="af-cat-icon-btn"
                                        :disabled="rIdx === 0"
                                        :aria-label="t('learning.up')"
                                        @click="moveSibling(tree, rIdx, -1)"
                                    >
                                        <AppIcon name="lucide:chevron-up" :size="16" />
                                    </button>
                                    <button
                                        type="button"
                                        class="af-cat-icon-btn"
                                        :disabled="rIdx === tree.length - 1"
                                        :aria-label="t('learning.down')"
                                        @click="moveSibling(tree, rIdx, 1)"
                                    >
                                        <AppIcon name="lucide:chevron-down" :size="16" />
                                    </button>
                                    <button
                                        v-if="abilities.delete !== false"
                                        type="button"
                                        class="af-cat-icon-btn af-cat-icon-btn--danger"
                                        :aria-label="t('common.delete')"
                                        @click="removeCategory(root)"
                                    >
                                        <AppIcon name="lucide:trash-2" :size="15" />
                                    </button>
                                </div>
                            </div>

                            <!-- Child Categories -->
                            <div v-if="root.children?.length" class="af-cat-children">
                                <div
                                    v-for="(child, cIdx) in root.children"
                                    :key="child.id"
                                    class="af-cat-row af-cat-row--child"
                                    :class="{ 'af-cat-row--active': editingId === child.id }"
                                    draggable="true"
                                    @dragstart.stop="onChildDragStart(root.id, cIdx)"
                                    @dragover.prevent.stop
                                    @drop.stop="onChildDrop(root, cIdx)"
                                    @click="selectCategory(child)"
                                >
                                    <AppIcon name="lucide:grip-vertical" :size="14" class="text-medium-emphasis" />
                                    <span
                                        class="af-cat-swatch af-cat-swatch--sm"
                                        :style="{ background: child.colour || root.colour || '#d9a426' }"
                                    >
                                        <AppIcon :name="child.icon_key || 'solar:folder-bold-duotone'" :size="14" />
                                    </span>
                                    <div class="flex-grow-1 min-w-0">
                                        <div class="font-weight-medium text-truncate">
                                            {{ pick(child.names) || child.slug }}
                                        </div>
                                        <div class="text-caption text-medium-emphasis" dir="ltr">
                                            /{{ child.slug }}
                                        </div>
                                    </div>
                                    <div class="d-flex align-center ga-1" @click.stop>
                                        <button
                                            type="button"
                                            class="af-cat-icon-btn"
                                            :disabled="cIdx === 0"
                                            @click="moveSibling(root.children, cIdx, -1)"
                                        >
                                            <AppIcon name="lucide:chevron-up" :size="15" />
                                        </button>
                                        <button
                                            type="button"
                                            class="af-cat-icon-btn"
                                            :disabled="cIdx === root.children.length - 1"
                                            @click="moveSibling(root.children, cIdx, 1)"
                                        >
                                            <AppIcon name="lucide:chevron-down" :size="15" />
                                        </button>
                                        <button
                                            v-if="abilities.delete !== false"
                                            type="button"
                                            class="af-cat-icon-btn af-cat-icon-btn--danger"
                                            @click="removeCategory(child)"
                                        >
                                            <AppIcon name="lucide:trash-2" :size="14" />
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </AppCard>
            </v-col>

            <!-- Right Column: Add / Edit Form -->
            <v-col cols="12" md="6">
                <AppCard>
                    <form @submit.prevent="submitCategory">
                        <h2 class="text-subtitle-1 font-weight-bold mb-3">
                            {{ editingId ? t('categories.edit_title') : t('categories.add_btn') }}
                        </h2>

                        <div class="af-lang-tabs mb-3">
                            <button
                                v-for="loc in ['ar', 'en', 'fr']"
                                :key="loc"
                                type="button"
                                class="af-lang-tab"
                                :class="{ 'af-lang-tab--active': langTab === loc }"
                                @click="langTab = loc"
                            >
                                {{ loc.toUpperCase() }}
                            </button>
                        </div>

                        <div v-show="langTab === 'ar'">
                            <v-text-field
                                v-model="form.names.ar"
                                :label="t('categories.name_ar')"
                                dir="rtl"
                                required
                                class="mb-2"
                            />
                            <v-textarea
                                v-model="form.descriptions.ar"
                                :label="t('categories.desc_ar')"
                                dir="rtl"
                                rows="2"
                                auto-grow
                                class="mb-2"
                            />
                        </div>
                        <div v-show="langTab === 'en'">
                            <v-text-field
                                v-model="form.names.en"
                                :label="t('categories.name_en')"
                                dir="ltr"
                                class="mb-2"
                                @blur="autoSlug"
                            />
                            <v-textarea
                                v-model="form.descriptions.en"
                                :label="t('categories.desc_en')"
                                dir="ltr"
                                rows="2"
                                auto-grow
                                class="mb-2"
                            />
                        </div>
                        <div v-show="langTab === 'fr'">
                            <v-text-field
                                v-model="form.names.fr"
                                :label="t('categories.name_fr')"
                                dir="ltr"
                                class="mb-2"
                            />
                            <v-textarea
                                v-model="form.descriptions.fr"
                                :label="t('categories.desc_fr')"
                                dir="ltr"
                                rows="2"
                                auto-grow
                                class="mb-2"
                            />
                        </div>

                        <v-row dense>
                            <v-col cols="12" sm="6">
                                <v-text-field
                                    v-model="form.slug"
                                    :label="t('categories.slug')"
                                    dir="ltr"
                                    placeholder="ai-engineering"
                                    required
                                />
                            </v-col>
                            <v-col cols="12" sm="6">
                                <v-select
                                    v-model="form.parent_id"
                                    :items="parentOptions"
                                    item-title="label"
                                    item-value="id"
                                    :label="t('categories.parent')"
                                />
                            </v-col>
                        </v-row>

                        <div class="mb-3">
                            <div class="text-caption font-weight-bold mb-1">{{ t('categories.icon_key') }}</div>
                            <div class="d-flex flex-wrap ga-2">
                                <button
                                    v-for="ic in iconChoices"
                                    :key="ic.key"
                                    type="button"
                                    class="af-icon-choice"
                                    :class="{ 'af-icon-choice--active': form.icon_key === ic.key }"
                                    :title="ic.label"
                                    @click="form.icon_key = ic.key"
                                >
                                    <AppIcon :name="ic.key" :size="20" />
                                </button>
                            </div>
                        </div>

                        <div class="mb-3">
                            <div class="text-caption font-weight-bold mb-1">{{ t('categories.colour') }}</div>
                            <div class="d-flex flex-wrap align-center ga-2">
                                <button
                                    v-for="hex in colourPresets"
                                    :key="hex"
                                    type="button"
                                    class="af-colour-dot"
                                    :class="{ 'af-colour-dot--active': form.colour === hex }"
                                    :style="{ background: hex }"
                                    @click="form.colour = hex"
                                />
                                <input
                                    v-model="form.colour"
                                    type="color"
                                    class="af-colour-picker"
                                    :aria-label="t('categories.colour')"
                                />
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="text-caption font-weight-bold d-block mb-1">
                                {{ t('categories.image') }}
                            </label>
                            <input
                                type="file"
                                accept="image/jpeg,image/png,image/webp"
                                class="af-file-input"
                                @change="form.image = $event.target.files?.[0] || null"
                            />
                        </div>

                        <div class="d-flex flex-wrap ga-4 mb-4">
                            <v-switch
                                v-model="form.active"
                                color="primary"
                                inset
                                hide-details
                                :label="t('categories.active')"
                            />
                            <v-switch
                                v-model="form.show_on_home"
                                color="primary"
                                inset
                                hide-details
                                :label="t('categories.show_on_home')"
                            />
                            <v-switch
                                v-model="form.featured"
                                color="primary"
                                inset
                                hide-details
                                :label="t('categories.featured')"
                            />
                        </div>

                        <div class="d-flex justify-end ga-2">
                            <AppButton
                                v-if="editingId"
                                type="button"
                                variant="ghost"
                                @click="resetForm"
                            >
                                {{ t('common.cancel') }}
                            </AppButton>
                            <AppButton
                                type="submit"
                                variant="gold"
                                icon="lucide:check"
                                :loading="saving"
                            >
                                {{ t('common.save') }}
                            </AppButton>
                        </div>
                    </form>
                </AppCard>
            </v-col>
        </v-row>
    </AppShell>
</template>

<style scoped>
.af-safe-delete-note {
    background: rgba(217, 164, 38, 0.08);
    border: 1px solid rgba(217, 164, 38, 0.22);
}
.af-cat-tree {
    display: flex;
    flex-direction: column;
    gap: 8px;
}
.af-cat-row {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 10px 12px;
    border-radius: 12px;
    border: 1px solid rgba(255, 255, 255, 0.08);
    background: rgba(255, 255, 255, 0.03);
    cursor: pointer;
    transition: border-color 0.15s ease, background 0.15s ease;
}
.af-cat-row:hover,
.af-cat-row--active {
    border-color: rgba(217, 164, 38, 0.55);
    background: rgba(217, 164, 38, 0.1);
}
.af-cat-children {
    margin-inline-start: 24px;
    margin-top: 6px;
    display: flex;
    flex-direction: column;
    gap: 6px;
}
.af-cat-swatch {
    width: 34px;
    height: 34px;
    border-radius: 10px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    color: #06181f;
    flex-shrink: 0;
}
.af-cat-swatch--sm {
    width: 28px;
    height: 28px;
    border-radius: 8px;
}
.af-cat-icon-btn {
    width: 32px;
    height: 32px;
    border-radius: 8px;
    border: 1px solid rgba(255, 255, 255, 0.1);
    background: rgba(255, 255, 255, 0.04);
    color: inherit;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
}
.af-cat-icon-btn:disabled {
    opacity: 0.35;
    cursor: not-allowed;
}
.af-cat-icon-btn--danger:hover {
    border-color: rgba(244, 63, 94, 0.5);
    color: var(--af-error);
}
.af-lang-tabs {
    display: inline-flex;
    gap: 6px;
    background: rgba(255, 255, 255, 0.04);
    padding: 4px;
    border-radius: 10px;
}
.af-lang-tab {
    padding: 6px 14px;
    border-radius: 8px;
    border: none;
    background: transparent;
    color: inherit;
    font-weight: 700;
    font-size: 0.8rem;
    cursor: pointer;
}
.af-lang-tab--active {
    background: #d9a426;
    color: #06181f;
}
.af-icon-choice {
    width: 40px;
    height: 40px;
    border-radius: 10px;
    border: 1px solid rgba(255, 255, 255, 0.12);
    background: rgba(255, 255, 255, 0.04);
    color: inherit;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
}
.af-icon-choice--active {
    border-color: #d9a426;
    background: rgba(217, 164, 38, 0.18);
    color: var(--af-amber-300);
}
.af-colour-dot {
    width: 28px;
    height: 28px;
    border-radius: 999px;
    border: 2px solid transparent;
    cursor: pointer;
}
.af-colour-dot--active {
    border-color: var(--af-text);
    transform: scale(1.1);
}
.af-colour-picker {
    width: 34px;
    height: 30px;
    border: none;
    background: transparent;
    cursor: pointer;
}
.af-file-input {
    display: block;
    width: 100%;
    padding: 8px;
    border-radius: 10px;
    border: 1px dashed rgba(255, 255, 255, 0.2);
    background: rgba(255, 255, 255, 0.02);
    color: inherit;
}
</style>

