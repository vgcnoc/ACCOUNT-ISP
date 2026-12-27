<?php
declare(strict_types=1);

use App\Accounting\Actions;
use App\Accounting\CashBook;
use App\Accounting\DepreciationSchedule;
use App\Accounting\FixedAssets;
use App\Accounting\InputError;
use App\Accounting\Ledger;
use App\Accounting\ReportData;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

require dirname(__DIR__).'/vendor/autoload.php';
$app = require dirname(__DIR__).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
set_exception_handler(static function (Throwable $error): void {
    fwrite(STDERR, $error->getMessage().PHP_EOL);
    exit(1);
});
config(['database.connections.company.database' => ':memory:']);
DB::purge('company');
if (Artisan::call('migrate', ['--database' => 'company', '--force' => true]) !== 0) {
    throw new RuntimeException(Artisan::output());
}

$expect = static function (mixed $actual, mixed $expected, string $label): void {
    if ($actual !== $expected) throw new RuntimeException($label.' · aktual '.json_encode($actual).' · harapan '.json_encode($expected));
};
$reject = static function (callable $operation, string $label): void {
    try {
        $operation();
    } catch (InputError) {
        return;
    }
    throw new RuntimeException($label);
};

$ledger = new Ledger(DB::connection('company'));
$actions = new Actions;
$assets = new FixedAssets($ledger);
$cash = new CashBook($ledger);
$reports = new ReportData;
$bank = $ledger->system('bank');
$wallet = $ledger->system('cash');

$schedule = (new DepreciationSchedule)->through([
    'cost' => 290, 'residual' => 0, 'opening_depreciation' => 0,
    'depreciation_start' => '2024-01-31', 'useful_months' => 1,
], '2024-03-31');
$expect($schedule, ['2024-01' => ['through' => '2024-01-31', 'amount' => 10], '2024-02' => ['through' => '2024-02-28', 'amount' => 280]], 'Tanggal mulai di akhir bulan dan tahun kabisat');

[, , $assetId] = $actions->perform($ledger, 'register_asset', [
    'method' => 'payable', 'name' => 'Router POP', 'category' => 'network', 'acquired_on' => '2024-01-05',
    'in_service_on' => '2024-01-16', 'cost' => 120000, 'residual' => 24000, 'useful_months' => 12,
    'vendor' => 'Pemasok Uji', 'due_date' => '2024-02-05',
]);
$asset = $assets->rows('2024-01-05', $assetId)[0];
$expect($asset['status'], 'pending', 'Aset belum siap digunakan');
$expect((int) $ledger->scalar('SELECT amount FROM expenses WHERE id=? AND cash_account_id IS NULL', [$asset['expense_id']]), 120000, 'Perolehan kredit membuat utang pemasok');
$reject(fn () => $actions->perform($ledger, 'void', ['source' => 'expense', 'id' => $asset['expense_id'], 'date' => '2024-01-05', 'reason' => 'Uji blokir']), 'Pengeluaran terkait aset dapat dibalik langsung');

$ledger->set('locked_through', '2024-01-31');
$reject(fn () => $actions->perform($ledger, 'post_depreciation', ['month' => '2024-02']), 'Penyusutan melewati kunci periode');
$expect(count($assets->history($assetId)), 0, 'Penyusutan periode terkunci batal secara atomik');
$ledger->set('locked_through', '');
$actions->perform($ledger, 'post_depreciation', ['month' => '2024-02']);
$actions->perform($ledger, 'post_depreciation', ['month' => '2024-02']);
$expect(array_column($assets->history($assetId), 'amount'), [7606, 4197], 'Prorata bulanan dan posting idempoten');
$expect($assets->rows('2024-01-31', $assetId)[0]['book_value'], 115803, 'Nilai buku historis Januari');

$actions->perform($ledger, 'dispose_asset', ['id' => $assetId, 'date' => '2024-03-15', 'proceeds' => 110000, 'cash' => $bank, 'reason' => 'Penjualan router']);
$disposed = $assets->rows('2024-03-15', $assetId)[0];
$expect([$disposed['status'], $disposed['accumulated'], $disposed['book_value']], ['disposed', 15475, 0], 'Pelepasan mencatat penyusutan parsial hingga sehari sebelumnya');
$gain = $ledger->one('SELECT l.debit,l.credit FROM journal_lines l WHERE l.journal_id=? AND l.account_id=?', [$disposed['disposal_journal'], $ledger->system('asset_disposal')]);
$expect($gain, ['debit' => 0, 'credit' => 5475], 'Laba pelepasan dalam jurnal');
$actions->perform($ledger, 'reverse_disposal', ['id' => $assetId, 'reason' => 'Koreksi penjualan']);
$expect($assets->rows('2024-03-15', $assetId)[0]['book_value'], 108197, 'Pembalikan pelepasan juga membalik penyusutan parsial');
$actions->perform($ledger, 'post_depreciation', ['month' => '2024-03']);
$expect($assets->rows('2024-03-31', $assetId)[0]['accumulated'], 19934, 'Periode pelepasan yang dibalik dapat diposting ulang sebulan penuh');

