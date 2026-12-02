<?php

namespace App\Support;

class AuthStatusMessage
{
    private const MESSAGES = [
        'passwords.sent' => 'Tautan reset password sudah dikirim ke email kamu.',
        'passwords.reset' => 'Password berhasil diubah. Silakan masuk dengan password baru.',
        'passwords.throttled' => 'Mohon tunggu sebentar sebelum mencoba lagi.',
        'passwords.token' => 'Tautan reset password tidak valid atau sudah kedaluwarsa.',
        'passwords.user' => 'Kami tidak menemukan akun dengan email tersebut.',
        'verification-link-sent' => 'Tautan verifikasi baru sudah dikirim ke email yang kamu daftarkan.',

        'We have emailed your password reset link.' => 'Tautan reset password sudah dikirim ke email kamu.',
        'Your password has been reset.' => 'Password berhasil diubah. Silakan masuk dengan password baru.',
        'Please wait before retrying.' => 'Mohon tunggu sebentar sebelum mencoba lagi.',
        'This password reset token is invalid.' => 'Tautan reset password tidak valid atau sudah kedaluwarsa.',
        "We can't find a user with that email address." => 'Kami tidak menemukan akun dengan email tersebut.',
        'A fresh verification link has been sent to your email address.' => 'Tautan verifikasi baru sudah dikirim ke email yang kamu daftarkan.',
    ];

    public static function translate(?string $status): ?string
    {
        if ($status === null || $status === '') {
            return $status;
        }

        return self::MESSAGES[$status] ?? $status;
    }
}
