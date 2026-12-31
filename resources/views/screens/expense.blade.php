<?php
pageTitle($row['number'], $row['description'], btn('Kembali', screenUrl('expenses'), '', 'arrow-left') . btn('Lihat jurnal', screenUrl('journal', ['id' => $journal['id']]), '', 'book').($canWrite && !$row['void_date'] ? recordActions('expense', $id) : ''));
    ?>
    <div class="detail-grid"><div class="detail-main"><section class="panel form-panel"><div class="section-title"><h2>Rincian pengeluaran</h2>{!! badge(...status($row)) !!}</div><dl class="meta-grid">
        <div><dt>Pemasok</dt><dd>{{ $row['vendor'] }}</dd></div><div><dt>Akun</dt><dd>{{ $row['account'] }}</dd></div><div><dt>Tanggal</dt><dd>{{ idDate($row['date']) }}</dd></div><div><dt>Jatuh tempo</dt><dd>{{ idDate($row['due_date']) }}</dd></div><div><dt>Nominal</dt><dd>{{ rp($row['amount']) }}</dd></div><div><dt>Sisa utang</dt><dd>{{ rp($row['void_date'] ? 0 : $remaining) }}</dd></div>@if ($row['cash_name']) <div><dt>Dibayar dari</dt><dd>{{ $row['cash_name'] }}</dd></div>@endif </dl></section>
        @if ($asset)
            <section class="panel form-panel"><h2>Aset terkait</h2><a class="table-link" href="{{ route('asset', ['id' => $asset['id']]) }}">{{ $asset['code'] }} {!! icon('arrow-up-right', 14) !!}</a></section>
        @endif
        <?php if ($row['cash_account_id'] === null) paymentHistory($payments, 'expense_payment', 'expense', $id, $canWrite && !$row['void_date']); ?>
    </div>@if ($canWrite && !$row['void_date']) <aside class="panel form-panel sidebar-panel"><h2>{!! $remaining > 0 ? 'Bayar utang pemasok' : 'Pengelolaan pengeluaran' !!}</h2>
    <?php if ($remaining > 0) paymentForm($ledger, 'expense', $id, $remaining);
    if ($asset) echo '<p class="muted fine-print">Pembatalan perolehan tersedia dari detail aset.</p>';
    elseif ($row['cash_account_id'] !== null || !$row['paid']) voidForm('expense', $id, 'expense', 'Balikkan pengeluaran', $id);
    else echo '<p class="muted fine-print">Pembayaran aktif perlu dibalik sebelum pengeluaran dapat dibatalkan.</p>'; ?>
    </aside>@endif </div>
