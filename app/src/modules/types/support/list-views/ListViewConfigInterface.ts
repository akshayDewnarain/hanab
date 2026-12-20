import type { ListViewConfigScope } from '@/modules/enums/support/list-views/ListViewConfigScope.ts';
import type { ListViewConfigData } from '@/modules/types/support/list-views/ListViewConfigData.ts';

/**
 * Named ListView configuration record returned by the API.
 *
 * @property id - Persistent identifier. System configurations use `null`.
 * @property entity - ListView entity key, matching `Model.getEntity()`.
 * @property name - Display name.
 * @property description - Optional description.
 * @property scope - Global or personal ownership.
 * @property user_id - Owner of a personal configuration. `null` for global configurations.
 * @property configuration - Persistable column, filter, sort, and page-size state.
 * @property is_default - Whether this is the global default for the entity.
 * @property created_by - User who created the record.
 * @property updated_by - User who last updated the record.
 * @property created_at - Creation timestamp.
 * @property updated_at - Last update timestamp.
 */
export interface ListViewConfigInterface {
    id: number | null;
    entity: string;
    name: string;
    description: string | null;
    scope: ListViewConfigScope;
    user_id: number | null;
    configuration: ListViewConfigData;
    is_default: boolean;
    created_by: number | null;
    updated_by: number | null;
    created_at: string | null;
    updated_at: string | null;
}
