<?php
declare(strict_types=1);

use App\Accounting\Ledger;

function rp(int|float $value): string { return ($value < 0 ? '−' : '') . 'Rp ' . number_format(abs($value), 0, ',', '.'); }

function number(int|float $value): string { return number_format($value, 0, ',', '.'); }

function idDate(?string $date, string $format = 'short'): string
{
    if (!$date) return '—';
    $months = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
    $short = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
    [$year, $month, $day] = explode('-', substr($date, 0, 10));
    return match ($format) {
        'month' => $months[(int) $month - 1] . ' ' . $year,
        'tick' => $short[(int) $month - 1],
        'long' => (int) $day . ' ' . $months[(int) $month - 1] . ' ' . $year,
        default => (int) $day . ' ' . $short[(int) $month - 1] . ' ' . $year,
    };
}

function initials(string $name): string
{
    $words = preg_split('/\s+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    if (count($words) > 2 && in_array(strtolower($words[0]), ['pt', 'cv', 'ud'], true)) array_shift($words);
    return mb_strtoupper(implode('', array_map(static fn($word) => mb_substr($word, 0, 1), array_slice($words, 0, 2))));
}

function icon(string $name, int $size = 19): string
{
    static $icons = [
        'logo' => '<path d="M4.5 18V6l7.5 6.5L19.5 6v12M4.5 18l7.5-5.5 7.5 5.5"/><path d="M12 12v7"/>',
        'dashboard' => '<rect x="3.5" y="3.5" width="7" height="7" rx="1.4"/><rect x="13.5" y="3.5" width="7" height="7" rx="1.4"/><rect x="3.5" y="13.5" width="7" height="7" rx="1.4"/><rect x="13.5" y="13.5" width="7" height="7" rx="1.4"/>',
        'invoice' => '<path d="M6 3h8l4.5 4.5V20a1 1 0 0 1-1 1h-11a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1Z"/><path d="M14 3v5h4.5M9 12h6m-6 4h6"/>',
        'users' => '<path d="M16 21v-2a4 4 0 0 0-4-4H7a4 4 0 0 0-4 4v2m19 0v-2a4 4 0 0 0-3-3.8M16 3.3a4 4 0 0 1 0 7.4"/><circle cx="9.5" cy="7" r="4"/>',
        'wifi' => '<path d="M2 8.6a16 16 0 0 1 20 0m-17 4a11 11 0 0 1 14 0m-11 4a6 6 0 0 1 8 0"/><path d="M12 20h.01"/>',
        'wallet' => '<path d="M19 8V6a2 2 0 0 0-2-2H6a3 3 0 0 0 0 6h13a2 2 0 0 1 2 2v6a2 2 0 0 1-2 2H6a3 3 0 0 1-3-3V7"/><path d="M21 13h-4a1.5 1.5 0 0 0 0 3h4"/>',
        'book' => '<path d="M6 4h12a1 1 0 0 1 1 1v15H6a2.5 2.5 0 1 1 0-5h13M3.5 17.5V6.5A2.5 2.5 0 0 1 6 4m2 4h7m-7 3h5"/>',
        'ledger' => '<rect x="4" y="3" width="16" height="18" rx="2"/><path d="M8 3v18m4-12h4m-4 4h4m-4 4h4"/>',
        'chart' => '<path d="M4 4v15a1 1 0 0 0 1 1h15M8 16v-3m5 3V8m5 8V5"/>',
        'settings' => '<circle cx="12" cy="12" r="3"/><path d="M9.3 3h5.4l.6 2.5 2 .9 2.3-1.2 2.7 4.7-1.8 1.8v2.4l1.8 1.8-2.7 4.7-2.3-1.2-2 .9-.6 2.5H9.3l-.6-2.5-2-.9-2.3 1.2-2.7-4.7 1.8-1.8v-2.4L1.7 9.9l2.7-4.7 2.3 1.2 2-.9z" transform="translate(1 1) scale(.92)"/>',
        'arrow-up-right' => '<path d="M6 18 18 6m-9 0h9v9"/>',
        'arrow-down-left' => '<path d="M18 6 6 18m9 0H6V9"/>',
        'arrow-right' => '<path d="M4 12h15m-6-6 6 6-6 6"/>',
        'arrow-left' => '<path d="M20 12H5m6-6-6 6 6 6"/>',
        'chevron-right' => '<path d="m9 6 6 6-6 6"/>',
        'chevron-down' => '<path d="m6 9 6 6 6-6"/>',
        'calendar' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 3v4m10-4v4M3 10h18"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'cash' => '<rect x="3" y="6" width="18" height="12" rx="2"/><circle cx="12" cy="12" r="2.5"/><path d="M6.5 12h.01m11 0h.01"/>',
        'trend' => '<path d="m3 16 6-6 4 4 7-8m-6 0h6v6"/>',
        'search' => '<circle cx="10.8" cy="10.8" r="6.4"/><path d="m16 16 4 4"/>',
        'more' => '<circle cx="5" cy="12" r=".8"/><circle cx="12" cy="12" r=".8"/><circle cx="19" cy="12" r=".8"/>',
        'menu' => '<path d="M4 6h16M4 12h16M4 18h16"/>',
        'close' => '<path d="m6 6 12 12M18 6 6 18"/>',
        'check' => '<path d="m5 12 4 4L19 6"/>',
        'info' => '<circle cx="12" cy="12" r="9"/><path d="M12 11v5m0-8h.01"/>',
        'download' => '<path d="M12 3v12m-5-5 5 5 5-5M4 16v4h16v-4"/>',
        'print' => '<path d="M7 7V3h10v4m-10 10H4a1 1 0 0 1-1-1v-5a1 1 0 0 1 1-1h16a1 1 0 0 1 1 1v5a1 1 0 0 1-1 1h-3m-10-3h10v7H7z"/>',
        'trash' => '<path d="M3 6h18M9 6V3h6v3m-10 0 1 14a1 1 0 0 0 1 1h10a1 1 0 0 0 1-1l1-14M10 10v7m4-7v7"/>',
        'edit' => '<path d="m4 16-1 5 5-1L20 8l-4-4L4 16zm9-9 4 4"/>',
        'lock' => '<rect x="5" y="10" width="14" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3m-4 4v3"/>',
        'building' => '<rect x="5" y="3" width="14" height="18" rx="1.5"/><path d="M9 7h.01M15 7h.01M9 11h.01M15 11h.01M9 15h.01M15 15h.01M10 21v-3h4v3"/>',
        'logout' => '<path d="M11 4H5v16h6m-1-8h11m-4-4 4 4-4 4"/>',
        'refresh' => '<path d="M20 7v5h-5M4 17v-5h5m-4-3a8 8 0 0 1 13-3l2 6m0 3a8 8 0 0 1-13 3l-3-6"/>',
        'filter' => '<path d="M4 7h16M7 12h10m-7 5h4"/>',
    ];
    return '<svg width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($icons[$name] ?? '') . '</svg>';
}

function accountTypes(): array { return ['asset' => 'Aset', 'liability' => 'Liabilitas', 'equity' => 'Ekuitas', 'revenue' => 'Pendapatan', 'expense' => 'Beban']; }

function roleNames(): array { return ['owner' => 'Pemilik', 'accountant' => 'Akuntan', 'viewer' => 'Pembaca']; }

function status(array $row, ?string $date = null): array
{
    $date ??= bookDate();
    if ($row['void_date'] !== null && $row['void_date'] <= $date) return ['void', 'Dibatalkan'];
    if ($row['paid'] >= ($row['total'] ?? $row['amount'])) return ['paid', 'Lunas'];
    if ($row['due_date'] !== null && $row['due_date'] < $date) return ['late', 'Jatuh tempo'];
    if ($row['paid'] > 0) return ['partial', 'Dibayar sebagian'];
    return ['open', 'Belum dibayar'];
}

function badge(string $class, string $text): string { return '<span class="badge ' . e($class) . '"><span></span>' . e($text) . '</span>'; }

function btn(string $label, string $href, string $class = '', string $symbol = ''): string
{
    return '<a class="btn ' . e($class) . '" href="' . e($href) . '">' . ($symbol ? icon($symbol, 16) : '') . e($label) . '</a>';
}

function recordActions(string $kind, int $id, bool $editable = true, bool $deletable = true): string
{
    $params = compact('kind', 'id');
    $editUrl = match ($kind) {
        'customer', 'plan' => route($kind.'_edit', ['id' => $id]),
        default => route('record', $params + ['mode' => 'edit']),
    };
    $buttons = $editable ? btn('Edit', $editUrl, 'small edit-record', 'edit') : '';
    if ($deletable) $buttons .= btn($kind === 'user' ? 'Nonaktifkan' : 'Hapus', route('record', $params + ['mode' => 'delete']), 'small danger', 'trash');
    return '<div class="record-actions">'.$buttons.'</div>';
}

function pageTitle(string $title, string $description = '', string $actions = ''): void
{
    echo '<section class="page-heading"><div><h1>' . e($title) . '</h1>' . ($description ? '<p>' . e($description) . '</p>' : '') . '</div>';
    if ($actions) echo '<div class="heading-actions">' . $actions . '</div>';
    echo '</section>';
}

function emptyState(string $text, string $symbol = 'invoice'): void
{
    echo '<div class="empty-state"><span class="empty-icon">' . icon($symbol, 24) . '</span><p>' . e($text) . '</p></div>';
}

function hidden(string $name, mixed $value): string { return '<input type="hidden" name="' . e($name) . '" value="' . e($value) . '">'; }

function input(string $label, string $name, mixed $value = '', string $type = 'text', string $attributes = ''): void
{
    echo '<label class="field"><span>' . e($label) . '</span><input name="' . e($name) . '" type="' . e($type) . '" value="' . e($value) . '" ' . $attributes . '></label>';
}

function selectField(string $label, string $name, array $options, mixed $selected = '', bool $required = true): void
{
    echo '<label class="field"><span>' . e($label) . '</span><select name="' . e($name) . '"' . ($required ? ' required' : '') . '>';
    foreach ($options as $value => $text) echo '<option value="' . e($value) . '"' . ((string) $value === (string) $selected ? ' selected' : '') . '>' . e($text) . '</option>';
    echo '</select></label>';
}

function textarea(string $label, string $name, string $value = '', int $maxlength = 600): void
{
    echo '<label class="field"><span>' . e($label) . '</span><textarea name="' . e($name) . '" rows="3" maxlength="' . $maxlength . '">' . e($value) . '</textarea></label>';
}

function fieldOptions(array $rows, string $key = 'name', string $placeholder = 'Pilih…'): array
{
    return ['' => $placeholder] + array_column($rows, $key, 'id');
}

function cashOptions(Ledger $ledger): array { return fieldOptions($ledger->all('SELECT id,name FROM accounts WHERE cash=1 ORDER BY code'), 'name', 'Pilih kas atau bank…'); }

function submit(string $text, string $icon = ''): string
{
    return '<button class="btn primary" type="submit">' . ($icon ? icon($icon, 16) : '') . e($text) . '</button>';
}

function matchesSearch(string $query, mixed ...$fields): bool { return $query === '' || mb_stripos(implode(' ', $fields), $query) !== false; }

function printableLink(array $document): string { return screenUrl('invoice', ['id' => $document['id'], 'print' => '1']); }

function sliceRows(array $rows, int $perPage = 25): array
{
    $total = count($rows);
    $pages = max(1, (int) ceil($total / $perPage));
    $current = max(1, min($pages, (int) queryText('p', '1')));
    return [array_slice($rows, ($current - 1) * $perPage, $perPage), $current, $pages, $total, $perPage];
}

function journalSources(): array
{
    return ['manual' => 'Jurnal umum', 'invoice' => 'Tagihan', 'payment' => 'Penerimaan', 'expense' => 'Pengeluaran',
        'expense_payment' => 'Pembayaran utang', 'asset_opening' => 'Saldo awal aset', 'asset_depreciation' => 'Penyusutan aset',
        'asset_disposal' => 'Pelepasan aset', 'cash_transfer' => 'Transfer kas', 'reversal' => 'Pembalik'];
}

function reportNames(): array
{
    return ['package' => 'Paket laporan', 'income' => 'Laba rugi', 'balance' => 'Neraca', 'equity' => 'Perubahan ekuitas', 'cashflow' => 'Arus kas', 'flow_detail' => 'Rincian arus kas', 'trial' => 'Neraca saldo', 'ledger' => 'Buku besar', 'cash' => 'Mutasi kas',
        'aging' => 'Umur piutang', 'payables' => 'Utang pemasok', 'assets' => 'Register aset', 'depreciation' => 'Penyusutan aset'];
}


function screenUrl(string $page = 'dashboard', array $query = []): string
{
    return route($page, $query);
}

function queryText(string $key, string $default = ''): string
{
    $value = request()->query($key, $default);
    return is_string($value) ? mb_substr(trim($value), 0, 180) : $default;
}

function formStart(string $action, string $return, int $id = 0, string $class = ''): void
{
    $route = match ($action) {
        'login', 'setup' => $action.'.store',
        'logout' => 'logout',
        default => 'write.'.$action,
    };
    $definition = app('router')->getRoutes()->getByName($route);
    $parameters = in_array('id', $definition->parameterNames(), true) ? ['id' => $id] : [];
    echo '<form method="post" action="'.e(route($route, $parameters)).'" class="'.e($class).'">'
        .csrf_field().hidden('request_id', bin2hex(random_bytes(12))).hidden('return', $return).hidden('id', $id);
}

function invoiceTable(array $rows, bool $compact = false, bool $actionsEnabled = false): void
{
    echo view('partials.invoice-table', compact('rows', 'compact', 'actionsEnabled'))->render();
}

function paymentForm(Ledger $ledger, string $page, int $id, int $remaining): void
{
    echo view('partials.payment-form', compact('ledger', 'page', 'id', 'remaining'))->render();
}

function voidForm(string $source, int $id, string $return, string $label, int $returnId): void
{
    echo view('partials.void-form', compact('source', 'id', 'return', 'label', 'returnId'))->render();
}

function filterBar(string $page, string $placeholder, array $statuses = []): void
{
    echo view('partials.filter-bar', compact('page', 'placeholder', 'statuses'))->render();
}

function pager(string $page, int $current, int $pages, int $total, int $perPage): void
{
    echo view('partials.pager', compact('page', 'current', 'pages', 'total', 'perPage'))->render();
}

function invoiceRow(): void
{
    echo view('partials.invoice-row', [])->render();
}

function invoiceDocument(array $row, array $items): void
{
    echo view('partials.invoice-document', compact('row', 'items'))->render();
}

function paymentHistory(array $rows, string $source, string $page, int $id, bool $canReverse): void
{
    echo view('partials.payment-history', compact('rows', 'source', 'page', 'id', 'canReverse'))->render();
}

function journalRow(array $options, bool $removable = false): void
{
    echo view('partials.journal-row', compact('options', 'removable'))->render();
}

function passwordPanel(): void
{
    echo view('partials.password-panel', [])->render();
}
