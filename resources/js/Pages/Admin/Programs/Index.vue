<script setup>
import { ref, watch, onBeforeUnmount } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import { useDisplay } from 'vuetify';
import SavedViews from '../../../Components/Workspace/SavedViews.vue';
import BulkActions from '../../../Components/Workspace/BulkActions.vue';
import ReadinessChecklist from '../../../Components/Workspace/ReadinessChecklist.vue';
import AppShell from '../../../Layouts/AppShell.vue';
import StateChip from '../../../Components/StateChip.vue';
import AppButton from '../../../Components/Design/AppButton.vue';
import AppIcon from '../../../Components/Design/AppIcon.vue';
import { useShellModals } from '../../../composables/useShellModals';
const props = defineProps({ programs: Object, filters: Object, departments: {type:Array,default:()=>[]}, categories: {type:Array,default:()=>[]}, states: {type:Array,default:()=>[]}, membership_plans: {type:Array,default:()=>[]}, overview: {type:Object,default:()=>({})} });
const {t}=useI18n(); const {smAndDown}=useDisplay();
const {openCourseWizard,openCategoryManager}=useShellModals();
const q=ref(props.filters.q??''),department=ref(props.filters.department),state=ref(props.filters.state),category=ref(props.filters.category),membership=ref(props.filters.membership);
const selected=ref([]),readiness=ref(props.filters.readiness);
watch(()=>props.programs,()=>selected.value=[]);
function applyView(f){q.value=f.q??'';department.value=f.department??null;state.value=f.state??null;category.value=f.category??null;membership.value=f.membership??null;readiness.value=f.readiness??null;}
const mode=ref('cards'),busy=ref(false);let timer;
function visit(extra={}){router.get('/admin/programs',{q:q.value||undefined,department:department.value||undefined,state:state.value||undefined,category:category.value||undefined,membership:membership.value||undefined,readiness:readiness.value||undefined,...extra},{preserveState:true,preserveScroll:true,replace:true,onStart:()=>busy.value=true,onFinish:()=>busy.value=false});}
watch([q,department,state,category,membership,readiness],()=>{clearTimeout(timer);timer=setTimeout(()=>visit(),300)});
onBeforeUnmount(()=>clearTimeout(timer));
function reset(){q.value='';department.value=null;state.value=null;category.value=null;membership.value=null;readiness.value=null;}
const headers=[{title:t('programs.title_field'),key:'title',sortable:false},{title:t('workspace.category'),key:'category',sortable:false},{title:t('common.status'),key:'state',sortable:false},{title:t('workspace.lessons'),key:'lessons_count',sortable:false},{title:t('programs.cohorts'),key:'cohorts_count',sortable:false},{title:t('common.actions'),key:'actions',sortable:false}];
const tierLabel=tier=>tier ? (props.membership_plans.find(p=>Number(p.tier)===Number(tier))?.name ?? `${t('workspace.bundle')} ${tier}`) : t('workspace.no_bundle');
</script>
<template>
<Head :title="t('workspace.courses')"/>
<AppShell :title="t('workspace.courses')">
<div class="ops-page">
    <header class="ops-page-header">
        <div><span class="ops-eyebrow">{{t('workspace.workspace')}}</span><h1>{{t('workspace.courses')}}</h1><p>{{t('workspace.courses_note')}}</p></div>
        <div class="ops-actions"><AppButton variant="secondary" icon="solar:widget-5-bold-duotone" @click="openCategoryManager()">{{t('categories.manage_btn')}}</AppButton><AppButton icon="solar:magic-stick-3-bold-duotone" @click="openCourseWizard(null)">{{t('wizard.new_course_btn')}}</AppButton></div>
    </header>
    <div class="ops-metrics">
        <button type="button" :class="{'is-active':!state}" @click="state=null"><span>{{t('workspace.all')}}</span><strong>{{overview.total??0}}</strong><small>{{t('programs.title')}}</small></button>
        <button type="button" :class="{'is-active':state==='registration_open'}" @click="state='registration_open'"><span>{{t('state.registration_open')}}</span><strong>{{overview.open??0}}</strong><small>{{t('workspace.courses')}}</small></button>
        <button type="button" :class="{'is-active':state==='draft'}" @click="state='draft'"><span>{{t('state.draft')}}</span><strong>{{overview.draft??0}}</strong><small>{{t('common.status')}}</small></button>
        <button type="button" :class="{'is-active':state==='in_review'}" @click="state='in_review'"><span>{{t('state.in_review')}}</span><strong>{{overview.review??0}}</strong><small>{{t('common.status')}}</small></button>
    </div>
    <SavedViews scope="courses" :filters="filters" @apply="applyView"/>
    <section class="ops-filter-panel" :aria-label="t('workspace.filter')">
        <v-text-field v-model="q" :label="t('common.search')" :placeholder="t('programs.search')" prepend-inner-icon="solar:magnifer-bold-duotone" clearable hide-details variant="outlined" density="comfortable"/>
        <div class="ops-filter-grid">
            <v-select v-model="department" :label="t('programs.department')" :items="departments.map(d=>({value:d.id,title:d.name}))" clearable hide-details variant="outlined" density="comfortable"/>
            <v-select v-model="category" :label="t('workspace.category')" :items="categories.map(d=>({value:d.id,title:d.name}))" clearable hide-details variant="outlined" density="comfortable"/>
            <v-select v-model="state" :label="t('common.status')" :items="states.map(s=>({value:s,title:t(`state.${s}`)}))" clearable hide-details variant="outlined" density="comfortable"/>
            <v-select v-model="membership" :label="t('workspace.bundle')" :items="[{value:'none',title:t('workspace.no_bundle')},...membership_plans.map(p=>({value:String(p.tier),title:`${p.name} · €${p.price_cents/100}`}))]" clearable hide-details variant="outlined" density="comfortable"/>
        </div>
        <v-select v-model="readiness" :items="[{value:'ready',title:t('ops.ready')},{value:'needs_work',title:t('ops.needs_work')}]" :label="t('ops.readiness')" clearable hide-details variant="outlined" density="comfortable" class="mt-4"/>
        <div class="ops-results-bar"><span aria-live="polite">{{busy?t('workspace.loading'):`${programs.total} ${t('workspace.results')}`}}</span><button v-if="q||department||state||category||membership||readiness" type="button" class="ops-text-button" @click="reset">{{t('workspace.reset')}}</button><div class="ops-view-switch"><button type="button" :aria-pressed="mode==='cards'" @click="mode='cards'">{{t('workspace.cards')}}</button><button type="button" :aria-pressed="mode==='list'" @click="mode='list'">{{t('workspace.list')}}</button></div></div>
    </section>
    <BulkActions scope="courses" :selected="selected" :available="programs.data.length" :categories="categories.filter(c=>c.active!==false)" :plans="membership_plans" @select-page="selected=programs.data.map(p=>p.id)" @clear="selected=[]" @done="selected=[];router.reload()"/>
    <div v-if="!programs.data.length" class="ops-empty"><AppIcon name="solar:book-bold-duotone" :size="40"/><h2>{{t('workspace.empty')}}</h2><p>{{t('workspace.empty_note')}}</p><AppButton variant="secondary" @click="reset">{{t('workspace.reset')}}</AppButton></div>
    <div v-else-if="mode==='cards'" class="ops-course-grid" :aria-busy="busy">
        <article v-for="item in programs.data" :key="item.id" class="ops-course-card">
            <div class="ops-course-card__art"><label class="flow-select"><input type="checkbox" v-model="selected" :value="item.id" :aria-label="t('ops.select_name',{name:item.title})"/></label><span class="ops-icon"><AppIcon name="solar:book-2-bold-duotone" :size="28"/></span><span dir="ltr">{{item.code}}</span><StateChip :state="item.state"/></div>
            <div class="ops-course-card__body"><span class="ops-eyebrow">{{item.category||item.department||t('workspace.uncategorized')}}</span><h2><a :href="`/admin/programs/${item.id}`" @click.prevent="router.visit(`/admin/programs/${item.id}`)">{{item.title}}</a></h2><p>{{[item.level,item.age_range].filter(Boolean).join(' · ')}}</p><div class="ops-course-facts"><span><strong>{{item.lessons_count}}</strong>{{t('workspace.lessons')}}</span><span><strong>{{item.cohorts_count}}</strong>{{t('programs.cohorts')}}</span><span>{{tierLabel(item.membership_tier)}}</span></div></div>
            <ReadinessChecklist v-if="item.readiness" :readiness="item.readiness" compact/>
            <div class="ops-course-card__actions"><AppButton size="sm" @click="router.visit(`/admin/programs/${item.id}`)">{{t('workspace.manage')}}</AppButton><AppButton variant="ghost" size="sm" @click="item.builder_managed?openCourseWizard(item.id):router.visit(`/teaching/content/${item.id}`)">{{t('workspace.edit_content')}}</AppButton></div>
        </article>
    </div>
    <v-card v-else class="ops-table"><v-data-table-server :headers="headers" :items="programs.data" :items-length="programs.total" :page="programs.current_page" :items-per-page="programs.per_page" :items-per-page-options="[programs.per_page]" :mobile="smAndDown" :loading="busy" :no-data-text="t('workspace.empty')" @update:page="p=>visit({page:p})"><template #item.title="{item}"><label class="flow-select"><input type="checkbox" v-model="selected" :value="item.id" :aria-label="t('ops.select_name',{name:item.title})"/></label><a :href="`/admin/programs/${item.id}`" @click.prevent="router.visit(`/admin/programs/${item.id}`)">{{item.title}}</a><div class="text-caption" dir="ltr">{{item.code}}</div></template><template #item.state="{item}"><StateChip :state="item.state"/></template><template #item.actions="{item}"><AppButton size="sm" variant="secondary" @click="router.visit(`/admin/programs/${item.id}`)">{{t('workspace.manage')}}</AppButton></template></v-data-table-server></v-card>
    <v-pagination v-if="mode==='cards'&&programs.last_page>1" :model-value="programs.current_page" :length="programs.last_page" :total-visible="smAndDown?3:6" @update:model-value="p=>visit({page:p})"/>
</div>
</AppShell>
</template>
