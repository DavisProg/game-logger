@extends('layouts.app')

@section('main-class','w-full')
@section('content')
    @php
        $skibidi = $game->total_playtime;
        $gyatt = floor($skibidi/3600);
        $rizz = floor(($skibidi % 3600)/60);
        $jelq = $skibidi % 60;
    @endphp

    <div class="flex flex-row flex-wrap md:space-x-6">
        <!-- main column -->
        <div class="flex-1 space-y-4 md:pr-6 max-w-[48rem]">
            <h1 class="text-2xl font-bold">{{ $game->title }}</h1>

            <div class="card">
                <p><strong>Total playtime:</strong> {{ $gyatt }}:{{ str_pad($rizz,2,'0',STR_PAD_LEFT) }}:{{ str_pad($jelq,2,'0',STR_PAD_LEFT) }}</p>

                @if($game->started_at)
                    <p>Session started at <span id="startedTime"></span></p>
                    @php
                        $goon = now()->diffInSeconds($game->started_at);
                        if ($goon < 0) { $goon = 0; }
                        $el_h = floor($goon/3600);
                        $el_m = floor(($goon % 3600)/60);
                        $el_s = $goon % 60;
                    @endphp
                    <p>Elapsed: <span id="elapsed">{{ $el_h }}:{{ str_pad($el_m,2,'0',STR_PAD_LEFT) }}:{{ str_pad($el_s,2,'0',STR_PAD_LEFT) }}</span></p>
                    <form method="POST" action="/games/{{ $game->id }}/end">
                        @csrf
                        <button type="submit" class="px-3 py-1 bg-red-500 text-white rounded hover:bg-red-600">End game session</button>
                    </form>
                @else
                    <form method="POST" action="/games/{{ $game->id }}/start">
                        @csrf
                        <button type="submit" class="px-3 py-1 bg-green-500 text-white rounded hover:bg-green-600">Start game session</button>
                    </form>
                @endif
            </div>

            <section class="card">
                <h2 class="text-xl mb-2">Rounds</h2>
                @if($rounds->isEmpty())
                    <p>No rounds recorded.</p>
                @else
                    <div class="overflow-x-auto max-w-full md:max-w-[48rem] mx-auto">
                        <table class="table-auto border-collapse min-w-full md:min-w-[600px]">
                            <thead>
                                <tr class="bg-gray-200">
                                    <th class="px-2 py-1">Result</th>
                                    <th class="px-2 py-1">K</th>
                                    <th class="px-2 py-1">D</th>
                                    <th class="px-2 py-1">A</th>
                                    <th class="px-2 py-1">KDR</th>
                                    <th class="px-2 py-1">When</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y">
                            @foreach($rounds as $round)
                                @php
                                    $kdr = $round->deaths > 0
                                        ? number_format(($round->kills + $round->assists) / $round->deaths, 2)
                                        : (($round->kills + $round->assists) > 0 ? '∞' : '0');
                                @endphp
                                <tr>
                                    <td class="px-2 py-1">{{ ucfirst($round->result) }}</td>
                                    <td class="px-2 py-1">{{ $round->kills }}</td>
                                    <td class="px-2 py-1">{{ $round->deaths }}</td>
                                    <td class="px-2 py-1">{{ $round->assists }}</td>
                                    <td class="px-2 py-1">{{ $kdr }}</td>
                                    <td class="px-2 py-1">{{ $round->created_at->format('Y-m-d H:i') }}</td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-2 flex justify-between">
                        @if($rounds->previousPageUrl())
                            <a href="{{ $rounds->previousPageUrl() }}" class="text-blue-600 hover:underline">Previous</a>
                        @endif
                        @if($rounds->nextPageUrl())
                            <a href="{{ $rounds->nextPageUrl() }}" class="text-blue-600 hover:underline">Next</a>
                        @endif
                    </div>
                @endif
            </section>

            <section class="card">
                <h3 class="text-lg mb-2">Add round</h3>
                <form method="POST" action="/games/{{ $game->id }}/rounds" class="space-y-3">
                    @csrf
                    <div>
                        <label for="result" class="block text-sm font-medium">Result:</label>
                        <select name="result" id="result" required
                                class="mt-1 block w-full border-gray-300 rounded-md">
                            <option value="win">Win</option>
                            <option value="loss">Loss</option>
                            <option value="draw">Draw</option>
                        </select>
                    </div>
                    <div>
                        <label for="kills" class="block text-sm font-medium">Kills:</label>
                        <input type="number" name="kills" id="kills" min="0" value="0" required
                               class="mt-1 block w-full border-gray-300 rounded-md">
                    </div>
                    <div>
                        <label for="deaths" class="block text-sm font-medium">Deaths:</label>
                        <input type="number" name="deaths" id="deaths" min="0" value="0" required
                               class="mt-1 block w-full border-gray-300 rounded-md">
                    </div>
                    <div>
                        <label for="assists" class="block text-sm font-medium">Assists:</label>
                        <input type="number" name="assists" id="assists" min="0" value="0" required
                               class="mt-1 block w-full border-gray-300 rounded-md">
                    </div>
                    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">Add Round</button>
                </form>
            </section>
        </div>

        <!-- sidebar -->
        <aside class="flex-shrink-0 w-full md:w-1/3 space-y-6">
            <div class="card">
                <h3 class="text-xl mb-2">Stats</h3>
                <ul class="list-disc list-inside text-sm space-y-1">
                    <li>Wins: {{ $stats['wins'] }}</li>
                    <li>Losses: {{ $stats['losses'] }}</li>
                    <li>Win/Loss ratio: {{ $stats['winLossRatio'] === INF ? '∞' : $stats['winLossRatio'] . '%' }}</li>
                    <li>Total kills: {{ $stats['totalKills'] }}</li>
                    <li>Total deaths: {{ $stats['totalDeaths'] }}</li>
                    <li>Total assists: {{ $stats['totalAssists'] }}</li>
                    <li>Average KDR: {{ $stats['avgKdr'] === INF ? '∞' : $stats['avgKdr'] }}</li>
                </ul>
            </div>

            <div class="card">
                <h3 class="text-xl mb-2">Comparisons</h3>
                <ul class="list-disc list-inside text-sm space-y-1">
                    <li>Today – KDR: {{ $daily['today']['kdr'] === INF ? '∞' : $daily['today']['kdr'] }}, ratio: {{ $daily['today']['ratio'] }}%</li>
                    <li>Yesterday – KDR: {{ $daily['yesterday']['kdr'] === INF ? '∞' : $daily['yesterday']['kdr'] }}, ratio: {{ $daily['yesterday']['ratio'] }}%</li>
                    <li>Last 7 days – KDR: {{ $daily['week']['kdr'] === INF ? '∞' : $daily['week']['kdr'] }}, ratio: {{ $daily['week']['ratio'] }}%</li>
                </ul>
            </div>

            <div class="card">
                <h3 class="text-xl mb-2">Achievements</h3>
                <p>Progress: ({{ $game->achievements_done }} / {{ $game->achievements_max }})</p>
                @if($game->achievements_max === 0 || request()->query('edit_achievements'))
                    <form method="POST" action="/games/{{ $game->id }}/achievements" class="space-y-2">
                        @csrf
                        @method('PATCH')
                        <label for="achievements_max" class="block text-sm font-medium">Max achievements:</label>
                        <input type="number" name="achievements_max" id="achievements_max" min="0"
                               value="{{ $game->achievements_max }}" class="mt-1 block w-full border-gray-300 rounded-md">
                        <button type="submit" class="px-3 py-1 bg-blue-600 text-white rounded hover:bg-blue-700">Set max</button>
                    </form>
                    @if($game->achievements_max > 0)
                        <p><a href="?" class="text-sm text-gray-600 hover:underline">Cancel</a></p>
                    @endif
                @else
                    <p><a href="?edit_achievements=1" class="text-sm text-blue-600 hover:underline">Change settings</a></p>
                @endif
                <form method="POST" action="/games/{{ $game->id }}/achievements/increment" class="mt-2">
                    @csrf
                    <button type="submit" class="px-3 py-1 bg-green-500 text-white rounded hover:bg-green-600">Mark one done</button>
                </form>
            </div>

            <div class="card">
                <h3 class="text-xl mb-2">To-do list</h3>
                <form method="POST" action="/games/{{ $game->id }}/tasks" class="space-y-2">
                    @csrf
                    <div>
                        <label for="description" class="block text-sm font-medium">Task:</label>
                        <input type="text" name="description" id="description" required
                               class="mt-1 block w-full border-gray-300 rounded-md">
                    </div>
                    <button type="submit" class="px-3 py-1 bg-blue-600 text-white rounded hover:bg-blue-700">Add Task</button>
                </form>
                @if($tasks->isEmpty())
                    <p class="text-sm">No tasks.</p>
                @else
                    <div class="overflow-x-auto max-w-full md:max-w-[48rem] mx-auto">
                        <table class="table-auto border-collapse min-w-full md:min-w-[400px] mx-auto">
                            <thead>
                                <tr class="bg-gray-200">
                                    <th class="px-2 py-1 text-left">Description</th>
                                    <th class="px-2 py-1 text-left">Status</th>
                                    <th class="px-2 py-1">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y">
                            @foreach($tasks as $task)
                                <tr>
                                    <td class="px-2 py-1">{{ $task->description }}</td>
                                    <td class="px-2 py-1">{{ ucfirst($task->status) }}</td>
                                    <td class="px-2 py-1 space-x-1">
                                        <form method="POST" action="/games/{{ $game->id }}/tasks/{{ $task->id }}" class="inline">
                                            @csrf
                                            @method('PATCH')
                                            <select name="status" class="border-gray-300 rounded-md">
                                                <option value="not started"{{ $task->status=='not started'?' selected':'' }}>Not started</option>
                                                <option value="started"{{ $task->status=='started'?' selected':'' }}>Started</option>
                                                <option value="done"{{ $task->status=='done'?' selected':'' }}>Done</option>
                                            </select>
                                            <button type="submit" class="px-2 py-1 bg-green-500 text-white rounded hover:bg-green-600">Update</button>
                                        </form>
                                        <form method="POST" action="/games/{{ $game->id }}/tasks/{{ $task->id }}" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="px-2 py-1 bg-red-500 text-white rounded hover:bg-red-600">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </aside>
    </div>

    <p class="mt-6"><a href="/" class="text-blue-600 hover:underline">&larr; Back to list</a></p>

    @if($game->started_at)
        <script>
            const startIso = "{{ $game->started_at->toIso8601String() }}";
            const startDate = new Date(startIso);
            document.getElementById('startedTime').textContent = startDate.toLocaleTimeString([], {hour:'2-digit', minute:'2-digit'});

            function updateTimer() {
                const diffSec = Math.floor((Date.now() - startDate.getTime()) / 1000);
                const h = Math.floor(diffSec/3600).toString().padStart(2,'0');
                const m = Math.floor((diffSec%3600)/60).toString().padStart(2,'0');
                const s = (diffSec%60).toString().padStart(2,'0');
                document.getElementById('elapsed').textContent = `${h}:${m}:${s}`;
            }
            updateTimer();
            setInterval(updateTimer, 1000);
        </script>
    @endif
@endsection
