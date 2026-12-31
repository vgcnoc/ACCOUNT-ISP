@php
    $actions = btn('Unduh CSV', route($reportRoute, $params + ['export' => 'csv']), '', 'download')
        .'<button class="btn primary" type="button" data-print>'.icon('print', 16).'Cetak / PDF</button>';
    pageTitle($type === 'ledger' ? 'Buku besar' : 'Laporan keuangan', $company, $actions);
    $tabs = ['package', 'income', 'balance', 'equity', 'cashflow'];
    $names = reportNames();
@endphp

<nav class="report-tabs" aria-label="Jenis laporan">
    @foreach ($tabs as $key)
        <a @if ($key === $type) class="selected" aria-current="page" @endif href="{{ route('reports', compact('from', 'to', 'compare') + ['type' => $key]) }}">{{ $names[$key] }}</a>
    @endforeach
    <details class="report-menu">
        <summary @class(['selected' => !in_array($type, $tabs)])>{{ in_array($type, $tabs) ? 'Laporan lainnya' : $names[$type] }} {!! icon('chevron-down',14) !!}</summary>
        <div>
            @foreach (array_diff_key($names, array_flip($tabs)) as $key => $label)
                <a href="{{ route($key === 'ledger' ? 'ledger_page' : 'reports', compact('from','to') + ['type' => $key]) }}">{{ $label }}</a>
            @endforeach
        </div>
    </details>
</nav>
<form class="panel filter-bar report-filter" action="{{ route($reportRoute) }}" method="get">
    <input type="hidden" name="type" value="{{ $type }}">
    @php
        if ($accountOptions) selectField('Akun', 'account', $accountOptions, $account);
    @endphp
    @if ($periodReport)
        <label class="field"><span>Dari tanggal</span><input type="date" name="from" value="{{ $from }}" max="{{ bookDate() }}" required></label>
    @endif
    <label class="field"><span>{{ $periodReport ? 'Sampai tanggal' : 'Per tanggal' }}</span>
        <input type="date" name="to" value="{{ $to }}" max="{{ bookDate() }}" required>
    </label>
    @php
        if ($comparable) selectField('Bandingkan dengan', 'compare', ['' => 'Tanpa pembanding', 'previous' => $periodReport ? 'Periode sebelumnya' : 'Akhir bulan lalu', 'year' => 'Tahun lalu'], $compare, false);
    @endphp
    <button class="btn primary" type="submit">{!! icon('filter', 16) !!}Terapkan</button>
    @if ($periodReport)
        <a class="btn" href="{{ route($reportRoute, array_replace($params, ['from' => substr($to, 0, 4).'-01-01'])) }}">Sejak Januari</a>
    @endif
</form>

@if ($type === 'flow_detail')
    <label class="check-field spaced"><input type="checkbox" data-review-only>Tampilkan hanya mutasi yang perlu ditinjau</label>
@endif
@foreach ($documents as $document)
    @php
        $key = $document['key'];
        $labels = $document['labels'];
        $journals = $document['journals'];
        $isStatement = in_array($key, $tabs);
    @endphp
    <section class="panel statement spaced">
        <header class="statement-head">
            <div>
                <div class="company-name">{{ $company }}@if ($demo) · DEMO @endif</div>
                <h2>{{ $names[$key] }}{{ $accountName ? ' · '.$accountName : '' }}</h2>
                <p>{{ $document['period'] }} @if ($document['comparison']) · Pembanding {{ $document['comparison'] }} @endif</p>
            </div>
            @if ($key === 'cashflow')
                {!! btn('Rincian arus kas', route('reports', compact('from','to') + ['type' => 'flow_detail']), 'small', 'arrow-up-right') !!}
            @elseif ($key === 'flow_detail')
                {!! btn('Arus kas', route('reports', compact('from','to') + ['type' => 'cashflow']), 'small', 'arrow-left') !!}
            @else
                <span class="muted">Rupiah · IDR</span>
            @endif
        </header>
        <div class="table-scroll">
            <table @class(['report-table', 'main-report' => $isStatement, 'wide-report' => count($labels) >= 7])>
                <thead><tr>
                    @foreach ($labels as $index => $label)
                        <th @class(['amount' => in_array($index, $document['currency'], true)])>{{ $label }}</th>
                    @endforeach
                </tr></thead>
                <tbody>
                @foreach ($document['rows'] as $cells)
                    @php
                        $kind = array_shift($cells);
                        $accountId = ($isStatement || $key === 'trial') ? ($accountsByCode[$cells[0]] ?? null) : null;
                    @endphp
                    <tr @class([$kind.'-row' => $kind, 'needs-review' => $key === 'flow_detail' && $cells[3] === 'Perlu ditinjau'])>
                        @foreach ($cells as $i => $value)
                            @php
                                $money = in_array($i, $document['currency'], true);
                                if ($money && $value !== null) $value = rp($value);
                                if (!$money && is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/D', $value)) $value = idDate($value);
                            @endphp
                            <td data-label="{{ $labels[$i] }}" @class(['amount' => $money])>
                                @if ($i === 1 && isset($journals[$value]))
                                    <a class="table-link" href="{{ route('journal', ['id' => $journals[$value]]) }}">{{ $value }}</a>
                                @elseif ($i === 1 && $accountId)
                                    <a class="ledger-link" href="{{ route('ledger_page', ['account' => $accountId, 'from' => $from, 'to' => $to]) }}">{{ $value }} {!! icon('arrow-up-right', 13) !!}</a>
                                @elseif ($key === 'flow_detail' && $i === 3 && $value === 'Perlu ditinjau')
                                    {!! badge('late', $value) !!}
                                @else
                                    {{ $value }}
                                @endif
                            </td>
                        @endforeach
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <footer class="statement-footer">Diakses oleh {{ $user->name }} · {{ idDate(bookDate()) }}<span>{{ $to <= $ledger->setting('locked_through') ? 'Periode terkunci' : 'Periode terbuka' }}</span></footer>
    </section>
@endforeach
@if ($type === 'package')
    <section class="panel statement spaced">
        <header class="statement-head"><div>
            <div class="company-name">{{ $company }}@if ($demo) · DEMO @endif</div>
            <h2>Catatan atas laporan keuangan</h2>
            <p>{{ idDate($from) }} – {{ idDate($to) }}</p>
        </div></header>
        <div class="form-panel">
            <p class="notes-body">{{ $notes ?: 'Belum ada catatan untuk periode ini.' }}</p>
            @if ($canWrite && $to > $ledger->setting('locked_through'))
                <details class="asset-profile spaced notes-form">
                    <summary>{!! icon('edit',15) !!} Ubah catatan</summary>
                    @php
                        formStart('save_notes', 'reports', class: 'stacked spaced');
                    @endphp
                        <input type="hidden" name="type" value="package">
                        <input type="hidden" name="from" value="{{ $from }}">
                        <input type="hidden" name="to" value="{{ $to }}">
                        <label class="field"><span>Kebijakan akuntansi, rincian saldo, dan informasi penting periode ini</span>
                            <textarea name="notes" rows="9" maxlength="12000">{{ $notes }}</textarea>
                        </label>
                        {!! submit('Simpan catatan', 'check') !!}
                    </form>
                </details>
            @endif
        </div>
    </section>
@endif
