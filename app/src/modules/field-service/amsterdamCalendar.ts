export const CALENDAR_TIMEZONE = 'Europe/Amsterdam';

export type CalendarViewMode = 'day' | 'week' | 'month';

export type CalendarGridDay = {
    date: string;
    dayNumber: number;
    inMonth: boolean;
};

export function amsterdamToday(now: Date = new Date()): string {
    return new Intl.DateTimeFormat('en-CA', {
        timeZone: CALENDAR_TIMEZONE,
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
    }).format(now);
}

export function amsterdamLocalDate(iso: string | null | undefined): string | null {
    if (!iso) return null;
    return new Intl.DateTimeFormat('en-CA', {
        timeZone: CALENDAR_TIMEZONE,
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
    }).format(new Date(iso));
}

export function amsterdamTime(iso: string | null | undefined, locale = 'nl'): string {
    if (!iso) return '';
    return new Intl.DateTimeFormat(locale, {
        timeZone: CALENDAR_TIMEZONE,
        hour: '2-digit',
        minute: '2-digit',
        hour12: false,
    }).format(new Date(iso));
}

export function formatCalendarDate(date: string, locale: string, options: Intl.DateTimeFormatOptions): string {
    const [year, month, day] = date.split('-').map(Number);
    return new Intl.DateTimeFormat(locale, { ...options, timeZone: 'UTC' }).format(new Date(Date.UTC(year, month - 1, day)));
}

export function addDays(date: string, days: number): string {
    const [year, month, day] = date.split('-').map(Number);
    return new Date(Date.UTC(year, month - 1, day + days)).toISOString().slice(0, 10);
}

export function addMonths(date: string, months: number): string {
    const [year, month, day] = date.split('-').map(Number);
    const next = new Date(Date.UTC(year, month - 1 + months, 1));
    const lastDay = new Date(Date.UTC(next.getUTCFullYear(), next.getUTCMonth() + 1, 0)).getUTCDate();
    const clamped = Math.min(day, lastDay);
    return new Date(Date.UTC(next.getUTCFullYear(), next.getUTCMonth(), clamped)).toISOString().slice(0, 10);
}

export function weekdayMondayIndex(date: string): number {
    const [year, month, day] = date.split('-').map(Number);
    const sundayIndex = new Date(Date.UTC(year, month - 1, day)).getUTCDay();
    return sundayIndex === 0 ? 6 : sundayIndex - 1;
}

export function startOfWeek(date: string): string {
    return addDays(date, -weekdayMondayIndex(date));
}

export function endOfWeek(date: string): string {
    return addDays(startOfWeek(date), 6);
}

export function startOfMonth(date: string): string {
    return `${date.slice(0, 7)}-01`;
}

export function endOfMonth(date: string): string {
    const [year, month] = date.split('-').map(Number);
    return new Date(Date.UTC(year, month, 0)).toISOString().slice(0, 10);
}

export function weekDays(date: string): string[] {
    const start = startOfWeek(date);
    return Array.from({ length: 7 }, (_, index) => addDays(start, index));
}

/** Monday-first 6×7 month grid, matching the C'est ça date-picker calendar. */
export function monthGrid(date: string): CalendarGridDay[][] {
    const monthStart = startOfMonth(date);
    const gridStart = startOfWeek(monthStart);
    const month = monthStart.slice(0, 7);

    return Array.from({ length: 6 }, (_, weekIndex) =>
        Array.from({ length: 7 }, (_, dayIndex) => {
            const cell = addDays(gridStart, weekIndex * 7 + dayIndex);
            return {
                date: cell,
                dayNumber: Number(cell.slice(8, 10)),
                inMonth: cell.startsWith(month),
            };
        }),
    );
}

export function rangeForView(view: CalendarViewMode, date: string): { from: string; to: string } {
    if (view === 'day') return { from: date, to: date };
    if (view === 'month') {
        const grid = monthGrid(date);
        return { from: grid[0][0].date, to: grid[5][6].date };
    }
    return { from: startOfWeek(date), to: endOfWeek(date) };
}
