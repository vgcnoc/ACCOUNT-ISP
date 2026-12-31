@php
    pageTitle($record['number'], 'Rekonsiliasi '.$record['account'].' · '.idDate($record['date']), btn('Kembali', route('cash_book'), '', 'arrow-left').($canWrite && !$record['void_date'] && $record['latest_id'] === $id ? recordActions('reconciliation', $id) : ''));
@endphp
<div class="detail-main">
    <section class="panel form-panel">
        <div class="section-title"><h2>Ringkasan pencocokan</h2>{!! $record['void_date'] ? badge('void', 'Dibuka kembali') : badge('paid', 'Cocok') !!}</div>
        <dl class="meta-grid">
            <div><dt>Saldo awal rekening koran</dt><dd>{{ rp($record['opening_statement']) }}</dd></div>
            <div><dt>Saldo akhir rekening koran</dt><dd>{{ rp($record['closing_statement']) }}</dd></div>
            <div><dt>Saldo buku saat rekonsiliasi disimpan</dt><dd>{{ rp($record['book_balance']) }}</dd></div>
            <div><dt>Mutasi buku yang belum tercermin di rekening koran</dt><dd>{{ rp($record['book_balance'] - $record['closing_statement']) }}</dd></div>
            @if ($record['notes'])<div><dt>Catatan</dt><dd>{{ $record['notes'] }}</dd></div>@endif
            @if ($record['void_date'])<div><dt>Alasan dibuka kembali</dt><dd>{{ $record['void_reason'] }}</dd></div>@endif
        </dl>
        @if ($canWrite && !$record['void_date'] && (int) $record['latest_id'] === $id)
            @include('partials.correction-form', ['operation' => 'reopen_reconciliation', 'return' => 'reconciliation', 'label' => 'Buka kembali rekonsiliasi', 'confirm' => 'Buka kembali'])
        @endif
    </section>
    <section class="panel">
        <div class="panel-heading"><h2>Mutasi yang dicocokkan</h2></div>
        @if (!$matches)
            @php
                emptyState('Rekonsiliasi ini tidak memiliki mutasi baru.', 'cash');
            @endphp
        @else
            <div class="table-scroll"><table><thead><tr><th>Tanggal</th><th>Jurnal</th><th>Keterangan</th><th class="amount">Kas masuk</th><th class="amount">Kas keluar</th></tr></thead><tbody>
                @foreach ($matches as $line)
                    <tr><td>{{ idDate($line['date']) }}</td><td><a class="table-link" href="{{ route('journal', ['id' => $line['journal_id']]) }}">{{ $line['number'] }}</a></td>
                        <td>{{ $line['description'] }}</td><td class="amount">{{ rp($line['debit']) }}</td><td class="amount">{{ rp($line['credit']) }}</td></tr>
                @endforeach
            </tbody></table></div>
        @endif
    </section>
</div>
