<?php

/**
 * Get the channels the orders log writes to, without a LOG_ORDERS_STACK setting.
 *
 * @return list<string>
 */
function ordersLogChannels(): array
{
    unset($_SERVER['LOG_ORDERS_STACK'], $_ENV['LOG_ORDERS_STACK']);

    return (require config_path('logging.php'))['channels']['orders']['channels'];
}

afterEach(function () {
    unset($_SERVER['LARAVEL_CLOUD']);
});

it('writes the orders log to its own file', function () {
    expect(ordersLogChannels())->toBe(['orders_file']);
});

it('writes the orders log to the main log on Laravel Cloud, where files are lost', function () {
    $_SERVER['LARAVEL_CLOUD'] = '1';

    expect(ordersLogChannels())->toBe([config('logging.default')]);
});
