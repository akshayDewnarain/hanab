<?php

namespace Domain\FieldService\Enums;

enum TaskStatus: string
{
    case Open = 'open';
    case Completed = 'completed';
}
