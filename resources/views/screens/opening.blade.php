@php
    $payable = queryText('kind') === 'payable';
    $kind = $payable ? 'payable' : 'receivable';
    pageTitle('Saldo awal', 'Pindahkan sisa piutang dan utang yang masih terbuka pada saat migrasi.', btn('Bagan akun', route('accounts'), '', 'arrow-left'));
@endphp
<nav class="report-tabs" aria-label="Jenis saldo awal">
    <a @class(['selected' => !$payable]) href="{{ route('opening') }}">Piutang pelanggan</a>
    <a @class(['selected' => $payable]) href="{{ route('opening', ['kind' => 'payable']) }}">Utang pemasok</a>
    <a href="{{ route('asset_new', ['method' => 'opening']) }}">Aset tetap {!! icon('arrow-up-right',14) !!}</a>
    <a href="{{ route('journal_new') }}">Kas dan akun lainnya {!! icon('arrow-up-right',14) !!}</a>
</nav>
<div class="detail-grid">
    <section class="panel form-panel">
        <h2>{{ $payable ? 'Utang pemasok' : 'Piutang pelanggan' }}</h2>
        @php
            formStart('opening_document', 'opening', class: 'stacked');
            echo hidden('kind', $kind);
            if ($payable) input('Nama pemasok', 'vendor', old('vendor'), 'text', 'required maxlength="180"');
            else selectField('Pelanggan', 'customer', fieldOptions($ledger->all("SELECT id,code || ' · ' || name name FROM customers ORDER BY name")), old('customer'));
            input('Nomor dokumen asal', 'reference', old('reference'), 'text', 'required maxlength="100"');
        @endphp
        <div class="field-grid two">
            @php
                input('Tanggal dokumen', 'date', old('date'), 'date', 'required max="'.bookDate().'"');
                input('Jatuh tempo awal', 'due_date', old('due_date'), 'date', 'required');
            @endphp
        </div>
        @php
            input('Sisa belum dibayar (Rp)', 'amount', old('amount'), 'number', 'required min="1" max="999999999999"');
        @endphp
        {!! submit('Catat saldo awal', 'check') !!}
        </form>
    </section>
    <aside class="panel form-panel stacked">
        <h2>Sebelum mencatat</h2>
        <p>Gunakan tanggal dokumen asli sebagai tanggal jurnal. Masukkan hanya saldo yang masih terutang, termasuk pajak yang sudah dibukukan sebelumnya.</p>
        <p>Akun lawan adalah Saldo Laba (3200). Saat memindahkan ekuitas, kurangi saldo yang sudah terbentuk dari piutang, utang, dan aset awal.</p>
        <p>Periksa kembali neraca saldo terhadap pembukuan lama sebelum mengunci periode.</p>
        {!! btn('Lihat neraca saldo', route('reports', ['type' => 'trial']), '', 'chart') !!}
    </aside>
</div>
