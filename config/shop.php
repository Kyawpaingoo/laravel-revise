<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Unpaid Orders
    |--------------------------------------------------------------------------
    |
    | Orders that are still unpaid after this many minutes expire, and their
    | reserved stock is released.
    |
    */

    'payment_expires_minutes' => (int) env('PAYMENT_EXPIRES_MINUTES', 30),

    /*
    |--------------------------------------------------------------------------
    | Shipping
    |--------------------------------------------------------------------------
    |
    | The flat shipping price of every order, in satang.
    |
    */

    'shipping_cents' => (int) env('SHIPPING_CENTS', 0),

];
