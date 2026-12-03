<?php

namespace App\Mail\Transport;

use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\MessageConverter;

/**
 * Transport email HTTPS melalui Brevo Transactional Email API v3.
 */
class BrevoTransport extends AbstractHttpMailTransport
{
    public function __construct(
        string $apiKey,
        string $baseUrl = 'https://api.brevo.com/v3',
        int $timeoutSeconds = 15,
    ) {
        parent::__construct($apiKey, $baseUrl, $timeoutSeconds);
    }

    protected function doSend(SentMessage $message): void
    {
        $this->ensureApiKey('Brevo');

        $email = MessageConverter::toEmail($message->getOriginalMessage());
        $envelope = $message->getEnvelope();

        $payload = [
            'sender' => $this->formatAddress($envelope->getSender()),
            'to' => array_map($this->formatAddress(...), $this->getRecipients($email, $envelope)),
            'subject' => (string) $email->getSubject(),
        ];

        if ($email->getCc() !== []) {
            $payload['cc'] = array_map($this->formatAddress(...), $email->getCc());
        }

        if ($email->getBcc() !== []) {
            $payload['bcc'] = array_map($this->formatAddress(...), $email->getBcc());
        }

        $replyTo = $email->getReplyTo();
        if ($replyTo !== []) {
            $payload['replyTo'] = $this->formatAddress($replyTo[0]);
        }

        $html = $email->getHtmlBody();
        if (is_string($html) && $html !== '') {
            $payload['htmlContent'] = $html;
        }

        $text = $email->getTextBody();
        if (is_string($text) && $text !== '') {
            $payload['textContent'] = $text;
        }

        $attachments = $this->extractAttachments($email);
        if ($attachments !== []) {
            $payload['attachment'] = array_map(
                static fn (array $item): array => [
                    'name' => $item['filename'],
                    'content' => $item['content'],
                ],
                $attachments,
            );
        }

        $result = $this->postJson(
            'Brevo',
            rtrim($this->baseUrl, '/').'/smtp/email',
            ['api-key' => $this->apiKey],
            $payload,
        );

        if (isset($result['messageId']) && is_string($result['messageId'])) {
            $message->setMessageId($result['messageId']);
        }
    }

    /**
     * Format satu objek alamat menjadi struktur `{email, name}` untuk Brevo API.
     *
     * @return array{email: string, name?: string}
     */
    protected function formatAddress(Address $address): array
    {
        $formatted = ['email' => $address->getAddress()];

        if ($address->getName() !== '') {
            $formatted['name'] = $address->getName();
        }

        return $formatted;
    }

    public function __toString(): string
    {
        return 'brevo';
    }
}
