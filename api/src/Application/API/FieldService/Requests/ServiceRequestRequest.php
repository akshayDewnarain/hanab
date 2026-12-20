<?php

namespace Application\API\FieldService\Requests;

use Domain\Auth\Models\User;
use Domain\Auth\Services\PermissionService;
use Domain\FieldService\Enums\ServiceRequestChannel;
use Domain\FieldService\Enums\ServiceRequestPreferredWindow;
use Domain\FieldService\Enums\ServiceRequestType;
use Domain\FieldService\Models\ServiceRequest;
use Domain\Support\Http\Requests\BaseModelRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ServiceRequestRequest extends BaseModelRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user instanceof User && $user->can(
            $this->isMethod('POST')
                ? PermissionService::createPermission(ServiceRequest::class)
                : PermissionService::updatePermission(ServiceRequest::class),
        );
    }

    protected function prepareForValidation(): void
    {
        $nullable = [];
        foreach (['reporter_email', 'reporter_phone', 'internal_notes', 'service_site_id', 'request_type', 'preferred_service_date', 'preferred_time_window'] as $field) {
            if ($this->exists($field) && ! $this->filled($field)) {
                $nullable[$field] = null;
            }
        }

        if ($this->isMethod('POST') && ! $this->filled('received_at')) {
            $nullable['received_at'] = now()->utc()->toIso8601String();
        }

        if ($nullable !== []) {
            $this->merge($nullable);
        }
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:5000'],
            'customer_id' => ['required', 'integer', Rule::exists('customers', 'id')],
            'service_site_id' => [
                'nullable',
                'integer',
                Rule::exists('service_sites', 'id')->where(
                    fn ($query) => $query->where('customer_id', $this->input('customer_id')),
                ),
            ],
            'reporter_name' => ['required', 'string', 'max:255'],
            'reporter_email' => ['nullable', 'email', 'max:255'],
            'reporter_phone' => ['nullable', 'string', 'max:50'],
            'channel' => ['required', Rule::enum(ServiceRequestChannel::class)],
            'request_type' => ['nullable', Rule::enum(ServiceRequestType::class)],
            'preferred_service_date' => ['nullable', 'date'],
            'preferred_time_window' => ['nullable', Rule::enum(ServiceRequestPreferredWindow::class)],
            'received_at' => [$this->isMethod('POST') ? 'required' : 'sometimes', 'date'],
            'internal_notes' => ['nullable', 'string', 'max:5000'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $serviceRequest = $this->route('serviceRequest');
            if (! $serviceRequest instanceof ServiceRequest) {
                return;
            }

            if ($serviceRequest->isHandled()) {
                $validator->errors()->add('service_request', __('field_service.request_handled'));
            }

            if ($serviceRequest->workOrders()->exists()) {
                if ((int) $this->input('customer_id') !== (int) $serviceRequest->customer_id) {
                    $validator->errors()->add('customer_id', __('field_service.request_context_locked'));
                }
                $incomingSite = $this->input('service_site_id');
                $nextSite = $incomingSite === null || $incomingSite === '' ? null : (int) $incomingSite;
                $currentSite = $serviceRequest->service_site_id !== null ? (int) $serviceRequest->service_site_id : null;
                if ($nextSite !== $currentSite) {
                    $validator->errors()->add('service_site_id', __('field_service.request_context_locked'));
                }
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
        return ServiceRequest::class;
    }
}
