<?php
declare(strict_types=1);

use App\Accounting\Actions;
use App\Accounting\CashBook;
use App\Accounting\CashFlow;
use App\Accounting\PeriodReview;
use App\Accounting\Statements;
use App\Accounting\DepreciationSchedule;
use App\Accounting\FixedAssets;
use App\Accounting\InputError;
use App\Accounting\Ledger;
use App\Accounting\ReportData;
use App\Accounting\RecordManager;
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

$statements = new Statements($reports);
$expect($statements->comparison('2024-03-01', '2024-03-31', 'previous'), ['2024-02-01', '2024-02-29'], 'Pembanding bulan kabisat');
$expect($statements->comparison('2024-02-01', '2024-02-29', 'year'), ['2023-02-01', '2023-02-28'], 'Pembanding tahunan');
$expect($statements->comparison('2024-01-01', '2024-03-31', 'previous'), ['2023-10-01', '2023-12-31'], 'Triwulan lintas tahun');
$flow = new CashFlow($ledger);
$expect($flow->movements('2024-06-01', '2024-07-31'), [], 'Transfer dan pembalikan dikeluarkan dari arus kas');
$ledger->settle($asset['expense_id'], '2024-02-10', 35000, $bank, 'Cicilan');
$expect($flow->movements('2024-02-01', '2024-02-29')[0]['category'], 'investing', 'Pelunasan aset kredit adalah investasi');
$customer = $ledger->insert('INSERT INTO customers(code,name) VALUES (?,?)', ['C1', 'PT Uji']);
$old = ['date' => '2023-12-12', 'due_date' => '2023-12-20', 'reference' => 'A123'];
$opening = $old + ['kind' => 'receivable', 'customer' => $customer, 'amount' => 180000];
[, , $invoiceId] = $actions->perform($ledger, 'opening_document', $opening);
$reject(fn () => $actions->perform($ledger, 'opening_document', $opening), 'Referensi piutang ganda diterima');
[, , $billId] = $actions->perform($ledger, 'opening_document', $old + ['kind' => 'payable', 'vendor' => 'CV Uji', 'amount' => 60000]);
$ledger->receive($invoiceId, '2023-12-28', 50000, $wallet, 'Parsial');
$ledger->settle($billId, '2023-12-28', 20000, $wallet, 'Parsial');
$december = ['2023-12-01', '2023-12-31'];
$document = fn ($type) => $statements->prepare($ledger, $type, $december[0], $december[1], 0, 'previous')['rows'];
$last = static fn ($rows) => end($rows)[3];
$expect($last($document('income')), 0, 'Migrasi tidak mengakui ulang pendapatan dan beban');
$expect($last($document('equity')), 120000, 'Mutasi awal ekuitas');
$expect($last($document('cashflow')), 30000, 'Penerimaan dan pembayaran parsial');
$expect($last($document('balance')), 0, 'Neraca seimbang');
$manual = $ledger->journal('2023-12-20', 'Modal', 'manual', null, [[$bank, 1000, 0], [$ledger->system('capital'), 0, 1000]]);
$review = new PeriodReview($ledger);
$reject(fn () => $actions->perform($ledger, 'close_month', ['month' => '2023-12']), 'Jurnal tanpa klasifikasi lolos pemeriksaan');
$actions->perform($ledger, 'classify_flow', ['id' => $manual, 'category' => 'financing']);
$ledger->reverse($ledger->requireRow('SELECT * FROM journals WHERE id=?', [$manual]), '2023-12-24', 'Koreksi');
$expect(array_column($flow->movements(...$december), 'category'), ['financing','financing','operating','operating'], 'Pembalik mengikuti klasifikasi jurnal asli');
$expect($review->inspect('2023-12')['blockers'], 0, 'Rekonsiliasi terbuka tidak memblokir pemeriksaan');
$notes = ['from' => $december[0], 'to' => $december[1], 'notes' => 'Uji & rincian'];
$actions->perform($ledger, 'save_notes', $notes);
$expect($ledger->setting('notes.2023-12-01.2023-12-31'), $notes['notes'], 'Catatan per periode');
$actions->perform($ledger, 'close_month', ['month' => '2023-12']);
$reject(fn () => $actions->perform($ledger, 'save_notes', $notes), 'Catatan terkunci bisa berubah');
$reject(fn () => $flow->classify($manual, 'opening'), 'Klasifikasi periode terkunci bisa berubah');
$reject(fn () => $review->close('2024-05'), 'Penyusutan tertunda lolos pemeriksaan');
$expect($ledger->setting('locked_through'), '2023-12-31', 'Kunci tetap pada periode sebelumnya');
$cashReport = $reports->build($ledger, 'cash', '2024-01-01', '2024-07-31', 0)[2];
$expect($last($flow->report('2024-01-01', '2024-07-31')[2]), end($cashReport)[6], 'Arus kas sama dengan saldo buku kas');

