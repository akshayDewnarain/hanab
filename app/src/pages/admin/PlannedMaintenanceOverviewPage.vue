<template>
    <div class="flex h-full min-h-0 flex-col">
        <template v-if="showList">
            <div class="flex shrink-0 flex-wrap items-center gap-2 px-4 pt-4 md:px-6">
                <button
                    type="button"
                    class="inline-flex h-9 cursor-pointer items-center rounded-lg px-3 text-sm font-semibold text-list-text-muted hover:bg-list-surface hover:text-list-text"
                    @click="setView('calendar')"
                >
                    {{ t('MAINTENANCE_CALENDAR_TAB') }}
                </button>
                <button type="button" class="inline-flex h-9 cursor-pointer items-center rounded-lg bg-primary-light px-3 text-sm font-semibold text-primary">
                    {{ t('MAINTENANCE_CALENDAR_LIST') }}
                </button>
            </div>
            <div class="min-h-0 flex-1">
                <PlannedMaintenanceListView :use-url-queries="false" />
            </div>
        </template>
        <MaintenanceCalendarWorkspace v-else ref="calendar" @create="openCreate" @show-list="setView('list')" />
    </div>
</template>

<script setup lang="ts">
    import { computed, ref } from 'vue';
    import { useRoute, useRouter } from 'vue-router';
    import { useI18n } from 'vue-i18n';
    import { AxiosError, type AxiosResponse } from 'axios';
    import MaintenanceCalendarWorkspace from '@/components/field-service/MaintenanceCalendarWorkspace.vue';
    import PlannedMaintenanceListView from '@/pages/admin/list-views/PlannedMaintenanceListView.vue';
    import EntityModal from '@/components/modals/content-modals/EntityModal.vue';
    import PlannedMaintenance from '@/models/field-service/PlannedMaintenance.ts';
    import { useModalService } from '@/composables/useModalService';
    import { useToastService } from '@/composables/useToastService';
    import { ModalActionTarget } from '@/modules/enums/support/modals/ModalActionTarget.ts';
    import { ModalActionType } from '@/modules/enums/support/modals/ModalActionType.ts';
    import { ModalResultType } from '@/modules/enums/support/modals/ModalResultType.ts';
    import { ModalType } from '@/modules/enums/support/modals/ModalType.ts';
    import type { EntityModalDataResult } from '@/modules/types/support/inputs/EntityModalDataResult.ts';

    const route = useRoute();
    const router = useRouter();
    const { t } = useI18n();
    const modal = useModalService();
    const toast = useToastService();
    const calendar = ref<{ reload: () => Promise<void> } | null>(null);
    const showList = computed(() => route.query.view === 'list');

    function setView(view: 'calendar' | 'list'): void {
        void router.replace({
            name: 'admin-planned-maintenances-overview',
            query: view === 'list' ? { view: 'list' } : {},
        });
    }

    function openCreate(): void {
        const drawer = new PlannedMaintenance().createDrawer();
        let created: AxiosResponse<unknown> | null = null;
        modal.open({
            title: 'PLANNED_MAINTENANCE_MODAL_CREATE',
            subtitle: drawer.subtitle,
            headerIcon: drawer.icon,
            type: ModalType.SLIDE_IN_RIGHT,
            component: EntityModal,
            props: {
                entity: 'planned-maintenances',
                model: PlannedMaintenance,
            },
            actions: [
                { type: ModalResultType.DISMISS, name: 'GENERAL_CANCEL', variant: ModalActionType.DISMISS, target: ModalActionTarget.CANCEL },
                { type: ModalResultType.ACCEPT, name: 'GENERAL_SAVE', variant: ModalActionType.PRIMARY, target: ModalActionTarget.SAVE },
            ],
            onBeforeClose: async (data, component) => {
                const payload = data as EntityModalDataResult;
                try {
                    created = await new payload.model().create(payload.record);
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
            async onAccept(result) {
                if (!result || result.target !== ModalActionTarget.SAVE || !created) return;
                const saved = created;
                created = null;
                toast.success('PLANNED_MAINTENANCE_CREATED');
                await new PlannedMaintenance().afterCreate(saved);
            },
        });
    }
</script>
