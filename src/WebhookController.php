<?php

namespace SimpleSent\Laravel;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use InvalidArgumentException;
use SimpleSent\Laravel\Events\WebhookReceived;

class WebhookController
{
    public function __invoke(Request $request): Response
    {
        $headers = array_map(fn ($v) => $v[0], $request->headers->all());

        try {
            $event = Webhook::verify($request->getContent(), $headers, (string) config('services.simplesent.webhook_secret'));
        } catch (InvalidArgumentException $e) {
            return response($e->getMessage(), 400);
        }

        event(new WebhookReceived($event));

        return response('', 204);
    }
}
