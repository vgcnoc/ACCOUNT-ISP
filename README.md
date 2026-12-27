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
- Gunakan **Aset tetap** untuk mencatat perolehan tunai, pembelian kredit, saldo awal, atau menautkan pengeluaran aset yang sudah diposting. Detail aset memuat lokasi, tanggal siap digunakan, nilai residu, masa manfaat, dan tautan jurnal. Pelepasan menghentikan jadwal penyusutan dan mencatat laba atau rugi pelepasan.
- Di **Aset tetap → Penyusutan**, pilih bulan terakhir yang hendak diposting dan tinjau seluruh periode yang belum tercatat. Aplikasi memakai garis lurus dengan prorata harian dan membulatkan akumulasi ke rupiah. Penyusutan dimulai ketika aset siap digunakan dan berakhir sebelum tanggal pelepasan. Jurnal bulanan bertanggal akhir bulan. Untuk saldo awal, masukkan akumulasi yang sudah terbentuk dan sisa masa manfaat. [Rujukan pengakuan dan penyusutan aset tetap](https://www.ifrs.org/issued-standards/list-of-standards/ias-16-property-plant-and-equipment/)
- Di **Kas dan bank**, catat transfer antar akun atau cocokkan mutasi satu per satu dengan rekening koran. Rekonsiliasi dapat disimpan saat saldo mutasi yang dicocokkan sama dengan saldo rekening koran. Mutasi yang belum cocok tersedia pada periode berikutnya.
- Gunakan **Buku besar** untuk saldo awal, mutasi, saldo berjalan, dan tautan ke jurnal per akun. **Laporan keuangan** mencakup laba rugi, neraca, neraca saldo awal/mutasi/akhir, mutasi kas gabungan atau per akun, umur piutang, umur utang, register aset, dan penyusutan. Semua laporan mendukung ekspor CSV.
- Pemilik dapat mengelola periode terkunci, membuat akun akuntan atau pembaca, dan meninjau aktivitas. Pembalikan transaksi membuat jurnal baru dan mempertahankan jejak jurnal asal.

## Data dan cadangan

Data perusahaan tersimpan di `storage/accounting/company.sqlite`, terpisah dari `storage/accounting/demo.sqlite`. Jalankan `php artisan neraca:install` setelah memperbarui aplikasi untuk menerapkan migrasi pada kedua basis data.

Saat tujuan belum memiliki basis data, instalasi menyalin berkas versi PHP lama dari `private/data` sebelum menjalankan migrasi. Hentikan server versi lama sebelum melakukan pemindahan agar pencatatan terakhir ikut tersalin. Berkas sumber tetap tersedia sebagai cadangan. Untuk mencadangkan data sesudah pemindahan, hentikan proses yang menggunakan ruang kerja lalu salin berkas basis data perusahaan.

Jalankan `php tests/accounting-regression.php` untuk menguji perolehan, penyusutan, pelepasan, rekonsiliasi, dan rekonsiliasi saldo buku besar. Pengujian memakai SQLite dalam memori.
