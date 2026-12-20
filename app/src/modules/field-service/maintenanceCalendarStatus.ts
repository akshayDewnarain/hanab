export type VisitStatusKey = 'scheduled' | 'in_progress' | 'completed' | 'cancelled';

export type VisitStatusTone = {
    card: string;
    badge: string;
    dot: string;
    stat: string;
    icon: string;
};

const TONES: Record<VisitStatusKey, VisitStatusTone> = {
    scheduled: {
        card: 'border-l-sky-500 bg-sky-50 hover:shadow-sm',
        badge: 'bg-sky-100 text-sky-800',
        dot: 'bg-sky-400',
        stat: 'border-sky-100 bg-sky-50 text-sky-800',
        icon: 'text-sky-600',
    },
    in_progress: {
        card: 'border-l-violet-500 bg-violet-50 hover:shadow-sm',
        badge: 'bg-violet-100 text-violet-800',
        dot: 'bg-violet-400',
        stat: 'border-violet-100 bg-violet-50 text-violet-800',
        icon: 'text-violet-600',
    },
    completed: {
        card: 'border-l-emerald-500 bg-emerald-50 hover:shadow-sm',
        badge: 'bg-emerald-100 text-emerald-800',
        dot: 'bg-emerald-400',
        stat: 'border-emerald-100 bg-emerald-50 text-emerald-800',
        icon: 'text-emerald-600',
    },
    cancelled: {
        card: 'border-l-slate-400 bg-slate-100 hover:shadow-sm',
        badge: 'bg-slate-200 text-slate-700',
        dot: 'bg-slate-400',
        stat: 'border-slate-200 bg-slate-50 text-slate-700',
        icon: 'text-slate-500',
    },
};

export function visitStatusKey(status: string): VisitStatusKey {
    if (status === 'in_progress' || status === 'completed' || status === 'cancelled') return status;
    return 'scheduled';
}

export function visitStatusTone(status: string): VisitStatusTone {
    return TONES[visitStatusKey(status)];
}
