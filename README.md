# simplesent/laravel

[SimpleSent](https://simplesent.com) mail driver, facade and webhooks for Laravel 11, 12 and 13. PHP 8.2+.

```sh
composer require simplesent/laravel
```

## Set up

`.env`:

```ini
SIMPLESENT_API_KEY=ss_...
MAIL_MAILER=simplesent
MAIL_FROM_ADDRESS=hello@acme.com
MAIL_FROM_NAME=Acme
```

`config/services.php`:

```php
'simplesent' => [
    'key' => env('SIMPLESENT_API_KEY'),
    'webhook_secret' => env('SIMPLESENT_WEBHOOK_SECRET'),
],
```

`config/mail.php`, inside `mailers`:

```php
'simplesent' => ['transport' => 'simplesent'],
```

The sending domain must be verified in SimpleSent.

## Send

Mailables, notifications and `Mail::` all work as usual.

```php
Mail::to($request->user())->send(new OrderShipped($order));
```

Attachments, inline images (CID), cc, bcc, reply-to and custom headers are passed through.
`Envelope(tags: [...])` and `metadata` become SimpleSent tags. After sending, the message has an `X-SimpleSent-Email-Id` header.

To call the API directly:

```php
use SimpleSent\Laravel\Facades\SimpleSent;

$email = SimpleSent::send([
    'from' => 'Acme <hello@acme.com>',
    'to' => ['customer@example.com'],
    'subject' => 'Your invoice',
    'html' => '<p>Invoice attached.</p>',
]);
$email['id'];
```

Sends are retried on network errors, `429` and `5xx`. Retries are safe: every send carries an idempotency key.
An API error throws (`Illuminate\Http\Client\RequestException` from the facade, a mailer `TransportException` from `Mail::`).

## Webhooks

Set `SIMPLESENT_WEBHOOK_SECRET` (starts with `whsec_`) and add `https://your-app.com/simplesent/webhook` in SimpleSent.
The route checks the signature, so it needs no CSRF exception. Listen for the event:

```php
use SimpleSent\Laravel\Events\WebhookReceived;

Event::listen(function (WebhookReceived $event) {
    if ($event->payload['type'] === 'email.bounced') {
        // $event->payload['data']['to']
    }
});
```

## Test

```sh
composer install && composer test
```
