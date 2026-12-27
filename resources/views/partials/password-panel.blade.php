<?php
echo '<section class="panel form-panel narrow"><h2>Ganti kata sandi</h2>';
    formStart('change_password', 'settings', class: 'stacked');
    input('Kata sandi saat ini', 'current_password', '', 'password', 'required maxlength="72" autocomplete="current-password"');
    input('Kata sandi baru', 'password', '', 'password', 'required minlength="10" maxlength="72" autocomplete="new-password"');
    echo '<div class="form-actions">' . submit('Ganti kata sandi') . '</div></form></section>';
?>
