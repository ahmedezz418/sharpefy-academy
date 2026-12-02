<script setup>
import { ref } from 'vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
const mdiBankOutline = 'solar:buildings-2-bold-duotone';
const mdiCreditCardOutline = 'solar:card-bold-duotone';
const mdiPrinterOutline = 'solar:printer-bold-duotone';
const mdiTicketPercentOutline = 'solar:ticket-bold-duotone';
import AppShell from '../../Layouts/AppShell.vue';
import { formatDate, pick } from '../../utils/format';
import { formatMoney } from '../../utils/money';

defineProps({ invoices: { type: Array, default: () => [] }, gateways: { type: Array, default: () => [] } });
const { t } = useI18n();
const page = usePage();

const chooser = ref(null);   // the invoice whose payment-method dialog is open
const codeFor = ref(null);   // the invoice whose code field is open
const busy = ref(null);
const codeForm = useForm({ code: '' });

function pay(invoice, gateway) {
    busy.value = gateway;
    router.post(`/billing/${invoice.id}/pay`, { gateway }, {
        preserveScroll: true,
        onFinish: () => { busy.value = null; chooser.value = null; },
    });
}
function applyCode(invoice) {
    codeForm.post(`/billing/${invoice.id}/coupon`, { preserveScroll: true, onSuccess: () => { codeForm.reset(); codeFor.value = null; } });
}
const icon = (g) => (g === 'bank_transfer' ? mdiBankOutline : mdiCreditCardOutline);
const statusColor = { open: 'warning', paid: 'success', void: 'default' };
</script>

