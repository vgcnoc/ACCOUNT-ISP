<?php
pageTitle('Pengaturan', 'Kelola identitas perusahaan, akses pengguna, dan periode pembukuan.', $demo ? btn('Mulai pembukuan', screenUrl('setup'), 'primary', 'plus') : '');
    if (!$owner) {
        if (!$demo) passwordPanel();
        return;
    }
    ?>
    <div class="settings-grid">
    <section class="panel form-panel"><h2>Profil perusahaan</h2><?php formStart('save_company', 'settings', class: 'stacked');
    input('Nama perusahaan', 'company', $ledger->setting('company'), 'text', 'required maxlength="180"');
    input('Email penagihan', 'email', $ledger->setting('email'), 'email', 'maxlength="160"');
    input('Nomor telepon', 'phone', $ledger->setting('phone'), 'tel', 'maxlength="35"');
    textarea('Alamat', 'address', $ledger->setting('address'), 400);
    textarea('Informasi pembayaran pada tagihan', 'payment_info', $ledger->setting('payment_info'));
    input('Jatuh tempo standar (hari)', 'terms', $ledger->setting('terms', '14'), 'number', 'required min="0" max="120"');
    echo '<div class="form-actions">' . submit('Simpan profil') . '</div></form>'; ?></section>
    <div class="detail-main"><section class="panel form-panel"><h2>Kunci periode manual</h2><p class="muted">Gunakan <a href="{{ route('review') }}" class="table-link">Tutup periode</a> untuk pemeriksaan bulanan. Pengaturan manual ini melewati pemeriksaan tersebut. Tanggal kunci mencegah posting jurnal pada tanggal tersebut dan sebelumnya. Kosongkan tanggal untuk membuka periode kembali.</p><?php formStart('lock_period', 'settings', class: 'stacked');
    input('Kunci sampai tanggal', 'locked', $ledger->setting('locked_through'), 'date', 'max="' . bookDate() . '"');
    echo '<div class="form-actions">' . submit('Simpan periode', 'lock') . '</div></form>'; ?></section>
    <?php if (!$demo) passwordPanel(); ?></div></div>
    @if (!$demo)
    <div class="settings-grid spaced"><section class="panel"><div class="panel-heading"><h2>Pengguna</h2></div><div class="table-scroll"><table><thead><tr><th>Nama dan akun</th><th>Peran</th><th>Status</th><th class="actions-col">Aksi</th></tr></thead><tbody>
        @foreach ($ledger->all('SELECT id,name,username,role,active FROM users ORDER BY id') as $member) <tr><td><strong>{{ $member['name'] }}</strong><span class="table-sub">{{ $member['username'] }}</span></td><td>{{ roleNames()[$member['role']] }}</td><td>{!! $member['active'] ? badge('paid', 'Aktif') : badge('void', 'Nonaktif') !!}</td><td class="actions-col">{!! recordActions('user', $member['id'], true, $member['role'] !== 'owner' && $member['active']) !!}<?php if ($member['role'] !== 'owner' && !$member['active']): formStart('toggle_user', 'settings', (int) $member['id']); ?><button type="submit" class="btn small">{!! $member['active'] ? 'Nonaktifkan' : 'Aktifkan' !!}</button></form>@endif </td></tr>@endforeach </tbody></table></div></section>
    <section class="panel form-panel"><h2>Tambah pengguna</h2><?php formStart('add_user', 'settings', class: 'stacked');
    input('Nama', 'name', '', 'text', 'required maxlength="80"');
    input('Nama pengguna', 'username', '', 'text', 'required autocomplete="off" minlength="3" maxlength="50"');
    input('Kata sandi awal', 'password', '', 'password', 'required autocomplete="new-password" minlength="10" maxlength="72"');
    selectField('Peran', 'role', ['accountant' => 'Akuntan · catat transaksi', 'viewer' => 'Pembaca · lihat laporan']);
    echo '<div class="form-actions">' . submit('Tambah pengguna', 'plus') . '</div></form>'; ?></section></div>
    @endif
    <section class="panel spaced"><div class="panel-heading"><div><h2>Aktivitas terbaru</h2><p>50 peristiwa terakhir</p></div></div><div class="table-scroll"><table><thead><tr><th>Waktu (WIB)</th><th>Pengguna</th><th>Tindakan</th><th>Keterangan</th></tr></thead><tbody>
    @foreach ($ledger->all('SELECT a.*,u.name FROM audit_log a LEFT JOIN users u ON u.id=a.user_id ORDER BY a.id DESC LIMIT 50') as $activity) <tr><td class="nowrap">{{ date('d/m/Y H:i', strtotime($activity['created_at'] . ' UTC')) }}</td><td>{{ $activity['name'] ?? 'Demo' }}</td><td>{{ $activity['action'] }}</td><td>{{ $activity['description'] }}</td></tr>@endforeach </tbody></table></div></section>
