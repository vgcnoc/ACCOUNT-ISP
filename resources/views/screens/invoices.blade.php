<?php
$actions = $canWrite ? btn('Tagih bulanan', screenUrl('recurring'), '', 'refresh') . btn('Buat tagihan', screenUrl('invoice_new'), 'primary', 'plus') : '';
    pageTitle('Tagihan pelanggan', 'Kelola tagihan layanan, pelunasan, dan piutang pelanggan.', $actions);
    echo '<section class="panel">';
    filterBar('invoices', 'Cari nomor tagihan atau pelanggan', ['open' => 'Belum dibayar', 'partial' => 'Dibayar sebagian', 'paid' => 'Lunas', 'late' => 'Jatuh tempo', 'void' => 'Dibatalkan']);
    invoiceTable($rows, false, $canWrite);
    pager('invoices', $current, $pages, $total, $perPage);
    echo '</section>';
?>
