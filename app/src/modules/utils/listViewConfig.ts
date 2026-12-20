import TableColumn from '@/modules/models/support/list-views/TableColumn.ts';
import {
    LIST_VIEW_CONFIG_VERSION,
    type ListViewConfigData,
} from '@/modules/types/support/list-views/ListViewConfigData.ts';
import type { ListViewColumnConfig } from '@/modules/types/support/list-views/ListViewColumnConfig.ts';
import type { TableColumnInterface } from '@/modules/types/support/list-views/TableColumnInterface.ts';

const DEFAULT_PER_PAGE = 10;
const ALLOWED_PER_PAGE = [10, 25, 50, 100];
const MIN_COLUMN_WIDTH = 64;
const MAX_COLUMN_WIDTH = 960;

type LegacyColumnLike = {
    name?: unknown;
    visible?: unknown;
    quickFilter?: unknown;
    width?: unknown;
};

function isRecord(value: unknown): value is Record<string, unknown> {
    return Boolean(value) && typeof value === 'object' && !Array.isArray(value);
}

function asBoolean(value: unknown, fallback: boolean): boolean {
    return typeof value === 'boolean' ? value : fallback;
}

function pixelWidth(value: unknown): number | null {
    if (typeof value === 'number' && Number.isFinite(value)) {
        return clampWidth(value);
    }

    if (typeof value === 'string') {
        const match = value.trim().match(/^(\d+(?:\.\d+)?)px$/);
        if (match) {
            return clampWidth(Number(match[1]));
        }
    }

    return null;
}

function clampWidth(value: number): number {
    return Math.min(MAX_COLUMN_WIDTH, Math.max(MIN_COLUMN_WIDTH, Math.round(value)));
}

function cloneColumn(column: TableColumnInterface): TableColumn {
    return new TableColumn({
        name: column.name,
        label: column.label,
        sortable: column.sortable,
        filterable: column.filterable,
        visible: column.visible,
        quickFilter: column.quickFilter,
        component: column.component,
        width: column.width,
        formatter: column.formatter,
        relation: column.relation,
        filterKey: column.filterKey,
    });
}

function defaultQuickFilterOrder(columns: TableColumnInterface[]): string[] {
    return columns.filter((column) => column.quickFilter && column.visible).map((column) => column.name);
}

function uniqueNames(names: unknown[]): string[] {
    const seen = new Set<string>();
    const ordered: string[] = [];

    for (const name of names) {
        if (typeof name !== 'string' || name.length === 0 || seen.has(name)) {
            continue;
        }
        seen.add(name);
        ordered.push(name);
    }

    return ordered;
}

function sanitizeFilters(value: unknown): Record<string, unknown> {
    if (!isRecord(value)) {
        return {};
    }

    const filters: Record<string, unknown> = {};
    for (const [key, filterValue] of Object.entries(value)) {
        if (!key || filterValue === undefined) {
            continue;
        }
        filters[key] = filterValue;
    }
    return filters;
}

function sanitizeSort(value: unknown): string | null {
    if (typeof value !== 'string') {
        return null;
    }

    const sort = value.trim();
    return sort.length > 0 ? sort : null;
}

function sanitizePerPage(value: unknown, fallback = DEFAULT_PER_PAGE): number {
    const perPage = typeof value === 'number' ? value : Number(value);
    return ALLOWED_PER_PAGE.includes(perPage) ? perPage : fallback;
}

function sanitizeSearch(value: unknown): string | undefined {
    if (typeof value !== 'string') {
        return undefined;
    }

    return value;
}

function columnConfigFromUnknown(value: unknown, live?: TableColumnInterface): ListViewColumnConfig | null {
    if (!isRecord(value) || typeof value.name !== 'string' || value.name.length === 0) {
        return null;
    }

    const visible = asBoolean(value.visible, live?.visible ?? true);
    const quickFilter = visible ? asBoolean(value.quickFilter, live?.quickFilter ?? false) : false;

    return {
        name: value.name,
        visible,
        width: pixelWidth(value.width),
        quickFilter,
    };
}

function legacyColumnsFromUnknown(value: unknown): LegacyColumnLike[] {
    if (!Array.isArray(value)) {
        return [];
    }

    return value.filter((entry): entry is LegacyColumnLike => isRecord(entry));
}

/**
 * Build a system configuration from the live model column definitions.
 */
export function createDefaultListViewConfig(
    columns: TableColumnInterface[],
    options: { perPage?: number; sort?: string | null; filters?: Record<string, unknown>; search?: string } = {},
): ListViewConfigData {
    const liveColumns = columns.map((column) => cloneColumn(column));

    return {
        version: LIST_VIEW_CONFIG_VERSION,
        columns: liveColumns.map((column) => ({
            name: column.name,
            visible: column.visible,
            width: null,
            quickFilter: Boolean(column.quickFilter && column.visible),
        })),
        quickFilterOrder: defaultQuickFilterOrder(liveColumns),
        filters: sanitizeFilters(options.filters ?? {}),
        sort: sanitizeSort(options.sort ?? null),
        perPage: sanitizePerPage(options.perPage ?? DEFAULT_PER_PAGE),
        ...(options.search !== undefined ? { search: options.search } : {}),
    };
}

