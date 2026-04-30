<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Ticket extends Model
{
    protected $fillable = [
        'ticket_id',
        'type',
        'user_id',
        'project_id',
        'subject',
        'description',
        'request_data',
        'priority',
        'status',
        'category',
        'assigned_to',
        'response_task_id',
    ];

    protected $casts = [
        'request_data' => 'array',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    public function assignee()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function responseTask()
    {
        return $this->belongsTo(Task::class, 'response_task_id');
    }
}
