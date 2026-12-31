<?php
pageTitle('Buat jurnal umum', 'Catat saldo awal, pemindahbukuan, atau penyesuaian dengan debit dan kredit seimbang.', btn('Kembali', screenUrl('journals'), '', 'arrow-left'));
    echo '<section class="panel form-panel">';
    formStart('manual_journal', 'journal_new', class: 'stacked');
    echo '<div class="field-grid two">';
    input('Tanggal jurnal', 'date', bookDate(), 'date', 'required max="' . bookDate() . '"');
    input('Keterangan', 'description', '', 'text', 'required maxlength="180"');
    echo '</div>';
    selectField('Arus kas · pilih jika saldo gabungan kas dan bank berubah', 'category', ['' => 'Tanpa mutasi kas atau tinjau nanti'] + \App\Accounting\CashFlow::GROUPS, '', false);
    echo '<div class="line-editor" data-lines data-max="40" data-min="2" data-journal-lines><h2>Baris jurnal</h2><div data-line-list>';
    journalRow($accountOptions); journalRow($accountOptions);
    echo '</div><template data-line-template>'; journalRow($accountOptions, true);
    echo '</template><button class="btn small" type="button" data-add-line>' . icon('plus', 15) . 'Tambah baris</button><div class="line-total journal-totals"><span>Debit <strong data-debit-total>Rp 0</strong></span><span>Kredit <strong data-credit-total>Rp 0</strong></span></div></div><div class="form-actions">' . submit('Posting jurnal', 'check') . '</div></form></section>';
?>
