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
        if ($operation === 'manage_record') {
            $kind = $request->input('kind');
            if (!is_string($kind) || trim($kind) !== $kind) abort(400);
            if ($kind === 'user' && (!$workspace->can('manage-workspace') || $workspace->demo)) abort(403);
        }
        $ownerActions = ['close_month', 'save_company', 'lock_period', 'add_user', 'toggle_user'];
        if (!$workspace->can('write-accounting') && $operation !== 'change_password') abort(403);
        if (in_array($operation, $ownerActions, true) && !$workspace->can('manage-workspace')) abort(403);
        if ($workspace->demo && in_array($operation, ['add_user', 'toggle_user', 'change_password'], true)) abort(403);

        $fallback = $request->input('return');
        if (!is_string($fallback) || !isset(ScreenController::TITLES[$fallback])) $fallback = 'dashboard';
        $fallbackId = $request->input('return_id', $request->route('id') ?? $request->input('id', 0));
        $fallbackId = is_scalar($fallbackId) ? max((int) $fallbackId, 0) : 0;
        if (!$fallbackId && in_array($fallback, ['record', 'customer', 'invoice', 'expense', 'journal', 'asset', 'cash_transfer_detail', 'reconciliation'], true)) $fallback = 'dashboard';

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
            $query = match ($operation) {
                'post_depreciation', 'close_month' => ['month' => $data['month']],
                'save_notes' => ['type' => 'package', 'from' => $data['from'], 'to' => $data['to']],
                default => [],
            };
            return $this->toScreen($screen, (int) $id, $query)->with('success', $message);
        } catch (InputError $error) {
            $message = $error->getMessage();
        } catch (QueryException $error) {
            report($error);
            $message = str_contains($error->getMessage(), 'UNIQUE constraint failed')
                ? 'Kode atau nama tersebut sudah dipakai.' : 'Data belum disimpan. Silakan coba kembali.';
        }
        $query = match ($fallback) {
            'record' => $request->only(['kind', 'mode']),
            'reconcile' => $request->only(['account', 'date']),
            'asset_new' => $request->only('method'),
            'opening' => $request->only('kind'),
            'depreciation', 'review' => $request->only('month'),
            'reports' => $request->only(['from', 'to', 'type']),
            default => [],
        };
        $response = $this->toScreen($fallback, $fallbackId, array_filter($query, 'is_scalar'))->with('error', $message);
        if ($fallback === 'record') {
            $values = $request->except(['_token','request_id','password','current_password','password_confirmation','confirm','carry','version']);
            return $response->withInput(array_filter($values, static fn ($v) => is_scalar($v) || (is_array($v) && array_is_list($v) && !array_filter($v, 'is_array'))));
        }
        $fields = match ($fallback) {
            'opening' => ['customer', 'vendor', 'date', 'due_date', 'amount', 'reference'],
            'asset_new' => ['name', 'category', 'location', 'reference', 'expense', 'acquired_on', 'cost', 'recognized_on', 'opening_depreciation', 'vendor', 'cash', 'due_date', 'in_service_on', 'residual', 'useful_months'],
            'cash_transfer' => ['date', 'from', 'to', 'amount', 'reference'],
            'reconcile' => ['statement', 'notes', 'lines'],
            default => [],
        };
        if ($fields) $response->withInput(array_filter($request->only($fields), static fn ($value, $key) => is_scalar($value) || ($key === 'lines' && is_array($value)), ARRAY_FILTER_USE_BOTH));
        return $response;
    }

    private function toScreen(string $screen, int $id, array $query = []): RedirectResponse
    {
        $route = app('router')->getRoutes()->getByName($screen);
        $parameters = $id && in_array('id', $route->parameterNames(), true) ? ['id' => $id] : [];
        return redirect()->route($screen, $parameters + $query, 303);
    }
}
