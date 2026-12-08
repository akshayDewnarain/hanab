<?php

namespace Application\API\Auth\Controllers;

use Application\API\Auth\Resources\UserInvitationResource;
use Domain\Auth\Exceptions\InvitationDeliveryException;
use Domain\Auth\Models\UserInvitation;
use Domain\Auth\Support\UserInvitationService;
use Domain\Support\Helpers\ApiResponse;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use InvalidArgumentException;

class UserInvitationsController
{
    use AuthorizesRequests;

    public function index(): JsonResponse
    {
        $this->authorize('viewAny', UserInvitation::class);

        $status = request()->string('status')->toString();
        $invitations = UserInvitation::query()
            ->whereHas('invitedUser', fn ($query) => $query->clientVisible())
            ->with(['invitedUser', 'role', 'invitedBy', 'employee'])
            ->when($status === 'pending', function ($query): void {
                $query->whereIn('status', ['pending', 'resent'])->where('expires_at', '>', now())->whereNull('revoked_at');
            })
            ->when($status === 'expired', function ($query): void {
                $query->where(function ($inner): void {
                    $inner->where('status', 'expired')
                        ->orWhere(function ($pending): void {
                            $pending->whereIn('status', ['pending', 'resent'])->where('expires_at', '<=', now());
                        });
                });
            })
            ->when(in_array($status, ['accepted', 'revoked'], true), fn ($query) => $query->where('status', $status))
            ->latest('id')
            ->limit(200)
            ->get();

        return UserInvitationResource::collection($invitations)->response();
    }

    public function show(UserInvitation $userInvitation): JsonResponse
    {
        $this->authorize('view', $userInvitation);

        return (new UserInvitationResource($userInvitation->load(['invitedUser', 'role'])))->response();
    }

    public function resend(UserInvitation $userInvitation, UserInvitationService $invitations): JsonResponse
    {
        $this->authorize('update', $userInvitation);

        try {
            $invitation = $invitations->resend($userInvitation, request()->user());
        } catch (InvitationDeliveryException $exception) {
            return ApiResponse::error($exception->getMessage());
        } catch (InvalidArgumentException $exception) {
            return ApiResponse::error($exception->getMessage());
        }

        return (new UserInvitationResource($invitation))->response();
    }

    public function revoke(UserInvitation $userInvitation, UserInvitationService $invitations): JsonResponse
    {
        $this->authorize('update', $userInvitation);

        try {
            $actor = request()->user();
            $invitation = $invitations->revoke($userInvitation, $actor instanceof \Domain\Auth\Models\User ? $actor : null);
        } catch (InvalidArgumentException $exception) {
            return ApiResponse::error($exception->getMessage());
        }

        return (new UserInvitationResource($invitation))->response();
    }
}
