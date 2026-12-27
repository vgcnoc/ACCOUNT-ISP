<?php
pageTitle('Penagihan bulanan', 'Terbitkan tagihan layanan untuk pelanggan berlangganan.', btn('Kembali', screenUrl('invoices'), '', 'arrow-left'));
    echo '<section class="panel form-panel narrow">';
    formStart('recurring', 'recurring', class: 'stacked');
    input('Bulan layanan', 'month', date('Y-m'), 'month', 'required max="' . date('Y-m') . '"');
    input('Tanggal terbit', 'date', bookDate(), 'date', 'required max="' . bookDate() . '"');
    input('Jatuh tempo', 'due_date', date('Y-m-d', strtotime('+' . (int) $ledger->setting('terms', '14') . ' days')), 'date', 'required');
    echo '<div class="notice">' . icon('info', 18) . '<span>Langganan yang aktif pada bulan itu ditagih satu kali dengan tarif penuh. Setiap pelanggan menerima satu tagihan untuk semua layanannya yang belum ditagih pada periode tersebut.</span></div><div class="form-actions">' . submit('Terbitkan tagihan bulanan', 'check') . '</div></form></section>';
?>
