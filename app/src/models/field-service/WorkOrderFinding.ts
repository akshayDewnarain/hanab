import Model from '@/modules/models/support/Model.ts';
import { InputField } from '@/modules/models/support/forms/InputField.ts';
import { TextAreaField } from '@/modules/models/support/forms/TextAreaField.ts';
import { SelectField } from '@/modules/models/support/forms/SelectField.ts';
import type { WorkOrderFindingRecord } from '@/modules/types/field-service/records.ts';

export default class WorkOrderFinding extends Model<WorkOrderFindingRecord> {
    static visitOptions: { value: string; label: string }[] = [];

    constructor() {
        super('work-order-findings', 'work_order_finding');
    }

    override createDrawer(): { icon?: string; subtitle?: string } {
        return {
            icon: 'material-symbols:search-insights-rounded',
            subtitle: 'WORK_ORDER_FINDING_MODAL_INTRO',
        };
    }

    override inputFields() {
        return [
            new InputField({
                name: 'title',
                label: 'WORK_ORDER_FINDING_TITLE',
                required: true,
                placeholder: 'WORK_ORDER_FINDING_TITLE_PLACEHOLDER',
                validators: { required: true, maxLength: 255 },
            }),
            new TextAreaField({
                name: 'description',
                label: 'WORK_ORDER_FINDING_DESCRIPTION',
                required: false,
                placeholder: 'WORK_ORDER_FINDING_DESCRIPTION_PLACEHOLDER',
                validators: { maxLength: 5000 },
            }),
            new SelectField({
                name: 'service_visit_id',
                label: 'WORK_ORDER_FINDING_VISIT',
                required: false,
                placeholder: 'WORK_ORDER_FINDING_VISIT_PLACEHOLDER',
                position: 'bottom',
                align: 'left',
                translateOptionLabels: false,
                options: [{ value: '', label: '—' }, ...WorkOrderFinding.visitOptions],
            }),
        ];
    }
}
