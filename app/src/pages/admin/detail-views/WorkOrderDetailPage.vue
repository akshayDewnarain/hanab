<template>
    <DetailView
        background-effect="soft-wave"
        icon="material-symbols:assignment-outline-rounded"
        :description="description"
        :labels="{ loading: t('WORK_ORDER_LOADING'), tabs: t('WORK_ORDER_SECTIONS') }"
        :loading="loading"
        :status="headerStatus"
        :title="order?.number || t('WORK_ORDER')"
    >
        <div v-if="order" class="mx-auto flex w-full max-w-6xl flex-col gap-4 pb-8">
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" class="cursor-pointer text-sm font-semibold text-primary" @click="router.push({ name: 'admin-work-orders-overview' })">
                    {{ t('WORK_ORDER_BACK') }}
                </button>
                <span class="rounded-full bg-list-canvas px-2 py-0.5 text-xs font-semibold text-list-text">{{ t('GENERAL_' + order.priority.toUpperCase()) }}</span>
                <span class="text-sm text-list-text-muted">{{ order.customer?.name }} · {{ order.site_name }}</span>
            </div>

            <div v-if="lifecycleNote" class="flex items-start gap-3 rounded-xl border border-list-border bg-list-canvas px-4 py-3" role="status">
                <Icon class="mt-0.5 size-5 shrink-0 text-primary" icon="material-symbols:info-outline-rounded" aria-hidden="true" />
                <p class="m-0 text-sm leading-6 text-list-text">{{ lifecycleNote }}</p>
            </div>

            <p v-if="formError" class="m-0 text-sm font-medium text-error" role="alert">{{ formError }}</p>

            <div v-if="statusActions.length" class="flex flex-col gap-2">
                <div class="flex flex-wrap gap-2">
                    <button
                        v-for="action in statusActions"
                        :key="action"
                        type="button"
                        class="cursor-pointer rounded-lg border border-list-border bg-list-surface px-3 py-2 text-sm font-semibold text-list-text disabled:opacity-60"
                        :disabled="busy"
                        @click="beginStatus(action)"
                    >
                        {{ t('WO_TRANSITION_' + action.toUpperCase()) }}
                    </button>
                </div>
                <form v-if="pendingStatus === 'completed'" class="flex flex-col gap-2 rounded-xl border border-list-border bg-list-surface p-3" @submit.prevent="changeStatus('completed')">
                    <label class="text-sm font-medium text-list-text" for="work-order-resolution">{{ t('WORK_ORDER_RESOLUTION_PROMPT') }}</label>
                    <textarea id="work-order-resolution" v-model="resolution" required class="rounded-lg border px-3 py-2 text-sm" :class="errorContext === 'resolution' ? 'border-error' : 'border-list-border'" rows="3" />
                    <button class="w-fit cursor-pointer rounded-lg bg-primary px-3 py-2 text-sm font-semibold text-on-brand disabled:opacity-60" :disabled="busy" type="submit">{{ t('WO_TRANSITION_COMPLETED') }}</button>
                </form>
            </div>

            <DetailTabs v-model="section" :label="t('WORK_ORDER_SECTIONS')" :tabs="tabs" />

            <section v-if="section === 'overview'" class="grid gap-4 lg:grid-cols-[minmax(0,1.4fr)_minmax(16rem,0.8fr)]">
                <article class="rounded-xl border border-list-border bg-list-surface p-5 shadow-sm">
                    <h2 class="m-0 text-base font-semibold text-list-text">{{ order.title }}</h2>
                    <p class="mt-3 whitespace-pre-wrap text-sm leading-6 text-list-text">{{ order.description || t('WORK_ORDER_NO_DESCRIPTION') }}</p>
                    <dl class="mt-4 grid gap-3 sm:grid-cols-2">
                        <div v-for="fact in facts" :key="fact.label">
                            <dt class="text-xs font-medium text-list-text-muted">{{ fact.label }}</dt>
                            <dd class="m-0 mt-0.5 text-sm font-semibold text-list-text">{{ fact.value }}</dd>
                        </div>
                    </dl>
                    <p v-if="order.resolution" class="mt-4 rounded-lg bg-list-canvas px-3 py-2 text-sm text-list-text">{{ order.resolution }}</p>
                </article>
                <article class="rounded-xl border border-list-border bg-list-surface p-5 shadow-sm">
                    <h2 class="m-0 text-base font-semibold text-list-text">{{ t('WORK_ORDER_SECTION_CUSTOMER') }}</h2>
                    <p class="mt-3 text-sm font-semibold text-list-text">{{ order.customer_name }}</p>
                    <p class="m-0 mt-1 text-sm leading-6 text-list-text-muted">
                        {{ order.site_name }}<br />
                        {{ order.site_street }}<br />
                        {{ order.site_postal_code }} {{ order.site_city }}
                    </p>
                    <p v-if="order.service_site?.instructions" class="mt-3 text-sm text-list-text">{{ order.service_site.instructions }}</p>
                    <p v-if="order.contact_name" class="mt-3 text-sm text-list-text">{{ order.contact_name }}<span v-if="order.contact_email"> · {{ order.contact_email }}</span></p>
                </article>
            </section>

            <section v-else-if="section === 'planning'" class="flex flex-col gap-4">
                <form v-if="canVisits && !closed" class="grid gap-3 rounded-xl border border-list-border bg-list-surface p-4 shadow-sm md:grid-cols-2" @submit.prevent="addVisit">
                    <h2 class="m-0 text-sm font-semibold text-list-text md:col-span-2">{{ t('WORK_ORDER_ADD_VISIT') }}</h2>
                    <label class="text-sm text-list-text">{{ t('WORK_ORDER_PLANNED_START') }}<input v-model="visitForm.planned_start" required class="mt-1 w-full rounded-lg border px-3 py-2" :class="errorContext === 'visit' ? 'border-error' : 'border-list-border'" type="datetime-local" /></label>
                    <label class="text-sm text-list-text">{{ t('WORK_ORDER_PLANNED_END') }}<input v-model="visitForm.planned_end" required class="mt-1 w-full rounded-lg border px-3 py-2" :class="errorContext === 'visit' ? 'border-error' : 'border-list-border'" type="datetime-local" /></label>
                    <label class="text-sm text-list-text md:col-span-2">{{ t('WORK_ORDER_NOTES') }}<textarea v-model="visitForm.notes" class="mt-1 w-full rounded-lg border border-list-border px-3 py-2" rows="2" /></label>
                    <button class="w-fit cursor-pointer rounded-lg bg-primary px-3 py-2 text-sm font-semibold text-on-brand disabled:opacity-60" :disabled="busy" type="submit">{{ t('GENERAL_SAVE') }}</button>
                </form>
                <p v-if="!visits.length" class="m-0 text-sm text-list-text-muted">{{ t('WORK_ORDER_NO_VISITS') }}</p>
                <article v-for="visit in visits" :key="visit.id" class="rounded-xl border border-list-border bg-list-surface p-4 shadow-sm">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h3 class="m-0 text-sm font-semibold text-list-text">{{ formatWhen(visit.planned_start) }} – {{ formatWhen(visit.planned_end) }}</h3>
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-list-canvas px-2 py-0.5 text-xs font-semibold text-list-text">
                            <span class="font-medium text-list-text-muted">{{ t('WORK_ORDER_VISIT_STATUS') }}</span>
                            {{ t('WO_VISIT_' + visit.status.toUpperCase()) }}
                        </span>
                    </div>
                    <p v-if="visit.notes" class="mt-2 text-sm text-list-text">{{ visit.notes }}</p>
                    <p v-if="visit.actual_start" class="mt-2 text-xs text-list-text-muted">{{ t('WORK_ORDER_ACTUAL') }}: {{ formatWhen(visit.actual_start) }} – {{ formatWhen(visit.actual_end) }}</p>
                    <p v-if="visit.completion_notes" class="mt-2 text-sm text-list-text">{{ visit.completion_notes }}</p>
                    <ul class="mt-3 flex flex-wrap gap-2 p-0">
                        <li v-for="assignment in activeAssignments(visit)" :key="assignment.id" class="flex items-center gap-2 rounded-full border border-list-border px-2 py-1 text-sm">
                            <span class="grid size-7 place-items-center rounded-full bg-primary-light text-xs font-semibold text-primary">{{ assignment.employee?.initials }}</span>
                            <span>{{ assignment.employee?.name }}</span>
                            <span class="text-list-text-muted">{{ t('WO_ROLE_' + assignment.role.toUpperCase()) }}</span>
                            <button v-if="canAssign && !closed && !visitClosed(visit)" type="button" class="cursor-pointer text-list-text-muted" :aria-label="t('WORK_ORDER_REMOVE_ASSIGNMENT')" @click="removeAssignment(assignment.id)">×</button>
                        </li>
                    </ul>
                    <form v-if="canAssign && !closed && !visitClosed(visit)" class="mt-3 flex flex-wrap gap-2" @submit.prevent="assign(visit.id)">
                        <select v-model="assignmentDraft.employee_id" class="rounded-lg border px-2 py-2 text-sm" :class="errorContext === 'assignment' ? 'border-error' : 'border-list-border'" required>
                            <option disabled value="">{{ t('WORK_ORDER_SELECT_EMPLOYEE') }}</option>
                            <option v-for="person in employees" :key="person.id" :value="person.id">{{ person.name }}</option>
                        </select>
                        <select v-model="assignmentDraft.role" class="rounded-lg border border-list-border px-2 py-2 text-sm">
                            <option v-for="role in roles" :key="role" :value="role">{{ t('WO_ROLE_' + role.toUpperCase()) }}</option>
                        </select>
                        <button class="cursor-pointer rounded-lg bg-primary px-3 py-2 text-sm font-semibold text-on-brand" :disabled="busy" type="submit">{{ t('WORK_ORDER_ASSIGN') }}</button>
                    </form>
                    <div v-if="canVisits && !closed && !visitClosed(visit)" class="mt-3 flex flex-col gap-2">
                        <form v-if="editingVisit === visit.id" class="grid gap-2 md:grid-cols-2" @submit.prevent="saveReschedule(visit.id)">
                            <label class="text-sm text-list-text">{{ t('WORK_ORDER_PLANNED_START') }}<input v-model="reschedule.planned_start" required class="mt-1 w-full rounded-lg border px-3 py-2" :class="errorContext === 'visit' ? 'border-error' : 'border-list-border'" type="datetime-local" /></label>
                            <label class="text-sm text-list-text">{{ t('WORK_ORDER_PLANNED_END') }}<input v-model="reschedule.planned_end" required class="mt-1 w-full rounded-lg border px-3 py-2" :class="errorContext === 'visit' ? 'border-error' : 'border-list-border'" type="datetime-local" /></label>
                            <button class="w-fit cursor-pointer rounded-lg bg-primary px-3 py-2 text-sm font-semibold text-on-brand md:col-span-2" :disabled="busy" type="submit">{{ t('GENERAL_SAVE') }}</button>
                        </form>
                        <label v-if="visit.status === 'in_progress'" class="flex flex-col gap-1 text-sm text-list-text">
                            {{ t('WORK_ORDER_VISIT_NOTES_PROMPT') }}
                            <textarea v-model="completionNotes[visit.id]" class="rounded-lg border border-list-border px-3 py-2" rows="2" />
                        </label>
                        <div class="flex flex-wrap gap-2">
                            <button type="button" class="cursor-pointer rounded-lg border border-list-border px-3 py-1.5 text-sm font-semibold" :disabled="busy" @click="startReschedule(visit)">{{ t('WORK_ORDER_RESCHEDULE') }}</button>
                            <button v-if="visit.status === 'scheduled'" type="button" class="cursor-pointer rounded-lg border border-list-border px-3 py-1.5 text-sm font-semibold" :disabled="busy" @click="visitStatus(visit.id, 'in_progress')">{{ t('WO_VISIT_START') }}</button>
                            <button v-if="visit.status === 'in_progress'" type="button" class="cursor-pointer rounded-lg border border-list-border px-3 py-1.5 text-sm font-semibold" :disabled="busy" @click="visitStatus(visit.id, 'completed')">{{ t('WO_VISIT_COMPLETE') }}</button>
                            <button type="button" class="cursor-pointer rounded-lg border border-list-border px-3 py-1.5 text-sm font-semibold" :disabled="busy" @click="visitStatus(visit.id, 'cancelled')">{{ t('WORK_ORDER_CANCEL_VISIT') }}</button>
                        </div>
                    </div>
                </article>
            </section>

            <section v-else-if="section === 'tasks'" class="rounded-xl border border-list-border bg-list-surface p-4 shadow-sm">
                <p class="m-0 text-sm text-list-text-muted">{{ t('WORK_ORDER_TASK_PROGRESS', progress) }}</p>
                <form v-if="canTasks && !closed" class="mt-3 flex flex-wrap gap-2" @submit.prevent="addTask">
                    <input v-model="taskTitle" required class="min-w-0 flex-1 rounded-lg border border-list-border px-3 py-2 text-sm" :placeholder="t('WORK_ORDER_TASK_PLACEHOLDER')" />
                    <button class="cursor-pointer rounded-lg bg-primary px-3 py-2 text-sm font-semibold text-on-brand" :disabled="busy" type="submit">{{ t('WORK_ORDER_ADD_TASK') }}</button>
                </form>
                <ul class="m-0 mt-3 list-none p-0">
                    <li v-for="task in tasks" :key="task.id" class="flex items-start gap-3 border-b border-list-border py-3 last:border-b-0">
                        <input :checked="task.status === 'completed'" :disabled="!canTasks || closed || task.status === 'completed' || busy" type="checkbox" @change="completeTask(task.id)" />
                        <div class="min-w-0 flex-1">
                            <p class="m-0 text-sm font-semibold text-list-text" :class="task.status === 'completed' ? 'line-through' : ''">{{ task.title }}</p>
                            <p v-if="task.completed_by_name" class="m-0 mt-1 text-xs text-list-text-muted">{{ task.completed_by_name }} · {{ formatWhen(task.completed_at) }}</p>
                        </div>
                        <div v-if="canTasks && !closed" class="flex gap-1">
                            <button type="button" class="cursor-pointer px-1 text-sm text-list-text-muted" :aria-label="t('WORK_ORDER_MOVE_UP')" @click="moveTask(task, -1)">↑</button>
                            <button type="button" class="cursor-pointer px-1 text-sm text-list-text-muted" :aria-label="t('WORK_ORDER_MOVE_DOWN')" @click="moveTask(task, 1)">↓</button>
                            <button v-if="task.status !== 'completed'" type="button" class="cursor-pointer px-1 text-sm text-list-text-muted" :aria-label="t('WORK_ORDER_REMOVE')" @click="removeTask(task.id)">×</button>
                        </div>
                    </li>
                </ul>
            </section>

            <section v-else-if="section === 'materials'" class="rounded-xl border border-list-border bg-list-surface p-4 shadow-sm">
                <form v-if="canMaterials && !closed" class="grid gap-2 md:grid-cols-4" @submit.prevent="addMaterial">
                    <input v-model="materialForm.name" required class="rounded-lg border border-list-border px-3 py-2 text-sm md:col-span-2" :placeholder="t('WORK_ORDER_MATERIAL_NAME')" />
                    <input v-model="materialForm.unit" class="rounded-lg border border-list-border px-3 py-2 text-sm" :placeholder="t('WORK_ORDER_UNIT')" />
                    <input v-model.number="materialForm.planned_quantity" min="0" step="0.01" class="rounded-lg border border-list-border px-3 py-2 text-sm" type="number" />
                    <button class="w-fit cursor-pointer rounded-lg bg-primary px-3 py-2 text-sm font-semibold text-on-brand md:col-span-4" :disabled="busy" type="submit">{{ t('WORK_ORDER_ADD_MATERIAL') }}</button>
                </form>
                <div class="mt-3 overflow-x-auto">
                    <table class="w-full min-w-[36rem] border-collapse text-sm">
                        <thead>
                            <tr class="border-b border-list-border text-left text-xs font-medium text-list-text-muted">
                                <th class="px-2 py-2 font-medium">{{ t('WORK_ORDER_MATERIAL_NAME') }}</th>
                                <th class="px-2 py-2 font-medium">{{ t('WORK_ORDER_UNIT') }}</th>
                                <th class="px-2 py-2 text-right font-medium">{{ t('WORK_ORDER_PLANNED_QUANTITY') }}</th>
                                <th class="px-2 py-2 text-right font-medium">{{ t('WORK_ORDER_USED_QUANTITY') }}</th>
                                <th v-if="canMaterials && !closed" class="px-2 py-2 font-medium"><span class="sr-only">{{ t('WORK_ORDER_REMOVE') }}</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="row in materials" :key="row.id" class="border-b border-list-border">
                                <td class="px-2 py-2">{{ row.name }}</td>
                                <td class="px-2 py-2">{{ row.unit }}</td>
                                <td class="px-2 py-2 text-right">
                                    <input v-if="canMaterials && !closed" :value="row.planned_quantity" class="w-24 rounded-lg border border-list-border px-2 py-1 text-right tabular-nums" min="0" step="0.01" type="number" @change="updateMaterial(row.id, 'planned_quantity', ($event.target as HTMLInputElement).value)" />
                                    <span v-else class="tabular-nums">{{ row.planned_quantity }}</span>
                                </td>
                                <td class="px-2 py-2 text-right">
                                    <input v-if="canMaterials && !closed" :value="row.used_quantity" class="w-24 rounded-lg border border-list-border px-2 py-1 text-right tabular-nums" min="0" step="0.01" type="number" @change="updateMaterial(row.id, 'used_quantity', ($event.target as HTMLInputElement).value)" />
                                    <span v-else class="tabular-nums">{{ row.used_quantity }}</span>
                                </td>
                                <td v-if="canMaterials && !closed" class="px-2 py-2 text-right">
                                    <button type="button" class="cursor-pointer text-list-text-muted" @click="removeMaterial(row.id)">{{ t('WORK_ORDER_REMOVE') }}</button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <p v-for="total in order.material_totals || []" :key="total.unit" class="mt-2 text-sm text-list-text-muted">
                    {{ t('WORK_ORDER_MATERIAL_TOTAL', total) }}
                </p>
            </section>

            <section v-else-if="section === 'attachments'" class="rounded-xl border border-list-border bg-list-surface p-4 shadow-sm">
                <form v-if="canUpdate && !closed" class="flex flex-wrap items-center gap-2" @submit.prevent="upload">
                    <input ref="fileInput" accept=".pdf,.jpg,.jpeg,.png,.webp,.txt,.doc,.docx,application/pdf,image/jpeg,image/png,image/webp,text/plain" class="text-sm" :class="errorContext === 'file' ? 'text-error' : ''" type="file" @change="onFile" />
                    <button class="cursor-pointer rounded-lg bg-primary px-3 py-2 text-sm font-semibold text-on-brand disabled:opacity-60" :disabled="busy || !selectedFile" type="submit">{{ t('WORK_ORDER_UPLOAD') }}</button>
                </form>
                <ul class="m-0 mt-3 list-none p-0">
                    <li v-for="file in order.attachments || []" :key="file.id" class="flex items-center justify-between gap-3 border-b border-list-border py-2 text-sm">
                        <button type="button" class="cursor-pointer truncate text-left font-semibold text-primary" @click="download(file)">{{ file.name }}</button>
                        <button v-if="canUpdate && !closed" type="button" class="cursor-pointer text-list-text-muted" @click="removeFile(file.id)">{{ t('WORK_ORDER_REMOVE') }}</button>
                    </li>
                </ul>
                <p v-if="!(order.attachments || []).length" class="m-0 text-sm text-list-text-muted">{{ t('WORK_ORDER_NO_ATTACHMENTS') }}</p>
            </section>

            <section v-else class="rounded-xl border border-list-border bg-list-surface p-4 shadow-sm">
                <ol class="m-0 list-none p-0">
                    <li v-for="event in activity" :key="event.id" class="border-b border-list-border py-3 last:border-b-0">
                        <p class="m-0 text-sm font-semibold text-list-text">{{ t('WO_EVENT_' + event.event.toUpperCase()) }}</p>
                        <p class="m-0 mt-1 text-xs text-list-text-muted">{{ event.actor || t('WORK_ORDER_SYSTEM') }} · {{ formatWhen(event.created_at) }}</p>
                    </li>
                </ol>
                <p v-if="!activity.length" class="m-0 text-sm text-list-text-muted">{{ t('WORK_ORDER_NO_ACTIVITY') }}</p>
            </section>

        </div>
        <p v-else-if="!loading" class="m-0 text-sm text-list-text">{{ t('WORK_ORDER_UNAVAILABLE') }}</p>
    </DetailView>
