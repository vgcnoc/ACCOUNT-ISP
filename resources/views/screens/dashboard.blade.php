<?php
$actions = '<form class="month-filter" method="get" action="' . e(screenUrl('dashboard')) . '">' . '<label class="btn month-picker">' . icon('calendar', 17) . '<span>' . e(idDate($month->format('Y-m-d'), 'month'))
        . '</span>' . icon('chevron-down', 14) . '<input aria-label="Periode dasbor" type="month" name="month" value="' . e($selection) . '" max="' . date('Y-m') . '" data-auto-submit></label><noscript><button class="btn">Tampilkan</button></noscript></form>';
    if ($canWrite) $actions .= btn('Buat tagihan', screenUrl('invoice_new'), 'primary', 'plus');
    pageTitle('Ringkasan keuangan', 'Pantau pendapatan, beban usaha, dan tagihan pelanggan.', $actions);
    $metrics = [
        ['Pendapatan', $period['revenue'], 'cash', 'purple', $prior['revenue'], false],
        ['Beban usaha', $period['expense'], 'wallet', 'orange', $prior['expense'], true],
        ['Laba bersih', $period['profit'], 'trend', 'green', $prior['profit'], false],
        ['Piutang pelanggan', $receivables, 'invoice', 'blue', null, false],
    ];
    ?>
    <section class="metric-grid" aria-label="Indikator keuangan">
        @foreach ($metrics as [$label, $amount, $symbol, $color, $before, $inverse])
        <article class="metric panel"><div class="metric-label"><span class="metric-icon {{ $color }}">{!! icon($symbol, 19) !!}</span><span>{{ $label }}</span></div><strong>{{ rp($amount) }}</strong>
        <div class="metric-foot">
            <?php if ($before): $difference = ($amount - $before) / abs($before) * 100; $good = $inverse ? $difference <= 0 : $difference >= 0; ?>
                <span class="delta {!! $good ? 'positive' : 'negative' !!}">{!! $difference === 0.0 ? '' : icon($difference >= 0 ? 'arrow-up-right' : 'arrow-down-left', 12) !!}{{ number_format(abs($difference), 1, ',', '.') }}%</span><span>vs bulan lalu</span>
            @elseif ($before === null) <span class="metric-dot"></span><span>{{ number($outstanding) }} tagihan belum lunas</span>
            @else <span>Periode {{ idDate($month->format('Y-m-d'), 'month') }}</span>@endif
        </div></article>
        @endforeach
    </section>

    <div class="dashboard-charts">
        <section class="panel chart-panel"><div class="panel-heading"><div><h2>Kinerja keuangan</h2><p>Pendapatan dan beban dalam 6 bulan terakhir</p></div><a class="icon-button chart-link" href="{{ screenUrl('reports', ['type' => 'income', 'from' => $month->format('Y-m-d'), 'to' => $end]) }}" aria-label="Buka laporan laba rugi" title="Buka laporan laba rugi">{!! icon('arrow-up-right', 17) !!}</a></div>
            <div class="chart-legend"><span><i class="legend-dot rich"></i>Pendapatan</span><span><i class="legend-dot soft"></i>Beban usaha</span></div>
            <div class="chart-body"><canvas id="financeChart" role="img" aria-label="Grafik pendapatan dan beban enam bulan, rincian tersedia di bawah grafik" data-series="{{ json_encode(['labels' => $labels, 'revenue' => $revenue, 'expense' => $expense]) }}"></canvas><div class="chart-tooltip" hidden></div></div>
            <details class="chart-data"><summary>Tabel data grafik</summary><div class="table-scroll"><table><thead><tr><th>Bulan</th><th class="amount">Pendapatan</th><th class="amount">Beban usaha</th></tr></thead><tbody>@foreach ($labels as $i => $label) <tr><td>{{ $label }}</td><td class="amount">{{ rp($revenue[$i]) }}</td><td class="amount">{{ rp($expense[$i]) }}</td></tr>@endforeach </tbody></table></div></details>
        </section>
        <section class="panel collection-panel"><div class="panel-heading"><div><h2>Status tagihan</h2><p>Tagihan terbit {{ idDate($month->format('Y-m-d'), 'month') }}</p></div></div>
            <div class="donut-wrap"><div class="donut" data-parts="{{ json_encode(array_values($buckets)) }}" aria-hidden="true"><div class="donut-center"><span>Total tagihan</span><strong>{{ rp($total) }}</strong></div></div></div>
            <div class="collection-legend">
                @foreach (['paid' => 'Diterima', 'open' => 'Belum jatuh tempo', 'late' => 'Lewat jatuh tempo'] as $key => $label)
                <div><span><i class="legend-dot {{ $key }}"></i>{{ $label }}</span><strong>{{ rp($buckets[$key]) }}</strong></div>
                @endforeach
            </div>
        </section>
    </div>
    <section class="panel recent-panel"><div class="panel-heading"><div><h2>Tagihan terbaru</h2><p>Tagihan pelanggan yang baru diterbitkan</p></div>{!! btn('Lihat semua', screenUrl('invoices'), 'small', 'arrow-right') !!}</div><?php invoiceTable(array_slice($latest, 0, 5), true); ?></section>
