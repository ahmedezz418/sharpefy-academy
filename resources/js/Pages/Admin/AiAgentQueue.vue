<script setup>
import { computed, reactive, ref } from 'vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import AppShell from '../../Layouts/AppShell.vue';
import AppCard from '../../Components/Design/AppCard.vue';
import AppButton from '../../Components/Design/AppButton.vue';

const props = defineProps({
    items: { type: Array, default: () => [] },
    filter: { type: String, default: 'all' },
    agentFilter: { type: String, default: '' },
    claudeConfigured: { type: Boolean, default: false },
    agents: { type: Object, default: () => ({}) },
    agentConfigs: { type: Array, default: () => [] },
    summary: { type: Object, default: () => ({ pending: 0, escalated: 0, red_alerts: 0, sent: 0 }) },
});

const page = usePage();
const loc = computed(() => (['ar', 'en', 'fr'].includes(page.props.locale) ? page.props.locale : 'en'));

const copy = computed(() => ({
    en: {
        title: 'AI Agent Review Queue (48h SLA)',
        subtitle: 'Human-in-the-loop validation for all SHARPEFY Academy Agent IA replies. Red alert triggers at 36h; billing, account, and minor cases bypass AI directly.',
        claudeOn: 'Claude API Connected · PII Scrubbing Active',
        claudeOff: 'Draft Mode (Add ASSISTANT_CLAUDE_KEY in .env to enable live Claude API) · PII Scrubbing Active',
        pending: 'Pending Review',
        redAlerts: 'Red Alert (>36h)',
        escalated: 'Escalated to Human',
        sent: 'Approved & Sent',
        testTitle: 'Test Agent IA Queue & Safety Escalation',
        testHint: 'Try a normal sprint submission (creates AI draft) or mention "refund" / "minor" (auto-escalates straight to human team with zero AI reply).',
        agentLabel: 'Agent IA',
        submissionLabel: 'Learner Submission',
        submitTest: 'Enqueue Test Submission',
        approveSend: 'Approve & Send to Learner',
        escalateBtn: 'Escalate to Human Team',
        empty: 'Queue is clear! No Agent IA drafts waiting for review.',
        redBadge: 'RED ALERT · >36h (48h MAX)',
        escalatedBadge: 'DIRECT TO HUMAN TEAM · NO AI REPLY',
    },
    fr: {
        title: 'File de validation Agent IA (SLA 48h)',
        subtitle: 'Validation humaine obligatoire avant envoi pour tous les Agents IA de SHARPEFY Academy. Alerte rouge à 36h ; argent, compte et mineurs routés directement à l’équipe.',
        claudeOn: 'Claude API connecté · Filtrage PII actif',
        claudeOff: 'Mode brouillon (Ajoutez ASSISTANT_CLAUDE_KEY dans .env pour activer Claude API) · Filtrage PII actif',
        pending: 'En attente',
        redAlerts: 'Alerte rouge (>36h)',
        escalated: 'Escaladés équipe humaine',
        sent: 'Validés et envoyés',
        testTitle: 'Tester la file Agent IA & l’escalade sécurité',
        testHint: 'Testez un rendu normal (brouillon IA) ou mentionnez « remboursement » / « mineur » (escalade directe vers l’équipe humaine sans réponse IA).',
        agentLabel: 'Agent IA',
        submissionLabel: 'Travail de l’apprenant',
        submitTest: 'Ajouter à la file',
        approveSend: 'Valider et envoyer',
        escalateBtn: 'Escalader à l’équipe',
        empty: 'Aucun brouillon en attente de validation.',
        redBadge: 'ALERTE ROUGE · >36h (48h MAX)',
        escalatedBadge: 'ÉQUIPE HUMAINE DIRECTE · SANS IA',
    },
    ar: {
        title: 'قائمة انتظار مراجعة وكلاء الذكاء الاصطناعي (48 ساعة)',
        subtitle: 'مراجعة واعتماد بشري إلزامي لكل ردود Agent IA في SHARPEFY Academy. تنبيه أحمر بعد 36 ساعة، وتحويل فوري للفريق البشري في حالات المال والحساب والقاصرين.',
        claudeOn: 'مرتبط بـ Claude API · تنقية البيانات الحساسة مفعّلة',
        claudeOff: 'وضع المسودة (أضف ASSISTANT_CLAUDE_KEY في .env لتفعيل Claude API) · تنقية البيانات مفعّلة',
        pending: 'بانتظار المراجعة',
        redAlerts: 'تنبيه أحمر (+36 ساعة)',
        escalated: 'محوّل للفريق البشري',
        sent: 'تم الاعتماد والإرسال',
        testTitle: 'اختبار دورة Agent IA والتحويل التلقائي للفريق',
        testHint: 'جرّب إرسال عمل تدريبي عادي (يجهّز الوكيل مسودة رد) أو اكتب «فاتورة / استرداد / قاصر» للتحقق من التحويل الفوري للفريق البشري بدون رد آلي.',
        agentLabel: 'الوكيل (Agent IA)',
        submissionLabel: 'عمل / رسالة المتعلم',
        submitTest: 'إدخال في قائمة الانتظار',
        approveSend: 'اعتماد وإرسال للمتعلم',
        escalateBtn: 'تحويل مباشر للفريق البشري',
        empty: 'قائمة الانتظار فارغة حالياً.',
        redBadge: 'تنبيه أحمر · تجاوز 36 ساعة (الحد 48 ساعة)',
        escalatedBadge: 'محوّل للفريق البشري مباشرة · بدون رد AI',
    },
}[loc.value]));

