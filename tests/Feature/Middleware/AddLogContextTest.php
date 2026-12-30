<?php

use Illuminate\Support\Facades\Context;

it('gives each request its own ID in the log context', function () {
    $this->get(route('home'))->assertOk();
    $first = Context::get('request_id');

    $this->get(route('home'))->assertOk();

    expect($first)->toBeUuid()
        ->and(Context::get('request_id'))->toBeUuid()->not->toBe($first);
});
