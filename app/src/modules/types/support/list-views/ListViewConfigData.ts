import type { ListViewColumnConfig } from '@/modules/types/support/list-views/ListViewColumnConfig.ts';

/** Current persisted ListView configuration schema version. */
export const LIST_VIEW_CONFIG_VERSION = 1;

/**
 * Persistable ListView working state.
 *
 * Column order follows `columns`. Quick-filter order follows `quickFilterOrder`
 * independently of column order.
 *
 * @property version - Schema version used for migrations.
 * @property columns - Configurable column properties in display order.
 * @property quickFilterOrder - Column names in quick-filter display order.
 * @property filters - Saved default filter values keyed by API filter key.
 * @property sort - Saved sort query (`name` or `-name`). `null` uses the API default.
 * @property perPage - Saved page size.
 * @property search - Optional saved search string.
 */
export interface ListViewConfigData {
    version: number;
    columns: ListViewColumnConfig[];
    quickFilterOrder: string[];
    filters: Record<string, unknown>;
    sort: string | null;
    perPage: number;
    search?: string;
}
