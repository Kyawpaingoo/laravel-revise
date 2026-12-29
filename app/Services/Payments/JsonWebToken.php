<?php

namespace App\Services\Payments;

use JsonException;
use UnexpectedValueException;

/**
 * Signs and verifies HS256 JSON Web Tokens.
 */
final readonly class JsonWebToken
{
    public function __construct(#[\SensitiveParameter] private string $secret) {}

    /**
     * @param  array<string, mixed>  $claims
     */
    public function encode(array $claims): string
    {
        $message = $this->base64UrlEncode(json_encode(['alg' => 'HS256', 'typ' => 'JWT'], JSON_THROW_ON_ERROR))
            .'.'.$this->base64UrlEncode(json_encode($claims, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

        return $message.'.'.$this->sign($message);
    }

    /**
     * Get the claims of a token, after checking its signature.
     *
     * @return array<string, mixed>
     *
     * @throws UnexpectedValueException
     */
    public function decode(string $token): array
    {
        $parts = explode('.', $token);

        if (count($parts) !== 3) {
            throw new UnexpectedValueException('The token is malformed.');
        }

        [$header, $claims, $signature] = $parts;

        if (! hash_equals($this->sign($header.'.'.$claims), rtrim($signature, '='))) {
            throw new UnexpectedValueException('The token signature is invalid.');
        }

        if (($this->jsonDecode($header)['alg'] ?? null) !== 'HS256') {
            throw new UnexpectedValueException('The token algorithm is not supported.');
        }

        return $this->jsonDecode($claims);
    }

    private function sign(string $message): string
    {
        return $this->base64UrlEncode(hash_hmac('sha256', $message, $this->secret, binary: true));
    }

    private function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    /**
     * @return array<string, mixed>
     *
     * @throws UnexpectedValueException
     */
    private function jsonDecode(string $part): array
    {
        try {
            $data = json_decode((string) base64_decode(strtr($part, '-_', '+/')), true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new UnexpectedValueException('The token does not contain JSON.', previous: $exception);
        }

        if (! is_array($data)) {
            throw new UnexpectedValueException('The token does not contain an object.');
        }

        return $data;
    }
}
