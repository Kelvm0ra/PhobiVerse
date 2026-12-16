# PhobiVerse

**Platform pendukung terapi paparan fobia berbasis VR.**

PhobiVerse membantu terapis mengelola pasien, mencatat sesi terapi, dan memantau progres paparan VR. Dashboard menggabungkan progres level per fobia, catatan SUDS, riwayat sesi, serta koneksi ke dashboard VR lokal.

> PhobiVerse adalah alat bantu pencatatan dan pemantauan, bukan alat diagnosis atau pengganti penilaian tenaga klinis.

## Fitur

- **Manajemen pasien** — simpan informasi intake dan pilih satu atau beberapa fobia untuk tiap pasien.
- **Progres paparan VR** — pantau progres tiga level untuk setiap fobia yang dipilih.
- **Catatan terapi** — simpan skor SUDS sebelum, saat/puncak, dan sesudah sesi pada skala 0–100, beserta catatan terapis.
- **Tahap terapi** — kelompokkan sesi ke Tahap 1, 2, atau 3. Tahap ini bukan nomor sesi dan terpisah dari Level VR.
- **Riwayat dan grafik** — tinjau sesi terapi dan sesi VR, serta bandingkan tren SUDS dan arousal.
- **Integrasi VR lokal** — hubungkan dashboard terapis dengan dashboard VR yang berjalan pada komputer lokal.
- **Persetujuan berbagi data** — data sesi VR untuk terapis bergantung pada persetujuan pasien.

## Teknologi

- PHP dan MySQL/MariaDB
- HTML, CSS, dan JavaScript
- Chart.js 4 untuk grafik
- XAMPP untuk lingkungan pengembangan lokal

Dashboard memuat Chart.js dan font dari CDN, sehingga koneksi internet diperlukan untuk memuat aset tersebut.

## Menjalankan secara lokal

1. Pasang dan jalankan Apache serta MySQL/MariaDB melalui XAMPP.
2. Letakkan folder proyek di direktori `htdocs`, misalnya `C:\xampp\htdocs\phobiverse-api`.
3. Siapkan database inti PhobiVerse. **Skema inti database tidak disertakan dalam repositori ini**; file SQL di bawah merupakan seed atau perubahan skema untuk fitur tertentu.
4. Sesuaikan koneksi database di [`config.php`](./config.php). Jangan menyimpan kredensial produksi atau rahasia di repositori.
5. Tinjau dan jalankan file SQL yang diperlukan untuk database yang digunakan. Buat cadangan database sebelum menerapkan perubahan skema.
6. Buka dashboard melalui Apache, bukan dengan membuka file HTML langsung:

   `http://localhost/phobiverse-api/dashboard.html`

7. Daftar atau masuk sebagai terapis. Pilih pasien untuk mengaktifkan menu dashboard pasien.

## Deploy frontend ke Vercel

1. Hubungkan repositori GitHub ke Vercel.
2. Pada pengaturan proyek Vercel, atur **Root Directory** ke `phobiverse-api`.
3. Gunakan preset **Other** untuk menyajikan file statis. `index.html` akan mengarahkan root domain ke `dashboard.html`.
4. Endpoint PHP dan koneksi MySQL **tidak berjalan sebagai backend dengan deploy statis ini**. Host file PHP dan database pada layanan yang mendukung PHP/MySQL, lalu arahkan frontend ke URL API tersebut dan izinkan origin Vercel melalui konfigurasi CORS di backend.

Tanpa backend PHP yang ter-host dan konfigurasi URL API/CORS, halaman dashboard dapat terbuka tetapi login dan fitur yang memanggil API tidak akan berfungsi.

### Integrasi dashboard VR

Jalankan aplikasi dashboard VR pada komputer yang sama, lalu hubungkan dari tab **Live VR**. Dashboard web menyediakan pilihan port lokal `6767`–`6770`; port yang dipilih harus sesuai dengan port yang digunakan aplikasi VR.

## File penting

| File | Keterangan |
| --- | --- |
| [`dashboard.html`](./dashboard.html) | Antarmuka pasien dan terapis |
| [`config.php`](./config.php) | Koneksi database, autentikasi, dan respons API |
| [`vr_features.json`](./vr_features.json) | Katalog fitur serta pengaturan skenario VR |
| [`phobiverse_6_phobias.sql`](./phobiverse_6_phobias.sql) | Seed skenario, level, dan progres awal untuk enam fobia |
| [`therapist_dashboard.sql`](./therapist_dashboard.sql) | Tabel dashboard terapis dan pilihan fobia pasien |
| [`tools_sync_catalog.py`](./tools_sync_catalog.py) | Alat developer offline: membuat ulang `vr_features.json` dari `Boom/Docs/vr_features.generated.json` dengan judul grup situs ini; `--check` hanya memeriksa. Jangan di-host/diakses via web |
| `therapist_*.php` | Endpoint API untuk fitur terapis |
| `*.sql` | Seed dan perubahan skema fitur |

### Catatan migrasi database

- Pastikan tabel inti seperti `patients`, `scenarios`, dan `patient_progress` sudah tersedia sebelum menjalankan seed atau migrasi yang bergantung padanya.
- Beberapa file SQL mengubah tabel yang sudah ada. Tinjau isi file dan sesuaikan dengan versi skema database Anda.
- [`therapist_suds_100.sql`](./therapist_suds_100.sql) mengonversi nilai SUDS lama dari skala 0–1 ke 0–100. Jalankan **hanya sekali** dan setelah membuat cadangan; menjalankannya berulang kali akan mengalikan nilai lagi.
- Pilihan fobia tersimpan per hubungan terapis–pasien. Pasien lama perlu dipilihkan fobianya dari profil pasien agar progres yang sesuai dapat ditampilkan.

## Privasi dan penggunaan

Gunakan data pasien hanya dengan persetujuan dan kewenangan yang sesuai. Jangan mengunggah kredensial, token, atau data pasien ke repositori publik.
