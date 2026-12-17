import Model from '@/modules/models/support/Model.ts';
import { InputField } from '@/modules/models/support/forms/InputField.ts';
import { TextAreaField } from '@/modules/models/support/forms/TextAreaField.ts';
import { SelectField } from '@/modules/models/support/forms/SelectField.ts';
import { ToggleSwitchField } from '@/modules/models/support/forms/ToggleSwitchField.ts';
import TableColumn from '@/modules/models/support/list-views/TableColumn.ts';
import { FieldWidth } from '@/modules/enums/support/inputs/FieldWidth.ts';
import { TableColumnComponentEnum } from '@/modules/enums/support/list-views/TableColumnComponentEnum.ts';
import type { FormBuilder } from '@/modules/types/support/form-builder/FormBuilder.ts';
import type { ServiceSiteRecord } from '@/modules/types/field-service/records.ts';
import Customer from '@/models/field-service/Customer.ts';

export default class ServiceSite extends Model<ServiceSiteRecord> {
    constructor() {
        super('service-sites', 'service_site');
    }

    override columns(): TableColumn[] {
        return [
            new TableColumn({
                name: 'name',
                label: 'SERVICE_SITE',
                sortable: true,
                filterable: true,
                visible: true,
                quickFilter: true,
            }),
            new TableColumn({
                name: 'customer',
                label: 'GENERAL_CUSTOMER',
                sortable: false,
                filterable: false,
                visible: true,
                quickFilter: false,
                relation: {
                    type: 'belongsTo',
                    path: 'customer',
                    displayKey: 'name',
                    idKey: 'id',
                    emptyLabel: '—',
                },
            }),
            new TableColumn({
                name: 'city',
                label: 'SERVICE_SITE_CITY',
                sortable: true,
                filterable: true,
                visible: true,
                quickFilter: true,
            }),
            new TableColumn({
                name: 'street',
                label: 'SERVICE_SITE_STREET',
                sortable: false,
                filterable: false,
                visible: true,
            }),
            new TableColumn({
                name: 'is_active',
                label: 'GENERAL_ACTIVE',
                sortable: true,
                filterable: true,
                visible: true,
                component: { type: TableColumnComponentEnum.BOOLEAN, options: { tone: 'status' } },
                width: 'fit',
            }),
            ...super.columns(),
        ];
    }

    override createDrawer(): { icon?: string; subtitle?: string } {
        return {
            icon: 'material-symbols:location-on-outline-rounded',
            subtitle: 'SERVICE_SITE_MODAL_CREATE_INTRO',
        };
    }

    override inputFields() {
        return [
            new SelectField({
                name: 'customer_id',
                label: 'GENERAL_CUSTOMER',
                required: true,
                validators: { required: true },
                placeholder: 'GENERAL_CUSTOMER_PLACEHOLDER',
                position: 'bottom',
                align: 'left',
                section: {
                    id: 'place',
                    title: 'SERVICE_SITE_SECTION',
                    icon: 'material-symbols:location-on-outline-rounded',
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
            new InputField({
                name: 'name',
                label: 'SERVICE_SITE',
                required: true,
                placeholder: 'SERVICE_SITE_NAME_PLACEHOLDER',
                validators: { required: true, maxLength: 255 },
            }),
            new InputField({
                name: 'street',
                label: 'SERVICE_SITE_STREET',
                required: true,
                placeholder: 'SERVICE_SITE_STREET_PLACEHOLDER',
                validators: { required: true, maxLength: 255 },
            }),
            new InputField({
                name: 'postal_code',
                label: 'SERVICE_SITE_POSTAL_CODE',
                required: true,
                placeholder: 'SERVICE_SITE_POSTAL_CODE_PLACEHOLDER',
                validators: { required: true, maxLength: 32 },
                width: FieldWidth.HALF,
            }),
            new InputField({
                name: 'city',
                label: 'SERVICE_SITE_CITY',
                required: true,
                placeholder: 'SERVICE_SITE_CITY_PLACEHOLDER',
                validators: { required: true, maxLength: 255 },
                width: FieldWidth.HALF,
            }),
            new InputField({
                name: 'country',
                label: 'SERVICE_SITE_COUNTRY',
                required: true,
                defaultValue: 'NL',
                placeholder: 'NL',
                validators: { required: true, maxLength: 2 },
                width: FieldWidth.HALF,
            }),
            new TextAreaField({
                name: 'instructions',
                label: 'SERVICE_SITE_INSTRUCTIONS',
                required: false,
                placeholder: 'SERVICE_SITE_INSTRUCTIONS_PLACEHOLDER',
                validators: { maxLength: 2000 },
            }),
            new ToggleSwitchField({
                name: 'is_active',
                label: 'GENERAL_ACTIVE',
                required: true,
                defaultValue: true,
                width: FieldWidth.HALF,
                toggleTone: 'status',
                validators: { required: true },
            }),
        ];
    }

    override detailSchematic(): FormBuilder {
        return {
            name: 'DETAIL',
            panels: [
                {
                    name: 'SERVICE_SITE',
                    col: 12,
                    tabs: [
                        {
                            label: 'SERVICE_SITE_DETAILS',
                            rows: [{ type: 'fields', col: 12, fields: this.inputFields() }],
                        },
                    ],
                },
            ],
        };
    }
}
