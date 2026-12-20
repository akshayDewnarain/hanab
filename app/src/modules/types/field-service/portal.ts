export type PortalAccessLevel = 'customer_manager' | 'reporter';

export type PortalSite = {
    id: number;
    name: string;
    street: string | null;
    postal_code: string | null;
    city: string | null;
    country: string | null;
};

export type PortalMe = {
    access_level: PortalAccessLevel;
    customer: { id: number; name: string; email: string | null; phone: string | null };
    user: { id: number; name: string; email: string };
    service_sites: PortalSite[];
};

export type PortalCustomerUpdate = {
    id: number;
    message: string;
    created_at: string;
};

export type PortalRequestType = 'fault' | 'maintenance' | 'general';
export type PortalPreferredWindow = 'morning' | 'afternoon' | 'evening' | 'flexible';

export type PortalServiceRequest = {
    id: number;
    reference: string;
    title: string;
    description: string;
    reporter_name: string;
    reporter_email: string | null;
    reporter_phone: string | null;
    received_at: string;
    status: 'new' | 'in_review' | 'handled';
    request_type: PortalRequestType | null;
    preferred_service_date: string | null;
    preferred_time_window: PortalPreferredWindow | null;
    customer: { id: number; name: string } | null;
    service_site: PortalSite | null;
    customer_updates?: PortalCustomerUpdate[];
    created_at: string;
    updated_at: string;
};

export type PortalSummary = {
    open_requests: number;
    in_review_requests: number;
    service_sites: number;
    recent_requests: PortalServiceRequest[];
    recent_updates: Array<PortalCustomerUpdate & {
        service_request: { id: number; reference: string; title: string } | null;
    }>;
};
