<?php
pageTitle('Paket layanan', 'Atur tarif dan paket koneksi untuk langganan pelanggan.', $canWrite ? btn('Tambah paket', screenUrl('plan_edit'), 'primary', 'plus') : '');
    echo '<section class="panel">';
    if (!$rows) emptyState('Belum ada paket layanan.', 'wifi');
    else { ?>
        <div class="table-scroll"><table><thead><tr><th>Paket</th><th>Kecepatan</th><th class="amount">Tarif / bulan</th><th>Pajak</th><th>Langganan aktif</th><th>Status</th>@if ($canWrite) <th>Aksi</th>@endif </tr></thead><tbody>
        @foreach ($rows as $row) <tr><td><strong>{{ $row['name'] }}</strong></td><td>{{ $row['speed'] ?: '—' }}</td><td class="amount">{{ rp($row['price']) }}</td><td>{{ str_replace('.', ',', (string) ($row['tax'] / 100)) }}%</td><td>{{ $row['services'] }}</td><td>{!! $row['active'] ? badge('paid', 'Aktif') : badge('void', 'Diarsipkan') !!}</td>@if ($canWrite) <td>{!! btn('Edit', screenUrl('plan_edit', ['id' => $row['id']]), 'small', 'edit') !!}</td>@endif </tr>@endforeach </tbody></table></div>
    <?php }
    echo '</section>';
?>
