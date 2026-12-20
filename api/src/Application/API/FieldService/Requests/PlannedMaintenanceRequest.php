<?php

namespace Application\API\FieldService\Requests;

use Domain\Auth\Models\User;
use Domain\Auth\Services\PermissionService;
use Domain\FieldService\Models\PlannedMaintenance;
use Domain\Support\Http\Requests\BaseModelRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class PlannedMaintenanceRequest extends BaseModelRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user instanceof User && $user->can(
            $this->isMethod('POST')
                ? PermissionService::createPermission(PlannedMaintenance::class)
                : PermissionService::updatePermission(PlannedMaintenance::class),
        );
    }

    protected function prepareForValidation(): void
    {
        $nullable = [];
        foreach (['description', 'notes'] as $field) {
            if ($this->exists($field) && ! $this->filled($field)) {
                $nullable[$field] = null;
            }
        }

        if ($nullable !== []) {
            $this->merge($nullable);
        }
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
            'planned_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $plannedMaintenance = $this->route('plannedMaintenance');
            if (! $plannedMaintenance instanceof PlannedMaintenance || ! $plannedMaintenance->workOrders()->exists()) {
                return;
            }

            if ((int) $this->input('customer_id') !== (int) $plannedMaintenance->customer_id) {
                $validator->errors()->add('customer_id', __('field_service.maintenance_context_locked'));
            }
            if ((int) $this->input('service_site_id') !== (int) $plannedMaintenance->service_site_id) {
                $validator->errors()->add('service_site_id', __('field_service.maintenance_context_locked'));
            }
        });
    }

    public function messages(): array
    {
        return [
            'service_site_id.exists' => __('field_service.site_mismatch'),
        ];
    }

    public function model(): mixed
    {
        return PlannedMaintenance::class;
    }
}
