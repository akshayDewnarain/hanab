<?php

namespace Domain\Auth\Exceptions;

use Domain\Auth\Models\User;
use RuntimeException;

class AccountAlreadyExistsException extends RuntimeException
{
    public function __construct(public readonly User $user)
    {
        parent::__construct('An account already uses this email address.');
    }
}
