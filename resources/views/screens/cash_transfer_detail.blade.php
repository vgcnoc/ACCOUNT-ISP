@php
    pageTitle($transfer['number'], 'Transfer kas dan bank', btn('Kembali', route('cash_book'), '', 'arrow-left')
        .btn('Lihat jurnal', route('journal', ['id' => $transfer['journal_id']]), '', 'book').($canWrite && !$transfer['void_date'] ? recordActions('cash_transfer', $id) : ''));
@endphp
<section class="panel form-panel narrow">
    <div class="section-title"><h2>Rincian transfer</h2>{!! $transfer['void_date'] ? badge('void', 'Dibalik') : badge('paid', 'Diposting') !!}</div>
    <dl class="meta-grid">
        <div><dt>Dari</dt><dd>{{ $transfer['from_account'] }}</dd></div><div><dt>Ke</dt><dd>{{ $transfer['to_account'] }}</dd></div>
        <div><dt>Tanggal</dt><dd>{{ idDate($transfer['date']) }}</dd></div><div><dt>Nominal</dt><dd>{{ rp($transfer['amount']) }}</dd></div>
        <div><dt>Referensi</dt><dd>{{ $transfer['reference'] ?: '—' }}</dd></div>
    </dl>
    @if ($canWrite && !$transfer['void_date'])
        @include('partials.correction-form', ['operation' => 'reverse_cash_transfer', 'return' => 'cash_transfer_detail', 'label' => 'Balikkan transfer', 'dated' => true])
    @endif
</section>
