<script setup>
import { computed, ref, watch } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import AppDrawer from '../Design/AppDrawer.vue';
import AppIcon from '../Design/AppIcon.vue';
import AppButton from '../Design/AppButton.vue';
import AppSkeleton from '../Design/AppSkeleton.vue';
import {
    fetchAssistantState,
    fetchConversation,
    streamAssistantPrompt,
    updateAssistantConsent,
} from '../../adapters/assistantAdapter';

const props = defineProps({
    modelValue: { type: Boolean, default: false },
});
const emit = defineEmits(['update:modelValue']);

const page = usePage();
const { t } = useI18n();

const loading = ref(false);
const streaming = ref(false);
const errorMsg = ref('');
const copiedIdx = ref(-1);

const state = ref({
    available: true,
    consented: false,
    consent_version: '2026-11',
    tools: ['explain_screen', 'find_setting'],
    conversations: [],
});

const selectedTool = ref('explain_screen');
const promptText = ref('');
const sourceLocale = ref('ar');
const targetLocale = ref('en');
const conversationId = ref(null);
const turns = ref([]);

const currentScreenKey = computed(() => {
    const path = (page.url || '/').split('?')[0];
    if (path.startsWith('/admin/programs')) return 'programs';
    if (path.startsWith('/admin/users')) return 'people';
    if (path.startsWith('/admin/payments')) return 'payments';
    if (path.startsWith('/admin/forms')) return 'forms';
    if (path.startsWith('/teaching/content')) return 'content';
    if (path.startsWith('/teaching/sessions')) return 'sessions';
    if (path.startsWith('/teaching/assignments')) return 'assignments';
    if (path.startsWith('/admin')) return 'admin_dashboard';
    if (path.startsWith('/teacher')) return 'teacher_dashboard';
    if (path.startsWith('/guardian')) return 'guardian_dashboard';
    return 'student_dashboard';
});

const toolMeta = {
    explain_screen: {
        icon: 'solar:question-circle-bold-duotone',
        labelKey: 'assistant.tool_explain_screen',
    },
    find_setting: {
        icon: 'solar:compass-bold-duotone',
        labelKey: 'assistant.tool_find_setting',
    },
    draft_description: {
        icon: 'solar:pen-new-square-bold-duotone',
        labelKey: 'assistant.tool_draft_description',
    },
    translate_draft: {
        icon: 'solar:global-bold-duotone',
        labelKey: 'assistant.tool_translate_draft',
    },
};

async function loadAssistant() {
    loading.value = true;
    errorMsg.value = '';
    try {
        const data = await fetchAssistantState();
        state.value = data;
        if (data.tools?.length && !data.tools.includes(selectedTool.value)) {
            selectedTool.value = data.tools[0];
        }
        if (data.conversations?.length && !conversationId.value) {
            const firstId = data.conversations[0].id;
            const conv = await fetchConversation(firstId);
            conversationId.value = conv.id;
            turns.value = conv.turns || [];
        }
    } catch (e) {
        errorMsg.value = e.message || t('redesign.assistant_off');
    } finally {
        loading.value = false;
    }
}

watch(
    () => props.modelValue,
    (open) => {
        if (open) loadAssistant();
    },
);

async function setConsent(accepted) {
    loading.value = true;
    errorMsg.value = '';
    try {
        const res = await updateAssistantConsent(accepted, state.value.consent_version);
        state.value.consented = res.consented;
    } catch (e) {
        errorMsg.value = e.message || t('redesign.consent_required');
    } finally {
        loading.value = false;
    }
}

function startNewChat() {
    conversationId.value = null;
    turns.value = [];
    errorMsg.value = '';
}

