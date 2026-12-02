<script setup>
import { ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
const mdiPlus = 'lucide:plus';
import AppShell from '../../Layouts/AppShell.vue';
import PersonPicker from '../../Components/PersonPicker.vue';
import { formatMoney } from '../../utils/money';

defineProps({ coupons: { type: Array, default: () => [] } });
const { t } = useI18n();

const dialog = ref(false);
const form = useForm({ code: '', kind: 'promo', percent_off: null, amount_off: null, max_redemptions: null, valid_until: null, user_id: null });
const save = () => form.post('/admin/coupons', { preserveScroll: true, onSuccess: () => { dialog.value = false; form.reset(); } });
const toggle = (c) => router.post(`/admin/coupons/${c.id}/toggle`, {}, { preserveScroll: true });
const off = (c) => (c.percent_off ? `${c.percent_off}%` : formatMoney(c.amount_off_cents));
const used = (c) => (c.max_redemptions ? t('coupons.used', { n: c.redeemed_count, max: c.max_redemptions }) : t('coupons.unlimited', { n: c.redeemed_count }));
</script>

<template>
    <Head :title="t('coupons.title')" />
    <AppShell :title="t('nav.coupons')">
        <div class="d-flex align-start justify-space-between flex-wrap ga-4 mb-6">
            <div>
                <h1 class="text-h5 font-weight-bold mb-1">{{ t('coupons.title') }}</h1>
                <p class="text-body-2 text-medium-emphasis">{{ t('coupons.subtitle') }}</p>
            </div>
            <v-btn color="primary" :prepend-icon="mdiPlus" @click="dialog = true">{{ t('coupons.add') }}</v-btn>
        </div>

        <v-card v-if="!coupons.length" class="pa-8 text-center"><p class="text-body-1 text-medium-emphasis">{{ t('coupons.empty') }}</p></v-card>
        <v-row v-else>
            <v-col v-for="c in coupons" :key="c.id" cols="12" md="6" xl="4">
                <v-card class="pa-4" :class="{ 'opacity-60': !c.active }">
                    <div class="d-flex align-center justify-space-between ga-2 mb-2">
                        <span class="text-h6 font-weight-bold" dir="ltr">{{ c.code }}</span>
                        <v-chip :color="c.kind === 'supported_seat' ? 'secondary' : 'primary'" variant="tonal">{{ t(`coupons.${c.kind}`) }}</v-chip>
                    </div>
                    <div class="text-body-1 mb-1">{{ off(c) }}</div>
                    <div class="text-body-2 text-medium-emphasis">{{ used(c) }}<template v-if="c.valid_until"> · {{ t('coupons.valid_until') }} {{ c.valid_until }}</template></div>
                    <div v-if="c.user" class="text-body-2 text-medium-emphasis">{{ t('coupons.person') }}: {{ c.user }}</div>
                    <v-btn class="mt-3" variant="outlined" @click="toggle(c)">{{ c.active ? t('coupons.disable') : t('coupons.enable') }}</v-btn>
                </v-card>
            </v-col>
        </v-row>

        <v-dialog v-model="dialog" max-width="480" :fullscreen="$vuetify.display.xs" scrollable>
            <v-card class="pa-5 pa-sm-6">
                <h2 class="text-h6 font-weight-bold mb-4">{{ t('coupons.add') }}</h2>
                <v-form @submit.prevent="save">
                    <v-text-field v-model="form.code" :label="t('coupons.code')" :error-messages="form.errors.code" dir="ltr" autocapitalize="characters" autofocus class="mb-2" />
                    <v-btn-toggle v-model="form.kind" mandatory divided color="primary" variant="outlined" class="w-100 mb-4" style="height: 44px">
                        <v-btn value="promo" class="flex-1-1">{{ t('coupons.promo') }}</v-btn>
                        <v-btn value="supported_seat" class="flex-1-1">{{ t('coupons.supported_seat') }}</v-btn>
                    </v-btn-toggle>
                    <v-row dense>
                        <v-col cols="6"><v-text-field v-model.number="form.percent_off" type="number" min="1" max="100" :label="t('coupons.percent')" :error-messages="form.errors.percent_off" /></v-col>
                        <v-col cols="6"><v-text-field v-model="form.amount_off" type="number" step="0.01" min="0" :label="t('coupons.amount')" :error-messages="form.errors.amount_off" /></v-col>
                        <v-col cols="6"><v-text-field v-model.number="form.max_redemptions" type="number" min="1" :label="t('coupons.max_uses')" :error-messages="form.errors.max_redemptions" /></v-col>
                        <v-col cols="6"><v-text-field v-model="form.valid_until" type="date" :label="t('coupons.valid_until')" :error-messages="form.errors.valid_until" /></v-col>
                    </v-row>
                    <PersonPicker v-if="form.kind === 'supported_seat'" v-model="form.user_id" :errors="form.errors.user_id" />
                    <div class="d-flex justify-end ga-2 mt-2">
                        <v-btn variant="text" @click="dialog = false">{{ t('common.cancel') }}</v-btn>
                        <v-btn type="submit" color="primary" :loading="form.processing">{{ t('common.save') }}</v-btn>
                    </div>
                </v-form>
            </v-card>
        </v-dialog>
    </AppShell>
</template>
