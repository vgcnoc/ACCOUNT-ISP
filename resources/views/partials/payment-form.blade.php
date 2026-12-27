<?php
formStart($page === 'invoice' ? 'receive' : 'settle', $page, $id, 'stacked');
    input('Tanggal pembayaran', 'date', bookDate(), 'date', 'required max="' . bookDate() . '"');
    input('Nominal (Rp)', 'amount', $remaining, 'number', 'required min="1" max="' . $remaining . '"');
    selectField('Akun kas atau bank', 'cash', cashOptions($ledger), $ledger->system('bank'));
    input('Referensi pembayaran', 'reference', '', 'text', 'maxlength="120" placeholder="Opsional"');
    echo submit('Catat pembayaran', 'check') . '</form>';
?>
