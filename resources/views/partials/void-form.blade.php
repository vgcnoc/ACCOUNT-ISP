<?php
echo '<details class="reversal"><summary>' . e($label) . '</summary>';
    formStart($source === 'manual' ? 'reverse_journal' : 'void', $return, $id, 'stacked compact-form');
    echo hidden('source', $source) . hidden('return_id', $returnId);
    input('Tanggal pembalikan', 'date', bookDate(), 'date', 'required max="' . bookDate() . '"');
    input('Alasan', 'reason', '', 'text', 'required maxlength="180"');
    echo '<button class="btn danger" type="submit">Konfirmasi pembalikan</button></form></details>';
?>