const drafts = reactive({});
for (const item of props.items) {
    drafts[item.id] = item.final_reply || item.ai_draft || '';
}

const testForm = useForm({
    agent_name: 'Orion',
    submission: '',
});

const agentNames = computed(() => Object.keys(props.agents || { Orion: {}, Mira: {}, Lyra: {}, Atlas: {} }));
const busyId = ref(null);
const activeTab = ref('queue');
const savingAgentId = ref(null);
const configEdits = reactive({});
for (const cfg of props.agentConfigs || []) {
    configEdits[cfg.id] = {
        enabled: !!cfg.enabled,
        auto_send_simple: !!cfg.auto_send_simple,
        system_prompt: cfg.system_prompt || '',
    };
}

function saveAgentConfig(cfg) {
    savingAgentId.value = cfg.id;
    router.post(
        `/admin/ai-queue/agents/${cfg.id}`,
        configEdits[cfg.id],
        {
            preserveScroll: true,
            onFinish: () => {
                savingAgentId.value = null;
            },
        }
    );
}

function setAgentFilter(agent) {
    const params = {};
    if (props.filter && props.filter !== 'all') params.status = props.filter;
    if (agent) params.agent = agent;
    router.get('/admin/ai-queue', params, { preserveState: true });
}

function submitTest() {
    testForm.post('/admin/ai-queue/test-draft', {
        preserveScroll: true,
        onSuccess: () => {
            testForm.reset('submission');
            router.reload({ only: ['items', 'summary'] });
        },
    });
}

function approveItem(item) {
    busyId.value = item.id;
    router.post(
        `/admin/ai-queue/${item.id}/approve`,
        { final_reply: drafts[item.id] ?? item.ai_draft ?? '' },
        {
            preserveScroll: true,
            onFinish: () => {
                busyId.value = null;
            },
        }
    );
}

function setFilter(status) {
    router.get('/admin/ai-queue', status === 'all' ? {} : { status }, { preserveState: true });
}
</script>

