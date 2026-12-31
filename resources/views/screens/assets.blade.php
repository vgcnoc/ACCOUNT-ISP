@php
    $actions = btn('Penyusutan', route('depreciation'), '', 'calendar');
    if ($canWrite) $actions .= btn('Tambah aset', route('asset_new'), 'primary', 'plus');
    pageTitle('Aset tetap', 'Kelola peralatan, infrastruktur, dan nilai buku aset ISP.', $actions);
    $metrics = [
        ['Aset dalam register', number($summary['count']), 'building', 'purple'],
        ['Harga perolehan', rp($summary['cost']), 'wallet', 'blue'],
        ['Akumulasi penyusutan', rp($summary['depreciation']), 'calendar', 'orange'],
        ['Nilai buku', rp($summary['value']), 'ledger', 'green'],
    ];
@endphp
<section class="metric-grid" aria-label="Ringkasan register aset">
    @foreach ($metrics as [$label, $value, $symbol, $tone])
        <article class="panel metric"><div class="metric-label"><span class="metric-icon {{ $tone }}">{!! icon($symbol, 19) !!}</span>{{ $label }}</div><strong>{{ $value }}</strong></article>
    @endforeach
</section>
<section class="panel">
    @include('partials.filter-bar', ['page' => 'assets', 'placeholder' => 'Cari aset, kode, atau lokasi', 'statuses' => $states])
    @if (!$rows)
        @php
            emptyState('Belum ada aset yang cocok untuk ditampilkan.', 'building');
        @endphp
    @else
        <div class="table-scroll"><table>
            <thead><tr><th>Aset</th><th>Lokasi</th><th>Kategori</th><th class="amount">Perolehan</th><th class="amount">Akumulasi</th><th class="amount">Nilai buku</th><th>Status</th>@if ($canWrite)<th class="actions-col">Aksi</th>@endif</tr></thead>
            <tbody>
                @foreach ($rows as $row)
                    <tr>
                        <td><a class="table-link" href="{{ route('asset', ['id' => $row['id']]) }}">{{ $row['name'] }}</a><span class="table-sub">{{ $row['code'] }} · {{ idDate($row['acquired_on']) }}</span></td>
                        <td>{{ $row['location'] ?: '—' }}</td><td>{{ \App\Accounting\FixedAssets::CATEGORIES[$row['category']] }}</td>
                        <td class="amount">{{ rp($row['cost']) }}</td><td class="amount">{{ rp($row['accumulated']) }}</td><td class="amount strong">{{ rp($row['book_value']) }}</td>
                        <td>{!! badge(match ($row['status']) {'active' => 'paid', 'pending' => 'open', 'depreciated' => 'partial', default => 'void'}, $states[$row['status']]) !!}</td>
                        @if ($canWrite)<td class="actions-col">{!! $row['void_date'] ? btn('Detail', route('asset',['id' => $row['id']]),'small') : recordActions('asset', $row['id']) !!}</td>@endif
                    </tr>
                @endforeach
            </tbody>
        </table></div>
        @include('partials.pager', ['page' => 'assets'])
    @endif
</section>
