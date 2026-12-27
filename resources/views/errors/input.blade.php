@extends('layouts.base', ['layout' => 'auth', 'title' => 'Periksa permintaan'])

@section('body')
    <main class="auth-shell" id="main">
        <section class="panel auth-card">
            <h1>Periksa permintaan</h1>
            <p class="muted">{{ $message }}</p>
            {!! btn('Kembali ke ringkasan', route('dashboard'), '', 'arrow-left') !!}
        </section>
    </main>
@endsection
