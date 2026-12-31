@php
    $closed = $locked >= $end;
    $package = route('reports', ['type' => 'package', 'from' => $start, 'to' => $end]);
    pageTitle('Tutup periode', 'Periksa transaksi hingga akhir bulan sebelum mengunci pembukuan.', btn('Paket laporan', $package, '', 'chart'));
@endphp
<section class="panel">
    <form class="filter-bar report-filter" method="get" action="{{ route('review') }}">
        <label class="field"><span>Bulan pembukuan</span><input type="month" name="month" value="{{ $month }}" max="{{ \App\Accounting\PeriodReview::latest() }}" required></label>
        <button class="btn" type="submit">Periksa</button>
    </form>
    <div class="panel-heading report-heading">
        <div><h2>{{ idDate($end, 'month') }}</h2>
        <p>{{ $locked ? 'Jurnal dikunci hingga '.idDate($locked) : 'Belum ada periode yang dikunci' }}</p></div>
        {!! $closed ? badge('neutral', 'Terkunci') : ($blockers ? badge('late', $blockers.' perlu tindakan') : badge('paid', 'Siap dikunci')) !!}
    </div>
    @foreach ($checks as $check)
        <a class="review-line" href="{{ route($check[3], $check[4]) }}">
            <span class="metric-icon {{ $check[1] ? 'orange' : 'green' }}">{!! icon($check[1] ? 'info' : 'check') !!}</span>
            <span><strong>{{ $check[0] }}</strong><small class="table-sub">{{ $check[2] }}</small></span>
            {!! $check[1] ? badge('late', empty($check[5]) ? 'Periksa' : 'Pengingat') : badge('paid', 'Sesuai') !!}
            {!! icon('chevron-right', 16) !!}
        </a>
    @endforeach
</section>
<section class="panel form-panel spaced">
    <h2>Kunci pembukuan</h2>
    <p class="muted">Kunci berlaku untuk seluruh tanggal sampai {{ idDate($end) }}. Mutasi bank yang masih menunggu pencocokan dapat diteruskan ke bulan berikutnya. Saldo laba dihitung otomatis tanpa membuat jurnal penutup.</p>
    @if ($owner && !$closed && !$blockers)
        @php
            formStart('close_month', 'review', class: 'stacked spaced');
        @endphp
            <input type="hidden" name="month" value="{{ $month }}">
            <label class="check-field"><input type="checkbox" required>Saya telah meninjau laporan dan mutasi yang belum dicocokkan.</label>
            {!! submit('Kunci sampai '.idDate($end), 'lock') !!}
        </form>
    @elseif (!$owner)
        <p class="fine-print">Hanya pemilik yang dapat mengunci periode.</p>
    @elseif ($closed)
        {!! btn('Kelola kunci periode', route('settings'), '', 'settings') !!}
    @endif
</section>
