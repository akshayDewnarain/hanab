export interface InsightColumn {
    key: string;
    labelKey: string;
}

export interface InsightSelect {
    action: string;
    dataset?: string;
    field?: string;
    idKey?: string;
}

export interface InsightComponent {
    type: 'kpi' | 'table' | 'bar';
    titleKey: string;
    dataset: string;
    columns?: InsightColumn[];
    labelKey?: string;
    valueKey?: string;
    select?: InsightSelect;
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
    titleKey: string;
    titleParams: Record<string, string>;
    components: InsightComponent[];
}

export interface InsightDashboard {
    requestId: string;
    schemaVersion: number;
    status: string;
    code: string | null;
    query: InsightQuery | null;
    datasets: Record<string, InsightDataset>;
    layout: InsightLayout | null;
    meta: { generatedAt: string; durationMs: number; freshness: string; interpreter?: string };
    suggestions: string[];
    state?: { revision: number } | null;
}
