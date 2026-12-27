@php
    $description = $type === 'ledger' ? 'Telusuri saldo awal, mutasi debit dan kredit, serta jurnal sumber setiap akun.' : 'Tinjau hasil usaha, saldo akun, dan kewajiban perusahaan.';
    pageTitle($type === 'ledger' ? 'Buku besar' : 'Laporan keuangan', $description, btn('Unduh CSV', route($reportRoute, $params + ['export' => 'csv']), '', 'download'));
@endphp

<nav class="report-tabs" aria-label="Jenis laporan">
    @foreach (reportNames() as $key => $label)
        <a @if ($key === $type) class="selected" aria-current="page" @endif href="{{ route($key === 'ledger' ? 'ledger_page' : 'reports', ['type' => $key, 'from' => $from, 'to' => $to]) }}">{{ $label }}</a>
    @endforeach
</nav>

<section class="panel">
    <form class="filter-bar report-filter" action="{{ route($reportRoute) }}" method="get">
        <input type="hidden" name="type" value="{{ $type }}">
        @if ($accountOptions)
            @php
                selectField('Akun', 'account', $accountOptions, $account);
            @endphp
        @endif
        @if ($periodReport)
            <label class="field"><span>Dari tanggal</span><input type="date" name="from" value="{{ $from }}" required></label>
        @endif
        <label class="field">
            <span>{{ $periodReport ? 'Sampai tanggal' : 'Per tanggal' }}</span>
            <input type="date" name="to" value="{{ $to }}" max="{{ bookDate() }}" required>
        </label>
        <button class="btn" type="submit">{!! icon('filter', 16) !!}Terapkan</button>
    </form>
    <div class="panel-heading report-heading">
        <div><h2>{{ reportNames()[$type] }}</h2><p>{{ ($periodReport ? idDate($from).' – ' : 'Per ').idDate($to) }}</p></div>
    </div>
    <div class="table-scroll">
        <table class="report-table">
            <thead>
                <tr>
                    @foreach ($labels as $index => $label)
                        <th @class(['amount' => in_array($index, $currency, true)])>{{ $label }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach ($rows as $cells)
                    @php
                        $kind = array_shift($cells);
                    @endphp
                    <tr @class([$kind.'-row' => $kind])>
                        @foreach ($cells as $i => $value)
                            @php
                                $money = in_array($i, $currency, true);
                                if ($money && $value !== null) $value = rp($value);
                                if (!$money && is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/D', $value)) $value = idDate($value);
                            @endphp
                            <td @class(['amount' => $money])>
                                @if ($i === 1 && isset($journals[$value]))
                                    <a class="table-link" href="{{ route('journal', ['id' => $journals[$value]]) }}">{{ $value }}</a>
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
</section>
