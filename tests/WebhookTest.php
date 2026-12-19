<?php

namespace SimpleSent\Laravel\Tests;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use SimpleSent\Laravel\Webhook;

class WebhookTest extends TestCase
{
    private const SECRET = 'whsec_MfKQ9r8GKYqrTwjUPD8ILPZIo2LaLaSw'; // base64 of 24 bytes
    private const BODY = '{"type":"email.bounced","data":{"email_id":"e1"}}';

    private function headers(string $id, int $ts, string $body = self::BODY): array
    {
        $sig = 'v1,'.base64_encode(hash_hmac('sha256', "$id.$ts.$body", base64_decode(substr(self::SECRET, 6)), true));

        return ['webhook-id' => $id, 'webhook-timestamp' => (string) $ts, 'webhook-signature' => "v1,bogus $sig"];
    }

    public function test_accepts_a_valid_signature(): void
    {
        $event = Webhook::verify(self::BODY, $this->headers('msg_1', 1000), self::SECRET, 1000);
        $this->assertSame('email.bounced', $event['type']);
    }

    public function test_rejects_a_changed_body(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Webhook::verify(self::BODY.' ', $this->headers('msg_1', 1000), self::SECRET, 1000);
    }

    public function test_rejects_an_old_timestamp(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Webhook::verify(self::BODY, $this->headers('msg_1', 1000), self::SECRET, 1000 + 301);
    }

    public function test_rejects_missing_headers(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Webhook::verify(self::BODY, [], self::SECRET, 1000);
    }
}
