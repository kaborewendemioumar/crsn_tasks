<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Contracts\Notifications\Dispatcher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\TestCase;

class UserActivationNotificationFailureTest extends TestCase
{
    use RefreshDatabase;

    public function test_account_is_activated_when_email_transport_is_unavailable(): void
    {
        $admin = User::factory()->create(['role' => 'administrateur']);
        $user = User::factory()->create([
            'role' => 'utilisateur',
            'active' => false,
            'canal_notification' => 'email',
        ]);

        $dispatcher = \Mockery::mock(Dispatcher::class);
        $dispatcher->shouldReceive('send')
            ->once()
            ->andThrow(new TransportException('SMTP unavailable'));
        $this->app->instance(Dispatcher::class, $dispatcher);
        Log::spy();

        $response = $this->actingAs($admin)->put(route('users.update', $user), [
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'active' => '1',
        ]);

        $response->assertRedirect(route('users.index'))
            ->assertSessionHas('warning');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'active' => true,
        ]);

        Log::shouldHaveReceived('warning')->once();
    }
}
