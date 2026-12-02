<script setup>
import AppSkeleton from './AppSkeleton.vue';
import EmptyState from './EmptyState.vue';

defineProps({
    /** Array of { key, label, align?: 'start'|'end'|'center' } */
    columns: { type: Array, default: () => [] },
    rows: { type: Array, default: () => [] },
    rowKey: { type: String, default: 'id' },
    loading: { type: Boolean, default: false },
    emptyTitle: { type: String, default: '' },
    emptyDescription: { type: String, default: '' },
    emptyIcon: { type: String, default: 'solar:inbox-bold-duotone' },
});
</script>

<template>
    <div class="af-table-wrap">
        <AppSkeleton v-if="loading" variant="list" :count="4" />

        <EmptyState
            v-else-if="!rows.length && emptyTitle"
            :title="emptyTitle"
            :description="emptyDescription"
            :icon="emptyIcon"
            compact
        >
            <template v-if="$slots.emptyActions" #actions>
                <slot name="emptyActions" />
            </template>
        </EmptyState>

        <div v-else class="af-table-scroll">
            <table class="af-table">
                <thead v-if="columns.length">
                    <tr>
                        <th
                            v-for="col in columns"
                            :key="col.key"
                            :class="col.align ? `text-${col.align}` : ''"
                            scope="col"
                        >
                            {{ col.label }}
                        </th>
                    </tr>
                </thead>
                <tbody>
                    <slot :rows="rows">
                        <tr v-for="(row, i) in rows" :key="row[rowKey] ?? i">
                            <td
                                v-for="col in columns"
                                :key="col.key"
                                :data-label="col.label"
                                :class="col.align ? `text-${col.align}` : ''"
                            >
                                <slot :name="`cell-${col.key}`" :row="row" :value="row[col.key]">
                                    {{ row[col.key] }}
                                </slot>
                            </td>
                        </tr>
                    </slot>
                </tbody>
            </table>
        </div>
    </div>
</template>

<style scoped>
.af-table-wrap {
    min-inline-size: 0;
}

.af-table-scroll {
    overflow-x: auto;
    border-radius: var(--r-lg, 20px);
    border: 1px solid var(--af-border);
    background: rgba(9, 27, 38, 0.78);
}

.v-theme--light .af-table-scroll {
    background: #FFFFFF;
}

.af-table {
    inline-size: 100%;
    border-collapse: collapse;
    font-size: 0.9rem;
}

.af-table th {
    padding: 14px 18px;
    text-align: start;
    font-family: var(--font-display);
    font-size: 0.78rem;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    color: var(--af-amber-300);
    background: rgba(15, 41, 55, 0.9);
    border-block-end: 1px solid var(--af-border);
    white-space: nowrap;
}

.v-theme--light .af-table th {
    background: var(--sand-200);
    color: var(--petrol-800);
}

.af-table td {
    padding: 14px 18px;
    border-block-end: 1px solid rgba(255, 255, 255, 0.06);
    color: var(--af-text);
    vertical-align: middle;
}

.v-theme--light .af-table td {
    border-block-end-color: rgba(20, 53, 69, 0.08);
}

.af-table tbody tr:last-child td {
    border-block-end: 0;
}

.af-table tbody tr:hover td {
    background: rgba(242, 189, 104, 0.05);
}

.text-end { text-align: end !important; }
.text-center { text-align: center !important; }
</style>
