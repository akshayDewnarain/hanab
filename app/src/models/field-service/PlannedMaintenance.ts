import type { AxiosResponse } from 'axios';
import Model from '@/modules/models/support/Model.ts';
import { InputField } from '@/modules/models/support/forms/InputField.ts';
import { TextAreaField } from '@/modules/models/support/forms/TextAreaField.ts';
import { SelectField } from '@/modules/models/support/forms/SelectField.ts';
import { DateField } from '@/modules/models/support/forms/DateField.ts';
import TableColumn from '@/modules/models/support/list-views/TableColumn.ts';
import { DropdownWidth } from '@/modules/enums/support/inputs/DropDownWidth.ts';
import { TableColumnComponentEnum } from '@/modules/enums/support/list-views/TableColumnComponentEnum.ts';
import type { PlannedMaintenanceRecord, ServiceSiteRecord } from '@/modules/types/field-service/records.ts';
import Customer from '@/models/field-service/Customer.ts';
import ServiceSite from '@/models/field-service/ServiceSite.ts';
import router from '@/router';

export default class PlannedMaintenance extends Model<PlannedMaintenanceRecord> {
    constructor() {
        super('planned-maintenances', 'planned_maintenance');
    }

    override afterCreate(response: AxiosResponse): Promise<void> {
        const body = response.data as { data?: { id?: number }; id?: number };
        const id = body?.data?.id ?? body?.id;
        if (!id) return Promise.resolve();
        return router.push({ name: 'admin-planned-maintenances-detail', params: { id: String(id) } }).then(() => undefined);
    }

    override columns(): TableColumn[] {
        return [
            new TableColumn({
                name: 'planned_date',
                label: 'PLANNED_MAINTENANCE_DATE',
                sortable: true,
                filterable: true,
                visible: true,
                quickFilter: true,
                filterKey: 'planned_date_between',
                width: 'fit',
                component: { type: TableColumnComponentEnum.DATE, options: { format: 'DD MMM YYYY' } },
            }),
            new TableColumn({
                name: 'title',
                label: 'PLANNED_MAINTENANCE_TITLE',
                sortable: true,
                filterable: true,
                visible: true,
                quickFilter: true,
            }),
            new TableColumn({
                name: 'description',
                label: 'PLANNED_MAINTENANCE_DESCRIPTION',
                sortable: false,
                filterable: false,
                visible: true,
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
                quickFilter: true,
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
                name: 'work_order_numbers',
                label: 'PLANNED_MAINTENANCE_WORK_ORDER',
                sortable: false,
                filterable: false,
                visible: true,
            }),
        ];
    }

    override createDrawer(): { icon?: string; subtitle?: string } {
        return {
            icon: 'material-symbols:event-available-outline-rounded',
            subtitle: 'PLANNED_MAINTENANCE_MODAL_CREATE_INTRO',
        };
    }

    override inputFields() {
        return [
            new InputField({
                name: 'title',
                label: 'PLANNED_MAINTENANCE_TITLE',
                required: true,
                placeholder: 'PLANNED_MAINTENANCE_TITLE_PLACEHOLDER',
                validators: { required: true, maxLength: 255 },
                section: {
                    id: 'maintenance',
                    title: 'PLANNED_MAINTENANCE_SECTION_WORK',
                    description: 'PLANNED_MAINTENANCE_SECTION_WORK_HINT',
                    icon: 'material-symbols:handyman-outline-rounded',
                },
            }),
            new TextAreaField({
                name: 'description',
                label: 'PLANNED_MAINTENANCE_DESCRIPTION',
                required: false,
                placeholder: 'PLANNED_MAINTENANCE_DESCRIPTION_PLACEHOLDER',
                validators: { maxLength: 5000 },
            }),
            new DateField({
                name: 'planned_date',
                label: 'PLANNED_MAINTENANCE_DATE',
                required: true,
                validators: { required: true },
                placeholder: 'WORK_ORDER_DATE_PLACEHOLDER',
                position: 'bottom',
                align: 'left',
                dropdownWidth: DropdownWidth.FULL,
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
                    title: 'PLANNED_MAINTENANCE_SECTION_LOCATION',
                    description: 'PLANNED_MAINTENANCE_SECTION_LOCATION_HINT',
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
            new TextAreaField({
                name: 'notes',
                label: 'PLANNED_MAINTENANCE_NOTES',
                required: false,
                placeholder: 'PLANNED_MAINTENANCE_NOTES_PLACEHOLDER',
                validators: { maxLength: 5000 },
                section: {
                    id: 'notes',
                    title: 'PLANNED_MAINTENANCE_SECTION_NOTES',
                    description: 'PLANNED_MAINTENANCE_SECTION_NOTES_HINT',
                    icon: 'material-symbols:notes-rounded',
                },
            }),
        ];
    }
}