/**
 * Convert a legacy `{entity}_table_configuration` column array into ListViewConfigData.
 */
export function listViewConfigFromLegacyColumns(
    stored: unknown,
    liveColumns: TableColumnInterface[],
    extras: { perPage?: number; filters?: Record<string, unknown> } = {},
): ListViewConfigData {
    const defaults = createDefaultListViewConfig(liveColumns, extras);
    const legacyColumns = legacyColumnsFromUnknown(stored);
    if (legacyColumns.length === 0) {
        return defaults;
    }

    const liveByName = new Map(liveColumns.map((column) => [column.name, column]));
    const seen = new Set<string>();
    const columns: ListViewColumnConfig[] = [];

    for (const storedColumn of legacyColumns) {
        if (typeof storedColumn.name !== 'string' || seen.has(storedColumn.name)) {
            continue;
        }

        const live = liveByName.get(storedColumn.name);
        if (!live) {
            continue;
        }

        seen.add(storedColumn.name);
        const visible = asBoolean(storedColumn.visible, live.visible);
        columns.push({
            name: live.name,
            visible,
            width: pixelWidth(storedColumn.width),
            quickFilter: visible ? asBoolean(storedColumn.quickFilter, Boolean(live.quickFilter)) : false,
        });
    }

    for (const live of liveColumns) {
        if (seen.has(live.name)) {
            continue;
        }
        columns.push({
            name: live.name,
            visible: live.visible,
            width: null,
            quickFilter: Boolean(live.quickFilter && live.visible),
        });
    }

    return sanitizeListViewConfig(
        {
            ...defaults,
            columns,
            quickFilterOrder: columns.filter((column) => column.quickFilter).map((column) => column.name),
        },
        liveColumns,
    );
}

/**
 * Upgrade older configuration payloads to the current schema version.
 */
export function migrateListViewConfig(value: unknown, liveColumns: TableColumnInterface[]): ListViewConfigData {
    if (Array.isArray(value)) {
        return listViewConfigFromLegacyColumns(value, liveColumns);
    }

    if (!isRecord(value)) {
        return createDefaultListViewConfig(liveColumns);
    }

    const version = typeof value.version === 'number' ? value.version : 0;
    if (version > LIST_VIEW_CONFIG_VERSION) {
        return sanitizeListViewConfig(value, liveColumns);
    }

    return sanitizeListViewConfig(value, liveColumns);
}

/**
 * Normalize unknown input into a complete ListViewConfigData object.
 */
export function normalizeListViewConfig(value: unknown, liveColumns: TableColumnInterface[]): ListViewConfigData {
    return migrateListViewConfig(value, liveColumns);
}

/**
 * Validate and sanitize configuration data against live model columns.
 */
export function sanitizeListViewConfig(value: unknown, liveColumns: TableColumnInterface[]): ListViewConfigData {
    const defaults = createDefaultListViewConfig(liveColumns);
    const source = isRecord(value) ? value : {};
    const liveByName = new Map(liveColumns.map((column) => [column.name, column]));
    const seen = new Set<string>();
    const columns: ListViewColumnConfig[] = [];
    const rawColumns = Array.isArray(source.columns) ? source.columns : [];

    for (const rawColumn of rawColumns) {
        const live = isRecord(rawColumn) && typeof rawColumn.name === 'string' ? liveByName.get(rawColumn.name) : undefined;
        const sanitized = columnConfigFromUnknown(rawColumn, live);
        if (!sanitized || !live || seen.has(sanitized.name)) {
            continue;
        }

        seen.add(sanitized.name);
        columns.push(sanitized);
    }

    for (const live of liveColumns) {
        if (seen.has(live.name)) {
            continue;
        }
        columns.push({
            name: live.name,
            visible: live.visible,
            width: null,
            quickFilter: Boolean(live.quickFilter && live.visible),
        });
    }

    const firstColumn = columns[0];
    if (firstColumn && !columns.some((column) => column.visible)) {
        columns[0] = { ...firstColumn, visible: true };
    }

    const visibleNames = new Set(columns.filter((column) => column.visible).map((column) => column.name));
    const configuredQuickFilters = columns.filter((column) => column.quickFilter && visibleNames.has(column.name));
    const configuredQuickFilterNames = new Set(configuredQuickFilters.map((column) => column.name));
    const requestedOrder = uniqueNames(Array.isArray(source.quickFilterOrder) ? source.quickFilterOrder : []);
    const quickFilterOrder = [
        ...requestedOrder.filter((name) => configuredQuickFilterNames.has(name)),
        ...configuredQuickFilters.map((column) => column.name).filter((name) => !requestedOrder.includes(name)),
    ];

    const search = sanitizeSearch(source.search);

    return {
        version: LIST_VIEW_CONFIG_VERSION,
        columns,
        quickFilterOrder,
        filters: sanitizeFilters(source.filters),
        sort: sanitizeSort(source.sort),
        perPage: sanitizePerPage(source.perPage, defaults.perPage),
        ...(search !== undefined ? { search } : {}),
    };
}

