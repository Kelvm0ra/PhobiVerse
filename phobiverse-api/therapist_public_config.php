<?php
// Pengaturan publik untuk halaman masuk: ID klien Google (bukan rahasia) dan apakah pendaftaran dibuka.
require 'config.php';

respond(200, [
    'google_client_id' => (string)pvConf('google_client_id', ''),
    'registration_open' => registrationOpen(),
    'apk_url' => (string)pvConf('apk_url', ''),
    'link_server' => (string)pvConf('link_server', ''),
    'captcha_site_key' => captchaConfigured() ? (string)pvConf('captcha_site_key', '') : '',
]);
