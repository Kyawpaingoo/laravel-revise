<?php

namespace App\Http\Controllers\Auth;

use App\Actions\Auth\AuthenticateGoogleUser;
use App\Exceptions\GoogleAuthenticationException;
use App\Http\Controllers\Controller;
use GuzzleHttp\Exception\RequestException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Laravel\Fortify\Contracts\LoginResponse;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;
use Symfony\Component\HttpFoundation\Response;

class GoogleController extends Controller
{
    /**
     * Send the user to Google's consent screen.
     */
    public function redirect(): Response
    {
        return Socialite::driver('google')->redirect();
    }

    /**
     * Log the user in with the account Google sends back.
     */
    public function callback(Request $request, AuthenticateGoogleUser $authenticateGoogleUser): Response
    {
        if ($request->filled('error')) {
            return $this->failed(__('Google sign-in was cancelled.'), 'denied');
        }

        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (InvalidStateException|RequestException $exception) {
            return $this->failed(__('Google sign-in failed. Please try again.'), $exception::class);
        }

        try {
            $user = $authenticateGoogleUser->handle($googleUser);
        } catch (GoogleAuthenticationException $exception) {
            return $this->failed($exception->getMessage(), 'rejected');
        }

        Auth::login($user, remember: true);

        $request->session()->regenerate();

        return app(LoginResponse::class)->toResponse($request);
    }

    /**
     * Return to the login page with an error, logging why without any tokens or personal data.
     */
    protected function failed(string $message, string $reason): RedirectResponse
    {
        Log::warning('Google sign-in failed.', ['reason' => $reason]);

        return to_route('login')->with('error', $message);
    }
}
