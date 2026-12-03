<?php

namespace App\Mail\Transport;

use Illuminate\Support\Facades\Http;
use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Throwable;

/**
 * Basis transport email berbasis HTTP API untuk environment yang memblokir port SMTP.
 */
abstract class AbstractHttpMailTransport extends AbstractTransport
{
    public function __construct(
        protected string $apiKey,
        protected string $baseUrl,
        protected int $timeoutSeconds = 15,
    ) {
        parent::__construct();
    }

    /**
     * Pastikan API key tersedia sebelum mengirim request ke provider.
     *
     * @throws TransportException
     */
    protected function ensureApiKey(string $provider): void
    {
        if (trim($this->apiKey) === '') {
            throw new TransportException("{$provider} API key belum dikonfigurasi.");
        }
    }

    /**
     * Ambil penerima utama (`To`) dari envelope tanpa menyertakan CC atau BCC.
     *
     * @return array<int, Address>
     */
    protected function getRecipients(Email $email, Envelope $envelope): array
    {
        $excluded = array_merge($email->getCc(), $email->getBcc());

        return array_values(array_filter(
            $envelope->getRecipients(),
            static fn (Address $address): bool => ! in_array($address, $excluded, true),
        ));
    }

    /**
     * Konversi lampiran MIME menjadi array base64 yang siap dikirim via JSON API.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function extractAttachments(Email $email): array
    {
        $attachments = [];

        foreach ($email->getAttachments() as $attachment) {
            $headers = $attachment->getPreparedHeaders();
            $contentType = $headers->get('Content-Type')?->getBody() ?? 'application/octet-stream';
            $disposition = $headers->getHeaderBody('Content-Disposition');
            $filename = $headers->getHeaderParameter('Content-Disposition', 'filename') ?? 'attachment';

            $item = [
                'filename' => (string) $filename,
                'content' => base64_encode($attachment->getBody()),
                'content_type' => (string) $contentType,
            ];

            if ($disposition === 'inline') {
                $item['content_id'] = $attachment->hasContentId() ? $attachment->getContentId() : (string) $filename;
            }

            $attachments[] = $item;
        }

        return $attachments;
    }

    /**
     * Kirim payload JSON ke endpoint HTTP mail provider dan kembalikan respons array.
     *
     * @param  array<string, string>  $headers
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     *
     * @throws TransportException
     */
    protected function postJson(string $provider, string $url, array $headers, array $payload): array
    {
        try {
            $response = Http::withHeaders($headers)
                ->acceptJson()
                ->asJson()
                ->timeout($this->timeoutSeconds)
                ->post($url, $payload);
        } catch (Throwable $exception) {
            throw new TransportException(
                sprintf('Permintaan ke %s API gagal: %s', $provider, $exception->getMessage()),
                is_int($exception->getCode()) ? $exception->getCode() : 0,
                $exception,
            );
        }

        if (! $response->successful()) {
            $body = $response->json();
            $detail = is_array($body)
                ? (string) ($body['message'] ?? $body['error'] ?? $response->body())
                : $response->body();

            throw new TransportException(
                sprintf('%s API merespons HTTP %d: %s', $provider, $response->status(), mb_substr(trim($detail), 0, 300)),
                $response->status(),
            );
        }

        $decoded = $response->json();

        return is_array($decoded) ? $decoded : [];
    }
}
