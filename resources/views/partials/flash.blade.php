@php
    $errorMessage = session('error') ?? ($errors->any() ? $errors->first() : null);
    $message = $errorMessage ?? session('success');
@endphp
@if ($message)
    <div class="flash {{ $errorMessage ? 'error' : 'success' }}" role="{{ $errorMessage ? 'alert' : 'status' }}">
        {!! icon($errorMessage ? 'info' : 'check', 19) !!}
        <span>{{ $message }}</span>
        <button class="icon-button" type="button" aria-label="Tutup pesan" data-dismiss>{!! icon('close', 16) !!}</button>
    </div>
@endif
