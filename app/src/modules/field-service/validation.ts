const messageKeys: Record<string, string> = {
    'The service site does not belong to the selected customer.': 'WORK_ORDER_SITE_MISMATCH',
    'De servicelocatie hoort niet bij de gekozen klant.': 'WORK_ORDER_SITE_MISMATCH',
    'The due date must be on or after the requested date.': 'WORK_ORDER_DATE_ORDER',
    'De einddatum moet op of na de aanvraagdatum liggen.': 'WORK_ORDER_DATE_ORDER',
    'The end must be on or after the start.': 'WORK_ORDER_VISIT_RANGE',
    'Het einde moet op of na de start liggen.': 'WORK_ORDER_VISIT_RANGE',
    'This work order is closed.': 'WORK_ORDER_CLOSED_ERROR',
    'Deze werkopdracht is gesloten.': 'WORK_ORDER_CLOSED_ERROR',
    'This status change is not allowed.': 'WORK_ORDER_INVALID_TRANSITION',
    'Deze statuswijziging is niet toegestaan.': 'WORK_ORDER_INVALID_TRANSITION',
    'This visit is already finished.': 'WORK_ORDER_VISIT_CLOSED',
    'Dit servicebezoek is al afgerond.': 'WORK_ORDER_VISIT_CLOSED',
    'This employee is already assigned to the visit.': 'WORK_ORDER_DUPLICATE_ASSIGNMENT',
    'Deze medewerker is al toegewezen aan het bezoek.': 'WORK_ORDER_DUPLICATE_ASSIGNMENT',
    'Only an active employee can be assigned.': 'WORK_ORDER_INACTIVE_EMPLOYEE',
    'Alleen een actieve medewerker kan worden toegewezen.': 'WORK_ORDER_INACTIVE_EMPLOYEE',
    'This file type cannot be attached.': 'WORK_ORDER_FILE_TYPE',
    'Dit bestandstype kan niet worden bijgevoegd.': 'WORK_ORDER_FILE_TYPE',
    'Describe how the work was completed.': 'WORK_ORDER_RESOLUTION_REQUIRED',
    'Beschrijf kort hoe het werk is afgerond.': 'WORK_ORDER_RESOLUTION_REQUIRED',
    'The file field must not be greater than 10240 kilobytes.': 'WORK_ORDER_FILE_TOO_LARGE',
    'This service request is already handled.': 'SERVICE_REQUEST_HANDLED',
    'Deze servicemelding is al afgehandeld.': 'SERVICE_REQUEST_HANDLED',
    'The work order does not match the customer or service site on this request.': 'SERVICE_REQUEST_CONTEXT',
    'De werkopdracht hoort niet bij de klant of servicelocatie van deze melding.': 'SERVICE_REQUEST_CONTEXT',
    'The customer and service site stay as they are after a work order is linked.': 'SERVICE_REQUEST_CONTEXT_LOCKED',
    'De klant en servicelocatie blijven staan nadat een werkopdracht is gekoppeld.': 'SERVICE_REQUEST_CONTEXT_LOCKED',
    'Describe how the request was resolved.': 'SERVICE_REQUEST_RESOLUTION_REQUIRED',
    'Beschrijf hoe de melding is afgehandeld.': 'SERVICE_REQUEST_RESOLUTION_REQUIRED',
    'The work order does not match the customer or service site on this planned maintenance.': 'PLANNED_MAINTENANCE_CONTEXT',
    'De werkopdracht hoort niet bij de klant of servicelocatie van dit geplande onderhoud.': 'PLANNED_MAINTENANCE_CONTEXT',
    'The customer and service site stay as they are after a work order is linked.': 'PLANNED_MAINTENANCE_CONTEXT_LOCKED',
    'De klant en servicelocatie blijven staan nadat een werkopdracht is gekoppeld.': 'PLANNED_MAINTENANCE_CONTEXT_LOCKED',
    'Write a message for the customer.': 'SERVICE_REQUEST_CUSTOMER_UPDATE_REQUIRED',
    'Schrijf een bericht voor de klant.': 'SERVICE_REQUEST_CUSTOMER_UPDATE_REQUIRED',
};

export function fieldServiceErrorKey(field: string | undefined, message: string | undefined): string | null {
    if (message && messageKeys[message]) return messageKeys[message];
    if (field === 'service_site_id') return 'WORK_ORDER_SITE_MISMATCH';
    if (field === 'work_order') return 'WORK_ORDER_CLOSED_ERROR';
    return null;
}

export function fieldServiceErrorContext(field: string | undefined): 'visit' | 'assignment' | 'file' | 'resolution' | 'site' | 'message' | 'page' {
    if (field === 'planned_start' || field === 'planned_end' || field === 'actual_start' || field === 'actual_end' || field === 'service_visit_id') return 'visit';
    if (field === 'message') return 'message';
    if (field === 'employee_id') return 'assignment';
    if (field === 'file') return 'file';
    if (field === 'resolution') return 'resolution';
    if (field === 'service_site_id' || field === 'customer_id' || field === 'work_order_id') return 'site';
    return 'page';
}