<template>
    <Head :title="copy.title" />
    <AppShell :title="copy.title">
        <div class="d-flex flex-wrap align-center justify-space-between ga-3 mb-5">
            <div>
                <h1 class="text-h5 font-weight-bold mb-1">{{ copy.title }}</h1>
                <p class="text-body-2 text-medium-emphasis mb-0">{{ copy.subtitle }}</p>
            </div>
            <v-chip :color="claudeConfigured ? 'success' : 'primary'" variant="tonal" size="small">
                {{ claudeConfigured ? copy.claudeOn : copy.claudeOff }}
            </v-chip>
        </div>

        <!-- SLA & Queue KPIs -->
        <v-row class="mb-4">
            <v-col cols="6" md="3">
                <v-card class="pa-4 cursor-pointer" @click="setFilter('pending_review')">
                    <div class="text-caption text-medium-emphasis">{{ copy.pending }}</div>
                    <div class="text-h4 font-weight-bold text-primary">{{ summary.pending }}</div>
                </v-card>
            </v-col>
            <v-col cols="6" md="3">
                <v-card class="pa-4" :style="summary.red_alerts > 0 ? 'border-color: #FF4D6D !important;' : ''">
                    <div class="text-caption text-medium-emphasis">{{ copy.redAlerts }}</div>
                    <div class="text-h4 font-weight-bold" :class="summary.red_alerts > 0 ? 'text-error' : ''">
                        {{ summary.red_alerts }}
                    </div>
                </v-card>
            </v-col>
            <v-col cols="6" md="3">
                <v-card class="pa-4 cursor-pointer" @click="setFilter('escalated_human')">
                    <div class="text-caption text-medium-emphasis">{{ copy.escalated }}</div>
                    <div class="text-h4 font-weight-bold text-warning">{{ summary.escalated }}</div>
                </v-card>
            </v-col>
            <v-col cols="6" md="3">
                <v-card class="pa-4 cursor-pointer" @click="setFilter('approved_sent')">
                    <div class="text-caption text-medium-emphasis">{{ copy.sent }}</div>
                    <div class="text-h4 font-weight-bold text-success">{{ summary.sent }}</div>
                </v-card>
            </v-col>
        </v-row>

        <!-- Section Switcher: Queue vs 15 Agents Configuration -->
        <div class="d-flex flex-wrap ga-2 mb-5">
            <v-btn :color="activeTab === 'queue' ? 'primary' : undefined" :variant="activeTab === 'queue' ? 'flat' : 'tonal'" @click="activeTab = 'queue'">
                {{ loc === 'fr' ? 'File de validation (48h)' : 'Review Queue (48h)' }}
            </v-btn>
            <v-btn :color="activeTab === 'agents' ? 'primary' : undefined" :variant="activeTab === 'agents' ? 'flat' : 'tonal'" @click="activeTab = 'agents'">
                {{ loc === 'fr' ? `Configuration des Agents IA (${agentConfigs.length})` : `AI Agents Configuration (${agentConfigs.length})` }}
            </v-btn>
        </div>

        <div v-if="activeTab === 'agents'" class="d-flex flex-column ga-4 mb-6">
            <v-card v-for="cfg in agentConfigs" :key="cfg.id" class="pa-5">
                <div class="d-flex flex-wrap align-center justify-space-between ga-3 mb-3">
                    <div class="d-flex align-center flex-wrap ga-2">
                        <v-chip :color="cfg.enabled ? 'primary' : 'default'" variant="flat" size="small" dir="ltr">
                            {{ cfg.name }} · Agent IA
                        </v-chip>
                        <span class="font-weight-bold">{{ cfg.pole_label }}</span>
                        <v-chip v-if="cfg.role_type === 'upcoming_pole'" size="x-small" variant="tonal" color="warning">
                            {{ loc === 'fr' ? 'Prochainement' : 'Coming soon' }}
                        </v-chip>
                    </div>
                    <div class="d-flex align-center flex-wrap ga-4">
                        <v-switch
                            v-model="configEdits[cfg.id].enabled"
                            :label="loc === 'fr' ? 'Actif' : 'Enabled'"
                            color="success"
                            density="compact"
                            hide-details
                        />
                        <v-switch
                            v-model="configEdits[cfg.id].auto_send_simple"
                            :label="loc === 'fr' ? 'Envoi direct retours simples' : 'Auto-send simple replies'"
                            color="primary"
                            density="compact"
                            hide-details
                        />
                    </div>
                </div>
                <v-textarea
                    v-model="configEdits[cfg.id].system_prompt"
                    :label="loc === 'fr' ? 'Instructions système (Section 8 — modifiable sans toucher au code)' : 'System prompt (Section 8 — editable without code)'"
                    rows="5"
                    variant="outlined"
                    density="compact"
                />
                <div class="d-flex justify-end mt-2">
                    <AppButton variant="gold" :loading="savingAgentId === cfg.id" @click="saveAgentConfig(cfg)">
                        {{ loc === 'fr' ? 'Enregistrer' : 'Save Agent' }}
                    </AppButton>
                </div>
            </v-card>
        </div>

        <template v-if="activeTab === 'queue'">
        <!-- Filter by Agent -->
        <div class="d-flex flex-wrap align-center ga-2 mb-4">
            <v-chip size="small" :variant="!agentFilter ? 'flat' : 'tonal'" color="primary" @click="setAgentFilter('')">
                {{ loc === 'fr' ? 'Tous les agents' : 'All agents' }}
            </v-chip>
            <v-chip
                v-for="name in agentNames"
                :key="name"
                size="small"
                :variant="agentFilter === name ? 'flat' : 'tonal'"
                color="primary"
                @click="setAgentFilter(name)"
            >
                {{ name }}
            </v-chip>
        </div>

        <!-- Test / Enqueue Sandbox -->
        <AppCard :title="copy.testTitle" :subtitle="copy.testHint" class="mb-6">
            <form @submit.prevent="submitTest">
                <v-row dense>
                    <v-col cols="12" md="3">
                        <v-select
                            v-model="testForm.agent_name"
                            :items="agentNames"
                            :item-title="(n) => `${n} · Agent IA`"
                            :item-value="(n) => n"
                            :label="copy.agentLabel"
                        />
                    </v-col>
                    <v-col cols="12" md="7">
                        <v-text-field
                            v-model="testForm.submission"
                            :label="copy.submissionLabel"
                            placeholder="e.g. Sprint 1 deliverable: built the API endpoint for DAI-GEN-I-F0001..."
                            required
                        />
                    </v-col>
                    <v-col cols="12" md="2" class="d-flex align-start">
                        <AppButton variant="gold" type="submit" :loading="testForm.processing" class="w-100">
                            {{ copy.submitTest }}
                        </AppButton>
                    </v-col>
                </v-row>
            </form>
        </AppCard>

        <!-- Queue List -->
        <div v-if="!items.length" class="pa-8 text-center text-medium-emphasis">
            {{ copy.empty }}
        </div>

        <div v-else class="d-flex flex-column ga-4">
            <v-card
                v-for="item in items"
                :key="item.id"
                class="pa-5"
                :style="item.red_alert ? 'border: 2px solid #FF4D6D !important;' : ''"
            >
                <div class="d-flex flex-wrap align-center justify-space-between ga-2 mb-3">
                    <div class="d-flex align-center flex-wrap ga-2">
                        <v-chip color="primary" variant="flat" size="small" dir="ltr">
                            {{ item.agent_name }} · Agent IA
                        </v-chip>
                        <span class="font-weight-bold">{{ item.learner_name }}</span>
                        <v-chip v-if="item.red_alert" color="error" variant="flat" size="small">
                            {{ copy.redBadge }}
                        </v-chip>
                        <v-chip v-if="item.status === 'escalated_human'" color="warning" variant="tonal" size="small">
                            {{ copy.escalatedBadge }} ({{ item.escalation_reason }})
                        </v-chip>
                        <v-chip v-else-if="item.status === 'approved_sent'" color="success" variant="tonal" size="small">
                            ✓ {{ copy.sent }}
                        </v-chip>
                    </div>
                    <span class="text-caption text-medium-emphasis numeric">
                        {{ item.hours_elapsed }}h / 48h SLA
                    </span>
                </div>

                <div class="pa-3 rounded-lg mb-3" style="background: rgba(255,255,255,0.04); border: 1px solid var(--af-border);">
                    <div class="text-caption text-medium-emphasis mb-1">{{ copy.submissionLabel }}</div>
                    <div class="text-body-2">{{ item.submission_summary }}</div>
                    <a v-if="item.attachment_url" :href="item.attachment_url" target="_blank" rel="noopener">{{ loc==='fr'?'Voir le rendu joint':'View attached work' }}</a>
                </div>

                <v-textarea
                    v-model="drafts[item.id]"
                    :label="`${item.agent_name} · Agent IA — Draft / Human Reply`"
                    rows="4"
                    :disabled="item.status === 'approved_sent'"
                />

                <div v-if="item.status !== 'approved_sent'" class="d-flex flex-wrap justify-end ga-2 mt-2">
                    <AppButton
                        variant="gold"
                        :loading="busyId === item.id"
                        @click="approveItem(item)"
                    >
                        {{ copy.approveSend }}
                    </AppButton>
                </div>
                <div v-else-if="item.reviewer_name" class="text-caption text-medium-emphasis mt-2">
                    {{ loc === 'fr' ? 'Validé par' : 'Approved by' }} : {{ item.reviewer_name }}
                </div>
            </v-card>
        </div>
        </template>
    </AppShell>
</template>
