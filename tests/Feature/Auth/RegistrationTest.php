<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
    }

    public function test_new_users_can_register(): void
    {
        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'telephone' => '+22670123456',
            'canal_notification' => 'whatsapp',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $response->assertRedirect(route('account.pending', absolute: false));
        $this->assertGuest();
        $this->assertDatabaseHas('users', [
            'email' => 'test@example.com',
            'telephone' => '+22670123456',
            'canal_notification' => 'whatsapp',
        ]);
    }

    public function test_new_user_can_continue_to_pending_account_page_and_then_open_login(): void
    {
        $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'telephone' => '+22670123456',
            'canal_notification' => 'email',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertRedirect(route('account.pending', absolute: false));

        $this->get(route('account.pending'))
            ->assertOk()
            ->assertSee('Votre compte doit être activé par l\'administrateur')
            ->assertSee('notification dès que votre compte sera activé');

        $this->assertGuest();
        $this->get(route('login'))->assertOk();
    }
}
