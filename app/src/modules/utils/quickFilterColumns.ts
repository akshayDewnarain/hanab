import TableColumn from '@/modules/models/support/list-views/TableColumn';
import {
    parseStoredListViewConfig,
    resolveQuickFilterColumns,
} from '@/modules/utils/listViewConfig';

type ModelWithColumns = {
    getEntity(): string;
    columns(): TableColumn[];
};

/**
 * Load quick-filter columns from the saved ListView configuration.
 *
 * Stored payloads may be a legacy TableColumn array or ListViewConfigData.
 * Live model metadata is always reattached during resolution.
 */
export function loadQuickFilterColumns(modelInstance: ModelWithColumns): TableColumn[] {
    const liveColumns = modelInstance.columns();
    const storageKey = `${modelInstance.getEntity()}_table_configuration`;
    const storedConfig = localStorage.getItem(storageKey);

    if (!storedConfig) {
        return resolveQuickFilterColumns(liveColumns, null);
    }

    try {
        const parsed: unknown = JSON.parse(storedConfig);
        return resolveQuickFilterColumns(liveColumns, parseStoredListViewConfig(parsed, liveColumns));
    } catch (e) {
        console.warn(`Failed to parse table configuration from localStorage for key "${storageKey}"`, e);
        return resolveQuickFilterColumns(liveColumns, null);
    }
}