async function sendPrompt() {
    if (streaming.value) return;
    errorMsg.value = '';
    streaming.value = true;

    const userLabel =
        promptText.value.trim() || t(toolMeta[selectedTool.value]?.labelKey || 'assistant.tool_explain_screen');
    turns.value.push({ role: 'user', tool: selectedTool.value, text: userLabel });
    const assistantTurn = { role: 'assistant', tool: selectedTool.value, text: '', streaming: true };
    turns.value.push(assistantTurn);
    const activeTurn = turns.value[turns.value.length - 1];

    const payload = {
        tool: selectedTool.value,
        text: promptText.value.trim() || undefined,
        screen: currentScreenKey.value,
        conversation_id: conversationId.value || undefined,
        ...(selectedTool.value === 'translate_draft'
            ? { source_locale: sourceLocale.value, target_locale: targetLocale.value }
            : {}),
    };

    try {
        await streamAssistantPrompt(payload, {
            onDelta(chunk) {
                activeTurn.text += chunk;
            },
            onDone(donePayload) {
                activeTurn.streaming = false;
                if (donePayload?.conversation_id) {
                    conversationId.value = donePayload.conversation_id;
                }
            },
        });
        promptText.value = '';
    } catch (e) {
        activeTurn.streaming = false;
        turns.value.pop();
        errorMsg.value = e.message || t('redesign.invalid');
    } finally {
        streaming.value = false;
    }
}

async function copyTurn(text, idx) {
    copiedIdx.value = idx;
    try {
        await navigator.clipboard.writeText(text);
    } catch {
        // Ignore clipboard errors
    }
    setTimeout(() => {
        if (copiedIdx.value === idx) copiedIdx.value = -1;
    }, 1600);
}

function insertIntoActiveField(text) {
    const active = document.querySelector('textarea:not(.af-assistant__textarea), input[type="text"]:not([readonly])');
    if (!active) {
        copyTurn(text, -2);
        return;
    }
    active.value = text;
    active.dispatchEvent(new Event('input', { bubbles: true }));
    active.focus();
}
</script>

