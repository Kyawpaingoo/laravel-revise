<?php

namespace App\Enums;

enum ProductSort: string
{
    case Newest = 'newest';
    case PriceLowToHigh = 'price_asc';
    case PriceHighToLow = 'price_desc';
}
