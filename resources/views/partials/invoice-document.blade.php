<?php
$state = status($row);
    $snapshot = json_decode($row['snapshot'], true, flags: JSON_THROW_ON_ERROR);
    $company = $snapshot['company'];
    $client = $snapshot['client'];
    ?>
    <article class="panel invoice-paper">
        <div class="paper-top"><div><span class="brand-mark">{!! icon('logo', 22) !!}</span><h2>{{ $company['company'] ?: 'Neraca ISP' }}</h2><p>{!! nl2br(e($company['address'])) !!}</p><p>{{ $company['email'] }}@if ($company['email'] && $company['phone'])  · @endif {{ $company['phone'] }}</p></div>
        <div class="paper-number"><h2>{{ str_starts_with($row['number'], 'SAP-') ? 'Saldo awal piutang' : 'Tagihan' }}</h2><strong>{{ $row['number'] }}</strong>{!! badge(...$state) !!}</div></div>
        <div class="paper-info"><div><span>Ditagihkan kepada</span><strong>{{ $client['name'] }}</strong><p>{!! nl2br(e($client['address'])) !!}</p><p>{{ $client['email'] }}</p></div><div><span>Tanggal terbit</span><strong>{{ idDate($row['issue_date']) }}</strong></div><div><span>Jatuh tempo</span><strong>{{ idDate($row['due_date']) }}</strong></div></div>
        @if ($row['billing_month']) <p class="period-line">Periode layanan {{ idDate($row['billing_month'] . '-01', 'month') }}</p>@endif
        <div class="table-scroll"><table><thead><tr><th>Rincian layanan</th><th class="amount">Jumlah</th><th class="amount">Tarif</th><th class="amount">Subtotal</th></tr></thead><tbody>
        @foreach ($items as $item) <tr><td>{{ $item['description'] }}</td><td class="amount">{{ $item['quantity'] }}</td><td class="amount">{{ rp($item['price']) }}</td><td class="amount strong">{{ rp($item['quantity'] * $item['price']) }}</td></tr>@endforeach
        </tbody></table></div>
        <dl class="paper-totals"><div><dt>Subtotal</dt><dd>{{ rp($row['subtotal']) }}</dd></div><div><dt>Pajak</dt><dd>{{ rp($row['tax']) }}</dd></div><div><dt>Total tagihan</dt><dd>{{ rp($row['total']) }}</dd></div><div><dt>Pembayaran diterima</dt><dd>{{ rp($row['paid']) }}</dd></div><div class="paper-balance"><dt>Sisa tagihan</dt><dd>{{ rp($state[0] === 'void' ? 0 : $row['total'] - $row['paid']) }}</dd></div></dl>
        @if ($row['notes']) <p class="paper-note">{!! nl2br(e($row['notes'])) !!}</p>@endif
        @if ($state[0] !== 'void' && $row['paid'] < $row['total'] && $company['payment_info']) <h3>Informasi pembayaran</h3><p class="paper-note">{!! nl2br(e($company['payment_info'])) !!}</p>@endif
    </article>
