<dialog class="finder" aria-label="Pencarian cepat">
    <div class="finder-field">
        {!! icon('search') !!}
        <input type="search" autocomplete="off" placeholder="Cari menu, laporan, atau nomor transaksi" aria-label="Kata pencarian" autofocus>
        <form method="dialog"><button class="icon-button" aria-label="Tutup">{!! icon('close') !!}</button></form>
    </div>
    <div class="finder-results">
        @foreach (['invoices' => 'Tagihan', 'customers' => 'Pelanggan', 'expenses' => 'Pengeluaran', 'journals' => 'Jurnal'] as $target => $label)
            <a href="{{ route($target) }}" data-lookup hidden>{!! icon('search', 16) !!}{{ $label }} <strong></strong></a>
        @endforeach
        @if ($canWrite)
            @foreach (['invoice_new' => 'Buat tagihan', 'recurring' => 'Tagih bulanan', 'expense_new' => 'Catat pengeluaran', 'journal_new' => 'Buat jurnal', 'asset_new' => 'Tambah aset', 'opening' => 'Saldo awal', 'cash_transfer' => 'Transfer kas'] as $target => $label)
                <a href="{{ route($target) }}">{!! icon('plus', 16) !!}{{ $label }}</a>
            @endforeach
        @endif
        <div data-nav-results></div>
        @foreach (reportNames() as $key => $label)
            <a href="{{ route('reports', ['type' => $key]) }}">{!! icon('chart', 16) !!}{{ $label }}</a>
        @endforeach
    </div>
</dialog>
