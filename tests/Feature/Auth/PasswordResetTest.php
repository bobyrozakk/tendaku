<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Livewire\Volt\Volt;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_reset_password_link_screen_can_be_rendered(): void
    {
        $response = $this->get('/forgot-password');

        $response
            ->assertSeeVolt('pages.auth.forgot-password')
            ->assertStatus(200);
    }

    public function test_reset_password_link_can_be_requested(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        Volt::test('pages.auth.forgot-password')
            ->set('email', $user->email)
            ->call('sendPasswordResetLink');

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_reset_password_screen_can_be_rendered(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        Volt::test('pages.auth.forgot-password')
            ->set('email', $user->email)
            ->call('sendPasswordResetLink');

        Notification::assertSentTo($user, ResetPassword::class, function ($notification) {
            $response = $this->get('/reset-password/'.$notification->token);

            $response
                ->assertSeeVolt('pages.auth.reset-password')
                ->assertStatus(200);

            return true;
        });
    }

    public function test_password_can_be_reset_with_valid_token(): void
    {
        Notification::fake();

        $user = User::factory()->create(['role' => 'vendor_admin']);

        Volt::test('pages.auth.forgot-password')
            ->set('email', $user->email)
            ->call('sendPasswordResetLink');

        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
            $component = Volt::test('pages.auth.reset-password', ['token' => $notification->token])
                ->set('email', $user->email)
                ->set('password', 'new-password')
                ->set('password_confirmation', 'new-password');

            $component->call('resetPassword');

            $component
                ->assertRedirect('/login')
                ->assertHasNoErrors();

            $this->assertTrue(Hash::check('new-password', $user->fresh()->password));

            $login = Volt::test('pages.auth.login')
                ->set('form.email', $user->email)
                ->set('form.password', 'new-password');

            $login->call('login');

            $login
                ->assertHasNoErrors()
                ->assertRedirect(route('kasir.dashboard', absolute: false));

            $this->assertAuthenticatedAs($user);

            return true;
        });
    }

    public function test_reset_password_link_normalizes_uppercase_and_whitespace_email(): void
    {
        Notification::fake();

        $user = User::factory()->create(['email' => 'customer.tendaku@gmail.com']);

        Volt::test('pages.auth.forgot-password')
            ->set('email', '  CUSTOMER.TENDAKU@GMAIL.COM  ')
            ->call('sendPasswordResetLink')
            ->assertHasNoErrors();

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_forgot_password_shows_validation_error_instead_of_500_when_mail_transport_fails(): void
    {
        config([
            'mail.default' => 'brevo',
            'services.brevo.key' => '',
        ]);

        $user = User::factory()->create(['email' => 'gagal@gmail.com']);

        Volt::test('pages.auth.forgot-password')
            ->set('email', $user->email)
            ->call('sendPasswordResetLink')
            ->assertOk()
            ->assertHasErrors(['email']);
    }
}
