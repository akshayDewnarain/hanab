import Model from '@/modules/models/support/Model.ts';
import { InputField } from '@/modules/models/support/forms/InputField.ts';
import { ToggleSwitchField } from '@/modules/models/support/forms/ToggleSwitchField.ts';
import TableColumn from '@/modules/models/support/list-views/TableColumn.ts';
import { FieldWidth } from '@/modules/enums/support/inputs/FieldWidth.ts';
import { TableColumnComponentEnum } from '@/modules/enums/support/list-views/TableColumnComponentEnum.ts';
import type { FormBuilder } from '@/modules/types/support/form-builder/FormBuilder.ts';
import type { CustomerRecord } from '@/modules/types/field-service/records.ts';

export default class Customer extends Model<CustomerRecord> {
    constructor() {
        super('customers', 'customer');
    }

    override columns(): TableColumn[] {
        return [
            new TableColumn({
                name: 'name',
                label: 'GENERAL_CUSTOMER',
                sortable: true,
                filterable: true,
                visible: true,
                quickFilter: true,
            }),
            new TableColumn({
                name: 'reference',
                label: 'CUSTOMER_REFERENCE',
                sortable: true,
                filterable: true,
                visible: true,
                quickFilter: false,
            }),
            new TableColumn({
                name: 'email',
                label: 'GENERAL_EMAIL',
                sortable: false,
                filterable: false,
                visible: true,
            }),
            new TableColumn({
                name: 'phone',
                label: 'GENERAL_PHONE',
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
            icon: 'material-symbols:apartment-rounded',
            subtitle: 'CUSTOMER_MODAL_CREATE_INTRO',
        };
    }

    override inputFields() {
        return [
            new InputField({
                name: 'name',
                label: 'GENERAL_CUSTOMER',
                required: true,
                placeholder: 'CUSTOMER_NAME_PLACEHOLDER',
                validators: { required: true, maxLength: 255 },
                section: {
                    id: 'basics',
                    title: 'FORM_SECTION_BASICS',
                    icon: 'material-symbols:apartment-rounded',
                },
            }),
            new InputField({
                name: 'reference',
                label: 'CUSTOMER_REFERENCE',
                required: false,
                placeholder: 'CUSTOMER_REFERENCE_PLACEHOLDER',
                validators: { maxLength: 255 },
                width: FieldWidth.HALF,
            }),
            new InputField({
                name: 'email',
                label: 'GENERAL_EMAIL',
                required: false,
                placeholder: 'GENERAL_EMAIL_PLACEHOLDER',
                validators: { maxLength: 255 },
                width: FieldWidth.HALF,
            }),
            new InputField({
                name: 'phone',
                label: 'GENERAL_PHONE',
                required: false,
                placeholder: 'GENERAL_PHONE_PLACEHOLDER',
                validators: { maxLength: 50 },
                width: FieldWidth.HALF,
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
                    name: 'CUSTOMER',
                    col: 12,
                    tabs: [
                        {
                            label: 'CUSTOMER_DETAILS',
                            rows: [{ type: 'fields', col: 12, fields: this.inputFields() }],
                        },
                    ],
                },
            ],
        };
    }
}
