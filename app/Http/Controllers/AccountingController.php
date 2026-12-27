<?php

namespace App\Http\Controllers;

use App\Accounting\Actions;
use App\Accounting\InputError;
use App\Accounting\Workspace;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class AccountingController
{
    public function __invoke(Request $request, Actions $actions): RedirectResponse
    {
        $workspace = $request->attributes->get(Workspace::class);
        $operation = $request->route('operation');
        $ownerActions = ['save_company', 'lock_period', 'add_user', 'toggle_user'];
        if (!$workspace->can('write-accounting') && $operation !== 'change_password') abort(403);
        if (in_array($operation, $ownerActions, true) && !$workspace->can('manage-workspace')) abort(403);
        if ($workspace->demo && in_array($operation, ['add_user', 'toggle_user', 'change_password'], true)) abort(403);

        $fallback = $request->input('return');
        if (!is_string($fallback) || !isset(ScreenController::TITLES[$fallback])) $fallback = 'dashboard';
        $fallbackId = $request->input('return_id', $request->route('id') ?? $request->input('id', 0));
        $fallbackId = is_scalar($fallbackId) ? max((int) $fallbackId, 0) : 0;
        if (!$fallbackId && in_array($fallback, ['customer', 'invoice', 'expense', 'journal'], true)) $fallback = 'dashboard';

        try {
            $nonce = field($request->all(), 'request_id', 24);
            if (!preg_match('/^[a-f0-9]{24}$/D', $nonce)) throw new InputError('Identitas formulir tidak valid.');
            $submissions = $request->session()->get('accounting.submissions', []);
            if (isset($submissions[$nonce])) {
                [$screen, $id] = $submissions[$nonce];
                return $this->toScreen($screen, $id);
            }

            $data = $request->all();
            if ($request->route('id') !== null) $data['id'] = $request->route('id');
            if ($operation === 'add_subscription') $data['customer'] = $data['id'];

            [$screen, $message, $id] = array_pad($actions->perform($workspace->ledger, $operation, $data), 3, 0);
            if ($operation === 'change_password') {
                $workspace->user->refresh();
                $request->session()->regenerate();
            }
            $submissions[$nonce] = [$screen, (int) $id];
            $request->session()->put('accounting.submissions', array_slice($submissions, -60, preserve_keys: true));
            return $this->toScreen($screen, (int) $id)->with('success', $message);
        } catch (InputError $error) {
            $message = $error->getMessage();
        } catch (QueryException $error) {
            report($error);
            $message = str_contains($error->getMessage(), 'UNIQUE constraint failed')
                ? 'Kode atau nama tersebut sudah dipakai.' : 'Data belum disimpan. Silakan coba kembali.';
        }
        return $this->toScreen($fallback, $fallbackId)->with('error', $message);
    }

    private function toScreen(string $screen, int $id): RedirectResponse
    {
        $route = app('router')->getRoutes()->getByName($screen);
        return redirect()->route($screen, $id && in_array('id', $route->parameterNames(), true) ? ['id' => $id] : [], 303);
    }
}
