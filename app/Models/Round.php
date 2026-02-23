<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Round extends Model
{
    protected $fillable = ['game_id','result','kills','deaths','assists'];

    public function game()
    {
        return $this->belongsTo(Game::class);
    }
}
