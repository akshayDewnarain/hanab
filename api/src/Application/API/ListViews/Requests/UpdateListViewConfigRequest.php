<?php

namespace Application\API\ListViews\Requests;

use Domain\Auth\Models\User;
use Domain\ListViews\Models\ListViewConfig;
use Domain\ListViews\Support\ListViewConfigSchema;
use Domain\Support\Http\Requests\BaseRequest;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Validator;

class UpdateListViewConfigRequest extends BaseRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $config = $this->config();
        if (! $user instanceof User || ! $config instanceof ListViewConfig) {
            abort(404);
        }

        abort_unless($config->isGlobal() || $config->isOwnedBy($user), 404);

        return $user->can('update', $config);
    }

    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'required', 'string', 'max:80'],
            'description' => ['sometimes', 'nullable', 'string', 'max:500'],
            'configuration' => ['sometimes', 'required', 'array'],
            'entity' => ['prohibited'],
            'scope' => ['prohibited'],
            'user_id' => ['prohibited'],
            'is_default' => ['prohibited'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            foreach (['entity', 'scope', 'user_id', 'is_default'] as $field) {
                if ($this->exists($field)) {
                    $validator->errors()->add($field, 'The '.$field.' field is prohibited.');
                }
            }

            if ($validator->errors()->isNotEmpty() || ! $this->exists('configuration')) {
                return;
            }

            $config = $this->config();
            if (! $config instanceof ListViewConfig) {
                return;
            }

            try {
                ListViewConfigSchema::validate($config->entity, $this->input('configuration'));
            } catch (ValidationException $exception) {
                foreach ($exception->errors() as $key => $messages) {
                    foreach ($messages as $message) {
                        $validator->errors()->add($key, $message);
                    }
                }
            }
        });
    }

    /**
     * @return array<string, mixed>|null
     */
    public function configuration(): ?array
    {
        if (! $this->exists('configuration')) {
            return null;
        }

        $config = $this->config();
        $entity = $config instanceof ListViewConfig ? $config->entity : '';

        return ListViewConfigSchema::validate($entity, $this->validated('configuration'));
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
