// ── API Configuration ──────────────────────────────────────
// Ganti ke URL Hostinger agar localhost baca data dari server asli
// Untuk kembali ke mode lokal, ganti ke: 'api.php'

const API_BASE = 'api.php';

// ── Menu Restock Barang: akun yang login di SUB-GUDANG, serta VIP & Owner ──
// Tipe lokasi disimpan di localStorage ('cabangTipe') dan disegarkan dari get_cabang tiap halaman
// dibuka. Sebelum data tersimpan, fallback ke nama (sub-gudang yang ada saat ini: Pekapuran).
var HOKI_SUB_GUDANG = (function () {
    try {
        var tipe = localStorage.getItem('cabangTipe');
        if (!tipe) tipe = (localStorage.getItem('cabangHoki') || '').toLowerCase() === 'pekapuran' ? 'sub_gudang' : 'cabang';
        // VIP & Owner selalu boleh akses Restock, di lokasi mana pun mereka login
        var role = '';
        try { role = (JSON.parse(localStorage.getItem('currentUser') || '{}').role) || ''; } catch (e2) {}
        if (role === 'VIP' || role === 'Owner') return true;
        return tipe === 'sub_gudang';
    } catch (e) { return false; }
})();
(function () {
    try {
        var nama = localStorage.getItem('cabangHoki');
        if (!nama || typeof fetch !== 'function') return;
        fetch(API_BASE + '?action=get_cabang').then(function (r) { return r.json(); }).then(function (list) {
            if (!Array.isArray(list)) return;
            var row = null;
            list.forEach(function (c) { if (c.nama_cabang === nama) row = c; });
            var tipeBaru = (row && row.tipe === 'sub_gudang') ? 'sub_gudang' : 'cabang';
            localStorage.setItem('cabangTipe', tipeBaru);
            // Tipe berubah dibanding yang dipakai halaman ini -> muat ulang sekali agar menu menyesuaikan
            if (!HOKI_SUB_GUDANG && tipeBaru === 'sub_gudang') location.reload();
        }).catch(function () {});
    } catch (e) {}
})();
document.addEventListener('DOMContentLoaded', function () {
    if (HOKI_SUB_GUDANG) return;
    var links = document.querySelectorAll('a[href="restock.html"]');
    for (var i = 0; i < links.length; i++) links[i].parentNode.removeChild(links[i]);
});

// Helper function agar tidak perlu ubah semua fetch secara manual
function apiUrl(action) {
    return `${API_BASE}?action=${action}`;
}

// ── Versi Aplikasi (satu-satunya sumber kebenaran) ─────────────
// Ganti nilai ini setiap ada rilis baru - seluruh halaman (sidebar, footer,
// pesan WA, PDF/print) otomatis ikut karena semuanya narik dari sini.
// Aturan penomoran:
//   - Perubahan kecil / perbaikan bug -> naikkan angka BELAKANG titik
//     contoh: V4.7 -> V4.8
//   - Perubahan besar (fitur baru, dsb) -> naikkan angka DEPAN titik
//     contoh: V4.8 -> V5.0
const APP_VERSION = 'V7.1';

// Terapkan APP_VERSION ke semua elemen bertanda class .app-ver / .app-ver-lower,
// dan ke <img> yang alt-nya berisi versi (ditandai data-alt-template dengan
// token {VER} yang akan diganti APP_VERSION).
function applyAppVersion() {
    document.querySelectorAll('.app-ver').forEach(function (el) {
        el.textContent = APP_VERSION;
    });
    document.querySelectorAll('.app-ver-lower').forEach(function (el) {
        el.textContent = APP_VERSION.toLowerCase();
    });
    document.querySelectorAll('[data-alt-template]').forEach(function (el) {
        el.alt = el.getAttribute('data-alt-template').replace('{VER}', APP_VERSION);
    });
}
document.addEventListener('DOMContentLoaded', applyAppVersion);

// ── Buka link WhatsApp (kirim laporan/struk/slip) ──────────────────
// BUG: sejak app ini bisa di-install ke Home Screen iPhone (mode "standalone"),
// window.open(url,'_blank') diam saja tanpa efek apapun kalau dipanggil dari
// dalam app yang sudah di-install - ini keterbatasan WebKit/Safari yang memang
// sengaja menonaktifkan buka tab baru di luar app Safari biasa (bukan bug di
// kode kita). Makanya tombol "Kirim ke WA" terasa "gak bisa" khusus buat user
// yang sudah nge-install app-nya ke layar utama, padahal di browser tab biasa
// baik-baik saja. Solusi: kalau lagi jalan sebagai app standalone, pindah pakai
// window.location.href (tetap bisa buka app WhatsApp/WhatsApp Web di tab yang
// sama) - kalau masih di tab browser biasa, tetap window.open supaya halaman
// asal tidak ikut hilang.
function bukaLinkWA(url) {
    const isStandalone = (window.matchMedia && window.matchMedia('(display-mode: standalone)').matches)
        || window.navigator.standalone === true;
    if (isStandalone) {
        window.location.href = url;
    } else {
        window.open(url, '_blank');
    }
}

// ── Buka SSO PT Marajo Barokah (dipakai sidebar & menu "Lainnya") ─────
function bukaMarajo() {
    const u = encodeURIComponent((currentUser && currentUser.user) || '');
    const t = encodeURIComponent(localStorage.getItem('sessionToken') || '');
    window.open(`https://marajo.pos-hokidimsum.com/sso.php?u=${u}&t=${t}`, '_blank');
}
