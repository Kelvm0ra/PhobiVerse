'use strict';
// Klien Boom Helper (program kecil di PC terapis, http://127.0.0.1:8098): menyalakan aplikasi di Quest dan menautkan localhost:6767.
// Dipakai tombol "Hubungkan ke VR" di dashboard.html. Tanpa helper, perintah `boom` / `boom -w` tetap bisa dipakai.
window.PVHelper = (function () {
  const BASE = 'http://127.0.0.1:8098';
  const DOWNLOAD_URL = 'boom-helper.zip';

  async function call(method, path, body, ms) {
    const ctl = new AbortController();
    const timer = setTimeout(() => ctl.abort(), ms || 4000);
    try {
      const opt = { method, cache: 'no-store', signal: ctl.signal, mode: 'cors' };
      if (body !== undefined) { opt.headers = { 'Content-Type': 'application/json' }; opt.body = JSON.stringify(body); }
      const res = await fetch(BASE + path, opt);
      let data = null;
      try { data = await res.json(); } catch (e) { /* bukan JSON */ }
      return { reachable: true, status: res.status, data };
    } catch (e) {
      return { reachable: false, status: 0, data: null };   // helper mati, diblokir izin jaringan lokal, atau origin ditolak
    } finally { clearTimeout(timer); }
  }

  const STEPS = {
    finding_device: 'Mencari headset Quest...',
    enabling_wireless: 'Menyalakan adb nirkabel di headset...',
    installing: 'Memasang atau memperbarui aplikasi di headset (bisa beberapa menit)...',
    launching: 'Menyalakan headset dan membuka aplikasi...',
    forwarding: 'Menautkan localhost:6767 ke headset...',
    waiting_app: 'Menunggu aplikasi headset menjawab...',
    done: 'Tersambung.'
  };
  const ERRORS = {
    adb_missing: 'adb tidak ditemukan di PC ini. Pasang Android Platform-Tools (C:\\platform-tools) lalu coba lagi.',
    no_device: 'Quest tidak terdeteksi lewat USB. Colok kabel, pakai headset, dan terima "Izinkan debugging USB".',
    unauthorized: 'Headset belum mengizinkan debugging USB. Pakai headset dan pilih "Izinkan".',
    device_offline: 'Headset terdeteksi tetapi offline. Cabut dan colok lagi kabelnya.',
    no_apk: 'Aplikasi belum terpasang di headset dan Boom.apk tidak ditemukan di PC ini.',
    install_failed: 'Pemasangan aplikasi gagal. Periksa pesan adb di jendela Boom Helper.',
    launch_failed: 'Aplikasi tidak bisa dibuka di headset. Coba buka dari Library > Unknown Sources.',
    port_busy: 'Port 6767 di PC ini sedang dipakai program lain (tautan lama?). Tutup lalu coba lagi.',
    app_not_answering: 'Aplikasi di headset belum menjawab. Pakai headset, pastikan aplikasi terbuka, lalu coba lagi.',
    tailscale_pc_off: 'Tailscale mati di PC ini. Nyalakan Tailscale lalu coba lagi.',
    tailscale_quest_off: 'Quest tidak ditemukan di Tailscale. Nyalakan Tailscale di headset (akun yang sama dengan PC).',
    quest_asleep: 'Headset sedang tidur. Pakai headset atau tekan tombol dayanya, lalu coba lagi.',
    app_not_running: 'Headset terjangkau, tetapi aplikasi tidak berjalan. Colok kabel sekali dan pilih mode USB, atau buka aplikasi dari Library.',
    busy: 'Penyambungan sedang berjalan.',
    internal: 'Boom Helper mengalami kesalahan. Lihat jendela Boom Helper.'
  };
  const stepText = step => STEPS[step] || 'Menyambungkan...';
  const errorText = code => ERRORS[code] || 'Penyambungan gagal (' + String(code || 'tidak diketahui') + ').';

  return {
    DOWNLOAD_URL,
    HINT_USB: 'boom',
    HINT_WIFI: 'boom -w',
    stepText,
    errorText,
    status: () => call('GET', '/status'),
    connect: mode => call('POST', '/connect', { mode }, 6000)
  };
})();
