export interface InsightColumn {
    key: string;
    labelKey?: string;
    label?: string;
}

export interface InsightSelect {
    action: string;
    dataset?: string;
    field?: string;
    idKey?: string;
}

export interface InsightComponent {
    id?: string;
    type: 'kpi' | 'table' | 'bar' | 'pie';
    donut?: boolean;
    title?: string;
    titleKey?: string;
    dataset: string;
    query?: string;
    span?: number;
    columns?: InsightColumn[];
    labelKey?: string;
    valueKey?: string;
    select?: InsightSelect;
}

export interface DashboardPlan {
    schemaVersion: number;
    title: string;
    queries: Record<string, InsightQuery>;
    components: InsightComponent[];
}

export interface InsightDataset {
    kind: 'scalar' | 'collection';
    value?: number;
    rows?: Record<string, unknown>[];
    total?: number;
    page?: number;
    perPage?: number;
}

export interface InsightQuery {
    schemaVersion: number;
    resource: string;
    operation: string;
    filters: Array<Record<string, unknown>>;
    fields: string[];
    sort: Array<{ field: string; direction: string }>;
    pagination: { page: number; perPage: number };
    groupBy: string | null;
    measure: string;
}

export interface InsightLayout {
    schemaVersion: number;
    title?: string;
    titleKey?: string;
    titleParams?: Record<string, string>;
    components: InsightComponent[];
}

export interface InsightDashboard {
    requestId: string;
    schemaVersion: number;
    status: string;
    code: string | null;
    plan: DashboardPlan | null;
    query: InsightQuery | null;
    datasets: Record<string, InsightDataset | Record<string, InsightDataset>>;
    layout: InsightLayout | null;
    meta: {
        generatedAt: string;
        durationMs: number;
        freshness: string;
        interpreter?: string;
        planner?: string | null;
        limitation?: string | null;
        executedQueries?: number | null;
        repairAttempted?: boolean;
        repairSucceeded?: boolean;
        repairDurationMs?: number | null;
    };
    suggestions: string[];
    state?: { revision: number } | null;
    run?: { id: string | null; sessionId: string | null } | null;
}
