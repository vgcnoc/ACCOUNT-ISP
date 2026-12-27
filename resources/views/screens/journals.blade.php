<?php
pageTitle('Jurnal umum', 'Telusuri jurnal otomatis, penyesuaian, dan pembalikan transaksi.', $canWrite ? btn('Buat jurnal', screenUrl('journal_new'), 'primary', 'plus') : '');
    echo '<section class="panel">';
    filterBar('journals', 'Cari nomor jurnal atau keterangan', journalSources());
    if (!$rows) emptyState('Tidak ada jurnal yang ditampilkan.', 'book');
    else { ?>
        <div class="table-scroll"><table><thead><tr><th>Nomor jurnal</th><th>Tanggal</th><th>Keterangan</th><th>Sumber</th><th class="amount">Total debit</th></tr></thead><tbody>
        @foreach ($rows as $row) <tr><td><a class="table-link" href="{{ screenUrl('journal', ['id' => $row['id']]) }}">{{ $row['number'] }}</a></td><td class="nowrap">{{ idDate($row['date']) }}</td><td>{{ $row['description'] }}</td><td>{!! badge($row['source'] === 'reversal' ? 'void' : 'neutral', journalSources()[$row['source']]) !!}</td><td class="amount strong">{{ rp($row['total']) }}</td></tr>@endforeach
        </tbody></table></div>
    <?php }
    pager('journals', $current, $pages, $total, $perPage);
    echo '</section>';
?>
