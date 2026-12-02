<script setup>
import { ref } from 'vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import { useDisplay } from 'vuetify';
const mdiArrowLeft = 'lucide:arrow-left';
const mdiArrowRight = 'lucide:arrow-right';
import AppShell from '../../../Layouts/AppShell.vue';
import EnrolStatusChip from '../../../Components/EnrolStatusChip.vue';
import { formatDate, formatDateTime, pick } from '../../../utils/format';
import { formatMoney } from '../../../utils/money';

const props = defineProps({
    cohort: { type: Object, required: true },
    sessions: { type: Array, default: () => [] },
    enrollments: { type: Array, default: () => [] },
    students: { type: Array, default: () => [] },
    plans: { type: Array, default: () => [] },
    statuses: { type: Array, default: () => [] },
});
const { t } = useI18n();
const { smAndDown } = useDisplay();
const page = usePage();

const student = ref(null);
const enrol = () => router.post(`/admin/cohorts/${props.cohort.id}/enroll`, { student_id: student.value }, { preserveScroll: true, onSuccess: () => (student.value = null) });
const setStatus = (e, status) => router.patch(`/admin/enrollments/${e.id}`, { status }, { preserveScroll: true });
const days = props.cohort.weekdays.map((d) => t(`weekday.${d}`)).join(' · ');
const setPlan = (planId) => router.put(`/admin/cohorts/${props.cohort.id}/plan`, { plan_id: planId }, { preserveScroll: true });
const back = () => router.visit(`/admin/programs/${props.cohort.program_id}`);
</script>

<template>
    <Head :title="cohort.name" />
    <AppShell :title="cohort.name">
        <v-btn variant="text" class="mb-2" :prepend-icon="$vuetify.locale.isRtl ? mdiArrowRight : mdiArrowLeft" @click="back">{{ t('programs.back') }}</v-btn>
        <h1 class="text-h5 font-weight-bold mb-1 text-wrap">{{ cohort.name }}</h1>
        <p class="text-body-2 text-medium-emphasis mb-6">
            {{ cohort.program }} · {{ cohort.teacher ?? t('programs.no_teacher') }} · {{ days }} · {{ cohort.start_time }} ({{ cohort.timezone }}) ·
            {{ formatDate(cohort.start_date) }} · {{ t('programs.seats_of', { taken: cohort.seats_taken, capacity: cohort.capacity }) }}
        </p>

        <v-select
            :model-value="cohort.plan_id"
            :items="plans.map((p) => ({ value: p.id, title: `${pick(p.name)} · ${p.price_cents ? formatMoney(p.price_cents) : t('plans.no_price')}` }))"
            :label="t('plans.circle_plan')"
            :placeholder="t('plans.none')"
            clearable
            max-width="420"
            class="mb-4"
            @update:model-value="setPlan"
        />

        <v-row>
            <v-col cols="12" lg="7">
                <v-card class="pa-5 pa-sm-6">
                    <h2 class="text-h6 font-weight-bold mb-3">{{ t('programs.enrollments_title') }}</h2>

                    <v-alert v-if="page.props.errors.enroll" type="error" variant="tonal" class="mb-3" role="alert">{{ page.props.errors.enroll }}</v-alert>
                    <div class="d-flex ga-2 align-start mb-4">
                        <v-autocomplete
                            v-model="student"
                            :items="students.map((s) => ({ value: s.id, title: `${s.name} (${s.contact})` }))"
                            :label="t('programs.student')"
                            hide-details
                            clearable
                        />
                        <v-btn color="primary" :disabled="!student" class="mt-1" @click="enrol">{{ t('programs.enroll_student') }}</v-btn>
                    </div>

                    <p v-if="!enrollments.length" class="text-body-2 text-medium-emphasis">{{ t('programs.enrollments_empty') }}</p>
                    <v-list v-else lines="two" class="pa-0" bg-color="transparent">
                        <v-list-item v-for="e in enrollments" :key="e.id" class="px-0 border-t py-2">
                            <v-list-item-title class="text-wrap">{{ e.student }}</v-list-item-title>
                            <v-list-item-subtitle dir="ltr" style="text-align: start">{{ e.contact }}</v-list-item-subtitle>
                            <template #append>
                                <div class="d-flex align-center ga-2 flex-wrap justify-end">
                                    <EnrolStatusChip :status="e.status" />
                                    <v-menu>
                                        <template #activator="{ props: menu }"><v-btn v-bind="menu" size="small" variant="outlined">{{ t('common.status') }}</v-btn></template>
                                        <v-list density="comfortable">
                                            <v-list-item v-for="s in statuses.filter((x) => x !== e.status)" :key="s" :title="t(`enrol.${s}`)" @click="setStatus(e, s)" />
                                        </v-list>
                                    </v-menu>
                                </div>
                            </template>
                        </v-list-item>
                    </v-list>
                </v-card>
            </v-col>

            <v-col cols="12" lg="5">
                <v-card class="pa-5 pa-sm-6">
                    <h2 class="text-h6 font-weight-bold mb-3">{{ t('programs.sessions_title') }}</h2>
                    <v-list lines="two" class="pa-0" bg-color="transparent">
                        <v-list-item v-for="s in sessions" :key="s.id" class="px-0 border-t">
                            <v-list-item-title class="text-wrap">{{ t('programs.session_n', { n: s.number }) }}</v-list-item-title>
                            <v-list-item-subtitle class="text-wrap">{{ formatDateTime(s.starts_at) }}</v-list-item-subtitle>
                        </v-list-item>
                    </v-list>
                </v-card>
            </v-col>
        </v-row>
    </AppShell>
</template>
