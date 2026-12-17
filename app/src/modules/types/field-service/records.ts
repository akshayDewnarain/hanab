export interface CustomerRecord {
    id: number;
    name: string;
    reference: string | null;
    email: string | null;
    phone: string | null;
    is_active: boolean;
}

export interface ServiceSiteRecord {
    id: number;
    customer_id: number;
    name: string;
    street: string;
    postal_code: string;
    city: string;
    country: string;
    instructions: string | null;
    is_active: boolean;
    customer?: { id: number; name: string } | null;
}

export interface WorkOrderPerson {
    id: number;
    first_name: string;
    last_name: string;
    initials: string;
    name: string;
}

export interface VisitAssignmentRecord {
    id: number;
    employee_id: number;
    role: string;
    assigned_at: string | null;
    accepted_at: string | null;
    removed_at: string | null;
    employee: WorkOrderPerson | null;
}

export interface ServiceVisitRecord {
    id: number;
    status: string;
    planned_start: string | null;
    planned_end: string | null;
    actual_start: string | null;
    actual_end: string | null;
    notes: string | null;
    completion_notes: string | null;
    assignments: VisitAssignmentRecord[];
}

export interface WorkOrderTaskRecord {
    id: number;
    service_visit_id: number | null;
    title: string;
    description: string | null;
    status: string;
    sort_order: number;
    completed_by: number | null;
    completed_at: string | null;
    completed_by_name: string | null;
}

export interface WorkOrderMaterialRecord {
    id: number;
    service_visit_id: number | null;
    name: string;
    unit: string;
    planned_quantity: string;
    used_quantity: string;
    notes: string | null;
    catalog_reference: string | null;
}

export interface WorkOrderAttachmentRecord {
    id: number;
    name: string;
    filename: string;
    mime: string;
    size: number;
    service_visit_id: number | null;
    created_at: string | null;
}

export interface WorkOrderRecord {
    id: number;
    number: string;
    title: string;
    description: string | null;
    customer_id: number;
    service_site_id: number;
    contact_name: string | null;
    contact_email: string | null;
    contact_phone: string | null;
    customer_reference: string | null;
    type: string;
    priority: string;
    status: string;
    source: string;
    requested_date: string | null;
    due_date: string | null;
    completed_at: string | null;
    resolution: string | null;
    customer_name: string | null;
    site_name: string | null;
    site_street: string | null;
    site_postal_code: string | null;
    site_city: string | null;
    site_country: string | null;
    customer: { id: number; name: string } | null;
    service_site: {
        id: number;
        name: string;
        street: string;
        postal_code: string;
        city: string;
        country: string;
        instructions: string | null;
    } | null;
    next_visit_at: string | null;
    assignee_names: string;
    allowed_transitions: string[];
    visits?: ServiceVisitRecord[];
    tasks?: WorkOrderTaskRecord[];
    materials?: WorkOrderMaterialRecord[];
    attachments?: WorkOrderAttachmentRecord[];
    task_summary?: { total: number; completed: number };
    material_totals?: { unit: string; planned: string; used: string }[];
    updated_at: string;
}

export interface WorkOrderActivityRecord {
    id: number;
    event: string;
    properties: Record<string, unknown>;
    actor: string | null;
    created_at: string | null;
}
