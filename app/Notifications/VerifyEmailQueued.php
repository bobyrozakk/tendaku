<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Support\Facades\Log;
use Throwable;

class VerifyEmailQueued extends VerifyEmail implements ShouldQueueAfterCommit
{
    use Queueable;

    /**
     * Jumlah percobaan ulang jika SMTP gagal.
     */
    public int $tries = 3;

    /**
     * Jeda (detik) antar percobaan ulang.
     *
     * @var array<int, int>
     */
    public array $backoff = [10, 30, 60];

    /**
     * Catat kegagalan akhir pengiriman email verifikasi untuk memudahkan diagnosa.
     */
    public function failed(Throwable $exception): void
    {
        $mailer = (string) config('mail.default');
        $transport = (string) config("mail.mailers.{$mailer}.transport", $mailer);

        Log::error('Gagal mengirim email verifikasi setelah percobaan queue habis.', [
            'mailer' => $mailer,
            'transport' => $transport,
            'host' => config("mail.mailers.{$mailer}.host"),
            'port' => config("mail.mailers.{$mailer}.port"),
            'exception' => $exception->getMessage(),
        ]);
    }
}
