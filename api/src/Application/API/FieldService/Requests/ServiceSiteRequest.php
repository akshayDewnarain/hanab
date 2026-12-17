<?php

namespace Application\API\FieldService\Requests;

use Domain\Auth\Models\User;
use Domain\Auth\Services\PermissionService;
use Domain\FieldService\Models\ServiceSite;
use Domain\Support\Http\Requests\BaseModelRequest;
use Illuminate\Validation\Rule;

class ServiceSiteRequest extends BaseModelRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user instanceof User && $user->can(
            $this->isMethod('POST')
                ? PermissionService::createPermission(ServiceSite::class)
                : PermissionService::updatePermission(ServiceSite::class),
        );
    }

    protected function prepareForValidation(): void
    {
        $country = strtoupper(trim((string) $this->input('country', 'NL')));
        $this->merge([
            'country' => $country === '' ? 'NL' : $country,
            'instructions' => $this->filled('instructions') ? $this->input('instructions') : null,
        ]);
    }

    public function rules(): array
    {
        return [
            'customer_id' => ['required', 'integer', Rule::exists('customers', 'id')],
            'name' => ['required', 'string', 'max:255'],
            'street' => ['required', 'string', 'max:255'],
            'postal_code' => ['required', 'string', 'max:32'],
            'city' => ['required', 'string', 'max:255'],
            'country' => ['required', 'string', 'size:2'],
            'instructions' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    public function model(): mixed
    {
        return ServiceSite::class;
    }
}
