import type { AxiosResponse } from 'axios';
import Model from '@/modules/models/support/Model.ts';
import { InputField } from '@/modules/models/support/forms/InputField.ts';
import { TextAreaField } from '@/modules/models/support/forms/TextAreaField.ts';
import { SelectField } from '@/modules/models/support/forms/SelectField.ts';
import { DateField } from '@/modules/models/support/forms/DateField.ts';
import TableColumn from '@/modules/models/support/list-views/TableColumn.ts';
import { FieldWidth } from '@/modules/enums/support/inputs/FieldWidth.ts';
import { DropdownWidth } from '@/modules/enums/support/inputs/DropDownWidth.ts';
import { TableColumnComponentEnum } from '@/modules/enums/support/list-views/TableColumnComponentEnum.ts';
import type { WorkOrderRecord, ServiceSiteRecord } from '@/modules/types/field-service/records.ts';
import Customer from '@/models/field-service/Customer.ts';
import ServiceSite from '@/models/field-service/ServiceSite.ts';
import router from '@/router';

const statusValues = {
    draft: 'draft',
    planned: 'planned',
    in_progress: 'in_progress',
    on_hold: 'on_hold',
    completed: 'completed',
    cancelled: 'cancelled',
};

const priorityValues = {
    low: 'low',
    normal: 'normal',
    high: 'high',
    urgent: 'urgent',
};

export default class WorkOrder extends Model<WorkOrderRecord> {
    constructor() {
        super('work-orders', 'work_order');
    }

    override afterCreate(response: AxiosResponse): Promise<void> {
        const body = response.data as { data?: { id?: number }; id?: number };
        const id = body?.data?.id ?? body?.id;
        if (!id) return Promise.resolve();
        return router.push({ name: 'admin-work-orders-detail', params: { id: String(id) } }).then(() => undefined);
    }

    override columns(): TableColumn[] {
        return [
            new TableColumn({
                name: 'number',
                label: 'WORK_ORDER_NUMBER',
                sortable: true,
                filterable: false,
                visible: true,
                width: 'fit',
            }),
            new TableColumn({
                name: 'title',
                label: 'WORK_ORDER_TITLE',
                sortable: true,
                filterable: true,
                visible: true,
                quickFilter: true,
            }),
            new TableColumn({
                name: 'customer',
                label: 'GENERAL_CUSTOMER',
                sortable: false,
                filterable: true,
                visible: true,
                quickFilter: true,
                relation: {
                    type: 'belongsTo',
                    path: 'customer',
                    displayKey: 'name',
                    idKey: 'id',
                    filterKey: 'customer_name',
                    emptyLabel: '—',
                },
            }),
            new TableColumn({
                name: 'service_site',
                label: 'SERVICE_SITE',
                sortable: false,
                filterable: true,
                visible: true,
                quickFilter: false,
                relation: {
                    type: 'belongsTo',
                    path: 'service_site',
                    displayKey: 'name',
                    idKey: 'id',
                    filterKey: 'service_site_name',
                    emptyLabel: '—',
                },
            }),
            new TableColumn({
                name: 'status',
                label: 'WORK_ORDER_STATUS',
                sortable: true,
                filterable: true,
                visible: true,
                quickFilter: true,
                width: 'fit',
                component: { type: TableColumnComponentEnum.ENUM, enumValues: statusValues },
            }),
            new TableColumn({
                name: 'priority',
                label: 'WORK_ORDER_PRIORITY',
                sortable: true,
                filterable: true,
                visible: true,
                quickFilter: true,
                width: 'fit',
                component: { type: TableColumnComponentEnum.ENUM, enumValues: priorityValues },
            }),
            new TableColumn({
                name: 'next_visit_at',
                label: 'WORK_ORDER_NEXT_VISIT',
                sortable: false,
                filterable: false,
                visible: true,
                component: { type: TableColumnComponentEnum.DATE },
            }),
            new TableColumn({
                name: 'assignee_names',
                label: 'WORK_ORDER_ASSIGNEES',
                sortable: false,
                filterable: false,
                visible: true,
            }),
            new TableColumn({
                name: 'updated_at',
                label: 'TABLE_DEFAULT_UPDATED_AT',
                sortable: true,
                filterable: true,
                visible: true,
                quickFilter: false,
                filterKey: 'updated_at_between',
                component: { type: TableColumnComponentEnum.DATE },
            }),
        ];
    }

    override createDrawer(): { icon?: string; subtitle?: string } {
        return {
            icon: 'material-symbols:assignment-outline-rounded',
            subtitle: 'WORK_ORDER_MODAL_CREATE_INTRO',
        };
    }

