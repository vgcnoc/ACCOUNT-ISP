<?php
pageTitle($id ? 'Edit paket' : 'Tambah paket', 'Tarif paket berlaku saat langganan baru dibuat.', btn('Kembali', screenUrl('plans'), '', 'arrow-left'));
    echo '<section class="panel form-panel narrow">';
    formStart('save_plan', 'plan_edit', $id, 'stacked');
    input('Nama paket', 'name', $row['name'], 'text', 'required maxlength="180"');
    input('Kecepatan', 'speed', $row['speed'], 'text', 'maxlength="40" placeholder="50 Mbps"');
    input('Tarif bulanan (Rp)', 'price', $row['price'], 'number', 'required min="1" max="999999999"');
    input('Pajak (%)', 'tax', $row['tax'] / 100, 'number', 'required min="0" max="100" step="0.01"');
    echo '<label class="check-field"><input type="checkbox" name="active"' . ($row['active'] ? ' checked' : '') . '>Tersedia untuk langganan baru</label><div class="form-actions">' . submit('Simpan paket') . '</div></form></section>';
?>
