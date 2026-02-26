<?php

namespace App\Enums;

enum OrderStatusEnum: string
{
    case Open = 'open';
    case Closed = 'closed';
    case Reserved = 'reserved';
}
