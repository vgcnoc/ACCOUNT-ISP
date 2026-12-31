<?php
if (!$rows) { emptyState('Tidak ada tagihan yang ditampilkan.'); return; }
    ?>
    <div class="table-scroll"><table class="invoice-table"><thead><tr><th>No. tagihan</th>@if (!$compact || isset($asOf))<th>Pelanggan</th>@endif<th>Jatuh tempo</th><th class="amount">Total</th>@if (!$compact) <th class="amount">Sisa</th>@endif <th>Status</th>@if ($actionsEnabled ?? false)<th class="actions-col">Aksi</th>@else<th><span class="sr-only">Buka tagihan</span></th>@endif</tr></thead><tbody>
    <?php foreach ($rows as $row): $state = status($row, $asOf ?? null); ?>
        <tr><td><a class="table-link invoice-number" href="{{ screenUrl('invoice', ['id' => $row['id']]) }}">{{ $row['number'] }}</a></td>
        @if (!$compact || isset($asOf))<td><div class="table-person"><span class="customer-avatar shade-{!! (int) $row['customer_id'] % 5 !!}">{{ initials($row['customer']) }}</span><span>{{ $row['customer'] }}</span></div></td>@endif
        <td class="muted nowrap">{{ idDate($row['due_date']) }}</td><td class="amount strong">{{ rp($row['total']) }}</td>
        @if (!$compact) <td class="amount">{{ rp($state[0] === 'void' ? 0 : $row['total'] - $row['paid']) }}</td>@endif
        <td>{!! badge(...$state) !!}</td>
        @if ($actionsEnabled ?? false)
            <td class="actions-col">
                @if ($row['void_date'])
                    {!! btn('Detail', route('invoice', ['id' => $row['id']]), 'small') !!}
                @elseif (isset($asOf))
                    <div class="quick-actions">
                        @foreach (['edit' => ['Edit', 'edit'], 'delete' => ['Hapus', 'trash']] as $action => [$text, $glyph])
                            <a class="icon-button" href="{{ route('record', ['id' => $row['id'], 'kind' => 'invoice', 'mode' => $action]) }}" title="{{ $text }} tagihan" aria-label="{{ $text }} {{ $row['number'] }}">{!! icon($glyph, 15) !!}</a>
                        @endforeach
                    </div>
                @else
                    {!! recordActions('invoice', $row['id']) !!}
                @endif
            </td>
        @else
        <td class="row-action"><a class="icon-button" aria-label="Buka {{ $row['number'] }}" href="{{ screenUrl('invoice', ['id' => $row['id']]) }}">{!! icon('chevron-right', 16) !!}</a></td>
        @endif
        </tr>
    @endforeach
    </tbody></table></div>
