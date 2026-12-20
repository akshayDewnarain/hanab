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

export interface WorkOrderFindingRecord {
    id: number;
    work_order_id: number;
    service_visit_id: number | null;
    title: string;
    description: string | null;
    created_by: number | null;
    created_by_name: string | null;
    created_at: string | null;
    updated_at: string | null;
    visit: {
        id: number;
        planned_start: string | null;
        planned_end: string | null;
        status: string;
    } | null;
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
    findings?: WorkOrderFindingRecord[];
    finding_count?: number;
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
    customer: { id: number; name: string; email?: string | null; phone?: string | null } | null;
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
    findings?: WorkOrderFindingRecord[];
    attachments?: WorkOrderAttachmentRecord[];
    task_summary?: { total: number; completed: number };
    material_totals?: { unit: string; planned: string; used: string }[];
    service_requests?: { id: number; reference: string; title: string }[];
    planned_maintenances?: { id: number; title: string; planned_date: string | null }[];
    updated_at: string;
}

export interface WorkOrderActivityRecord {
    id: number;
    event: string;
    properties: Record<string, unknown>;
    actor: string | null;
    created_at: string | null;
}

export interface ServiceRequestWorkOrder {
    id: number;
    number: string;
    title: string;
    status: string;
    priority: string;
}

export interface ServiceRequestCustomerUpdateRecord {
    id: number;
    message: string;
    created_at: string | null;
    author_name: string | null;
}

export interface ServiceRequestRecord {
    id: number;
    reference: string;
    title: string;
    description: string;
    customer_id: number;
    service_site_id: number | null;
    reporter_name: string;
    reporter_email: string | null;
    reporter_phone: string | null;
    channel: string;
    request_type: string | null;
    preferred_service_date: string | null;
    preferred_time_window: string | null;
    status: string;
    internal_notes: string | null;
    resolution: string | null;
    received_at: string | null;
    handled_at: string | null;
    customer: { id: number; name: string } | null;
    service_site: {
        id: number;
        name: string;
        street: string;
        postal_code: string;
        city: string;
        country: string;
    } | null;
    work_orders: ServiceRequestWorkOrder[];
    customer_updates?: ServiceRequestCustomerUpdateRecord[];
    allowed_transitions: string[];
    updated_at: string;
}

export interface MaintenanceCalendarEmployee {
    id: number;
    first_name: string;
    last_name: string;
    name: string;
    initials: string;
    role: string | null;
    image?: { thumb_url?: string | null } | null;
}

export interface MaintenanceCalendarVisit {
    id: number;
    status: string;
    planned_start: string | null;
    planned_end: string | null;
    actual_start: string | null;
    actual_end: string | null;
    local_date: string | null;
    title: string | null;
    work_order: { id: number; number: string; title: string; status: string } | null;
    planned_maintenances: { id: number; title: string; planned_date: string | null }[];
    customer: { id: number; name: string } | null;
    service_site: { id: number | null; name: string | null; city: string | null } | null;
    employees: MaintenanceCalendarEmployee[];
    unassigned: boolean;
}

export interface MaintenanceCalendarUnplanned {
    id: number;
    title: string;
    planned_date: string | null;
    customer: { id: number; name: string } | null;
    service_site: { id: number; name: string; city: string } | null;
    has_work_order: boolean;
    work_order: { id: number; number: string; title: string } | null;
    planning_state: 'no_work_order' | 'no_visit';
}

export interface MaintenanceCalendarPayload {
    from: string;
    to: string;
    timezone: string;
    visits: MaintenanceCalendarVisit[];
    unplanned: MaintenanceCalendarUnplanned[];
    unplanned_total: number;
    summary: {
        scheduled: number;
        in_progress: number;
        completed: number;
        cancelled: number;
        unassigned: number;
        total: number;
    };
}

export interface PlannedMaintenanceRecord {
    id: number;
    title: string;
    description: string | null;
    customer_id: number;
    service_site_id: number;
    planned_date: string | null;
    notes: string | null;
    customer: { id: number; name: string } | null;
    service_site: {
        id: number;
        name: string;
        street: string;
        postal_code: string;
        city: string;
        country: string;
    } | null;
    work_orders: ServiceRequestWorkOrder[];
    has_work_order: boolean;
    work_order_numbers: string;
    updated_at: string;
}
