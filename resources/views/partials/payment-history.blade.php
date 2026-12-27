<?php
echo '<section class="panel"><div class="panel-heading"><h2>Riwayat pembayaran</h2></div>';
    if (!$rows) { emptyState('Belum ada pembayaran tercatat.', 'cash'); echo '</section>'; return; }
    echo '<div class="table-scroll"><table><thead><tr><th>Tanggal</th><th>Akun</th><th>Referensi</th><th class="amount">Nominal</th><th>Status</th></tr></thead><tbody>';
    foreach ($rows as $payment) {
        echo '<tr><td class="nowrap">' . e(idDate($payment['date'])) . '</td><td>' . e($payment['account']) . '</td><td>' . e($payment['reference'] ?: '—') . '</td><td class="amount strong">' . e(rp($payment['amount'])) . '</td><td>';
        echo $payment['void_date'] ? badge('void', 'Dibalik') : badge('paid', 'Tercatat');
        if (!$payment['void_date'] && $canReverse) voidForm($source, (int) $payment['id'], $page, 'Balikkan', $id);
        echo '</td></tr>';
    }
    echo '</tbody></table></div></section>';
?>
