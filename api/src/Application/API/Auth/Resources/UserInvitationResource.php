<?php

namespace Application\API\Auth\Resources;

use Domain\Auth\Models\UserInvitation;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @property-read UserInvitation $resource */
class UserInvitationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $inviter = $this->resource->relationLoaded('invitedBy') ? $this->resource->invitedBy : null;

        return [
            'id' => $this->resource->id,
            'email' => $this->resource->email,
            'name' => $this->resource->relationLoaded('invitedUser') ? $this->resource->invitedUser?->name : null,
            'status' => $this->resource->publicStatus(),
            'expires_at' => $this->resource->expires_at?->toIso8601String(),
            'created_at' => $this->resource->created_at?->toIso8601String(),
            'accepted_at' => $this->resource->accepted_at?->toIso8601String(),
            'revoked_at' => $this->resource->revoked_at?->toIso8601String(),
            'role_id' => $this->resource->role_id,
            'role_name' => $this->resource->relationLoaded('role') ? $this->resource->role?->name : null,
            'employee_id' => $this->resource->employee_id,
            'invited_user_id' => $this->resource->invited_user_id,
            'invited_by_name' => $inviter !== null && ! $inviter->isInternalAccount() ? $inviter->name : null,
        ];
    }
}
