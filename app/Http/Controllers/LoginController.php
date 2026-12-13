<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LoginController extends Controller
{
    // GET /login  -> show the login page (skip it if already logged in)
    public function showLogin(Request $request)
    {

        return view('auth.login');
    }

    // POST /login  -> check credentials, store the role in the session
    public function login(Request $request)
    {
        $request->validate([
            'role' => 'required|in:guard,driver',
            'username' => 'required',
            'password' => 'required',
        ]);

        if ($request->role === 'guard') {
            $table = 'guard';
            $usernameColumn = 'gusername';
            $passwordColumn = 'gpassword';
            $idColumn = 'guardID';
        } else {
            $table = 'driver';
            $usernameColumn = 'dusername';
            $passwordColumn = 'dpassword';
            $idColumn = 'driverID';
        }

        $user = DB::table($table)
            ->where($usernameColumn, $request->username)
            ->first();

        if (!$user || $request->password !== $user->$passwordColumn) {
            return back()->withErrors([
                'login' => 'Incorrect username or password.'
            ])->withInput($request->only('username', 'role'));
        }

        $request->session()->regenerate();

        $request->session()->put([
            'user_role' => $request->role,   // 'guard' or 'driver'
            'user_id'   => $user->$idColumn,
            'username'  => $user->$usernameColumn,
        ]);

        return redirect()->route('dashboard');
    }

    // POST /logout
    public function logout(Request $request)
    {
        $request->session()->flush();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}