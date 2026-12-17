<?php

namespace Domain\FieldService\Enums;

enum VisitStatus: string
{
    case Scheduled = 'scheduled';
    case InProgress = 'in_progress';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    /** @return list<self> */
    public function transitions(): array
    {
        return match ($this) {
            self::Scheduled => [self::InProgress, self::Cancelled],
            self::InProgress => [self::Completed, self::Cancelled],
            self::Completed, self::Cancelled => [],
        };
    }

    public function allows(self $next): bool
    {
        return in_array($next, $this->transitions(), true);
    }

    public function isClosed(): bool
    {
        return $this === self::Completed || $this === self::Cancelled;
    }
}
