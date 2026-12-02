<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import AppIcon from '../Design/AppIcon.vue';
import AppButton from '../Design/AppButton.vue';
import AppChip from '../Design/AppChip.vue';
import {
    deleteCategory,
    fetchCategoryTree,
    flattenCategoryTree,
    reorderCategories,
    saveCategory,
} from '../../adapters/categoriesAdapter';
import { pick } from '../../utils/format';

const props = defineProps({
    modelValue: { type: Boolean, default: false },
});

const emit = defineEmits(['update:modelValue', 'updated']);
const { t } = useI18n();
const page = usePage();
const slugManuallyEdited = ref(false);

const catGuide = computed(() => {
    const loc = ['ar', 'en', 'fr'].includes(page.props.locale) ? page.props.locale : 'en';
    return {
        en: 'Quick Guide: 1) Enter the category name → 2) URL slug fills automatically → 3) Pick an icon & color and click Save. Drag items on the left to reorder.',
        ar: 'دليل سريع: 1) اكتب اسم التصنيف ← 2) يتولد الرابط (Slug) تلقائياً ← 3) اختر الأيقونة واللون واضغط حفظ. يمكنك سحب التصنيفات من القائمة لترتيبها.',
        fr: 'Guide rapide : 1) Saisissez le nom → 2) Le slug URL est généré automatiquement → 3) Choisissez une icône et une couleur puis enregistrez.',
    }[loc];
});

function slugify(str) {
    return String(str || '')
        .toLowerCase()
        .trim()
        .replace(/[^a-z0-9\s-]/g, '')
        .replace(/\s+/g, '-')
        .replace(/-+/g, '-')
        .replace(/^-|-$/g, '');
}

function autoFillSlug() {
    if (!editingId.value && !slugManuallyEdited.value) {
        form.slug = slugify(form.names.en);
    }
}

function copyCatNameToEmpty() {
    const src = form.names[langTab.value]?.trim() || form.names.en?.trim() || form.names.ar?.trim();
    if (!src) return;
    if (!form.names.en?.trim()) form.names.en = src;
    if (!form.names.ar?.trim()) form.names.ar = src;
    if (!form.names.fr?.trim()) form.names.fr = src;
    autoFillSlug();
}

const loading = ref(false);
const saving = ref(false);
const tree = ref([]);
const errorMsg = ref('');
const successMsg = ref('');
const editingId = ref(null);
const langTab = ref('ar');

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

const parentOptions = computed(() => {
    return [
        { id: null, label: t('categories.no_parent') },
        ...flatList.value
            .filter((c) => c.id !== editingId.value && c.parent_id !== editingId.value)
            .map((c) => ({
                id: c.id,
                label: `${'— '.repeat(c.depth)}${pick(c.names) || c.slug}`,
            })),
    ];
});

async function loadTree() {
    loading.value = true;
    errorMsg.value = '';
    try {
        tree.value = await fetchCategoryTree();
    } catch (e) {
        errorMsg.value = e.message;
    } finally {
        loading.value = false;
    }
}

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
        emit('updated', tree.value);
        if (!editingId.value) resetForm();
    } catch (e) {
        errorMsg.value = e.message;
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
        emit('updated', tree.value);
    } catch (e) {
        errorMsg.value = e.message;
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
        emit('updated', tree.value);
    } catch (e) {
        errorMsg.value = e.message;
    }
}

watch(
    () => props.modelValue,
    (open) => {
        if (open) loadTree();
    }
);

onMounted(() => {
    if (props.modelValue) loadTree();
});
</script>