<template>
    <Head :title="t('billing.title')" />
    <AppShell :title="t('nav.billing')">
        <h1 class="text-h5 font-weight-bold mb-1">{{ t('billing.title') }}</h1>
        <p class="text-body-2 text-medium-emphasis mb-6">{{ t('billing.subtitle') }}</p>

        <v-alert v-if="page.props.errors.billing" type="error" variant="tonal" class="mb-4" role="alert">{{ page.props.errors.billing }}</v-alert>

        <v-card v-if="!invoices.length" class="pa-8 text-center"><p class="text-body-1 text-medium-emphasis">{{ t('billing.empty') }}</p></v-card>

        <v-row v-else>
            <v-col v-for="inv in invoices" :key="inv.id" cols="12" lg="6">
                <v-card class="pa-5 pa-sm-6 h-100">
                    <div class="d-flex align-start justify-space-between ga-3 mb-2">
                        <div class="min-w-0">
                            <div class="text-body-2 text-medium-emphasis" dir="ltr" style="text-align: start">{{ inv.number }}</div>
                            <h2 class="text-subtitle-1 font-weight-bold text-wrap">{{ pick(inv.program) }}</h2>
                            <div class="text-body-2 text-medium-emphasis text-wrap">{{ inv.student }} · {{ inv.cohort }}</div>
                        </div>
                        <v-chip :color="statusColor[inv.status]" variant="tonal">{{ t(`invoice.${inv.status}`) }}</v-chip>
                    </div>

                    <div class="text-body-2 mb-3">
                        {{ t('billing.period') }}: {{ formatDate(inv.period_start) }} – {{ formatDate(inv.period_end) }}
                        · {{ t('billing.sessions', { n: inv.sessions_count }) }}
                    </div>

                    <div class="d-flex justify-space-between text-body-2"><span>{{ t('billing.subtotal') }}</span><span>{{ formatMoney(inv.subtotal_cents, inv.currency) }}</span></div>
                    <div v-if="inv.discount_cents" class="d-flex justify-space-between text-body-2 text-success"><span>{{ t('billing.discount') }}</span><span>− {{ formatMoney(inv.discount_cents, inv.currency) }}</span></div>
                    <div class="d-flex justify-space-between text-h6 font-weight-bold mt-1 mb-4"><span>{{ t('billing.total') }}</span><span>{{ formatMoney(inv.amount_cents, inv.currency) }}</span></div>

                    <v-alert v-if="inv.pending_payment?.instructions" type="info" variant="tonal" density="comfortable" class="mb-4">
                        <div class="font-weight-bold mb-1">{{ t('billing.transfer_title') }}</div>
                        <dl class="text-body-2 mb-2">
                            <div><dt class="d-inline text-medium-emphasis">{{ t('billing.account_name') }}: </dt><dd class="d-inline">{{ inv.pending_payment.instructions.account_name }}</dd></div>
                            <div><dt class="d-inline text-medium-emphasis">{{ t('billing.iban') }}: </dt><dd class="d-inline" dir="ltr">{{ inv.pending_payment.instructions.iban }}</dd></div>
                            <div v-if="inv.pending_payment.instructions.bic"><dt class="d-inline text-medium-emphasis">{{ t('billing.bic') }}: </dt><dd class="d-inline" dir="ltr">{{ inv.pending_payment.instructions.bic }}</dd></div>
                            <div><dt class="d-inline text-medium-emphasis">{{ t('billing.reference') }}: </dt><dd class="d-inline font-weight-bold" dir="ltr">{{ inv.pending_payment.instructions.reference }}</dd></div>
                            <div><dt class="d-inline text-medium-emphasis">{{ t('billing.amount_to_send') }}: </dt><dd class="d-inline">{{ formatMoney(inv.pending_payment.instructions.amount_cents, inv.currency) }}</dd></div>
                        </dl>
                        <div class="text-body-2">{{ t('billing.transfer_note') }}</div>
                    </v-alert>

                    <div class="d-flex ga-2 flex-wrap">
                        <v-btn v-if="inv.status === 'open'" color="primary" @click="chooser = inv">{{ t('billing.pay') }}</v-btn>
                        <v-btn v-if="inv.status === 'open' && !inv.has_coupon && !inv.pending_payment" variant="text" :prepend-icon="mdiTicketPercentOutline" @click="codeFor = inv">{{ t('billing.have_code') }}</v-btn>
                        <v-btn variant="text" :prepend-icon="mdiPrinterOutline" :href="`/billing/${inv.id}`" target="_blank" rel="noopener">{{ t('billing.view') }}</v-btn>
                    </div>
                </v-card>
            </v-col>
        </v-row>

        <v-dialog :model-value="!!chooser" max-width="440" :fullscreen="$vuetify.display.xs" @update:model-value="chooser = null">
            <v-card class="pa-5 pa-sm-6">
                <h2 class="text-h6 font-weight-bold mb-4">{{ t('billing.choose') }}</h2>
                <p v-if="!gateways.length" class="text-body-2 text-medium-emphasis">{{ t('billing.no_methods') }}</p>
                <div class="d-flex flex-column ga-2">
                    <v-btn v-for="g in gateways" :key="g" variant="outlined" size="large" block :prepend-icon="icon(g)" :loading="busy === g" @click="pay(chooser, g)">{{ t(`gateway.${g}`) }}</v-btn>
                </div>
                <div class="d-flex justify-end mt-4"><v-btn variant="text" @click="chooser = null">{{ t('common.cancel') }}</v-btn></div>
            </v-card>
        </v-dialog>

        <v-dialog :model-value="!!codeFor" max-width="420" @update:model-value="codeFor = null">
            <v-card class="pa-5 pa-sm-6">
                <h2 class="text-h6 font-weight-bold mb-4">{{ t('billing.have_code') }}</h2>
                <v-form @submit.prevent="applyCode(codeFor)">
                    <v-text-field v-model="codeForm.code" :label="t('billing.code')" autocapitalize="characters" autocomplete="off" dir="ltr" autofocus />
                    <div class="d-flex justify-end ga-2">
                        <v-btn variant="text" @click="codeFor = null">{{ t('common.cancel') }}</v-btn>
                        <v-btn type="submit" color="primary" :loading="codeForm.processing">{{ t('billing.apply') }}</v-btn>
                    </div>
                </v-form>
            </v-card>
        </v-dialog>
    </AppShell>
</template>

<style scoped>
.min-w-0 { min-width: 0; }
</style>
