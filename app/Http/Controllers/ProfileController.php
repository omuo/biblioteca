<?php

namespace App\Http\Controllers;

use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class ProfileController extends Controller
{
    public function edit(Request $request)
    {
        return view('profile.edit', [
            'user' => $request->user(),
            'codesLeft' => $request->user()->recoveryCodes()->whereNull('used_at')->count(),
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'locale' => ['required', Rule::in(array_keys(config('biblioteca.locales')))],
        ]);
        $request->user()->update($data);
        app()->setLocale($data['locale']);

        return back()->with('status', __('app.saved'));
    }

    public function password()
    {
        return view('profile.password');
    }

    public function updatePassword(Request $request)
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', 'different:current_password', Password::min(config('biblioteca.password_min_length'))->letters()->numbers()],
        ]);
        $request->user()->forceFill(['password' => $data['password'], 'must_change_password' => false])->save();
        $request->session()->regenerate();
        Audit::log('auth.password_changed');

        return redirect()->route('dashboard')->with('status', __('app.saved'));
    }
}
