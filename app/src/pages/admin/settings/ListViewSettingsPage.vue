<template>
    <PageLayout :label="t('LIST_VIEW_SETTINGS')">
        <div class="min-h-0 flex-1 overflow-y-auto pt-4">
            <div class="mx-auto flex w-full max-w-6xl flex-col gap-4 px-1 py-2 pb-10">
                <header>
                    <h1 class="m-0 text-lg font-semibold text-list-text">{{ t('LIST_VIEW_SETTINGS') }}</h1>
                    <p class="m-0 mt-1 max-w-2xl text-sm text-list-text-muted">{{ t('LIST_VIEW_SETTINGS_INTRO') }}</p>
                </header>

                <p v-if="canManage === false" class="rounded-xl border border-list-border bg-list-surface p-4 text-sm text-list-text-muted">
                    {{ t('LIST_VIEW_GLOBAL_LOCKED') }}
                </p>

                <section v-if="canManage" class="rounded-xl border border-list-border bg-list-surface p-4 shadow-sm">
                    <h2 class="m-0 text-sm font-semibold text-list-text">{{ t('LIST_VIEW_SETTINGS_GENERAL') }}</h2>
                    <p class="mt-1 mb-4 text-sm text-list-text-muted">{{ t('LIST_VIEW_SETTINGS_GENERAL_HINT') }}</p>
                    <div class="space-y-3">
                        <label v-for="option in permissionOptions" :key="option.key" class="flex items-start justify-between gap-4">
                            <span>
                                <span class="block text-sm font-medium text-list-text">{{ t(option.label) }}</span>
                                <span class="mt-0.5 block text-xs text-list-text-muted">{{ t(option.hint) }}</span>
                            </span>
                            <ToggleSwitch v-model="form[option.key]" :aria-label="t(option.label)" />
                        </label>
                        <label class="block max-w-xs">
                            <span class="mb-1 block text-sm font-medium text-list-text">{{ t('LIST_VIEW_SETTINGS_LIMIT') }}</span>
                            <span class="mb-2 block text-xs text-list-text-muted">{{ t('LIST_VIEW_SETTINGS_LIMIT_HINT') }}</span>
                            <input
                                v-model="limitInput"
                                class="h-9 w-full rounded-lg border border-list-border bg-list-surface px-3 text-sm"
                                inputmode="numeric"
                                :placeholder="t('LIST_VIEW_SETTINGS_LIMIT_NONE')"
                            />
                        </label>
                    </div>
                    <div class="mt-4 flex justify-end">
                        <button
                            type="button"
                            class="inline-flex h-9 items-center rounded-lg bg-primary px-3 text-sm font-semibold text-on-brand disabled:opacity-60"
                            :disabled="saving"
                            @click="saveSettings"
                        >
                            {{ t('GENERAL_SAVE') }}
                        </button>
                    </div>
                </section>

                <section v-if="canManage === true" class="rounded-xl border border-list-border bg-list-surface p-4 shadow-sm">
                    <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h2 class="m-0 text-sm font-semibold text-list-text">{{ t('LIST_VIEW_SETTINGS_GLOBAL') }}</h2>
                            <p class="m-0 mt-1 text-sm text-list-text-muted">{{ t('LIST_VIEW_SETTINGS_GLOBAL_HINT') }}</p>
                        </div>
                        <button
                            type="button"
                            class="inline-flex h-9 items-center gap-1.5 rounded-lg bg-primary px-3 text-sm font-semibold text-on-brand"
                            @click="createGlobal"
                        >
                            <Icon icon="material-symbols:add-rounded" class="size-4" />
                            {{ t('LIST_VIEW_CREATE') }}
                        </button>
                    </div>
                    <label class="mb-3 block max-w-xs">
                        <span class="mb-1 block text-xs font-medium text-list-text-muted">{{ t('LIST_VIEW_SETTINGS_ENTITY') }}</span>
                        <select v-model="entityFilter" class="h-9 w-full rounded-lg border border-list-border bg-list-surface px-2 text-sm">
                            <option value="">{{ t('LIST_VIEW_SETTINGS_ALL_ENTITIES') }}</option>
                            <option v-for="entity in entities" :key="entity" :value="entity">{{ entityLabel(entity) }}</option>
                        </select>
                    </label>
                    <div class="overflow-hidden rounded-xl border border-list-border">
                        <div v-if="!filteredConfigs.length" class="px-3 py-6 text-sm text-list-text-muted">
                            {{ t('LIST_VIEW_SETTINGS_GLOBAL_EMPTY') }}
                        </div>
                        <div
                            v-for="config in filteredConfigs"
                            :key="config.id ?? config.name"
                            class="flex flex-wrap items-start gap-3 border-b border-list-border px-3 py-2.5 last:border-b-0"
                        >
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <p class="truncate text-sm font-semibold text-list-text">{{ config.name }}</p>
                                    <span v-if="config.is_default" class="rounded-full bg-primary-light px-1.5 py-0.5 text-[10px] font-semibold text-primary">
                                        {{ t('LIST_VIEW_DEFAULT') }}
                                    </span>
                                </div>
                                <p class="mt-0.5 text-xs text-list-text-muted">
                                    {{ entityLabel(config.entity) }}
                                    · {{ t('LIST_VIEW_SETTINGS_COLUMN_COUNT', { count: visibleColumnCount(config) }) }}
                                    <span v-if="config.updated_at"> · {{ formatDate(config.updated_at) }}</span>
                                </p>
                                <p v-if="config.description" class="mt-0.5 text-xs text-list-text-muted">{{ config.description }}</p>
                            </div>
                            <div class="flex flex-wrap gap-1">
                                <button type="button" class="rounded-md px-2 py-1 text-xs font-medium text-list-text hover:bg-list-canvas" @click="editGlobal(config)">
                                    {{ t('LIST_VIEW_EDIT') }}
                                </button>
                                <button type="button" class="rounded-md px-2 py-1 text-xs font-medium text-list-text hover:bg-list-canvas" @click="duplicateGlobal(config)">
                                    {{ t('LIST_VIEW_DUPLICATE') }}
                                </button>
                                <button type="button" class="rounded-md px-2 py-1 text-xs font-medium text-list-text hover:bg-list-canvas" @click="toggleGlobalDefault(config)">
                                    {{ config.is_default ? t('LIST_VIEW_SETTINGS_UNSET_DEFAULT') : t('LIST_VIEW_SET_GLOBAL_DEFAULT') }}
                                </button>
                                <button type="button" class="rounded-md px-2 py-1 text-xs font-medium text-red-600 hover:bg-red-50" @click="deleteGlobal(config)">
                                    {{ t('LIST_VIEW_DELETE') }}
                                </button>
                            </div>
                        </div>
                    </div>
                </section>
            </div>
        </div>
    </PageLayout>
