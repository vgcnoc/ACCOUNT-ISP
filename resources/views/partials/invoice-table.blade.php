<?php
if (!$rows) { emptyState('Tidak ada tagihan yang ditampilkan.'); return; }
    ?>
    <div class="table-scroll"><table class="invoice-table"><thead><tr><th>No. tagihan</th><th>Pelanggan</th><th>Jatuh tempo</th><th class="amount">Total</th>@if (!$compact) <th class="amount">Sisa</th>@endif <th>Status</th><th><span class="sr-only">Buka tagihan</span></th></tr></thead><tbody>
    <?php foreach ($rows as $row): $state = status($row, $asOf ?? null); ?>
        <tr><td><a class="table-link invoice-number" href="{{ screenUrl('invoice', ['id' => $row['id']]) }}">{{ $row['number'] }}</a></td>
        <td><div class="table-person"><span class="customer-avatar shade-{!! (int) $row['customer_id'] % 5 !!}">{{ initials($row['customer']) }}</span><span>{{ $row['customer'] }}</span></div></td>
        <td class="muted nowrap">{{ idDate($row['due_date']) }}</td><td class="amount strong">{{ rp($row['total']) }}</td>
        @if (!$compact) <td class="amount">{{ rp($state[0] === 'void' ? 0 : $row['total'] - $row['paid']) }}</td>@endif
        <td>{!! badge(...$state) !!}</td><td class="row-action"><a class="icon-button" aria-label="Buka {{ $row['number'] }}" href="{{ screenUrl('invoice', ['id' => $row['id']]) }}">{!! icon('chevron-right', 16) !!}</a></td></tr>
    @endforeach
    </tbody></table></div>
