<?php

namespace SimpleSent\Laravel;

use InvalidArgumentException;

class Webhook
{
    private const TOLERANCE_SECONDS = 300;

    /**
     * Verifies a webhook against the raw request body and returns the decoded event.
     *
     * @param array<string, string> $headers lower-case names, as Laravel's $request->headers gives them
     * @throws InvalidArgumentException when the signature, timestamp or body is bad
     */
    public static function verify(string $payload, array $headers, string $secret, ?int $now = null): array
    {
        $id = $headers['webhook-id'] ?? '';
        $timestamp = $headers['webhook-timestamp'] ?? '';
        $signatures = $headers['webhook-signature'] ?? '';
        if ($id === '' || $timestamp === '' || $signatures === '') {
            throw new InvalidArgumentException('Missing webhook-id, webhook-timestamp or webhook-signature header');
        }
        if (! ctype_digit($timestamp) || abs(($now ?? time()) - (int) $timestamp) > self::TOLERANCE_SECONDS) {
            throw new InvalidArgumentException('Timestamp is too old or too far in the future');
        }
        $key = base64_decode(preg_replace('/^whsec_/', '', $secret), true);
        if ($key === false || $key === '') {
            throw new InvalidArgumentException('The webhook secret is not valid. It starts with whsec_');
        }

        $expected = 'v1,'.base64_encode(hash_hmac('sha256', "$id.$timestamp.$payload", $key, true));
        $ok = false;
        foreach (explode(' ', $signatures) as $signature) {
            $ok = hash_equals($expected, $signature) || $ok;
        }
        if (! $ok) {
            throw new InvalidArgumentException('Signature does not match');
        }

        $event = json_decode($payload, true);
        if (! is_array($event)) {
            throw new InvalidArgumentException('Payload is not JSON');
        }

        return $event;
    }
}
