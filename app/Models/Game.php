<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\User;
use App\Models\Round;
use App\Models\Task;

class Game extends Model
{
    protected $fillable = ['title', 'user_id', 'total_playtime', 'started_at', 'achievements_max', 'achievements_done'];

    protected $casts = [
        'started_at' => 'datetime',
        'total_playtime' => 'integer',
        'achievements_max' => 'integer',
        'achievements_done' => 'integer',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function rounds()
    {
        return $this->hasMany(Round::class);
    }

    public function tasks()
    {
        return $this->hasMany(Task::class);
    }
}
