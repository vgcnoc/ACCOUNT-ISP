@php
    $range = ['from' => $from, 'to' => $end];
    $incomeUrl = route('reports', ['type' => 'income'] + $range);
    $cashUrl = route('reports', ['type' => 'cash'] + $range);
    $metrics = [
        ['Pendapatan', 'revenue', 'arrow-down-left', 'green'],
        ['Beban usaha', 'expense', 'arrow-up-right', 'orange'],
        ['Laba bersih', 'profit', 'trend', 'blue'],
    ];
    $cashChange = $cashIn[5] - $cashOut[5];
@endphp
<section class="page-heading">
    <div><h1>Ringkasan keuangan</h1></div>
    <div class="heading-actions">
        <form class="month-filter" method="get" action="{{ route('dashboard') }}">
            <label class="btn month-picker">{!! icon('calendar', 17) !!} {{ idDate($from, 'month') }} {!! icon('chevron-down', 14) !!}
                <input aria-label="Periode dasbor" type="month" name="month" value="{{ $selection }}" max="{{ date('Y-m') }}" data-auto-submit>
            </label>
            <noscript><button class="btn">Tampilkan</button></noscript>
        </form>
        @if ($canWrite)
            {!! btn('Buat tagihan', route('invoice_new'), 'primary', 'plus') !!}
        @else
            {!! btn('Paket laporan', route('reports', ['type' => 'package'] + $range), 'primary', 'chart') !!}
        @endif
    </div>
</section>
<section class="metric-grid" aria-label="Indikator keuangan">
    <a class="metric panel cash-card" href="{{ $cashUrl }}">
        <svg class="engraving" viewBox="0 0 210 142" fill="none" aria-hidden="true">
            @for ($i = 0; $i < 22; $i++)
                <path d="M{{ $i * 4 }} 155 C 140 {{ 125 + $i * 3 }}, 103 {{ 18 + $i * 4 }}, 230 {{ 6 + $i * 4 }}" />
            @endfor
        </svg>
        <div class="metric-label"><span class="metric-icon">{!! icon('wallet', 18) !!}</span>Kas dan bank</div>
        <strong>{{ rp($cashTotal) }}</strong>
        <div class="metric-foot">{{ $cashChange > 0 ? '+' : '' }}{{ rp($cashChange) }} periode ini</div>
    </a>
    @foreach ($metrics as [$label, $key, $symbol, $color])
        @php
            $before = $prior[$key];
            $difference = $before ? ($period[$key] - $before) / abs($before) * 100 : 0;
            $good = $key === 'expense' ? $difference <= 0 : $difference >= 0;
        @endphp
        <a class="metric panel" href="{{ $incomeUrl }}">
            <div class="metric-label"><span class="metric-icon {{ $color }}">{!! icon($symbol,18) !!}</span>{{ $label }}</div>
            <strong>{{ rp($period[$key]) }}</strong>
            <div class="metric-foot">
                @if ($before)
                    <span class="delta {{ $good ? 'positive' : 'negative' }}">{!! $difference == 0 ? '' : icon($difference > 0 ? 'arrow-up-right' : 'arrow-down-left', 13) !!}{{ number_format(abs($difference), 1, ',', '.') }}%</span> dari bulan lalu
                @else
                    {{ idDate($from, 'month') }}
                @endif
            </div>
        </a>
    @endforeach
</section>

<div class="dashboard-charts">
    <section class="panel chart-panel">
        <div class="panel-heading">
            <h2>Kinerja keuangan</h2>
            <div class="chart-switch">
                <button type="button" aria-pressed="true" data-plot="profit">Laba rugi</button>
                <button type="button" aria-pressed="false" data-plot="cash">Mutasi kas</button>
            </div>
        </div>
        <div class="chart-legend"><span><i class="legend-dot rich"></i><span data-primary>Pendapatan</span></span><span><i class="legend-dot soft"></i><span data-secondary>Beban usaha</span></span></div>
        <div class="chart-body">
            <canvas id="financeChart" role="img" aria-label="Grafik enam bulan, rincian tersedia di bawah grafik" data-series="{{ json_encode(compact('labels','revenue','expense','cashIn','cashOut')) }}"></canvas>
            <div class="chart-tooltip" hidden></div>
        </div>
        <details class="chart-data"><summary>Tabel data grafik</summary>
            <div class="table-scroll"><table>
                <thead><tr><th>Bulan</th><th class="amount">Pendapatan</th><th class="amount">Beban usaha</th><th class="amount">Kas masuk</th><th class="amount">Kas keluar</th></tr></thead>
                <tbody>@foreach ($labels as $i => $label)
                    <tr><td>{{ $label }}</td>@foreach ([$revenue,$expense,$cashIn,$cashOut] as $series)<td class="amount">{{ rp($series[$i]) }}</td>@endforeach</tr>
                @endforeach</tbody>
            </table></div>
        </details>
    </section>
    <section class="panel collection-panel">
        <div class="panel-heading"><h2>Status penagihan</h2><span class="muted">{{ idDate($from, 'tick') }} {{ substr($from,0,4) }}</span></div>
        <div class="donut-wrap">
            <div class="donut" data-parts="{{ json_encode(array_values($buckets)) }}" aria-hidden="true">
                <div class="donut-center"><strong>{{ $total ? number_format(100 * $buckets['paid'] / $total, 1, ',', '.').'%' : '—' }}</strong><span>Tertagih</span></div>
            </div>
        </div>
        <div class="collection-legend">
            @foreach (['paid' => 'Diterima', 'open' => 'Belum jatuh tempo', 'late' => 'Lewat jatuh tempo'] as $key => $label)
                <div><span><i class="legend-dot {{ $key }}"></i>{{ $label }}</span><strong>{{ rp($buckets[$key]) }}</strong></div>
            @endforeach
        </div>
    </section>
</div>
<div class="dashboard-charts">
    <section class="panel recent-panel">
        <div class="panel-heading"><h2>Tagihan terbaru</h2>{!! btn('Lihat semua', route('invoices'), 'small', 'arrow-right') !!}</div>
        @include('partials.invoice-table', ['rows' => array_slice($latest, 0, 5), 'compact' => true, 'asOf' => $end, 'actionsEnabled' => $canWrite])
    </section>
    <section class="panel position-panel">
        <div class="panel-heading"><h2>Posisi saldo</h2><span class="muted">{{ idDate($end) }}</span></div>
        @foreach ($balances as $item)
            <a href="{{ route('ledger_page', ['account' => $item['id']] + $range) }}">
                <span class="metric-icon blue">{!! icon($item['system_key'] === 'cash' ? 'wallet' : 'building', 18) !!}</span>
                <span>{{ $item['name'] }}<strong>{{ rp($item['debit'] - $item['credit']) }}</strong></span>{!! icon('chevron-right', 16) !!}
            </a>
        @endforeach
        <a href="{{ route('reports', ['type' => 'aging'] + $range) }}"><span class="metric-icon orange">{!! icon('invoice',18) !!}</span>
            <span>Piutang · {{ number($outstanding) }} tagihan<strong>{{ rp($receivables) }}</strong></span>{!! icon('chevron-right',16) !!}
        </a>
        {!! btn('Buka paket laporan', route('reports', ['type' => 'package'] + $range), 'small', 'chart') !!}
    </section>
</div>
