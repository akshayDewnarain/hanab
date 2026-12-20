export function portalRequestTypeKey(type: string | null | undefined): string {
    if (type === 'maintenance') return 'PORTAL_TYPE_MAINTENANCE';
    if (type === 'general') return 'PORTAL_TYPE_GENERAL';
    if (type === 'fault') return 'PORTAL_TYPE_FAULT';
    return 'PORTAL_TYPE_UNKNOWN';
}

export function portalWindowKey(window: string | null | undefined): string {
    if (window === 'morning') return 'PORTAL_WINDOW_MORNING';
    if (window === 'afternoon') return 'PORTAL_WINDOW_AFTERNOON';
    if (window === 'evening') return 'PORTAL_WINDOW_EVENING';
    if (window === 'flexible') return 'PORTAL_WINDOW_FLEXIBLE';
    return 'PORTAL_WINDOW_UNKNOWN';
}

export function portalDateValue(value: string | null | undefined): string {
    if (!value) return '';
    return value.slice(0, 10);
}

export function portalLocalDate(value: string): Date {
    const [year = 1970, month = 1, day = 1] = portalDateValue(value).split('-').map(Number);
    return new Date(year, month - 1, day);
}

export function portalDateTime(value: string, locale: string): string {
    return new Intl.DateTimeFormat(locale, { dateStyle: 'medium', timeStyle: 'short' }).format(new Date(value));
}

export function portalDate(value: string, locale: string): string {
    return new Intl.DateTimeFormat(locale, { dateStyle: 'medium' }).format(portalLocalDate(value));
}

export function portalTodayIso(): string {
    const now = new Date();
    return `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}`;
}

export function portalSiteAddress(site: { street?: string | null; postal_code?: string | null; city?: string | null; country?: string | null } | null | undefined): string {
    if (!site) return '';
    return [site.street, [site.postal_code, site.city].filter(Boolean).join(' '), site.country].filter(Boolean).join(', ');
}

export function portalFirstName(name: string | null | undefined): string {
    return (name ?? '').trim().split(/\s+/)[0] ?? '';
}
