<?php

namespace App\Modules\Organization\Domain\Enums;

enum CompanyStatus: string
{
    case Active = 'active';
    case Suspended = 'suspended';
}
