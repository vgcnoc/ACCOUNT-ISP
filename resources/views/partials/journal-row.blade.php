<?php
echo '<div class="line-row journal-line" data-line>';
    selectField('Akun', 'account[]', $options, $entry['account_id'] ?? '', !$removable);
    input('Debit (Rp)', 'debit[]', $entry['debit'] ?? '', 'number', 'min="0" max="999999999999" placeholder="0"');
    input('Kredit (Rp)', 'credit[]', $entry['credit'] ?? '', 'number', 'min="0" max="999999999999" placeholder="0"');
    echo '<button class="icon-button remove-line" type="button" data-remove-line aria-label="Hapus baris">' . icon('close', 16) . '</button></div>';
?>
