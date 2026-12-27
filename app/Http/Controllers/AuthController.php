<?php

namespace App\Http\Controllers;

use App\Accounting\Actions;
use App\Accounting\InputError;
use App\Accounting\Ledger;
use App\Accounting\Workspace;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

final class AuthController
{
    public function login(Request $request): View|RedirectResponse
    {
        $workspace = $request->attributes->get(Workspace::class);
        if ($workspace->user) return redirect()->route('dashboard');
        if (!$workspace->configured) return redirect()->route('setup');
        return view('auth', ['setup' => false, 'demo' => false]);
    }

    public function authenticate(Request $request): RedirectResponse
    {
        $workspace = $request->attributes->get(Workspace::class);
        if ($workspace->user) return redirect()->route('dashboard', status: 303);
        if (!$workspace->configured) return redirect()->route('setup', status: 303);

        $data = $request->validate(['username' => ['required', 'string', 'max:50'], 'password' => ['required', 'string', 'max:72']]);
        $key = 'neraca-login:'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 12)) {
            return redirect()->route('login', status: 303)->with('error', 'Terlalu banyak percobaan masuk. Coba kembali dalam beberapa menit.');
        }
        if (!Auth::attempt(['username' => strtolower($data['username']), 'password' => $data['password'], 'active' => 1])) {
            RateLimiter::hit($key, 600);
            return redirect()->route('login', status: 303)->withInput($request->only('username'))->with('error', 'Nama pengguna atau kata sandi tidak cocok.');
        }
        RateLimiter::clear($key);
        $request->session()->regenerate();
        $workspace->ledger->user = Auth::id();
        $workspace->ledger->audit('Pengguna', 'Masuk ke ruang kerja');
        return redirect()->route('dashboard', status: 303);
    }

    public function setup(Request $request): View|RedirectResponse
    {
        $workspace = $request->attributes->get(Workspace::class);
        if ($workspace->configured) return redirect()->route($workspace->user ? 'dashboard' : 'login');
        return view('auth', ['setup' => true, 'demo' => $workspace->demo]);
    }

    public function registerOwner(Request $request): RedirectResponse
    {
        $workspace = $request->attributes->get(Workspace::class);
        if ($workspace->configured) return redirect()->route($workspace->user ? 'dashboard' : 'login', status: 303);

        $request->validate(['password' => ['required', 'string', 'confirmed', 'min:10', 'max:72']], [
            'password.confirmed' => 'Konfirmasi kata sandi belum cocok.',
            'password.min' => 'Kata sandi minimal 10 karakter.',
        ]);
        try {
            [$name, $username, $hash] = Actions::userFields($request->all());
            $company = field($request->all(), 'company');
            $ledger = new Ledger(DB::connection('company'));
            $user = $ledger->atomic(function () use ($ledger, $name, $username, $hash, $company): User {
                if (User::query()->where('role', 'owner')->exists()) throw new InputError('Ruang kerja sudah dibuat. Silakan masuk.');
                $user = User::query()->create(['name' => $name, 'username' => $username, 'password' => $hash, 'role' => 'owner', 'active' => true]);
                $ledger->user = $user->id;
                $ledger->set('company', $company);
                $ledger->audit('Pengaturan', 'Ruang kerja dibuat');
                return $user;
            });
        } catch (InputError $error) {
            return redirect()->route('setup', status: 303)->withInput($request->only('company', 'name', 'username'))->with('error', $error->getMessage());
        }
        Auth::login($user);
        $request->session()->regenerate();
        return redirect()->route('dashboard', status: 303)->with('success', 'Ruang kerja dibuat. Anda dapat mulai menambahkan pelanggan dan paket layanan.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login', status: 303);
    }
}
