<template>
    <UiListView
        v-model:search="searchModel"
        v-model:page="pageModel"
        v-model:per-page="perPageModel"
        v-model:selected="selectedModel"
        class="h-full min-h-0"
        :actions="listActions"
        :bulk-actions="bulkActions"
        :clickable="!disableRowNavigation"
        :columns="listColumns"
        :filters="filterChips"
        :icon="listIcon"
        :labels="labels"
        :loading="isLoading"
        :page-size-options="pageSizeOptions"
        :row-actions="rowActions"
        :rows="rows"
        :selectable="selectable"
        :show-header="showListHeader"
        :show-settings="false"
        :show-filter-row="quickFilterColumns.length > 0"
        :sort="sortQuery"
        :stats="stats"
        :subtitle="listSubtitle"
        :title="listTitle"
        :total="meta.total"
        @action="onAction"
        @bulk-action="onBulkAction"
        @refresh="fetchData"
        @remove-filter="onRemoveFilter"
        @reset-filters="resetFilters"
        @row-action="onRowAction"
        @row-click="onRowClick"
        @settings="openConfigurations"
        @sort="onSort"
        @stat="onStat"
        @column-resize="onColumnResize"
        @column-resize-end="onColumnResizeEnd"
        @column-width-reset="onColumnWidthReset"
    >
        <template #leading>
            <div class="flex min-w-0 flex-wrap items-center gap-1.5">
                <ListViewConfigSelector
                    :active-id="activeListViewId"
                    :active-name="activeListViewName"
                    :active-scope="activeListViewScope"
                    :preferred-id="preferredListViewId"
                    :preference-explicit="listViewPreferenceExplicit"
                    :can-create="canCreateListView"
                    :global-configs="globalListViews"
                    :personal-configs="personalListViews"
                    @select="selectListViewConfig"
                    @create="openCreateView"
                    @manage="openConfigurations"
                />
                <button
                    type="button"
                    class="inline-flex h-8 shrink-0 cursor-pointer items-center gap-1.5 rounded-lg border border-list-border bg-list-surface px-2.5 text-[13px] font-medium text-list-text hover:bg-list-row-hover"
                    @click="openActiveConfiguration"
                >
                    <Icon icon="material-symbols:tune" class="size-3.5 text-list-text-muted" />
                    {{ t('LIST_VIEW_CONFIGURATION') }}
                </button>
                <ListViewConfigStatusIndicator v-if="listViewDirty" kind="modified" />
                <template v-if="listViewDirty">
                    <button
                        v-if="canEditListView"
                        type="button"
                        class="inline-flex h-8 cursor-pointer items-center rounded-lg bg-primary px-2 text-[13px] font-semibold text-on-brand"
                        @click="saveActiveView"
                    >
                        {{ t('LIST_VIEW_SAVE_VIEW') }}
                    </button>
                    <button
                        v-if="canCreateListView"
                        type="button"
                        class="inline-flex h-8 cursor-pointer items-center rounded-lg border border-list-border px-2 text-[13px] font-medium"
                        @click="openCreateView"
                    >
                        {{ t('LIST_VIEW_SAVE_AS_NEW') }}
                    </button>
                    <button
                        type="button"
                        class="inline-flex h-8 cursor-pointer items-center rounded-lg px-2 text-[13px] font-medium text-list-text-muted"
                        @click="discardViewChanges"
                    >
                        {{ t('LIST_VIEW_DISCARD') }}
                    </button>
                </template>
            </div>
        </template>

        <template #filters>
            <QuickFilters
                :key="quickFilterKey"
                :columns="quickFilterColumns"
                :entity="props.entity"
                :filters="filters"
                :model="props.model"
                @update:filters="applyFilters"
                @update:mounted="onQuickFiltersMounted"
            />
        </template>

        <template #bulk>
            <slot :clear="clearSelection" :selected-ids="localSelectedIds" name="bulk-actions" />
        </template>

        <template #cell="{ row, column: listColumn }">
            <div v-if="listColumn.id === 'name'" class="flex items-center gap-2.5">
                <span class="grid size-8 shrink-0 place-items-center rounded-full bg-primary-light text-primary">
                    <Icon :icon="listIcon" class="size-4" aria-hidden="true" />
                </span>
                <span class="min-w-0">{{ cellText(row, listColumn.id) }}</span>
            </div>
            <span
                v-else-if="props.entity === 'work-orders' && listColumn.id === 'priority'"
                class="rounded-full px-2 py-0.5 text-xs font-semibold"
                :class="cellText(row, listColumn.id) === 'urgent' ? 'bg-primary text-on-brand' : 'bg-list-canvas text-list-text'"
            >
                {{ t('GENERAL_' + String(cellText(row, listColumn.id)).toUpperCase()) }}
            </span>
            <component
                :is="cellComponent(listColumn.id)"
                v-else-if="cellComponent(listColumn.id)"
                :badges="columnFor(listColumn.id)?.component?.badges"
                :custom-classes="columnFor(listColumn.id)?.component?.customClasses"
                :item="
                    columnFor(listColumn.id)?.component?.type === TableColumnComponentEnum.SKILL_LABEL ? row : undefined
                "
                :options="columnFor(listColumn.id)?.component?.options"
                :use-localized-string="columnFor(listColumn.id)?.component?.useLocalizedString"
                :value="cellText(row, listColumn.id)"
            />
            <template v-else>
                {{ cellText(row, listColumn.id) }}
            </template>
        </template>
    </UiListView>
