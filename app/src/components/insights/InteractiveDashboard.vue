<template>
    <div class="flex flex-col gap-4 transition-opacity duration-200 motion-reduce:transition-none" :class="pending ? 'opacity-70' : 'opacity-100'">
        <header class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h2 class="m-0 text-base font-semibold text-list-text">{{ t(layout.titleKey, layout.titleParams) }}</h2>
                <p v-if="updated" class="m-0 mt-1 text-xs text-list-text-muted">{{ t('INSIGHTS_UPDATED', { time: updated }) }}</p>
            </div>
            <button
                v-if="locationFilter"
                type="button"
                class="cursor-pointer rounded-full border border-list-border bg-list-surface px-3 py-1.5 text-sm font-medium text-list-text"
                @click="emit('clearFilter')"
            >
                {{ t('INSIGHTS_FILTER_CLEAR', { location: locationFilter }) }}
            </button>
        </header>
        <div :key="revealKey" class="grid gap-4 lg:grid-cols-3">
            <UiReveal
                v-for="(component, index) in layout.components"
                :key="`${component.type}-${component.dataset}-${index}`"
                :delay="index * 60"
                :class="spanClass(component.type)"
            >
            <article
                :class="component.type === 'kpi' ? '' : 'rounded-xl border border-list-border bg-list-surface p-4 shadow-sm'"
            >
                <h3 v-if="component.type !== 'kpi'" class="m-0 mb-3 text-sm font-semibold text-list-text">{{ t(component.titleKey) }}</h3>
                <UiStatCard v-if="component.type === 'kpi'" :label="t(component.titleKey)" :value="scalar(component.dataset)">
                    <template #icon><Icon icon="material-symbols:groups-outline-rounded" class="size-5" /></template>
                </UiStatCard>
                <UiBarChart
                    v-else-if="component.type === 'bar'"
                    :empty-hint="t('INSIGHTS_EMPTY_HINT')"
                    :empty-title="t('INSIGHTS_EMPTY')"
                    :items="bars(component)"
                    :selected="locationFilter"
                    @select="emit('selectLocation', $event)"
                />
                <UiDataTable
                    v-else
                    :columns="columns(component)"
                    :empty-hint="t('INSIGHTS_EMPTY_HINT')"
                    :empty-title="t('INSIGHTS_EMPTY')"
                    :rows="tableRows(component)"
                    :selectable="component.select?.action === 'openDetail'"
                    @select="openRow"
                />
            </article>
            </UiReveal>
        </div>
        <div v-if="pageCount > 1" class="flex items-center justify-end gap-2">
            <button type="button" class="cursor-pointer rounded-full border border-list-border px-3 py-1.5 text-sm disabled:cursor-not-allowed disabled:opacity-50" :disabled="page <= 1" @click="emit('page', page - 1)">
                {{ t('INSIGHTS_PREVIOUS') }}
            </button>
            <span class="text-sm tabular-nums text-list-text-muted">{{ page }} / {{ pageCount }}</span>
            <button type="button" class="cursor-pointer rounded-full border border-list-border px-3 py-1.5 text-sm disabled:cursor-not-allowed disabled:opacity-50" :disabled="page >= pageCount" @click="emit('page', page + 1)">
                {{ t('INSIGHTS_NEXT') }}
            </button>
        </div>
    </div>
</template>

<script lang="ts" setup>
    import { UiBarChart, UiDataTable, UiReveal, UiStatCard } from '@freelance/vue-ui';
    import { Icon } from '@iconify/vue';
    import { computed } from 'vue';
    import { useI18n } from 'vue-i18n';
    import type { InsightComponent, InsightDashboard } from '@/modules/types/insights/InsightDashboard';

    defineOptions({ name: 'InteractiveDashboard' });

    const props = defineProps<{
        dashboard: InsightDashboard;
        locationFilter?: string | null;
        revealKey?: number;
        pending?: boolean;
    }>();

    const emit = defineEmits<{
        open: [id: number];
        selectLocation: [location: string];
        clearFilter: [];
        page: [page: number];
    }>();

    const { t, locale } = useI18n();
    const layout = computed(() => props.dashboard.layout!);
    const updated = computed(() => {
        const value = props.dashboard.meta?.generatedAt;
        if (!value) return '';
        const date = new Date(value);
        return Number.isNaN(date.getTime())
            ? value
            : date.toLocaleString(locale.value, { dateStyle: 'medium', timeStyle: 'short' });
    });

    const employees = computed(() => props.dashboard.datasets.employees);
    const page = computed(() => employees.value?.page ?? 1);
    const pageCount = computed(() => {
        const total = employees.value?.total ?? 0;
        const perPage = employees.value?.perPage ?? total;
        if (perPage < 1) return 1;
        return Math.max(1, Math.ceil(total / perPage));
    });

    function spanClass(type: string): string {
        if (type === 'table') return 'lg:col-span-3';
        if (type === 'bar') return 'lg:col-span-2';
        return '';
    }

    function scalar(dataset: string): number {
        return Number(props.dashboard.datasets[dataset]?.value ?? 0);
    }

    function bars(component: InsightComponent): { label: string; value: number }[] {
        const rows = props.dashboard.datasets[component.dataset]?.rows ?? [];
        return rows.map((row) => ({
            label: row.label === null || row.label === undefined || row.label === '' ? t('INSIGHTS_NO_LOCATION') : String(row.label),
            value: Number(row.value ?? 0),
        }));
    }

    function columns(component: InsightComponent): { key: string; label: string }[] {
        return (component.columns ?? []).map((column) => ({ key: column.key, label: t(column.labelKey) }));
    }

    function tableRows(component: InsightComponent): Record<string, unknown>[] {
        const rows = props.dashboard.datasets[component.dataset]?.rows ?? [];
        const visible = props.locationFilter
            ? rows.filter((row) => String(row.location ?? '') === props.locationFilter)
            : rows;
        return visible.map((row) => ({
            ...row,
            label: row.label === null || row.label === '' ? t('INSIGHTS_NO_LOCATION') : row.label,
            location: row.location === null || row.location === '' ? t('INSIGHTS_NO_LOCATION') : row.location,
        }));
    }

    function openRow(row: Record<string, unknown>): void {
        const id = Number(row.id);
        if (Number.isInteger(id) && id > 0) emit('open', id);
    }
</script>
