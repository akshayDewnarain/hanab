<template>
    <PageLayout :label="t('PAGE_TITLE_AI_INSIGHTS')">
        <div class="min-h-0 flex-1 overflow-y-auto pt-4">
        <header class="rounded-2xl border border-list-border bg-list-surface px-4 py-4 shadow-sm sm:px-5">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div class="flex min-w-0 items-center gap-3">
                    <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-primary-light text-primary" aria-hidden="true">
                        <Icon class="size-5" icon="material-symbols:monitoring" />
                    </span>
                    <div>
                        <h1 class="m-0 text-xl font-semibold text-list-text">{{ t('PAGE_TITLE_AI_INSIGHTS') }}</h1>
                        <p class="m-0 mt-0.5 text-sm text-list-text-muted">{{ t('AI_INSIGHTS_INTRO') }}</p>
                    </div>
                </div>
                <RouterLink class="text-sm font-medium text-emphasis" :to="{ name: 'admin-insights' }">
                    {{ t('PAGE_TITLE_INSIGHTS') }}
                </RouterLink>
            </div>
            <form class="mt-4 flex flex-wrap items-end gap-3" @submit.prevent="apply">
                <label class="flex flex-col gap-1 text-xs font-medium text-list-text">
                    {{ t('AI_INSIGHTS_FROM') }}
                    <input v-model="from" class="h-9 rounded-lg border border-list-border bg-list-surface px-2 text-sm font-normal" type="date" required>
                </label>
                <label class="flex flex-col gap-1 text-xs font-medium text-list-text">
                    {{ t('AI_INSIGHTS_TO') }}
                    <input v-model="to" class="h-9 rounded-lg border border-list-border bg-list-surface px-2 text-sm font-normal" type="date" required>
                </label>
                <button type="submit" class="inline-flex h-9 cursor-pointer items-center rounded-full bg-primary px-3 text-sm font-medium text-on-brand">
                    {{ t('AI_INSIGHTS_APPLY') }}
                </button>
            </form>
        </header>

        <p v-if="loading" class="m-0 text-sm text-list-text-muted" role="status">{{ t('AI_INSIGHTS_LOADING') }}</p>
        <p v-else-if="failed" class="m-0 text-sm text-list-text" role="alert">{{ t('INSIGHTS_ERROR') }}</p>

        <template v-else-if="summary">
            <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                <UiStatCard v-for="card in cards" :key="card.label" :label="card.label" :value="card.value">
                    <template #icon>
                        <Icon class="size-5" :icon="card.icon" />
                    </template>
                </UiStatCard>
            </div>

            <section class="rounded-xl border border-list-border bg-list-surface p-4 shadow-sm">
                <h2 class="m-0 text-sm font-semibold text-list-text">{{ t('AI_INSIGHTS_PROBLEMS') }}</h2>
                <div class="mt-3 grid gap-2 sm:grid-cols-3">
                    <button type="button" class="cursor-pointer rounded-lg border border-list-border px-3 py-2 text-left" @click="showStatus('validation_failed')">
                        <span class="block text-xs text-list-text-muted">{{ t('AI_INSIGHTS_INVALID_PLANS') }}</span>
                        <span class="text-lg font-semibold tabular-nums text-list-text">{{ summary.problems.invalidPlans }}</span>
                    </button>
                    <button type="button" class="cursor-pointer rounded-lg border border-list-border px-3 py-2 text-left" @click="showStatus('unrecognized')">
                        <span class="block text-xs text-list-text-muted">{{ t('AI_INSIGHTS_UNRECOGNIZED') }}</span>
                        <span class="text-lg font-semibold tabular-nums text-list-text">{{ summary.unrecognized }}</span>
                    </button>
                    <div class="rounded-lg border border-list-border px-3 py-2">
                        <span class="block text-xs text-list-text-muted">{{ t('AI_INSIGHTS_REPAIR_RATE') }}</span>
                        <span class="text-lg font-semibold tabular-nums text-list-text">{{ summary.problems.repair.succeeded }}/{{ summary.problems.repair.attempted }}</span>
                    </div>
                </div>
                <div class="mt-3 grid gap-3 lg:grid-cols-2">
                    <div>
                        <h3 class="m-0 text-xs font-semibold uppercase tracking-wide text-list-text-muted">{{ t('AI_INSIGHTS_ERROR_CODES') }}</h3>
                        <p v-if="summary.problems.errors.length === 0" class="m-0 mt-2 text-sm text-list-text-muted">{{ t('AI_INSIGHTS_NO_SECTION') }}</p>
                        <ul v-else class="m-0 mt-2 list-none p-0">
                            <li v-for="item in summary.problems.errors" :key="item.code">
                                <button type="button" class="flex w-full cursor-pointer items-start justify-between gap-3 border-b border-list-border py-2 text-left text-sm last:border-b-0" @click="showStatus('validation_failed')">
                                    <span class="min-w-0 break-words text-list-text">{{ item.code }}</span>
                                    <span class="shrink-0 tabular-nums text-list-text-muted">{{ item.total }}</span>
                                </button>
                            </li>
                        </ul>
                    </div>
                    <div>
                        <h3 class="m-0 text-xs font-semibold uppercase tracking-wide text-list-text-muted">{{ t('AI_INSIGHTS_UNRECOGNIZED_INTENTS') }}</h3>
                        <p v-if="summary.problems.unrecognized.length === 0" class="m-0 mt-2 text-sm text-list-text-muted">{{ t('AI_INSIGHTS_NO_SECTION') }}</p>
                        <ul v-else class="m-0 mt-2 list-none p-0">
                            <li v-for="(item, index) in summary.problems.unrecognized" :key="index" class="flex items-start justify-between gap-3 border-b border-list-border py-2 text-sm last:border-b-0">
                                <span class="min-w-0 break-words text-list-text">{{ item.intent }}</span>
                                <span class="shrink-0 tabular-nums text-list-text-muted">{{ item.total }}</span>
                            </li>
                        </ul>
                    </div>
                    <div>
                        <h3 class="m-0 text-xs font-semibold uppercase tracking-wide text-list-text-muted">{{ t('AI_INSIGHTS_CHANGE_TYPES') }}</h3>
                        <p v-if="summary.refinementChanges.changes.length === 0" class="m-0 mt-2 text-sm text-list-text-muted">{{ t('AI_INSIGHTS_NO_SECTION') }}</p>
                        <ul v-else class="m-0 mt-2 list-none p-0">
                            <li v-for="item in summary.refinementChanges.changes" :key="item.type">
                                <button type="button" class="flex w-full cursor-pointer items-start justify-between gap-3 border-b border-list-border py-2 text-left text-sm last:border-b-0" @click="showKind('refinement')">
                                    <span class="min-w-0 break-words text-list-text">{{ changeLabel(item.type) }}</span>
                                    <span class="shrink-0 tabular-nums text-list-text-muted">{{ item.total }}</span>
                                </button>
                            </li>
                        </ul>
                    </div>
                    <div>
                        <h3 class="m-0 text-xs font-semibold uppercase tracking-wide text-list-text-muted">{{ t('AI_INSIGHTS_CHART_CHANGES') }}</h3>
                        <p v-if="summary.refinementChanges.charts.length === 0" class="m-0 mt-2 text-sm text-list-text-muted">{{ t('AI_INSIGHTS_NO_SECTION') }}</p>
                        <ul v-else class="m-0 mt-2 list-none p-0">
                            <li v-for="(item, index) in summary.refinementChanges.charts" :key="index" class="flex items-start justify-between gap-3 border-b border-list-border py-2 text-sm last:border-b-0">
                                <span class="min-w-0 break-words text-list-text">{{ visualName(item.from) }} → {{ visualName(item.to) }}</span>
                                <span class="shrink-0 tabular-nums text-list-text-muted">{{ item.total }}</span>
                            </li>
                        </ul>
                    </div>
                </div>
            </section>

            <div class="grid gap-3 lg:grid-cols-2">
                <section v-for="section in sections" :key="section.title" class="rounded-xl border border-list-border bg-list-surface p-4 shadow-sm">
                    <h2 class="m-0 text-sm font-semibold text-list-text">{{ section.title }}</h2>
                    <p v-if="section.note" class="m-0 mt-1 text-xs text-list-text-muted">{{ section.note }}</p>
                    <UiBarChart
                        v-if="section.chart && section.rows.length > 0"
                        class="mt-3"
                        :data="section.rows.map((row) => ({ label: row.label, value: Number(row.value) }))"
                        :empty-title="t('AI_INSIGHTS_NO_SECTION')"
                        :height="240"
                        :locale="locale"
                        :orientation="section.orientation"
                        :series="[{ key: 'value', label: section.title }]"
                        :show-legend="false"
                        :title="section.title"
                        x-key="label"
                    />
                    <p v-if="section.rows.length === 0" class="m-0 mt-2 text-sm text-list-text-muted">{{ t('AI_INSIGHTS_NO_SECTION') }}</p>
                    <ul v-else class="m-0 mt-2 list-none p-0">
                        <li v-for="(row, index) in section.rows" :key="index" class="flex items-start justify-between gap-3 border-b border-list-border py-2 text-sm last:border-b-0">
                            <span class="min-w-0 break-words text-list-text">{{ row.label }}</span>
                            <span class="shrink-0 tabular-nums text-list-text-muted">{{ row.value }}</span>
                        </li>
                    </ul>
                </section>
            </div>

            <section class="rounded-xl border border-list-border bg-list-surface p-4 shadow-sm">
                <h2 class="m-0 text-sm font-semibold text-list-text">{{ t('AI_INSIGHTS_EXPLORER') }}</h2>
                <form class="mt-3 grid gap-2 md:grid-cols-3 xl:grid-cols-6" @submit.prevent="loadRuns(1)">
                    <input v-model="search" class="h-9 rounded-lg border border-list-border bg-list-surface px-3 text-sm text-list-text md:col-span-2" type="search" :placeholder="t('AI_INSIGHTS_SEARCH')" :aria-label="t('AI_INSIGHTS_SEARCH')">
                    <select v-model="status" class="h-9 rounded-lg border border-list-border bg-list-surface px-2 text-sm text-list-text" :aria-label="t('AI_INSIGHTS_STATUS')">
                        <option value="">{{ t('AI_INSIGHTS_STATUS') }}</option>
                        <option value="completed">{{ t('INSIGHTS_STATUS_COMPLETED') }}</option>
                        <option value="unrecognized">{{ t('INSIGHTS_STATUS_UNRECOGNIZED') }}</option>
                        <option value="validation_failed">{{ t('INSIGHTS_STATUS_VALIDATION') }}</option>
                        <option value="execution_failed">{{ t('INSIGHTS_STATUS_FAILED') }}</option>
                    </select>
                    <select v-model="kind" class="h-9 rounded-lg border border-list-border bg-list-surface px-2 text-sm text-list-text" :aria-label="t('AI_INSIGHTS_KIND')">
                        <option value="all">{{ t('AI_INSIGHTS_KIND_ALL') }}</option>
                        <option value="initial">{{ t('AI_INSIGHTS_KIND_INITIAL') }}</option>
                        <option value="refinement">{{ t('AI_INSIGHTS_KIND_REFINEMENT') }}</option>
                    </select>
                    <select v-model="feedback" class="h-9 rounded-lg border border-list-border bg-list-surface px-2 text-sm text-list-text" :aria-label="t('AI_INSIGHTS_FEEDBACK')">
                        <option value="all">{{ t('AI_INSIGHTS_FEEDBACK_ALL') }}</option>
                        <option value="positive">{{ t('AI_INSIGHTS_FEEDBACK_POSITIVE_FILTER') }}</option>
                        <option value="negative">{{ t('AI_INSIGHTS_FEEDBACK_NEGATIVE_FILTER') }}</option>
                        <option value="none">{{ t('AI_INSIGHTS_FEEDBACK_NONE') }}</option>
                    </select>
                    <button type="submit" class="inline-flex h-9 cursor-pointer items-center justify-center rounded-full border border-list-border px-3 text-sm font-medium text-list-text">
                        {{ t('AI_INSIGHTS_APPLY') }}
                    </button>
                </form>

                <p v-if="runs.length === 0" class="m-0 mt-4 text-sm text-list-text-muted">{{ t('AI_INSIGHTS_EMPTY') }}</p>
                <div v-else class="mt-3 overflow-x-auto">
                    <table class="w-full min-w-[46rem] border-collapse text-left text-sm">
                        <thead>
                            <tr class="border-b border-list-border text-xs text-list-text-muted">
                                <th class="py-2 pr-3 font-medium">{{ t('AI_INSIGHTS_DATE') }}</th>
                                <th class="py-2 pr-3 font-medium">{{ t('AI_INSIGHTS_PROMPT') }}</th>
                                <th class="py-2 pr-3 font-medium">{{ t('AI_INSIGHTS_INTERPRETER') }}</th>
                                <th class="py-2 pr-3 font-medium">{{ t('AI_INSIGHTS_MODEL') }}</th>
                                <th class="py-2 pr-3 font-medium">{{ t('AI_INSIGHTS_STATUS') }}</th>
                                <th class="py-2 pr-3 font-medium">{{ t('AI_INSIGHTS_TIME') }}</th>
                                <th class="py-2 font-medium">{{ t('AI_INSIGHTS_DETAIL') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="run in runs" :key="run.id" class="border-b border-list-border last:border-b-0">
                                <td class="py-2 pr-3 align-top whitespace-nowrap text-list-text-muted">{{ formatDate(run.createdAt) }}</td>
                                <td class="max-w-xs py-2 pr-3 align-top">
                                    <p class="m-0 line-clamp-2 break-words text-list-text">{{ run.prompt }}</p>
                                    <p v-if="run.refinement || run.feedback" class="m-0 mt-1 text-xs text-list-text-muted">
                                        <span v-if="run.refinement">{{ t('AI_INSIGHTS_REFINEMENT_MARK') }}</span>
                                        <span v-if="run.refinement && run.feedback"> · </span>
                                        <span v-if="run.feedback">{{ run.feedback === 'positive' ? t('AI_INSIGHTS_FEEDBACK_POSITIVE_FILTER') : t('AI_INSIGHTS_FEEDBACK_NEGATIVE_FILTER') }}</span>
                                    </p>
                                </td>
                                <td class="py-2 pr-3 align-top text-list-text">{{ run.interpreter }}</td>
                                <td class="py-2 pr-3 align-top text-list-text">{{ run.model || '—' }}</td>
                                <td class="py-2 pr-3 align-top">
                                    <span class="inline-flex rounded-full bg-primary-light px-2 py-0.5 text-xs font-medium text-primary">{{ statusLabel(run.status) }}</span>
                                </td>
                                <td class="py-2 pr-3 align-top tabular-nums text-list-text-muted">{{ run.durationMs }} ms</td>
                                <td class="py-2 align-top">
                                    <button type="button" class="cursor-pointer text-xs font-medium text-emphasis" @click="openDetail(run.id)">
                                        {{ t('AI_INSIGHTS_DETAIL') }}
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div v-if="lastPage > 1" class="mt-3 flex items-center gap-2">
                    <button type="button" class="cursor-pointer text-xs font-medium text-emphasis disabled:cursor-default disabled:opacity-40" :disabled="page <= 1" @click="loadRuns(page - 1)">‹</button>
                    <span class="text-xs text-list-text-muted">{{ page }} / {{ lastPage }}</span>
                    <button type="button" class="cursor-pointer text-xs font-medium text-emphasis disabled:cursor-default disabled:opacity-40" :disabled="page >= lastPage" @click="loadRuns(page + 1)">›</button>
                </div>
            </section>
        </template>
        </div>

        <div v-if="detail" class="fixed inset-0 z-40 flex justify-end bg-black/20" @click.self="detail = null">
            <aside class="h-full w-full max-w-lg overflow-y-auto border-l border-list-border bg-list-surface p-4 shadow-xl" role="dialog" aria-modal="true" :aria-label="t('AI_INSIGHTS_DETAIL')">
                <div class="flex items-start justify-between gap-3">
                    <h2 class="m-0 text-base font-semibold text-list-text">{{ t('AI_INSIGHTS_DETAIL') }}</h2>
                    <button type="button" class="cursor-pointer text-sm font-medium text-emphasis" @click="detail = null">{{ t('AI_INSIGHTS_CLOSE') }}</button>
                </div>
                <h3 class="m-0 mt-4 text-xs font-semibold uppercase tracking-wide text-list-text-muted">{{ t('AI_INSIGHTS_QUESTION') }}</h3>
                <p class="m-0 mt-1 break-words text-sm text-list-text">{{ detail.prompt }}</p>
                <dl class="mt-4 grid grid-cols-2 gap-2 text-sm">
                    <div><dt class="text-xs text-list-text-muted">{{ t('AI_INSIGHTS_STATUS') }}</dt><dd class="m-0 text-list-text">{{ statusLabel(detail.status) }}</dd></div>
                    <div><dt class="text-xs text-list-text-muted">{{ t('AI_INSIGHTS_TIME') }}</dt><dd class="m-0 text-list-text">{{ detail.durationMs }} ms</dd></div>
                    <div><dt class="text-xs text-list-text-muted">{{ t('AI_INSIGHTS_INTERPRETER') }}</dt><dd class="m-0 text-list-text">{{ detail.interpreter }} · {{ detail.interpreterVersion }}</dd></div>
                    <div><dt class="text-xs text-list-text-muted">{{ t('AI_INSIGHTS_MODEL') }}</dt><dd class="m-0 break-words text-list-text">{{ detail.model || '—' }}<span v-if="detail.promptTemplateVersion"> · {{ detail.promptTemplateVersion }}</span></dd></div>
                </dl>
                <p v-if="detail.errorCode" class="m-0 mt-3 text-sm text-list-text">{{ t('AI_INSIGHTS_ERROR') }}: {{ detail.errorCode }}<span v-if="detail.errorMessage"> — {{ detail.errorMessage }}</span></p>
                <h3 class="m-0 mt-4 text-xs font-semibold uppercase tracking-wide text-list-text-muted">{{ t('AI_INSIGHTS_REPAIR') }}</h3>
                <p class="m-0 mt-1 text-sm text-list-text">{{ repairText }}</p>
                <template v-if="detail.parent">
                    <h3 class="m-0 mt-4 text-xs font-semibold uppercase tracking-wide text-list-text-muted">{{ t('AI_INSIGHTS_CHANGES') }}</h3>
                    <p v-if="detail.changes === null" class="m-0 mt-1 text-sm text-list-text-muted">{{ t('AI_INSIGHTS_CHANGES_UNKNOWN') }}</p>
                    <ul v-else class="m-0 mt-1 list-none p-0">
                        <li v-for="(line, index) in changeLines" :key="index" class="py-1 text-sm text-list-text">{{ line }}</li>
                    </ul>
                </template>
                <h3 class="m-0 mt-4 text-xs font-semibold uppercase tracking-wide text-list-text-muted">{{ t('AI_INSIGHTS_QUERY') }}</h3>
                <pre class="mt-1 max-h-60 overflow-auto whitespace-pre-wrap break-words rounded-lg border border-list-border bg-primary-light/40 p-2 text-xs text-list-text">{{ pretty(detail.structuredQuery) }}</pre>
                <h3 class="m-0 mt-4 text-xs font-semibold uppercase tracking-wide text-list-text-muted">{{ t('AI_INSIGHTS_VISUAL') }}</h3>
                <pre class="mt-1 max-h-60 overflow-auto whitespace-pre-wrap break-words rounded-lg border border-list-border bg-primary-light/40 p-2 text-xs text-list-text">{{ pretty(detail.visualization) }}</pre>
                <h3 class="m-0 mt-4 text-xs font-semibold uppercase tracking-wide text-list-text-muted">{{ t('AI_INSIGHTS_TRACE') }}</h3>
                <p v-if="!detail.trace" class="m-0 mt-1 text-sm text-list-text-muted">{{ t('AI_INSIGHTS_TRACE_HIDDEN') }}</p>
                <template v-else>
                    <p v-if="detail.trace.tokenUsage" class="m-0 mt-1 text-xs text-list-text-muted">{{ t('AI_INSIGHTS_TOKENS') }}: {{ detail.trace.tokenUsage.total_tokens ?? '—' }}</p>
                    <pre class="mt-1 max-h-60 overflow-auto whitespace-pre-wrap break-words rounded-lg border border-list-border bg-primary-light/40 p-2 text-xs text-list-text">{{ pretty(detail.trace) }}</pre>
                </template>
                <h3 class="m-0 mt-4 text-xs font-semibold uppercase tracking-wide text-list-text-muted">{{ t('AI_INSIGHTS_CHAIN') }}</h3>
                <p v-if="!detail.parent && detail.refinements.length === 0" class="m-0 mt-1 text-sm text-list-text-muted">{{ t('AI_INSIGHTS_NO_SECTION') }}</p>
                <ul v-else class="m-0 mt-1 list-none p-0">
                    <li v-if="detail.parent">
                        <button type="button" class="cursor-pointer py-1 text-left text-sm text-emphasis" @click="openDetail(detail.parent.id)">{{ detail.parent.prompt }}</button>
                    </li>
                    <li v-for="item in detail.refinements" :key="item.id">
                        <button type="button" class="cursor-pointer py-1 text-left text-sm text-emphasis" @click="openDetail(item.id)">{{ item.prompt }}</button>
                    </li>
                </ul>
                <h3 class="m-0 mt-4 text-xs font-semibold uppercase tracking-wide text-list-text-muted">{{ t('AI_INSIGHTS_FEEDBACK') }}</h3>
                <p class="m-0 mt-1 text-sm text-list-text">{{ feedbackText }}</p>
                <h3 class="m-0 mt-4 text-xs font-semibold uppercase tracking-wide text-list-text-muted">{{ t('AI_INSIGHTS_SAVED_DASHBOARD') }}</h3>
                <p v-if="detail.saved.length === 0" class="m-0 mt-1 text-sm text-list-text-muted">{{ t('AI_INSIGHTS_NO_SECTION') }}</p>
                <ul v-else class="m-0 mt-1 list-none p-0 text-sm text-list-text">
                    <li v-for="item in detail.saved" :key="item.id">{{ item.title }}</li>
                </ul>
            </aside>
        </div>
    </PageLayout>
</template>

<script lang="ts" setup>
    import { PageLayout, UiBarChart, UiStatCard } from '@freelance/vue-ui';
    import { Icon } from '@iconify/vue';
    import { computed, onMounted, ref } from 'vue';
    import { useI18n } from 'vue-i18n';
    import http from '@/utils/http';

    defineOptions({ name: 'AiInsightsPage' });

    interface Summary {
        prompts: number;
        completed: number;
        unrecognized: number;
        failed: number;
        refinements: number;
        saved: number;
        feedback: { positive: number; negative: number };
        ai: number;
        averageDurationMs: number | null;
        topics: Array<{ intent: string; total: number }>;
        visualizations: Array<{ type: string; total: number }>;
        failures: Array<{ prompt: string; status: string; errorCode: string | null; total: number }>;
        refinementPatterns: Array<{ from: string; to: string; total: number }>;
        savedTopics: Array<{ intent: string; total: number }>;
        versions: Array<{
            interpreterVersion: string;
            templateVersion: string | null;
            model: string | null;
            total: number;
            completed: number;
            invalid: number;
            repairAttempted: number;
            repairSucceeded: number;
            refinements: number;
            negativeFeedback: number;
            averageDurationMs: number | null;
        }>;
        problems: {
            errors: Array<{ code: string; total: number }>;
            unrecognized: Array<{ intent: string; total: number }>;
            invalidPlans: number;
            repair: { attempted: number; succeeded: number };
        };
        refinementChanges: {
            changes: Array<{ type: string; total: number }>;
            charts: Array<{ from: string; to: string; total: number }>;
        };
    }

    interface Change {
        type: string;
        from?: string;
        to?: string;
        field?: string;
        value?: string | boolean | number | null;
    }

    interface RunRow {
        id: string;
        prompt: string;
        interpreter: string;
        model: string | null;
        status: string;
        durationMs: number;
        refinement: boolean;
        feedback: 'positive' | 'negative' | null;
        createdAt: string;
    }

    interface Detail {
        id: string;
        prompt: string;
        status: string;
        interpreter: string;
        interpreterVersion: string;
        promptTemplateVersion: string | null;
        model: string | null;
        durationMs: number;
        errorCode: string | null;
        errorMessage: string | null;
        structuredQuery: unknown;
        visualization: unknown;
        parent: { id: string; prompt: string } | null;
        refinements: Array<{ id: string; prompt: string }>;
        saved: Array<{ id: number; title: string }>;
        feedback: { positive: boolean; reason: string | null; comment: string | null } | null;
        trace: { tokenUsage: { total_tokens?: number } | null } | null;
        repair: { attempted: boolean; succeeded: boolean; durationMs: number | null; errors: string[] };
        changes: Change[] | null;
    }

    const { t, locale } = useI18n();
    const from = ref(dateInput(addDays(-29)));
    const to = ref(dateInput(new Date()));
    const summary = ref<Summary | null>(null);
    const runs = ref<RunRow[]>([]);
    const page = ref(1);
    const lastPage = ref(1);
    const search = ref('');
    const status = ref('');
    const kind = ref('all');
    const feedback = ref('all');
    const detail = ref<Detail | null>(null);
    const loading = ref(true);
    const failed = ref(false);

    const cards = computed(() => {
        const data = summary.value;
        if (!data) return [];
        return [
            { label: t('AI_INSIGHTS_PROMPTS'), value: data.prompts, icon: 'material-symbols:chat-outline-rounded' },
            { label: t('AI_INSIGHTS_COMPLETED'), value: data.completed, icon: 'material-symbols:check-circle-outline-rounded' },
            { label: t('AI_INSIGHTS_UNRECOGNIZED'), value: data.unrecognized, icon: 'material-symbols:help-outline-rounded' },
            { label: t('AI_INSIGHTS_FAILED'), value: data.failed, icon: 'material-symbols:error-outline-rounded' },
            { label: t('AI_INSIGHTS_REFINEMENTS'), value: data.refinements, icon: 'material-symbols:alt-route-rounded' },
            { label: t('AI_INSIGHTS_SAVED'), value: data.saved, icon: 'material-symbols:bookmark-outline-rounded' },
            { label: t('AI_INSIGHTS_FEEDBACK_POSITIVE'), value: data.feedback.positive, icon: 'material-symbols:thumb-up-outline-rounded' },
            { label: t('AI_INSIGHTS_FEEDBACK_NEGATIVE'), value: data.feedback.negative, icon: 'material-symbols:thumb-down-outline-rounded' },
            { label: t('AI_INSIGHTS_AI_USAGE'), value: data.ai, icon: 'material-symbols:auto-awesome-outline-rounded' },
            { label: t('AI_INSIGHTS_DURATION'), value: data.averageDurationMs === null ? '—' : `${data.averageDurationMs} ms`, icon: 'material-symbols:timer-outline-rounded' },
        ];
    });

    const sections = computed(() => {
        const data = summary.value;
        if (!data) return [];
        return [
            { title: t('AI_INSIGHTS_TOPICS'), note: '', chart: false, orientation: 'vertical', rows: data.topics.map((item) => ({ label: item.intent, value: String(item.total) })) },
            { title: t('AI_INSIGHTS_VISUALS'), note: '', chart: true, orientation: 'vertical', rows: data.visualizations.map((item) => ({ label: visualName(item.type), value: String(item.total) })) },
            { title: t('AI_INSIGHTS_FAILURES'), note: '', chart: true, orientation: 'horizontal', rows: data.failures.map((item) => ({ label: item.prompt, value: String(item.total) })) },
            { title: t('AI_INSIGHTS_PATTERNS'), note: '', chart: false, orientation: 'vertical', rows: data.refinementPatterns.map((item) => ({ label: `${item.from} → ${item.to}`, value: String(item.total) })) },
            { title: t('AI_INSIGHTS_SAVED_TOPICS'), note: '', chart: false, orientation: 'vertical', rows: data.savedTopics.map((item) => ({ label: item.intent, value: String(item.total) })) },
            {
                title: t('AI_INSIGHTS_VERSIONS'),
                note: t('AI_INSIGHTS_VERSION_NOTE'),
                chart: false,
                orientation: 'vertical',
                rows: data.versions.map((item) => ({
                    label: [item.interpreterVersion, item.templateVersion, item.model].filter(Boolean).join(' · '),
                    value: t('AI_INSIGHTS_VERSION_STATS', {
                        completed: item.completed,
                        total: item.total,
                        invalid: item.invalid,
                        repairSucceeded: item.repairSucceeded,
                        repairAttempted: item.repairAttempted,
                        refinements: item.refinements,
                        negative: item.negativeFeedback,
                        duration: item.averageDurationMs === null ? '—' : `${item.averageDurationMs} ms`,
                    }),
                })),
            },
        ];
    });

    const repairText = computed(() => {
        const repair = detail.value?.repair;
        if (!repair?.attempted) return t('AI_INSIGHTS_REPAIR_NONE');
        const outcome = repair.succeeded ? t('AI_INSIGHTS_REPAIR_OK') : t('AI_INSIGHTS_REPAIR_FAILED');
        const duration = repair.durationMs === null ? '' : ` · ${repair.durationMs} ms`;
        const errors = repair.errors.length > 0 ? ` · ${repair.errors.join(', ')}` : '';
        return `${outcome}${duration}${errors}`;
    });

    const changeLines = computed(() => {
        const changes = detail.value?.changes;
        if (!changes || changes.length === 0) return [t('AI_INSIGHTS_CHANGES_NONE')];
        return changes.map((change) => formatChange(change));
    });

    const feedbackText = computed(() => {
        const item = detail.value?.feedback;
        if (!item) return t('AI_INSIGHTS_FEEDBACK_NONE');
        const tone = item.positive ? t('AI_INSIGHTS_FEEDBACK_POSITIVE_FILTER') : t('AI_INSIGHTS_FEEDBACK_NEGATIVE_FILTER');
        return [tone, item.reason, item.comment].filter(Boolean).join(' · ');
    });

    function dateInput(date: Date): string {
        const local = new Date(date.getTime() - date.getTimezoneOffset() * 60000);
        return local.toISOString().slice(0, 10);
    }

    function addDays(days: number): Date {
        const date = new Date();
        date.setDate(date.getDate() + days);
        return date;
    }

    function formatDate(value: string): string {
        const date = new Date(value);
        if (Number.isNaN(date.getTime())) return value;
        return new Intl.DateTimeFormat(locale.value, { dateStyle: 'medium', timeStyle: 'short' }).format(date);
    }

    function statusLabel(statusValue: string): string {
        if (statusValue === 'completed') return t('INSIGHTS_STATUS_COMPLETED');
        if (statusValue === 'validation_failed') return t('INSIGHTS_STATUS_VALIDATION');
        if (statusValue === 'execution_failed') return t('INSIGHTS_STATUS_FAILED');
        return t('INSIGHTS_STATUS_UNRECOGNIZED');
    }

    function showStatus(value: string): void {
        status.value = value;
        kind.value = 'all';
        void loadRuns(1);
    }

    function showKind(value: string): void {
        kind.value = value;
        status.value = '';
        void loadRuns(1);
    }

    function visualName(value: string | undefined): string {
        if (value === 'kpi') return t('AI_INSIGHTS_VISUAL_KPI');
        if (value === 'bar') return t('AI_INSIGHTS_VISUAL_BAR');
        if (value === 'table') return t('AI_INSIGHTS_VISUAL_TABLE');
        if (value === 'pie') return t('AI_INSIGHTS_VISUAL_PIE');
        return value || '—';
    }

    function filterName(field: string | undefined, value: Change['value']): string {
        if (field === 'is_active' && value === true) return t('AI_INSIGHTS_FILTER_ACTIVE');
        return field || '—';
    }

    function changeLabel(type: string): string {
        const labels: Record<string, string> = {
            visualization_changed: t('AI_INSIGHTS_CHANGE_VISUAL', { from: '', to: '' }),
            visualization_added: t('AI_INSIGHTS_CHANGE_VISUAL_ADDED', { value: '' }),
            visualization_removed: t('AI_INSIGHTS_CHANGE_VISUAL_REMOVED', { value: '' }),
            filter_added: t('AI_INSIGHTS_CHANGE_FILTER_ADDED', { field: '' }),
            filter_removed: t('AI_INSIGHTS_CHANGE_FILTER_REMOVED', { field: '' }),
            filter_changed: t('AI_INSIGHTS_CHANGE_FILTER_CHANGED', { field: '' }),
            metric_changed: t('AI_INSIGHTS_CHANGE_METRIC', { from: '', to: '' }),
            metric_added: t('AI_INSIGHTS_CHANGE_METRIC_ADDED', { value: '' }),
            metric_removed: t('AI_INSIGHTS_CHANGE_METRIC_REMOVED', { value: '' }),
            grouping_changed: t('AI_INSIGHTS_CHANGE_GROUP', { from: '', to: '' }),
            grouping_added: t('AI_INSIGHTS_CHANGE_GROUP_ADDED', { value: '' }),
            grouping_removed: t('AI_INSIGHTS_CHANGE_GROUP_REMOVED', { value: '' }),
            sort_changed: t('AI_INSIGHTS_CHANGE_SORT', { field: '', from: '', to: '' }),
            sort_added: t('AI_INSIGHTS_CHANGE_SORT_ADDED', { field: '', value: '' }),
            sort_removed: t('AI_INSIGHTS_CHANGE_SORT_REMOVED', { field: '', value: '' }),
        };
        return (labels[type] ?? type).replace(/[:→.\s]+$/u, '').trim() || type;
    }

    function formatChange(change: Change): string {
        const from = visualName(change.from);
        const to = visualName(change.to);
        if (change.type === 'visualization_changed') return t('AI_INSIGHTS_CHANGE_VISUAL', { from, to });
        if (change.type === 'visualization_added') return t('AI_INSIGHTS_CHANGE_VISUAL_ADDED', { value: visualName(String(change.value ?? '')) });
        if (change.type === 'visualization_removed') return t('AI_INSIGHTS_CHANGE_VISUAL_REMOVED', { value: visualName(String(change.value ?? '')) });
        if (change.type === 'filter_added') return t('AI_INSIGHTS_CHANGE_FILTER_ADDED', { field: filterName(change.field, change.value) });
        if (change.type === 'filter_removed') return t('AI_INSIGHTS_CHANGE_FILTER_REMOVED', { field: filterName(change.field, change.value) });
        if (change.type === 'filter_changed') return t('AI_INSIGHTS_CHANGE_FILTER_CHANGED', { field: change.field ?? '—' });
        if (change.type === 'metric_changed') return t('AI_INSIGHTS_CHANGE_METRIC', { from: change.from ?? '—', to: change.to ?? '—' });
        if (change.type === 'metric_added') return t('AI_INSIGHTS_CHANGE_METRIC_ADDED', { value: String(change.value ?? '—') });
        if (change.type === 'metric_removed') return t('AI_INSIGHTS_CHANGE_METRIC_REMOVED', { value: String(change.value ?? '—') });
        if (change.type === 'grouping_changed') return t('AI_INSIGHTS_CHANGE_GROUP', { from: change.from ?? '—', to: change.to ?? '—' });
        if (change.type === 'grouping_added') return t('AI_INSIGHTS_CHANGE_GROUP_ADDED', { value: String(change.value ?? '—') });
        if (change.type === 'grouping_removed') return t('AI_INSIGHTS_CHANGE_GROUP_REMOVED', { value: String(change.value ?? '—') });
        if (change.type === 'sort_changed') return t('AI_INSIGHTS_CHANGE_SORT', { field: change.field ?? '—', from: change.from ?? '—', to: change.to ?? '—' });
        if (change.type === 'sort_added') return t('AI_INSIGHTS_CHANGE_SORT_ADDED', { field: change.field ?? '—', value: String(change.value ?? '—') });
        if (change.type === 'sort_removed') return t('AI_INSIGHTS_CHANGE_SORT_REMOVED', { field: change.field ?? '—', value: String(change.value ?? '—') });
        return change.type;
    }

    function pretty(value: unknown): string {
        if (value === null || value === undefined) return '—';
        return JSON.stringify(value, null, 2);
    }

    async function apply(): Promise<void> {
        loading.value = true;
        failed.value = false;
        try {
            const response = await http.get('insights/diagnostics/summary', { params: { from: from.value, to: to.value } });
            summary.value = response.data.data as Summary;
            await loadRuns(1);
        } catch {
            failed.value = true;
            summary.value = null;
        } finally {
            loading.value = false;
        }
    }

    async function loadRuns(nextPage: number): Promise<void> {
        const response = await http.get('insights/diagnostics/runs', {
            params: {
                from: from.value,
                to: to.value,
                page: nextPage,
                q: search.value || undefined,
                status: status.value || undefined,
                kind: kind.value,
                feedback: feedback.value,
            },
        });
        const data = response.data.data as { items: RunRow[]; currentPage: number; lastPage: number };
        runs.value = data.items;
        page.value = data.currentPage;
        lastPage.value = data.lastPage;
    }

    async function openDetail(id: string): Promise<void> {
        const response = await http.get(`insights/diagnostics/runs/${id}`);
        detail.value = response.data.data as Detail;
    }

    onMounted(() => {
        void apply();
    });
</script>
