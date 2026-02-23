@extends('layouts.app')

@section('content')
    <div class="space-y-6">
        <h1 class="text-2xl">Welcome, {{ $user->name }}!</h1>

        <section class="card">
            <h2 class="text-xl mb-2">Your games</h2>
            @if($games->isEmpty())
                <p>No games added yet.</p>
            @else
                <ul class="list-disc list-inside space-y-1">
                    @foreach($games as $game)
                        <li><a href="/games/{{ $game->id }}" class="text-blue-600 hover:underline">{{ $game->title }}</a></li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="card">
            <h3 class="text-lg mb-2">Add a new game</h3>
            <form method="POST" action="/games" class="space-y-3">
                @csrf
                <div>
                    <label for="title" class="block text-sm font-medium">Title:</label>
                    <input type="text" name="title" id="title" required
                           class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                </div>
                <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">Add Game</button>
            </form>
        </section>
    </div>
@endsection
