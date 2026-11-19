# Phapros Change Management Form

Aplikasi internal untuk membuat, mengelola, mencari, mencetak, dan mengekspor tujuh dokumen manajemen perubahan TI: CR, CIA, VLD, UAT, DPR, RB, dan BARB.

## Teknologi

- PHP 7.4 dan Laravel 8 (project berjalan dengan PHP 7.4.33 dan Laravel 8.83.29).
- MySQL, Blade, Laravel Mix 5 / Webpack, Tailwind CSS 2, dan JavaScript.
- UI memakai CSS dan JavaScript lokal; Mix membangun asset ke `public/css` dan `public/js`.

## Menyiapkan lingkungan lokal

Kebutuhan: PHP yang memenuhi `composer.json`, Composer, Node.js/npm, dan MySQL.

1. Salin `.env.example` menjadi `.env`, isi nama database dan kredensial lokal, lalu buat application key:

   ```sh
   copy .env.example .env
   php artisan key:generate
   ```

2. Pastikan database sudah memiliki tabel master `mst_anggota` dengan kolom yang dibutuhkan aplikasi: `id_anggota`, `nik`, `nama`, `jenis_kelamin`, `email`, `status_hapus`, `freeze`, dan `password_hash`.
3. Pasang dependency dan compile asset:

   ```sh
   composer install
   npm install
   npm run development
   ```

4. Untuk database yang belum memiliki tabel dokumen CMF, jalankan migrasi Laravel setelah menyiapkan `mst_anggota`, kemudian mulai server:

   ```sh
   php artisan migrate
   php artisan serve
   ```

Jangan gunakan `migrate:fresh` atau `db:wipe` pada database yang berisi data aplikasi. Migrasi default Laravel dan CMF membuat tabelnya sendiri; tabel `mst_anggota` adalah tabel master yang sudah ada dan tidak didefinisikan oleh migrasi CMF.

## Alur kerja frontend

- `npm run development` membangun asset untuk pengembangan.
- `npm run watch` membangun ulang asset saat file berubah.
- `npm run production` membuat build production.
- `webpack.mix.js` adalah konfigurasi build; jangan menggantinya dengan Vite tanpa migrasi stack yang direncanakan.

Sumber frontend berada di `resources/css` dan `resources/js`. View Blade berada di `resources/views`; hasil build yang dilayani aplikasi berada di `public/css` dan `public/js`.

## Struktur utama

- `app/Http/Controllers`: controller login, dashboard, anggota, dan dokumen CMF.
- `app/Models`: model `mst_anggota` dan model dokumen.
- `app/Services/Cmf`: aturan penomoran dokumen.
- `config/cmf.php`: katalog tipe dokumen dan konfigurasi field.
- `database/migrations`: migrasi tabel Laravel dan tabel dokumen CMF.
- `routes`: route web, API, channel, dan console.
- `resources/views`: layout, dashboard, form/list/detail dokumen, dan master anggota.
- `resources/css` dan `resources/js`: sumber style dan interaksi aplikasi.
- `storage`: cache, session, log, dan file runtime Laravel; jangan hapus data runtime secara manual.

## Login dan master anggota

Login memakai NIK serta password dari kolom `password_hash` di `mst_anggota`. Model `User` menetapkan tabel `mst_anggota`, primary key `id_anggota`, dan menonaktifkan timestamp Eloquent. Anggota dengan `status_hapus` atau `freeze` aktif tidak dapat login. Jangan mengubah nama atau struktur tabel master melalui refactor CMF.

## Perilaku dokumen

- Setiap tipe dokumen memiliki counter mandiri per tahun. Nomor berformat `001/KODE/TI/BULAN_ROMAWI/TAHUN` dan dialokasikan saat dokumen disimpan.
- Formulir dapat dibuat mandiri; nomor referensi dokumen lain bersifat opsional kecuali terisi otomatis dari dokumen terkait.
- **Simpan Draft** menyimpan draft ke database. Isian yang belum disimpan dipertahankan sementara di session storage browser saat berpindah bagian/menu.
- Daftar Dokumen mendukung pencarian otomatis, filter tipe dan bulan, serta ekspor CSV yang dapat dibuka di Excel.
- Detail dokumen menyediakan tampilan cetak A4 untuk dicetak atau disimpan sebagai PDF melalui dialog cetak browser, serta ekspor CSV individual.
- Pilihan penanggung jawab mengambil anggota dari `mst_anggota`; form juga mendukung teks bebas.

## Validasi

Working tree ini tidak memiliki folder `tests/` atau `phpunit.xml`, jadi belum ada test suite aplikasi yang bisa dijalankan. Pemeriksaan dasar yang tersedia:

```sh
php artisan route:list
php artisan view:cache
npm run production
```
