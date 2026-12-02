@if (session('status'))
    <div
        role="status"
        class="mb-6 rounded-lg border border-white/20 bg-tendaku-avocado/20 px-4 py-3 text-sm text-white"
    >
        {{ \App\Support\AuthStatusMessage::translate(session('status')) }}
    </div>
@endif

<form wire:submit="login" class="space-y-5">
    @csrf

    <x-auth.field
        name="form.email"
        label="Email"
        type="email"
        wire:model="form.email"
        placeholder="nama@gmail.com"
        autocomplete="username"
        required
        autofocus
    />

    <x-auth.field
        name="form.password"
        label="Password"
        type="password"
        wire:model="form.password"
        autocomplete="current-password"
        required
    >
        @if (($showForgotPassword ?? true) && Route::has('password.request'))
            <x-slot:aside>
                <a
                    href="{{ route('password.request') }}"
                    wire:navigate
                    class="rounded font-medium text-avocado-300 underline-offset-4 hover:text-avocado-200 hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-avocado-300"
                >
                    Lupa password?
                </a>
            </x-slot:aside>
        @endif
    </x-auth.field>

    <label
        for="remember_me"
        class="flex items-center gap-2.5 text-sm text-white"
    >
        <input
            wire:model="form.remember"
            id="remember_me"
            name="remember"
            type="checkbox"
            class="h-4 w-4 rounded border-tendaku-brown/15 text-avocado-300 focus:ring-2 focus:ring-avocado-300"
        >

        Tetap masuk di perangkat ini
    </label>

    <x-auth.button class="w-full">
        Masuk
    </x-auth.button>
</form>

@if ($showGoogleLogin ?? true)
    @include('livewire.pages.auth.partials.google-auth-button', [
        'label' => 'Masuk dengan Google',
    ])
@endif

@if ($showRegisterLink ?? true)
    <p     class="mt-8 text-sm text-white/80">
        Belum punya akun?
        <a
            href="{{ route('register') }}"
            wire:navigate
            class="font-semibold text-avocado-300 underline-offset-4 hover:text-avocado-200 hover:underline"
        >
            Daftar
        </a>
    </p>
@endif
