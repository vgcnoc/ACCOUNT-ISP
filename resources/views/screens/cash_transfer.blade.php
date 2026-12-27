@php
    pageTitle('Transfer kas dan bank', 'Pindahkan dana antar akun kas atau bank dengan satu jurnal.', btn('Kembali', route('cash_book'), '', 'arrow-left'));
@endphp
<section class="panel form-panel narrow">
    @php
        formStart('cash_transfer', 'cash_transfer', class: 'stacked');
        input('Tanggal transfer', 'date', old('date', bookDate()), 'date', 'required max="'.bookDate().'"');
        selectField('Akun asal', 'from', $cashAccounts, old('from'));
        selectField('Akun tujuan', 'to', $cashAccounts, old('to'));
        input('Nominal (Rp)', 'amount', old('amount'), 'number', 'required min="1" max="999999999999"');
        input('Referensi transfer', 'reference', old('reference'), 'text', 'maxlength="120"');
    @endphp
    <div class="form-actions">{!! submit('Posting transfer', 'check') !!}</div></form>
</section>
