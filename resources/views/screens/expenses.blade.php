<?php
pageTitle('Pengeluaran', 'Catat biaya operasional, pembelian aset, dan utang pemasok.', $canWrite ? btn('Catat pengeluaran', screenUrl('expense_new'), 'primary', 'plus') : '');
    echo '<section class="panel">';
    filterBar('expenses', 'Cari pemasok, nomor, atau keterangan', ['open' => 'Belum dibayar', 'partial' => 'Dibayar sebagian', 'paid' => 'Lunas', 'late' => 'Jatuh tempo', 'void' => 'Dibatalkan']);
    if (!$rows) emptyState('Tidak ada pengeluaran yang ditampilkan.', 'wallet');
    else { ?>
        <div class="table-scroll"><table><thead><tr><th>Referensi</th><th>Pemasok dan transaksi</th><th>Tanggal</th><th class="amount">Nominal</th><th class="amount">Sisa utang</th><th>Status</th>@if ($canWrite)<th class="actions-col">Aksi</th>@endif</tr></thead><tbody>
        <?php foreach ($rows as $row): $state = status($row); ?><tr><td><a class="table-link" href="{{ screenUrl('expense', ['id' => $row['id']]) }}">{{ $row['number'] }}</a></td><td><strong>{{ $row['vendor'] }}</strong><span class="table-sub">{{ $row['description'] }}</span></td><td class="nowrap">{{ idDate($row['date']) }}</td><td class="amount strong">{{ rp($row['amount']) }}</td><td class="amount">{{ rp($state[0] === 'void' ? 0 : $row['amount'] - $row['paid']) }}</td><td>{!! badge(...$state) !!}</td>@if ($canWrite)<td class="actions-col">{!! $row['void_date'] ? btn('Detail', route('expense',['id' => $row['id']]),'small') : recordActions('expense', $row['id']) !!}</td>@endif</tr>@endforeach
        </tbody></table></div>
    <?php }
    pager('expenses', $current, $pages, $total, $perPage);
    echo '</section>';
?>