/**
 * Resolve persisted column preferences onto live TableColumn instances.
 *
 * Live labels, components, relations, formatters, and capability flags always win.
 */
export function resolveListViewColumns(
    liveColumns: TableColumnInterface[],
    config: ListViewConfigData | null,
): TableColumn[] {
    const liveByName = new Map(liveColumns.map((column) => [column.name, column]));
    const resolvedConfig = config ? sanitizeListViewConfig(config, liveColumns) : createDefaultListViewConfig(liveColumns);
    const resolved: TableColumn[] = [];

    for (const columnConfig of resolvedConfig.columns) {
        const live = liveByName.get(columnConfig.name);
        if (!live) {
            continue;
        }

        const column = cloneColumn(live);
        column.visible = columnConfig.visible;
        column.quickFilter = columnConfig.visible ? columnConfig.quickFilter : false;
        if (columnConfig.width !== null) {
            column.width = `${columnConfig.width}px`;
        }
        resolved.push(column);
    }

    return resolved;
}

/**
 * Resolve quick-filter columns using independent quick-filter order.
 */
export function resolveQuickFilterColumns(
    liveColumns: TableColumnInterface[],
    config: ListViewConfigData | null,
): TableColumn[] {
    const resolved = resolveListViewColumns(liveColumns, config);
    const resolvedConfig = config ? sanitizeListViewConfig(config, liveColumns) : createDefaultListViewConfig(liveColumns);
    const byName = new Map(resolved.map((column) => [column.name, column]));
    const ordered: TableColumn[] = [];

    for (const name of resolvedConfig.quickFilterOrder) {
        const column = byName.get(name);
        if (column?.visible && column.quickFilter) {
            ordered.push(column);
        }
    }

    return ordered;
}

/**
 * Serialize live ListView state into persistable configuration data.
 */
export function serializeListViewConfig(input: {
    columns: TableColumnInterface[];
    quickFilterOrder?: string[];
    filters?: Record<string, unknown>;
    sort?: string | null;
    perPage?: number;
    search?: string;
}): ListViewConfigData {
    const columns = input.columns.map((column) => ({
        name: column.name,
        visible: Boolean(column.visible),
        width: pixelWidth(column.width),
        quickFilter: Boolean(column.visible && column.quickFilter),
    }));

    return sanitizeListViewConfig(
        {
            version: LIST_VIEW_CONFIG_VERSION,
            columns,
            quickFilterOrder:
                input.quickFilterOrder ?? columns.filter((column) => column.quickFilter).map((column) => column.name),
            filters: input.filters ?? {},
            sort: input.sort ?? null,
            perPage: input.perPage ?? DEFAULT_PER_PAGE,
            ...(input.search !== undefined ? { search: input.search } : {}),
        },
        input.columns,
    );
}

/** Deep-copy a sanitized ListView configuration. */
export function cloneListViewConfig(config: ListViewConfigData): ListViewConfigData {
    return {
        version: config.version,
        columns: config.columns.map((column) => ({ ...column })),
        quickFilterOrder: [...config.quickFilterOrder],
        filters: { ...config.filters },
        sort: config.sort,
        perPage: config.perPage,
        ...(config.search !== undefined ? { search: config.search } : {}),
    };
}

/**
 * Compare two configurations after sanitizing them against the same live columns.
 */
export function listViewConfigsEqual(
    left: unknown,
    right: unknown,
    liveColumns: TableColumnInterface[],
): boolean {
    return JSON.stringify(sanitizeListViewConfig(left, liveColumns)) === JSON.stringify(sanitizeListViewConfig(right, liveColumns));
}

/**
 * Read either a legacy column array or a ListViewConfigData payload from storage.
 */
export function parseStoredListViewConfig(value: unknown, liveColumns: TableColumnInterface[]): ListViewConfigData | null {
    if (value == null) {
        return null;
    }

    if (Array.isArray(value)) {
        return value.length > 0 ? listViewConfigFromLegacyColumns(value, liveColumns) : null;
    }

    if (isRecord(value) && Array.isArray(value.columns)) {
        return sanitizeListViewConfig(value, liveColumns);
    }

    return null;
}
