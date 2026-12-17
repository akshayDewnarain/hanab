<template>
    <section :class="embedded ? '' : 'rounded-xl border border-list-border bg-list-surface p-3 shadow-sm'">
        <p class="m-0 text-xs leading-5 text-list-text-muted">{{ t('INSIGHTS_MONITORING_NOTICE') }}</p>

        <div v-if="runId" class="mt-3 flex flex-col gap-2">
            <div class="flex flex-wrap items-center gap-2">
                <p class="m-0 text-sm text-list-text">{{ t('INSIGHTS_FEEDBACK_QUESTION') }}</p>
                <button type="button" class="inline-flex h-8 cursor-pointer items-center rounded-full border border-list-border px-3 text-xs font-medium text-list-text" @click="sendFeedback(true)">
                    {{ t('INSIGHTS_FEEDBACK_YES') }}
                </button>
                <button type="button" class="inline-flex h-8 cursor-pointer items-center rounded-full border border-list-border px-3 text-xs font-medium text-list-text" @click="negative = true">
                    {{ t('INSIGHTS_FEEDBACK_NO') }}
                </button>
                <span v-if="feedbackSaved" class="text-xs text-list-text-muted">{{ t('INSIGHTS_FEEDBACK_THANKS') }}</span>
            </div>
            <form v-if="negative" class="flex flex-col gap-2" @submit.prevent="sendFeedback(false)">
                <select v-model="reason" class="h-9 rounded-lg border border-list-border bg-list-surface px-2 text-sm text-list-text" required>
                    <option disabled value="">{{ t('INSIGHTS_FEEDBACK_COMMENT') }}</option>
                    <option v-for="item in reasons" :key="item.id" :value="item.id">{{ t(item.label) }}</option>
                </select>
                <input v-model="comment" class="h-9 rounded-lg border border-list-border bg-list-surface px-3 text-sm text-list-text" maxlength="500" type="text" :placeholder="t('INSIGHTS_FEEDBACK_COMMENT')">
                <button type="submit" class="inline-flex h-8 w-fit cursor-pointer items-center rounded-full bg-primary px-3 text-xs font-medium text-on-brand">
                    {{ t('INSIGHTS_SAVE_ACTION') }}
                </button>
            </form>
        </div>

        <div v-if="canSave && runId" class="mt-3">
            <button v-if="!saving" type="button" class="inline-flex h-8 cursor-pointer items-center rounded-full border border-list-border px-3 text-xs font-medium text-list-text" @click="saving = true">
                {{ t('INSIGHTS_SAVE') }}
            </button>
            <form v-else class="flex flex-col gap-2" @submit.prevent="save">
                <label class="flex flex-col gap-1 text-xs font-medium text-list-text">
                    {{ t('INSIGHTS_TITLE_FIELD') }}
                    <input v-model="title" class="h-9 rounded-lg border border-list-border bg-list-surface px-3 text-sm font-normal text-list-text" maxlength="80" required type="text">
                </label>
                <label class="flex flex-col gap-1 text-xs font-medium text-list-text">
                    {{ t('INSIGHTS_DESCRIPTION_FIELD') }}
                    <textarea v-model="description" class="min-h-16 rounded-lg border border-list-border bg-list-surface px-3 py-2 text-sm font-normal text-list-text" maxlength="500" />
                </label>
                <div class="flex gap-2">
                    <button type="submit" class="inline-flex h-8 cursor-pointer items-center rounded-full bg-primary px-3 text-xs font-medium text-on-brand" :disabled="busy">
                        {{ t('INSIGHTS_SAVE_ACTION') }}
                    </button>
                    <button type="button" class="inline-flex h-8 cursor-pointer items-center rounded-full border border-list-border px-3 text-xs font-medium text-list-text" @click="saving = false">
                        {{ t('INSIGHTS_FORM_CANCEL') }}
                    </button>
                </div>
            </form>
            <p v-if="savedNotice" class="m-0 mt-2 text-xs text-list-text-muted">{{ t('INSIGHTS_SAVED_NOTICE') }}</p>
        </div>

        <div class="mt-3 flex flex-wrap gap-2 border-t border-list-border pt-3">
            <button type="button" class="inline-flex h-8 cursor-pointer items-center gap-1 rounded-full border border-list-border px-3 text-xs font-medium text-list-text" :aria-expanded="panel === 'history'" @click="toggle('history')">
                <Icon class="size-3.5" icon="material-symbols:history-rounded" />
                {{ t('INSIGHTS_RUN_HISTORY') }}
            </button>
            <button type="button" class="inline-flex h-8 cursor-pointer items-center gap-1 rounded-full border border-list-border px-3 text-xs font-medium text-list-text" :aria-expanded="panel === 'saved'" @click="toggle('saved')">
                <Icon class="size-3.5" icon="material-symbols:bookmark-outline-rounded" />
                {{ t('INSIGHTS_MY_DASHBOARDS') }}
            </button>
            <button type="button" class="inline-flex h-8 cursor-pointer items-center gap-1 rounded-full border border-list-border px-3 text-xs font-medium text-list-text" :aria-expanded="panel === 'suggested'" @click="toggle('suggested')">
                <Icon class="size-3.5" icon="material-symbols:lightbulb-outline-rounded" />
                {{ t('INSIGHTS_SUGGESTED') }}
            </button>
        </div>

        <p v-if="error" class="m-0 mt-2 text-sm text-list-text" role="alert">{{ t('INSIGHTS_ERROR') }}</p>

        <div v-if="panel === 'history'" class="mt-3">
            <p v-if="history.length === 0" class="m-0 text-sm text-list-text-muted">{{ t('INSIGHTS_HISTORY_EMPTY') }}</p>
            <ul v-else class="m-0 flex list-none flex-col gap-2 p-0">
                <li v-for="item in history" :key="item.id" class="flex items-start justify-between gap-3 rounded-lg border border-list-border px-3 py-2">
                    <div class="min-w-0">
                        <p class="m-0 line-clamp-2 break-words text-sm text-list-text">{{ item.prompt }}</p>
                        <p class="m-0 mt-1 text-xs text-list-text-muted">{{ formatDate(item.createdAt) }} · {{ statusLabel(item.status) }}<span v-if="item.intent"> · {{ item.intent }}</span></p>
                    </div>
                    <button v-if="item.status === 'completed'" type="button" class="shrink-0 cursor-pointer text-xs font-medium text-emphasis" @click="openRun(item.id)">
                        {{ t('INSIGHTS_OPEN') }}
                    </button>
                    <button v-else type="button" class="shrink-0 cursor-pointer text-xs font-medium text-emphasis" @click="emit('retry', item.prompt)">
                        {{ t('INSIGHTS_RETRY') }}
                    </button>
                </li>
            </ul>
            <button v-if="historyPage < historyLast" type="button" class="mt-2 cursor-pointer text-xs font-medium text-emphasis" @click="loadHistory(historyPage + 1)">
                {{ t('INSIGHTS_MORE') }}
            </button>
        </div>

        <div v-else-if="panel === 'saved'" class="mt-3">
            <p v-if="saved.length === 0" class="m-0 text-sm text-list-text-muted">{{ t('INSIGHTS_SAVED_EMPTY') }}</p>
            <ul v-else class="m-0 flex list-none flex-col gap-2 p-0">
                <li v-for="item in saved" :key="item.id" class="rounded-lg border border-list-border px-3 py-2">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="m-0 truncate text-sm font-medium text-list-text">{{ item.title }}</p>
                            <p v-if="item.description" class="m-0 mt-0.5 line-clamp-2 text-xs text-list-text-muted">{{ item.description }}</p>
                        </div>
                        <button type="button" class="shrink-0 cursor-pointer text-xs font-medium text-emphasis" @click="openSaved(item.id)">
                            {{ t('INSIGHTS_OPEN') }}
                        </button>
                    </div>
                    <div class="mt-2 flex flex-wrap gap-2">
                        <button type="button" class="cursor-pointer text-xs font-medium text-list-text-muted" @click="editing = editing === item.id ? null : item.id">
                            {{ t('INSIGHTS_RENAME') }}
                        </button>
                        <button type="button" class="cursor-pointer text-xs font-medium text-list-text-muted" @click="confirmDelete = confirmDelete === item.id ? null : item.id">
                            {{ t('INSIGHTS_DELETE') }}
                        </button>
                    </div>
                    <form v-if="editing === item.id" class="mt-2 flex flex-col gap-2" @submit.prevent="rename(item)">
                        <input v-model="item.title" class="h-9 rounded-lg border border-list-border bg-list-surface px-3 text-sm text-list-text" maxlength="80" required type="text" :aria-label="t('INSIGHTS_TITLE_FIELD')">
                        <input v-model="item.description" class="h-9 rounded-lg border border-list-border bg-list-surface px-3 text-sm text-list-text" maxlength="500" type="text" :aria-label="t('INSIGHTS_DESCRIPTION_FIELD')">
                        <button type="submit" class="inline-flex h-8 w-fit cursor-pointer items-center rounded-full bg-primary px-3 text-xs font-medium text-on-brand">
                            {{ t('INSIGHTS_SAVE_ACTION') }}
                        </button>
                    </form>
                    <div v-if="confirmDelete === item.id" class="mt-2 flex items-center gap-2">
                        <span class="text-xs text-list-text">{{ t('INSIGHTS_DELETE_CONFIRM') }}</span>
                        <button type="button" class="cursor-pointer text-xs font-medium text-emphasis" @click="remove(item.id)">{{ t('INSIGHTS_DELETE') }}</button>
                        <button type="button" class="cursor-pointer text-xs font-medium text-list-text-muted" @click="confirmDelete = null">{{ t('INSIGHTS_FORM_CANCEL') }}</button>
                    </div>
                </li>
            </ul>
        </div>

        <div v-else-if="panel === 'suggested'" class="mt-3">
            <p v-if="suggestions.length === 0" class="m-0 text-sm text-list-text-muted">{{ t('INSIGHTS_SUGGESTED_EMPTY') }}</p>
            <ul v-else class="m-0 flex list-none flex-col gap-2 p-0">
                <li v-for="item in suggestions" :key="`${item.kind}-${item.id}`">
                    <button type="button" class="flex w-full cursor-pointer flex-col rounded-lg border border-list-border px-3 py-2 text-left" @click="openSuggestion(item)">
                        <span class="line-clamp-2 break-words text-sm font-medium text-list-text">{{ item.title }}</span>
                        <span v-if="item.description" class="mt-0.5 line-clamp-2 text-xs text-list-text-muted">{{ item.description }}</span>
                    </button>
                </li>
            </ul>
        </div>
    </section>
