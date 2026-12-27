<?php

namespace App\Http\Middleware;

use App\Accounting\Ledger;
use App\Accounting\Workspace;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

final class LoadWorkspace
{
    public function handle(Request $request, Closure $next): Response
    {
        $configured = User::query()->where('role', 'owner')->exists();
        $demo = !$configured && config('neraca.demo');
        $user = Auth::user();
        if ($user && !$user->active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            $user = null;
        }
        $ledger = new Ledger(DB::connection($demo ? 'demo' : 'company'));
        $ledger->user = $user?->id;
        if ($demo) {
            $user = new User(['name' => 'Admin Demo', 'role' => 'owner', 'active' => true]);
        }
        $workspace = new Workspace($ledger, $user, $demo, $configured);
        $request->attributes->set(Workspace::class, $workspace);

        if (!$user && !$request->routeIs('login', 'login.store', 'setup', 'setup.store')) {
            return redirect()->route($configured ? 'login' : 'setup');
        }
        return $next($request);
    }
}
