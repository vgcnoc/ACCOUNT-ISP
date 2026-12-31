@php
    $backUrl = route($back, $backId ? ['id' => $backId] : []);
    $verb = !$delete ? 'Edit' : ($archive ? ($kind === 'user' ? 'Nonaktifkan' : 'Arsipkan') : 'Hapus');
    $financial = $posted || $kind === 'reconciliation' || ($kind === 'asset' && $delete);
    $wide = !$delete && in_array($kind, ['invoice','manual','reconciliation']) && !$opening;
    pageTitle($verb.' '.$label, $reference, btn('Kembali', $backUrl, '', 'arrow-left'));
    $value = static function ($field, $default = '') {
        $v = old($field, $default);
        return is_scalar($v) ? $v : '';
    };
@endphp
<section @class(['panel form-panel', 'narrow' => !$wide])>
    @if ($blocked)
        <p class="notice">{!! icon('info', 18) !!} {{ $blocked }}</p>
        <div class="form-actions spaced">
            @if ($linkedAsset)
                {!! btn('Kelola aset', route('asset', ['id' => $linkedAsset]), 'primary', 'building') !!}
            @elseif ($kind === 'subscription')
                {!! btn('Edit langganan', route('record', ['kind' => $kind, 'id' => $id]), 'primary', 'edit') !!}
            @else
                {!! btn('Kembali ke data', $backUrl, '', 'arrow-left') !!}
            @endif
        </div>
    @else
        @php
            formStart('manage_record', 'record', $id, 'stacked');
            echo hidden('kind', $kind).hidden('mode', $mode).hidden('version', $version);
        @endphp
        @if ($delete)
            <h2>Konfirmasi {{ strtolower($verb) }} {{ $label }}</h2>
            <p class="notice">{!! icon('info', 18) !!}
                @if ($archive)
                    {{ $kind === 'user' ? 'Akses masuk akan dinonaktifkan. Riwayat pengguna tetap tersimpan.' : 'Data ini sudah memiliki riwayat. Arsipkan agar tidak dipakai untuk transaksi baru. Riwayat lama tetap tersedia.' }}
                @elseif ($kind === 'reconciliation')
                    Pencocokan dibatalkan. Mutasi dapat dipilih ulang dan riwayat rekonsiliasi tetap tersimpan.
                @elseif ($financial)
                    Transaksi akan dibatalkan dengan jurnal pembalik pada tanggal yang dipilih. Dokumen asal tetap tersedia untuk pemeriksaan.
                @else
                    Data yang belum digunakan ini akan dihapus permanen. Tindakan ini tidak dapat dibatalkan.
                @endif
            </p>
            @if ($posted || $kind === 'asset')
                @php
                    input('Tanggal pembalikan', 'date', $value('date', bookDate()), 'date', 'required min="'.$originalDate.'" max="'.bookDate().'"');
                @endphp
            @endif
        @else
            @if ($posted)
                <p class="notice">{!! icon('info', 18) !!}Jurnal awal akan dibalik pada {{ idDate($originalDate) }}. Koreksi mendapat nomor baru dan riwayat lama tetap tersedia.</p>
            @endif
            @include('partials.record-fields')
            @if ($payments)
                <label class="check-field"><input type="checkbox" name="carry" value="yes" required>
                    Pindahkan {{ count($payments) }} pembayaran aktif senilai {{ rp(array_sum(array_column($payments, 'amount'))) }}. Pembayaran dibalik lalu dicatat ulang dengan tanggal dan akun yang sama.</label>
            @endif
        @endif
        @if ($financial || $delete)
            @php
                input('Alasan '.strtolower($verb), 'reason', $value('reason'), 'text', 'required maxlength="160"');
            @endphp
        @endif
        @if ($delete)
            <label class="check-field"><input type="checkbox" required name="confirm" value="yes">Saya sudah memeriksa data dan menyetujui tindakan ini.</label>
        @endif
        <div class="form-actions">
            {!! btn('Batal', $backUrl) !!}
            @if ($delete)
                <button type="submit" class="btn danger">{!! icon('trash', 16) !!}{{ $archive ? $verb : ($financial ? 'Konfirmasi pembatalan' : 'Hapus permanen') }}</button>
            @else
                {!! submit('Simpan perubahan', 'check') !!}
            @endif
        </div>
        </form>
    @endif
</section>
