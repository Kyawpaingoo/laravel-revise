<?php

it('serves the API docs to guests in any environment', function (string $environment) {
    $this->app['env'] = $environment;

    $this->assertGuest();

    $this->get(route('scramble.docs.ui'))->assertOk();
    $this->getJson(route('scramble.docs.document'))
        ->assertOk()
        ->assertJsonPath('paths./tokens.post.security', []);
})->with(['local', 'production']);
