<?php

namespace Domain\FieldService\Enums;

enum AssignmentRole: string
{
    case Lead = 'lead';
    case Technician = 'technician';
    case Inspector = 'inspector';
    case Assistant = 'assistant';
}
