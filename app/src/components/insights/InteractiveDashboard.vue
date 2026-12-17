<template>
    <div class="flex flex-col gap-4 transition-opacity duration-200 motion-reduce:transition-none" :class="pending ? 'opacity-70' : 'opacity-100'">
        <header class="flex flex-col gap-3">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div class="min-w-0">
                    <h2 class="m-0 text-lg font-semibold text-list-text">{{ dashboardTitle }}</h2>
                    <p class="m-0 mt-1 text-xs text-list-text-muted">
                        {{ componentCount === 1 ? t('INSIGHTS_COMPONENT_ONE') : t('INSIGHTS_COMPONENT_MANY', { count: componentCount }) }}
                        <template v-if="context"> · {{ context }}</template>
                    </p>
                    <p v-if="updated" class="m-0 mt-1 text-xs text-list-text-muted">{{ t('INSIGHTS_UPDATED', { time: updated }) }}</p>
                    <details v-if="prompt" class="mt-2 max-w-2xl">
                        <summary class="cursor-pointer text-xs font-medium text-emphasis">{{ t('INSIGHTS_ORIGINAL_PROMPT') }}</summary>
                        <p class="m-0 mt-1 text-sm text-list-text">{{ prompt }}</p>
                        <ul v-if="followUps.length" class="m-0 mt-1 list-disc pl-4 text-xs text-list-text-muted">
                            <li v-for="(item, index) in followUps" :key="`${item}-${index}`">{{ item }}</li>
                        </ul>
                    </details>
                </div>
                <button
                    v-if="locationFilter"
                    type="button"
                    class="cursor-pointer rounded-full border border-list-border bg-list-surface px-3 py-1.5 text-sm font-medium text-list-text"
                    @click="emit('clearFilter')"
                >
                    {{ t('INSIGHTS_FILTER_CLEAR', { location: locationFilter }) }}
                </button>
            </div>
            <slot name="toolbar" />
        </header>
        <div :key="revealKey" class="flex flex-col gap-4">
            <section
                v-for="(row, rowIndex) in rows"
                :key="`${revealKey}-${rowIndex}`"
                :class="row.kind === 'kpis' ? 'grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4' : row.kind === 'split' ? 'grid grid-cols-1 items-start gap-4 xl:grid-cols-12' : ''"
            >
                <UiReveal
                    v-for="(component, index) in row.items"
                    :key="component.id ?? `${component.type}-${component.dataset}-${rowIndex}-${index}`"
                    :class="itemClass(row, index)"
                    :delay="(rowIndex + index) * 40"
                >
                    <UiStatCard v-if="component.type === 'kpi'" :label="heading(component)" :value="scalar(component)">
                        <template #icon><Icon icon="material-symbols:groups-outline-rounded" class="size-5" /></template>
                    </UiStatCard>
                    <UiChartCard v-else :title="heading(component)">
                        <UiBarChart
                            v-if="component.type === 'bar'"
                            :empty-hint="t('INSIGHTS_EMPTY_HINT')"
                            :empty-title="t('INSIGHTS_EMPTY')"
                            :error-title="t('INSIGHTS_CHART_ERROR')"
                            :height="barHeight(component)"
                            :items="bars(component)"
                            :locale="locale"
                            orientation="horizontal"
                            :selected="locationFilter"
                            show-values
                            :title="heading(component)"
                            @select="selectBar(component, $event)"
                        />
                        <UiPieChart
                            v-else-if="component.type === 'pie'"
                            category-key="label"
                            :data="bars(component)"
                            :empty-hint="t('INSIGHTS_EMPTY_HINT')"
                            :empty-title="t('INSIGHTS_EMPTY')"
                            :error-title="t('INSIGHTS_CHART_ERROR')"
                            :height="340"
                            :locale="locale"
                            :show-percent="false"
                            show-legend
                            :title="heading(component)"
                            value-key="value"
                            :variant="component.donut ? 'donut' : 'pie'"
                        />
                        <p v-else-if="component.type !== 'table'" class="m-0 text-sm text-list-text-muted">{{ t('INSIGHTS_CHART_UNSUPPORTED') }}</p>
                        <template v-else>
                            <UiDataTable
                                :columns="columns(component)"
                                :empty-hint="t('INSIGHTS_EMPTY_HINT')"
                                :empty-title="t('INSIGHTS_EMPTY')"
                                :rows="tableRows(component)"
                                :selectable="component.select?.action === 'openDetail'"
                                @select="openRow"
                            />
                            <div v-if="pageCount(component) > 1" class="mt-3 flex items-center justify-end gap-2">
                                <button type="button" class="cursor-pointer rounded-full border border-list-border px-3 py-1.5 text-sm disabled:cursor-not-allowed disabled:opacity-50" :disabled="pageOf(component) <= 1" @click="emit('page', { query: component.query ?? '', page: pageOf(component) - 1 })">
                                    {{ t('INSIGHTS_PREVIOUS') }}
                                </button>
                                <span class="text-sm tabular-nums text-list-text-muted">{{ pageOf(component) }} / {{ pageCount(component) }}</span>
                                <button type="button" class="cursor-pointer rounded-full border border-list-border px-3 py-1.5 text-sm disabled:cursor-not-allowed disabled:opacity-50" :disabled="pageOf(component) >= pageCount(component)" @click="emit('page', { query: component.query ?? '', page: pageOf(component) + 1 })">
                                    {{ t('INSIGHTS_NEXT') }}
                                </button>
                            </div>
                        </template>
                    </UiChartCard>
                </UiReveal>
            </section>
        </div>
    </div>
</template>

