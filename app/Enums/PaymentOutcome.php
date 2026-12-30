<?php

namespace App\Enums;

enum PaymentOutcome
{
    case Paid;
    case Failed;
    case Pending;
}
