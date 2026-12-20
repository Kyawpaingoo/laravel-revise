<?php

it('serves the API docs in the local environment', function () {
    $this->app['env'] = 'local';

    $this->get(route('scramble.docs.ui'))->assertOk();
    $this->getJson(route('scramble.docs.document'))
        ->assertOk()
        ->assertJsonPath('paths./tokens.post.security', []);
});

it('returns 403 for the API docs outside the local environment', function () {
    $this->app['env'] = 'production';

    $this->get(route('scramble.docs.ui'))->assertForbidden();
    $this->getJson(route('scramble.docs.document'))->assertForbidden();
});
