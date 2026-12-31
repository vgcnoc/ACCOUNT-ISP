<?php
if ($print) {
        echo '<div class="print-actions">' . btn('Kembali ke tagihan', screenUrl('invoice', ['id' => $id]), '', 'arrow-left') . '<button class="btn primary" type="button" data-print>' . icon('print', 16) . 'Cetak atau simpan PDF</button></div>';
        invoiceDocument($row, $items);
        return;
    }
    $remaining = $row['total'] - $row['paid'];
    pageTitle($row['number'], 'Tagihan pelanggan · ' . $row['customer'], btn('Kembali', screenUrl('invoices'), '', 'arrow-left') . btn('Lihat jurnal', screenUrl('journal', ['id' => $journal['id']]), '', 'book') . ($canWrite && !$row['void_date'] ? recordActions('invoice', $id) : '').btn('Cetak', printableLink($row), 'primary', 'print'));
    echo '<div class="detail-grid"><div class="detail-main">';
    invoiceDocument($row, $items);
    paymentHistory($payments, 'payment', 'invoice', $id, $canWrite && !$row['void_date']);
    echo '</div>';
    if ($canWrite && !$row['void_date']) {
        echo '<aside class="panel form-panel sidebar-panel"><h2>' . ($remaining > 0 ? 'Catat pembayaran' : 'Pengelolaan tagihan') . '</h2>';
        if ($remaining > 0) paymentForm($ledger, 'invoice', $id, $remaining);
        if (!$row['paid']) voidForm('invoice', $id, 'invoice', 'Batalkan tagihan', $id);
        else echo '<p class="muted fine-print">Pembayaran aktif perlu dibalik sebelum tagihan dapat dibatalkan.</p>';
        echo '</aside>';
    }
    echo '</div>';
?>