</template>

<script lang="ts" setup>
    import { computed, onMounted, ref, watch, type Component } from 'vue';
    import { snakeCase } from 'lodash-es';
    import { Icon } from '@iconify/vue';
    import { useI18n } from 'vue-i18n';
    import { useRouter } from 'vue-router';
    import { ListView as UiListView, type ListAction, type ListFilterChip, type ListStat } from '@freelance/vue-ui';
    import dayjs from 'dayjs';
    import { useModalService } from '@/composables/useModalService';
    import { useListViewHelper } from '@/composables/useListViewHelper';
    import type { DateRange } from '@/components/filters/list-views/DatePickerFilter.vue';
    import QuickFilters from '@/components/filters/list-views/QuickFilters.vue';
    import ListViewConfigSelector from '@/components/list-views/ListViewConfigSelector.vue';
    import ListViewConfigStatusIndicator from '@/components/list-views/ListViewConfigStatusIndicator.vue';
    import { listViewConfigKind } from '@/modules/utils/listViewConfigUi';
    import { useTransferModals } from '@/composables/useTransferModals';
    import { transferPermission } from '@/modules/support/transfer/transferModels';
    import { useAuthStore } from '@/stores/auth';
    import { TableColumnComponentEnum } from '@/modules/enums/support/list-views/TableColumnComponentEnum.ts';
    import type { ListViewActionType } from '@/modules/types/support/list-views/ListViewActionType.ts';
    import type { TableColumnInterface } from '@/modules/types/support/list-views/TableColumnInterface.ts';
    import type { UseListViewHelperProps } from '@/modules/types/support/list-views/UseListViewHelperProps.ts';
    import { getColumnFilterKey } from '@/modules/utils/tableColumnFilters';

    defineOptions({ name: 'ListView' });

    const props = withDefaults(defineProps<UseListViewHelperProps>(), {
        enableDefaultActions: true,
        displayHeader: true,
        displayTableConfiguration: true,
        showDefaultBulkActions: true,
        selectable: true,
        disableRowNavigation: false,
        useURLQueries: true,
    });

    const { t, te } = useI18n();
    const router = useRouter();
    const modalService = useModalService();
    const auth = useAuthStore();
    const { openImport, openTransfer } = useTransferModals();

    const pageSizeOptions = [10, 25, 50, 100];

    const {
        isLoading,
        localSelectedIds,
        quickFilterKey,
        filters,
        searchQuery,
        sortQuery,
        items,
        meta,
        visibleColumns,
        quickFilterColumns,
        listViewConfig,
        selectedCount,
        modelInstance,
        fetchData,
        handleInputChange,
        applyFilters,
        resetFilters,
        setListSort,
        removeFilter,
        removeArrayFilter,
        openListViewConfigDrawer,
        selectListViewConfig,
        updateColumnWidth,
        handlePageChange,
        handlePerPageChange,
        clearSelection,
        deleteSelected,
        navigateToDetail,
        openModal,
        onQuickFiltersMounted,
        getComponentType,
        getItemId,
        getColumnValue,
        convertToString,
    } = useListViewHelper(props);

    const transferKey = modelInstance.transferKey();
    const activeListViewId = computed(() => listViewConfig.activeId.value);
    const activeListViewName = computed(() => listViewConfig.activeName.value);
    const activeListViewScope = computed(() => listViewConfigKind(listViewConfig.saved.value));
    const preferredListViewId = computed(() => listViewConfig.preferredId.value);
    const listViewPreferenceExplicit = computed(() => listViewConfig.preferenceExplicit.value);
    const listViewDirty = computed(() => listViewConfig.isDirty.value);
    const canCreateListView = computed(() => listViewConfig.canCreate.value);
    const canEditListView = computed(() => listViewConfig.canEdit.value);
    const globalListViews = computed(() => listViewConfig.globalConfigs.value);
    const personalListViews = computed(() => listViewConfig.personalConfigs.value);

    const rows = computed(() => items.value as Record<string, unknown>[]);

    const columnsByName = computed(() => {
        const map = new Map<string, TableColumnInterface>();
        for (const column of visibleColumns.value) {
            map.set(column.name, column);
        }
        return map;
    });

    const listColumns = computed(() =>
        visibleColumns.value.map((column) => ({
            id: column.name,
            label: t(column.label),
            sortable: column.sortable,
            primary: column.name === 'name',
            width: column.width,
            minWidth: 64,
            maxWidth: 960,
            resizable: true,
        })),
    );

    const entityKey = computed(() => snakeCase(modelInstance.getEntity()).toUpperCase());
    const entityLabel = computed(() => t(entityKey.value));
    const listIcon = computed(() => {
        const icons: Record<string, string> = {
            'employee-roles': 'material-symbols:badge-outline',
            'organization-levels': 'material-symbols:account-tree-outline-rounded',
            'employee-locations': 'material-symbols:location-on-outline-rounded',
            skills: 'material-symbols:psychology-alt-outline-rounded',
            certificates: 'material-symbols:workspace-premium-outline-rounded',
        };
        return icons[modelInstance.getEntity()] ?? 'material-symbols:dataset-outline-rounded';
    });
    const listSubtitle = computed(() => {
        const key = `LIST_INTRO_${entityKey.value}`;
        return te(key) ? t(key) : t('LIST_INTRO_GENERIC', { entity: entityLabel.value });
    });
    const stats = ref<ListStat[]>([]);
    const rowActions = computed<ListAction[]>(() =>
        props.disableRowNavigation
            ? []
            : [{ id: 'view', label: t('GENERAL_VIEW'), icon: 'material-symbols:visibility-outline-rounded' }],
    );

    const listTitle = computed(() =>
        props.displayHeader
            ? t('ENTITY_TABLE_OVERVIEW', {
                  entity: t(snakeCase(modelInstance.getEntity()).toUpperCase()),
              })
            : undefined,
    );

    const listActions = computed<ListAction[]>(() => {
        const actions: ListAction[] = (props.customActions ?? []).map((action, index) => ({
            id: `custom:${index}`,
            label: t(action.label),
        }));

        if (transferKey && auth.hasPermission(transferPermission(transferKey))) {
            actions.push(
                { id: 'transfer:import', label: t('IMPORT_DATA'), icon: 'material-symbols:upload-file-outline-rounded' },
                { id: 'transfer:export', label: t('EXPORT_DATA'), icon: 'material-symbols:download-rounded' },
                {
                    id: 'transfer:template',
                    label: t('DATA_TRANSFER_TEMPLATE'),
                    icon: 'material-symbols:draft-outline-rounded',
                },
            );
        }

        if (props.enableDefaultActions) {
            actions.push({ id: 'create', label: t(props.createLabel ?? 'MODAL_CREATE'), icon: 'add', primary: true });
        }

        return actions;
    });

    const showListHeader = computed(() => props.displayHeader || listActions.value.length > 0);

    const bulkActions = computed(() =>
        props.showDefaultBulkActions
            ? [{ id: 'delete', label: t('GENERAL_DELETE_SELECTED'), icon: 'trash', danger: true }]
            : [],
    );

    const labels = computed(() => ({
        list: listTitle.value,
        filters: t('FILTER_QUICK_FILTERS'),
        refresh: t('TABLE_REFRESH'),
        settings: t('LIST_VIEW_CONFIGURATION'),
        search: t('GENERAL_SEARCH_PLACEHOLDER'),
        searchPlaceholder: t('LIST_SEARCH_IN', { entity: entityLabel.value.toLowerCase() }),
        selectPage: t('LIST_SELECT_PAGE'),
        emptyTitle: t('NO_RESULTS'),
        emptyDescription: '',
        clearFilters: t('FILTER_RESET'),
        selected: `{count} ${selectedCount.value === 1 ? t('ITEM_SELECTED') : t('ITEMS_SELECTED')}`,
        clearSelection: t('CLEAR_SELECTION'),
        moreActions: t('GENERAL_ACTIONS'),
        perPage: t('PAGINATION_PER_PAGE'),
        showing: t('PAGINATION_SHOWING'),
        to: t('PAGINATION_TO'),
        of: t('PAGINATION_OF'),
        results: t('PAGINATION_RESULTS'),
        previous: t('PAGINATION_PREV'),
        next: t('PAGINATION_NEXT'),
        pagination: t('PAGINATION_PAGE_LABEL'),
    }));

    const filterChips = computed<ListFilterChip[]>(() => {
        const chips: ListFilterChip[] = [];

        for (const [key, value] of Object.entries(filters.value)) {
            if (Array.isArray(value)) {
                value.forEach((item, index) => {
                    if (item === null || item === undefined || item === '') return;
                    chips.push({
                        id: `array:${encodeURIComponent(key)}:${index}`,
                        label: getArrayFilterLabel(key, index),
                        value: formatArrayFilterValue(item),
                    });
                });
                continue;
            }

            if (value === null || value === undefined || value === '') continue;

            chips.push({
                id: `scalar:${encodeURIComponent(key)}`,
                label: getFilterLabel(key),
                value: formatFilterValue(value),
            });
        }

        return chips;
    });

    const searchModel = computed({
        get: () => searchQuery.value,
        set: (value: string) => {
            if (value === searchQuery.value) return;
            searchQuery.value = value;
            handleInputChange();
        },
    });

    const pageModel = computed({
        get: () => meta.value.current_page,
        set: (page: number) => {
            if (page === meta.value.current_page) return;
            handlePageChange(page);
        },
    });

    const perPageModel = computed({
        get: () => meta.value.per_page,
        set: (perPage: number) => {
            if (perPage === meta.value.per_page) return;
            handlePerPageChange(perPage);
        },
    });

    const selectedModel = computed<string[]>({
        get: () => localSelectedIds.value.map((id) => String(id)),
        set: (ids: string[]) => {
            localSelectedIds.value = ids.map((id) => Number(id)).filter((id) => Number.isFinite(id));
        },
    });

    function columnFor(id: string): TableColumnInterface | undefined {
        return columnsByName.value.get(id);
    }

    function cellComponent(id: string): Component | null {
        const column = columnFor(id);
        if (!column?.component) return null;
        return getComponentType(column.component.type);
    }

    function cellText(row: Record<string, unknown>, id: string): unknown {
        const column = columnFor(id);
        if (!column) return '';
        return getColumnValue(row, column);
    }

    function handleCustomAction(customAction: ListViewActionType): void {
        if (customAction.action) {
            customAction.action();
        } else if (customAction.modal) {
            modalService.open(customAction.modal);
        } else if (customAction.to) {
            router.push(customAction.to);
        }
    }

    function onAction(id: string): void {
        if (id === 'create') {
            openModal();
            return;
        }

        if (transferKey && id === 'transfer:import') {
            openImport(transferKey, () => {
                void fetchData();
            });
            return;
        }

        if (transferKey && id === 'transfer:export') {
            openTransfer(transferKey, 'export', { ...filters.value }, searchQuery.value);
            return;
        }

        if (transferKey && id === 'transfer:template') {
            openTransfer(transferKey, 'template');
            return;
        }

        if (!id.startsWith('custom:')) return;

        const index = Number(id.slice('custom:'.length));
        const action = props.customActions?.[index];
        if (action) handleCustomAction(action);
    }

    function onBulkAction(id: string): void {
        if (id === 'delete') deleteSelected();
    }

    function onRowClick(row: Record<string, unknown>): void {
        navigateToDetail(getItemId(row));
    }

    function onRowAction(id: string, row: Record<string, unknown>): void {
        if (id === 'view') navigateToDetail(getItemId(row));
    }

    function openConfigurations(): void {
        openListViewConfigDrawer('overview');
    }

    function openActiveConfiguration(): void {
        openListViewConfigDrawer(listViewConfig.isReadOnly.value ? 'view' : 'edit');
    }

    function openCreateView(): void {
        openListViewConfigDrawer('create');
    }

    async function saveActiveView(): Promise<void> {
        await listViewConfig.saveChanges();
    }

    function discardViewChanges(): void {
        listViewConfig.discard();
    }

    function persistVisibleColumnWidths(changedId: string, changedWidth: number, persist: boolean): void {
        const headers = [...document.querySelectorAll('thead th')];
        let index = props.selectable ? 1 : 0;

        for (const column of visibleColumns.value) {
            const header = headers[index];
            index += 1;
            const width =
                column.name === changedId
                    ? changedWidth
                    : header instanceof HTMLElement && header.offsetWidth > 0
                      ? header.offsetWidth
                      : null;
            if (width !== null) {
                updateColumnWidth(column.name, width, false);
            }
        }

        updateColumnWidth(changedId, changedWidth, persist);
    }

    function onColumnResize(id: string, width: number): void {
        persistVisibleColumnWidths(id, width, false);
    }

    function onColumnResizeEnd(id: string, width: number): void {
        persistVisibleColumnWidths(id, width, true);
    }

    function onColumnWidthReset(id: string): void {
        updateColumnWidth(id, null, true);
    }

    function onSort(id: string): void {
        if (sortQuery.value === id) setListSort(`-${id}`);
        else if (sortQuery.value === `-${id}`) setListSort(id);
        else setListSort(id);
    }

    function onStat(id: string): void {
        if (id === 'total') {
            resetFilters();
            return;
        }
        applyFilters({ ...filters.value, is_active: id === 'active' ? 1 : 0 });
    }

    async function loadStats(): Promise<void> {
        if (!modelInstance.columns().some((column) => column.name === 'is_active')) {
            stats.value = [];
            return;
        }
        try {
            const baseFilter = { ...(props.staticFilters ?? {}) };
            const [all, active] = await Promise.all([
                modelInstance.index({ page: 1, per_page: 1, filter: baseFilter }),
                modelInstance.index({ page: 1, per_page: 1, filter: { ...baseFilter, is_active: 1 } }),
            ]);
            const total = Number((all.data as { meta?: { total?: number } }).meta?.total ?? 0);
            const activeCount = Number((active.data as { meta?: { total?: number } }).meta?.total ?? 0);
            const inactive = Math.max(0, total - activeCount);
            const share = (count: number) => (total ? Math.round((count / total) * 100) : 0);
            stats.value = [
                {
                    id: 'total',
                    label: entityLabel.value,
                    value: t('LIST_STAT_COUNT', { count: total, entity: entityLabel.value.toLowerCase() }),
                    hint: t('LIST_STAT_TOTAL_HINT'),
                    icon: 'material-symbols:groups-outline-rounded',
                    tone: 'neutral',
                },
                {
                    id: 'active',
                    label: t('GENERAL_ACTIVE'),
                    value: t('LIST_STAT_ACTIVE', { count: activeCount }),
                    hint: t('LIST_STAT_SHARE', { percent: share(activeCount) }),
                    icon: 'material-symbols:check-circle-outline-rounded',
                    tone: 'positive',
                },
                {
                    id: 'inactive',
                    label: t('GENERAL_INACTIVE'),
                    value: t('LIST_STAT_INACTIVE', { count: inactive }),
                    hint: t('LIST_STAT_SHARE', { percent: share(inactive) }),
                    icon: 'material-symbols:cancel-outline-rounded',
                    tone: 'negative',
                },
            ];
        } catch {
            stats.value = [];
        }
    }

    function onRemoveFilter(id: string): void {
        const separator = id.indexOf(':');
        if (separator === -1) return;

        const kind = id.slice(0, separator);
        const rest = id.slice(separator + 1);

        if (kind === 'array') {
            const indexSeparator = rest.lastIndexOf(':');
            if (indexSeparator === -1) return;

            const key = decodeURIComponent(rest.slice(0, indexSeparator));
            const index = Number(rest.slice(indexSeparator + 1));
            const value = filters.value[key];
            if (!Array.isArray(value) || !Number.isInteger(index)) return;

            removeArrayFilter(key, value[index]);
            return;
        }

        if (kind === 'scalar') {
            removeFilter(decodeURIComponent(rest));
        }
    }

    function getFilterLabel(key: string): string {
        const column = modelInstance.columns().find((col) => getColumnFilterKey(col) === key);
        if (column) return t(column.label);
        return t(`GENERAL_${convertToString(key).toUpperCase()}`);
    }

    function formatFilterValue(value: unknown): string {
        if (value && typeof value === 'object' && 'from' in value && 'to' in value) {
            const dateRange = value as DateRange;
            const parts: string[] = [];
            if (dateRange.from) parts.push(dayjs(dateRange.from).format('DD MMM YYYY'));
            if (dateRange.to) parts.push(dayjs(dateRange.to).format('DD MMM YYYY'));
            if (parts.length > 0) return parts.join(' – ');
            return '';
        }

        return convertToString(value);
    }

    function getArrayFilterLabel(key: string, index: number): string {
        if (key.endsWith('_between')) {
            const labelType = index === 0 ? 'FROM' : 'TO';
            return t(`GENERAL_${key.toUpperCase()}_${labelType}`);
        }

        return t(`GENERAL_${convertToString(key).toUpperCase()}`);
    }

    onMounted(() => {
        void loadStats();
    });

    watch(
        () => meta.value.total,
        () => {
            void loadStats();
        },
    );

    function formatArrayFilterValue(item: unknown): string {
        if (typeof item === 'string' && /^\d{4}-\d{2}-\d{2}/.test(item)) {
            return dayjs(item).format('DD MMM YYYY');
        }

        return convertToString(item);
    }
</script>
