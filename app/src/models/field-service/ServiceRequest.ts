import type { AxiosResponse } from 'axios';
import Model from '@/modules/models/support/Model.ts';
import { InputField } from '@/modules/models/support/forms/InputField.ts';
import { TextAreaField } from '@/modules/models/support/forms/TextAreaField.ts';
import { SelectField } from '@/modules/models/support/forms/SelectField.ts';
import TableColumn from '@/modules/models/support/list-views/TableColumn.ts';
import { FieldWidth } from '@/modules/enums/support/inputs/FieldWidth.ts';
import { TableColumnComponentEnum } from '@/modules/enums/support/list-views/TableColumnComponentEnum.ts';
import type { ServiceRequestRecord, ServiceSiteRecord } from '@/modules/types/field-service/records.ts';
import Customer from '@/models/field-service/Customer.ts';
import ServiceSite from '@/models/field-service/ServiceSite.ts';
import router from '@/router';

const statusValues = {
    new: 'new',
    in_review: 'in_review',
    handled: 'handled',
};

const channelValues = {
    internal: 'internal',
    phone: 'phone',
    email: 'email',
    other: 'other',
    portal: 'portal',
};

export default class ServiceRequest extends Model<ServiceRequestRecord> {
    constructor() {
        super('service-requests', 'service_request');
    }

    override afterCreate(response: AxiosResponse): Promise<void> {
        const body = response.data as { data?: { id?: number }; id?: number };
        const id = body?.data?.id ?? body?.id;
        if (!id) return Promise.resolve();
        return router.push({ name: 'admin-service-requests-detail', params: { id: String(id) } }).then(() => undefined);
    }

    override columns(): TableColumn[] {
        return [
            new TableColumn({
                name: 'reference',
                label: 'SERVICE_REQUEST_REFERENCE',
                sortable: true,
                filterable: false,
                visible: true,
                width: 'fit',
            }),
            new TableColumn({
                name: 'title',
                label: 'SERVICE_REQUEST_SUBJECT',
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
                filterable: false,
                visible: true,
                relation: {
                    type: 'belongsTo',
                    path: 'service_site',
                    displayKey: 'name',
                    idKey: 'id',
                    filterKey: 'service_site_id',
                    emptyLabel: '—',
                },
            }),
            new TableColumn({
                name: 'reporter_name',
                label: 'SERVICE_REQUEST_REPORTER',
                sortable: false,
                filterable: false,
                visible: true,
            }),
            new TableColumn({
                name: 'channel',
                label: 'SERVICE_REQUEST_CHANNEL',
                sortable: true,
                filterable: true,
                visible: true,
                quickFilter: true,
                width: 'fit',
                component: { type: TableColumnComponentEnum.ENUM, enumValues: channelValues },
            }),
            new TableColumn({
                name: 'received_at',
                label: 'SERVICE_REQUEST_RECEIVED',
                sortable: true,
                filterable: false,
                visible: true,
                component: { type: TableColumnComponentEnum.DATE },
            }),
            new TableColumn({
                name: 'status',
                label: 'SERVICE_REQUEST_STATUS',
                sortable: true,
                filterable: true,
                visible: true,
                quickFilter: true,
                width: 'fit',
                component: { type: TableColumnComponentEnum.ENUM, enumValues: statusValues },
            }),
        ];
    }

    override createDrawer(): { icon?: string; subtitle?: string } {
        return {
            icon: 'material-symbols:report-outline-rounded',
            subtitle: 'SERVICE_REQUEST_MODAL_CREATE_INTRO',
        };
    }

    override inputFields() {
        return [
            new InputField({
                name: 'title',
                label: 'SERVICE_REQUEST_SUBJECT',
                required: true,
                placeholder: 'SERVICE_REQUEST_SUBJECT_PLACEHOLDER',
                validators: { required: true, maxLength: 255 },
                section: {
                    id: 'report',
                    title: 'SERVICE_REQUEST_SECTION_REPORT',
                    description: 'SERVICE_REQUEST_SECTION_REPORT_HINT',
                    icon: 'material-symbols:report-outline-rounded',
                },
            }),
            new TextAreaField({
                name: 'description',
                label: 'SERVICE_REQUEST_DESCRIPTION',
                required: true,
                placeholder: 'SERVICE_REQUEST_DESCRIPTION_PLACEHOLDER',
                validators: { required: true, maxLength: 5000 },
            }),
            new SelectField({
                name: 'channel',
                label: 'SERVICE_REQUEST_CHANNEL',
                required: true,
                validators: { required: true },
                defaultValue: 'phone',
                placeholder: 'SERVICE_REQUEST_CHANNEL_PLACEHOLDER',
                position: 'bottom',
                align: 'left',
                translateOptionLabels: true,
                width: FieldWidth.HALF,
                options: [
                    { value: 'phone', label: 'SR_CHANNEL_PHONE' },
                    { value: 'email', label: 'SR_CHANNEL_EMAIL' },
                    { value: 'internal', label: 'SR_CHANNEL_INTERNAL' },
                    { value: 'other', label: 'SR_CHANNEL_OTHER' },
                    { value: 'portal', label: 'SR_CHANNEL_PORTAL' },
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
                    id: 'location',
                    title: 'SERVICE_REQUEST_SECTION_LOCATION',
                    description: 'SERVICE_REQUEST_SECTION_LOCATION_HINT',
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
                required: false,
                placeholder: 'SERVICE_REQUEST_SITE_PLACEHOLDER',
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
                name: 'reporter_name',
                label: 'SERVICE_REQUEST_REPORTER',
                required: true,
                placeholder: 'SERVICE_REQUEST_REPORTER_PLACEHOLDER',
                validators: { required: true, maxLength: 255 },
                section: {
                    id: 'reporter',
                    title: 'SERVICE_REQUEST_SECTION_REPORTER',
                    description: 'SERVICE_REQUEST_SECTION_REPORTER_HINT',
                    icon: 'material-symbols:person-outline-rounded',
                },
            }),
            new InputField({
                name: 'reporter_email',
                label: 'GENERAL_EMAIL',
                required: false,
                placeholder: 'GENERAL_EMAIL_PLACEHOLDER',
                validators: { maxLength: 255 },
                width: FieldWidth.HALF,
            }),
            new InputField({
                name: 'reporter_phone',
                label: 'GENERAL_PHONE',
                required: false,
                placeholder: 'SERVICE_REQUEST_PHONE_PLACEHOLDER',
                validators: { maxLength: 50 },
                width: FieldWidth.HALF,
            }),
        ];
    }
}
