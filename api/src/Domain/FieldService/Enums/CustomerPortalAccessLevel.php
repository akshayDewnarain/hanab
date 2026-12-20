<?php

namespace Domain\FieldService\Enums;

enum CustomerPortalAccessLevel: string
{
    case CustomerManager = 'customer_manager';
    case Reporter = 'reporter';

    public function isCustomerManager(): bool
    {
        return $this === self::CustomerManager;
    }

    public function isReporter(): bool
    {
        return $this === self::Reporter;
    }
}
