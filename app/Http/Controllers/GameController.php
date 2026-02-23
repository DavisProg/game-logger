<?php

namespace App\Http\Controllers;

use App\Models\Game;
use App\Models\Round;
use Illuminate\Http\Request;

class GameController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => 'required|string',
        ]);

        $data['user_id'] = auth()->id();
        Game::create($data);
        return redirect('/');
    }

    public function show(Game $game)
    {
        $this->authorize('view', $game);
        $game->load('rounds');

        $allRounds = $game->rounds;
        $wins = $allRounds->where('result', 'win')->count();
        $losses = $allRounds->where('result', 'loss')->count();
        $totalKills = $allRounds->sum('kills');
        $totalDeaths = $allRounds->sum('deaths');
        $totalAssists = $allRounds->sum('assists');

        $totalGames = $wins + $losses;
        $winLossRatio = $totalGames > 0 ? round(($wins / $totalGames) * 100, 2) : 0;
        $avgKdr = $totalDeaths > 0
            ? round(($totalKills + $totalAssists) / $totalDeaths, 2)
            : (($totalKills + $totalAssists) > 0 ? INF : 0);

        $stats = [
            'wins' => $wins,
            'losses' => $losses,
            'winLossRatio' => $winLossRatio,
            'totalKills' => $totalKills,
            'totalDeaths' => $totalDeaths,
            'totalAssists' => $totalAssists,
            'avgKdr' => $avgKdr,
        ];

        $rounds = $game->rounds()
                      ->orderBy('created_at', 'desc')
                      ->paginate(5);
        $tasks = $game->tasks()->orderBy('created_at', 'desc')->get();
        $compute = function($roundsCollection) {
            $wins = $roundsCollection->where('result','win')->count();
            $losses = $roundsCollection->where('result','loss')->count();
            $totalKills = $roundsCollection->sum('kills');
            $totalDeaths = $roundsCollection->sum('deaths');
            $totalAssists = $roundsCollection->sum('assists');
            $totalGames = $wins + $losses;
            $ratio = $totalGames > 0 ? round(($wins/$totalGames)*100,2) : 0;
            $kdr = $totalDeaths > 0 ? round(($totalKills + $totalAssists)/$totalDeaths,2) : (($totalKills+$totalAssists)>0?INF:0);
            return compact('wins','losses','totalKills','totalDeaths','totalAssists','ratio','kdr');
        };

        $today = $compute($game->rounds()->whereDate('created_at', now()->toDateString())->get());
        $yesterday = $compute($game->rounds()->whereDate('created_at', now()->subDay()->toDateString())->get());
        $week = $compute($game->rounds()->whereBetween('created_at',[now()->subWeek(), now()])->get());

        return view('games.show', ['game' => $game, 'stats' => $stats, 'rounds' => $rounds, 'tasks' => $tasks, 'daily' => ['today'=>$today,'yesterday'=>$yesterday,'week'=>$week]]);
    }

    public function start(Game $game)
    {
        $this->authorize('update', $game);
        if (is_null($game->started_at)) {
            $game->started_at = now();
            $game->save();
        }
        return redirect("/games/{$game->id}");
    }

    public function end(Game $game)
    {
        $this->authorize('update', $game);
        if ($game->started_at) {
            $start = $game->started_at->getTimestamp();
            $now = now()->getTimestamp();
            $diff = $now - $start;
            if ($diff < 0) {
                $diff = 0;
            }
            $game->total_playtime += $diff;
            $game->started_at = null;
            $game->save();
        }
        return redirect("/games/{$game->id}");
    }

    public function addRound(Request $request, Game $game)
    {
        $this->authorize('update', $game);

        $data = $request->validate([
            'result' => 'required|in:win,loss,draw',
            'kills' => 'required|integer|min:0',
            'deaths' => 'required|integer|min:0',
            'assists' => 'required|integer|min:0',
        ]);

        $data['game_id'] = $game->id;
        Round::create($data);

        return redirect("/games/{$game->id}");
    }

    public function addTask(Request $request, Game $game)
    {
        $this->authorize('update', $game);

        $data = $request->validate([
            'description' => 'required|string',
        ]);
        $data['game_id'] = $game->id;
        \App\Models\Task::create($data);
        return redirect("/games/{$game->id}");
    }

    public function updateTask(Request $request, Game $game, \App\Models\Task $task)
    {
        $this->authorize('update', $game);
        if ($task->game_id !== $game->id) {
            abort(404);
        }
        $data = $request->validate([
            'status' => 'required|in:not started,started,done',
        ]);
        $task->update($data);
        return redirect("/games/{$game->id}");
    }

    // achievements
    public function setAchievementMax(Request $request, Game $game)
    {
        $this->authorize('update', $game);
        $data = $request->validate([
            'achievements_max' => 'required|integer|min:0',
        ]);
        $game->achievements_max = $data['achievements_max'];
        if ($game->achievements_done > $game->achievements_max) {
            $game->achievements_done = $game->achievements_max;
        }
        $game->save();
        return redirect("/games/{$game->id}");
    }

    public function incrementAchievement(Game $game)
    {
        $this->authorize('update', $game);
        if ($game->achievements_done < $game->achievements_max) {
            $game->achievements_done++;
            $game->save();
        }
        return redirect("/games/{$game->id}");
    }

    public function deleteTask(Game $game, \App\Models\Task $task)
    {
        $this->authorize('update', $game);
        if ($task->game_id !== $game->id) {
            abort(404);
        }
        $task->delete();
        return redirect("/games/{$game->id}");
    }
}
