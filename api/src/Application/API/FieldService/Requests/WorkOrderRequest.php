<?php

namespace Application\API\FieldService\Requests;

use Domain\Auth\Models\User;
use Domain\Auth\Services\PermissionService;
use Domain\FieldService\Enums\WorkOrderPriority;
use Domain\FieldService\Enums\WorkOrderSource;
use Domain\FieldService\Enums\WorkOrderType;
use Domain\FieldService\Models\WorkOrder;
use Domain\Support\Http\Requests\BaseModelRequest;
use Illuminate\Validation\Rule;

class WorkOrderRequest extends BaseModelRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user instanceof User && $user->can(
            $this->isMethod('POST')
                ? PermissionService::createPermission(WorkOrder::class)
                : PermissionService::updatePermission(WorkOrder::class),
        );
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'source' => $this->input('source', WorkOrderSource::Internal->value),
            'description' => $this->filled('description') ? $this->input('description') : null,
            'contact_name' => $this->filled('contact_name') ? $this->input('contact_name') : null,
            'contact_email' => $this->filled('contact_email') ? $this->input('contact_email') : null,
            'contact_phone' => $this->filled('contact_phone') ? $this->input('contact_phone') : null,
            'customer_reference' => $this->filled('customer_reference') ? $this->input('customer_reference') : null,
            'requested_date' => $this->filled('requested_date') ? $this->input('requested_date') : null,
            'due_date' => $this->filled('due_date') ? $this->input('due_date') : null,
        ]);
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'customer_id' => ['required', 'integer', Rule::exists('customers', 'id')],
            'service_site_id' => [
                'required',
                'integer',
                Rule::exists('service_sites', 'id')->where(
                    fn ($query) => $query->where('customer_id', $this->input('customer_id')),
                ),
            ],
            'contact_name' => ['nullable', 'string', 'max:255'],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'contact_phone' => ['nullable', 'string', 'max:50'],
            'customer_reference' => ['nullable', 'string', 'max:255'],
            'type' => ['required', Rule::enum(WorkOrderType::class)],
            'priority' => ['required', Rule::enum(WorkOrderPriority::class)],
            'source' => ['required', Rule::enum(WorkOrderSource::class)],
            'requested_date' => ['nullable', 'date'],
            'due_date' => ['nullable', 'date', 'after_or_equal:requested_date'],
        ];
    }

    public function messages(): array
    {
        return [
            'service_site_id.exists' => __('field_service.site_mismatch'),
            'due_date.after_or_equal' => __('field_service.date_order'),
        ];
    }

    public function model(): mixed
    {
        return WorkOrder::class;
    }
}
