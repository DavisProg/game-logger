<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;

use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\GameController;
use App\Models\Game;

Route::get('/', function () {
    if (Auth::check()) {
        return view('main', [
            'user' => Auth::user(),
            'games' => Auth::user()->games()->get(),
        ]);
    }
    return redirect('register');
});

Route::middleware('auth')->group(function () {
    Route::post('games', [GameController::class, 'store']);
    Route::get('games/{game}', [GameController::class, 'show']);
    Route::post('games/{game}/start', [GameController::class, 'start']);
    Route::post('games/{game}/end', [GameController::class, 'end']);
    Route::post('games/{game}/rounds', [GameController::class, 'addRound']);

    Route::post('games/{game}/tasks', [GameController::class, 'addTask']);
    Route::patch('games/{game}/tasks/{task}', [GameController::class, 'updateTask']);
    Route::delete('games/{game}/tasks/{task}', [GameController::class, 'deleteTask']);

    Route::patch('games/{game}/achievements', [GameController::class, 'setAchievementMax']);
    Route::post('games/{game}/achievements/increment', [GameController::class, 'incrementAchievement']);
});

Route::get('register', [AuthController::class, 'showRegister'])->name('register');
Route::post('register', [AuthController::class, 'register']);

Route::get('login', [AuthController::class, 'showLogin'])->name('login');
Route::post('login', [AuthController::class, 'login']);

Route::post('logout', [AuthController::class, 'logout'])->name('logout');