</template>

<script setup lang="ts">
    import { computed, onMounted, reactive, ref, watch } from 'vue';
    import { useRoute, useRouter } from 'vue-router';
    import { useI18n } from 'vue-i18n';
    import { Icon } from '@iconify/vue';
    import { DetailTabs, DetailView, type DetailStatus, type DetailTab } from '@freelance/vue-ui';
    import http from '@/utils/http';
    import { useAuthStore } from '@/stores/auth';
    import { fieldServiceErrorContext, fieldServiceErrorKey } from '@/modules/field-service/validation';
    import type { ServiceVisitRecord, WorkOrderActivityRecord, WorkOrderAttachmentRecord, WorkOrderRecord } from '@/modules/types/field-service/records.ts';

    const route = useRoute();
    const router = useRouter();
    const { t, te, locale } = useI18n();
    const auth = useAuthStore();

    const loading = ref(true);
    const busy = ref(false);
    const formError = ref('');
    const errorField = ref('');
    const order = ref<WorkOrderRecord | null>(null);
    const section = ref('overview');
    const activity = ref<WorkOrderActivityRecord[]>([]);
    const employees = ref<{ id: number; name: string }[]>([]);
    const selectedFile = ref<File | null>(null);
    const fileInput = ref<HTMLInputElement | null>(null);
    const taskTitle = ref('');
    const pendingStatus = ref('');
    const resolution = ref('');
    const visitForm = reactive({ planned_start: '', planned_end: '', notes: '' });
    const editingVisit = ref<number | null>(null);
    const reschedule = reactive({ planned_start: '', planned_end: '' });
    const completionNotes = reactive<Record<number, string>>({});
    const materialForm = reactive({ name: '', unit: 'stuks', planned_quantity: 1 });
    const assignmentDraft = reactive({ employee_id: '' as number | '', role: 'technician' });
    const roles = ['lead', 'technician', 'inspector', 'assistant'];

    const canUpdate = computed(() => auth.hasPermission('update work_orders'));
    const canVisits = computed(() => auth.hasPermission('manage work order visits'));
    const canAssign = computed(() => auth.hasPermission('assign work order employees'));
    const canTasks = computed(() => auth.hasPermission('manage work order tasks'));
    const canMaterials = computed(() => auth.hasPermission('manage work order materials'));
    const closed = computed(() => order.value?.status === 'completed' || order.value?.status === 'cancelled');
    const lifecycleNote = computed(() => {
        if (order.value?.status === 'completed') return t('WORK_ORDER_COMPLETED_NOTE');
        if (order.value?.status === 'cancelled') return t('WORK_ORDER_CANCELLED_NOTE');
        return '';
    });
    const errorContext = computed(() => (formError.value ? fieldServiceErrorContext(errorField.value) : ''));
    const visits = computed(() => order.value?.visits ?? []);
    const tasks = computed(() => order.value?.tasks ?? []);
    const materials = computed(() => order.value?.materials ?? []);
    const progress = computed(() => order.value?.task_summary ?? { total: tasks.value.length, completed: tasks.value.filter((task) => task.status === 'completed').length });
    const description = computed(() => order.value?.title ?? '');
    const headerStatus = computed((): DetailStatus | undefined => {
        if (!order.value) return undefined;
        const tone = order.value.status === 'cancelled' ? 'negative' : order.value.status === 'completed' ? 'positive' : 'neutral';
        return { label: t('GENERAL_' + order.value.status.toUpperCase()), tone };
    });
    const tabs = computed<DetailTab[]>(() => [
        { id: 'overview', label: t('WORK_ORDER_TAB_OVERVIEW') },
        { id: 'planning', label: t('WORK_ORDER_TAB_PLANNING') },
        { id: 'tasks', label: t('WORK_ORDER_TAB_TASKS') },
        { id: 'materials', label: t('WORK_ORDER_TAB_MATERIALS') },
        { id: 'attachments', label: t('WORK_ORDER_TAB_ATTACHMENTS') },
        { id: 'activity', label: t('WORK_ORDER_TAB_ACTIVITY') },
    ]);
    const facts = computed(() => {
        const current = order.value;
        if (!current) return [];
        return [
            { label: t('WORK_ORDER_TYPE'), value: t('WO_TYPE_' + current.type.toUpperCase()) },
            { label: t('WORK_ORDER_SOURCE'), value: t('WO_SOURCE_' + current.source.toUpperCase()) },
            { label: t('WORK_ORDER_REQUESTED_DATE'), value: current.requested_date || '—' },
            { label: t('WORK_ORDER_DUE_DATE'), value: current.due_date || '—' },
            { label: t('WORK_ORDER_EXTERNAL_REFERENCE'), value: current.customer_reference || '—' },
        ];
    });
    const statusActions = computed(() =>
        (order.value?.allowed_transitions ?? []).filter((status) => {
            if (status === 'completed') return auth.hasPermission('complete work orders');
            if (status === 'cancelled') return auth.hasPermission('cancel work orders');
            return canUpdate.value;
        }),
    );

    function fromLocalInput(value: string): string {
        if (!value) return value;
        const date = new Date(value);
        return Number.isNaN(date.getTime()) ? value : date.toISOString();
    }

    function toLocalInput(value?: string | null): string {
        if (!value) return '';
        const date = new Date(value);
        const pad = (part: number) => String(part).padStart(2, '0');
        return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}T${pad(date.getHours())}:${pad(date.getMinutes())}`;
    }

    function startReschedule(visit: ServiceVisitRecord): void {
        editingVisit.value = visit.id;
        reschedule.planned_start = toLocalInput(visit.planned_start);
        reschedule.planned_end = toLocalInput(visit.planned_end);
    }

    async function saveReschedule(visitId: number): Promise<void> {
        await run(async () => {
            const response = await http.put<{ data: WorkOrderRecord }>(`work-orders/${route.params.id}/visits/${visitId}`, {
                planned_start: fromLocalInput(reschedule.planned_start),
                planned_end: fromLocalInput(reschedule.planned_end),
            });
            editingVisit.value = null;
            return response.data.data;
        });
    }

    function formatWhen(value?: string | null): string {
        if (!value) return '—';
        return new Intl.DateTimeFormat(locale.value, { dateStyle: 'medium', timeStyle: 'short' }).format(new Date(value));
    }

    function activeAssignments(visit: ServiceVisitRecord) {
        return visit.assignments.filter((assignment) => !assignment.removed_at);
    }

    function visitClosed(visit: ServiceVisitRecord): boolean {
        return visit.status === 'completed' || visit.status === 'cancelled';
    }

    function failure(error: unknown): void {
        const response = (error as { response?: { status?: number; data?: { message?: string; errors?: Record<string, string[]> } } }).response;
        if (response?.status === 401 || response?.status === 403) {
            errorField.value = '';
            formError.value = t('ACTION_NOT_ALLOWED');
            return;
        }
        const data = response?.data;
        const field = data?.errors ? Object.keys(data.errors)[0] : undefined;
        const message = field ? data?.errors?.[field]?.[0] : data?.message;
        const key = fieldServiceErrorKey(field, message);
        errorField.value = field ?? '';
        formError.value = key && te(key) ? t(key) : message || t('WORK_ORDER_SAVE_FAILED');
    }

    async function load(): Promise<void> {
        loading.value = true;
        formError.value = '';
        try {
            const response = await http.get<{ data: WorkOrderRecord }>(`work-orders/${route.params.id}`);
            order.value = response.data.data;
        } catch {
            order.value = null;
        } finally {
            loading.value = false;
        }
    }

    async function run(action: () => Promise<WorkOrderRecord | void>): Promise<void> {
        if (busy.value) return;
        busy.value = true;
        formError.value = '';
        errorField.value = '';
        try {
            const next = await action();
            if (next) order.value = next;
        } catch (error) {
            failure(error);
        } finally {
            busy.value = false;
        }
    }

    function beginStatus(status: string): void {
        if (status === 'completed') {
            pendingStatus.value = 'completed';
            return;
        }
        pendingStatus.value = '';
        void changeStatus(status);
    }

    async function changeStatus(status: string): Promise<void> {
        const note = status === 'completed' ? resolution.value.trim() : undefined;
        if (status === 'completed' && !note) return;
        await run(async () => {
            const response = await http.post<{ data: WorkOrderRecord }>(`work-orders/${route.params.id}/status`, { status, resolution: note });
            pendingStatus.value = '';
            resolution.value = '';
            return response.data.data;
        });
    }

    async function addVisit(): Promise<void> {
        await run(async () => {
            const response = await http.post<{ data: WorkOrderRecord }>(`work-orders/${route.params.id}/visits`, {
                planned_start: fromLocalInput(visitForm.planned_start),
                planned_end: fromLocalInput(visitForm.planned_end),
                notes: visitForm.notes || null,
            });
            visitForm.planned_start = '';
            visitForm.planned_end = '';
            visitForm.notes = '';
            return response.data.data;
        });
    }

    async function visitStatus(visitId: number, status: string): Promise<void> {
        await run(async () => (await http.post<{ data: WorkOrderRecord }>(`work-orders/${route.params.id}/visits/${visitId}/status`, {
            status,
            completion_notes: status === 'completed' ? completionNotes[visitId] || null : undefined,
        })).data.data);
    }

    async function assign(visitId: number): Promise<void> {
        await run(async () => {
            const response = await http.post<{ data: WorkOrderRecord }>(`work-orders/${route.params.id}/visits/${visitId}/assignments`, assignmentDraft);
            assignmentDraft.employee_id = '';
            return response.data.data;
        });
    }

    async function removeAssignment(id: number): Promise<void> {
        await run(async () => (await http.delete<{ data: WorkOrderRecord }>(`work-orders/${route.params.id}/assignments/${id}`)).data.data);
    }

    async function addTask(): Promise<void> {
        await run(async () => {
            const response = await http.post<{ data: WorkOrderRecord }>(`work-orders/${route.params.id}/tasks`, { title: taskTitle.value });
            taskTitle.value = '';
            return response.data.data;
        });
    }

    async function removeTask(id: number): Promise<void> {
        await run(async () => (await http.delete<{ data: WorkOrderRecord }>(`work-orders/${route.params.id}/tasks/${id}`)).data.data);
    }

    async function completeTask(id: number): Promise<void> {
        await run(async () => (await http.post<{ data: WorkOrderRecord }>(`work-orders/${route.params.id}/tasks/${id}/complete`)).data.data);
    }

    async function moveTask(task: { id: number; sort_order: number }, direction: number): Promise<void> {
        const ordered = [...tasks.value];
        const index = ordered.findIndex((item) => item.id === task.id);
        const swap = ordered[index + direction];
        if (!swap) return;
        await run(async () => {
            await http.put(`work-orders/${route.params.id}/tasks/${task.id}`, { sort_order: swap.sort_order });
            const response = await http.put<{ data: WorkOrderRecord }>(`work-orders/${route.params.id}/tasks/${swap.id}`, { sort_order: task.sort_order });
            return response.data.data;
        });
    }

    async function addMaterial(): Promise<void> {
        await run(async () => {
            const response = await http.post<{ data: WorkOrderRecord }>(`work-orders/${route.params.id}/materials`, materialForm);
            materialForm.name = '';
            materialForm.planned_quantity = 1;
            return response.data.data;
        });
    }

    async function updateMaterial(id: number, field: 'planned_quantity' | 'used_quantity', value: string): Promise<void> {
        await run(async () => (await http.put<{ data: WorkOrderRecord }>(`work-orders/${route.params.id}/materials/${id}`, { [field]: value })).data.data);
    }

    async function removeMaterial(id: number): Promise<void> {
        await run(async () => (await http.delete<{ data: WorkOrderRecord }>(`work-orders/${route.params.id}/materials/${id}`)).data.data);
    }

    function onFile(event: Event): void {
        selectedFile.value = (event.target as HTMLInputElement).files?.[0] ?? null;
    }

    async function upload(): Promise<void> {
        if (!selectedFile.value) return;
        const body = new FormData();
        body.append('file', selectedFile.value);
        await run(async () => {
            const response = await http.post<{ data: WorkOrderRecord }>(`work-orders/${route.params.id}/attachments`, body);
            selectedFile.value = null;
            if (fileInput.value) fileInput.value.value = '';
            return response.data.data;
        });
    }

    async function download(file: WorkOrderAttachmentRecord): Promise<void> {
        const response = await http.get(`work-orders/${route.params.id}/attachments/${file.id}`, { responseType: 'blob' });
        const url = URL.createObjectURL(response.data);
        const link = document.createElement('a');
        link.href = url;
        link.download = file.name;
        link.click();
        URL.revokeObjectURL(url);
    }

    async function removeFile(id: number): Promise<void> {
        await run(async () => (await http.delete<{ data: WorkOrderRecord }>(`work-orders/${route.params.id}/attachments/${id}`)).data.data);
    }

    async function loadActivity(): Promise<void> {
        const response = await http.get<{ data: WorkOrderActivityRecord[] }>(`work-orders/${route.params.id}/activity`);
        activity.value = response.data.data;
    }

    async function loadEmployees(): Promise<void> {
        const response = await http.get<{ data: { id: number; first_name: string; last_name: string; is_active?: boolean }[] }>('employees', { params: { per_page: 200 } });
        employees.value = response.data.data
            .filter((person) => person.is_active !== false)
            .map((person) => ({ id: person.id, name: `${person.first_name} ${person.last_name}` }));
    }

    watch(section, (value) => {
        if (value === 'activity') void loadActivity().catch(failure);
    });

    onMounted(async () => {
        await Promise.all([load(), loadEmployees().catch(() => undefined)]);
    });
</script>
