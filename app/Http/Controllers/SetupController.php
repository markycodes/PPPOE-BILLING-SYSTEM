<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class SetupController extends Controller
{
    public function create(): View|RedirectResponse
    {
        if (! $this->available()) {
            return redirect()->route('login')->with('setup_closed', 'Administrator registration is closed. Sign in with your account.');
        }

        return view('auth.setup');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
        ]);

        $admin = DB::transaction(function () use ($data): User {
            $state = DB::table('installation_states')->where('id', 1)->lockForUpdate()->first();
            abort_unless($state && ! $state->completed_at && ! User::query()->exists(), 404);

            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
                'is_admin' => true,
            ]);

            DB::table('installation_states')->where('id', 1)->update(['completed_at' => now()]);

            return $user;
        });

        Auth::login($admin);
        $request->session()->regenerate();

        return redirect()->route('admin.dashboard')->with('success', 'Administrator account created. Welcome to NetBill.');
    }

    public function available(): bool
    {
        return DB::table('installation_states')->where('id', 1)->whereNull('completed_at')->exists()
            && ! User::query()->exists();
    }
}
