@php
    $company = $ledger->setting('company', config('app.name'));
    $active = match ($screen === 'record' ? $back : $screen) {
        'invoice', 'invoice_new', 'recurring' => 'invoices', 'customer', 'customer_edit' => 'customers',
        'plan_edit' => 'plans', 'expense', 'expense_new' => 'expenses', 'journal', 'journal_new' => 'journals',
        'opening', 'account_new' => 'accounts', 'asset_new', 'asset', 'depreciation' => 'assets',
        'cash_transfer', 'cash_transfer_detail', 'reconcile', 'reconciliation' => 'cash_book', default => $screen === 'record' ? $back : $screen,
    };
    $navigation = [
        'UTAMA' => ['dashboard' => ['Ringkasan', 'dashboard']],
        'PENAGIHAN' => ['invoices' => ['Tagihan pelanggan', 'invoice'], 'customers' => ['Pelanggan', 'users'], 'plans' => ['Paket layanan', 'wifi']],
        'AKUNTANSI' => ['expenses' => ['Pengeluaran', 'arrow-up-right'], 'assets' => ['Aset tetap', 'building'], 'cash_book' => ['Kas dan bank', 'wallet'],
            'journals' => ['Jurnal umum', 'book'], 'ledger_page' => ['Buku besar', 'ledger'], 'accounts' => ['Bagan akun', 'filter']],
        'PELAPORAN' => ['reports' => ['Laporan keuangan', 'chart'], 'review' => ['Tutup periode', 'lock']],
        'SISTEM' => ['settings' => ['Pengaturan', 'settings']],
    ];
@endphp
<aside class="sidebar" id="sidebar" aria-label="Navigasi aplikasi">
    <a class="brand" href="{{ route('dashboard') }}"><span class="brand-mark">{!! icon('logo', 24) !!}</span><span>Neraca<span class="brand-sub">Akuntansi ISP</span></span></a>
    <a class="workspace" href="{{ route('settings') }}" title="{{ $company }}">
        <span class="workspace-icon">{!! icon('building', 17) !!}</span>
        <span class="workspace-copy"><strong>{{ $company }}</strong><small>{{ $demo ? 'Ruang demo' : 'Perusahaan' }}</small></span>
        {!! icon('chevron-right', 14) !!}
    </a>
    <nav class="sidebar-nav">
        @foreach ($navigation as $label => $links)
            <div class="nav-group">
                @if ($label !== 'UTAMA' && $label !== 'SISTEM')<span class="nav-caption">{{ $label }}</span>@endif
                @foreach ($links as $name => [$label, $symbol])
                    <a href="{{ route($name) }}" @if ($name === $active) class="active" aria-current="page" @endif>{!! icon($symbol, 18) !!}<span>{{ $label }}</span></a>
                @endforeach
            </div>
        @endforeach
    </nav>
    <div class="sidebar-bottom">
        @if ($demo)
            <a class="demo-chip" href="{{ route('setup') }}">
                <span class="demo-indicator"></span><span><strong>Mode demo</strong><small>Mulai pembukuan Anda</small></span>{!! icon('arrow-up-right', 15) !!}
            </a>
        @endif
        <div class="sidebar-user">
            <span class="user-avatar">{{ initials($user->name) }}</span><span><strong>{{ $user->name }}</strong><small>{{ roleNames()[$user->role] }}</small></span>
            @unless ($demo)
                <form method="post" action="{{ route('logout') }}">
                    @csrf
                    <button class="icon-button" type="submit" aria-label="Keluar" title="Keluar">{!! icon('logout', 17) !!}</button>
                </form>
            @endunless
        </div>
    </div>
</aside>
