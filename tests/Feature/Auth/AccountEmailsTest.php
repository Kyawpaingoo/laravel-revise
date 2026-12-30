<?php

use App\Models\User;
use App\Notifications\Auth\ResetPassword;
use App\Notifications\Auth\VerifyEmail;
use App\Notifications\Welcome;
use Illuminate\Auth\Events\Verified;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Notifications\SendQueuedNotifications;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\URL;

it('welcomes customers when they verify their email address', function () {
    Notification::fake();
    $user = User::factory()->unverified()->create();
    $url = URL::temporarySignedRoute('verification.verify', now()->addHour(), [
        'id' => $user->id,
        'hash' => sha1($user->email),
    ]);

    $this->actingAs($user)->get($url);
    $this->get($url);

    Notification::assertSentToTimes($user, Welcome::class, 1);
    expect((string) (new Welcome)->toMail($user)->render())->toContain(route('products.index'));
});

it('does not welcome admins', function () {
    Notification::fake();

    event(new Verified(User::factory()->admin()->create()));

    Notification::assertNothingSent();
});

it('queues account emails with retries and encrypts reset tokens', function () {
    Queue::fake();
    $user = User::factory()->unverified()->create();

    $user->sendEmailVerificationNotification();
    Password::sendResetLink(['email' => $user->email]);

    Queue::assertPushed(SendQueuedNotifications::class, 2);
    Queue::assertPushed(fn (SendQueuedNotifications $job): bool => $job->notification instanceof VerifyEmail
        && $job->tries === 5
        && $job->backoff() === [30, 60, 300, 900]);
    Queue::assertPushed(fn (SendQueuedNotifications $job): bool => $job->notification instanceof ResetPassword
        && $job->shouldBeEncrypted);
    expect(is_a(ResetPassword::class, ShouldBeEncrypted::class, true))->toBeTrue();
});
