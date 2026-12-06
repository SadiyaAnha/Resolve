<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function showRegistrationForm(): View
    {
        return view('auth.register');
    }

    // Sign-up only creates students or staff. The single admin account is created by AdminSeeder.
    public function register(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(4)],
            'role' => ['required', Rule::in([Role::STUDENT, Role::STAFF])],
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => strtolower($data['email']),
            'password' => $data['password'],
            'role_id' => Role::where('role_name', $data['role'])->value('id'),
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('issues.index')->with('success', 'Welcome, '.$user->name.'! Your account is ready.');
    }
}
