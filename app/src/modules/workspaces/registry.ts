import type { UserRecord } from '@/modules/types/support/models/UserRecord.ts';

export type WorkspaceId = 'smoelenboek' | 'field-service';

export type WorkspaceNavItem = {
    label: string;
    to: string;
    icon: string;
    permissionEntity?: string;
    role?: string;
};

export type WorkspaceDefinition = {
    id: WorkspaceId;
    permission: string;
    icon: string;
    landing: string;
    descriptionKey: string;
    featureKeys: string[];
    items: WorkspaceNavItem[];
};

export const workspaces: WorkspaceDefinition[] = [
    {
        id: 'smoelenboek',
        permission: 'access smoelenboek',
        icon: 'mdi:account-group-outline',
        landing: '/admin/employees',
        descriptionKey: 'MODULE_SMOELENBOEK_DESCRIPTION',
        featureKeys: ['MODULE_FEATURE_EMPLOYEES', 'MODULE_FEATURE_SKILLS', 'MODULE_FEATURE_ORGANOGRAM'],
        items: [
            { label: 'SIDEBAR_ITEM_DASHBOARD', to: '/admin/dashboard', icon: 'material-symbols:monitoring' },
            { label: 'SIDEBAR_ITEM_COLLEAGUES', to: '/admin/employees', icon: 'material-symbols:badge-outline-rounded' },
            { label: 'SIDEBAR_ITEM_ORGANOGRAM', to: '/admin/organogram', icon: 'material-symbols:account-tree-outline-rounded' },
            { label: 'EMPLOYEE_ROLE', to: '/admin/employee-roles', icon: 'material-symbols:workspace-premium-outline-rounded', permissionEntity: 'employee_roles' },
            { label: 'ORGANIZATION_LEVEL', to: '/admin/organization-levels', icon: 'material-symbols:layers-outline-rounded', permissionEntity: 'organization_levels' },
            { label: 'EMPLOYEE_LOCATION', to: '/admin/employee-locations', icon: 'material-symbols:location-on-outline-rounded' },
            { label: 'GENERAL_SKILL', to: '/admin/skills', icon: 'material-symbols:verified-outline-rounded', permissionEntity: 'skills' },
            { label: 'GENERAL_CERTIFICATE', to: '/admin/certificates', icon: 'material-symbols:workspace-premium-outline', permissionEntity: 'certificates' },
            { label: 'SIDEBAR_ITEM_INSIGHTS', to: '/admin/insights', icon: 'material-symbols:query-stats-rounded', role: 'super-admin' },
            { label: 'SIDEBAR_ITEM_MESSAGES', to: '/admin/messages', icon: 'material-symbols:forum-outline-rounded' },
            { label: 'KNOWLEDGE_TITLE', to: '/admin/knowledge', icon: 'material-symbols:menu-book-outline-rounded' },
        ],
    },
    {
        id: 'field-service',
        permission: 'access field service',
        icon: 'material-symbols:assignment-outline-rounded',
        landing: '/admin/field-service/dashboard',
        descriptionKey: 'MODULE_FIELD_SERVICE_DESCRIPTION',
        featureKeys: [
            'MODULE_FEATURE_REQUESTS',
            'MODULE_FEATURE_WORK_ORDERS',
            'MODULE_FEATURE_MAINTENANCE',
            'MODULE_FEATURE_CUSTOMERS',
            'MODULE_FEATURE_VISITS',
        ],
        items: [
            { label: 'SIDEBAR_ITEM_FS_DASHBOARD', to: '/admin/field-service/dashboard', icon: 'material-symbols:space-dashboard-outline-rounded' },
            { label: 'SIDEBAR_ITEM_WORK_ORDERS', to: '/admin/work-orders', icon: 'material-symbols:assignment-outline-rounded', permissionEntity: 'work_orders' },
            { label: 'SIDEBAR_ITEM_SERVICE_REQUESTS', to: '/admin/service-requests', icon: 'material-symbols:report-outline-rounded', permissionEntity: 'service_requests' },
            { label: 'SIDEBAR_ITEM_PLANNED_MAINTENANCES', to: '/admin/planned-maintenances', icon: 'material-symbols:event-available-outline-rounded', permissionEntity: 'planned_maintenances' },
            { label: 'SIDEBAR_ITEM_CUSTOMERS', to: '/admin/customers', icon: 'material-symbols:apartment-rounded', permissionEntity: 'customers' },
            { label: 'SIDEBAR_ITEM_SERVICE_SITES', to: '/admin/service-sites', icon: 'material-symbols:location-on-outline-rounded', permissionEntity: 'service_sites' },
            { label: 'SIDEBAR_ITEM_MESSAGES', to: '/admin/messages', icon: 'material-symbols:forum-outline-rounded' },
        ],
    },
];

const fieldPrefixes = ['/admin/field-service', '/admin/work-orders', '/admin/service-requests', '/admin/planned-maintenances', '/admin/customers', '/admin/service-sites'];
const smoelenboekPrefixes = [
    '/admin/dashboard',
    '/admin/employees',
    '/admin/employee-roles',
    '/admin/employee-skills',
    '/admin/employee-certificates',
    '/admin/organization-levels',
    '/admin/employee-locations',
    '/admin/skills',
    '/admin/certificates',
    '/admin/organogram',
    '/admin/insights',
    '/admin/knowledge',
    '/admin/transfer',
    '/admin/search',
];

export function modulesFor(user: UserRecord | null): WorkspaceId[] {
    const fromApi = user?.modules?.filter((id): id is WorkspaceId => id === 'smoelenboek' || id === 'field-service');
    if (fromApi) return fromApi;
    return [];
}

export function workspaceForPath(path: string): WorkspaceId | null {
    const normalized = path.replace(/\/+$/, '') || '/';
    if (fieldPrefixes.some((prefix) => normalized === prefix || normalized.startsWith(`${prefix}/`))) return 'field-service';
    if (smoelenboekPrefixes.some((prefix) => normalized === prefix || normalized.startsWith(`${prefix}/`))) return 'smoelenboek';
    return null;
}

export function landingPath(user: UserRecord | null): string {
    if (user?.portal_access && user.internal_access === false) return '/portal';
    const modules = modulesFor(user);
    if (modules.length > 1) return '/modules';
    if (modules[0] === 'field-service') return '/admin/field-service/dashboard';
    if (modules[0] === 'smoelenboek') return '/admin/employees';
    if (user?.insights_access) return '/admin/insights';
    return '/access-denied';
}

export function homeRouteName(user: UserRecord | null): string {
    const path = landingPath(user);
    if (path === '/portal') return 'portal-home';
    if (path === '/modules') return 'modules';
    if (path === '/admin/field-service/dashboard') return 'admin-field-service-dashboard';
    if (path === '/admin/work-orders') return 'admin-work-orders-overview';
    if (path === '/admin/insights') return 'admin-insights';
    if (path === '/access-denied') return 'access-denied';
    return 'admin-employees-overview';
}
