<?php

use Illuminate\Auth\Events\PasswordReset;
use App\Support\AuthStatusMessage;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Volt\Component;

new #[Layout('layouts.guest')] class extends Component
{
    #[Locked]
    public string $token = '';
    public string $email = '';
    public string $password = '';
    public string $password_confirmation = '';

    /**
     * Mount the component.
     */
    public function mount(string $token): void
    {
        $this->token = $token;

        $this->email = Str::lower(trim((string) request()->string('email')));
    }

    /**
     * Reset the password for the given user.
     */
    public function resetPassword(): void
    {
        $this->email = Str::lower(trim($this->email));

        $this->validate([
            'token' => ['required'],
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string', 'confirmed', Rules\Password::defaults()],
        ]);

        // Here we will attempt to reset the user's password. If it is successful we
        // will update the password on an actual user model and persist it to the
        // database. Otherwise we will parse the error and return the response.
        $status = Password::reset(
            $this->only('email', 'password', 'password_confirmation', 'token'),
            function ($user) {
                $user->forceFill([
                    'password' => Hash::make($this->password),
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($user));
            }
        );

        // If the password was successfully reset, we will redirect the user back to
        // the application's home authenticated view. If there is an error we can
        // redirect them back to where they came from with their error message.
        if ($status != Password::PASSWORD_RESET) {
            $this->addError('email', AuthStatusMessage::translate($status));

            return;
        }

        Session::flash('status', AuthStatusMessage::translate($status));

        $this->redirectRoute('login', navigate: true);
    }
}; ?>

<div>
    <x-slot:heading>Buat password baru</x-slot:heading>
    <x-slot:subheading>Pilih password baru untuk akunmu.</x-slot:subheading>

    <form wire:submit="resetPassword" class="space-y-5">
        @csrf

        <input type="hidden" wire:model="token" name="token">

        <x-auth.field name="email" label="Email" type="email"
                      wire:model="email"
                      autocomplete="username" required autofocus />

        <x-auth.field name="password" label="Password baru" type="password"
                      wire:model="password"
                      autocomplete="new-password" hint="Minimal 8 karakter." required />

        <x-auth.field name="password_confirmation" label="Ulangi password baru" type="password"
                      wire:model="password_confirmation"
                      autocomplete="new-password" required />

        <x-auth.button class="w-full">Simpan password baru</x-auth.button>
    </form>
</div>

