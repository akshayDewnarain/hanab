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
};

export function fieldServiceErrorKey(field: string | undefined, message: string | undefined): string | null {
    if (message && messageKeys[message]) return messageKeys[message];
    if (field === 'service_site_id') return 'WORK_ORDER_SITE_MISMATCH';
    if (field === 'work_order') return 'WORK_ORDER_CLOSED_ERROR';
    return null;
}

export function fieldServiceErrorContext(field: string | undefined): 'visit' | 'assignment' | 'file' | 'resolution' | 'page' {
    if (field === 'planned_start' || field === 'planned_end' || field === 'actual_start' || field === 'actual_end') return 'visit';
    if (field === 'employee_id') return 'assignment';
    if (field === 'file') return 'file';
    if (field === 'resolution') return 'resolution';
    return 'page';
}