<template>
    <AppDrawer
        :model-value="modelValue"
        :title="t('assistant.title')"
        :subtitle="t('assistant.subtitle')"
        icon="solar:magic-stick-3-bold-duotone"
        :width="460"
        @update:model-value="emit('update:modelValue', $event)"
    >
        <div class="af-assistant">
            <!-- Privacy Guard Status Pill -->
            <div class="af-assistant__privacy-bar">
                <AppIcon name="solar:shield-check-bold-duotone" :size="18" tone="gold" />
                <span>{{ t('assistant.privacy_badge') }}</span>
            </div>

            <AppSkeleton v-if="loading" variant="card" :count="2" />

            <!-- Off State -->
            <div v-else-if="!state.available" class="af-assistant__notice af-assistant__notice--off" role="status">
                <AppIcon name="solar:lock-bold-duotone" :size="26" tone="gold" />
                <p class="mb-0">{{ t('redesign.assistant_off') }}</p>
            </div>

            <!-- Per-User Consent Gate -->
            <div v-else-if="!state.consented" class="af-assistant__consent">
                <div class="af-assistant__consent-head">
                    <AppIcon name="solar:shield-check-bold-duotone" :size="28" tone="gold" />
                    <h3 class="af-assistant__consent-title">{{ t('assistant.consent_title') }}</h3>
                </div>
                <p class="af-assistant__consent-body">{{ t('assistant.consent_body') }}</p>
                <AppButton
                    variant="gold"
                    block
                    icon="solar:check-circle-bold-duotone"
                    @click="setConsent(true)"
                >
                    {{ t('assistant.consent_accept') }}
                </AppButton>
            </div>

            <!-- Active Assistant Experience -->
            <template v-else>
                <!-- Suggested Tool Chips -->
                <div class="af-assistant__tools">
                    <button
                        v-for="toolKey in state.tools"
                        :key="toolKey"
                        type="button"
                        class="af-assistant__tool-chip"
                        :class="{ 'is-active': selectedTool === toolKey }"
                        @click="selectedTool = toolKey"
                    >
                        <AppIcon
                            :name="toolMeta[toolKey]?.icon || 'solar:stars-bold-duotone'"
                            :size="16"
                            :tone="selectedTool === toolKey ? 'inherit' : 'gold'"
                        />
                        <span>{{ t(toolMeta[toolKey]?.labelKey || 'assistant.tool_explain_screen') }}</span>
                    </button>
                </div>

                <!-- Language Pair Selector when Translate Draft is chosen -->
                <div v-if="selectedTool === 'translate_draft'" class="af-assistant__locales">
                    <select v-model="sourceLocale" class="af-assistant__locale-select">
                        <option value="ar">العربية (AR)</option>
                        <option value="en">English (EN)</option>
                        <option value="fr">Français (FR)</option>
                    </select>
                    <AppIcon name="lucide:arrow-right" :size="16" tone="gold" />
                    <select v-model="targetLocale" class="af-assistant__locale-select">
                        <option value="en">English (EN)</option>
                        <option value="fr">Français (FR)</option>
                        <option value="ar">العربية (AR)</option>
                    </select>
                </div>

                <!-- Conversation Stream -->
                <div class="af-assistant__thread" role="log" aria-live="polite">
                    <div v-if="!turns.length" class="af-assistant__welcome">
                        <AppIcon name="solar:stars-bold-duotone" :size="30" tone="gold" animated="float" />
                        <p class="mb-0">{{ t('redesign.screen_help') }}</p>
                    </div>

                    <article
                        v-for="(turn, idx) in turns"
                        :key="idx"
                        class="af-assistant__msg"
                        :class="`af-assistant__msg--${turn.role}`"
                    >
                        <div class="af-assistant__msg-body">{{ turn.text }}</div>
                        <div v-if="turn.role === 'assistant' && !turn.streaming" class="af-assistant__msg-actions">
                            <button type="button" class="af-assistant__mini-btn" @click="copyTurn(turn.text, idx)">
                                <AppIcon name="solar:copy-bold-duotone" :size="14" tone="gold" />
                                <span>{{ copiedIdx === idx ? t('design.copied') : t('assistant.copy_reply') }}</span>
                            </button>
                            <button type="button" class="af-assistant__mini-btn" @click="insertIntoActiveField(turn.text)">
                                <AppIcon name="solar:pen-new-square-bold-duotone" :size="14" tone="gold" />
                                <span>{{ t('assistant.insert_reply') }}</span>
                            </button>
                        </div>
                    </article>
                </div>

                <p v-if="errorMsg" class="af-assistant__error" role="alert">{{ errorMsg }}</p>

                <!-- Composer -->
                <form class="af-assistant__composer" @submit.prevent="sendPrompt">
                    <textarea
                        v-model="promptText"
                        rows="3"
                        class="af-assistant__textarea"
                        :placeholder="t('assistant.input_placeholder')"
                    />
                    <div class="af-assistant__composer-actions">
                        <div class="d-flex align-center ga-2">
                            <button type="button" class="af-assistant__link-btn" @click="startNewChat">
                                {{ t('assistant.new_chat') }}
                            </button>
                            <button type="button" class="af-assistant__link-btn" @click="setConsent(false)">
                                {{ t('assistant.consent_revoke') }}
                            </button>
                        </div>
                        <AppButton
                            type="submit"
                            variant="gold"
                            size="sm"
                            icon="solar:magic-stick-3-bold-duotone"
                            :loading="streaming"
                        >
                            {{ t('assistant.send_btn') }}
                        </AppButton>
                    </div>
                </form>
            </template>
        </div>
    </AppDrawer>
</template>

<style scoped>
.af-assistant {
    display: flex;
    flex-direction: column;
    gap: 16px;
    min-block-size: 100%;
}

.af-assistant__privacy-bar {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 10px 14px;
    border-radius: var(--r-md, 16px);
    background: rgba(242, 189, 104, 0.10);
    border: 1px solid rgba(242, 189, 104, 0.28);
    font-size: 0.78rem;
    font-weight: 700;
    color: var(--af-amber-300);
}

.af-assistant__notice,
.af-assistant__consent {
    display: flex;
    flex-direction: column;
    gap: 14px;
    padding: 20px;
    border-radius: var(--r-lg, 20px);
    background: rgba(255, 255, 255, 0.04);
    border: 1px solid var(--af-border);
}

.af-assistant__consent-head {
    display: flex;
    align-items: center;
    gap: 10px;
}

.af-assistant__consent-title {
    margin: 0;
    font-family: var(--font-display);
    font-size: 1.02rem;
    font-weight: 800;
}

