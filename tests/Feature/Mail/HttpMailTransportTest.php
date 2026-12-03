<?php

namespace Tests\Feature\Mail;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\TestCase;

class HttpMailTransportTest extends TestCase
{
    public function test_brevo_transport_sends_transactional_email_via_https_api(): void
    {
        config([
            'mail.default' => 'brevo',
            'mail.from.address' => 'admintendaku@gmail.com',
            'mail.from.name' => 'Tendaku',
            'services.brevo.key' => 'test-brevo-key',
            'services.brevo.base_url' => 'https://api.brevo.com/v3',
        ]);

        Http::fake([
            'api.brevo.com/*' => Http::response(['messageId' => '<brevo-123@brevo.com>'], 201),
        ]);

        Mail::raw('Isi email verifikasi', function ($message): void {
            $message->to('penyewa@gmail.com', 'Penyewa')
                ->subject('Verifikasi Email');
        });

        Http::assertSent(function (Request $request): bool {
            return $request->url() === 'https://api.brevo.com/v3/smtp/email'
                && $request->header('api-key') === ['test-brevo-key']
                && $request['sender']['email'] === 'admintendaku@gmail.com'
                && $request['to'][0]['email'] === 'penyewa@gmail.com'
                && $request['subject'] === 'Verifikasi Email'
                && str_contains((string) ($request['textContent'] ?? ''), 'Isi email verifikasi');
        });
    }

    public function test_resend_transport_sends_email_via_https_api(): void
    {
        config([
            'mail.default' => 'resend',
            'mail.from.address' => 'noreply@tendaku.app',
            'mail.from.name' => 'Tendaku',
            'services.resend.key' => 'test-resend-key',
            'services.resend.base_url' => 'https://api.resend.com',
        ]);

        Http::fake([
            'api.resend.com/*' => Http::response(['id' => 're_12345'], 200),
        ]);

        Mail::raw('Reset password', function ($message): void {
            $message->to('penyewa@gmail.com')
                ->subject('Reset Password');
        });

        Http::assertSent(function (Request $request): bool {
            return $request->url() === 'https://api.resend.com/emails'
                && $request->hasHeader('Authorization', 'Bearer test-resend-key')
                && $request['to'] === ['penyewa@gmail.com']
                && $request['subject'] === 'Reset Password'
                && str_contains((string) ($request['text'] ?? ''), 'Reset password');
        });
    }

    public function test_brevo_transport_throws_exception_when_api_key_is_missing(): void
    {
        config([
            'mail.default' => 'brevo',
            'services.brevo.key' => '',
        ]);

        $this->expectException(TransportException::class);

        Mail::raw('Tes', function ($message): void {
            $message->to('penyewa@gmail.com')->subject('Tes');
        });
    }

    public function test_brevo_transport_throws_exception_when_api_returns_error(): void
    {
        config([
            'mail.default' => 'brevo',
            'services.brevo.key' => 'invalid-key',
            'services.brevo.base_url' => 'https://api.brevo.com/v3',
        ]);

        Http::fake([
            'api.brevo.com/*' => Http::response(['message' => 'Key not found'], 401),
        ]);

        $this->expectException(TransportException::class);

        Mail::raw('Tes', function ($message): void {
            $message->to('penyewa@gmail.com')->subject('Tes');
        });
    }
}
