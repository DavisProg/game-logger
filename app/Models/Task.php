<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Game;

class Task extends Model
{
    use HasFactory;

    protected $fillable = ['game_id', 'description', 'status'];

    public function game()
    {
        return $this->belongsTo(Game::class);
    }
}
