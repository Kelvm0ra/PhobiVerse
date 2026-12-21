# PhobiaVerse — Panduan Pengguna (Indonesia)

Untuk terapis dan pasien. Terkait: [[PhobiaVerse]], [[PhobiaVerse - Running the app and therapist web]], [[PhobiaVerse - User Guide (EN)]]. Diperbarui 2026-12-15.

> PhobiaVerse adalah alat bantu terapi. Alat ini mendukung terapis yang terlatih, bukan menggantikannya. Pasien boleh berhenti kapan saja.

---

# Bagian 1 — Untuk terapis

## Di mana mendapatkan aplikasinya
- **Tautan unduhan (privat):** https://github.com/Nyxlist/PhobiaVerseAPK/releases/latest . Repositori GitHub ini privat: minta pemilik menambahkan akun GitHub Anda dulu, lalu masuk untuk mengunduh `Boom-Setup.zip`.
- **Installer Windows:** `Boom-Setup.zip` di folder bersama `\\B201-Telematics\Shared\Boom` (sekitar 400 MB). Ekstrak, klik dua kali **Install.cmd**, lalu ikuti jendelanya. Tidak perlu hak administrator dan tidak perlu memasang apa pun lebih dulu.
- Jendela itu memeriksa headset lebih dulu: colok Quest, pakai headset, lalu pilih **Izinkan debugging USB**. Muncul "Quest 3 is connected and readable" (dan ruang kosong cukup) sebelum tombol **Install on PC and headset** aktif. Tanpa headset tetap bisa memilih **Install on PC only** dan memasang ke headset nanti.
- Yang dipasang: Boom Helper dan adb di PC (jalan otomatis bersama Windows, ada di menu Start dan di "Installed apps" Windows) serta aplikasi di headset. Hapus dari PC lewat **Uninstall Boom** di menu Start.
- **Memperbarui:** jalankan `Boom-Setup.zip` yang lebih baru dengan cara yang sama. Data pasien dan pairing headset tidak berubah.
- **Dari website:** bila situs klinik punya alamat unduhan (`apk_url`), setup USB di bagian 0 juga bisa memasang aplikasi tanpa berkas.

## 0. Setup pertama sebuah headset (sekali per headset)
1. Pakai **Chrome atau Edge** di PC, sudah masuk ke website terapis. Bila muncul verifikasi "bukan robot", centang. Anda juga bisa masuk dengan akun Google/Gmail.
2. Colok Quest 3 ke PC dengan kabel USB lalu pakai headset-nya.
3. Buka **Live VR → Headset saya → Setup headset lewat USB**. Pilih berkas `Boom.apk` (kosongkan bila situs klinik Anda mengunduhnya sendiri, atau aplikasi sudah ada di headset). Centang opsi nirkabel hanya bila diminta.
4. Tekan **Mulai**, pilih Quest di jendela browser, lalu di headset pilih **Izinkan debugging USB** (centang "Selalu izinkan").
5. Tunggu sampai "Selesai" (memasang aplikasi butuh beberapa menit; jangan dicabut). Headset kini muncul di **Headset saya**, terhubung ke akun Anda. Kabel boleh dicabut.
- Bila muncul "USB sibuk": tutup program lain yang memakai headset (adb, Boom Helper) lalu coba lagi. Pertama kali di Linux, PC mungkin perlu aturan USB untuk Quest.
- Headset yang sudah disetup tidak butuh kabel lagi untuk pairing; kuncinya tersimpan di akun Anda dan berlaku di PC mana pun tempat Anda masuk.

