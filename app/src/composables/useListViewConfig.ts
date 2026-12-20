import { computed, ref } from 'vue';
import ListViewConfig from '@/models/support/ListViewConfig.ts';
import { ListViewConfigScope } from '@/modules/enums/support/list-views/ListViewConfigScope.ts';
import type { ListViewConfigInterface } from '@/modules/types/support/list-views/ListViewConfigInterface.ts';
import type { ListViewConfigData } from '@/modules/types/support/list-views/ListViewConfigData.ts';
import type { ListViewSettingsInterface } from '@/modules/types/support/list-views/ListViewSettingsInterface.ts';
import type { ModelConstructor } from '@/modules/types/support/models/ModelConstructor.ts';
import {
    cloneListViewConfig,
    createDefaultListViewConfig,
    listViewConfigsEqual,
    resolveListViewColumns,
    resolveQuickFilterColumns,
    sanitizeListViewConfig,
} from '@/modules/utils/listViewConfig';
import { useAuthStore } from '@/stores/auth';
import { useToastService } from '@/composables/useToastService';

const DEFAULT_SETTINGS: ListViewSettingsInterface = {
    employees_can_create_listviews: true,
    employees_can_edit_listviews: true,
    employees_can_delete_listviews: true,
    employees_can_duplicate_listviews: true,
    employees_can_customize_columns: true,
    employees_can_resize_columns: true,
    employees_can_set_default_listview: true,
    employees_max_personal_listviews_per_entity: null,
    can_manage_global: false,
};

