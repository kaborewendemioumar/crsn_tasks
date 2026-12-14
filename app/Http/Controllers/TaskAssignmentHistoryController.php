<?php

namespace App\Http\Controllers;

use App\Models\TaskAssignmentHistory;
use Illuminate\Support\Facades\Auth;

class TaskAssignmentHistoryController extends Controller
{
    public function index()
    {
        $histories = TaskAssignmentHistory::query()
            ->addSelect([
                'assignment_number' => TaskAssignmentHistory::query()
                    ->from('task_assignment_histories as sequence')
                    ->selectRaw('count(*)')
                    ->whereColumn('sequence.task_id', 'task_assignment_histories.task_id')
                    ->whereColumn('sequence.id', '<=', 'task_assignment_histories.id')
                    ->whereIn('sequence.event_type', [
                        TaskAssignmentHistory::EVENT_ASSIGNED,
                        TaskAssignmentHistory::EVENT_REASSIGNED,
                    ]),
            ])
            ->when(Auth::user()->role === 'utilisateur', function ($query) {
                $query->where(function ($userQuery) {
                    $userQuery->where('user_id', Auth::id())
                        ->orWhere('previous_user_id', Auth::id());
                });
            })
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(15);

        return view('task-assignments.history', compact('histories'));
    }
}
