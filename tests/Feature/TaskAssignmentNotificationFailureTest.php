<?php

namespace Tests\Feature;

use App\Models\Plan;
use App\Models\Task;
use App\Models\TaskAssignment;
use App\Models\User;
use Illuminate\Contracts\Notifications\Dispatcher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\TestCase;

class TaskAssignmentNotificationFailureTest extends TestCase
{
    use RefreshDatabase;

    public function test_assignment_update_succeeds_when_mail_transport_is_unavailable(): void
    {
        $manager = User::factory()->create(['role' => 'manager']);
        $user = User::factory()->create(['role' => 'utilisateur']);
        $plan = Plan::create([
            'titre' => 'Plan test',
            'date_debut' => '2026-11-01',
            'date_fin' => '2026-11-30',
            'statut' => 'En cours',
            'user_id' => $manager->id,
        ]);
        $task = Task::create([
            'plan_id' => $plan->id,
            'titre' => 'Tâche test',
            'priorite' => 'Moyenne',
            'statut' => 'En attente',
        ]);
        $assignment = TaskAssignment::create([
            'task_id' => $task->id,
            'user_id' => $user->id,
            'date_affectation' => '2026-11-01',
            'date_fin_execution' => '2026-11-20',
        ]);

        $dispatcher = \Mockery::mock(Dispatcher::class);
        $dispatcher->shouldReceive('send')
            ->once()
            ->andThrow(new TransportException('SMTP unavailable'));
        $this->app->instance(Dispatcher::class, $dispatcher);
        Log::spy();

        $response = $this->actingAs($manager)->put(
            route('task-assignments.update', $assignment),
            [
                'task_id' => $task->id,
                'user_id' => $user->id,
                'date_affectation' => '2026-11-02',
                'date_fin_execution' => '2026-11-25',
            ]
        );

        $response->assertRedirect(route('task-assignments.index'))
            ->assertSessionHas('warning');

        $this->assertDatabaseHas('task_assignments', [
            'id' => $assignment->id,
            'date_affectation' => '2026-11-02',
            'date_fin_execution' => '2026-11-25',
        ]);

        Log::shouldHaveReceived('warning')->once();
    }
}
