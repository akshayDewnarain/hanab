import { ListViewConfigScope } from '@/modules/enums/support/list-views/ListViewConfigScope.ts';
import type { ListViewConfigInterface } from '@/modules/types/support/list-views/ListViewConfigInterface.ts';

export type ListViewConfigKind = 'global' | 'personal' | 'system';

export const LIST_VIEW_SCOPE_ICON: Record<ListViewConfigKind, string> = {
    global: 'material-symbols:public',
    personal: 'material-symbols:person-outline-rounded',
    system: 'material-symbols:layers-outline-rounded',
};

export function listViewConfigKind(
    config: Pick<ListViewConfigInterface, 'id' | 'scope'> | null | undefined,
): ListViewConfigKind {
    if (!config || config.id == null) return 'system';
    return config.scope === ListViewConfigScope.GLOBAL ? 'global' : 'personal';
}

export function listViewScopeIconClass(kind: ListViewConfigKind): string {
    if (kind === 'global') return 'bg-list-view-global-bg text-list-view-global-fg';
    if (kind === 'personal') return 'bg-list-view-personal-bg text-list-view-personal-fg';
    return 'bg-list-view-system-bg text-list-view-system-fg';
}

export function listViewScopeBadgeClass(kind: ListViewConfigKind): string {
    return `inline-flex items-center gap-1 rounded-full px-1.5 py-0.5 text-[10px] font-semibold ${listViewScopeIconClass(kind)}`;
}
