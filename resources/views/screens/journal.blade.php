<?php
$actions = btn('Kembali', screenUrl('journals'), '', 'arrow-left');
    if ($related) $actions .= btn('Buka transaksi sumber', screenUrl($related[0], ['id' => $related[1]]), '', 'arrow-up-right');
    if ($canWrite && $row['source'] === 'manual' && !$reversed) $actions .= recordActions('manual', $id);
    if ($canWrite && !$reversed && in_array($row['source'], ['invoice','expense','payment','expense_payment','cash_transfer'], true)) {
        $actions .= recordActions($row['source'], $row['source_id']);
    }
    pageTitle($row['number'], $row['description'], $actions);
    ?>
    <section class="panel"><div class="panel-heading"><div><h2>Rincian jurnal</h2><p>{{ idDate($row['date']) }} · {{ journalSources()[$row['source']] }}@if ($row['author'])  · {{ $row['author'] }}@endif </p></div>@if ($reversed) {!! btn('Buka jurnal pembalik', screenUrl('journal', ['id' => $reversed['id']]), 'small', 'arrow-up-right') !!}@endif </div>
    <div class="table-scroll"><table><thead><tr><th>Kode</th><th>Akun</th><th class="amount">Debit</th><th class="amount">Kredit</th></tr></thead><tbody>
    @foreach ($lines as $line) <tr><td>{{ $line['code'] }}</td><td>{{ $line['name'] }}</td><td class="amount">{{ rp($line['debit']) }}</td><td class="amount">{{ rp($line['credit']) }}</td></tr>@endforeach
    <tr class="total-row"><th colspan="2">Total</th><td class="amount">{{ rp(array_sum(array_column($lines, 'debit'))) }}</td><td class="amount">{{ rp(array_sum(array_column($lines, 'credit'))) }}</td></tr></tbody></table></div></section>
    @php
        $netCash = array_sum(array_map(fn ($line) => $line['cash'] ? $line['debit'] - $line['credit'] : 0, $lines));
    @endphp
    @if ($row['source'] === 'manual' && $netCash)
        @php
            $group = $ledger->setting('cashflow.'.$id);
            $groups = \App\Accounting\CashFlow::GROUPS;
        @endphp
        <section class="panel form-panel spaced">
            <h2>Arus kas · {{ rp($netCash) }}</h2>
            <p class="muted fine-print">Gunakan satu kelompok aktivitas per jurnal. Pisahkan transaksi yang berbeda kelompok.</p>
            @if ($canWrite && $row['date'] > $ledger->setting('locked_through'))
                @php
                    formStart('classify_flow', 'journal', $id, 'stacked narrow');
                    selectField('Kelompok aktivitas', 'category', ['' => 'Pilih klasifikasi'] + $groups, $group);
                @endphp
                    {!! submit('Simpan klasifikasi', 'check') !!}
                </form>
            @else
                <p>{{ $groups[$group] ?? 'Belum diklasifikasikan' }}</p>
            @endif
        </section>
    @endif
    @if ($canWrite && $row['source'] === 'manual' && !$reversed) <section class="panel form-panel narrow spaced"><?php voidForm('manual', $id, 'journal', 'Buat jurnal pembalik', $id); ?></section>@endif
