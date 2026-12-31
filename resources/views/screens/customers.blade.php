<?php
pageTitle('Pelanggan', 'Kelola kontak pelanggan dan langganan internet mereka.', $canWrite ? btn('Tambah pelanggan', screenUrl('customer_edit'), 'primary', 'plus') : '');
    echo '<section class="panel">';
    filterBar('customers', 'Cari nama, kode, atau wilayah', [1 => 'Aktif', 0 => 'Diarsipkan']);
    if (!$rows) emptyState('Tidak ada pelanggan yang ditampilkan.', 'users');
    else {
        echo '<div class="table-scroll"><table><thead><tr><th>Pelanggan</th><th>Kontak</th><th>Wilayah</th><th>Langganan aktif</th><th>Status</th>'.($canWrite ? '<th class="actions-col">Aksi</th>' : '').'</tr></thead><tbody>';
        foreach ($rows as $row) { ?>
            <tr><td><div class="table-person"><span class="customer-avatar shade-{!! (int) $row['id'] % 5 !!}">{{ initials($row['name']) }}</span><div><a class="table-link" href="{{ screenUrl('customer', ['id' => $row['id']]) }}">{{ $row['name'] }}</a><span class="table-sub">{{ $row['code'] }}</span></div></div></td><td>{{ $row['email'] ?: ($row['phone'] ?: '—') }}</td><td>{{ $row['area'] ?: '—' }}</td><td>{{ $row['services'] }}</td><td>{!! $row['active'] ? badge('paid', 'Aktif') : badge('void', 'Diarsipkan') !!}</td>@if ($canWrite)<td class="actions-col">{!! recordActions('customer', $row['id']) !!}</td>@endif</tr>
        <?php }
        echo '</tbody></table></div>';
    }
    pager('customers', $current, $pages, $total, $perPage);
    echo '</section>';
?>
