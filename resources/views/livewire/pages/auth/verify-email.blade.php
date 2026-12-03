<?php

use App\Livewire\Actions\Logout;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.guest')] class extends Component
{
    public ?string $errorMessage = null;
    public function mount(): void
    {
        $user = Auth::user();

        if (! $user || ! $user->hasVerifiedEmail()) {
            return;
        }

        $destination = app(\App\Services\Auth\AuthRedirectService::class)->getDestination($user, absolute: false);

        $intended = session('url.intended');

        if (
            $intended &&
            str_contains($intended, 'verify-email')
        ) {
            session()->forget('url.intended');
        }

        $redirectService = app(\App\Services\Auth\AuthRedirectService::class);
        $redirectService->clearInaccessibleIntendedDestination($user);

        $this->redirectIntended(
            default: $destination,
            navigate: false
        );
    }

    /**
     * Send an email verification notification to the user.
     */
    public function sendVerification(): void
    {
        $this->errorMessage = null;

        if (Auth::user()->hasVerifiedEmail()) {
            $user = Auth::user();

            $destination = app(\App\Services\Auth\AuthRedirectService::class)->getDestination($user, absolute: false);

            app(\App\Services\Auth\AuthRedirectService::class)->clearInaccessibleIntendedDestination($user);

            $this->redirectIntended(default: $destination, navigate: true);

            return;
        }

        try {
            Auth::user()->sendEmailVerificationNotification();
        } catch (Throwable $exception) {
            report($exception);

            Session::forget('status');
            $this->errorMessage = 'Gagal mengirim email verifikasi. Silakan coba beberapa saat lagi.';

            return;
        }

        Session::put('status', 'verification-link-sent');
    }

    /**
     * Log the current user out of the application.
     */
    public function logout(Logout $logout): void
    {
        $logout();

        $this->redirect(route('login', absolute: false), navigate: true);
    }
}; ?>

<div>
    <x-slot:heading>Cek emailmu</x-slot:heading>
    <x-slot:subheading>Kami sudah mengirim tautan verifikasi. Klik tautan itu untuk mengaktifkan akun sebelum mulai menyewa.</x-slot:subheading>

    @if ($errorMessage)
        <div role="alert" class="mb-6 rounded-lg border border-red-400/40 bg-red-500/20 px-4 py-3 text-sm text-white">
            {{ $errorMessage }}
        </div>
    @endif

    @if (session('error'))
        <div role="alert" class="mb-6 rounded-lg border border-red-400/40 bg-red-500/20 px-4 py-3 text-sm text-white">
            {{ session('error') }}
        </div>
    @endif

    @if (session('warning'))
        <div role="status" class="mb-6 rounded-lg border border-amber-300/40 bg-amber-500/20 px-4 py-3 text-sm text-white">
            {{ session('warning') }}
        </div>
    @endif

    @if (session('status'))
        <div role="status" class="mb-6 rounded-lg border border-white/20 bg-tendaku-avocado/20 px-4 py-3 text-sm text-white">
            {{ \App\Support\AuthStatusMessage::translate(session('status')) }}
        </div>
    @endif

    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <form wire:submit="sendVerification">
            @csrf
            <x-auth.button class="w-full sm:w-auto">Kirim ulang email</x-auth.button>
        </form>

        <button wire:click="logout"
                type="button"
                class="cursor-pointer rounded text-sm font-medium text-avocado-300 underline-offset-4 hover:text-avocado-200 hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-avocado-300">
            Kembali
        </button>
    </div>

    <p class="mt-8 text-sm text-white">Email belum masuk? Cek juga folder spam.</p>
</div>
