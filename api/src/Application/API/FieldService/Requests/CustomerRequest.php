<?php

namespace Application\API\FieldService\Requests;

use Domain\Auth\Models\User;
use Domain\Auth\Services\PermissionService;
use Domain\FieldService\Models\Customer;
use Domain\Support\Http\Requests\BaseModelRequest;
use Illuminate\Validation\Rule;

class CustomerRequest extends BaseModelRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user instanceof User && $user->can(
            $this->isMethod('POST')
                ? PermissionService::createPermission(Customer::class)
                : PermissionService::updatePermission(Customer::class),
        );
    }

    protected function prepareForValidation(): void
    {
        $reference = trim((string) $this->input('reference', ''));
        $this->merge([
            'reference' => $reference === '' ? null : $reference,
            'email' => $this->filled('email') ? $this->input('email') : null,
            'phone' => $this->filled('phone') ? $this->input('phone') : null,
        ]);
    }

    public function rules(): array
    {
        $customer = $this->route('customer');
        $customer = $customer instanceof Customer ? $customer : null;
        $unique = Rule::unique('customers', 'reference');
        if ($customer !== null) {
            $unique->ignore($customer->id);
        }

        return [
            'name' => ['required', 'string', 'max:255'],
            'reference' => ['nullable', 'string', 'max:255', $unique],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    public function model(): mixed
    {
        return Customer::class;
    }
}