### Mengendalikan headset tanpa kabel (relay atau bridge klinik)
- **Relay (dari mana saja):** headset dan browser Anda sama-sama terhubung *keluar* ke server relay, jadi headset boleh berada di jaringan lain. Staf IT menjalankan relay dan mengisi alamatnya sekali (`link_server`); setup USB menuliskannya ke headset. Tidak perlu mengubah router.
- **Bridge klinik (tidak ada data keluar gedung):** jalankan relay di PC terapis dalam mode bridge. Headset terhubung lewat Wi-Fi klinik ke PC itu (alamat privat seperti `192.168.x.x`). Hanya PC itu yang bisa mengendalikannya, dan firewall PC harus mengizinkan port 8100.
- Bila headset tidak muncul setelah setup: pastikan headset menyala dan pernah dipakai (aplikasi hanya membuka sambungan saat berjalan), lalu tekan **Hubungkan ke VR**.
- Bila **Bridge design** diatur ke Steel grate atau Glass deck pada ketinggian 30 m atau 60 m, situs meminta konfirmasi dulu; tekan Cancel untuk mempertahankan pilihan sebelumnya.
- Di headset, panel kontrol ular (Stop, Back) juga punya tombol **Return to desk** (atau tombol R), yang mengirim ular di tangan pasien turun ke meja.

## 1. Sebelum sesi (5 menit)
1. Isi baterai Quest 3 dan pastikan aplikasi PhobiaVerse (Boom) sudah terpasang di headset.
2. Siapkan kursi untuk pasien dengan ruang bebas sekitar 2 × 2 m. Level 3 (mixed reality) juga membutuhkan ruangan biasa yang terang dan sebuah meja.
3. Buka website terapis di browser PC/laptop lalu masuk (**Masuk**). Pertama kali saja: **Daftar** untuk membuat akun.
4. Jalankan aplikasi di headset (pakai headset dulu). Website menemukannya sendiri lewat kabel USB, atau lewat Wi-Fi/VPN bila sudah disiapkan.

## 2. Tambah pasien
1. Klik **+** (Tambah pasien).
2. Isi nama dan gejala utama (Q&A gejala): ketakutannya apa, mulai kapan, apa pemicunya, bagaimana pengaruhnya ke kehidupan sehari-hari.
3. Centang fobia yang dimiliki pasien. Hanya fobia ini yang dipakai untuk pasien tersebut.
4. Klik **Simpan pasien**.

Untuk mengubah fobia nanti, ubah centangnya lalu klik **Simpan fobia**. **Hapus pasien permanen** menghapus pasien beserta semua catatannya: pakai hanya bila sudah yakin.

## 3. Level dan progres
Setiap fobia punya tiga level, dari mudah ke sulit:

| Level | Isi |
|---|---|
| 1 | Tempat virtual, dilihat dari jarak aman |
| 2 | Tempat virtual yang lebih dekat dan aktif |
| 3 | Mixed reality: terjadi di ruangan asli pasien |

- Pasien baru mulai dengan **level 1 terbuka** dan **level 2 dan 3 terkunci**.
- Buka level berikutnya sendiri dengan **Buka level berikutnya** (tab **Progres level**) saat pasien siap. Headset tidak mengizinkan pasien masuk ke level yang terkunci.
- Anda tetap bisa memulai level terkunci dengan sengaja: website meminta konfirmasi mulai paksa.

## 4. Menjalankan sesi
1. Pilih pasien. Website memberi tahu headset siapa yang bermain.
2. Buka tab **Live VR**. Pastikan status headset terhubung (bila tidak, lihat Pemecahan masalah).
3. Centang kotak briefing keselamatan. Jelaskan ke pasien apa yang akan terjadi dan bahwa mereka boleh berhenti kapan saja.
4. Pilih fobia dan level, atur pengaturan (lihat bagian 5), lalu klik **Mulai level**.
5. Perhatikan pasien (dan cermin langsung: **Layar penuh** atau **Jendela cermin**).
6. **Hentikan level** menghentikan level seketika. Tombol ini tetap terlihat saat halaman digulir dan tidak meminta konfirmasi, karena kecepatan penting.
7. Setelah selesai, catat sesi (tab **Catat sesi**): SUDS sebelum / puncak / sesudah (0–100), catatan, dan tahap terapi (**Simpan sesi**).

