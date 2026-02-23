@extends('layouts.app')

@section('content')
    <div class="max-w-md mx-auto mt-10">
        <div class="card">
            <h1 class="text-2xl mb-4">Login</h1>

            @if($errors->any())
                <div class="mb-4 text-red-600">
                    <ul class="list-disc list-inside">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ url('login') }}" class="space-y-4">
                @csrf
                <div>
                    <label for="username" class="block text-sm font-medium text-black">Username:</label>
                    <input type="text" name="username" id="username" value="{{ old('username') }}" required
                           class="mt-1 block w-full border-gray-300 rounded-md">
                </div>
                <div>
                    <label for="password" class="block text-sm font-medium text-black">Password:</label>
                    <input type="password" name="password" id="password" required
                           class="mt-1 block w-full border-gray-300 rounded-md">
                </div>
                <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">Login</button>
            </form>

            <p class="mt-4 text-sm text-black">Don't have an account? <a href="{{ url('register') }}" class="text-blue-600 hover:underline">Register</a></p>
        </div>
    </div>
@endsection
