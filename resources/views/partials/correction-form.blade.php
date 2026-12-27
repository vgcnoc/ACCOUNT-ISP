<details class="reversal">
    <summary>{{ $label }}</summary>
    @php
        formStart($operation, $return, $id, 'stacked compact-form');
        if ($dated ?? false) input('Tanggal pembalikan', 'date', bookDate(), 'date', 'required max="'.bookDate().'"');
        input('Alasan', 'reason', '', 'text', 'required maxlength="180"');
    @endphp
    <button class="btn danger" type="submit">{{ $confirm ?? 'Konfirmasi pembalikan' }}</button>
    </form>
</details>
