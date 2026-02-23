<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Game;
use App\Models\Round;
use Carbon\Carbon;

class GingerSeeder extends Seeder
{
    public function run()
    {
        $user = User::firstOrCreate([
            'name' => 'ginger',
            'email' => 'ginger@example.local',
        ], [
            'password' => 'pw',
        ]);

        $game = Game::firstOrCreate([
            'title' => 'Valorant',
            'user_id' => $user->id,
        ]);

        // helper to add round with specific timestamp
        $add = function($attrs, $when) use ($game) {
            $attrs['game_id'] = $game->id;
            $r = Round::create($attrs);
            $r->created_at = Carbon::parse($when);
            $r->save();
        };

        // a few today (2026-02-23) 
        $add(['result'=>'win','kills'=>5,'deaths'=>2,'assists'=>1], '2026-02-23 10:00');
        $add(['result'=>'loss','kills'=>3,'deaths'=>4,'assists'=>0], '2026-02-23 14:30');

        // a few yesterday (2026-02-22)
        $add(['result'=>'win','kills'=>2,'deaths'=>1,'assists'=>2], '2026-02-22 11:15');
        $add(['result'=>'loss','kills'=>1,'deaths'=>3,'assists'=>1], '2026-02-22 16:45');

        // a few on 2026-02-17
        $add(['result'=>'win','kills'=>4,'deaths'=>2,'assists'=>3], '2026-02-17 09:00');
        $add(['result'=>'win','kills'=>6,'deaths'=>1,'assists'=>0], '2026-02-17 20:20');
    }
}
