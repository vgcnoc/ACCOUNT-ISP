<?php
echo '<section class="panel"><div class="panel-heading"><h2>Riwayat pembayaran</h2></div>';
    if (!$rows) { emptyState('Belum ada pembayaran tercatat.', 'cash'); echo '</section>'; return; }
    echo '<div class="table-scroll"><table><thead><tr><th>Tanggal</th><th>Akun</th><th>Referensi</th><th class="amount">Nominal</th><th>Status</th>'.($canReverse ? '<th class="actions-col">Aksi</th>' : '').'</tr></thead><tbody>';
    foreach ($rows as $payment) {
        echo '<tr><td class="nowrap">' . e(idDate($payment['date'])) . '</td><td>' . e($payment['account']) . '</td><td>' . e($payment['reference'] ?: '—') . '</td><td class="amount strong">' . e(rp($payment['amount'])) . '</td><td>';
        echo $payment['void_date'] ? badge('void', 'Dibalik') : badge('paid', 'Tercatat');
        echo '</td>';
        if ($canReverse) echo '<td class="actions-col">'.($payment['void_date'] ? '—' : recordActions($source, $payment['id'])).'</td>';
        echo '</tr>';
    }
    echo '</tbody></table></div></section>';
?>
