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
- Gunakan **Jurnal umum** untuk saldo awal kas, modal, dan penyesuaian. Pilih **Bagan akun → Saldo awal** untuk piutang dan utang lama. Masukkan tanggal dokumen asli, jatuh tempo, referensi dan sisa terutang per dokumen. Jurnal memakai akun lawan Saldo Laba (3200) dan tidak mengakui ulang pendapatan atau beban. Sesuaikan bagian ekuitas yang masih perlu dipindahkan setelah memasukkan semua saldo awal, termasuk aset. Cocokkan dengan neraca saldo lama. Periode sebelum migrasi hanya berisi transaksi yang diinput.
- Gunakan **Aset tetap** untuk mencatat perolehan tunai, pembelian kredit, saldo awal, atau menautkan pengeluaran aset yang sudah diposting. Detail aset memuat lokasi, tanggal siap digunakan, nilai residu, masa manfaat, dan tautan jurnal. Pelepasan menghentikan jadwal penyusutan dan mencatat laba atau rugi pelepasan.
- Di **Aset tetap → Penyusutan**, pilih bulan terakhir yang hendak diposting dan tinjau seluruh periode yang belum tercatat. Aplikasi memakai garis lurus dengan prorata harian dan membulatkan akumulasi ke rupiah. Penyusutan dimulai ketika aset siap digunakan dan berakhir sebelum tanggal pelepasan. Jurnal bulanan bertanggal akhir bulan. Untuk saldo awal, masukkan akumulasi yang sudah terbentuk dan sisa masa manfaat. [Rujukan pengakuan dan penyusutan aset tetap](https://www.ifrs.org/issued-standards/list-of-standards/ias-16-property-plant-and-equipment/)
- Di **Kas dan bank**, catat transfer antar akun atau cocokkan mutasi satu per satu dengan rekening koran. Rekonsiliasi dapat disimpan saat saldo mutasi yang dicocokkan sama dengan saldo rekening koran. Mutasi yang belum cocok tersedia pada periode berikutnya.
- Gunakan **Buku besar** untuk saldo awal, mutasi, saldo berjalan, dan tautan ke jurnal per akun. **Laporan keuangan** mencakup laba rugi, neraca, neraca saldo awal/mutasi/akhir, mutasi kas gabungan atau per akun, umur piutang, umur utang, register aset, dan penyusutan. Semua laporan mendukung ekspor CSV.
- Pemilik dapat mengelola periode terkunci, membuat akun akuntan atau pembaca, dan meninjau aktivitas. Pembalikan transaksi membuat jurnal baru dan mempertahankan jejak jurnal asal.

## Edit dan hapus

- Pemilik dan akuntan menggunakan kolom **Aksi** pada daftar atau tombol di detail. Pembaca hanya melihat data. Pengaturan pengguna hanya tersedia bagi pemilik di ruang perusahaan.
- Pelanggan dan paket tanpa riwayat dapat dihapus permanen setelah konfirmasi. Jika sudah dipakai, aplikasi mengarsipkan data. Akhiri langganan aktif sebelum mengarsipkan pelanggan. Jika langganan sudah ditagih, isi tanggal berakhir melalui Edit. Tarif kontrak tetap terpisah dari harga paket.
- Penghapusan akun hanya tersedia untuk akun tambahan tanpa riwayat. Akun sistem dan akun yang telah digunakan hanya dapat diganti namanya. Pengguna dapat dinonaktifkan dan diaktifkan kembali.
- Edit transaksi membalik jurnal lama pada tanggal asal dan membuat dokumen pengganti. Hapus transaksi membuat jurnal pembalik pada tanggal yang dipilih di periode terbuka. Jurnal otomatis dikoreksi melalui sumbernya. Periksa tarif pajak saat mengedit tagihan lama karena tarif sebelum pembaruan ini dihitung dari nilai pajak yang sudah dibulatkan.
- Pada edit tagihan dan utang berbayar, konfirmasikan pemindahan pembayaran aktif. Seluruh koreksi dibatalkan jika pembayaran tidak valid pada dokumen pengganti. Sebelum menghapus dokumen, batalkan pembayarannya terlebih dahulu. Mutasi yang sudah dicocokkan memerlukan pembukaan kembali rekonsiliasi. Hanya rekonsiliasi aktif terakhir per akun yang dapat dikoreksi.
- Edit aset mengubah identitas, lokasi, kategori dan referensi. Koreksi nilai perolehan atau jadwal dilakukan melalui pembalikan dan pencatatan ulang dari detail aset. Balikkan pelepasan serta penyusutan aktif dalam urutan terbalik sebelum membatalkan perolehan.

## Laporan dan penutupan bulanan

1. Buka **Laporan keuangan → Paket laporan**. Pilih tanggal dan pembanding. Rentang bulan penuh dibandingkan dengan jumlah bulan penuh sebelumnya. Rentang lainnya dibandingkan dengan jumlah hari yang sama. Pilihan tahun lalu menggunakan tanggal sepadan satu tahun sebelumnya. Klik nama akun untuk menelusuri buku besar.
2. Tinjau laba rugi, neraca, perubahan ekuitas, serta arus kas. Neraca memisahkan hasil usaha tahun kalender berjalan dari akumulasi tahun sebelumnya. Aplikasi menghitung saldo secara berkelanjutan. Hindari jurnal penutup pendapatan dan beban secara manual karena akan memengaruhi hasil periode.
3. Pada **Rincian arus kas**, buka jurnal yang perlu ditinjau. Pilih operasi, investasi, pendanaan atau penyesuaian saldo awal. Untuk jurnal manual, pisahkan aktivitas berbeda ke jurnal tersendiri. Klasifikasi berlaku untuk arus kas neto per jurnal dan pembaliknya. Transfer internal dikeluarkan. Pembelian dan pelepasan aset tetap serta pembayaran utang pembelian aset tetap masuk investasi. Penerimaan pelanggan dan pengeluaran biasa masuk operasi. Mutasi belum diklasifikasikan tetap dihitung dalam perubahan kas agar saldo bisa direkonsiliasi.
4. Isi catatan di bagian akhir paket. Catatan disimpan berdasarkan pasangan tanggal awal dan akhir. Pilih **Cetak / PDF** pada browser atau unduh CSV. Gunakan **Ctrl K** untuk membuka menu atau mencari dokumen.
5. Buka **Tutup periode** setelah akhir bulan. Selesaikan selisih jurnal, buku pembantu, register aset, penyusutan, dan klasifikasi kas. Tinjau mutasi bank yang masih terbuka. Pemilik dapat mengunci periode setelah pemeriksaan. Kunci meliputi seluruh tanggal sampai akhir bulan dan mencegah perubahan klasifikasi serta catatan periode yang sudah dikunci. Perubahan kunci manual di Pengaturan melewati pemeriksaan dan masuk log aktivitas.

Rancangan laporan merujuk pada [penyajian laporan keuangan](https://www.ifrs.org/issued-standards/list-of-standards/ias-1-presentation-of-financial-statements/) dan [pengelompokan arus kas](https://www.ifrs.org/issued-standards/list-of-standards/ias-7-statement-of-cash-flows/). Validasi kebijakan akuntansi, klasifikasi, pengungkapan, dan perpajakan sesuai kebutuhan perusahaan sebelum penerbitan resmi. Aplikasi tidak melakukan audit atau pelaporan pajak otomatis.

## Data dan cadangan

Data perusahaan tersimpan di `storage/accounting/company.sqlite`, terpisah dari `storage/accounting/demo.sqlite`. Jalankan `php artisan neraca:install` setelah memperbarui aplikasi untuk menerapkan migrasi pada kedua basis data.

Saat tujuan belum memiliki basis data, instalasi menyalin berkas versi PHP lama dari `private/data` sebelum menjalankan migrasi. Hentikan server versi lama sebelum melakukan pemindahan agar pencatatan terakhir ikut tersalin. Berkas sumber tetap tersedia sebagai cadangan. Jalankan `php artisan neraca:backup` untuk membuat salinan SQLite perusahaan dalam subfolder `backups` di direktori data. Perintah memeriksa integritas SQLite dan relasi database. Salinan memuat seluruh data, termasuk akun pengguna. Simpan juga salinan di lokasi terpisah dengan akses terbatas. Cadangan belum dijadwalkan otomatis.

Untuk menguji pemulihan, salin berkas cadangan ke direktori data uji yang kosong dengan nama `company.sqlite`, atur `NERACA_DATA_DIR` ke direktori tersebut di sesi terminal terpisah, lalu jalankan `php artisan neraca:install --fresh-data` dan server pada port berbeda. Bandingkan neraca saldo dan transaksi penting sebelum mengganti basis data utama.

Jalankan `php tests/accounting-regression.php` untuk menguji perolehan, penyusutan, pelepasan, rekonsiliasi, saldo awal, laporan komparatif, dan tutup periode. Pengujian memakai SQLite dalam memori.
