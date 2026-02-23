<?php

namespace App\Policies;

use App\Models\Game;
use App\Models\User;

class GamePolicy
{
    public function view(User $user, Game $game)
    {
        return $user->id === $game->user_id;
    }

    public function update(User $user, Game $game)
    {
        return $user->id === $game->user_id;
    }
}
