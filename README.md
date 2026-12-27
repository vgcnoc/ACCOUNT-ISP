# Neraca ISP

Aplikasi akuntansi berbasis web untuk ISP. Backend menggunakan Laravel 12, antarmuka menggunakan Blade, dan pembukuan disimpan di SQLite. Nominal dalam rupiah bulat dan tanggal transaksi memakai zona waktu Asia/Jakarta.

## Instalasi lokal

Jalankan perintah berikut dari folder proyek di PowerShell. Gunakan PHP 8.2 atau yang kompatibel dengan Laravel 12, Composer, serta ekstensi `pdo_sqlite` dan `mbstring`.

```powershell
composer install
if (!(Test-Path .env)) {
    Copy-Item .env.example .env
    php artisan key:generate
}
php artisan neraca:install
php artisan serve --host=127.0.0.1 --port=8765
```

Buka [pratinjau Neraca ISP](http://127.0.0.1:8765/). Pada instalasi baru, pilih **Mulai pembukuan Anda** di sidebar untuk menyiapkan perusahaan dan akun pemilik. Perusahaan yang sudah dipindahkan bisa masuk dengan akun lamanya.

## Apache XAMPP

Dengan Apache XAMPP standar, aktifkan `mod_rewrite` dan `AllowOverride All` untuk membuka [Neraca ISP di XAMPP](http://localhost/ACCOUNT-ISP/). URL tersebut mengarahkan browser ke direktori `public`. Jika memakai virtual host, arahkan `DocumentRoot` langsung ke `ACCOUNT-ISP/public`. Pastikan PHP bisa menulis ke `storage` dan `bootstrap/cache`. [Konfigurasi server Laravel](https://laravel.com/php/docs/12.x/deployment)

Untuk instalasi di luar komputer lokal, gunakan HTTPS, pertahankan `APP_DEBUG=false`, dan arahkan `NERACA_DATA_DIR` ke direktori milik aplikasi di luar document root. `NERACA_DEMO=false` menonaktifkan mode demo. Selesaikan pembuatan akun pemilik sebelum membuka akses publik.

## Alur kerja

- Isi profil dan instruksi pembayaran di **Pengaturan**. Buat paket pada **Paket layanan**, tambah pelanggan, lalu buat langganan dari detail pelanggan.
- Pilih **Tagih bulanan** untuk menagih langganan yang aktif pada bulan layanan. Tarif disimpan pada saat langganan dibuat. Sistem menagih tarif bulanan penuh dan melewati langganan yang sudah ditagih pada periode tersebut.
- Catat pembayaran dari detail tagihan. Pembayaran sebagian mengurangi piutang dan bisa diikuti pelunasan. Tagihan bisa dicetak atau disimpan sebagai PDF melalui dialog cetak browser.
- Catat biaya langsung dari kas/bank atau sebagai utang pemasok. Pembayaran utang dicatat dari detail pengeluaran.
- Gunakan **Jurnal umum** untuk saldo awal kas, modal, dan penyesuaian. Gunakan tagihan dan pengeluaran kredit untuk mencatat saldo awal piutang serta utang per pelanggan atau pemasok.
- Buka **Laporan keuangan** untuk laba rugi, neraca, neraca saldo, buku besar, mutasi kas, umur piutang, dan umur utang pemasok. Semua laporan mendukung ekspor CSV.
- Pemilik dapat mengelola periode terkunci, membuat akun akuntan atau pembaca, dan meninjau aktivitas. Pembalikan transaksi membuat jurnal baru dan mempertahankan jejak jurnal asal.

## Data dan cadangan

Data perusahaan tersimpan di `storage/accounting/company.sqlite`, terpisah dari `storage/accounting/demo.sqlite`. Jalankan `php artisan neraca:install` setelah memperbarui aplikasi untuk menerapkan migrasi pada kedua basis data.

Saat tujuan belum memiliki basis data, instalasi menyalin berkas versi PHP lama dari `private/data` sebelum menjalankan migrasi. Hentikan server versi lama sebelum melakukan pemindahan agar pencatatan terakhir ikut tersalin. Berkas sumber tetap tersedia sebagai cadangan. Untuk mencadangkan data sesudah pemindahan, hentikan proses yang menggunakan ruang kerja lalu salin berkas basis data perusahaan.
