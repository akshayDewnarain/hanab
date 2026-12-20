<template>
    <DetailView
        background-effect="soft-wave"
        icon="material-symbols:event-available-outline-rounded"
        :description="maintenance?.title || ''"
        :labels="{ loading: t('PLANNED_MAINTENANCE_LOADING'), tabs: t('PLANNED_MAINTENANCE_SECTIONS') }"
        :loading="loading"
        :title="maintenance?.title || t('PLANNED_MAINTENANCE')"
    >
        <div v-if="maintenance" class="mx-auto flex w-full max-w-6xl flex-col gap-4 pb-8">
            <button type="button" class="w-fit cursor-pointer text-sm font-semibold text-primary" @click="router.push({ name: 'admin-planned-maintenances-overview' })">
                {{ t('PLANNED_MAINTENANCE_BACK') }}
            </button>

            <div v-if="maintenance.work_orders.length" class="flex items-start gap-3 rounded-xl border border-list-border bg-list-canvas px-4 py-3" role="status">
                <Icon class="mt-0.5 size-5 shrink-0 text-primary" icon="material-symbols:info-outline-rounded" aria-hidden="true" />
                <p class="m-0 text-sm leading-6 text-list-text">{{ t('PLANNED_MAINTENANCE_LINKED_NOTE') }}</p>
            </div>

            <p v-if="formError" class="m-0 text-sm font-medium text-error" role="alert">{{ formError }}</p>

            <div class="flex flex-wrap gap-2">
                <button
                    v-if="canUpdate"
                    type="button"
                    class="cursor-pointer rounded-lg border border-list-border bg-list-surface px-3 py-2 text-sm font-semibold text-list-text disabled:opacity-60"
                    :disabled="busy"
                    @click="openEditDrawer"
                >
                    {{ t('PLANNED_MAINTENANCE_EDIT') }}
                </button>
                <button
                    v-if="canCreateWorkOrder"
                    type="button"
                    class="cursor-pointer rounded-lg bg-primary px-3 py-2 text-sm font-semibold text-on-brand disabled:opacity-60"
                    :disabled="busy"
                    @click="openWorkOrderDrawer"
                >
                    {{ t('WORK_ORDER_MODAL_CREATE') }}
                </button>
            </div>

            <section class="grid gap-4 lg:grid-cols-[minmax(0,1.4fr)_minmax(16rem,0.8fr)]">
                <article class="rounded-xl border border-list-border bg-list-surface p-5 shadow-sm">
                    <h2 class="m-0 text-base font-semibold text-list-text">{{ maintenance.title }}</h2>
                    <p class="mt-3 whitespace-pre-wrap text-sm leading-6 text-list-text">{{ maintenance.description || t('PLANNED_MAINTENANCE_NO_DESCRIPTION') }}</p>
                    <dl class="mt-4 grid gap-3 sm:grid-cols-2">
                        <div>
                            <dt class="text-xs font-medium text-list-text-muted">{{ t('PLANNED_MAINTENANCE_DATE') }}</dt>
                            <dd class="m-0 mt-0.5 text-sm font-semibold text-list-text">{{ formatDate(maintenance.planned_date) }}</dd>
                        </div>
                    </dl>
                    <p v-if="maintenance.notes" class="mt-4 whitespace-pre-wrap rounded-lg bg-list-canvas px-3 py-2 text-sm text-list-text">{{ maintenance.notes }}</p>
                </article>
                <article class="rounded-xl border border-list-border bg-list-surface p-5 shadow-sm">
                    <h2 class="m-0 text-base font-semibold text-list-text">{{ t('PLANNED_MAINTENANCE_SECTION_LOCATION') }}</h2>
                    <p class="mt-3 text-sm font-semibold text-list-text">{{ maintenance.customer?.name || '—' }}</p>
                    <p v-if="maintenance.service_site" class="m-0 mt-1 text-sm leading-6 text-list-text-muted">
                        {{ maintenance.service_site.name }}<br />
                        {{ maintenance.service_site.street }}<br />
                        {{ maintenance.service_site.postal_code }} {{ maintenance.service_site.city }}
                    </p>
                </article>
            </section>

            <section class="flex flex-col gap-3">
                <h2 class="m-0 text-sm font-semibold text-list-text">{{ t('PLANNED_MAINTENANCE_WORK_ORDERS') }}</h2>
                <p class="m-0 text-sm leading-6 text-list-text-muted">{{ t('PLANNED_MAINTENANCE_WORK_ORDERS_HINT') }}</p>
                <article v-for="order in maintenance.work_orders" :key="order.id" class="rounded-xl border border-list-border bg-list-surface p-4 shadow-sm">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h3 class="m-0 text-sm font-semibold text-list-text">{{ order.number }}</h3>
                            <p class="m-0 mt-1 text-sm text-list-text-muted">{{ order.title }}</p>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="rounded-full bg-list-canvas px-2 py-0.5 text-xs font-semibold text-list-text">{{ t('GENERAL_' + order.status.toUpperCase()) }}</span>
                            <button type="button" class="cursor-pointer text-sm font-semibold text-primary" @click="router.push({ name: 'admin-work-orders-detail', params: { id: String(order.id) } })">
                                {{ t('PLANNED_MAINTENANCE_OPEN_WORK_ORDER') }}
                            </button>
                        </div>
                    </div>
                </article>
                <p v-if="!maintenance.work_orders.length" class="m-0 text-sm text-list-text-muted">{{ t('PLANNED_MAINTENANCE_NO_WORK_ORDERS') }}</p>
            </section>
        </div>
        <p v-else-if="!loading" class="m-0 text-sm text-list-text">{{ t('PLANNED_MAINTENANCE_UNAVAILABLE') }}</p>
    </DetailView>
