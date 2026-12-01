<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;

class VerifyEmailQueued extends VerifyEmail implements ShouldQueue
{
    use Queueable;

    /**
     * Jumlah percobaan ulang jika SMTP gagal.
     */
    public int $tries = 3;

    /**
     * Jeda (detik) antar percobaan ulang.
     */
    public int $backoff = 60;
}
