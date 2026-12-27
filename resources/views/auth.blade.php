@extends('layouts.base', ['layout' => 'auth', 'title' => $setup ? 'Mulai pembukuan' : 'Masuk'])

@section('body')
    <main class="auth-shell" id="main">
        @include('partials.flash')
        <section class="panel auth-card">
            <a class="brand" href="{{ route('dashboard') }}"><span class="brand-mark">{!! icon('logo', 24) !!}</span><span>Neraca<span class="brand-sub">Akuntansi ISP</span></span></a>
            <h1>{{ $setup ? 'Mulai pembukuan' : 'Masuk ke ruang kerja' }}</h1>
            <p class="muted">{{ $setup ? 'Buat perusahaan dan akun pemilik. Pembukuan dibuka dengan saldo kosong.' : 'Gunakan akun perusahaan untuk mengakses Neraca ISP.' }}</p>
            <form method="post" action="{{ route($setup ? 'setup.store' : 'login.store') }}" class="stacked">
                @csrf
                @if ($setup)
                    <label class="field"><span>Nama perusahaan</span><input name="company" value="{{ old('company') }}" required maxlength="180" autofocus></label>
                    <label class="field"><span>Nama pemilik</span><input name="name" value="{{ old('name') }}" required maxlength="80"></label>
                @endif
                <label class="field"><span>Nama pengguna</span><input name="username" value="{{ old('username') }}" required maxlength="50" autocomplete="username" @unless ($setup) autofocus @endunless></label>
                <label class="field"><span>Kata sandi</span><input name="password" type="password" required maxlength="72" autocomplete="{{ $setup ? 'new-password' : 'current-password' }}" @if ($setup) minlength="10" @endif></label>
                @if ($setup)
                    <label class="field"><span>Ulangi kata sandi</span><input name="password_confirmation" type="password" required minlength="10" maxlength="72" autocomplete="new-password"></label>
                @endif
                {!! submit($setup ? 'Buat ruang kerja' : 'Masuk', 'arrow-right') !!}
            </form>
            @if ($setup && $demo)
                <div class="auth-back">{!! btn('Kembali ke demo', route('dashboard'), '', 'arrow-left') !!}</div>
            @endif
        </section>
    </main>
@endsection