.af-assistant__consent-body {
    margin: 0;
    font-size: 0.88rem;
    line-height: 1.65;
    color: var(--af-text-muted);
}

.af-assistant__tools {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}

.af-assistant__tool-chip {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    min-block-size: 40px;
    padding: 6px 13px;
    border-radius: var(--r-pill);
    border: 1px solid var(--af-border);
    background: rgba(255, 255, 255, 0.05);
    color: var(--af-text);
    font-family: var(--font-display);
    font-size: 0.78rem;
    font-weight: 700;
    cursor: pointer;
    transition: all var(--dur-fast) var(--ease-out);
}

.af-assistant__tool-chip.is-active {
    background: var(--grad-gold);
    border-color: transparent;
    color: var(--petrol-950);
}

.af-assistant__locales {
    display: flex;
    align-items: center;
    gap: 10px;
}

.af-assistant__locale-select {
    flex: 1;
    min-block-size: 44px;
    padding: 8px 12px;
    border-radius: 12px;
    border: 1px solid var(--af-border);
    background: var(--af-light-control-bg, rgba(4, 15, 21, 0.75));
    color: var(--af-text);
    font-size: 16px;
    font-weight: 600;
}

.af-assistant__thread {
    display: flex;
    flex-direction: column;
    gap: 12px;
    min-block-size: 220px;
    max-block-size: 360px;
    overflow-y: auto;
    padding: 14px;
    border-radius: var(--r-lg, 20px);
    background: var(--af-light-control-bg, rgba(2, 9, 13, 0.45));
    border: 1px solid var(--af-border);
}

.af-assistant__welcome {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    text-align: center;
    gap: 10px;
    margin: auto;
    padding: 20px;
    color: var(--af-text-muted);
    font-size: 0.88rem;
}

.af-assistant__msg {
    padding: 12px 14px;
    border-radius: 16px;
    font-size: 0.88rem;
    line-height: 1.65;
    white-space: pre-wrap;
    overflow-wrap: anywhere;
}

.af-assistant__msg--user {
    align-self: flex-end;
    max-inline-size: 86%;
    background: rgba(242, 189, 104, 0.16);
    border: 1px solid rgba(242, 189, 104, 0.35);
    color: var(--af-text);
}

.af-assistant__msg--assistant {
    align-self: flex-start;
    inline-size: 100%;
    background: var(--af-light-control-bg, rgba(15, 41, 55, 0.85));
    border: 1px solid var(--af-border);
    color: var(--af-text);
}

.af-assistant__msg-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin-block-start: 10px;
    padding-block-start: 8px;
    border-block-start: 1px solid rgba(255, 255, 255, 0.08);
}

.af-assistant__mini-btn {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    min-block-size: 32px;
    padding: 4px 10px;
    border-radius: var(--r-pill);
    border: 1px solid rgba(242, 189, 104, 0.28);
    background: rgba(242, 189, 104, 0.08);
    color: var(--af-amber-300);
    font-size: 0.74rem;
    font-weight: 700;
    cursor: pointer;
}

.af-assistant__error {
    margin: 0;
    padding: 10px 12px;
    border-radius: 12px;
    background: rgba(179, 38, 30, 0.22);
    border: 1px solid var(--af-error);
    color: var(--af-error);
    font-size: 0.82rem;
    font-weight: 600;
}

.af-assistant__composer {
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.af-assistant__textarea {
    inline-size: 100%;
    padding: 12px 14px;
    border-radius: var(--r-md, 16px);
    border: 1px solid var(--af-border);
    background: var(--af-light-control-bg, rgba(4, 15, 21, 0.72));
    color: var(--af-text);
    font: inherit;
    font-size: 16px;
    resize: vertical;
    box-sizing: border-box;
}

.af-assistant__composer-actions {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
}

.af-assistant__link-btn {
    min-block-size: 36px;
    padding: 4px 8px;
    border: 0;
    background: transparent;
    color: var(--af-text-muted);
    font-size: 0.76rem;
    font-weight: 600;
    text-decoration: underline;
    cursor: pointer;
}
</style>
