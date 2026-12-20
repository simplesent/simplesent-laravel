<?php

namespace SimpleSent\Laravel\Tests;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Orchestra\Testbench\TestCase;
use SimpleSent\Laravel\SimpleSentServiceProvider;

class MailTest extends TestCase
{
    protected function getPackageProviders($app): array
    {
        return [SimpleSentServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('mail.default', 'simplesent');
        $app['config']->set('mail.mailers.simplesent', ['transport' => 'simplesent']);
        $app['config']->set('mail.from', ['address' => 'hello@acme.com', 'name' => 'Acme']);
        $app['config']->set('services.simplesent.key', 'ss_test_key');
        $app['config']->set('services.simplesent.webhook_secret', 'whsec_MfKQ9r8GKYqrTwjUPD8ILPZIo2LaLaSw');
    }

    public function test_sends_through_the_api(): void
    {
        Http::fake(['api.simplesent.com/*' => Http::response(['id' => 'em_1'], 200)]);

        Mail::html('<p>Hi</p>', fn ($m) => $m->to('a@example.com')->cc('b@example.com')->subject('Hello')->attachData('data', 'a.txt', ['mime' => 'text/plain']));

        Http::assertSent(function (Request $r) {
            $b = $r->data();

            return $r->url() === 'https://api.simplesent.com/v1/emails'
                && $r->hasHeader('Authorization', 'Bearer ss_test_key')
                && $r->hasHeader('idempotency-key')
                && $b['from'] === '"Acme" <hello@acme.com>'
                && $b['to'] === ['a@example.com']
                && $b['cc'] === ['b@example.com']
                && $b['subject'] === 'Hello'
                && $b['html'] === '<p>Hi</p>'
                && $b['attachments'][0]['filename'] === 'a.txt'
                && $b['attachments'][0]['content'] === base64_encode('data');
        });
    }

    public function test_template_headers_become_a_template_and_the_body_is_ignored(): void
    {
        Http::fake(['api.simplesent.com/*' => Http::response(['id' => 'em_1'], 200)]);

        Mail::html('ignored', function ($m) {
            $m->to('a@example.com')->subject('');
            $m->getHeaders()->addTextHeader('X-SimpleSent-Template', 'welcome');
            $m->getHeaders()->addTextHeader('X-SimpleSent-Variables', '{"NAME":"Ada"}');
            $m->getHeaders()->addTextHeader('X-Other', 'kept');
        });

        Http::assertSent(function (Request $r) {
            $b = $r->data();

            return $b['template'] === ['id' => 'welcome', 'variables' => ['NAME' => 'Ada']]
                && ! isset($b['html'], $b['text'], $b['subject'])
                && $b['headers'] === ['X-Other' => 'kept'];
        });
    }

    public function test_templates_are_managed_through_the_client(): void
    {
        Http::fake(['api.simplesent.com/*' => Http::response(['id' => 't1'], 200)]);
        $client = app(\SimpleSent\Laravel\SimpleSent::class);

        $client->createTemplate(['name' => 'Welcome', 'html' => '<p>{{{NAME}}}</p>']);
        $client->publishTemplate('welcome');
        $client->updateTemplate('a/b', ['subject' => null]);

        $seen = [];
        Http::assertSent(function (Request $r) use (&$seen) {
            $seen[] = $r->method().' '.substr($r->url(), strlen('https://api.simplesent.com/v1'));

            return true;
        });
        $this->assertSame(['POST /templates', 'POST /templates/welcome/publish', 'PATCH /templates/a%2Fb'], $seen);
    }

    public function test_an_api_error_throws(): void
    {
        Http::fake(['api.simplesent.com/*' => Http::response(['error' => ['code' => 'domain_not_verified', 'message' => 'Verify the domain']], 403)]);

        $this->expectExceptionMessage('Verify the domain');
        Mail::html('x', fn ($m) => $m->to('a@example.com')->subject('s'));
    }

    public function test_webhook_route_rejects_a_bad_signature(): void
    {
        $this->post('simplesent/webhook', ['type' => 'email.sent'])->assertStatus(400);
    }
}