export function useListViewConfig(entity: string, model: ModelConstructor<unknown>) {
    const auth = useAuthStore();
    const toast = useToastService();
    const modelInstance = new model();

    const loading = ref(false);
    const saving = ref(false);
    const configs = ref<ListViewConfigInterface[]>([]);
    const settings = ref<ListViewSettingsInterface>({ ...DEFAULT_SETTINGS });
    const preferredId = ref<number | null>(null);
    const preferenceExplicit = ref(false);
    const activeId = ref<number | null>(null);
    const saved = ref<ListViewConfigInterface | null>(null);
    const working = ref<ListViewConfigData>(createDefaultListViewConfig(modelInstance.columns()));
    const baseline = ref<ListViewConfigData>(createDefaultListViewConfig(modelInstance.columns()));

    const liveColumns = computed(() => modelInstance.columns());
    const systemConfig = computed(() => createDefaultListViewConfig(liveColumns.value));
    const globalConfigs = computed(() => configs.value.filter((config) => config.scope === ListViewConfigScope.GLOBAL));
    const personalConfigs = computed(() => configs.value.filter((config) => config.scope === ListViewConfigScope.PERSONAL));
    const resolvedColumns = computed(() => resolveListViewColumns(liveColumns.value, working.value));
    const quickFilterColumns = computed(() => resolveQuickFilterColumns(liveColumns.value, working.value));
    const isSystem = computed(() => activeId.value === null);
    const isReadOnly = computed(() => {
        if (isSystem.value) return true;
        if (saved.value?.scope === ListViewConfigScope.GLOBAL) {
            return !settings.value.can_manage_global || !auth.hasPermission('update list_view_configs');
        }
        return !settings.value.employees_can_edit_listviews;
    });
    const isDirty = computed(() => !listViewConfigsEqual(working.value, baseline.value, liveColumns.value));
    const canCreate = computed(() => settings.value.employees_can_create_listviews || settings.value.can_manage_global);
    const canEdit = computed(() => !isReadOnly.value);
    const canDelete = computed(() => {
        if (isSystem.value || !saved.value) return false;
        if (saved.value.scope === ListViewConfigScope.GLOBAL) {
            return settings.value.can_manage_global && auth.hasPermission('delete list_view_configs');
        }
        return settings.value.employees_can_delete_listviews;
    });
    const canDuplicate = computed(() => settings.value.employees_can_duplicate_listviews && canCreate.value);
    const canCustomize = computed(() => settings.value.employees_can_customize_columns);
    const canResize = computed(() => settings.value.employees_can_resize_columns);
    const canSetDefault = computed(() => settings.value.employees_can_set_default_listview);
    const canManageGlobal = computed(
        () => settings.value.can_manage_global && auth.hasPermission('create list_view_configs'),
    );
    const activeName = computed(() => saved.value?.name ?? null);
    const personalLimitReached = computed(() => {
        const limit = settings.value.employees_max_personal_listviews_per_entity;
        return limit !== null && personalConfigs.value.length >= limit;
    });

    function systemRecord(): ListViewConfigInterface {
        return {
            id: null,
            entity,
            name: '',
            description: null,
            scope: ListViewConfigScope.PERSONAL,
            user_id: null,
            configuration: systemConfig.value,
            is_default: false,
            created_by: null,
            updated_by: null,
            created_at: null,
            updated_at: null,
        };
    }

    function applyConfiguration(config: ListViewConfigData): void {
        const sanitized = sanitizeListViewConfig(config, liveColumns.value);
        working.value = cloneListViewConfig(sanitized);
        baseline.value = cloneListViewConfig(sanitized);
    }

    function resolveInitialId(urlView?: string | null): number | null {
        if (urlView === 'system') return null;
        if (urlView && /^\d+$/.test(urlView)) {
            const id = Number(urlView);
            if (configs.value.some((config) => config.id === id)) return id;
        }
        if (preferenceExplicit.value) {
            if (preferredId.value === null) return null;
            if (configs.value.some((config) => config.id === preferredId.value)) return preferredId.value;
        }
        const globalDefault = globalConfigs.value.find((config) => config.is_default);
        return globalDefault?.id ?? null;
    }

    async function load(urlView?: string | null): Promise<void> {
        loading.value = true;
        try {
            const [loadedSettings, loadedConfigs, preference] = await Promise.all([
                ListViewConfig.settings().catch(() => ({ ...DEFAULT_SETTINGS })),
                ListViewConfig.index(entity),
                ListViewConfig.preference(entity).catch(() => ({
                    entity,
                    list_view_config_id: null,
                    explicit: false,
                })),
            ]);
            settings.value = {
                ...DEFAULT_SETTINGS,
                ...loadedSettings,
                can_manage_global:
                    loadedSettings.can_manage_global ||
                    auth.hasPermission('create list_view_configs') ||
                    auth.hasPermission('update list_view_configs'),
            };
            configs.value = loadedConfigs;
            preferredId.value = preference.list_view_config_id;
            preferenceExplicit.value = preference.explicit;
            await select(resolveInitialId(urlView), { force: true });
        } catch {
            configs.value = [];
            await select(null, { force: true });
        } finally {
            loading.value = false;
        }
    }

    async function select(id: number | null, options: { force?: boolean } = {}): Promise<boolean> {
        if (!options.force && isDirty.value) {
            return false;
        }

        if (id === null) {
            activeId.value = null;
            saved.value = null;
            applyConfiguration(systemConfig.value);
            return true;
        }

        const match = configs.value.find((config) => config.id === id) ?? (await ListViewConfig.show(id).catch(() => null));
        if (!match) {
            activeId.value = null;
            saved.value = null;
            applyConfiguration(systemConfig.value);
            return true;
        }

        activeId.value = match.id;
        saved.value = match;
        applyConfiguration(match.configuration);
        return true;
    }

    function replaceWorking(config: ListViewConfigData): void {
        working.value = sanitizeListViewConfig(config, liveColumns.value);
    }

    function updateColumnWidth(name: string, width: number | null): void {
        const columns = working.value.columns.map((column) => (column.name === name ? { ...column, width } : column));
        replaceWorking({ ...working.value, columns });
    }

    function discard(): void {
        working.value = cloneListViewConfig(baseline.value);
    }

    function resetToSystem(): void {
        working.value = cloneListViewConfig(systemConfig.value);
    }

    async function refresh(): Promise<void> {
        configs.value = await ListViewConfig.index(entity);
        if (activeId.value !== null) {
            const match = configs.value.find((config) => config.id === activeId.value);
            if (match) saved.value = match;
        }
    }

    async function saveChanges(): Promise<ListViewConfigInterface | null> {
        if (!saved.value?.id || isReadOnly.value) return null;
        saving.value = true;
        try {
            const updated = await ListViewConfig.update(saved.value.id, {
                name: saved.value.name,
                description: saved.value.description,
                configuration: working.value,
            });
            await refresh();
            saved.value = updated;
            applyConfiguration(updated.configuration);
            toast.success('LIST_VIEW_CONFIG_SAVED');
            return updated;
        } catch {
            toast.error('LIST_VIEW_CONFIG_SAVE_FAILED');
            return null;
        } finally {
            saving.value = false;
        }
    }

    async function saveAsNew(input: {
        name: string;
        description?: string | null;
        scope?: ListViewConfigScope;
        configuration?: ListViewConfigData;
        setPersonalDefault?: boolean;
        setGlobalDefault?: boolean;
    }): Promise<ListViewConfigInterface | null> {
        const scope = input.scope ?? ListViewConfigScope.PERSONAL;
        if (!canCreate.value || (personalLimitReached.value && scope === ListViewConfigScope.PERSONAL)) {
            toast.error('ACTION_NOT_ALLOWED');
            return null;
        }
        saving.value = true;
        try {
            const created = await ListViewConfig.store({
                entity,
                name: input.name.trim(),
                description: input.description ?? null,
                scope,
                configuration: sanitizeListViewConfig(input.configuration ?? working.value, liveColumns.value),
                is_default: Boolean(input.setGlobalDefault && scope === ListViewConfigScope.GLOBAL),
            });
            await refresh();
            if (input.setPersonalDefault && created.id) {
                await ListViewConfig.savePreference(entity, created.id);
                preferredId.value = created.id;
                preferenceExplicit.value = true;
            }
            await select(created.id, { force: true });
            toast.success('LIST_VIEW_CONFIG_CREATED');
            return created;
        } catch {
            toast.error('LIST_VIEW_CONFIG_SAVE_FAILED');
            return null;
        } finally {
            saving.value = false;
        }
    }

    async function updateRecord(
        id: number,
        input: {
            name: string;
            description?: string | null;
            configuration: ListViewConfigData;
            setPersonalDefault?: boolean;
            setGlobalDefault?: boolean;
        },
    ): Promise<ListViewConfigInterface | null> {
        const target = configs.value.find((config) => config.id === id) ?? saved.value;
        if (!target?.id) return null;
        if (target.scope === ListViewConfigScope.GLOBAL && !canManageGlobal.value) return null;
        if (target.scope === ListViewConfigScope.PERSONAL && !settings.value.employees_can_edit_listviews) return null;
        saving.value = true;
        try {
            const updated = await ListViewConfig.update(id, {
                name: input.name.trim(),
                description: input.description ?? null,
                configuration: sanitizeListViewConfig(input.configuration, liveColumns.value),
            });
            if (input.setGlobalDefault && updated.scope === ListViewConfigScope.GLOBAL) {
                await ListViewConfig.setGlobalDefault(updated.id!);
            }
            if (input.setPersonalDefault && updated.id) {
                await ListViewConfig.savePreference(entity, updated.id);
                preferredId.value = updated.id;
                preferenceExplicit.value = true;
            }
            await refresh();
            if (activeId.value === updated.id) {
                await select(updated.id, { force: true });
            }
            toast.success('LIST_VIEW_CONFIG_SAVED');
            return updated;
        } catch {
            toast.error('LIST_VIEW_CONFIG_SAVE_FAILED');
            return null;
        } finally {
            saving.value = false;
        }
    }

    async function updateActive(input: {
        name: string;
        description?: string | null;
        configuration: ListViewConfigData;
        setPersonalDefault?: boolean;
        setGlobalDefault?: boolean;
    }): Promise<ListViewConfigInterface | null> {
        if (!saved.value?.id || isReadOnly.value) return null;
        return updateRecord(saved.value.id, input);
    }

    async function duplicateActive(name?: string): Promise<ListViewConfigInterface | null> {
        if (!saved.value?.id || !canDuplicate.value) return null;
        saving.value = true;
        try {
            const copy = await ListViewConfig.duplicate(saved.value.id, {
                name: name ?? `${saved.value.name} (copy)`,
                scope: ListViewConfigScope.PERSONAL,
            });
            await refresh();
            await select(copy.id, { force: true });
            toast.success('LIST_VIEW_CONFIG_CREATED');
            return copy;
        } catch {
            toast.error('LIST_VIEW_CONFIG_SAVE_FAILED');
            return null;
        } finally {
            saving.value = false;
        }
    }

    async function remove(id: number): Promise<boolean> {
        saving.value = true;
        try {
            await ListViewConfig.destroy(id);
            if (preferredId.value === id) {
                preferredId.value = null;
            }
            await refresh();
            if (activeId.value === id) {
                await select(resolveInitialId(null), { force: true });
            }
            toast.success('LIST_VIEW_CONFIG_DELETED');
            return true;
        } catch {
            toast.error('LIST_VIEW_CONFIG_SAVE_FAILED');
            return false;
        } finally {
            saving.value = false;
        }
    }

    async function setPreferred(id: number | null): Promise<void> {
        if (!canSetDefault.value) return;
        await ListViewConfig.savePreference(entity, id);
        preferredId.value = id;
        preferenceExplicit.value = true;
        toast.success('LIST_VIEW_CONFIG_DEFAULT_SAVED');
    }

    async function setGlobalDefault(id: number): Promise<void> {
        await ListViewConfig.setGlobalDefault(id);
        await refresh();
        toast.success('LIST_VIEW_CONFIG_DEFAULT_SAVED');
    }

    return {
        loading,
        saving,
        configs,
        settings,
        preferredId,
        preferenceExplicit,
        activeId,
        saved,
        working,
        baseline,
        liveColumns,
        systemConfig,
        globalConfigs,
        personalConfigs,
        resolvedColumns,
        quickFilterColumns,
        isSystem,
        isReadOnly,
        isDirty,
        canCreate,
        canEdit,
        canDelete,
        canDuplicate,
        canCustomize,
        canResize,
        canSetDefault,
        canManageGlobal,
        activeName,
        personalLimitReached,
        systemRecord,
        load,
        select,
        replaceWorking,
        updateColumnWidth,
        discard,
        resetToSystem,
        refresh,
        saveChanges,
        saveAsNew,
        updateActive,
        updateRecord,
        duplicateActive,
        remove,
        setPreferred,
        setGlobalDefault,
    };
}
