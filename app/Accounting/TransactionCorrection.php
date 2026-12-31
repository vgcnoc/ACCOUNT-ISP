<?php
declare(strict_types=1);

namespace App\Accounting;

final class TransactionCorrection
{
    public function __construct(private readonly Ledger $ledger) {}

    public function save(array $state, array $data, string $reason): array
    {
        $kind = $state['kind'];
        $row = $state['row'];
        $id = $row['id'];
        $delete = $state['delete'];
        $date = $this->ledger->postDate($delete ? ($data['date'] ?? '') : $state['originalDate']);
        $back = [$state['back'], $state['backId']];
        $reason = ($delete ? 'Pembatalan · ' : 'Koreksi · ').$reason;

        if ($kind === 'manual') {
            $this->ledger->reverse($row, $date, $reason);
            if ($delete) return $back;
            [, , $new] = (new Actions)->perform($this->ledger, 'manual_journal', $data);
            return ['journal', $new];
        }
        if ($kind === 'cash_transfer') {
            $cash = new CashBook($this->ledger);
            $cash->reverseTransfer($id, $date, $reason);
            return $delete ? $back : ['cash_transfer_detail', $cash->transfer($data)];
        }

        if ($state['payments'] && ($data['carry'] ?? '') !== 'yes') throw new InputError('Konfirmasikan pemindahan pembayaran.');
        $invoice = $kind === 'invoice';
        $paymentKind = $invoice ? 'payment' : 'expense_payment';
        foreach ($state['payments'] as $payment) {
            $this->ledger->voidDocument($paymentKind, $payment['id'], $payment['date'], $reason);
        }
        $this->ledger->voidDocument($kind, $id, $date, $reason);
        if ($delete) return $back;

        $newDate = $this->ledger->postDate($data['date'] ?? '');
        if ($kind === 'payment' || $kind === 'expense_payment') {
            $this->pay($kind, $state['backId'], $newDate, whole($data['amount'] ?? ''), $this->ledger->cash($data['cash'] ?? ''), field($data,'reference',120,false));
            return $back;
        }
        if ($invoice && ($row['billing_month'] || $state['payments']) && whole($data['customer'] ?? '') !== $row['customer_id']) {
            throw new InputError('Pelanggan tidak dapat diganti pada tagihan langganan atau yang sudah dibayar.');
        }
        if (!$invoice && $state['payments'] && field($data, 'vendor') !== $row['vendor']) throw new InputError('Pemasok tidak dapat diganti saat pembayaran masih aktif.');
        if ($state['opening']) {
            [, , $new] = (new Actions)->perform($this->ledger, 'opening_document', ['kind' => $invoice ? 'receivable' : 'payable'] + $data);
        } elseif ($invoice) {
            $customer = whole($data['customer'] ?? '');
            $this->ledger->requireRow('SELECT id FROM customers WHERE id=? AND (active=1 OR id=?)', [$customer, $row['customer_id']]);
            $month = $row['billing_month'];
            $items = Actions::invoiceItems($data, $month ? $state['items'] : []);
            if ($month && ($newDate < $month.'-01' || $newDate < $date)) throw new InputError('Tanggal pengganti tidak boleh mendahului tagihan bulanan asal.');
            $new = $this->ledger->invoice($customer, $newDate, day($data['due_date'] ?? ''), $items, field($data,'notes',1500,false), $month);
        } else {
            $method = field($data, 'method', 10);
            if (!in_array($method, ['cash','payable'], true)) throw new InputError('Pilih cara pencatatan.');
            [, , $new] = (new Actions)->perform($this->ledger, 'new_expense', $data);
        }
        foreach ($state['payments'] as $payment) {
            $this->pay($paymentKind, $new, $payment['date'], $payment['amount'], $payment['cash_account_id'], $payment['reference']);
        }
        return [$kind, $new];
    }

    private function pay(string $kind, int $parent, string $date, int $amount, int $cash, string $reference): void
    {
        if ($kind === 'payment') $this->ledger->receive($parent, $date, $amount, $cash, $reference);
        else $this->ledger->settle($parent, $date, $amount, $cash, $reference);
    }
}
