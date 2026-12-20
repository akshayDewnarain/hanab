export type RecentDestination = {
    path: string;
    labelKey: string;
    at: number;
};

const limit = 5;

function storageKey(userId: number): string {
    return `hanab-recent-routes:${userId}`;
}

export function readRecentDestinations(userId: number | undefined): RecentDestination[] {
    if (!userId) return [];
    try {
        const parsed = JSON.parse(localStorage.getItem(storageKey(userId)) || '[]') as RecentDestination[];
        return Array.isArray(parsed) ? parsed.filter((item) => typeof item.path === 'string' && typeof item.labelKey === 'string') : [];
    } catch {
        return [];
    }
}

export function rememberDestination(userId: number | undefined, entry: RecentDestination): void {
    if (!userId || entry.path === '/modules' || entry.path === '/access-denied') return;
    const next = [entry, ...readRecentDestinations(userId).filter((item) => item.path !== entry.path)].slice(0, limit);
    try {
        localStorage.setItem(storageKey(userId), JSON.stringify(next));
    } catch {
        // Recent destinations are optional.
    }
}

const labels: Record<string, string> = {
    '/admin/employees': 'PAGE_TITLE_EMPLOYEES',
    '/admin/dashboard': 'PAGE_TITLE_DASHBOARD',
    '/admin/organogram': 'ORGANOGRAM_TITLE',
    '/admin/insights': 'PAGE_TITLE_INSIGHTS',
    '/admin/field-service/dashboard': 'PAGE_TITLE_FS_DASHBOARD',
    '/admin/work-orders': 'PAGE_TITLE_WORK_ORDERS',
    '/admin/service-requests': 'PAGE_TITLE_SERVICE_REQUESTS',
    '/admin/planned-maintenances': 'PAGE_TITLE_PLANNED_MAINTENANCES',
    '/admin/customers': 'PAGE_TITLE_CUSTOMERS',
    '/admin/service-sites': 'PAGE_TITLE_SERVICE_SITES',
    '/admin/messages': 'MESSAGES_TITLE',
};

export function labelKeyForPath(path: string): string | null {
    const normalized = path.replace(/\/+$/, '') || '/';
    const match = Object.keys(labels)
        .sort((left, right) => right.length - left.length)
        .find((prefix) => normalized === prefix || normalized.startsWith(`${prefix}/`));
    return match ? labels[match] : null;
}
