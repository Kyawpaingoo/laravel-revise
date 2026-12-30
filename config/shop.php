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
    | The flat shipping price of every order, in pyas (100 pyas = 1 kyat).
    |
    */

    'shipping_cents' => (int) env('SHIPPING_CENTS', 0),

    /*
    |--------------------------------------------------------------------------
    | Store Time Zone
    |--------------------------------------------------------------------------
    |
    | Reports and date filters use days in this time zone. The frontend shows
    | dates in the same one (resources/js/lib/date.ts), so change both.
    |
    */

    'timezone' => 'Asia/Yangon',

    /*
    |--------------------------------------------------------------------------
    | Product Images
    |--------------------------------------------------------------------------
    |
    | The filesystem disk that stores product images. Use an object storage
    | disk where the server's own files do not survive a deploy.
    |
    */

    'images_disk' => env('PRODUCT_IMAGES_DISK', 'public'),

    /*
    |--------------------------------------------------------------------------
    | Low Stock
    |--------------------------------------------------------------------------
    |
    | The admin dashboard lists SKUs for sale with this much stock or less.
    |
    */

    'low_stock_threshold' => (int) env('LOW_STOCK_THRESHOLD', 5),

];
