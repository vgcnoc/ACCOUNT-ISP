<?php
$actions = btn('Kembali', screenUrl('customers'), '', 'arrow-left');
    if ($canWrite) $actions .= btn('Edit pelanggan', screenUrl('customer_edit', ['id' => $id]), '', 'edit');
    if ($canWrite && $row['active']) $actions .= btn('Buat tagihan', screenUrl('invoice_new', ['customer' => $id]), 'primary', 'plus');
    pageTitle($row['name'], $row['code'] . ($row['area'] ? ' · ' . $row['area'] : ''), $actions);
    ?>
    <div class="detail-grid"><div class="detail-main"><section class="panel form-panel"><h2>Kontak pelanggan</h2><dl class="meta-grid"><div><dt>Email</dt><dd>{{ $row['email'] ?: '—' }}</dd></div><div><dt>Telepon</dt><dd>{{ $row['phone'] ?: '—' }}</dd></div><div><dt>Alamat</dt><dd>{!! nl2br(e($row['address'] ?: '—')) !!}</dd></div><div><dt>Status</dt><dd>{!! $row['active'] ? badge('paid', 'Aktif') : badge('void', 'Diarsipkan') !!}</dd></div></dl></section>
    <section class="panel"><div class="panel-heading"><h2>Langganan</h2></div>
    <?php if (!$subscriptions): emptyState('Pelanggan belum memiliki langganan.', 'wifi'); else: ?>
    <div class="table-scroll"><table><thead><tr><th>Paket layanan</th><th>Mulai</th><th>Berakhir</th><th class="amount">Tarif / bulan</th></tr></thead><tbody>
    @foreach ($subscriptions as $subscription) <tr><td><strong>{{ $subscription['plan'] }}</strong><span class="table-sub">{{ $subscription['location'] }}</span></td><td class="nowrap">{{ idDate($subscription['start_date']) }}</td><td class="nowrap">{{ idDate($subscription['end_date']) }}
        @if ($canWrite) <details class="reversal"><summary>Ubah tanggal</summary><?php formStart('end_subscription', 'customer', (int) $subscription['id'], 'stacked compact-form'); echo hidden('return_id', $id); input('Tanggal berakhir', 'end_date', $subscription['end_date'] ?? max(bookDate(), $subscription['start_date']), 'date', 'required'); echo submit('Simpan') . '</form>'; ?></details>@endif
    </td><td class="amount">{{ rp($subscription['price']) }}</td></tr>@endforeach </tbody></table></div>@endif </section>
    <section class="panel"><div class="panel-heading"><h2>Tagihan pelanggan</h2></div><?php invoiceTable(array_values(array_filter($ledger->invoices(), static fn($invoice) => (int) $invoice['customer_id'] === $id)), true); ?></section></div>
    @if ($canWrite && $row['active']) <aside class="panel form-panel sidebar-panel"><h2>Tambah langganan</h2><?php
    if (!$plans) echo '<p class="muted">Buat paket aktif terlebih dahulu.</p>' . btn('Tambah paket', screenUrl('plan_edit'), '', 'plus');
    else {
        formStart('add_subscription', 'customer', $id, 'stacked');
        echo hidden('customer', $id);
        selectField('Paket layanan', 'plan', fieldOptions($plans));
        input('Lokasi layanan', 'location', '', 'text', 'maxlength="150" placeholder="Opsional"');
        input('Tanggal mulai', 'start_date', bookDate(), 'date', 'required');
        echo submit('Tambah langganan', 'plus') . '</form>';
    } ?></aside>@endif </div>