<template>
    <v-dialog
        :model-value="modelValue"
        max-width="1080"
        :fullscreen="$vuetify.display.smAndDown"
        scrollable
        @update:model-value="emit('update:modelValue', $event)"
    >
        <div class="af-cat-modal">
            <header class="af-cat-modal__header">
                <div class="d-flex align-center ga-3">
                    <span class="af-cat-modal__badge">
                        <AppIcon name="solar:widget-5-bold-duotone" :size="22" />
                    </span>
                    <div>
                        <h2 class="text-h6 font-weight-bold mb-0">{{ t('categories.title') }}</h2>
                        <p class="text-caption text-medium-emphasis mb-0">{{ t('categories.subtitle') }}</p>
                    </div>
                </div>
                <div class="d-flex align-center ga-2">
                    <AppButton
                        size="sm"
                        variant="gold"
                        icon="lucide:plus"
                        @click="resetForm"
                    >
                        {{ t('categories.add_btn') }}
                    </AppButton>
                    <button
                        type="button"
                        class="af-cat-modal__close"
                        :aria-label="t('common.close')"
                        @click="emit('update:modelValue', false)"
                    >
                        <AppIcon name="lucide:x" :size="20" />
                    </button>
                </div>
            </header>

            <div class="af-cat-modal__body">
                <v-alert type="info" variant="tonal" density="compact" class="mb-4">
                    {{ catGuide }}
                </v-alert>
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
                    <!-- Left Column: Category Tree & Reorder -->
                    <v-col cols="12" md="6">
                        <div class="af-cat-panel">
                            <div class="d-flex align-center justify-space-between mb-3">
                                <h3 class="text-subtitle-1 font-weight-bold">
                                    {{ t('categories.all') }} ({{ flatList.length }})
                                </h3>
                            </div>

                            <div v-if="loading" class="py-6 text-center text-medium-emphasis">
                                {{ t('common.loading') }}
                            </div>
                            <div v-else-if="!tree.length" class="py-6 text-center text-medium-emphasis">
                                {{ t('categories.empty') }}
                            </div>

                            <div v-else class="af-cat-tree">
                                <div
                                    v-for="(root, rIdx) in tree"
                                    :key="root.id"
                                    class="af-cat-node"
                                >
                                    <div
                                        class="af-cat-row"
                                        :class="{ 'af-cat-row--active': editingId === root.id }"
                                        @click="selectCategory(root)"
                                    >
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
                                                <AppChip v-if="!root.active" size="sm" variant="neutral">
                                                    {{ t('coupons.disable') }}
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
                                    <div
                                        v-if="root.children?.length"
                                        class="af-cat-children"
                                    >
                                        <div
                                            v-for="(child, cIdx) in root.children"
                                            :key="child.id"
                                            class="af-cat-row af-cat-row--child"
                                            :class="{ 'af-cat-row--active': editingId === child.id }"
                                            @click="selectCategory(child)"
                                        >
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
                        </div>
                    </v-col>

                    <!-- Right Column: Add / Edit Form -->
                    <v-col cols="12" md="6">
                        <form class="af-cat-panel" @submit.prevent="submitCategory">
                            <h3 class="text-subtitle-1 font-weight-bold mb-3">
                                {{ editingId ? t('categories.edit_title') : t('categories.add_btn') }}
                            </h3>

                            <!-- Language Switcher Tabs -->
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
                                    @update:model-value="autoFillSlug"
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
                                        @input="slugManuallyEdited = true"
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
                    </v-col>
                </v-row>
            </div>
        </div>
    </v-dialog>
</template>

<style scoped>
.af-cat-modal {
    background: var(--af-bg-elevated, #09222c);
    color: var(--af-text-primary, #f6f3ea);
    border: 1px solid rgba(217, 164, 38, 0.24);
    border-radius: 18px;
    overflow: hidden;
    display: flex;
    flex-direction: column;
    max-height: 90vh;
}
.af-cat-modal__header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 16px 20px;
    border-bottom: 1px solid rgba(255, 255, 255, 0.08);
    background: var(--af-light-control-bg, rgba(5, 19, 25, 0.65));
}
.af-cat-modal__badge {
    width: 42px;
    height: 42px;
    border-radius: 12px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    background: rgba(217, 164, 38, 0.16);
    color: var(--af-amber-300);
}
.af-cat-modal__close {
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
.af-cat-modal__body {
    padding: 20px;
    overflow-y: auto;
}
.af-cat-panel {
    background: var(--af-light-control-bg, rgba(5, 19, 25, 0.5));
    border: 1px solid rgba(255, 255, 255, 0.08);
    border-radius: 14px;
    padding: 16px;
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
    border: 1px solid rgba(255, 255, 255, 0.07);
    background: rgba(255, 255, 255, 0.03);
    cursor: pointer;
    transition: border-color 0.15s ease, background 0.15s ease;
}
.af-cat-row:hover,
.af-cat-row--active {
    border-color: rgba(217, 164, 38, 0.55);
    background: rgba(217, 164, 38, 0.09);
}
.af-cat-children {
    margin-inline-start: 22px;
    margin-top: 6px;
    display: flex;
    flex-direction: column;
    gap: 6px;
}
.af-cat-Swatch,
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

