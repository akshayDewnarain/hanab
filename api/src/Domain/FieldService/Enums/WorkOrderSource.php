<?php

namespace Domain\FieldService\Enums;

enum WorkOrderSource: string
{
    case Internal = 'internal';
    case Phone = 'phone';
    case Email = 'email';
    case Other = 'other';
}
