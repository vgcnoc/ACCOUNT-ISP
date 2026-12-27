<?php
pageTitle('Tambah akun', 'Buat akun untuk mengelompokkan transaksi sesuai kebutuhan pembukuan.', btn('Kembali', screenUrl('accounts'), '', 'arrow-left'));
    echo '<section class="panel form-panel narrow">'; formStart('add_account', 'account_new', class: 'stacked');
    input('Kode akun', 'code', '', 'text', 'required inputmode="numeric" pattern="[0-9]{3,12}" maxlength="12"');
    input('Nama akun', 'name', '', 'text', 'required maxlength="180"');
    selectField('Jenis akun', 'type', ['' => 'Pilih jenis…'] + accountTypes());
    echo '<label class="check-field"><input type="checkbox" name="cash">Akun kas atau bank (khusus jenis Aset)</label><div class="form-actions">' . submit('Simpan akun') . '</div></form></section>';
?>
