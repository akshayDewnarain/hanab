<?php

namespace Domain\FieldService\Enums;

enum ServiceRequestChannel: string
{
    case Internal = 'internal';
    case Phone = 'phone';
    case Email = 'email';
    case Other = 'other';
    case Portal = 'portal';
}
