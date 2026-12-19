<?php

namespace SimpleSent\Laravel;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class SimpleSent
{
    public function __construct(private string $key, private string $baseUrl = 'https://api.simplesent.com')
    {
        if ($key === '') {
            throw new RuntimeException('SimpleSent needs an API key: set SIMPLESENT_API_KEY in .env');
        }
    }

    /**
     * POST /v1/emails. Returns the response body, e.g. ['id' => '...']. Throws on an API error.
     * Retried on network errors, 429 and 5xx: safe because every send carries an idempotency key.
     *
     * @param array<string, mixed> $email from, to, subject, html/text, cc, bcc, reply_to, headers, attachments, tags
     */
    public function send(array $email, ?string $idempotencyKey = null): array
    {
        return Http::withToken($this->key)
            ->baseUrl(rtrim($this->baseUrl, '/').'/v1')
            ->withHeaders(['idempotency-key' => $idempotencyKey ?? 'laravel_'.bin2hex(random_bytes(16))])
            ->timeout(30)
            ->retry(2, 500, fn ($e) => $e instanceof ConnectionException
                || ($e instanceof RequestException && ($e->response->status() >= 500 || $e->response->status() === 429)), throw: false)
            ->post('/emails', $email)
            ->throw()
            ->json();
    }
}
