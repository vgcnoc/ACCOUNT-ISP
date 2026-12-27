@php
    pageTitle('Rekonsiliasi kas dan bank', 'Centang mutasi yang terlihat pada rekening koran atau catatan kas.', btn('Kembali', route('cash_book'), '', 'arrow-left'));
    $selected = collect(old('lines', []))->map(static fn ($id) => is_scalar($id) ? (string) $id : '')->all();
@endphp
<section class="panel">
    <form class="filter-bar report-filter" method="get" action="{{ route('reconcile') }}">
        @php
            selectField('Akun kas atau bank', 'account', cashOptions($ledger), $account);
            input('Tanggal rekening koran', 'date', $date, 'date', 'required max="'.bookDate().'"');
        @endphp
        <button class="btn" type="submit">{!! icon('filter', 16) !!}Tampilkan mutasi</button>
    </form>
    @if (!$eligible)
        <div class="panel-heading report-heading"><p>Rekonsiliasi terakhir tercatat pada {{ idDate($previous['date']) }}. Pilih tanggal setelahnya untuk melanjutkan.</p>{!! btn('Lihat rekonsiliasi', route('reconciliation', ['id' => $previous['id']]), 'small', 'arrow-up-right') !!}</div>
    @else
        <div class="panel-heading report-heading"><div><h2>Mutasi yang belum dicocokkan</h2><p>Saldo buku per {{ idDate($date) }} · {{ rp($book) }}</p></div></div>
        @php
            formStart('reconcile_cash', 'reconcile');
            echo hidden('account', $account).hidden('date', $date);
        @endphp
        <div data-reconciliation data-opening="{{ $opening }}">
            @if ($lines)
                <div class="table-scroll"><table><thead><tr><th>Cocok</th><th>Tanggal</th><th>Jurnal</th><th>Keterangan</th><th class="amount">Masuk</th><th class="amount">Keluar</th></tr></thead><tbody>
                    @foreach ($lines as $line)
                        <tr><td><input class="match-box" type="checkbox" name="lines[]" value="{{ $line['id'] }}" data-net="{{ $line['debit'] - $line['credit'] }}"
                            aria-label="Cocokkan jurnal {{ $line['number'] }} {{ $line['description'] }}" @checked(in_array((string) $line['id'], $selected, true))></td>
                            <td>{{ idDate($line['date']) }}</td><td><a class="table-link" href="{{ route('journal', ['id' => $line['journal_id']]) }}">{{ $line['number'] }}</a></td>
                            <td>{{ $line['description'] }}</td><td class="amount">{{ rp($line['debit']) }}</td><td class="amount">{{ rp($line['credit']) }}</td></tr>
                    @endforeach
                </tbody></table></div>
            @else
                @php
                    emptyState('Tidak ada mutasi terbuka sampai tanggal ini.', 'cash');
                @endphp
            @endif
            <div class="form-panel report-heading">
                <dl class="meta-grid reconciliation-totals" aria-live="polite">
                    <div><dt>Saldo dari rekonsiliasi terakhir</dt><dd>{{ rp($opening) }}</dd></div>
                    <div><dt>Saldo setelah mutasi terpilih</dt><dd data-cleared-balance>{{ rp($opening) }}</dd></div>
                    <div><dt>Selisih terhadap rekening koran</dt><dd data-cleared-difference>—</dd></div>
                </dl>
                <div class="stacked narrow spaced">
                    @php
                        input('Saldo akhir rekening koran (Rp)', 'statement', old('statement'), 'number', 'required min="-999999999999" max="999999999999"');
                        textarea('Catatan rekonsiliasi', 'notes', (string) old('notes', ''), 500);
                    @endphp
                    <div class="form-actions">{!! submit('Simpan rekonsiliasi', 'check') !!}</div>
                </div>
            </div>
        </div></form>
    @endif
</section>