</template>

<script setup lang="ts">
    import { computed, ref, watch } from 'vue';
    import { useRoute, useRouter } from 'vue-router';
    import { useI18n } from 'vue-i18n';
    import { Icon } from '@iconify/vue';
    import { AxiosError } from 'axios';
    import { DetailView } from '@freelance/vue-ui';
    import http from '@/utils/http';
    import { useAuthStore } from '@/stores/auth';
    import { useModalService } from '@/composables/useModalService';
    import { useToastService } from '@/composables/useToastService';
    import { fieldServiceErrorKey } from '@/modules/field-service/validation';
    import type { PlannedMaintenanceRecord } from '@/modules/types/field-service/records.ts';
    import EntityModal from '@/components/modals/content-modals/EntityModal.vue';
    import PlannedMaintenance from '@/models/field-service/PlannedMaintenance.ts';
    import WorkOrder from '@/models/field-service/WorkOrder.ts';
    import { ModalActionTarget } from '@/modules/enums/support/modals/ModalActionTarget.ts';
    import { ModalActionType } from '@/modules/enums/support/modals/ModalActionType.ts';
    import { ModalResultType } from '@/modules/enums/support/modals/ModalResultType.ts';
    import { ModalType } from '@/modules/enums/support/modals/ModalType.ts';
    import type { EntityModalDataResult } from '@/modules/types/support/inputs/EntityModalDataResult.ts';

    const route = useRoute();
    const router = useRouter();
    const { t, te, locale } = useI18n();
    const auth = useAuthStore();
    const modal = useModalService();
    const toast = useToastService();

    const loading = ref(true);
    const busy = ref(false);
    const formError = ref('');
    const maintenance = ref<PlannedMaintenanceRecord | null>(null);

    const canUpdate = computed(() => auth.hasPermission('update planned_maintenances'));
    const canCreateWorkOrder = computed(() => auth.hasPermission('link planned maintenance work orders') && auth.hasPermission('create work_orders') && (maintenance.value?.work_orders.length ?? 0) === 0);

    watch(() => route.params.id, () => void load(), { immediate: true });

    function formatDate(value: string | null): string {
        if (!value) return '—';
        return new Intl.DateTimeFormat(locale.value || 'nl', { dateStyle: 'medium' }).format(new Date(value + 'T00:00:00'));
    }

    function failure(error: unknown): void {
        const response = (error as { response?: { status?: number; data?: { message?: string; errors?: Record<string, string[]> } } }).response;
        if (response?.status === 401 || response?.status === 403) {
            formError.value = t('ACTION_NOT_ALLOWED');
            return;
        }
        const data = response?.data;
        const field = data?.errors ? Object.keys(data.errors)[0] : undefined;
        const message = field ? data?.errors?.[field]?.[0] : data?.message;
        const key = fieldServiceErrorKey(field, message);
        formError.value = key && te(key) ? t(key) : message || t('PLANNED_MAINTENANCE_SAVE_FAILED');
    }

    async function load(): Promise<void> {
        loading.value = true;
        formError.value = '';
        try {
            const response = await http.get<{ data: PlannedMaintenanceRecord }>(`planned-maintenances/${route.params.id}`);
            maintenance.value = response.data.data;
        } catch {
            maintenance.value = null;
        } finally {
            loading.value = false;
        }
    }

    function openEditDrawer(): void {
        if (!maintenance.value || busy.value) return;
        const current = maintenance.value;
        const drawer = new PlannedMaintenance().createDrawer();
        modal.open({
            title: 'PLANNED_MAINTENANCE_MODAL_EDIT',
            subtitle: drawer.subtitle,
            headerIcon: drawer.icon,
            type: ModalType.SLIDE_IN_RIGHT,
            component: EntityModal,
            props: {
                entity: 'planned-maintenances',
                model: PlannedMaintenance,
                record: {
                    id: current.id,
                    title: current.title,
                    description: current.description ?? '',
                    planned_date: current.planned_date,
                    customer_id: current.customer_id,
                    service_site_id: current.service_site_id,
                    notes: current.notes ?? '',
                },
            },
            actions: [
                { type: ModalResultType.DISMISS, name: 'GENERAL_CANCEL', variant: ModalActionType.DISMISS, target: ModalActionTarget.CANCEL },
                { type: ModalResultType.ACCEPT, name: 'GENERAL_SAVE', variant: ModalActionType.PRIMARY, target: ModalActionTarget.SAVE },
            ],
            onBeforeClose: async (data, component) => {
                const payload = data as EntityModalDataResult;
                try {
                    await new PlannedMaintenance().update(current.id, payload.record);
                    return true;
                } catch (error) {
                    const applied = component.applyServerErrors?.(error) ?? false;
                    if (!applied) {
                        const status = (error as AxiosError).response?.status;
                        toast.error(status === 403 ? 'ACTION_NOT_ALLOWED' : 'PLANNED_MAINTENANCE_SAVE_FAILED');
                    }
                    return false;
                }
            },
            async onAccept() {
                await load();
                toast.success('PLANNED_MAINTENANCE_SAVED');
            },
        });
    }

    function openWorkOrderDrawer(): void {
        if (!maintenance.value || busy.value) return;
        const current = maintenance.value;
        const drawer = new WorkOrder().createDrawer();
        const description = [current.description, current.notes].filter((value) => value && value.trim()).join('\n\n');
        busy.value = true;
        modal.open({
            title: 'WORK_ORDER_MODAL_CREATE',
            subtitle: drawer.subtitle,
            headerIcon: drawer.icon,
            type: ModalType.SLIDE_IN_RIGHT,
            component: EntityModal,
            props: {
                entity: 'work-orders',
                model: WorkOrder,
                record: {
                    title: current.title,
                    description,
                    customer_id: current.customer_id,
                    service_site_id: current.service_site_id,
                    type: 'maintenance',
                    priority: 'normal',
                    source: 'internal',
                    due_date: current.planned_date,
                },
            },
            actions: [
                { type: ModalResultType.DISMISS, name: 'GENERAL_CANCEL', variant: ModalActionType.DISMISS, target: ModalActionTarget.CANCEL },
                { type: ModalResultType.ACCEPT, name: 'GENERAL_SAVE', variant: ModalActionType.PRIMARY, target: ModalActionTarget.SAVE },
            ],
            onBeforeClose: async (data, component) => {
                const payload = data as EntityModalDataResult;
                try {
                    await http.post(`planned-maintenances/${current.id}/work-orders`, payload.record);
                    return true;
                } catch (error) {
                    const applied = component.applyServerErrors?.(error) ?? false;
                    if (!applied) {
                        const status = (error as AxiosError).response?.status;
                        toast.error(status === 403 ? 'ACTION_NOT_ALLOWED' : 'WORK_ORDER_SAVE_FAILED');
                    }
                    return false;
                }
            },
            async onAccept() {
                await load();
                busy.value = false;
                toast.success('PLANNED_MAINTENANCE_LINKED');
            },
            onDismiss() {
                busy.value = false;
            },
        });
    }
</script>
