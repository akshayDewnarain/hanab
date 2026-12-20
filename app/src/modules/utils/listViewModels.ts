import Certificate from '@/models/employees/Certificate.ts';
import Employee from '@/models/employees/Employee.ts';
import EmployeeCertificate from '@/models/employees/EmployeeCertificate.ts';
import EmployeeLocation from '@/models/employees/EmployeeLocation.ts';
import EmployeeRole from '@/models/employees/EmployeeRole.ts';
import EmployeeSkill from '@/models/employees/EmployeeSkill.ts';
import OrganizationLevel from '@/models/employees/OrganizationLevel.ts';
import Skill from '@/models/employees/Skill.ts';
import Customer from '@/models/field-service/Customer.ts';
import PlannedMaintenance from '@/models/field-service/PlannedMaintenance.ts';
import ServiceRequest from '@/models/field-service/ServiceRequest.ts';
import ServiceSite from '@/models/field-service/ServiceSite.ts';
import WorkOrder from '@/models/field-service/WorkOrder.ts';
import type { ModelConstructor } from '@/modules/types/support/models/ModelConstructor.ts';

export const LIST_VIEW_ENTITY_MODELS: Record<string, ModelConstructor<unknown>> = {
    customers: Customer,
    'service-sites': ServiceSite,
    'work-orders': WorkOrder,
    'service-requests': ServiceRequest,
    'planned-maintenances': PlannedMaintenance,
    employees: Employee,
    'organization-levels': OrganizationLevel,
    'employee-locations': EmployeeLocation,
    'employee-roles': EmployeeRole,
    skills: Skill,
    certificates: Certificate,
    'employee-skills': EmployeeSkill,
    'employee-certificates': EmployeeCertificate,
};

export const LIST_VIEW_ENTITY_LABELS: Record<string, string> = {
    customers: 'CUSTOMERS',
    'service-sites': 'SERVICE_SITES',
    'work-orders': 'WORK_ORDERS',
    'service-requests': 'SERVICE_REQUESTS',
    'planned-maintenances': 'PLANNED_MAINTENANCES',
    employees: 'PAGE_TITLE_EMPLOYEES',
    'organization-levels': 'ORGANIZATION_LEVELS',
    'employee-locations': 'EMPLOYEE_LOCATIONS',
    'employee-roles': 'EMPLOYEE_ROLES',
    skills: 'SKILLS',
    certificates: 'CERTIFICATES',
    'employee-skills': 'EMPLOYEE_SKILLS',
    'employee-certificates': 'EMPLOYEE_CERTIFICATES',
};

export function listViewModelFor(entity: string): ModelConstructor<unknown> | null {
    return LIST_VIEW_ENTITY_MODELS[entity] ?? null;
}
