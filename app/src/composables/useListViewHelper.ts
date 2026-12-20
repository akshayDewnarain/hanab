import type { Component } from 'vue';
import { computed, markRaw, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import { AxiosError, type AxiosResponse } from 'axios';
import { useRoute, useRouter } from 'vue-router';
import { kebabCase, snakeCase } from 'lodash-es';


import { TableColumnComponentEnum } from '@/modules/enums/support/list-views/TableColumnComponentEnum.ts';
import type { Meta } from '@/modules/types/support/responses/Meta.ts';
import type { QueryParameters } from '@/modules/types/support/responses/QueryParameters.ts';
import { useLocalStorage } from '@/composables/useLocalStorage';
import { useDebounce } from '@/composables/useDebounce.ts';
import { useComponentState } from '@/composables/components/useComponentState';
import { useModalService } from '@/composables/useModalService';
import { useToastService } from '@/composables/useToastService';
import { ModalActionTarget } from '@/modules/enums/support/modals/ModalActionTarget.ts';
import { ModalActionType } from '@/modules/enums/support/modals/ModalActionType.ts';
import { ModalResultType } from '@/modules/enums/support/modals/ModalResultType.ts';
import { ModalType } from '@/modules/enums/support/modals/ModalType.ts';
import { ModalVariant } from '@/modules/enums/support/modals/ModalVariant.ts';
import type { ModalProps } from '@/modules/types/support/modals/ModalProps.ts';
import type { ModalResult } from '@/modules/types/support/modals/ModalResult.ts';
import type { EntityModalDataResult } from '@/modules/types/support/inputs/EntityModalDataResult.ts';
import { convertToString } from '@/composables/useGlobalHelpers';
import { normalizeFiltersForColumns } from '@/modules/utils/tableColumnFilters';
import { createDefaultListViewConfig, serializeListViewConfig } from '@/modules/utils/listViewConfig';
import type { ListViewConfigData } from '@/modules/types/support/list-views/ListViewConfigData.ts';

import DateComponent from '@/components/table-fields/DateComponent.vue';
import CurrencyComponent from '@/components/table-fields/CurrencyComponent.vue';
import BooleanComponent from '@/components/table-fields/BooleanComponent.vue';
import BadgeComponent from '@/components/table-fields/BadgeComponent.vue';
import ImageComponent from '@/components/table-fields/ImageComponent.vue';
import EnumComponent from '@/components/table-fields/EnumComponent.vue';
import ListViewConfigDrawer from '@/components/list-views/ListViewConfigDrawer.vue';
import { useListViewConfig } from '@/composables/useListViewConfig';
import EntityModal from '@/components/modals/content-modals/EntityModal.vue';
import ConfirmationModal from '@/components/modals/content-modals/ConfirmationModal.vue';
import TimeComponent from '@/components/table-fields/TimeComponent.vue';
import WeekdayComponent from '@/components/table-fields/WeekdayComponent.vue';
import SkillLabelCellComponent from '@/components/table-fields/SkillLabelCellComponent.vue';
import type TableColumn from '@/modules/models/support/list-views/TableColumn.ts';
import type { TableColumnInterface } from '@/modules/types/support/list-views/TableColumnInterface.ts';
import type { UseListViewHelperProps } from '@/modules/types/support/list-views/UseListViewHelperProps.ts';

export function useListViewHelper(props: UseListViewHelperProps) {
    const { isLoading, setLoading, setContent } = useComponentState();
    const { getLocalStorageItem, setLocalStorageItem } = useLocalStorage();
    const { t } = useI18n();
    const router = useRouter();
    const route = useRoute();
    const _modalService = useModalService();
    const _toastService = useToastService();

    const modelInstance = new props.model();
    const listViewConfig = useListViewConfig(modelInstance.getEntity(), props.model);

    const localSelectedIds = ref<number[]>([]);
    const localSelectedIdsSet = computed(() => new Set(localSelectedIds.value));
    const anySelected = computed(() => props.selectable && localSelectedIds.value.length > 0);
    const selectedCount = computed(() => localSelectedIds.value.length);
    const quickFilterKey = ref(0);
    const filters = ref<Record<string, unknown>>({});
    const searchQuery = ref<string>('');
    const sortQuery = ref<string>('');
    const columns = ref<TableColumn[]>([]);
    const items = ref<unknown[]>([]);
    const allSelected = ref<boolean>(false);
    const storedConfig = computed(() => listViewConfig.working.value);
    const meta = ref<Meta>({
        current_page: 1,
        per_page: 10,
        total: 1,
    });

    // Selection bar refs
    const barInnerRef = ref<HTMLElement | null>(null);
    const barHeight = ref(0);
    let ro: ResizeObserver | null = null;

    // Computed properties
    const liveColumns = computed(() => (columns.value.length > 0 ? columns.value : modelInstance.columns()));

    const resolvedColumns = computed(() => listViewConfig.resolvedColumns.value);
    const quickFilterColumns = computed(() => listViewConfig.quickFilterColumns.value);

    const visibleColumns = computed(() => resolvedColumns.value.filter((column: TableColumnInterface) => column.visible));

    const filterCount = computed(() => {
        if (!filters.value || typeof filters.value !== 'object') return 0;

        return Object.values(filters.value).reduce((count: number, value: unknown) => {
            if (Array.isArray(value)) {
                return count + (value.length > 0 ? 1 : 0);
            }
            return count + (value !== null && value !== undefined && value !== '' ? 1 : 0);
        }, 0);
    });

    const barWrapperStyle = computed(() => ({
        height: `${anySelected.value ? barHeight.value : 0}px`,
        transition: `height ${anySelected.value ? 300 : 200}ms ${anySelected.value ? 'ease-out' : 'ease-in'}`,
    }));

    const handleInputChange = useDebounce(() => {
        meta.value.current_page = 1;
        fetchData();
    }, 500);

    function updateBarHeight() {
        barHeight.value = barInnerRef.value ? barInnerRef.value.offsetHeight : 0;
    }

    function cleanFilters(filters: Record<string, unknown>): Record<string, unknown> {
        const cleaned: Record<string, unknown> = {};

        for (const [key, value] of Object.entries(filters)) {
            if (value === null || value === undefined || value === '') {
                continue;
            }

            // Convert DateRange objects to arrays for API
            // Date range filters expect [from, to] format, with null for missing dates
            if (value && typeof value === 'object' && 'from' in value && 'to' in value) {
                const dateRange = value as { from: string | null; to: string | null };
                // Only add if at least one date is set
                if (dateRange.from || dateRange.to) {
                    cleaned[key] = [dateRange.from || null, dateRange.to || null];
                }
            } else if (Array.isArray(value)) {
                // Filter out null, undefined, and empty string values
                const filteredArray = value.filter(
                    (item: unknown) => item !== null && item !== undefined && item !== '',
                );
                // Only add the array if it has at least one valid value
                if (filteredArray.length > 0) {
                    cleaned[key] = filteredArray;
                }
            } else {
                cleaned[key] = value;
            }
        }

        return cleaned;
    }

    function safeGet(obj: unknown, path: string) {
        return path.split('.').reduce((o: unknown, k: string) => {
            if (o && typeof o === 'object') {
                return (o as Record<string, unknown>)[k];
            }
            return undefined;
        }, obj);
    }

    function getItemId(item: unknown): number {
        return (item as Record<string, unknown>).id as number;
    }

    function getColumnValue(item: unknown, col: TableColumnInterface) {
        if (col.relation) {
            const rel = safeGet(item, col.relation.path);
            if (!rel) return col.relation.emptyLabel ?? '—';

            if (col.relation.accessor) return col.relation.accessor(rel, item);

            if (col.relation.type === 'belongsTo') {
                return (
                    (rel as Record<string, unknown>)[col.relation.displayKey ?? 'id'] ?? col.relation.emptyLabel ?? '—'
                );
            }

            if (Array.isArray(rel)) {
                return rel
                    .map((r: unknown) => (r as Record<string, unknown>)[col.relation?.displayKey ?? 'id'])
                    .join(col.relation.multipleSeparator ?? ', ');
            }
            return col.relation.emptyLabel ?? '—';
        }

        if (col.name.includes('.')) {
            return safeGet(item, col.name);
        }

        return (item as Record<string, unknown>)[col.name];
    }

    function getComponentType(type: TableColumnComponentEnum): Component | null {
        switch (type) {
            case TableColumnComponentEnum.DATE:
                return DateComponent;
            case TableColumnComponentEnum.CURRENCY:
                return CurrencyComponent;
            case TableColumnComponentEnum.BOOLEAN:
                return BooleanComponent;
            case TableColumnComponentEnum.BADGE:
                return BadgeComponent;
            case TableColumnComponentEnum.ENUM:
                return EnumComponent;
            case TableColumnComponentEnum.IMAGE:
                return ImageComponent;
            case TableColumnComponentEnum.TIME:
                return TimeComponent;
            case TableColumnComponentEnum.WEEKDAY:
                return WeekdayComponent;
            case TableColumnComponentEnum.SKILL_LABEL:
                return SkillLabelCellComponent;
            default:
                return null;
        }
    }

    function buildIndexParams(filterOverrides?: Record<string, unknown>): QueryParameters {
        const mergedFilter = {
            ...cleanFilters(
                normalizeFiltersForColumns(filterOverrides ?? filters.value, modelInstance.columns()),
            ),
            ...(props.staticFilters ?? {}),
        };

        const params: QueryParameters = {
            page: meta.value.current_page,
            per_page: meta.value.per_page,
            search: searchQuery.value,
            filter: mergedFilter,
            include: props.includes ?? [],
        };
        if (sortQuery.value) {
            params.sort = sortQuery.value;
        }
        return params;
    }

    async function fetchData(): Promise<void> {
        setLoading(true);

        columns.value = modelInstance.columns();

        const params = buildIndexParams();

        try {
            const response: AxiosResponse<unknown> = await modelInstance.index(params);
            const responseData = response.data as { data: unknown[]; meta: Meta };
            items.value = responseData.data;
            meta.value = responseData.meta;

            if (props.useURLQueries) {
                updateURL(params);
            }

            saveFilters(filters.value);
        } catch {
            _toastService.error('GENERAL_FETCH_ERROR');
        } finally {
            setContent();
        }
    }

    function applyFilters(appliedFilters: Record<string, unknown>): void {
        meta.value.current_page = 1;
        setLoading(true);

        columns.value = modelInstance.columns();

        const cleanedFilters = cleanFilters(
            normalizeFiltersForColumns(appliedFilters, columns.value),
        );
        filters.value = cleanedFilters;

        const params = buildIndexParams(cleanedFilters);

        modelInstance
            .index(params)
            .then((response: AxiosResponse<unknown>) => {
                const responseData = response.data as { data: unknown[]; meta: Meta };
                items.value = responseData.data;
                meta.value = responseData.meta;

                if (props.useURLQueries) {
                    updateURL(params);
                }
                saveFilters(filters.value);
            })
            .catch((error: AxiosError) => {
                console.log('Error fetching data', { error });
            })
            .finally(() => {
                setContent();
            });
    }

    function updateURL(params: QueryParameters): void {
        const queryParams: Record<string, string | string[]> = {
            page: String(params.page),
            per_page: String(params.per_page),
            search: params.search || '',
        };

        if (params.sort) {
            queryParams.sort = String(params.sort);
        }

        if (params.filter) {
            const filter = params.filter as Record<string, unknown>;
            Object.keys(filter).forEach((key) => {
                const value = filter[key];

                // DateRange objects should already be converted to arrays by cleanFilters
                // But handle them here just in case (fallback)
                if (value && typeof value === 'object' && 'from' in value && 'to' in value) {
                    const dateRange = value as { from: string | null; to: string | null };
                    if (dateRange.from || dateRange.to) {
                        const rangeArray = [dateRange.from || null, dateRange.to || null];
                        rangeArray.forEach((dateValue: string | null, index: number) => {
                            if (dateValue) {
                                queryParams[`filter[${key}][${index}]`] = dateValue;
                            }
                        });
                    }
                } else if (Array.isArray(value)) {
                    value.forEach((item: unknown, index: number) => {
                        queryParams[`filter[${key}][${index}]`] = String(item);
                    });
                } else {
                    queryParams[`filter[${key}]`] = String(value);
                }
            });
        }

        router.push({ query: queryParams });
    }

    function loadRouteParams(): void {
        const query = route.query;

        if (query.page && typeof query.page === 'string') {
            meta.value.current_page = parseInt(query.page);
        }

        if (query.per_page && typeof query.per_page === 'string') {
            meta.value.per_page = parseInt(query.per_page);
        }

        if (query.search && typeof query.search === 'string') {
            searchQuery.value = query.search;
        }

        if (typeof query.sort === 'string') {
            sortQuery.value = query.sort;
        }

        const routeFilters: Record<string, unknown> = {};
        Object.keys(query).forEach((key) => {
            if (key.startsWith('filter[') && key.endsWith(']')) {
                const filterKey = key.slice(7, -1); // Remove 'filter[' and ']'
                const value = query[key];

                if (filterKey.includes('[') && filterKey.endsWith(']')) {
                    const openBracket = filterKey.indexOf('[');
                    if (openBracket <= 0) {
                        routeFilters[filterKey] = value;
                    } else {
                        const filterName = filterKey.slice(0, openBracket);
                        const indexStr = filterKey.slice(openBracket + 1, -1);
                        const index = parseInt(indexStr, 10);
                        if (filterName.length === 0 || Number.isNaN(index)) {
                            routeFilters[filterKey] = value;
                        } else {
                            if (!routeFilters[filterName]) {
                                routeFilters[filterName] = [];
                            }
                            const bucket = routeFilters[filterName];
                            if (Array.isArray(bucket)) {
                                (bucket as unknown[])[index] = value;
                            }
                        }
                    }
                } else {
                    routeFilters[filterKey] = value;
                }
            }
        });

        // Convert date range arrays back to DateRange objects
        // Check if any filter key ends with '_between' (date range filters)
        const columns = modelInstance.columns();
        const dateRangeColumns = columns.filter(
            (col) => col.component?.type === TableColumnComponentEnum.DATE && col.filterKey,
        );

        Object.keys(routeFilters).forEach((key) => {
            const column = dateRangeColumns.find((col) => col.filterKey === key);
            if (column && Array.isArray(routeFilters[key])) {
                const dateArray = routeFilters[key] as (string | undefined)[];
                const dateRange: { from: string | null; to: string | null } = {
                    from: (dateArray[0] && String(dateArray[0])) || null,
                    to: (dateArray[1] && String(dateArray[1])) || null,
                };
                // Only convert if at least one date is set
                if (dateRange.from || dateRange.to) {
                    routeFilters[key] = dateRange;
                } else {
                    delete routeFilters[key];
                }
            }
        });

        // Clean filters to remove arrays with only null/empty values
        const cleanedRouteFilters = cleanFilters(
            normalizeFiltersForColumns(routeFilters, columns),
        );

        if (Object.keys(cleanedRouteFilters).length > 0) {
            filters.value = { ...filters.value, ...cleanedRouteFilters };
        }
    }

    function loadFilters(): void {
        const filtersFromStorage = getLocalStorageItem(`${modelInstance.getEntity()}_filters`);
        if (filtersFromStorage) {
            // Clean filters to remove arrays with only null/empty values
            filters.value = cleanFilters(
                normalizeFiltersForColumns(filtersFromStorage, modelInstance.columns()),
            );
        } else {
            filters.value = {} as Record<string, unknown>;
        }
    }

    function saveFilters(filters: Record<string, unknown>): void {
        setLocalStorageItem(`${modelInstance.getEntity()}_filters`, filters);
    }

    function setListSort(value: string): void {
        sortQuery.value = value;
        meta.value.current_page = 1;
        void fetchData();
    }

    function resetFilters(): void {
        filters.value = {} as Record<string, unknown>;
        applyFilters(filters.value);
    }

    const removeFilter = (key: string) => {
        delete filters.value[key];
        applyFilters(filters.value);
    };

    const removeArrayFilter = (key: string, valueToRemove: unknown) => {
        const arr = filters.value[key];
        if (!Array.isArray(arr)) return;

        filters.value[key] = arr.filter((val: unknown) => val !== valueToRemove);

        if (Array.isArray(filters.value[key]) && filters.value[key].length === 0) {
            delete filters.value[key];
        }

        applyFilters(filters.value);
    };

    function refreshStoredConfig() {
        listViewConfig.replaceWorking(listViewConfig.working.value);
    }

    function workingConfig(): ListViewConfigData {
        return listViewConfig.working.value;
    }

    function updateColumnWidth(name: string, width: number | null, _persist = true): void {
        if (!listViewConfig.canResize.value) return;
        listViewConfig.updateColumnWidth(name, width);
    }

    function applyWorkingQuery(options: { preserveUrl?: boolean } = {}): void {
        const config = listViewConfig.working.value;
        const query = route.query;
        const urlHasFilters = Object.keys(query).some((key) => key.startsWith('filter['));
        if (!options.preserveUrl || !urlHasFilters) {
            filters.value = { ...config.filters };
        }
        if (!options.preserveUrl || typeof query.sort !== 'string') {
            sortQuery.value = config.sort ?? '';
        }
        if (!options.preserveUrl || typeof query.per_page !== 'string') {
            meta.value.per_page = config.perPage;
        }
        if (!options.preserveUrl || typeof query.search !== 'string') {
            if (config.search !== undefined) searchQuery.value = config.search;
        }
        meta.value.current_page = 1;
    }

    async function selectListViewConfig(id: number | null): Promise<void> {
        if (listViewConfig.isDirty.value && !window.confirm(t('LIST_VIEW_DISCARD_CONFIRM'))) {
            return;
        }
        await listViewConfig.select(id, { force: true });
        applyWorkingQuery();
        localSelectedIds.value = [];
        quickFilterKey.value++;
        await fetchData();
    }

    function saveTableConfig(config: TableColumn[]): void {
        const serialized = serializeListViewConfig({
            columns: config,
            quickFilterOrder: config.filter((column) => column.visible && column.quickFilter).map((column) => column.name),
            filters: storedConfig.value?.filters ?? filters.value,
            sort: storedConfig.value?.sort ?? (sortQuery.value || null),
            perPage: meta.value.per_page,
            search: storedConfig.value?.search,
        });
        listViewConfig.replaceWorking(serialized);
        _toastService.success('TABLE_CONFIGURATION_SAVED');
    }

    function resetTableConfig(): void {
        listViewConfig.resetToSystem();
        _toastService.success('TABLE_CONFIGURATION_RESET');
    }

    function openListViewConfigDrawer(start: 'overview' | 'create' | 'edit' | 'duplicate' | 'view' = 'overview'): void {
        _modalService.open({
            title:
                start === 'overview'
                    ? 'LIST_VIEW_MANAGE_TITLE'
                    : start === 'create'
                      ? 'LIST_VIEW_CREATE_TITLE'
                      : start === 'duplicate'
                        ? 'LIST_VIEW_DUPLICATE_TITLE'
                        : start === 'view'
                          ? 'LIST_VIEW_VIEW_TITLE'
                          : 'LIST_VIEW_EDIT_TITLE',
            headerIcon: 'material-symbols:tune',
            type: ModalType.SLIDE_IN_RIGHT,
            component: ListViewConfigDrawer,
            props: {
                entity: props.entity,
                model: markRaw(props.model),
                start,
                record: listViewConfig.saved.value ?? listViewConfig.systemRecord(),
                config: markRaw(listViewConfig),
                runtime: {
                    filters: filters.value,
                    sort: sortQuery.value || null,
                    perPage: meta.value.per_page,
                    search: searchQuery.value,
                },
            },
            actions: [],
            onDismiss: () => {
                applyWorkingQuery();
                quickFilterKey.value++;
                void fetchData();
            },
        });
    }

    function openTableConfiguration(): void {
        openListViewConfigDrawer(listViewConfig.isSystem.value ? 'overview' : 'edit');
    }

    // Pagination
    function handlePageChange(page: number): void {
        meta.value.current_page = page;
        fetchData();
    }

    function handlePerPageChange(perPage: number): void {
        meta.value.per_page = perPage;
        setLocalStorageItem(`${props.entity}_perPage`, perPage);
        fetchData();
    }

    function toggleSelectAll(e: Event) {
        const checked = (e.target as HTMLInputElement).checked;
        localSelectedIds.value = checked ? items.value.map((i) => (i as Record<string, unknown>).id as number) : [];
    }

    function toggleOne(id: number, e: Event) {
        const checked = (e.target as HTMLInputElement).checked;
        const set = new Set(localSelectedIds.value);
        if (checked) set.add(id);
        else set.delete(id);
        localSelectedIds.value = Array.from(set);
    }

    function clearSelection() {
        localSelectedIds.value = [];
    }

    function deleteSelected(): void {
        if (localSelectedIds.value.length === 0) {
            return;
        }

        const idsToDelete = [...localSelectedIds.value];

        _modalService.open({
            title: 'GENERAL_WARNING_MESSAGE',
            type: ModalType.SLIDE_IN_TOP_CENTER,
            component: ConfirmationModal,
            props: {
                message: 'GENERAL_WARNING_BULK_DELETE_MESSAGE',
                variant: ModalVariant.WARNING,
            },
            actions: [
                {
                    type: ModalResultType.DISMISS,
                    name: 'GENERAL_CANCEL',
                    variant: ModalActionType.DISMISS,
                    target: ModalActionTarget.CANCEL,
                },
                {
                    type: ModalResultType.ACCEPT,
                    name: 'GENERAL_ACCEPT',
                    variant: ModalActionType.DANGER,
                    target: ModalActionTarget.DELETE,
                },
            ],
            onAccept: async () => {
                try {
                    await Promise.all(idsToDelete.map((id) => modelInstance.destroy(id)));
                    clearSelection();
                    await fetchData();
                } catch (error) {
                    const status = (error as AxiosError).response?.status;
                    const entity = modelInstance.getEntity();
                    if (status === 409 && entity === 'customers') {
                        _toastService.error('CUSTOMER_IN_USE');
                    } else if (status === 409 && entity === 'service-sites') {
                        _toastService.error('SERVICE_SITE_IN_USE');
                    } else if (status === 422 && entity === 'service-requests') {
                        _toastService.error('SERVICE_REQUEST_DELETE_BLOCKED');
                    } else if (status === 422 && entity === 'planned-maintenances') {
                        _toastService.error('PLANNED_MAINTENANCE_DELETE_BLOCKED');
                    } else if (status === 403) {
                        _toastService.error('ACTION_NOT_ALLOWED');
                    } else {
                        _toastService.error('GENERAL_FETCH_ERROR');
                    }
                }
            },
        });
    }

    function navigateToDetail(id: number): void {
        const name = props.detailRouteName ?? `admin-${kebabCase(props.entity)}-detail`;
        router.push({
            name,
            params: { id },
        });
    }

    const openModal = () => {
        const drawer = modelInstance.createDrawer();
        const keepFailedCreateOpen = props.entity === 'work-orders' || props.entity === 'service-requests' || props.entity === 'planned-maintenances';
        const saveFailedKey = props.entity === 'service-requests'
            ? 'SERVICE_REQUEST_SAVE_FAILED'
            : props.entity === 'planned-maintenances'
                ? 'PLANNED_MAINTENANCE_SAVE_FAILED'
                : 'WORK_ORDER_SAVE_FAILED';
        let created: AxiosResponse<unknown> | null = null;
        _modalService.open({
            title: snakeCase(modelInstance.getEntitySingular()).toUpperCase() + '_MODAL_CREATE',
            subtitle: drawer.subtitle,
            headerIcon: drawer.icon,
            type: ModalType.SLIDE_IN_RIGHT,
            component: EntityModal,
            props: {
                entity: props.entity,
                model: props.model,
            },
            actions: [
                {
                    type: ModalResultType.DISMISS,
                    name: 'GENERAL_CANCEL',
                    variant: ModalActionType.DISMISS,
                    target: ModalActionTarget.CANCEL,
                },
                {
                    type: ModalResultType.ACCEPT,
                    name: 'GENERAL_SAVE',
                    variant: ModalActionType.PRIMARY,
                    target: ModalActionTarget.SAVE,
                },
            ],
            onBeforeClose: keepFailedCreateOpen
                ? async (data, component) => {
                      const payload = data as EntityModalDataResult;
                      try {
                          created = await new payload.model().create(payload.record);
                          return true;
                      } catch (error) {
                          const applied = component.applyServerErrors?.(error) ?? false;
                          if (!applied) {
                              const status = (error as AxiosError).response?.status;
                              _toastService.error(status === 403 ? 'ACTION_NOT_ALLOWED' : saveFailedKey);
                          }
                          return false;
                      }
                  }
                : undefined,
            async onAccept(result: ModalResult | null) {
                if (!result) {
                    return;
                }

                if (result.target === ModalActionTarget.SAVE) {
                    const data = result.data as EntityModalDataResult;
                    const modelInstance = new data.model();

                    if (data.record.id) {
                        //todo: handle update
                    } else if (keepFailedCreateOpen) {
                        if (!created) return;
                        const saved = created;
                        created = null;
                        await fetchData();
                        if (props.entity === 'service-requests') _toastService.success('SERVICE_REQUEST_CREATED');
                        if (props.entity === 'planned-maintenances') _toastService.success('PLANNED_MAINTENANCE_CREATED');
                        await modelInstance.afterCreate(saved);
                    } else {
                        const createdRecord = await modelInstance.create(data.record);
                        await fetchData();
                        await modelInstance.afterCreate(createdRecord);
                    }
                }
            },
        });
    };

    function onQuickFiltersMounted(value: boolean): void {
        if (!value) return;
        const urlHasFilters = Object.keys(route.query).some((key) => key.startsWith('filter['));
        if (props.useURLQueries && urlHasFilters) return;
        if (!listViewConfig.isSystem.value) return;
        loadFilters();
    }

    // Lifecycle
    onMounted(async () => {
        window.addEventListener('resize', updateBarHeight);

        const urlView = typeof route.query.view === 'string' ? route.query.view : null;
        await listViewConfig.load(urlView);
        applyWorkingQuery({ preserveUrl: props.useURLQueries });

        if (props.useURLQueries) {
            loadRouteParams();
        }

        await fetchData();
    });

    onBeforeUnmount(() => {
        window.removeEventListener('resize', updateBarHeight);
        if (ro) ro.disconnect();
    });

    watch(
        () => anySelected.value,
        async (v) => {
            await nextTick();
            updateBarHeight();
            if (ro) {
                ro.disconnect();
                ro = null;
            }
            if (v && barInnerRef.value && 'ResizeObserver' in window) {
                ro = new ResizeObserver(updateBarHeight);
                ro.observe(barInnerRef.value);
            }
        },
        { immediate: true },
    );

    listViewConfig.replaceWorking(createDefaultListViewConfig(modelInstance.columns()));

    return {
        // State
        isLoading,
        localSelectedIds,
        localSelectedIdsSet,
        anySelected,
        selectedCount,
        quickFilterKey,
        filters,
        searchQuery,
        sortQuery,
        columns,
        items,
        allSelected,
        storedConfig,
        resolvedColumns,
        quickFilterColumns,
        listViewConfig,
        meta,
        barInnerRef,
        barHeight,
        visibleColumns,
        filterCount,
        barWrapperStyle,
        modelInstance,

        // Methods
        handleInputChange,
        fetchData,
        applyFilters,
        loadRouteParams,
        loadFilters,
        saveFilters,
        setListSort,
        resetFilters,
        removeFilter,
        removeArrayFilter,
        refreshStoredConfig,
        saveTableConfig,
        updateColumnWidth,
        resetTableConfig,
        openTableConfiguration,
        openListViewConfigDrawer,
        selectListViewConfig,
        handlePageChange,
        handlePerPageChange,
        toggleSelectAll,
        toggleOne,
        clearSelection,
        deleteSelected,
        navigateToDetail,
        openModal,
        onQuickFiltersMounted,
        getComponentType,
        getItemId,
        getColumnValue,
        convertToString,
    };
}
