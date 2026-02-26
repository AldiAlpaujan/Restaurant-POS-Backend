<?php

namespace App\Enums;

enum TableStatusEnum: string
{
    case Available = 'available';
    case Occupied = 'occupied';
    case Reserved = 'reserved';
    case Inactive = 'inactive';
}
