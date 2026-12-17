<?php

namespace Domain\FieldService\Enums;

enum WorkOrderType: string
{
    case Maintenance = 'maintenance';
    case Installation = 'installation';
    case Inspection = 'inspection';
    case Repair = 'repair';
    case Other = 'other';
}
