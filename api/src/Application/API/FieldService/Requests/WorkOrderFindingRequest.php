<?php

namespace Application\API\FieldService\Requests;

use Domain\Auth\Models\User;
use Domain\FieldService\Models\WorkOrder;
use Domain\Support\Http\Requests\BaseModelRequest;
use Illuminate\Validation\Rule;

class WorkOrderFindingRequest extends BaseModelRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user instanceof User && $user->can('manage work order findings');
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'description' => $this->filled('description') ? $this->input('description') : null,
            'service_visit_id' => $this->filled('service_visit_id') ? $this->input('service_visit_id') : null,
        ]);
    }

    public function rules(): array
    {
        $workOrder = $this->route('workOrder');
        $workOrderId = $workOrder instanceof WorkOrder ? $workOrder->id : $workOrder;

        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'service_visit_id' => [
                'nullable',
                'integer',
                Rule::exists('service_visits', 'id')->where('work_order_id', $workOrderId),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'service_visit_id.exists' => __('field_service.visit_mismatch'),
        ];
    }

    public function model(): mixed
    {
        return WorkOrder::class;
    }
}
