/**
 * Per-user preferred ListView configuration for one entity.
 *
 * A `null` configuration id means the user explicitly selected the system default
 * generated from `Model.columns()`.
 *
 * @property entity - ListView entity key.
 * @property list_view_config_id - Preferred named configuration, or `null` for the system default.
 */
export interface ListViewPreferenceInterface {
    entity: string;
    list_view_config_id: number | null;
}
