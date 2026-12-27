@php
    pageTitle('Tambah aset tetap', 'Pilih asal perolehan lalu tentukan tanggal siap digunakan dan masa manfaat.', btn('Kembali', route('assets'), '', 'arrow-left'));
    $opening = $method === 'opening';
    $linked = $method === 'existing';
@endphp
<nav class="report-tabs" aria-label="Asal perolehan aset">
    @foreach ($methods as $key => $label)
        <a @if ($key === $method) class="selected" aria-current="page" @endif href="{{ route('asset_new', ['method' => $key]) }}">{{ $label }}</a>
    @endforeach
</nav>
<section class="panel form-panel narrow">
    @if ($linked && !$expenses)
        @php
            emptyState('Belum ada pengeluaran aktif pada akun Aset Tetap Jaringan yang bisa ditautkan.', 'invoice');
        @endphp
    @else
        @php
            formStart('register_asset', 'asset_new', class: 'stacked');
            echo hidden('method', $method);
            input('Nama aset', 'name', old('name'), 'text', 'required maxlength="180"');
            selectField('Kategori', 'category', ['' => 'Pilih kategori…'] + \App\Accounting\FixedAssets::CATEGORIES, old('category'));
            input('Lokasi atau POP', 'location', old('location'), 'text', 'maxlength="120"');
            input('Nomor seri atau referensi', 'reference', old('reference'), 'text', 'maxlength="100"');
            if ($linked) {
                $options = ['' => 'Pilih pengeluaran…'];
                foreach ($expenses as $expense) $options[$expense['id']] = $expense['number'].' · '.$expense['description'].' · '.rp($expense['amount']);
                selectField('Pengeluaran yang sudah diposting', 'expense', $options, old('expense', queryText('expense')));
            } else {
                input('Tanggal perolehan', 'acquired_on', old('acquired_on', bookDate()), 'date', 'required max="'.bookDate().'"');
                input('Harga perolehan (Rp)', 'cost', old('cost'), 'number', 'required min="1" max="999999999999"');
            }
            if ($opening) {
                input('Tanggal saldo awal', 'recognized_on', old('recognized_on', bookDate()), 'date', 'required max="'.bookDate().'"');
                input('Akumulasi penyusutan awal (Rp)', 'opening_depreciation', old('opening_depreciation', 0), 'number', 'required min="0" max="999999999999"');
            }
            if (in_array($method, ['cash', 'payable'], true)) {
                input('Pemasok', 'vendor', old('vendor'), 'text', 'required maxlength="180"');
                if ($method === 'cash') selectField('Dibayar dari', 'cash', cashOptions($ledger), old('cash', $ledger->system('bank')));
                else input('Jatuh tempo pemasok', 'due_date', old('due_date', bookDate()), 'date', 'required');
            }
            input('Tanggal siap digunakan', 'in_service_on', old('in_service_on', bookDate()), 'date', 'required');
            input('Nilai residu (Rp)', 'residual', old('residual', 0), 'number', 'required min="0" max="999999999999"');
            input($opening ? 'Sisa masa manfaat (bulan)' : 'Masa manfaat (bulan)', 'useful_months', old('useful_months', 48), 'number', 'required min="1" max="480"');
        @endphp
        @if ($opening)
            <p class="notice">{!! icon('info', 18) !!}<span>Gunakan untuk saldo aset yang belum dibukukan. Penyusutan lanjutan dimulai setelah tanggal saldo awal atau saat aset siap digunakan, mana yang lebih akhir.</span></p>
        @elseif ($linked)
            <p class="notice">{!! icon('info', 18) !!}<span>Tanggal dan harga perolehan diambil dari pengeluaran yang dipilih. Register menggunakan jurnal yang sudah ada.</span></p>
        @endif
        <div class="form-actions">{!! submit('Simpan aset', 'check') !!}</div></form>
    @endif
</section>
