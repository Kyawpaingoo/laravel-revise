<?php

use App\Models\User;
use App\Policies\UserPolicy;

function makeUserWithId(int $id): User
{
    $user = new User;
    $user->id = $id;

    return $user;
}

test('any user may list, view, and create users', function () {
    $policy = new UserPolicy;
    $actor = makeUserWithId(1);
    $other = makeUserWithId(2);

    expect($policy->viewAny($actor))->toBeTrue()
        ->and($policy->view($actor, $other))->toBeTrue()
        ->and($policy->create($actor))->toBeTrue();
});

test('a user may update and delete only themselves', function (int $targetId, bool $allowed) {
    $policy = new UserPolicy;
    $actor = makeUserWithId(1);
    $target = makeUserWithId($targetId);

    expect($policy->update($actor, $target))->toBe($allowed)
        ->and($policy->delete($actor, $target))->toBe($allowed);
})->with([
    'themselves' => [1, true],
    'another user' => [2, false],
]);
