<?php

namespace SimpleSent\Laravel\Events;

/** Dispatched for every verified webhook. `$payload['type']` is e.g. `email.bounced`. */
class WebhookReceived
{
    /** @param array<string, mixed> $payload */
    public function __construct(public array $payload)
    {
    }
}
