<?php
// Pengaturan TANPA rahasia, aman di git (diterapkan lewat push). config.local.php / variabel PV_* menimpa nilai di sini.
// Rahasia (kata sandi database, captcha_secret_key) jangan ditaruh di sini.
return [
    'google_client_id' => '',         // OAuth client ID jenis Web (publik): isi untuk mengaktifkan "Masuk dengan Google"
    'google_allowed_domains' => '',   // kosong = semua akun Google
    'captcha_site_key' => '',         // kunci publik Turnstile (kunci rahasianya harus di config.local.php / PV_CAPTCHA_SECRET_KEY)
    'registration_open' => true,
    'link_server' => '',              // alamat Boom Relay, mis. 'wss://relay.example.com'
    'apk_url' => '',                  // mis. 'boom/Boom.apk' (berkas ada di server)
];
