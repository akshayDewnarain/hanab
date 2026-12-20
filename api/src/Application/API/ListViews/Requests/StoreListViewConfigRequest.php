<?php

namespace Application\API\ListViews\Requests;

use Domain\Auth\Models\User;
use Domain\ListViews\Enums\ListViewConfigScope;
use Domain\ListViews\Models\ListViewConfig;
use Domain\ListViews\Support\ListViewConfigSchema;
use Domain\ListViews\Support\ListViewEntityCatalog;
use Domain\Support\Http\Requests\BaseRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Validator;

class StoreListViewConfigRequest extends BaseRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if (! $user instanceof User) {
            return false;
        }

        $entity = (string) $this->input('entity', '');
        if (ListViewEntityCatalog::supports($entity) && ! ListViewEntityCatalog::canAccess($user, $entity)) {
            return false;
        }

        $scope = ListViewConfigScope::tryFrom((string) $this->input('scope', ListViewConfigScope::Personal->value));
        if ($scope === ListViewConfigScope::Global) {
            return $user->can('createGlobal', ListViewConfig::class);
        }

        return $user->can('create', ListViewConfig::class);
    }

    public function rules(): array
    {
        return [
            'entity' => ['required', 'string', Rule::in(ListViewEntityCatalog::entities())],
            'name' => ['required', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:500'],
            'scope' => ['required', Rule::enum(ListViewConfigScope::class)],
            'user_id' => ['prohibited'],
            'configuration' => ['required', 'array'],
            'is_default' => ['sometimes', 'boolean'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($this->exists('user_id')) {
                $validator->errors()->add('user_id', 'The user_id field is prohibited.');
            }

            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            try {
                ListViewConfigSchema::validate((string) $this->input('entity'), $this->input('configuration'));
            } catch (ValidationException $exception) {
                foreach ($exception->errors() as $key => $messages) {
                    foreach ($messages as $message) {
                        $validator->errors()->add($key, $message);
                    }
                }
            }

            $scope = ListViewConfigScope::tryFrom((string) $this->input('scope'));
            if ($this->boolean('is_default') && $scope !== ListViewConfigScope::Global) {
                $validator->errors()->add('is_default', 'Only a global configuration can be the entity default.');
            }
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function configuration(): array
    {
        return ListViewConfigSchema::validate((string) $this->validated('entity'), $this->validated('configuration'));
    }
}
