<?php

namespace Domain\FieldService\Enums;

enum ServiceRequestType: string
{
    case Fault = 'fault';
    case Maintenance = 'maintenance';
    case General = 'general';
}
