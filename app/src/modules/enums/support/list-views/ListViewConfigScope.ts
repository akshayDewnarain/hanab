/**
 * Ownership of a named ListView configuration.
 *
 * Used by {@link import('@/modules/types/support/list-views/ListViewConfigInterface.ts').ListViewConfigInterface ListViewConfigInterface}.
 *
 * Enum members:
 * - GLOBAL — administrator-managed configuration available to employees who can open the entity list.
 * - PERSONAL — configuration owned by a single user.
 */
export enum ListViewConfigScope {
    GLOBAL = 'global',
    PERSONAL = 'personal',
}
