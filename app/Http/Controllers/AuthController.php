<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showRegister()
    {
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'username' => 'required|string|unique:users,name',
            'password' => 'required|string',
        ]);

        $email = $data['username'] . '@example.local';

        $user = User::create([
            'name' => $data['username'],
            'email' => $email,
            'password' => $data['password'],
        ]);

        Auth::login($user);

        return redirect('/');
    }

    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ]);

        $user = User::where('name', $data['username'])->first();

        if ($user && $user->password === $data['password']) {
            Auth::login($user);
            return redirect('/');
        }

        return back()->withErrors(['username' => 'Invalid credentials'])->withInput();
    }

    public function logout(Request $skibidi)
    {
        Auth::logout();
        $skibidi->session()->invalidate();
        $skibidi->session()->regenerateToken();

        return redirect('/');
    }
}
