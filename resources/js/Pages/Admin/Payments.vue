<script setup>
import { ref, watch } from 'vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import { useDisplay } from 'vuetify';
const mdiAlertOutline = 'solar:danger-triangle-bold-duotone';
const mdiCheck = 'lucide:check';
const mdiClose = 'lucide:x';
const mdiDotsVertical = 'lucide:more-vertical';
const mdiUndoVariant = 'lucide:rotate-ccw';
import AppShell from '../../Layouts/AppShell.vue';
import StatCard from '../../Components/StatCard.vue';
import { formatMoney } from '../../utils/money';

const props = defineProps({
    payments: { type: Object, required: true },
    filters: { type: Object, required: true },
    statuses: { type: Array, default: () => [] },
    gateways: { type: Array, default: () => [] },
    summary: { type: Object, required: true },
    awaiting_transfer: { type: Number, default: 0 },
});
const { t } = useI18n();
const { smAndDown } = useDisplay();
const page = usePage();

const status = ref(props.filters.status);
const gateway = ref(props.filters.gateway);
function visit(extra = {}) {
    router.get('/admin/payments', { status: status.value || undefined, gateway: gateway.value || undefined, ...extra }, { preserveState: true, preserveScroll: true, replace: true });
}
watch([status, gateway], () => visit({ page: undefined }));

const headers = [
    { title: t('payments.invoice'), key: 'invoice', sortable: false },
    { title: t('payments.payer'), key: 'payer', sortable: false },
    { title: t('payments.gateway'), key: 'gateway', sortable: false },
    { title: t('common.status'), key: 'status', sortable: false },
    { title: t('payments.amount'), key: 'amount', sortable: false, align: 'end' },
    { title: t('common.actions'), key: 'actions', sortable: false, align: 'end' },
];
const color = { processing: 'warning', confirmed: 'success', failed: 'error', cancelled: 'default', partially_refunded: 'info', refunded: 'info' };
const date = (iso) => new Date(iso).toLocaleDateString(document.documentElement.lang, { day: 'numeric', month: 'short', year: 'numeric' });
const isPaid = (p) => ['confirmed', 'partially_refunded'].includes(p.status);

const confirmTransfer = (p) => router.post(`/admin/payments/${p.id}/confirm`, {}, { preserveScroll: true });
const reject = (p) => router.post(`/admin/payments/${p.id}/reject`, {}, { preserveScroll: true });

const refunding = ref(null);
const form = useForm({ amount: '', reason: '' });
function openRefund(p) {
    refunding.value = p;
    form.amount = ((p.amount_cents - p.refunded_cents) / 100).toFixed(2);
    form.reason = '';
}
const doRefund = () => form.post(`/admin/payments/${refunding.value.id}/refund`, { preserveScroll: true, onSuccess: () => (refunding.value = null) });
</script>

