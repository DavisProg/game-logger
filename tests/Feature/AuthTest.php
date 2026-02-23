<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Game;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_register_and_login_with_plaintext_password()
    {
        $response = $this->post('/register', [
            'username' => 'alice',
            'password' => 'secret',
        ]);

        $response->assertRedirect('/');
        $this->assertAuthenticated();

        $this->get('/')->assertStatus(200)->assertSee('Welcome, alice');

        auth()->logout();

        $this->post('/login', [
            'username' => 'alice',
            'password' => 'secret',
        ])->assertRedirect('/');

        $this->assertAuthenticated();
    }

    public function test_invalid_password_fails_login()
    {
        User::create([
            'name' => 'bob',
            'email' => 'bob@example.local',
            'password' => 'mypassword',
        ]);

        $this->post('/login', [
            'username' => 'bob',
            'password' => 'wrong',
        ])->assertSessionHasErrors('username');

        $this->assertGuest();
    }

    public function test_guest_is_redirected_to_register_from_root()
    {
        $this->get('/')->assertRedirect('/register');
    }

    public function test_authenticated_user_can_add_game_and_see_it()
    {
        $this->post('/register', [
            'username' => 'charlie',
            'password' => 'xyz',
        ]);

        $this->post('/games', ['title' => 'Chess']);

        $this->get('/')->assertSee('Chess');
    }

    public function test_users_have_separate_game_lists()
    {
        $this->post('/register', ['username' => 'alice', 'password' => 'one']);
        $this->post('/games', ['title' => 'Minecraft']);

        $this->get('/')->assertSee('Minecraft');
        $this->assertCount(1, Game::where('user_id', auth()->id())->get());

        auth()->logout();

        $this->post('/register', ['username' => 'bob', 'password' => 'two']);
        $this->get('/')->assertDontSee('Minecraft');
        $this->assertCount(0, Game::where('user_id', auth()->id())->get());

        $this->post('/games', ['title' => 'Minecraft']);
        $this->get('/')->assertSee('Minecraft');
        $this->assertCount(1, Game::where('user_id', auth()->id())->get());

        $alice = User::where('name', 'alice')->first();
        $this->assertCount(1, Game::where('user_id', $alice->id)->get());
    }

    public function test_game_page_is_accessible()
    {
        $this->post('/register', [
            'username' => 'dave',
            'password' => 'abc',
        ]);

        $this->post('/games', ['title' => 'Checkers']);
        $game = Game::first();

        $this->get("/games/{$game->id}")
             ->assertStatus(200)
             ->assertSee('Checkers');
    }

    public function test_cannot_view_or_update_other_users_game()
    {
        $this->post('/register', ['username' => 'alice', 'password' => 'one']);
        $this->post('/games', ['title' => 'Secret']);
        $game = Game::first();
        auth()->logout();

        $this->post('/register', ['username' => 'bob', 'password' => 'two']);

        $this->get("/games/{$game->id}")->assertStatus(403);
        $this->post("/games/{$game->id}/start")->assertStatus(403);
        $this->post("/games/{$game->id}/end")->assertStatus(403);
    }

    public function test_starting_and_ending_session_updates_playtime()
    {
        $this->post('/register', [
            'username' => 'ellen',
            'password' => '123',
        ]);

        $this->post('/games', ['title' => 'Go']);
        $game = Game::first();

        $this->post("/games/{$game->id}/start");
        $this->assertNotNull($game->fresh()->started_at);

        \Carbon\Carbon::setTestNow(now()->addHours(2));

        $this->post("/games/{$game->id}/end");

        $game = $game->fresh();
        $this->assertNull($game->started_at);
        $this->assertEquals(7200, $game->total_playtime);
    }

    public function test_add_rounds_and_display_them()
    {
        $this->post('/register', ['username' => 'george', 'password' => 'pwd']);
        $this->post('/games', ['title' => 'Soccer']);
        $game = Game::first();

        $this->post("/games/{$game->id}/rounds", [
            'result' => 'win',
            'kills' => 5,
            'deaths' => 2,
            'assists' => 3,
        ]);

        $this->get("/games/{$game->id}")
             ->assertSee('Win')
             ->assertSee('5')
             ->assertSee('2')
             ->assertSee('3')
             ->assertSee('4.00');
    }

    public function test_stats_are_calculated_correctly()
    {
        $this->post('/register', ['username' => 'harry', 'password' => 'pwd']);
        $this->post('/games', ['title' => 'Chess']);
        $game = Game::first();

        $this->post("/games/{$game->id}/rounds", ['result'=>'win','kills'=>1,'deaths'=>1,'assists'=>0]);
        $this->post("/games/{$game->id}/rounds", ['result'=>'loss','kills'=>0,'deaths'=>2,'assists'=>0]);
        $this->post("/games/{$game->id}/rounds", ['result'=>'win','kills'=>3,'deaths'=>3,'assists'=>3]);

        $response = $this->get("/games/{$game->id}");
        $response->assertSee('Wins: 2');
        $response->assertSee('Losses: 1');
        $response->assertSee('Win/Loss ratio: 66.67%');
        $response->assertSee('Total kills: 4');
        $response->assertSee('Total deaths: 6');
        $response->assertSee('Total assists: 3');
    }

    public function test_rounds_are_sorted_latest_first_and_paginated()
    {
        $this->post('/register', ['username' => 'ian', 'password' => 'pw']);
        $this->post('/games', ['title' => 'Game']);
        $game = Game::first();

        for ($i = 1; $i <= 6; $i++) {
            \Carbon\Carbon::setTestNow(now()->addMinute());
            $this->post("/games/{$game->id}/rounds", [
                'result' => 'win',
                'kills' => 0,
                'deaths' => 0,
                'assists' => 0,
            ]);
        }
        \Carbon\Carbon::setTestNow();

        $ordered = $game->rounds()->orderBy('created_at', 'desc')->get();
        $oldest = $ordered->last()->created_at->format('Y-m-d H:i');
        $newest = $ordered->first()->created_at->format('Y-m-d H:i');

        $page1 = $this->get("/games/{$game->id}");
        $page1->assertSee($newest);
        $page1->assertDontSee($oldest);
        $page1->assertSee('?page=2');

        $this->get("/games/{$game->id}?page=2")->assertSee($oldest);
    }

    public function test_todo_list_crud_operations()
    {
        $this->post('/register', ['username' => 'kate', 'password' => 'pw']);
        $this->post('/games', ['title' => 'Puzzle']);
        $game = Game::first();

        $this->get("/games/{$game->id}")
            ->assertSee('(0 / 0)')
            ->assertSee('Max achievements:');

        $this->patch("/games/{$game->id}/achievements", ['achievements_max' => 5]);
        $this->get("/games/{$game->id}")
            ->assertSee('(0 / 5)')
            ->assertDontSee('Max achievements:')
            ->assertSee('Change settings');

        $this->get("/games/{$game->id}?edit_achievements=1")->assertSee('Max achievements:');
        $this->post("/games/{$game->id}/achievements/increment");
        $this->get("/games/{$game->id}")->assertSee('(1 / 5)');

        $this->post("/games/{$game->id}/tasks", ['description' => 'First']);
        $this->post("/games/{$game->id}/tasks", ['description' => 'Second']);

        $response = $this->get("/games/{$game->id}");
        $response->assertSee('First')->assertSee('Second');
        $response->assertSee('Not started');

        $first = $game->tasks()->first();
        $this->patch("/games/{$game->id}/tasks/{$first->id}", ['status' => 'started']);
        $this->get("/games/{$game->id}")->assertSee('Started');

        $second = $game->tasks()->orderBy('id','desc')->first();
        $this->patch("/games/{$game->id}/tasks/{$second->id}", ['status' => 'done']);
        $this->delete("/games/{$game->id}/tasks/{$second->id}");
        $this->get("/games/{$game->id}")->assertDontSee('Second');
    }

    public function test_daily_stats_comparison()
    {
        $this->post('/register', ['username' => 'ginger', 'password' => 'pw']);
        $this->post('/games', ['title' => 'Valorant']);
        $game = Game::first();

        \Carbon\Carbon::setTestNow(now());
        $this->post("/games/{$game->id}/rounds", ['result'=>'win','kills'=>1,'deaths'=>1,'assists'=>0]);

        \Carbon\Carbon::setTestNow(now()->subDay());
        $this->post("/games/{$game->id}/rounds", ['result'=>'win','kills'=>2,'deaths'=>1,'assists'=>0]);

        \Carbon\Carbon::setTestNow(now()->subDays(7));
        $this->post("/games/{$game->id}/rounds", ['result'=>'win','kills'=>3,'deaths'=>1,'assists'=>0]);

        \Carbon\Carbon::setTestNow();

        $response = $this->get("/games/{$game->id}");
        $response->assertSee('Today')->assertSee('ratio: 100%');
        $response->assertSee('Yesterday')->assertSee('ratio: 100%');
        $response->assertSee('Last 7 days')->assertSee('ratio: 100%');
    }

    public function test_future_start_does_not_create_negative_playtime()
    {
        $this->post('/register', [
            'username' => 'frank',
            'password' => 'pass',
        ]);

        $this->post('/games', ['title' => 'Risk']);
        $game = Game::first();

        $game->started_at = now()->addMinutes(10);
        $game->save();

        $this->post("/games/{$game->id}/end");
        $game = $game->fresh();

        $this->assertNull($game->started_at);
        $this->assertEquals(0, $game->total_playtime);
    }
}