    override inputFields() {
        return [
            new InputField({
                name: 'title',
                label: 'WORK_ORDER_TITLE',
                required: true,
                placeholder: 'WORK_ORDER_TITLE_PLACEHOLDER',
                validators: { required: true, maxLength: 255 },
                section: {
                    id: 'basics',
                    title: 'FORM_SECTION_BASICS',
                    description: 'WORK_ORDER_SECTION_BASICS',
                    icon: 'material-symbols:assignment-outline-rounded',
                },
            }),
            new TextAreaField({
                name: 'description',
                label: 'WORK_ORDER_DESCRIPTION',
                required: false,
                placeholder: 'WORK_ORDER_DESCRIPTION_PLACEHOLDER',
                validators: { maxLength: 5000 },
            }),
            new SelectField({
                name: 'type',
                label: 'WORK_ORDER_TYPE',
                required: true,
                validators: { required: true },
                placeholder: 'WORK_ORDER_TYPE_PLACEHOLDER',
                position: 'bottom',
                align: 'left',
                translateOptionLabels: true,
                width: FieldWidth.HALF,
                options: [
                    { value: 'maintenance', label: 'WO_TYPE_MAINTENANCE' },
                    { value: 'installation', label: 'WO_TYPE_INSTALLATION' },
                    { value: 'inspection', label: 'WO_TYPE_INSPECTION' },
                    { value: 'repair', label: 'WO_TYPE_REPAIR' },
                    { value: 'other', label: 'WO_TYPE_OTHER' },
                ],
            }),
            new SelectField({
                name: 'priority',
                label: 'WORK_ORDER_PRIORITY',
                required: true,
                validators: { required: true },
                defaultValue: 'normal',
                placeholder: 'WORK_ORDER_PRIORITY_PLACEHOLDER',
                position: 'bottom',
                align: 'left',
                translateOptionLabels: true,
                width: FieldWidth.HALF,
                options: [
                    { value: 'low', label: 'GENERAL_LOW' },
                    { value: 'normal', label: 'GENERAL_NORMAL' },
                    { value: 'high', label: 'GENERAL_HIGH' },
                    { value: 'urgent', label: 'GENERAL_URGENT' },
                ],
            }),
            new SelectField({
                name: 'source',
                label: 'WORK_ORDER_SOURCE',
                required: true,
                validators: { required: true },
                defaultValue: 'internal',
                placeholder: 'WORK_ORDER_SOURCE_PLACEHOLDER',
                position: 'bottom',
                align: 'left',
                translateOptionLabels: true,
                width: FieldWidth.HALF,
                options: [
                    { value: 'internal', label: 'WO_SOURCE_INTERNAL' },
                    { value: 'phone', label: 'WO_SOURCE_PHONE' },
                    { value: 'email', label: 'WO_SOURCE_EMAIL' },
                    { value: 'other', label: 'WO_SOURCE_OTHER' },
                ],
            }),
            new SelectField({
                name: 'customer_id',
                label: 'GENERAL_CUSTOMER',
                required: true,
                validators: { required: true },
                placeholder: 'GENERAL_CUSTOMER_PLACEHOLDER',
                position: 'bottom',
                align: 'left',
                section: {
                    id: 'customer',
                    title: 'WORK_ORDER_SECTION_CUSTOMER',
                    description: 'WORK_ORDER_SECTION_CUSTOMER_HINT',
                    icon: 'material-symbols:apartment-rounded',
                },
                remoteFetch: {
                    instance: Customer as never,
                    map: { label: 'name', value: 'id' },
                    params: { per_page: 100 },
                    immediate: true,
                    translate: false,
                    filter: (row) => (row as { is_active?: boolean }).is_active !== false,
                },
            }),
            new SelectField({
                name: 'service_site_id',
                label: 'SERVICE_SITE',
                required: true,
                validators: { required: true },
                placeholder: 'SERVICE_SITE_PLACEHOLDER',
                position: 'bottom',
                align: 'left',
                remoteFetch: {
                    instance: ServiceSite as never,
                    map: (row) => {
                        const site = row as ServiceSiteRecord;
                        const customer = site.customer?.name ? ` · ${site.customer.name}` : '';
                        return { label: `${site.name}, ${site.city}${customer}`, value: site.id };
                    },
                    params: { per_page: 100 },
                    immediate: true,
                    translate: false,
                    filter: (row) => (row as ServiceSiteRecord).is_active !== false,
                },
            }),
            new InputField({
                name: 'contact_name',
                label: 'WORK_ORDER_CONTACT',
                required: false,
                placeholder: 'WORK_ORDER_CONTACT_PLACEHOLDER',
                validators: { maxLength: 255 },
                width: FieldWidth.HALF,
            }),
            new InputField({
                name: 'contact_email',
                label: 'GENERAL_EMAIL',
                required: false,
                placeholder: 'GENERAL_EMAIL_PLACEHOLDER',
                validators: { maxLength: 255 },
                width: FieldWidth.HALF,
            }),
            new InputField({
                name: 'customer_reference',
                label: 'WORK_ORDER_EXTERNAL_REFERENCE',
                required: false,
                placeholder: 'WORK_ORDER_EXTERNAL_REFERENCE_PLACEHOLDER',
                validators: { maxLength: 255 },
            }),
            new DateField({
                name: 'requested_date',
                label: 'WORK_ORDER_REQUESTED_DATE',
                required: false,
                placeholder: 'WORK_ORDER_DATE_PLACEHOLDER',
                position: 'bottom',
                align: 'left',
                dropdownWidth: DropdownWidth.FULL,
                width: FieldWidth.HALF,
                section: {
                    id: 'planning',
                    title: 'WORK_ORDER_SECTION_PLANNING',
                    description: 'WORK_ORDER_SECTION_PLANNING_HINT',
                    icon: 'material-symbols:calendar-month-outline-rounded',
                },
            }),
            new DateField({
                name: 'due_date',
                label: 'WORK_ORDER_DUE_DATE',
                required: false,
                placeholder: 'WORK_ORDER_DATE_PLACEHOLDER',
                position: 'bottom',
                align: 'left',
                dropdownWidth: DropdownWidth.FULL,
                width: FieldWidth.HALF,
            }),
        ];
    }
}
