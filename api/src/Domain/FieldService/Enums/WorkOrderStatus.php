<?php

namespace Domain\FieldService\Enums;

enum WorkOrderStatus: string
{
    case Draft = 'draft';
    case Planned = 'planned';
    case InProgress = 'in_progress';
    case OnHold = 'on_hold';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    /** @return list<self> */
    public function transitions(): array
    {
        return match ($this) {
            self::Draft => [self::Planned, self::InProgress, self::Cancelled],
            self::Planned => [self::InProgress, self::OnHold, self::Cancelled],
            self::InProgress => [self::OnHold, self::Completed, self::Cancelled],
            self::OnHold => [self::Planned, self::InProgress, self::Cancelled],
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
