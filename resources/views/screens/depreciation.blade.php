@php
    pageTitle('Penyusutan aset', 'Tinjau penyusutan garis lurus dan posting jurnal sampai bulan yang dipilih.', btn('Kembali ke aset', route('assets'), '', 'arrow-left'));
@endphp
<section class="panel">
    <form class="filter-bar report-filter" method="get" action="{{ route('depreciation') }}">
        <label class="field"><span>Sampai bulan</span><input name="month" type="month" value="{{ $month }}" max="{{ $lastMonth }}" required></label>
        <button class="btn" type="submit">{!! icon('filter', 16) !!}Tinjau periode</button>
    </form>
    <div class="panel-heading report-heading"><div><h2>Jurnal yang akan diposting</h2><p>{{ number(count($pending)) }} entri · {{ rp(array_sum(array_column($pending, 'amount'))) }}</p></div></div>
    @if ($pending)
        <div class="table-scroll"><table><thead><tr><th>Aset</th><th>Periode</th><th>Tanggal jurnal</th><th class="amount">Penyusutan</th></tr></thead><tbody>
        @foreach ($pending as $entry)
            <tr><td><a class="table-link" href="{{ route('asset', ['id' => $entry['asset_id']]) }}">{{ $entry['name'] }}</a><span class="table-sub">{{ $entry['code'] }}</span></td><td>{{ idDate($entry['period'].'-01', 'month') }}</td><td>{{ idDate($entry['date']) }}</td><td class="amount strong">{{ rp($entry['amount']) }}</td></tr>
        @endforeach
        </tbody></table></div>
        @if ($canWrite)
            <div class="form-panel">
                @php
                    formStart('post_depreciation', 'depreciation');
                    echo hidden('month', $month);
                    echo submit('Posting penyusutan', 'check');
                @endphp
                </form>
            </div>
        @endif
    @else
        @php
            emptyState('Tidak ada penyusutan yang belum diposting sampai periode ini.', 'calendar');
        @endphp
    @endif
</section>
