<?php
pageTitle('Bagan akun', 'Lihat saldo akun dan buka buku besar untuk setiap akun.', $canWrite ? btn('Saldo awal', route('opening'), '', 'book').btn('Tambah akun', screenUrl('account_new'), 'primary', 'plus') : '');
    ?>
    <section class="panel"><div class="table-scroll"><table><thead><tr><th>Kode</th><th>Nama akun</th><th>Jenis</th><th class="amount">Saldo per {{ idDate(bookDate()) }}</th><th>Buku besar</th>@if ($canWrite)<th class="actions-col">Aksi</th>@endif</tr></thead><tbody>
    <?php foreach ($rows as $row): $balance = in_array($row['type'], ['asset','expense'], true) ? $row['debit'] - $row['credit'] : $row['credit'] - $row['debit']; ?>
    <tr><td class="strong">{{ $row['code'] }}</td><td>{{ $row['name'] }}@if ($row['cash']) <span class="table-sub">Kas / bank</span>@endif </td><td>{{ accountTypes()[$row['type']] }}</td><td class="amount strong">{{ rp($balance) }}</td><td>{!! btn('Lihat mutasi', screenUrl('reports', ['type' => 'ledger', 'account' => $row['id']]), 'small', 'arrow-up-right') !!}</td>@if ($canWrite)<td class="actions-col">{!! recordActions('account', $row['id'], true, !$row['system_key']) !!}</td>@endif</tr>
    @endforeach </tbody></table></div></section>
