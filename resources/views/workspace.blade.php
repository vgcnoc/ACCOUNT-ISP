@extends('layouts.base', ['layout' => $print ? 'print' : 'app'])

@section('body')
    @if ($print)
        <main class="print-shell" id="main">
            @include('partials.flash')
            @include('screens.'.$screen)
        </main>
    @else
        <a class="skip-link" href="#main">Lewati navigasi</a>
        <div class="mobile-overlay" data-menu-close hidden></div>
        @include('partials.sidebar')
        @include('partials.find')
        <div class="app-shell">
            <header class="topbar">
                <div class="topbar-left">
                    <button class="icon-button mobile-menu" type="button" data-menu-open aria-expanded="false" aria-controls="sidebar" aria-label="Buka navigasi">{!! icon('menu', 22) !!}</button>
                    <div class="breadcrumbs"><span>Ruang kerja</span>{!! icon('chevron-right', 14) !!}<strong>{{ $title }}</strong></div>
                </div>
                <div class="topbar-actions">
                    <button type="button" class="find-trigger" data-find aria-label="Cari menu atau transaksi">{!! icon('search', 17) !!}<span>Cari menu atau transaksi</span><kbd>Ctrl K</kbd></button>
                    <span class="topbar-date">{!! icon('calendar', 16) !!}{{ idDate(bookDate(), 'long') }}</span>
                    <span class="header-divider"></span>
                    <a class="user-avatar top-avatar" href="{{ route('settings') }}" aria-label="Pengaturan akun {{ $user->name }}" title="Pengaturan akun">{{ initials($user->name) }}</a>
                </div>
            </header>
            <main class="content" id="main">
                @include('partials.flash')
                @include('screens.'.$screen)
            </main>
        </div>
    @endif
@endsection