### Dalam keadaan darurat
- Banner merah muncul bila pasien memakai jalan keluar darurat (menahan pergelangan tangan). Headset memudar ke ruang istirahat yang tenang dengan latihan napas.
- **Tutup** hanya menyembunyikan banner di website. Untuk membawa pasien keluar dari ruang tenang, pakai konsol headset (panel yang tertanam, lewat **Hubungkan ke VR**).
- Bicaralah dengan tenang. Berhenti dan beristirahat selalu boleh.

## 5. Pengaturan
Setiap level punya pengaturan, misalnya kedalaman air, jarak ular, jumlah serangga, tinggi jembatan. Nilai awalnya lembut.
- Ubah pengaturan saat pasien sedang di dalam: langsung berlaku.
- Siapkan pengaturan sebelum sesi lalu klik **Simpan preset** untuk menyimpannya bagi pasien dan level itu.
- Pedoman: naikkan **satu** hal pada satu waktu, minta nilai SUDS, lalu lanjut.
- Opsi yang intens (misalnya kaca retak atau lift macet) sengaja dimatikan atau rendah secara bawaan.

## 6. Tab di halaman
| Tab | Kegunaan |
|---|---|
| Live VR | Hubungkan headset, mulai/hentikan level, pengaturan langsung, cermin |
| Catat sesi | Catat sesi terapi dan skor SUDS |
| Tren SUDS | Grafik SUDS dari waktu ke waktu |
| Statistik VR | Puncak arousal dan statistik sesi VR |
| Riwayat terapi | Riwayat sesi terapi |
| Progres level | Level mana yang terbuka; buka yang berikutnya |
| Riwayat VR | Tiap sesi VR: kejadian, puncak arousal, waktu pemulihan |

Data sesi VR hanya tampil bila pasien setuju membagikannya. Progres level selalu terlihat oleh Anda.

## 7. Pemecahan masalah
| Masalah | Yang dilakukan |
|---|---|
| "Headset tidak ditemukan" | Pakai headset, jalankan aplikasi, colok kabel USB (terima "Allow USB debugging"), tunggu beberapa detik. |
| Mulai tidak bereaksi | Centang kotak briefing keselamatan. Pastikan levelnya terbuka (**Progres level**). |
| "Level terkunci" | Buka dengan **Buka level berikutnya**, atau konfirmasi mulai paksa. |
| Catatan katalog / versi aplikasi berbeda | Website dan aplikasi sedikit tidak sinkron: beberapa opsi mungkin tidak tampil. Perbarui aplikasi atau website. |
| Koneksi terputus | Website menunggu tiga pengecekan gagal sebelum memutus. Periksa Wi-Fi/kabel lalu tekan **Hubungkan ke VR**. |
| Cermin abu-abu di level 3 | Normal: ruangan asli tidak bisa direkam. Centang "Show detected room". |
| Alarm tidak berbunyi | Klik sekali di mana saja pada halaman; browser memblokir suara sampai itu. |

---

# Bagian 2 — Untuk pasien (singkat)

## Memakai headset
1. Duduklah di kursi. Anda tetap duduk selama sesi.
2. Pakai headset dan atur tali sampai gambar jelas. Pas, jangan terlalu kencang.
3. Terapis Anda yang memulai semuanya. Anda tidak perlu menekan apa pun.

## Selama sesi
- Lihat sekeliling dengan wajar. Tangan Anda mungkin tampak sebagai tangan virtual.
- Anda bergerak dengan menoleh ke arah yang diinginkan; tidak perlu berjalan.
- Ceritakan perasaan Anda dengan suara. Anda mungkin diminta menyebut angka 0 sampai 100 untuk seberapa takut Anda.
- Bernapaslah pelan. Merasa takut itu wajar; rasa itu mereda bila Anda bertahan.

## Bila ingin berhenti
- **Ucapkan "stop"**: terapis dapat menghentikannya seketika.
- Atau **tahan pergelangan tangan** (jalan keluar darurat): Anda dibawa ke ruang istirahat yang tenang dengan latihan napas. Ini selalu berfungsi.
- Melepas headset juga selalu boleh.

## Sesudahnya
Beristirahatlah sebentar sebelum berdiri. Ceritakan ke terapis apa yang sulit dan apa yang berjalan baik.
