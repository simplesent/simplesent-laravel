<?php

namespace SimpleSent\Laravel;

use Illuminate\Http\Client\RequestException;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Header\MetadataHeader;
use Symfony\Component\Mime\Header\TagHeader;
use Symfony\Component\Mime\MessageConverter;

class SimpleSentTransport extends AbstractTransport
{
    /** Headers the API builds itself. */
    private const SKIP = ['from', 'to', 'cc', 'bcc', 'reply-to', 'subject', 'date', 'message-id', 'mime-version', 'content-type', 'content-transfer-encoding'];

    public function __construct(private SimpleSent $client)
    {
        parent::__construct();
    }

    protected function doSend(SentMessage $message): void
    {
        $email = MessageConverter::toEmail($message->getOriginalMessage());
        $addresses = fn (array $list) => array_map(fn (Address $a) => $a->toString(), $list);

        $headers = [];
        $tags = [];
        $template = $email->getHeaders()->has('X-SimpleSent-Template') ? trim($email->getHeaders()->get('X-SimpleSent-Template')->getBodyAsString()) : '';
        $variables = $email->getHeaders()->has('X-SimpleSent-Variables') ? json_decode($email->getHeaders()->get('X-SimpleSent-Variables')->getBodyAsString(), true) : null;
        if ($variables !== null && ! is_array($variables)) {
            throw new TransportException('SimpleSent: X-SimpleSent-Variables must be a JSON object');
        }
        foreach ($email->getHeaders()->all() as $header) {
            if ($header instanceof TagHeader) {
                $tags[] = ['name' => 'tag', 'value' => $header->getValue()];
            } elseif ($header instanceof MetadataHeader) {
                $tags[] = ['name' => $header->getKey(), 'value' => $header->getValue()];
            } elseif (! in_array(strtolower($header->getName()), self::SKIP, true) && ! str_starts_with(strtolower($header->getName()), 'x-simplesent-')) {
                $headers[$header->getName()] = $header->getBodyAsString();
            }
        }

        $attachments = array_map(fn ($part) => array_filter([
            'filename' => $part->getPreparedHeaders()->getHeaderParameter('Content-Disposition', 'filename') ?? 'attachment',
            'content' => base64_encode($part->getBody()),
            'content_type' => $part->getMediaType().'/'.$part->getMediaSubtype(),
            'content_id' => $part->getPreparedHeaders()->has('Content-Id') ? trim($part->getPreparedHeaders()->get('Content-Id')->getBodyAsString(), '<>') : null,
        ]), $email->getAttachments());

        $payload = array_filter([
            'from' => $email->getFrom()[0]->toString(),
            'to' => $addresses($email->getTo()),
            'cc' => $addresses($email->getCc()),
            'bcc' => $addresses($email->getBcc()),
            'reply_to' => $addresses($email->getReplyTo()),
            'subject' => $email->getSubject() ?? '',
            // With a template its html and text are used, and the message's own body is ignored.
            'html' => $template === '' ? $email->getHtmlBody() : null,
            'text' => $template === '' ? $email->getTextBody() : null,
            'template' => $template === '' ? null : array_filter(['id' => $template, 'variables' => $variables]),
            'headers' => $headers,
            'attachments' => $attachments,
            'tags' => $tags,
        ]);

        try {
            $response = $this->client->send($payload, $message->getMessageId());
        } catch (RequestException $e) {
            throw new TransportException('SimpleSent: '.($e->response->json('error.message') ?? $e->getMessage()), $e->response->status(), $e);
        }

        $message->getOriginalMessage()->getHeaders()->addTextHeader('X-SimpleSent-Email-Id', $response['id'] ?? '');
    }

    public function __toString(): string
    {
        return 'simplesent';
    }
}
