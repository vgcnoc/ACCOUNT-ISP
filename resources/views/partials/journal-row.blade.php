<?php
echo '<div class="line-row journal-line" data-line>';
    selectField('Akun', 'account[]', $options, '', !$removable);
    input('Debit (Rp)', 'debit[]', '', 'number', 'min="0" max="999999999999" placeholder="0"');
    input('Kredit (Rp)', 'credit[]', '', 'number', 'min="0" max="999999999999" placeholder="0"');
    echo '<button class="icon-button remove-line" type="button" data-remove-line aria-label="Hapus baris">' . icon('close', 16) . '</button></div>';
?>