<template>
    <Head :title="t('payments.title')" />
    <AppShell :title="t('payments.title')">
        <h1 class="text-h5 font-weight-bold mb-1">{{ t('payments.title') }}</h1>
        <p class="text-body-2 text-medium-emphasis mb-6">{{ t('payments.subtitle') }}</p>

        <v-row class="mb-2">
            <v-col cols="12" sm="4"><StatCard :label="t('payments.awaiting')" :value="awaiting_transfer" tone="warning" /></v-col>
            <v-col cols="6" sm="4"><StatCard :label="t('payments.paid_count')" :value="summary.paid_count" tone="success" /></v-col>
            <v-col cols="6" sm="4"><StatCard :label="t('payments.net')" :value="formatMoney(summary.net_cents, summary.currency)" /></v-col>
        </v-row>

        <v-alert v-if="page.props.errors.billing" type="error" variant="tonal" class="mb-4" role="alert">{{ page.props.errors.billing }}</v-alert>

        <v-card class="pa-3 pa-sm-4 mb-4">
            <v-row dense>
                <v-col cols="6"><v-select v-model="status" :label="t('common.status')" :items="statuses.map((s) => ({ value: s, title: t(`pay.${s}`) }))" clearable hide-details /></v-col>
                <v-col cols="6"><v-select v-model="gateway" :label="t('payments.gateway')" :items="gateways.map((g) => ({ value: g, title: t(`gateway.${g}`) }))" clearable hide-details /></v-col>
            </v-row>
        </v-card>

        <v-card>
            <v-data-table-server
                :headers="headers"
                :items="payments.data"
                :items-length="payments.total"
                :page="payments.current_page"
                :items-per-page="payments.per_page"
                :items-per-page-options="[payments.per_page]"
                :mobile="smAndDown"
                mobile-breakpoint="sm"
                :no-data-text="t('common.no_data')"
                @update:page="(p) => visit({ page: p })"
            >
                <template #item.invoice="{ item }">
                    <div class="py-2">
                        <div class="font-weight-medium" dir="ltr" style="text-align: start">{{ item.invoice }}</div>
                        <div class="text-caption text-medium-emphasis">{{ date(item.created_at) }}</div>
                    </div>
                </template>
                <template #item.payer="{ item }">
                    {{ item.payer }}<div v-if="item.student !== item.payer" class="text-caption text-medium-emphasis">{{ item.student }}</div>
                </template>
                <template #item.gateway="{ item }">{{ t(`gateway.${item.gateway}`) }}</template>
                <template #item.status="{ item }">
                    <v-chip :color="color[item.status]" variant="tonal">{{ t(`pay.${item.status}`) }}</v-chip>
                    <div v-if="item.refunded_cents" class="text-caption text-medium-emphasis mt-1">{{ t('payments.refunded_amount', { amount: formatMoney(item.refunded_cents, item.currency) }) }}</div>
                    <div v-if="item.duplicate" class="text-caption text-error mt-1"><v-icon :icon="mdiAlertOutline" size="small" /> {{ t('payments.duplicate') }}</div>
                </template>
                <template #item.amount="{ item }">{{ formatMoney(item.amount_cents, item.currency) }}</template>
                <template #item.actions="{ item }">
                    <div class="d-flex justify-end ga-1">
                        <v-btn v-if="item.is_manual && item.status === 'processing'" color="primary" :prepend-icon="mdiCheck" @click="confirmTransfer(item)">{{ t('payments.confirm_transfer') }}</v-btn>
                        <v-menu v-if="(item.is_manual && item.status === 'processing') || isPaid(item)">
                            <template #activator="{ props: menu }"><v-btn v-bind="menu" icon variant="text" :aria-label="t('common.actions')"><v-icon :icon="mdiDotsVertical" /></v-btn></template>
                            <v-list density="comfortable" min-width="180">
                                <v-list-item v-if="item.is_manual && item.status === 'processing'" :prepend-icon="mdiClose" :title="t('payments.reject')" @click="reject(item)" />
                                <v-list-item v-if="isPaid(item)" :prepend-icon="mdiUndoVariant" :title="t('payments.refund')" @click="openRefund(item)" />
                            </v-list>
                        </v-menu>
                    </div>
                </template>
            </v-data-table-server>
        </v-card>

        <v-dialog :model-value="!!refunding" max-width="440" :fullscreen="$vuetify.display.xs" @update:model-value="refunding = null">
            <v-card class="pa-5 pa-sm-6">
                <h2 class="text-h6 font-weight-bold mb-1">{{ t('payments.refund') }} · {{ refunding?.invoice }}</h2>
                <p class="text-body-2 text-medium-emphasis mb-4">{{ t('payments.refund_help') }}</p>
                <v-form @submit.prevent="doRefund">
                    <v-text-field v-model="form.amount" type="number" step="0.01" min="0.01" :label="t('payments.refund_amount')" :error-messages="form.errors.amount" dir="ltr" autofocus class="mb-2" />
                    <v-text-field v-model="form.reason" :label="t('payments.refund_reason')" :error-messages="form.errors.reason" />
                    <div class="d-flex justify-end ga-2 mt-2">
                        <v-btn variant="text" @click="refunding = null">{{ t('common.cancel') }}</v-btn>
                        <v-btn type="submit" color="error" :loading="form.processing">{{ t('payments.refund') }}</v-btn>
                    </div>
                </v-form>
            </v-card>
        </v-dialog>
    </AppShell>
</template>
