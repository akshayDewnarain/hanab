<template>
    <PageLayout class="!gap-3 !pb-0" :bottom-fade="false" :label="t('PAGE_TITLE_INSIGHTS')">
        <header class="relative isolate mt-4 shrink-0 overflow-hidden rounded-2xl border border-list-border bg-[linear-gradient(110deg,var(--color-list-surface)_38%,var(--color-header-fade,#f6f9fe)_100%)] px-4 py-4 shadow-[0_10px_28px_-22px_rgba(15,23,42,0.55)] sm:px-5">
            <svg class="pointer-events-none absolute inset-0 z-0 h-full w-full max-md:translate-x-[16%] max-md:opacity-75" viewBox="0 0 800 150" preserveAspectRatio="none" aria-hidden="true" focusable="false">
                <path d="M345 150 C470 92 565 17 800 -14 L800 150 Z" class="fill-[var(--color-header-wave,#dceaf9)] opacity-50" />
                <path d="M575 150 C642 85 725 49 800 38 L800 150 Z" class="fill-[var(--color-header-wave-deep,#c6ddf5)] opacity-[0.38]" />
            </svg>
            <div class="relative z-[1] flex items-start justify-between gap-3">
            <div class="flex min-w-0 items-center gap-3">
                <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-primary-light text-primary" aria-hidden="true">
                    <Icon class="size-5" icon="material-symbols:query-stats-rounded" />
                </span>
                <div class="min-w-0">
                    <h1 class="m-0 text-xl font-semibold text-list-text">{{ t('PAGE_TITLE_INSIGHTS') }}</h1>
                    <p class="m-0 mt-0.5 text-sm text-list-text-muted">{{ t('INSIGHTS_INTRO') }}</p>
                </div>
            </div>
            <div class="flex shrink-0 flex-wrap justify-end gap-2">
                <RouterLink
                    class="inline-flex h-9 items-center rounded-full border border-list-border bg-list-surface px-3 text-sm font-medium text-list-text"
                    :to="{ name: 'admin-insights-usage' }"
                >
                    {{ t('PAGE_TITLE_AI_INSIGHTS') }}
                </RouterLink>
                <button
                    v-if="dashboard || prompts.length"
                    type="button"
                    class="inline-flex h-9 cursor-pointer items-center rounded-full border border-list-border bg-list-surface px-3 text-sm font-medium text-list-text"
                    @click="reset"
                >
                    {{ t('INSIGHTS_NEW') }}
                </button>
            </div>
            </div>
        </header>

        <div class="relative min-h-0 flex-1">
            <div class="absolute inset-0 overflow-y-auto">
                <div class="flex min-h-full flex-col px-1" :style="{ paddingBottom: `${dockHeight}px` }">
                    <InsightsLibrary
                        v-if="!hasDashboard"
                        class="mt-3"
                        :can-save="false"
                        :refresh-key="libraryKey"
                        :run-id="runId"
                        @opened="applyOpened"
                        @retry="ask($event)"
                    />
                    <section v-if="showWelcome" class="flex flex-1 flex-col items-center justify-center py-8">
                        <div class="ui-reveal w-full max-w-2xl">
                            <div class="mb-6 text-center">
                                <span class="mx-auto mb-3 inline-flex size-11 items-center justify-center rounded-2xl bg-primary-light text-emphasis">
                                    <Icon icon="material-symbols:query-stats-rounded" class="size-6" />
                                </span>
                                <h2 class="m-0 text-xl font-semibold text-list-text">{{ t('INSIGHTS_WELCOME_TITLE') }}</h2>
                                <p class="m-0 mt-2 text-sm text-list-text-muted">{{ t('INSIGHTS_WELCOME') }}</p>
                                <p v-if="phase === 'cancelled'" class="m-0 mt-3 text-sm text-list-text-muted" role="status">{{ t('INSIGHTS_CANCELLED') }}</p>
                            </div>
                            <UiPromptSuggestions :items="exampleItems" variant="card" @select="ask(t($event))" />
                        </div>
                    </section>

                    <div v-else class="flex flex-col gap-4 py-2">
                        <UiProcessingIndicator v-if="phase === 'submitting'" :label="t('INSIGHTS_LOADING')" />

                        <div v-if="phase === 'submitting' && !hasDashboard" class="flex flex-col gap-4">
                            <UiDashboardSkeleton class="max-w-sm" variant="kpi" />
                            <UiDashboardSkeleton variant="chart" />
                            <UiDashboardSkeleton variant="table" />
                        </div>

                        <section v-else-if="phase === 'failed' && !hasDashboard" class="rounded-xl border border-list-border bg-list-surface p-4 shadow-sm" role="alert">
                            <p class="m-0 text-sm font-medium text-list-text">{{ t('INSIGHTS_ERROR') }}</p>
                            <button type="button" class="mt-3 cursor-pointer text-sm font-medium text-emphasis underline-offset-2 hover:underline" @click="ask()">
                                {{ t('INSIGHTS_RETRY') }}
                            </button>
                        </section>

                        <p v-if="plannerLimited" class="m-0 text-sm text-list-text-muted" role="status">{{ t('INSIGHTS_PLANNER_UNAVAILABLE') }}</p>
                        <p v-if="providerNotice && hasDashboard" class="m-0 text-sm text-list-text" role="alert">{{ t('INSIGHTS_PROVIDER_ERROR') }} {{ t('INSIGHTS_PROVIDER_ERROR_HINT') }}</p>
                        <p v-if="notice && hasDashboard" class="m-0 text-sm text-list-text-muted" role="status">{{ t('INSIGHTS_FOLLOW_UNSUPPORTED') }}</p>
                        <p v-else-if="phase === 'failed' && hasDashboard" class="m-0 text-sm text-list-text" role="alert">{{ t('INSIGHTS_ERROR') }}</p>

                        <section v-if="dashboard && dashboard.status !== 'ok'" class="rounded-xl border border-list-border bg-list-surface p-4 shadow-sm">
                            <p class="m-0 text-sm font-medium text-list-text">{{ statusTitle }}</p>
                            <p class="m-0 mt-1 text-sm text-list-text-muted">{{ statusHint }}</p>
                            <div v-if="suggestionItems.length" class="mt-3">
                                <UiPromptSuggestions :items="suggestionItems" variant="pill" @select="ask(t($event))" />
                            </div>
                        </section>

                        <InteractiveDashboard
                            v-if="hasDashboard && dashboard"
                            :dashboard="dashboard"
                            :follow-ups="followUpPrompts"
                            :location-filter="locationFilter"
                            :pending="phase === 'submitting'"
                            :prompt="originalPrompt"
                            :reveal-key="revealKey"
                            @clear-filter="locationFilter = null"
                            @open="openEmployee"
                            @page="changePage"
                            @select-location="filterLocation"
                        >
                            <template #toolbar>
                                <InsightsLibrary embedded :can-save="hasDashboard" :refresh-key="libraryKey" :run-id="runId" @opened="applyOpened" @retry="ask($event)" />
                            </template>
                        </InteractiveDashboard>
                    </div>
                </div>
            </div>

            <UiComposerDock @resize="dockHeight = $event">
                <div class="mx-auto flex w-full max-w-3xl flex-col gap-2">
                    <UiPromptSuggestions v-if="hasDashboard" :items="followUpItems" variant="pill" @select="submit(t($event))" />
                    <UiChatComposer
                        v-model="question"
                        :busy="phase === 'submitting'"
                        :cancel-label="t('INSIGHTS_STOP')"
                        :label="t('INSIGHTS_ASK')"
                        :min-length="3"
                        :placeholder="hasDashboard ? t('INSIGHTS_FOLLOW_PLACEHOLDER') : t('INSIGHTS_PLACEHOLDER')"
                        :submit-label="t('INSIGHTS_ASK')"
                        @cancel="cancel"
                        @submit="submit()"
                    >
                        <template #hint>
                            <span class="inline-flex items-center gap-1">
                                <Icon icon="material-symbols:auto-awesome-outline-rounded" class="size-3.5" />
                                {{ t('INSIGHTS_COMPOSER_HINT') }}
                            </span>
                        </template>
                    </UiChatComposer>
                </div>
            </UiComposerDock>
        </div>
    </PageLayout>
