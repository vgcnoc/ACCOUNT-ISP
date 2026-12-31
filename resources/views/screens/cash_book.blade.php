@php
    $actions = btn('Laporan mutasi', route('reports', ['type' => 'cash']), '', 'chart');
    if ($canWrite) $actions .= btn('Transfer', route('cash_transfer'), '', 'plus').btn('Rekonsiliasi', route('reconcile'), 'primary', 'check');
    pageTitle('Kas dan bank', 'Catat pemindahan dana dan cocokkan mutasi dengan rekening koran.', $actions);
@endphp
<section class="panel">
    <div class="panel-heading"><h2>Riwayat rekonsiliasi</h2></div>
    @if (!$reconciliations)
        @php
            emptyState('Belum ada rekonsiliasi yang tersimpan.', 'wallet');
        @endphp
    @else
        <div class="table-scroll"><table><thead><tr><th>Referensi</th><th>Akun</th><th>Tanggal</th><th>Mutasi cocok</th><th class="amount">Saldo rekening koran</th><th>Status</th>@if ($canWrite)<th class="actions-col">Aksi</th>@endif</tr></thead><tbody>
            @foreach ($reconciliations as $record)
                <tr><td><a class="table-link" href="{{ route('reconciliation', ['id' => $record['id']]) }}">{{ $record['number'] }}</a></td><td>{{ $record['account'] }}</td>
                    <td>{{ idDate($record['date']) }}</td><td>{{ number($record['matched']) }}</td><td class="amount">{{ rp($record['closing_statement']) }}</td>
                    <td>{!! $record['void_date'] ? badge('void', 'Dibuka kembali') : badge('paid', 'Cocok') !!}</td>
                    @if ($canWrite)<td class="actions-col">{!! !$record['void_date'] && $record['latest_id'] === $record['id'] ? recordActions('reconciliation', $record['id']) : btn('Detail', route('reconciliation', ['id' => $record['id']]), 'small') !!}</td>@endif</tr>
            @endforeach
        </tbody></table></div>
    @endif
</section>
<section class="panel spaced">
    <div class="panel-heading"><h2>Riwayat transfer</h2></div>
    @if (!$transfers)
        @php
            emptyState('Belum ada transfer kas atau bank.', 'cash');
        @endphp
    @else
        <div class="table-scroll"><table><thead><tr><th>Referensi</th><th>Tanggal</th><th>Asal</th><th>Tujuan</th><th class="amount">Nominal</th><th>Status</th>@if ($canWrite)<th class="actions-col">Aksi</th>@endif</tr></thead><tbody>
            @foreach ($transfers as $transfer)
                <tr><td><a class="table-link" href="{{ route('cash_transfer_detail', ['id' => $transfer['id']]) }}">{{ $transfer['number'] }}</a></td>
                    <td>{{ idDate($transfer['date']) }}</td><td>{{ $transfer['from_account'] }}</td><td>{{ $transfer['to_account'] }}</td>
                    <td class="amount">{{ rp($transfer['amount']) }}</td><td>{!! $transfer['void_date'] ? badge('void', 'Dibalik') : badge('paid', 'Diposting') !!}</td>
                    @if ($canWrite)<td class="actions-col">{!! !$transfer['void_date'] ? recordActions('cash_transfer', $transfer['id']) : btn('Detail', route('cash_transfer_detail', ['id' => $transfer['id']]), 'small') !!}</td>@endif</tr>
            @endforeach
        </tbody></table></div>
    @endif
</section>