<script lang="ts" setup>
    import { UiBarChart, UiChartCard, UiDataTable, UiPieChart, UiReveal, UiStatCard } from '@freelance/vue-ui';
    import { Icon } from '@iconify/vue';
    import { computed } from 'vue';
    import { useI18n } from 'vue-i18n';
    import type { InsightComponent, InsightDashboard, InsightDataset, InsightQuery } from '@/modules/types/insights/InsightDashboard';

    defineOptions({ name: 'InteractiveDashboard' });

    const props = withDefaults(
        defineProps<{
            dashboard: InsightDashboard;
            locationFilter?: string | null;
            revealKey?: number;
            pending?: boolean;
            prompt?: string;
            followUps?: string[];
        }>(),
        {
            locationFilter: null,
            revealKey: 0,
            pending: false,
            prompt: '',
            followUps: () => [],
        },
    );

    const emit = defineEmits<{
        open: [id: number];
        selectLocation: [location: string];
        clearFilter: [];
        page: [payload: { query: string; page: number }];
    }>();

    interface DashboardRow {
        kind: 'kpis' | 'split' | 'full';
        items: InsightComponent[];
    }

    const { t, locale } = useI18n();
    const layout = computed(() => props.dashboard.layout!);
    const componentCount = computed(() => layout.value.components.length);
    const dashboardTitle = computed(() => {
        if (layout.value.title) return layout.value.title;
        return t(layout.value.titleKey || 'INSIGHTS_TITLE_RESULTS', layout.value.titleParams ?? {});
    });
    const updated = computed(() => {
        const value = props.dashboard.meta?.generatedAt;
        if (!value) return '';
        const date = new Date(value);
        return Number.isNaN(date.getTime()) ? value : date.toLocaleString(locale.value, { dateStyle: 'medium', timeStyle: 'short' });
    });
    const context = computed(() => (queries().every(activeOnly) && queries().length > 0 ? t('INSIGHTS_CONTEXT_ACTIVE') : ''));
    const rows = computed(() => layoutRows(layout.value.components));

    function queries(): InsightQuery[] {
        if (props.dashboard.plan) return Object.values(props.dashboard.plan.queries);
        return props.dashboard.query ? [props.dashboard.query] : [];
    }

    function activeOnly(query: InsightQuery): boolean {
        return query.filters.length === 1 && query.filters[0]?.field === 'is_active' && query.filters[0]?.operator === 'equals' && query.filters[0]?.value === true;
    }

    function layoutRows(components: InsightComponent[]): DashboardRow[] {
        const nextRows: DashboardRow[] = [];
        let index = 0;
        while (index < components.length) {
            const current = components[index];
            if (!current) break;
            if (current.type === 'kpi') {
                const items: InsightComponent[] = [];
                while (index < components.length && components[index]?.type === 'kpi') {
                    const item = components[index];
                    if (item) items.push(item);
                    index += 1;
                }
                nextRows.push({ kind: 'kpis', items });
                continue;
            }
            const next = components[index + 1];
            if (next && sharesRow(current, next)) {
                nextRows.push({ kind: 'split', items: [current, next] });
                index += 2;
                continue;
            }
            nextRows.push({ kind: 'full', items: [current] });
            index += 1;
        }
        return nextRows;
    }

    function sharesRow(current: InsightComponent, next: InsightComponent): boolean {
        if (current.type === 'bar' && next.type === 'pie') return true;
        return current.type === 'pie' && next.type === 'pie';
    }

    function itemClass(row: DashboardRow, index: number): string {
        if (row.kind !== 'split') return 'min-w-0';
        const [first] = row.items;
        if (first?.type === 'bar') return index === 0 ? 'min-w-0 xl:col-span-7' : 'min-w-0 xl:col-span-5';
        return 'min-w-0 xl:col-span-6';
    }

    function heading(component: InsightComponent): string {
        if (component.title) return component.title;
        if (component.titleKey) return t(component.titleKey);
        return '';
    }

    function barHeight(component: InsightComponent): number {
        return Math.min(420, Math.max(220, bars(component).length * 42 + 48));
    }

    function datasetFor(component: InsightComponent): InsightDataset | undefined {
        const datasets = props.dashboard.datasets;
        if (component.query) {
            const group = datasets[component.query];
            if (group && !('kind' in group)) {
                return group[component.dataset];
            }
        }
        const direct = datasets[component.dataset];
        return direct && 'kind' in direct ? direct : undefined;
    }

    function pageOf(component: InsightComponent): number {
        return datasetFor(component)?.page ?? 1;
    }

    function pageCount(component: InsightComponent): number {
        const dataset = datasetFor(component);
        const total = dataset?.total ?? 0;
        const perPage = dataset?.perPage ?? total;
        if (perPage < 1) return 1;
        return Math.max(1, Math.ceil(total / perPage));
    }

    function scalar(component: InsightComponent): number {
        return Number(datasetFor(component)?.value ?? 0);
    }

    function bars(component: InsightComponent): { label: string; value: number }[] {
        const rowsForChart = datasetFor(component)?.rows ?? [];
        return rowsForChart.map((row) => ({
            label: row.label === null || row.label === undefined || row.label === '' ? t('INSIGHTS_NO_LOCATION') : String(row.label),
            value: Number(row.value ?? 0),
        }));
    }

    function selectBar(component: InsightComponent, label: string): void {
        if (component.select?.action === 'filterDataset') emit('selectLocation', label);
    }

    function columns(component: InsightComponent): { key: string; label: string }[] {
        return (component.columns ?? []).map((column) => ({
            key: column.key,
            label: column.label ?? (column.labelKey ? t(column.labelKey) : column.key),
        }));
    }

    function tableRows(component: InsightComponent): Record<string, unknown>[] {
        const source = datasetFor(component)?.rows ?? [];
        const visible = props.locationFilter ? source.filter((row) => String(row.location ?? '') === props.locationFilter) : source;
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