</template>

<script lang="ts" setup>
    import { PageLayout, UiChatComposer, UiComposerDock, UiDashboardSkeleton, UiProcessingIndicator, UiPromptSuggestions } from '@freelance/vue-ui';
    import { Icon } from '@iconify/vue';
    import axios from 'axios';
    import { computed, onMounted, ref } from 'vue';
    import { useI18n } from 'vue-i18n';
    import { useRouter } from 'vue-router';
    import InsightsLibrary from '@/components/insights/InsightsLibrary.vue';
    import InteractiveDashboard from '@/components/insights/InteractiveDashboard.vue';
    import type { DashboardPlan, InsightDashboard, InsightQuery } from '@/modules/types/insights/InsightDashboard';
    import http from '@/utils/http';
    import { prepareApiCsrf } from '@/utils/prepareApiCsrf';

    defineOptions({ name: 'InsightsPage' });

    type Phase = 'idle' | 'submitting' | 'ready' | 'failed' | 'cancelled';

    const { t } = useI18n();
    const router = useRouter();
    const question = ref('');
    const phase = ref<Phase>('idle');
    const dashboard = ref<InsightDashboard | null>(null);
    const locationFilter = ref<string | null>(null);
    const notice = ref(false);
    const providerNotice = ref(false);
    const prompts = ref<string[]>([]);
    const sessionId = ref<string | null>(null);
    const runId = ref<string | null>(null);
    const libraryKey = ref(0);
    const revealKey = ref(0);
    const dockHeight = ref(168);
    const examples = [
        { id: 'INSIGHTS_EXAMPLE_SKILL', icon: 'material-symbols:psychology-outline-rounded' },
        { id: 'INSIGHTS_EXAMPLE_CERTIFICATE', icon: 'material-symbols:workspace-premium-outline-rounded' },
        { id: 'INSIGHTS_EXAMPLE_DISTRIBUTION', icon: 'material-symbols:bar-chart-rounded' },
        { id: 'INSIGHTS_EXAMPLE_MISSING', icon: 'material-symbols:person-off-outline-rounded' },
        { id: 'INSIGHTS_EXAMPLE_LOCATIONS', icon: 'material-symbols:location-on-outline-rounded' },
    ];
    const followUps = ['INSIGHTS_FOLLOW_LOCATION', 'INSIGHTS_FOLLOW_CHART', 'INSIGHTS_FOLLOW_TABLE'];
    const exampleItems = computed(() => examples.map((item) => ({ ...item, label: t(item.id) })));
    const followUpItems = computed(() => followUps.map((id) => ({ id, label: t(id) })));
    const suggestionItems = computed(() => (dashboard.value?.suggestions ?? []).map((id) => ({ id, label: t(id) })));
    const hasDashboard = computed(() => dashboard.value?.status === 'ok' && Boolean(dashboard.value.layout));
    const originalPrompt = computed(() => prompts.value[prompts.value.length - 1] ?? '');
    const followUpPrompts = computed(() => prompts.value.slice(0, -1));
    const statusTitle = computed(() => {
        if (dashboard.value?.status === 'error') return t('INSIGHTS_PROVIDER_ERROR');
        if (dashboard.value?.status === 'invalid' && dashboard.value.meta.repairAttempted) return t('INSIGHTS_PLAN_REPAIR_FAILED');
        if (dashboard.value?.status === 'invalid') return t('INSIGHTS_PLAN_INVALID');
        if (dashboard.value?.status === 'ambiguous') return t('INSIGHTS_AMBIGUOUS');
        if (dashboard.value?.status === 'unavailable') return t('INSIGHTS_UNAVAILABLE');
        return t('INSIGHTS_UNSUPPORTED');
    });
    const statusHint = computed(() => {
        if (dashboard.value?.status === 'error') return t('INSIGHTS_PROVIDER_ERROR_HINT');
        if (dashboard.value?.status === 'invalid' && dashboard.value.meta.repairAttempted) return t('INSIGHTS_PLAN_REPAIR_FAILED_HINT');
        if (dashboard.value?.status === 'invalid') return t('INSIGHTS_PLAN_INVALID_HINT');
        if (dashboard.value?.status === 'ambiguous') return t('INSIGHTS_AMBIGUOUS_HINT');
        if (dashboard.value?.status === 'unavailable') return t('INSIGHTS_UNAVAILABLE_HINT');
        return t('INSIGHTS_UNSUPPORTED_HINT');
    });
    const plannerLimited = computed(() => dashboard.value?.meta?.limitation === 'PLANNER_UNAVAILABLE');
    const showWelcome = computed(() => !dashboard.value && phase.value !== 'submitting' && phase.value !== 'failed');

    let requestSeq = 0;
    let controller: AbortController | null = null;

    function begin(): { seq: number; signal: AbortSignal } {
        controller?.abort();
        const seq = ++requestSeq;
        controller = new AbortController();
        return { seq, signal: controller.signal };
    }

    function isAbort(error: unknown): boolean {
        return axios.isCancel(error) || (axios.isAxiosError(error) && error.code === 'ERR_CANCELED');
    }

    function remember(value: string): void {
        prompts.value = [value, ...prompts.value.filter((prompt) => prompt !== value)].slice(0, 6);
    }

    async function submit(next?: string): Promise<void> {
        if (next) question.value = next;
        const value = question.value.trim();
        if (value.length < 3 || phase.value === 'submitting') return;
        const current = dashboard.value;
        if (!hasDashboard.value || !current || (!current.plan && !current.query)) {
            await ask();
            return;
        }
        remember(value);
        const outcome = await send('insights/follow-up', {
            question: value,
            ...(current.plan ? { plan: current.plan } : { query: current.query }),
            baseRevision: current.state?.revision ?? null,
            ...conversation(true),
        });
        if (outcome === 'ok' || outcome === 'abort' || outcome === 'kept') return;
        const previous = dashboard.value;
        await ask(undefined, true);
        if (previous && dashboard.value?.status !== 'ok') {
            notice.value = true;
            phase.value = 'ready';
            dashboard.value = previous;
        }
    }

    async function ask(next?: string, linkParent = false): Promise<void> {
        if (next) question.value = next;
        const value = question.value.trim();
        if (value.length < 3 || phase.value === 'submitting') return;
        remember(value);
        locationFilter.value = null;
        await send('insights/ask', { question: value, ...conversation(linkParent) });
    }

    function conversation(linkParent: boolean): Record<string, unknown> {
        return {
            ...(sessionId.value ? { sessionId: sessionId.value } : {}),
            ...(linkParent && runId.value ? { parentRunId: runId.value } : {}),
        };
    }

    function rememberRun(next: InsightDashboard): void {
        if (next.run?.sessionId) sessionId.value = next.run.sessionId;
        if (next.run?.id) {
            runId.value = next.run.id;
            libraryKey.value += 1;
        }
    }

    function applyOpened(next: InsightDashboard): void {
        rememberRun(next);
        dashboard.value = next;
        question.value = '';
        notice.value = false;
        providerNotice.value = false;
        locationFilter.value = null;
        revealKey.value += 1;
        phase.value = 'ready';
    }

    async function send(url: string, body: Record<string, unknown>): Promise<'ok' | 'unsupported' | 'abort' | 'kept' | 'failed'> {
        const { seq, signal } = begin();
        phase.value = 'submitting';
        notice.value = false;
        providerNotice.value = false;
        try {
            await prepareApiCsrf();
            const response = await http.post(url, body, { signal });
            if (seq !== requestSeq) return 'abort';
            const next = response.data.data as InsightDashboard;
            rememberRun(next);
            if (next.code === 'MODEL_PROVIDER_ERROR') {
                phase.value = 'ready';
                if (url.endsWith('follow-up') && hasDashboard.value) {
                    providerNotice.value = true;
                    return 'kept';
                }
                dashboard.value = next;
                return 'unsupported';
            }
            if (next.status === 'ok') {
                dashboard.value = next;
                question.value = '';
                locationFilter.value = null;
                revealKey.value += 1;
                phase.value = 'ready';
                return 'ok';
            }
            if (url.endsWith('follow-up')) {
                phase.value = 'ready';
                return 'unsupported';
            }
            dashboard.value = next;
            phase.value = 'ready';
            return 'unsupported';
        } catch (error) {
            if (isAbort(error) || seq !== requestSeq) return 'abort';
            if (axios.isAxiosError(error) && error.response?.status === 409) {
                await restore();
                phase.value = hasDashboard.value ? 'ready' : 'failed';
                return 'kept';
            }
            phase.value = 'failed';
            if (!url.endsWith('follow-up')) dashboard.value = null;
            return url.endsWith('follow-up') ? 'kept' : 'failed';
        }
    }

    async function runQuery(query: InsightQuery): Promise<void> {
        const { seq, signal } = begin();
        phase.value = 'submitting';
        try {
            await prepareApiCsrf();
            const response = await http.post('insights/query', { query }, { signal });
            if (seq !== requestSeq) return;
            dashboard.value = response.data.data as InsightDashboard;
            phase.value = 'ready';
        } catch (error) {
            if (isAbort(error) || seq !== requestSeq) return;
            phase.value = 'failed';
        }
    }

    function cancel(): void {
        controller?.abort();
        phase.value = hasDashboard.value ? 'ready' : 'cancelled';
    }

    function filterLocation(location: string): void {
        const bucket = dashboard.value?.datasets.employees;
        const employees = bucket && 'kind' in bucket ? bucket : undefined;
        const loaded = employees?.rows?.length ?? 0;
        const total = employees?.total ?? loaded;
        if (employees && loaded === total) {
            locationFilter.value = locationFilter.value === location ? null : location;
            return;
        }
        const current = dashboard.value?.query;
        if (!current) return;
        void runQuery({
            ...current,
            operation: 'search',
            groupBy: null,
            measure: 'employees',
            pagination: { page: 1, perPage: current.pagination?.perPage ?? 25 },
            filters: [
                ...current.filters.filter((filter) => filter.relation !== 'location'),
                {
                    relation: 'location',
                    operator: 'exists',
                    value: true,
                    filters: [{ field: 'name', operator: 'equals', value: location }],
                },
            ],
        });
    }

    function changePage(event: { query: string; page: number }): void {
        const current = dashboard.value;
        if (!current) return;
        locationFilter.value = null;
        if (current.plan && event.query !== '') {
            const plan = structuredClone(current.plan) as DashboardPlan;
            const query = plan.queries[event.query];
            if (!query) return;
            plan.queries[event.query] = {
                ...query,
                pagination: { ...query.pagination, page: event.page },
            };
            void runPlan(plan);
            return;
        }
        if (!current.query) return;
        void runQuery({
            ...current.query,
            pagination: { ...current.query.pagination, page: event.page },
        });
    }

    async function runPlan(plan: DashboardPlan): Promise<void> {
        const { seq, signal } = begin();
        phase.value = 'submitting';
        try {
            await prepareApiCsrf();
            const response = await http.post('insights/query', { plan }, { signal });
            if (seq !== requestSeq) return;
            dashboard.value = response.data.data as InsightDashboard;
            phase.value = 'ready';
        } catch (error) {
            if (isAbort(error) || seq !== requestSeq) return;
            phase.value = 'failed';
        }
    }

    function openEmployee(id: number): void {
        void router.push({ name: 'admin-employees-detail', params: { id } });
    }

    function reset(): void {
        controller?.abort();
        question.value = '';
        dashboard.value = null;
        prompts.value = [];
        sessionId.value = null;
        runId.value = null;
        notice.value = false;
        providerNotice.value = false;
        locationFilter.value = null;
        phase.value = 'idle';
        prepareApiCsrf()
            .then(() => http.delete('insights/state'))
            .catch(() => undefined);
    }

    async function restore(): Promise<void> {
        try {
            const response = await http.get('insights/state');
            const restored = response.data.data as InsightDashboard;
            if (restored?.status === 'ok') {
                dashboard.value = restored;
                phase.value = 'ready';
            }
        } catch {
            // The composer stays available when the saved query cannot be loaded.
        }
    }

    onMounted(() => {
        void restore();
    });
</script>
