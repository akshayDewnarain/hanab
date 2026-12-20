<?php

namespace Application\API\ListViews\Requests;

use Domain\Auth\Models\User;
use Domain\ListViews\Models\ListViewConfig;
use Domain\ListViews\Support\ListViewEntityCatalog;
use Domain\Support\Http\Requests\BaseRequest;
use Illuminate\Validation\Rule;

class IndexListViewConfigRequest extends BaseRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if (! $user instanceof User) {
            return false;
        }

        $entity = (string) $this->input('entity', '');
        if ($entity === '') {
            return $this->input('scope') === 'global' && $user->can('manageSettings', ListViewConfig::class);
        }

        if (! ListViewEntityCatalog::supports($entity)) {
            return true;
        }

        return ListViewEntityCatalog::canAccess($user, $entity);
    }

    public function rules(): array
    {
        return [
            'entity' => ['required_without:scope', 'nullable', 'string', Rule::in(ListViewEntityCatalog::entities())],
            'scope' => ['nullable', 'string', Rule::in(['global', 'personal'])],
        ];
    }
}
