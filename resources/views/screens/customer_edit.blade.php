<?php
pageTitle($id ? 'Edit pelanggan' : 'Tambah pelanggan', 'Simpan informasi kontak dan wilayah layanan.', btn('Kembali', $id ? screenUrl('customer', ['id' => $id]) : screenUrl('customers'), '', 'arrow-left'));
    echo '<section class="panel form-panel narrow">';
    formStart('save_customer', 'customer_edit', $id, 'stacked');
    input('Nama pelanggan', 'name', $row['name'], 'text', 'required maxlength="180"');
    input('Email', 'email', $row['email'], 'email', 'maxlength="160"');
    input('Nomor telepon', 'phone', $row['phone'], 'tel', 'maxlength="40"');
    input('Wilayah', 'area', $row['area'], 'text', 'maxlength="100"');
    textarea('Alamat', 'address', $row['address'], 500);
    echo '<label class="check-field"><input type="checkbox" name="active"' . ($row['active'] ? ' checked' : '') . '>Pelanggan aktif</label><div class="form-actions">' . submit('Simpan pelanggan') . '</div></form></section>';
?>
