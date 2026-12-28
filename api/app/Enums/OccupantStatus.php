<?php

declare(strict_types=1);

namespace App\Enums;

enum OccupantStatus: string
{
    case Active = 'active';
    case CheckedOut = 'checked_out';
}
