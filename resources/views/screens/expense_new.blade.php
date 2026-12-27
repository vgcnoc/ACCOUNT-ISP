<?php
pageTitle('Catat pengeluaran', 'Catat pembelian yang sudah dibayar atau masih menjadi utang pemasok.', btn('Kembali', screenUrl('expenses'), '', 'arrow-left'));
    echo '<section class="panel form-panel narrow">';
    formStart('new_expense', 'expense_new', class: 'stacked');
    input('Pemasok atau penerima', 'vendor', '', 'text', 'required maxlength="180"');
    input('Keterangan', 'description', '', 'text', 'required maxlength="180"');
    input('Tanggal transaksi', 'date', bookDate(), 'date', 'required max="' . bookDate() . '"');
    input('Nominal (Rp)', 'amount', '', 'number', 'min="1" max="999999999999" required');
    selectField('Akun biaya atau aset', 'account', fieldOptions($accounts));
    selectField('Cara pencatatan', 'method', ['cash' => 'Langsung dibayar', 'payable' => 'Utang pemasok'], 'cash');
    echo '<div data-expense-cash>'; selectField('Akun pembayaran', 'cash', cashOptions($ledger), $ledger->system('bank'), false); echo '</div><div data-expense-due>';
    input('Jatuh tempo utang', 'due_date', date('Y-m-d', strtotime('+14 days')), 'date');
    echo '</div><div class="form-actions">' . submit('Simpan pengeluaran', 'check') . '</div></form></section>';
?>
