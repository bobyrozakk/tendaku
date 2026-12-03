<?php

namespace App\Mail\Transport;

use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mime\MessageConverter;

/**
 * Transport email HTTPS melalui Resend REST API tanpa ketergantungan SDK tambahan.
 */
class ResendHttpTransport extends AbstractHttpMailTransport
{
    public function __construct(
        string $apiKey,
        string $baseUrl = 'https://api.resend.com',
        int $timeoutSeconds = 15,
    ) {
        parent::__construct($apiKey, $baseUrl, $timeoutSeconds);
    }

    protected function doSend(SentMessage $message): void
    {
        $this->ensureApiKey('Resend');

        $email = MessageConverter::toEmail($message->getOriginalMessage());
        $envelope = $message->getEnvelope();

        $payload = [
            'from' => $envelope->getSender()->toString(),
            'to' => $this->stringifyAddresses($this->getRecipients($email, $envelope)),
            'subject' => (string) $email->getSubject(),
        ];

        if ($email->getCc() !== []) {
            $payload['cc'] = $this->stringifyAddresses($email->getCc());
        }

        if ($email->getBcc() !== []) {
            $payload['bcc'] = $this->stringifyAddresses($email->getBcc());
        }

        if ($email->getReplyTo() !== []) {
            $payload['reply_to'] = $this->stringifyAddresses($email->getReplyTo());
        }

        $html = $email->getHtmlBody();
        if (is_string($html) && $html !== '') {
            $payload['html'] = $html;
        }

        $text = $email->getTextBody();
        if (is_string($text) && $text !== '') {
            $payload['text'] = $text;
        }

        $attachments = $this->extractAttachments($email);
        if ($attachments !== []) {
            $payload['attachments'] = array_map(
                static fn (array $item): array => array_filter([
                    'filename' => $item['filename'],
                    'content' => $item['content'],
                    'content_type' => $item['content_type'],
                    'content_id' => $item['content_id'] ?? null,
                ], static fn (mixed $value): bool => $value !== null),
                $attachments,
            );
        }

        $result = $this->postJson(
            'Resend',
            rtrim($this->baseUrl, '/').'/emails',
            ['Authorization' => 'Bearer '.$this->apiKey],
            $payload,
        );

        if (isset($result['id']) && is_string($result['id'])) {
            $message->setMessageId($result['id']);
        }
    }

    public function __toString(): string
    {
        return 'resend';
    }
}
