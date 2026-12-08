<?php

namespace Domain\Auth\Exceptions;

use Domain\Auth\Models\UserInvitation;
use RuntimeException;

class InvitationAlreadyPendingException extends RuntimeException
{
    public function __construct(public readonly UserInvitation $invitation)
    {
        parent::__construct('There is already a pending invitation for this email address.');
    }
}
