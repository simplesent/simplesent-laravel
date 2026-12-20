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
     * To send a published template, pass 'template' => ['id' => 'alias-or-id', 'variables' => [...]] instead of html and text.
     *
     * @param array<string, mixed> $email from, to, subject, html/text or template, cc, bcc, reply_to, headers, attachments, tags
     */
    public function send(array $email, ?string $idempotencyKey = null): array
    {
        return $this->request('POST', '/emails', $email, $idempotencyKey ?? 'laravel_'.bin2hex(random_bytes(16))) ?? [];
    }

    /**
     * Keys: name, html (required); alias, from, subject, reply_to, preview_text, text, variables.
     * A new template is a draft: publish it before sending with it.
     *
     * @param array<string, mixed> $template
     */
    public function createTemplate(array $template): array
    {
        return $this->request('POST', '/templates', $template) ?? [];
    }

    public function getTemplate(string $idOrAlias): array
    {
        return $this->request('GET', '/templates/'.rawurlencode($idOrAlias)) ?? [];
    }

    /** Without html and text. */
    public function listTemplates(): array
    {
        return $this->request('GET', '/templates') ?? [];
    }

    /** Changes the draft. Sends keep using the published version until you publish again. */
    public function updateTemplate(string $idOrAlias, array $change): array
    {
        return $this->request('PATCH', '/templates/'.rawurlencode($idOrAlias), $change) ?? [];
    }

    public function publishTemplate(string $idOrAlias): array
    {
        return $this->request('POST', '/templates/'.rawurlencode($idOrAlias).'/publish') ?? [];
    }

    public function duplicateTemplate(string $idOrAlias): array
    {
        return $this->request('POST', '/templates/'.rawurlencode($idOrAlias).'/duplicate') ?? [];
    }

    public function deleteTemplate(string $idOrAlias): void
    {
        $this->request('DELETE', '/templates/'.rawurlencode($idOrAlias));
    }

    private function request(string $method, string $path, ?array $body = null, ?string $idempotencyKey = null): ?array
    {
        $request = Http::withToken($this->key)
            ->baseUrl(rtrim($this->baseUrl, '/').'/v1')
            ->timeout(30)
            ->retry(2, 500, fn ($e) => $e instanceof ConnectionException
                || ($e instanceof RequestException && ($e->response->status() >= 500 || $e->response->status() === 429)), throw: false);
        if ($idempotencyKey !== null) {
            $request = $request->withHeaders(['idempotency-key' => $idempotencyKey]);
        }

        return $request->send($method, $path, $body === null ? [] : ['json' => $body])->throw()->json();
    }
}
