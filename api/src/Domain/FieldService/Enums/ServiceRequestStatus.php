<?php

namespace Domain\FieldService\Enums;

enum ServiceRequestStatus: string
{
    case New = 'new';
    case InReview = 'in_review';
    case Handled = 'handled';

    /** @return list<self> */
    public function transitions(): array
    {
        return match ($this) {
            self::New => [self::InReview, self::Handled],
            self::InReview => [self::Handled],
            self::Handled => [],
        };
    }

    public function allows(self $next): bool
    {
        return in_array($next, $this->transitions(), true);
    }

    public function isHandled(): bool
    {
        return $this === self::Handled;
    }
}