</template>

<script lang="ts" setup>
    import { Icon } from '@iconify/vue';
    import { onMounted, ref, watch } from 'vue';
    import { useI18n } from 'vue-i18n';
    import type { InsightDashboard } from '@/modules/types/insights/InsightDashboard';
    import http from '@/utils/http';
    import { prepareApiCsrf } from '@/utils/prepareApiCsrf';

    defineOptions({ name: 'InsightsLibrary' });

    const props = withDefaults(
        defineProps<{
            runId: string | null;
            canSave: boolean;
            refreshKey: number;
            embedded?: boolean;
        }>(),
        { embedded: false },
    );

    const emit = defineEmits<{
        opened: [dashboard: InsightDashboard];
        retry: [prompt: string];
    }>();

    interface HistoryItem {
        id: string;
        prompt: string;
        status: string;
        intent: string | null;
        createdAt: string;
        saved: boolean;
    }

    interface SavedItem {
        id: number;
        title: string;
        description: string | null;
    }

    interface SuggestionItem {
        kind: 'saved' | 'run';
        id: string | number;
        title: string;
        description: string | null;
    }

    const { t, locale } = useI18n();
    const panel = ref<'history' | 'saved' | 'suggested' | null>(null);
    const history = ref<HistoryItem[]>([]);
    const historyPage = ref(1);
    const historyLast = ref(1);
    const saved = ref<SavedItem[]>([]);
    const suggestions = ref<SuggestionItem[]>([]);
    const error = ref(false);
    const busy = ref(false);
    const saving = ref(false);
    const savedNotice = ref(false);
    const title = ref('');
    const description = ref('');
    const negative = ref(false);
    const reason = ref('');
    const comment = ref('');
    const feedbackSaved = ref(false);
    const editing = ref<number | null>(null);
    const confirmDelete = ref<number | null>(null);
    const reasons = [
        { id: 'misunderstood', label: 'INSIGHTS_FEEDBACK_MISUNDERSTOOD' },
        { id: 'wrong_data', label: 'INSIGHTS_FEEDBACK_WRONG_DATA' },
        { id: 'wrong_visualization', label: 'INSIGHTS_FEEDBACK_WRONG_VISUAL' },
        { id: 'missing_information', label: 'INSIGHTS_FEEDBACK_MISSING' },
        { id: 'other', label: 'INSIGHTS_FEEDBACK_OTHER' },
    ];

    function statusLabel(status: string): string {
        if (status === 'completed') return t('INSIGHTS_STATUS_COMPLETED');
        if (status === 'validation_failed') return t('INSIGHTS_STATUS_VALIDATION');
        if (status === 'execution_failed') return t('INSIGHTS_STATUS_FAILED');
        return t('INSIGHTS_STATUS_UNRECOGNIZED');
    }

    function formatDate(value: string): string {
        const date = new Date(value);
        if (Number.isNaN(date.getTime())) return value;
        return new Intl.DateTimeFormat(locale.value, { dateStyle: 'medium', timeStyle: 'short' }).format(date);
    }

    async function loadHistory(page: number): Promise<void> {
        const response = await http.get('insights/runs', { params: { page } });
        const data = response.data.data as { items: HistoryItem[]; currentPage: number; lastPage: number };
        history.value = page === 1 ? data.items : [...history.value, ...data.items];
        historyPage.value = data.currentPage;
        historyLast.value = data.lastPage;
    }

    async function loadSaved(): Promise<void> {
        const response = await http.get('insights/saved');
        saved.value = response.data.data as SavedItem[];
    }

    async function loadSuggestions(): Promise<void> {
        const response = await http.get('insights/suggestions');
        suggestions.value = response.data.data as SuggestionItem[];
    }

    async function refresh(): Promise<void> {
        error.value = false;
        try {
            await Promise.all([loadHistory(1), loadSaved(), loadSuggestions()]);
        } catch {
            error.value = true;
        }
    }

    function toggle(next: 'history' | 'saved' | 'suggested'): void {
        panel.value = panel.value === next ? null : next;
    }

    async function openRun(id: string): Promise<void> {
        await open(`insights/runs/${id}/reopen`);
    }

    async function openSaved(id: number): Promise<void> {
        await open(`insights/saved/${id}/open`);
    }

    async function openSuggestion(item: SuggestionItem): Promise<void> {
        if (item.kind === 'saved') await openSaved(Number(item.id));
        else await openRun(String(item.id));
    }

    async function open(url: string): Promise<void> {
        error.value = false;
        try {
            await prepareApiCsrf();
            const response = await http.post(url);
            emit('opened', response.data.data as InsightDashboard);
        } catch {
            error.value = true;
        }
    }

    async function save(): Promise<void> {
        if (!props.runId || busy.value) return;
        busy.value = true;
        error.value = false;
        try {
            await prepareApiCsrf();
            await http.post('insights/saved', {
                runId: props.runId,
                title: title.value,
                description: description.value || null,
            });
            saving.value = false;
            savedNotice.value = true;
            title.value = '';
            description.value = '';
            await refresh();
        } catch {
            error.value = true;
        } finally {
            busy.value = false;
        }
    }

    async function rename(item: SavedItem): Promise<void> {
        error.value = false;
        try {
            await prepareApiCsrf();
            await http.patch(`insights/saved/${item.id}`, {
                title: item.title,
                description: item.description,
            });
            editing.value = null;
            await loadSuggestions();
        } catch {
            error.value = true;
        }
    }

    async function remove(id: number): Promise<void> {
        error.value = false;
        try {
            await prepareApiCsrf();
            await http.delete(`insights/saved/${id}`);
            confirmDelete.value = null;
            await refresh();
        } catch {
            error.value = true;
        }
    }

    async function sendFeedback(positive: boolean): Promise<void> {
        if (!props.runId) return;
        if (!positive && reason.value === '') return;
        error.value = false;
        try {
            await prepareApiCsrf();
            await http.post(`insights/runs/${props.runId}/feedback`, {
                positive,
                reason: positive ? null : reason.value,
                comment: comment.value || null,
            });
            feedbackSaved.value = true;
            if (positive) negative.value = false;
        } catch {
            error.value = true;
        }
    }

    watch(() => props.refreshKey, () => {
        void refresh();
    });

    watch(() => props.runId, () => {
        feedbackSaved.value = false;
        negative.value = false;
        reason.value = '';
        comment.value = '';
        savedNotice.value = false;
    });

    onMounted(() => {
        void refresh();
    });
</script>
