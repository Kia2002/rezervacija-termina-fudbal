<?php

namespace App\Enums;

enum ReservationStatus: string
{
    case Active = 'active';
    case Finished = 'finished';
    case Cancelled = 'cancelled';
}
