<?php

use App\Support\Money;

it('formats pyas as kyat, with decimals only when there are any', function (int $cents, string $formatted) {
    expect(Money::format($cents))->toBe($formatted);
})->with([
    'zero' => [0, '0 Ks'],
    'whole kyat' => [3900000, '39,000 Ks'],
    'with pyas' => [139050, '1,390.50 Ks'],
]);
