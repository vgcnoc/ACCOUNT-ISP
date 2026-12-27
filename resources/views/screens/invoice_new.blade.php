<?php
pageTitle('Buat tagihan', 'Terbitkan tagihan dan catat piutang pelanggan.', btn('Kembali', screenUrl('invoices'), '', 'arrow-left'));
    if (!$customers) {
        echo '<div class="panel form-panel"><p>Tambahkan pelanggan aktif untuk menerbitkan tagihan.</p>' . btn('Tambah pelanggan', screenUrl('customer_edit'), 'primary', 'plus') . '</div>';
        return;
    }
    echo '<section class="panel form-panel">';
    formStart('new_invoice', 'invoice_new', class: 'stacked');
    echo '<div class="field-grid">';
    selectField('Pelanggan', 'customer', fieldOptions($customers, 'name', 'Pilih pelanggan…'), queryText('customer'));
    input('Tanggal terbit', 'date', bookDate(), 'date', 'required max="' . bookDate() . '"');
    input('Jatuh tempo', 'due_date', date('Y-m-d', strtotime('+' . (int) $ledger->setting('terms', '14') . ' days')), 'date', 'required');
    echo '</div><div class="line-editor" data-lines data-max="30" data-invoice-lines><h2>Rincian tagihan</h2><div data-line-list>';
    invoiceRow();
    echo '</div><template data-line-template>';
    invoiceRow();
    echo '</template><button class="btn small" type="button" data-add-line>' . icon('plus', 15) . 'Tambah baris</button><p class="line-total">Total tagihan <strong data-invoice-total>Rp 0</strong></p></div>';
    textarea('Catatan tagihan', 'notes', maxlength: 1500);
    echo '<div class="form-actions">' . submit('Terbitkan tagihan', 'check') . '</div></form></section>';
?>
