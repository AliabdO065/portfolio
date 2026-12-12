<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function form()
    {
        return $this->page('login', [], true);
    }

    public function login(Request $r)
    {
        $data = $r->validate(['email' => 'required|email|max:200', 'password' => 'required|string']);
        if (! Auth::attempt($data + ['is_admin' => true])) {
            throw ValidationException::withMessages(['email' => __('البريد أو كلمة المرور غير صحيحة.')]);
        }$r->session()->regenerate();
        $r->session()->put('session_version', $r->user()->session_version);

        return redirect('/admin');
    }

    public function logout(Request $r)
    {
        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();

        return redirect()->route('login');
    }
}