</template>

<script lang="ts" setup>
    import { computed, markRaw, onMounted, reactive, ref } from 'vue';
    import { Icon } from '@iconify/vue';
    import { useI18n } from 'vue-i18n';
    import dayjs from 'dayjs';
    import { PageLayout } from '@freelance/vue-ui';
    import ToggleSwitch from '@/components/inputs/ToggleSwitch.vue';
    import ListViewConfig from '@/models/support/ListViewConfig.ts';
    import ListViewConfigDrawer from '@/components/list-views/ListViewConfigDrawer.vue';
    import { useListViewConfig } from '@/composables/useListViewConfig';
    import { useModalService } from '@/composables/useModalService';
    import { useToastService } from '@/composables/useToastService';
    import { ModalType } from '@/modules/enums/support/modals/ModalType.ts';
    import type { ListViewConfigInterface } from '@/modules/types/support/list-views/ListViewConfigInterface.ts';
    import type { ListViewSettingsInterface } from '@/modules/types/support/list-views/ListViewSettingsInterface.ts';
    import { LIST_VIEW_ENTITY_LABELS, LIST_VIEW_ENTITY_MODELS, listViewModelFor } from '@/modules/utils/listViewModels';

    const { t } = useI18n();
    const modalService = useModalService();
    const toast = useToastService();
    const saving = ref(false);
    const canManage = ref<boolean | null>(null);
    const entityFilter = ref('');
    const configs = ref<ListViewConfigInterface[]>([]);
    const limitInput = ref('');
    const form = reactive({
        employees_can_create_listviews: true,
        employees_can_edit_listviews: true,
        employees_can_delete_listviews: true,
        employees_can_duplicate_listviews: true,
        employees_can_customize_columns: true,
        employees_can_resize_columns: true,
        employees_can_set_default_listview: true,
    });

    const permissionOptions = [
        { key: 'employees_can_create_listviews', label: 'LIST_VIEW_SETTINGS_CREATE', hint: 'LIST_VIEW_SETTINGS_CREATE_HINT' },
        { key: 'employees_can_edit_listviews', label: 'LIST_VIEW_SETTINGS_EDIT', hint: 'LIST_VIEW_SETTINGS_EDIT_HINT' },
        { key: 'employees_can_delete_listviews', label: 'LIST_VIEW_SETTINGS_DELETE', hint: 'LIST_VIEW_SETTINGS_DELETE_HINT' },
        { key: 'employees_can_duplicate_listviews', label: 'LIST_VIEW_SETTINGS_DUPLICATE', hint: 'LIST_VIEW_SETTINGS_DUPLICATE_HINT' },
        { key: 'employees_can_customize_columns', label: 'LIST_VIEW_SETTINGS_CUSTOMIZE', hint: 'LIST_VIEW_SETTINGS_CUSTOMIZE_HINT' },
        { key: 'employees_can_resize_columns', label: 'LIST_VIEW_SETTINGS_RESIZE', hint: 'LIST_VIEW_SETTINGS_RESIZE_HINT' },
        { key: 'employees_can_set_default_listview', label: 'LIST_VIEW_SETTINGS_DEFAULT', hint: 'LIST_VIEW_SETTINGS_DEFAULT_HINT' },
    ] as const;

    const entities = Object.keys(LIST_VIEW_ENTITY_MODELS);
    const filteredConfigs = computed(() =>
        entityFilter.value ? configs.value.filter((config) => config.entity === entityFilter.value) : configs.value,
    );

    function entityLabel(entity: string): string {
        const key = LIST_VIEW_ENTITY_LABELS[entity];
        return key ? t(key) : entity;
    }

    function visibleColumnCount(config: ListViewConfigInterface): number {
        return config.configuration.columns.filter((column) => column.visible).length;
    }

    function formatDate(value: string): string {
        return dayjs(value).format('DD MMM YYYY');
    }

    function applySettings(settings: ListViewSettingsInterface): void {
        form.employees_can_create_listviews = settings.employees_can_create_listviews;
        form.employees_can_edit_listviews = settings.employees_can_edit_listviews;
        form.employees_can_delete_listviews = settings.employees_can_delete_listviews;
        form.employees_can_duplicate_listviews = settings.employees_can_duplicate_listviews;
        form.employees_can_customize_columns = settings.employees_can_customize_columns;
        form.employees_can_resize_columns = settings.employees_can_resize_columns;
        form.employees_can_set_default_listview = settings.employees_can_set_default_listview;
        limitInput.value = settings.employees_max_personal_listviews_per_entity?.toString() ?? '';
    }

    async function load(): Promise<void> {
        const settings = await ListViewConfig.settings();
        applySettings(settings);
        canManage.value = settings.can_manage_global;
        configs.value = settings.can_manage_global ? await ListViewConfig.globalIndex() : [];
    }

    async function saveSettings(): Promise<void> {
        saving.value = true;
        try {
            const trimmed = limitInput.value.trim();
            const saved = await ListViewConfig.saveSettings({
                ...form,
                employees_max_personal_listviews_per_entity: trimmed === '' ? null : Number(trimmed),
            });
            applySettings(saved);
            toast.success('LIST_VIEW_SETTINGS_SAVED');
        } catch {
            toast.error('LIST_VIEW_CONFIG_SAVE_FAILED');
        } finally {
            saving.value = false;
        }
    }

    async function openEditor(entity: string, start: 'create' | 'edit' | 'duplicate', record: ListViewConfigInterface | null): Promise<void> {
        const model = listViewModelFor(entity);
        if (!model) return;
        const configApi = useListViewConfig(entity, model);
        await configApi.load();
        modalService.open({
            title: start === 'create' ? 'LIST_VIEW_CREATE_TITLE' : start === 'duplicate' ? 'LIST_VIEW_DUPLICATE_TITLE' : 'LIST_VIEW_EDIT_TITLE',
            headerIcon: 'material-symbols:tune',
            type: ModalType.SLIDE_IN_RIGHT,
            component: ListViewConfigDrawer,
            props: {
                entity,
                model: markRaw(model),
                start,
                record,
                config: markRaw(configApi),
                runtime: { filters: {}, sort: null, perPage: 10, search: '' },
                preferGlobal: true,
            },
            actions: [],
            onDismiss: () => {
                void load();
            },
        });
    }

    function createGlobal(): void {
        if (!entityFilter.value) {
            toast.error('LIST_VIEW_SETTINGS_SELECT_ENTITY');
            return;
        }
        void openEditor(entityFilter.value, 'create', null);
    }

    function editGlobal(config: ListViewConfigInterface): void {
        void openEditor(config.entity, 'edit', config);
    }

    function duplicateGlobal(config: ListViewConfigInterface): void {
        void openEditor(config.entity, 'duplicate', config);
    }

    async function toggleGlobalDefault(config: ListViewConfigInterface): Promise<void> {
        if (!config.id) return;
        await ListViewConfig.setGlobalDefault(config.id, !config.is_default);
        await load();
    }

    async function deleteGlobal(config: ListViewConfigInterface): Promise<void> {
        if (!config.id) return;
        if (!window.confirm(t('LIST_VIEW_DELETE_CONFIRM', { name: config.name }))) return;
        await ListViewConfig.destroy(config.id);
        await load();
    }

    onMounted(() => {
        void load();
    });
</script>
