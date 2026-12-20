<?php

namespace Application\API\ListViews\Requests;

use Domain\Auth\Models\User;
use Domain\ListViews\Enums\ListViewConfigScope;
use Domain\ListViews\Models\ListViewConfig;
use Domain\Support\Http\Requests\BaseRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class DuplicateListViewConfigRequest extends BaseRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $config = $this->config();
        if (! $user instanceof User || ! $config instanceof ListViewConfig) {
            abort(404);
        }

        abort_unless($config->isGlobal() || $config->isOwnedBy($user), 404);

        if (! $user->can('duplicate', $config)) {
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
            'name' => ['sometimes', 'required', 'string', 'max:80'],
            'description' => ['sometimes', 'nullable', 'string', 'max:500'],
            'scope' => ['sometimes', Rule::enum(ListViewConfigScope::class)],
            'user_id' => ['prohibited'],
            'entity' => ['prohibited'],
            'configuration' => ['prohibited'],
            'is_default' => ['prohibited'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            foreach (['user_id', 'entity', 'configuration', 'is_default'] as $field) {
                if ($this->exists($field)) {
                    $validator->errors()->add($field, 'The '.$field.' field is prohibited.');
                }
            }
        });
    }

    private function config(): ?ListViewConfig
    {
        $value = $this->route('listViewConfig');
        if ($value instanceof ListViewConfig) {
            return $value;
        }

        return is_numeric($value) ? ListViewConfig::query()->find((int) $value) : null;
    }
}