$manager = new RecordManager($ledger);
$manage = static function ($kind, $id, $mode, $fields = []) use ($manager, $ledger, $actions) {
    $version = $manager->inspect($kind, $id, $mode)['version'];
    return $actions->perform($ledger, 'manage_record', $fields + compact('id','kind','mode','version') + ['reason' => 'Uji koreksi', 'confirm' => 'yes']);
};
$reject(fn () => $manage('account', $bank, 'delete'), 'Akun sistem terhapus');
$reject(fn () => $manage('invoice', $invoiceId, 'edit'), 'Dokumen periode terkunci diubah');
$reject(fn () => $manage('cash_transfer', $transfer, 'delete', ['date' => '2024-07-31']), 'Mutasi yang sudah dicocokkan dihapus');
$reject(fn () => $manage('asset', $assetId, 'delete', ['date' => '2024-07-31']), 'Aset yang disusutkan terhapus');
$unused = $ledger->insert('INSERT INTO customers(code,name) VALUES (?,?)', ['C2','Calon']);
$reject(fn () => $manage('customer', $unused, 'delete', ['confirm' => 'no']), 'Hapus tanpa konfirmasi');
$stale = $manager->inspect('customer', $unused, 'delete')['version'];
$ledger->run("UPDATE customers SET name='Ganti' WHERE id=?", [$unused]);
$reject(fn () => $manage('customer', $unused, 'delete', ['version' => $stale]), 'Konfirmasi data kedaluwarsa tetap berhasil');
$manage('customer', $unused, 'delete');
$expect($ledger->one('SELECT id FROM customers WHERE id=?', [$unused]), false, 'Pelanggan baru dihapus');
$planId = $ledger->insert('INSERT INTO plans(name,price) VALUES (?,?)', ['Fiber', 100000]);
$subscriptionId = $ledger->insert('INSERT INTO subscriptions(customer_id,plan_id,price,tax,start_date) VALUES (?,?,?,?,?)', [$customer,$planId,100000,0,'2024-08-01']);
$invoice = $ledger->recurring('2024-08','2024-08-02','2024-08-10')[0];
$paymentId = $ledger->receive($invoice, '2024-08-04', 80000, $bank, 'Parsial');
$change = ['date' => '2024-08-02', 'due_date' => '2024-08-12', 'customer' => $customer,
    'item_description' => ['Fiber baru'], 'quantity' => [1], 'price' => [150000], 'rate' => [0], 'carry' => 'yes'];
$before = $ledger->scalar('SELECT COUNT(*) FROM journals');
$reject(fn () => $manage('invoice', $invoice, 'edit', ['price' => [50000]] + $change), 'Koreksi melebihi sisa yang valid');
$expect($ledger->scalar('SELECT COUNT(*) FROM journals'), $before, 'Koreksi gagal membatalkan seluruh jurnal terkait');
$expect($ledger->scalar('SELECT void_date FROM payments WHERE id=?', [$paymentId]), null, 'Pembayaran tetap aktif setelah gagal');
$reject(fn () => $manage('invoice', $invoice, 'delete', ['date' => '2024-08-05']), 'Dokumen berbayar dihapus');
[, , $newInvoice] = $manage('invoice', $invoice, 'edit', $change);
$expect($ledger->recurring('2024-08','2024-08-05','2024-08-10'), [], 'Koreksi tidak melepaskan langganan untuk ditagih ulang');
$corrected = $ledger->invoices('2024-08-05')[0];
$expect([$corrected['id'], $corrected['total'], $corrected['paid']], [$newInvoice,150000,80000], 'Pembayaran berpindah ke dokumen baru');
$expect(array_column($flow->movements('2024-08-01','2024-08-05'), 'net'), [80000], 'Koreksi tidak menggandakan arus kas');
$manage('plan', $planId, 'delete');
$expect($ledger->scalar('SELECT active FROM plans WHERE id=?', [$planId]), 0, 'Paket terpakai diarsipkan');
$reject(fn () => $manage('subscription', $subscriptionId, 'delete'), 'Langganan yang telah ditagih terhapus');
$manage('subscription', $subscriptionId, 'edit', ['plan' => $planId, 'price' => 200000, 'tax' => 0, 'end_date' => '2024-08-31']);
$expect($ledger->recurring('2024-09','2024-09-01','2024-09-10'), [], 'Langganan diakhiri');
$journalId = $ledger->journal('2024-09-01', 'Modal', 'manual', null, [[$bank, 3000, 0],[$ledger->system('capital'), 0, 3000]]);
[, , $newJournal] = $manage('manual', $journalId, 'edit', ['description' => 'Modal kerja', 'date' => '2024-09-02',
    'account' => [$bank,$ledger->system('capital')], 'debit' => [5000,0], 'credit' => [0,5000], 'category' => 'financing']);
$expect($ledger->setting('cashflow.'.$newJournal), 'financing', 'Klasifikasi jurnal koreksi');
$manage('manual', $newJournal, 'delete', ['date' => '2024-09-03']);
$reject(fn () => $manage('manual', $newJournal, 'delete', ['date' => '2024-09-03']), 'Pembalikan ganda');
$matchedId = $preview['lines'][0]['id'];
$reject(fn () => $manage('reconciliation', $firstReconciliation, 'edit', ['statement' => 1, 'lines' => [$matchedId]]), 'Rekonsiliasi tidak cocok');
$expect(count($cash->matchedLines($firstReconciliation)), 1, 'Rekonsiliasi gagal tetap mempertahankan pencocokan');
[, , $newRec] = $manage('reconciliation', $firstReconciliation, 'edit', ['statement' => 50000, 'lines' => [$matchedId], 'notes' => 'Perbaikan']);
$manage('reconciliation', $newRec, 'delete');
[, , $newTransfer] = $manage('cash_transfer', $transfer, 'edit', ['date' => '2024-06-12','amount' => 75000,'from' => $bank,'to' => $wallet]);
$expect($cash->transfers($newTransfer)[0]['amount'], 75000, 'Transfer terkoreksi');
$expect((int) $ledger->scalar('SELECT COUNT(*) FROM (SELECT journal_id FROM journal_lines GROUP BY journal_id HAVING SUM(debit) <> SUM(credit))'), 0, 'Seluruh jurnal koreksi seimbang');
echo 'LULUS · Akuntansi, laporan, edit, hapus, arsip, jurnal pembalik dan pemulihan transaksi gagal.'.PHP_EOL;
