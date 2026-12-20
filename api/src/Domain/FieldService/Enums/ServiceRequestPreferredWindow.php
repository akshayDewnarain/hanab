<?php

namespace Domain\FieldService\Enums;

enum ServiceRequestPreferredWindow: string
{
    case Morning = 'morning';
    case Afternoon = 'afternoon';
    case Evening = 'evening';
    case Flexible = 'flexible';
}
