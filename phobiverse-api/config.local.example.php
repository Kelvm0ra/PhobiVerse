<?php
// Salin menjadi config.local.php (file itu diabaikan git dan diblokir .htaccess). JANGAN commit kredensial asli.
return [
    'db_host' => '127.0.0.1',
    'db_name' => 'phobiverse',
    'db_user' => 'phobiverse',          // user khusus, bukan root
    'db_pass' => 'GANTI_DENGAN_KATA_SANDI_PANJANG',

    // Masuk dengan Google / Gmail: buat "OAuth client ID" jenis Web di console.cloud.google.com
    // (APIs & Services > Credentials), tambahkan alamat situs ini ke "Authorized JavaScript origins".
    'google_client_id' => '',            // mis. 1234567890-abc.apps.googleusercontent.com
    'google_allowed_domains' => '',      // kosong = semua akun Google; atau 'gmail.com,klinik.id'

    // Verifikasi bot (Cloudflare Turnstile, gratis): dash.cloudflare.com > Turnstile > Add widget, tambahkan domain situs.
    // Wajib untuk pendaftaran, dan untuk login setelah 3 kegagalan. Kosong = nonaktif.
    'captcha_site_key' => '',
    'captcha_secret_key' => '',

    // Kunci untuk mengenkripsi kunci pairing headset di database (acak, minimal 32 karakter, mis. `openssl rand -hex 32`). Jangan diubah setelah dipakai.
    'headset_key_secret' => '',

    // Alamat Boom Relay untuk sambungan antar jaringan. Dikirim ke headset saat setup USB; kosong = belum dipakai. Harus diawali wss:// atau https://.
    'link_server' => '',   // Boom Relay address, e.g. 'wss://relay.example.com' (Tools/BoomRelay). Written to headsets during USB setup; the dashboard uses it to reach headsets on other networks.

    // Alamat unduhan Boom.apk (di server ini, mis. 'boom/Boom.apk') agar setup USB tidak perlu memilih berkas. Kosong = pilih berkas sendiri.
    'apk_url' => '',

    'registration_open' => true,         // false = tidak ada akun terapis baru (login tetap jalan)
    'token_ttl_hours' => 12,             // masa berlaku sesi terapis (1-168)
    'proxy_header' => '',                // di belakang proxy tepercaya: 'HTTP_CF_CONNECTING_IP' / 'HTTP_X_FORWARDED_FOR'
    'allowed_origins' => [],             // origin tambahan untuk CORS
];
