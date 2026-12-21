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

## Keamanan dan konfigurasi

0. **Deploy hanya lewat git:** tidak ada langkah manual. Saat request pertama, `config.php` membuat/menambah kolom dan tabel yang dibutuhkan sendiri (kolom kedaluwarsa token, email/Google, `login_attempts`, `therapist_headsets`, `pv_settings`; sama dengan [`security_hardening.sql`](./security_hardening.sql), yang kini hanya referensi). Token lama tidak berlaku, jadi semua pengguna masuk lagi sekali. Bila user database tidak punya hak ALTER/CREATE, jalankan SQL itu sekali. Rahasia enkripsi kunci headset dibuat otomatis dan disimpan di tabel `pv_settings` bila `headset_key_secret` kosong.
1. Pengaturan tanpa rahasia (`google_client_id`, `captcha_site_key`, `registration_open`, `link_server`, `apk_url`) diisi di [`config.public.php`](./config.public.php) dan ikut di-push.
2. Rahasia (kata sandi database, `captcha_secret_key`) hanya lewat `config.local.php` (git-ignore) atau variabel lingkungan `PV_*` di server. Tanpa keduanya dipakai koneksi lama `root` tanpa kata sandi di 127.0.0.1 (dicatat di log) agar situs tidak mati; sebaiknya diganti. Template: [`config.local.example.php`](./config.local.example.php).
3. **Masuk dengan Google / Gmail:** di console.cloud.google.com buat *OAuth client ID* jenis Web, tambahkan alamat situs ke *Authorized JavaScript origins*, lalu isi `google_client_id`. Tombol Google muncul otomatis di halaman masuk. Akun Google yang email-nya sudah terverifikasi dan cocok dengan akun yang ada otomatis dihubungkan; email baru membuat akun terapis baru (bila `registration_open` aktif). Batasi domain dengan `google_allowed_domains`.
4. Batas login: 5 percobaan gagal per username dan 30 per IP dalam 15 menit (lalu HTTP 429). Di belakang proxy isi `proxy_header`, kalau tidak semua pengguna dianggap satu IP.
5. Sesi terapis berlaku 12 jam (`token_ttl_hours`), token disimpan sebagai hash SHA-256, dan tombol Keluar mencabut token di server. Ganti kata sandi ada di kartu **Akun**.
6. **Verifikasi bot (Cloudflare Turnstile, gratis):** buat widget di dash.cloudflare.com > Turnstile, tambahkan domain situs, lalu isi `captcha_site_key` dan `captcha_secret_key`. Wajib untuk setiap pendaftaran (terapis dan pasien), dan untuk login setelah 3 kegagalan per username atau 10 per IP. Bila layanan Turnstile tidak terjangkau, permintaan ditolak (fail closed). Kosongkan kunci untuk menonaktifkan.
7. `registration_open = false` menutup pendaftaran terapis baru (login tetap jalan).
8. **Headset saya + setup USB:** isi `headset_key_secret` (acak, minimal 32 karakter) lalu jalankan bagian `therapist_headsets` di `security_hardening.sql`. Kunci pairing tiap headset kini tersimpan terenkripsi di akun terapis (bukan hanya di browser). Tombol "Setup headset lewat USB" memakai WebUSB (Chrome/Edge, https): memasang Boom.apk, membuat id + kunci di akun, mengirimnya ke aplikasi lewat intent `boom_link`, lalu memeriksa bahwa aplikasi memakainya. Butuh APK versi baru (yang memuat `RemoteControl.Provision.cs`). Bila gagal "USB sibuk": jalankan `adb kill-server` dan hentikan Boom Helper. Modul USB dibangun dari `tools/webadb` (`npm install && npm run build`).
9. Hapus pasien: hanya menghapus data milik terapis yang menghapus. Rekam pasien (progres, sesi VR, consent) baru dihapus bila tidak ada terapis lain yang menanganinya.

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
| `therapist_*.php` | Endpoint API untuk fitur terapis (login, daftar, `therapist_google.php`, `therapist_link_google.php`, `therapist_logout.php`, `therapist_change_password.php`) |
| [`security_hardening.sql`](./security_hardening.sql), [`config.local.example.php`](./config.local.example.php) | Migrasi keamanan dan contoh konfigurasi rahasia |
| `*.sql` | Seed dan perubahan skema fitur |

### Catatan migrasi database

- Pastikan tabel inti seperti `patients`, `scenarios`, dan `patient_progress` sudah tersedia sebelum menjalankan seed atau migrasi yang bergantung padanya.
- Beberapa file SQL mengubah tabel yang sudah ada. Tinjau isi file dan sesuaikan dengan versi skema database Anda.
- [`therapist_suds_100.sql`](./therapist_suds_100.sql) mengonversi nilai SUDS lama dari skala 0–1 ke 0–100. Jalankan **hanya sekali** dan setelah membuat cadangan; menjalankannya berulang kali akan mengalikan nilai lagi.
- Pilihan fobia tersimpan per hubungan terapis–pasien. Pasien lama perlu dipilihkan fobianya dari profil pasien agar progres yang sesuai dapat ditampilkan.

## Privasi dan penggunaan

Gunakan data pasien hanya dengan persetujuan dan kewenangan yang sesuai. Jangan mengunggah kredensial, token, atau data pasien ke repositori publik.
