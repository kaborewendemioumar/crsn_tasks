<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TaskAssignmentHistory extends Model
{
    public const EVENT_ASSIGNED = 'assigned';
    public const EVENT_REASSIGNED = 'reassigned';
    public const EVENT_REMOVED = 'removed';

    protected $fillable = [
        'event_type',
        'task_id',
        'previous_task_id',
        'task_title',
        'previous_task_title',
        'user_id',
        'previous_user_id',
        'user_name',
        'previous_user_name',
        'actor_name',
        'assignment_date',
        'date_fin_execution',
    ];

    protected $casts = [
        'assignment_date' => 'date',
        'date_fin_execution' => 'date',
    ];
}