$ledger->atomic(function () use ($ledger, $bank, &$eligible): void {
    $eligible = $ledger->expense('2024-05-01', null, 'Pemasok Uji', 'UPS lama', 100000, $ledger->system('fixed_asset'), $bank);
});
$before = (int) $ledger->scalar('SELECT COUNT(*) FROM journals');
$linkData = ['method' => 'existing', 'expense' => $eligible, 'name' => 'UPS lama', 'category' => 'site', 'in_service_on' => '2024-05-01', 'useful_months' => 36];
$actions->perform($ledger, 'register_asset', $linkData);
$expect((int) $ledger->scalar('SELECT COUNT(*) FROM journals'), $before, 'Tautkan perolehan yang sudah diposting tanpa menggandakan jurnal');
$reject(fn () => $actions->perform($ledger, 'register_asset', $linkData), 'Pengeluaran yang sama dapat ditautkan dua kali');

[, , $openingAsset] = $actions->perform($ledger, 'register_asset', [
    'method' => 'opening', 'name' => 'Rack POP', 'category' => 'site', 'cost' => 90000, 'residual' => 10000,
    'acquired_on' => '2022-01-01', 'recognized_on' => '2024-04-30', 'in_service_on' => '2022-01-01',
    'opening_depreciation' => 50000, 'useful_months' => 12,
]);
$expect($assets->rows('2024-04-30', $openingAsset)[0]['book_value'], 40000, 'Saldo bruto dan akumulasi awal');
$expect($assets->rows('2024-04-30', $openingAsset)[0]['depreciation_start'], '2024-05-01', 'Jadwal saldo awal berlanjut pada hari berikutnya');

[, , $transfer] = $actions->perform($ledger, 'cash_transfer', ['from' => $bank, 'to' => $wallet, 'date' => '2024-06-12', 'amount' => 50000]);
[, , $secondTransfer] = $actions->perform($ledger, 'cash_transfer', ['from' => $bank, 'to' => $wallet, 'date' => '2024-06-13', 'amount' => 8000]);
$preview = $cash->reconciliationPreview($wallet, '2024-06-30');
$expect([$preview['opening'], $preview['book'], count($preview['lines'])], [0, 58000, 2], 'Transfer muncul pada akun kas tujuan');
$record = ['account' => $wallet, 'date' => '2024-06-30', 'statement' => 50000, 'lines' => [$preview['lines'][0]['id']]];
$reject(fn () => $actions->perform($ledger, 'reconcile_cash', array_replace($record, ['statement' => 50001])), 'Rekonsiliasi yang berselisih tersimpan');
[, , $firstReconciliation] = $actions->perform($ledger, 'reconcile_cash', $record);
$next = $cash->reconciliationPreview($wallet, '2024-07-31');
$expect([$next['opening'], count($next['lines'])], [50000, 1], 'Mutasi tertunda dapat dicocokkan pada periode berikut');
[, , $secondReconciliation] = $actions->perform($ledger, 'reconcile_cash', ['account' => $wallet, 'date' => '2024-07-31', 'statement' => 58000, 'lines' => [$next['lines'][0]['id']]]);
$reject(fn () => $actions->perform($ledger, 'reopen_reconciliation', ['id' => $firstReconciliation, 'reason' => 'Uji urutan']), 'Rekonsiliasi lama dibuka lebih dulu');
$actions->perform($ledger, 'reopen_reconciliation', ['id' => $secondReconciliation, 'reason' => 'Uji pembukaan']);
$expect(count($cash->reconciliationPreview($wallet, '2024-07-31')['lines']), 1, 'Mutasi dirilis setelah rekonsiliasi dibuka kembali');
$actions->perform($ledger, 'reverse_cash_transfer', ['id' => $secondTransfer, 'date' => '2024-07-01', 'reason' => 'Pembalikan transfer']);
$expect($cash->transfers($transfer)[0]['void_date'], null, 'Transfer lain tetap aktif');

[, , $trial] = $reports->build($ledger, 'trial', '2024-06-01', '2024-06-30', 0);
$totals = end($trial);
$expect([$totals[3] === $totals[4], $totals[5] === $totals[6], $totals[7] === $totals[8]], [true, true, true], 'Saldo awal, mutasi, dan saldo akhir neraca saldo seimbang');
[, , $cashMoves] = $reports->build($ledger, 'cash', '2024-06-01', '2024-06-30', 0);
$expect(count($cashMoves), 2, 'Transfer antar akun tidak mengubah mutasi kas gabungan');
[, , $ledgerMoves, $journalLinks] = $reports->build($ledger, 'ledger', '2024-06-01', '2024-06-30', $wallet);
$expect([count($ledgerMoves), count($journalLinks)], [4, 2], 'Buku besar memiliki saldo berjalan dan sumber jurnal');
$expect((int) $ledger->scalar('SELECT COUNT(*) FROM (SELECT journal_id FROM journal_lines GROUP BY journal_id HAVING SUM(debit) <> SUM(credit))'), 0, 'Tidak ada jurnal tak seimbang');

echo 'LULUS · Perolehan aset, garis lurus prorata, pelepasan dan pembalikan, transfer, rekonsiliasi, buku besar, dan neraca saldo.'.PHP_EOL;
