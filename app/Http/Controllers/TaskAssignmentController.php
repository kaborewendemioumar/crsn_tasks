<?php

namespace App\Http\Controllers;

use App\Notifications\TaskAssignedNotification;
use App\Models\Task;
use App\Models\User;
use App\Models\TaskAssignment;
use App\Models\TaskAssignmentHistory;
use App\Models\Livrable;
use Illuminate\Http\Request;
use Illuminate\Http\Client\HttpClientException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class TaskAssignmentController extends Controller
{
    public function index()
    {
        $assignments = TaskAssignment::with(['task', 'user'])
            ->latest()
            ->paginate(10);

        return view(
            'task-assignments.index',
            compact('assignments')
        );
    }

    public function myTasks()
    {
        $assignments = auth()
            ->user()
            ->taskAssignments()
            ->with(['task.plan'])
            ->latest()
            ->get();

        return view(
            'task-assignments.my-tasks',
            compact('assignments')
        );
    }

    public function myProgression()
    {
        $assignments = TaskAssignment::query()
            ->where('user_id', Auth::id())
            ->with('task')
            ->orderByDesc('date_affectation')
            ->get()
            ->unique('task_id')
            ->values();

        return view('task-assignments.my-progression', compact('assignments'));
    }

    public function consulterMyProgression(string $id)
    {
        $assignment = TaskAssignment::with('task')
            ->where('user_id', Auth::id())
            ->findOrFail($id);

        $livrablesPrevus = max(0, (int) $assignment->task->nombre_livrables_prevus);
        $livrablesValides = Livrable::where('task_id', $assignment->task_id)
            ->where('user_id', Auth::id())
            ->where('statut', 'Validé')
            ->count();
        $pourcentage = $livrablesPrevus > 0
            ? min(100, (int) round(($livrablesValides / $livrablesPrevus) * 100))
            : 0;

        return view('task-assignments.my-progression-task', compact(
            'assignment',
            'livrablesPrevus',
            'livrablesValides',
            'pourcentage'
        ));
    }

    public function progression(string $id)
{
    $assignment = TaskAssignment::with([
        'task',
        'user'
    ])->findOrFail($id);


    $livrables = Livrable::where(
        'task_id',
        $assignment->task_id
    )
    ->where(
        'user_id',
        $assignment->user_id
    )
    ->orderByDesc('date_soumission')
    ->orderByDesc('id')
    ->get();

    $totalLivrables = (int) $assignment->task->nombre_livrables_prevus;
    $livrablesValides = $livrables->where('statut', 'Validé')->count();
    $progressionLivrables = $totalLivrables > 0
        ? min(100, (int) round(($livrablesValides / $totalLivrables) * 100))
        : 0;


    return view(
        'task-assignments.progression',
        compact(
            'assignment',
            'livrables',
            'totalLivrables',
            'livrablesValides',
            'progressionLivrables'
        )
    );
}

    public function create()
    {
        $tasks = Task::all();
        $users = User::all();

        return view(
            'task-assignments.create',
            compact('tasks', 'users')
        );
    }

    public function store(Request $request)
{
    $request->validate([
        'task_id' => 'required',
        'user_id' => 'required',
        'date_affectation' => 'required|date',
        'date_fin_execution' => 'required|date|after_or_equal:date_affectation',
    ]);

    $assignment = DB::transaction(function () use ($request) {
        $assignment = TaskAssignment::create([
            'task_id' => $request->task_id,
            'user_id' => $request->user_id,
            'assigned_by' => Auth::id(),
            'date_affectation' => $request->date_affectation,
            'date_fin_execution' => $request->date_fin_execution,
        ]);
        $assignment->load(['task', 'user']);

        TaskAssignmentHistory::create([
            'event_type' => TaskAssignmentHistory::EVENT_ASSIGNED,
            'task_id' => $assignment->task_id,
            'task_title' => $assignment->task->titre,
            'user_id' => $assignment->user_id,
            'user_name' => $assignment->user->name,
            'actor_name' => Auth::user()->name,
            'assignment_date' => $assignment->date_affectation,
            'date_fin_execution' => $assignment->date_fin_execution,
        ]);

        return $assignment;
    });

    $notificationSent = $this->sendAssignmentNotification($assignment);

    $redirect = redirect()->route('task-assignments.index');

    return $notificationSent
        ? $redirect->with('success', 'Tâche affectée avec succès.')
        : $redirect->with('warning', 'Tâche affectée avec succès, mais la notification n’a pas pu être envoyée. Vérifiez la configuration du service de messagerie.');
}

    public function edit(string $id)
    {
        $assignment = TaskAssignment::findOrFail($id);

        $tasks = Task::all();
        $users = User::all();

        return view(
            'task-assignments.edit',
            compact(
                'assignment',
                'tasks',
                'users'
            )
        );
    }

    public function update(
    Request $request,
    string $id
) 
{
    $assignment = TaskAssignment::findOrFail($id);

    $request->validate([
        'task_id' => 'required',
        'user_id' => 'required',
        'date_affectation' => 'required|date',
        'date_fin_execution' => 'required|date|after_or_equal:date_affectation',
    ]);

    $assignment->load(['task', 'user']);
    $previousTaskId = $assignment->task_id;
    $previousTaskTitle = $assignment->task->titre;
    $previousUserId = $assignment->user_id;
    $previousUserName = $assignment->user->name;
    $assigneeChanged = (int) $assignment->task_id !== (int) $request->task_id
        || (int) $assignment->user_id !== (int) $request->user_id;

    DB::transaction(function () use (
        $assignment,
        $request,
        $assigneeChanged,
        $previousTaskId,
        $previousTaskTitle,
        $previousUserId,
        $previousUserName
    ) {
        $assignment->update([
            'task_id' => $request->task_id,
            'user_id' => $request->user_id,
            'assigned_by' => $assigneeChanged || ! $assignment->assigned_by
                ? Auth::id()
                : $assignment->assigned_by,
            'date_affectation' => $request->date_affectation,
            'date_fin_execution' => $request->date_fin_execution,
        ]);

        if ($assigneeChanged) {
            $assignment->load(['task', 'user']);

            TaskAssignmentHistory::create([
                'event_type' => TaskAssignmentHistory::EVENT_REASSIGNED,
                'task_id' => $assignment->task_id,
                'previous_task_id' => $previousTaskId,
                'task_title' => $assignment->task->titre,
                'previous_task_title' => $previousTaskTitle,
                'user_id' => $assignment->user_id,
                'previous_user_id' => $previousUserId,
                'user_name' => $assignment->user->name,
                'previous_user_name' => $previousUserName,
                'actor_name' => Auth::user()->name,
                'assignment_date' => $assignment->date_affectation,
                'date_fin_execution' => $assignment->date_fin_execution,
            ]);
        }
    });

    $notificationSent = $this->sendAssignmentNotification($assignment);

    $redirect = redirect()->route('task-assignments.index');

    return $notificationSent
        ? $redirect->with('success', 'Affectation modifiée et notification envoyée à l’utilisateur.')
        : $redirect->with('warning', 'Affectation modifiée, mais la notification n’a pas pu être envoyée. Vérifiez la configuration du service de messagerie.');
}

    private function sendAssignmentNotification(TaskAssignment $assignment): bool
    {
        $assignment->load(['task', 'user']);

        try {
            $assignment->user->notify(
                new TaskAssignedNotification($assignment->task)
            );
        } catch (HttpClientException | RuntimeException $exception) {
            Log::warning('La notification d’affectation n’a pas pu être envoyée.', [
                'task_assignment_id' => $assignment->id,
                'user_id' => $assignment->user_id,
                'exception' => $exception->getMessage(),
            ]);

            return false;
        }

        return true;
    }

    public function destroy(string $id)
    {
        DB::transaction(function () use ($id) {
            $assignment = TaskAssignment::with(['task', 'user'])->findOrFail($id);

            TaskAssignmentHistory::create([
                'event_type' => TaskAssignmentHistory::EVENT_REMOVED,
                'task_id' => $assignment->task_id,
                'task_title' => $assignment->task->titre,
                'user_id' => $assignment->user_id,
                'user_name' => $assignment->user->name,
                'actor_name' => Auth::user()->name,
                'assignment_date' => $assignment->date_affectation,
                'date_fin_execution' => $assignment->date_fin_execution,
            ]);

            $assignment->delete();
        });

        return redirect()
            ->route('task-assignments.index')
            ->with(
                'success',
                'Affectation supprimée.'
            );
    }
    public function enregistrerProgression(Request $request, string $id)
{
    $assignment = TaskAssignment::findOrFail($id);
    $request->validate([
        'observation_progression' => 'nullable|string',
    ]);

    $totalLivrables = (int) $assignment->task->nombre_livrables_prevus;
    $livrablesValides = Livrable::where('task_id', $assignment->task_id)
        ->where('user_id', $assignment->user_id)
        ->where('statut', 'Validé')
        ->count();
    $progressionLivrables = $totalLivrables > 0
        ? min(100, (int) round(($livrablesValides / $totalLivrables) * 100))
        : 0;

    $assignment->update([
        'progression_estimee' => $progressionLivrables,
        'observation_progression' => $request->observation_progression,
    ]);

    return redirect()
        ->back()
        ->with(
            'success',
            'Progression enregistrée avec succès.'
        );
}
}