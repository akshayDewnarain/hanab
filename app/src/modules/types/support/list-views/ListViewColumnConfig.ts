/**
 * Persistable column preferences for a ListView.
 *
 * Only configurable properties are stored. Labels, components, relations, and
 * capability flags stay on the live {@link import('@/modules/models/support/list-views/TableColumn.ts').default TableColumn} from `Model.columns()`.
 *
 * @property name - Stable column identifier matching `TableColumn.name`.
 * @property visible - Whether the column is shown in the table.
 * @property width - Pixel width after a manual resize. `null` keeps the model default width.
 * @property quickFilter - Whether the column appears in the quick-filter bar.
 */
export interface ListViewColumnConfig {
    name: string;
    visible: boolean;
    width: number | null;
    quickFilter: boolean;
}
