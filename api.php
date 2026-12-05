<?php
ob_start();
error_reporting(E_ALL);
ini_set('display_errors', '0');
date_default_timezone_set('Asia/Jakarta');
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

$input  = json_decode(file_get_contents('php://input'), true);
$action = $_GET['action'] ?? '';

// ── AUTO DETECT: DEV atau PRODUCTION ──────────────────
$host  = $_SERVER['HTTP_HOST'] ?? '';
// Cek environment - dev jika tidak ada dot di host (localhost, 127.0.0.1, dll)
// atau jika file dev.flag ada di folder
$isDev = (
    $host === 'localhost' || 
    $host === '127.0.0.1' || 
    substr($host, 0, 8) === '192.168.' ||
    strpos($host, 'localhost') !== false ||
    strpos($host, ':') !== false ||
    file_exists(__DIR__ . '/dev.flag')
);

// Semua action sekarang langsung ke database (production DB sudah di-import ke XAMPP lokal)
// Dev dummy data block di-skip karena sudah tidak diperlukan lagi
if (false) {
    // ── MODE DEV: gunakan dummy data ──────────────────
    $dummyUsers = [
        ['id'=>1,'user'=>'admin',  'pass'=>'admin',  'role'=>'VIP',          'cabang'=>'Semua',                       'fullName'=>'Administrator'],
        ['id'=>2,'user'=>'owner',  'pass'=>'owner',  'role'=>'Owner',        'cabang'=>'Semua',                       'fullName'=>'Owner Hoki'],
        ['id'=>3,'user'=>'spv1',   'pass'=>'spv1',   'role'=>'SPV',          'cabang'=>'Pusat',                       'fullName'=>'Supervisor Pusat'],
        ['id'=>4,'user'=>'senior', 'pass'=>'senior', 'role'=>'Senior Staff', 'cabang'=>'Pusat,Cabang A',              'fullName'=>'Senior Staff'],
        ['id'=>5,'user'=>'staff1', 'pass'=>'staff1', 'role'=>'Staff',        'cabang'=>'Pusat,Cabang A,Cabang B',     'fullName'=>'Staff Kasir'],
    ];

    switch ($action) {
        case 'login':
            $u = $input['user'] ?? '';
            $p = $input['pass'] ?? '';
            $found = null;
            foreach ($dummyUsers as $user) {
                if (strtolower($user['user']) === strtolower($u) && $user['pass'] === $p) { $found = $user; break; }
            }
            if ($found) {
                echo json_encode(['status'=>'success','user'=>['user'=>$found['user'],'fullName'=>$found['fullName'],'role'=>$found['role'],'cabang'=>$found['cabang']],'token'=>bin2hex(random_bytes(32))]);
            } else {
                echo json_encode(['status'=>'error','message'=>'Username atau Password salah!']);
            }
            break;
        case 'check_session':
            echo json_encode(['valid'=>true]);
            break;
        case 'get_cabang': case 'get_branches':
            echo json_encode([['id'=>1,'nama_cabang'=>'Pusat'],['id'=>2,'nama_cabang'=>'Cabang A'],['id'=>3,'nama_cabang'=>'Cabang B']]);
            break;
        case 'get_produk':
            echo json_encode([
                ['id'=>1,'sku'=>'DMS','nama'=>'Dimsum Ayam',  'harga'=>15000,'hpp'=>8000,'dimsumPcs'=>4,'aluTrayPcs'=>2,'urutan'=>1],
                ['id'=>2,'sku'=>'SIW','nama'=>'Siomay',       'harga'=>15000,'hpp'=>7000,'dimsumPcs'=>4,'aluTrayPcs'=>2,'urutan'=>2],
                ['id'=>3,'sku'=>'HAK','nama'=>'Hakau',        'harga'=>18000,'hpp'=>9000,'dimsumPcs'=>3,'aluTrayPcs'=>2,'urutan'=>3],
                ['id'=>4,'sku'=>'CSP','nama'=>'Ceker Spesial','harga'=>20000,'hpp'=>0,   'dimsumPcs'=>2,'aluTrayPcs'=>1,'urutan'=>4],
                ['id'=>5,'sku'=>'NAS','nama'=>'Nasi Putih',   'harga'=>5000, 'hpp'=>0,   'dimsumPcs'=>0,'aluTrayPcs'=>0,'urutan'=>5],
            ]);
            break;
        case 'get_history':
            // Cek filter opsional untuk optimasi performa load data
            $tglMulai = isset($_GET['tgl_mulai']) ? $conn->real_escape_string($_GET['tgl_mulai']) : '';
            $tglSelesai = isset($_GET['tgl_selesai']) ? $conn->real_escape_string($_GET['tgl_selesai']) : '';
            $cab = isset($_GET['cabang']) ? $conn->real_escape_string($_GET['cabang']) : '';

            $where = [];
            if ($tglMulai) {
                $where[] = "waktu >= '{$tglMulai} 00:00:00'";
            }
            if ($tglSelesai) {
                $where[] = "waktu <= '{$tglSelesai} 23:59:59'";
            }
            if ($cab && strtolower($cab) !== 'semua') {
                $where[] = "LOWER(cabang) = LOWER('$cab')";
            }

            $whereClause = count($where) > 0 ? "WHERE " . implode(" AND ", $where) : "";
            
            // Pengurutan waktu diserahkan langsung ke database agar browser tidak lag
            // Menggunakan LIMIT jika tidak ada filter agar pemuatan awal instan
            $limitClause = ($tglMulai || $tglSelesai) ? "" : "LIMIT 300";

            $res = $conn->query("SELECT id, waktu, cabang, petugas, total, metode, items_json FROM transaksi $whereClause ORDER BY waktu DESC, id DESC $limitClause");
            echo json_encode($res ? $res->fetch_all(MYSQLI_ASSOC) : []);
            break;
        case 'get_users':
            echo json_encode(array_map(fn($u) => ['id'=>$u['id'],'username'=>$u['user'],'password'=>$u['pass'],'role'=>$u['role'],'cabang'=>$u['cabang'],'fullName'=>$u['fullName'],'docs_json'=>'{}'], $dummyUsers));
            break;
        case 'get_master_stok':
            echo json_encode([['id'=>1,'nama_item'=>'Tepung'],['id'=>2,'nama_item'=>'Ayam'],['id'=>3,'nama_item'=>'Udang'],['id'=>4,'nama_item'=>'Minyak'],['id'=>5,'nama_item'=>'Bumbu']]);
            break;
        case 'get_roles':
            echo json_encode([['id'=>1,'nama_role'=>'VIP'],['id'=>2,'nama_role'=>'Owner'],['id'=>3,'nama_role'=>'SPV'],['id'=>4,'nama_role'=>'Senior Staff'],['id'=>5,'nama_role'=>'Staff']]);
            break;
        case 'get_omset_harian':
            echo json_encode(['total'=>33000,'jumlah'=>2]);
            break;
        case 'get_bahan_baku':
            echo json_encode([
                ['id'=>1,'nama'=>'Mentai','harga'=>50000,'banyak'=>1000,'satuan'=>'gr','harga_satuan'=>50],
                ['id'=>2,'nama'=>'Ayam','harga'=>30000,'banyak'=>500,'satuan'=>'gr','harga_satuan'=>60],
                ['id'=>3,'nama'=>'Tepung','harga'=>10000,'banyak'=>1000,'satuan'=>'gr','harga_satuan'=>10],
                ['id'=>4,'nama'=>'Tray Aluminium','harga'=>25000,'banyak'=>100,'satuan'=>'pcs','harga_satuan'=>250],
            ]);
            break;
        case 'get_hpp_produk':
            echo json_encode([
                ['id'=>1,'nama_produk'=>'Dimsum Ayam','sku'=>'DMS','harga_pokok'=>8000,'detail_json'=>'[{"bahan_id":2,"nama":"Ayam","qty":100,"satuan":"gr","harga_satuan":60,"subtotal":6000},{"bahan_id":3,"nama":"Tepung","qty":50,"satuan":"gr","harga_satuan":10,"subtotal":500}]'],
                ['id'=>2,'nama_produk'=>'Hakau','sku'=>'HAK','harga_pokok'=>9000,'detail_json'=>'[{"bahan_id":1,"nama":"Mentai","qty":100,"satuan":"gr","harga_satuan":50,"subtotal":5000}]'],
            ]);
            break;
        case 'get_warehouse_stok':
            echo json_encode([]);
            break;
        case 'save_warehouse_stok':
            echo json_encode(['status'=>'success']);
            break;
        case 'get_warehouse_ledger':
            $sku = $_GET['sku'] ?? 'DMS';
            echo json_encode([
                ['tgl'=>date('Y-m-d'),'stok_awal'=>100,'masuk'=>50,'keluar'=>30,'sisa'=>120],
                ['tgl'=>date('Y-m-d',strtotime('-1 day')),'stok_awal'=>80,'masuk'=>50,'keluar'=>30,'sisa'=>100],
                ['tgl'=>date('Y-m-d',strtotime('-2 days')),'stok_awal'=>0,'masuk'=>80,'keluar'=>0,'sisa'=>80],
            ]);
            break;
        case 'save_warehouse_masuk':
            echo json_encode(['status'=>'success']);
            break;
        case 'save_bahan_baku': case 'del_bahan_baku':
        case 'save_hpp_produk': case 'del_hpp_produk':
            echo json_encode(['status'=>'success']);
            break;
        case 'save_produk': case 'del_produk': case 'update_urutan':
        case 'save_transaksi': case 'del_transaksi': case 'clear_history':
        case 'save_user': case 'del_user':
        case 'save_cabang': case 'del_cabang':
        case 'save_role': case 'del_role':
        case 'save_master_stok': case 'del_master_stok':
        case 'get_laporan_stok': case 'save_laporan_stok': case 'del_laporan_stok':
        case 'get_laporan_restock': case 'save_laporan_restock': case 'del_laporan_restock':
        case 'get_kas_jenis': case 'save_kas_jenis': case 'del_kas_jenis':
        case 'get_kas_data': case 'save_kas_data': case 'del_kas_data':
        case 'get_laporan_history': case 'save_laporan': case 'del_laporan':
            echo json_encode(['status'=>'success']);
            break;
        default:
            echo json_encode(['status'=>'error','message'=>"Action '$action' tidak dikenali (dev mode)."]);
    }
    exit();
}

// ── MODE PRODUCTION & DEVELOPMENT DATABASE CONNECTION ──
$conn = null;
if ($isDev) {
    // Koneksi khusus untuk XAMPP Lokal setelah import database production
    try {
        $conn = @new mysqli("localhost", "root", "", "u173485424_hoki");
    } catch (Exception $e) {
        $conn = null;
    }
} else {
    // Koneksi asli Hosting Production (Live)
    try {
        $conn = @new mysqli("localhost", "u173485424_kurniarp", "Alpukat19#", "u173485424_hoki");
    } catch (Exception $e) {
        $conn = null;
    }
}

if (!$conn || $conn->connect_error) {
    ob_end_clean();
    die(json_encode(["status" => "error", "message" => "Koneksi database gagal: " . ($conn ? $conn->connect_error : "Server mati")]));
}

$conn->query("SET time_zone = '+07:00'");
$conn->set_charset("utf8mb4");

require_once __DIR__ . '/includes/db_order.php';
require_once __DIR__ . '/includes/order_transaksi_sync.php';

// ── AUTO-CREATE ESSENTIAL TABLES ──────────────────────
$conn->query("CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) UNIQUE,
    password VARCHAR(255) DEFAULT '',
    role VARCHAR(50) DEFAULT 'Staff',
    fullName VARCHAR(200) DEFAULT '',
    cabang VARCHAR(255) DEFAULT '',
    docs_json TEXT,
    session_token VARCHAR(255) DEFAULT ''
)");

// Tanggal gabung karyawan (dasar program bonus tahunan). NULL = belum diisi.
$chkTglGabung = $conn->query("SHOW COLUMNS FROM users LIKE 'tgl_gabung'");
if ($chkTglGabung && $chkTglGabung->num_rows === 0) {
    $conn->query("ALTER TABLE users ADD COLUMN tgl_gabung DATE NULL DEFAULT NULL");
}

// Seed default users jika masih kosong
$checkUsers = $conn->query("SELECT COUNT(*) as count FROM users");
$row = $checkUsers ? $checkUsers->fetch_assoc() : ['count' => 0];
if ((int)$row['count'] === 0) {
    $conn->query("INSERT INTO users (username, password, role, fullName, cabang) VALUES 
        ('admin', 'admin', 'VIP', 'Administrator', 'Semua'),
        ('owner', 'owner', 'Owner', 'Owner Hoki', 'Semua'),
        ('spv1', 'spv1', 'SPV', 'Supervisor Pusat', 'Pusat'),
        ('senior', 'senior', 'Senior Staff', 'Senior Staff', 'Pusat,Cabang A'),
        ('staff1', 'staff1', 'Staff', 'Staff Kasir', 'Pusat,Cabang A,Cabang B')");
} else {
    // Kembalikan update nama asli (untuk mendeteksi nama asli dari manajemen user)
    $conn->query("UPDATE users SET fullName = 'Supervisor Pusat' WHERE username = 'spv1' AND fullName = 'Dwi Hartono'");
    $conn->query("UPDATE users SET fullName = 'Senior Staff' WHERE username = 'senior' AND fullName = 'Agus Prayogo'");
    $conn->query("UPDATE users SET fullName = 'Staff Kasir' WHERE username = 'staff1' AND fullName = 'Budi Santoso'");
}
$conn->query("CREATE TABLE IF NOT EXISTS produk (
    id INT AUTO_INCREMENT PRIMARY KEY,
    sku VARCHAR(20) DEFAULT '',
    nama VARCHAR(150) DEFAULT '',
    harga INT DEFAULT 0,
    hpp INT DEFAULT 0,
    dimsumPcs INT DEFAULT 0,
    aluTrayPcs INT DEFAULT 0,
    urutan INT DEFAULT 0
)");
$conn->query("CREATE TABLE IF NOT EXISTS transaksi (
    id INT AUTO_INCREMENT PRIMARY KEY,
    waktu TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    cabang VARCHAR(100) DEFAULT '',
    petugas VARCHAR(100) DEFAULT '',
    total BIGINT DEFAULT 0,
    metode VARCHAR(50) DEFAULT 'CASH',
    items_json TEXT
)");

$conn->query("CREATE TABLE IF NOT EXISTS logs_login (
    id INT AUTO_INCREMENT PRIMARY KEY,
    waktu TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    username VARCHAR(100) NOT NULL DEFAULT '',
    role VARCHAR(50) NOT NULL DEFAULT '',
    cabang VARCHAR(100) NOT NULL DEFAULT ''
)");
// ── Info IP/perangkat/lokasi per login (log lama otomatis NULL -> tampil '-' di UI) ──
$checkColLogIp = $conn->query("SHOW COLUMNS FROM logs_login LIKE 'ip'");
if ($checkColLogIp && $checkColLogIp->num_rows === 0) {
    $conn->query("ALTER TABLE logs_login ADD COLUMN ip VARCHAR(45) NULL");
}
$checkColLogDevice = $conn->query("SHOW COLUMNS FROM logs_login LIKE 'device'");
if ($checkColLogDevice && $checkColLogDevice->num_rows === 0) {
    $conn->query("ALTER TABLE logs_login ADD COLUMN device VARCHAR(150) NULL");
}
$checkColLogLocation = $conn->query("SHOW COLUMNS FROM logs_login LIKE 'location'");
if ($checkColLogLocation && $checkColLogLocation->num_rows === 0) {
    $conn->query("ALTER TABLE logs_login ADD COLUMN location VARCHAR(150) NULL");
}
// GPS presisi dari browser - wajib di alur login normal sekarang (index.html memblok
// login kalau ditolak), tapi kolom tetap NULL-able buat data lama & kasus tak terduga.
// Kolom "location" (hasil IP-geolocation) tetap diisi sebagai fallback, tidak dihapus -
// lihat action add_log.
$checkColLogGpsLat = $conn->query("SHOW COLUMNS FROM logs_login LIKE 'gps_lat'");
if ($checkColLogGpsLat && $checkColLogGpsLat->num_rows === 0) {
    $conn->query("ALTER TABLE logs_login ADD COLUMN gps_lat DECIMAL(10,7) NULL");
}
$checkColLogGpsLng = $conn->query("SHOW COLUMNS FROM logs_login LIKE 'gps_lng'");
if ($checkColLogGpsLng && $checkColLogGpsLng->num_rows === 0) {
    $conn->query("ALTER TABLE logs_login ADD COLUMN gps_lng DECIMAL(10,7) NULL");
}
$conn->query("CREATE TABLE IF NOT EXISTS hoki_cabang (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama_cabang VARCHAR(100) UNIQUE
)");
// Struktur lokasi: tipe 'cabang' (outlet) atau 'sub_gudang' (mis. Pekapuran); cabang punya induk
// = id sub-gudang tempat mereka mengambil stok. Gudang Utama bukan baris di tabel ini (satu, tetap).
$chkTipeCabang = $conn->query("SHOW COLUMNS FROM hoki_cabang LIKE 'tipe'");
if ($chkTipeCabang && $chkTipeCabang->num_rows === 0) {
    $conn->query("ALTER TABLE hoki_cabang ADD COLUMN tipe VARCHAR(20) NOT NULL DEFAULT 'cabang'");
    $conn->query("ALTER TABLE hoki_cabang ADD COLUMN induk_id INT NULL DEFAULT NULL");
    // Seed sekali (hanya saat kolom baru dibuat): Pekapuran = sub-gudang, cabang lain ikut Pekapuran.
    $rowPkp = $conn->query("SELECT id FROM hoki_cabang WHERE LOWER(nama_cabang)='pekapuran' LIMIT 1");
    $pkp = $rowPkp ? $rowPkp->fetch_assoc() : null;
    if ($pkp) {
        $pkpId = (int)$pkp['id'];
        $conn->query("UPDATE hoki_cabang SET tipe='sub_gudang' WHERE id=$pkpId");
        $conn->query("UPDATE hoki_cabang SET induk_id=$pkpId WHERE id<>$pkpId");
    }
}
$conn->query("CREATE TABLE IF NOT EXISTS hoki_roles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama_role VARCHAR(100) UNIQUE
)");
$conn->query("CREATE TABLE IF NOT EXISTS bahan_baku (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(150) DEFAULT '',
    harga FLOAT DEFAULT 0,
    banyak FLOAT DEFAULT 0,
    satuan VARCHAR(20) DEFAULT 'gr',
    harga_satuan FLOAT DEFAULT 0
)");
$checkColStokHarian = $conn->query("SHOW COLUMNS FROM bahan_baku LIKE 'is_stok_harian'");
if ($checkColStokHarian && $checkColStokHarian->num_rows === 0) {
    $conn->query("ALTER TABLE bahan_baku ADD COLUMN is_stok_harian TINYINT(1) DEFAULT 0");
    // Backfill: 2 item yg sebelumnya hardcode di laporan_staff.html, supaya audit stok harian
    // tidak mendadak kosong begitu daftar audit pindah ke sini.
    $conn->query("UPDATE bahan_baku SET is_stok_harian = 1 WHERE nama IN ('Dimsum Shaomai', 'Alu Tray AX-350')");
}
// Penanda "Dimsum": barang ini dikembalikan ke sub-gudang tiap habis tutup, jadi tidak ditampilkan
// sebagai stok cabang di Warehouse > Cabang. Backfill sekali: nama mengandung "dimsum".
$checkColDimsum = $conn->query("SHOW COLUMNS FROM bahan_baku LIKE 'is_dimsum'");
if ($checkColDimsum && $checkColDimsum->num_rows === 0) {
    $conn->query("ALTER TABLE bahan_baku ADD COLUMN is_dimsum TINYINT(1) DEFAULT 0");
    $conn->query("UPDATE bahan_baku SET is_dimsum = 1 WHERE LOWER(nama) LIKE '%dimsum%'");
}
// Model "Awal" sub-gudang per bahan baku:
//   manual = tidak dihitung otomatis (Laku cabang tetap mengurangi sub-gudang, seperti dulu)
//   ambil  = sub-gudang DIKURANGI saat cabang mengambil stok (Stok Harian)
//   laku   = seperti Dimsum: pengambilan tidak mengurangi, Awal sub-gudang dikurangi Laku seluruh cabang
// is_dimsum disinkronkan = (model_awal = 'laku') supaya kode lama tetap jalan.
$chkModelAwal = $conn->query("SHOW COLUMNS FROM bahan_baku LIKE 'model_awal'");
if ($chkModelAwal && $chkModelAwal->num_rows === 0) {
    $conn->query("ALTER TABLE bahan_baku ADD COLUMN model_awal VARCHAR(10) NOT NULL DEFAULT 'manual'");
    $conn->query("UPDATE bahan_baku SET model_awal='laku' WHERE is_dimsum=1");
    $conn->query("UPDATE bahan_baku SET model_awal='ambil' WHERE is_dimsum=0 AND is_stok_harian=1");
}
$conn->query("CREATE TABLE IF NOT EXISTS hpp_produk (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama_produk VARCHAR(150) DEFAULT '',
    sku VARCHAR(20) DEFAULT '',
    harga_pokok FLOAT DEFAULT 0
)");
$conn->query("CREATE TABLE IF NOT EXISTS hpp_produk_detail (
    id INT AUTO_INCREMENT PRIMARY KEY,
    hpp_id INT DEFAULT 0,
    bahan_id INT DEFAULT 0,
    qty FLOAT DEFAULT 0,
    subtotal FLOAT DEFAULT 0
)");
$conn->query("CREATE TABLE IF NOT EXISTS hoki_kas_jenis (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama_jenis VARCHAR(100) UNIQUE
)");
$conn->query("CREATE TABLE IF NOT EXISTS hoki_kas_data (
    id INT AUTO_INCREMENT PRIMARY KEY,
    waktu TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    user VARCHAR(100) DEFAULT '',
    jenis VARCHAR(100) DEFAULT '',
    nama VARCHAR(200) DEFAULT '',
    qty INT DEFAULT 1,
    mode VARCHAR(20) DEFAULT '',
    nominal BIGINT DEFAULT 0,
    ket TEXT,
    cabang VARCHAR(100) DEFAULT ''
)");
// Koreksi: kolom kategori terpisah di hoki_kas_data (sempat ditambahkan di iterasi
// sebelumnya) di-drop lagi - kategori transaksi kas (IN/BO/BM) sudah cukup terbaca dari
// prefix pada kolom jenis yang sudah ada (mis. "BO - Bahan Baku"), tidak perlu kolom baru.
// DROP idempotent (aman dijalankan ulang), tidak menyentuh baris/kolom lain sama sekali.
$checkColKasKategori = $conn->query("SHOW COLUMNS FROM hoki_kas_data LIKE 'kategori'");
if ($checkColKasKategori && $checkColKasKategori->num_rows > 0) {
    $conn->query("ALTER TABLE hoki_kas_data DROP COLUMN kategori");
}
$conn->query("CREATE TABLE IF NOT EXISTS laporan_settlement (
    id INT AUTO_INCREMENT PRIMARY KEY,
    waktu TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    report_id VARCHAR(100) UNIQUE,
    petugas VARCHAR(100) DEFAULT '',
    cabang VARCHAR(100) DEFAULT '',
    metode_json TEXT,
    audit_json TEXT,
    pengeluaran_json TEXT,
    grand_total BIGINT DEFAULT 0
)");
$conn->query("ALTER TABLE laporan_settlement ADD COLUMN IF NOT EXISTS waktu TIMESTAMP DEFAULT CURRENT_TIMESTAMP");
$conn->query("CREATE TABLE IF NOT EXISTS stok_master (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama_item VARCHAR(150) UNIQUE
)");
// Hubungan barang Stok Harian -> Bahan Baku (nama di keduanya sering beda, mis. "Alu Tray Mentai + Tutup"
// vs "Alu Tray AX-350"). Dipakai Laporan Penjualan utk menambah stok yang diambil ke kolom Awal.
$chkMasterBahan = $conn->query("SHOW COLUMNS FROM stok_master LIKE 'bahan_id'");
if ($chkMasterBahan && $chkMasterBahan->num_rows === 0) {
    $conn->query("ALTER TABLE stok_master ADD COLUMN bahan_id INT NULL DEFAULT NULL");
    // Sekali saja: hubungkan otomatis yang namanya sama persis (tanpa beda huruf besar/kecil)
    $conn->query("UPDATE stok_master m INNER JOIN bahan_baku b ON LOWER(TRIM(b.nama)) = LOWER(TRIM(m.nama_item)) SET m.bahan_id = b.id");
}
// Koreksi stok CABANG manual (tambah / kurangi). qty bertanda: + tambah, - kurangi. Setiap baris
// dicerminkan ke warehouse_ledger (ledger_id) supaya tercatat di sub-gudang utk bahan baku tsb.
$conn->query("CREATE TABLE IF NOT EXISTS stok_cabang_manual (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tgl DATE NOT NULL,
    cabang VARCHAR(100) NOT NULL,
    bahan_id INT NOT NULL,
    qty FLOAT NOT NULL,
    catatan VARCHAR(255) DEFAULT '',
    petugas VARCHAR(100) DEFAULT '',
    ledger_id INT NULL,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_cab_bahan (cabang, bahan_id),
    INDEX idx_tgl (tgl)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

// Total koreksi manual per bahan_id utk satu cabang yang berlaku SESUDAH laporan penjualan terakhir
// ($lapWaktu = waktu laporan; null = belum ada laporan -> semua), s/d tanggal $sampai (opsional).
// Aturan: tgl > tanggal laporan, atau tgl sama tapi dibuat setelah jam laporan disimpan.
function hokiManualCabang($conn, $cbEsc, $lapWaktu, $sampai = null) {
    $where = "cabang='$cbEsc'";
    if ($lapWaktu) {
        $lw = $conn->real_escape_string($lapWaktu);
        $where .= " AND (tgl > DATE('$lw') OR (tgl = DATE('$lw') AND created_at > '$lw'))";
    }
    if ($sampai && preg_match('/^\d{4}-\d{2}-\d{2}$/', $sampai)) { $where .= " AND tgl <= '$sampai'"; }
    $out = [];
    $r = $conn->query("SELECT bahan_id, SUM(qty) AS s FROM stok_cabang_manual WHERE $where GROUP BY bahan_id");
    while ($r && $row = $r->fetch_assoc()) { $out[(int)$row['bahan_id']] = (float)$row['s']; }
    return $out;
}

// Tipe lokasi dari nama ('cabang' / 'sub_gudang'); null = nama tidak terdaftar di hoki_cabang.
function hokiTipeLokasi($conn, $nama) {
    $st = $conn->prepare("SELECT tipe FROM hoki_cabang WHERE nama_cabang = ? LIMIT 1");
    $st->bind_param('s', $nama);
    $st->execute();
    $row = $st->get_result()->fetch_assoc();
    return $row ? $row['tipe'] : null;
}

// Pengambilan stok oleh CABANG dari sub-gudang (Stok Harian) -> KELUAR di sub-gudang (warehouse_ledger),
// hanya bahan baku ber-model 'ambil' (model 'laku'/Dimsum dikurangi lewat Laku; 'manual' tidak otomatis).
// Idempoten per laporan stok: baris lama laporan yg sama dihapus dulu (dibatasi ke cabang + pola persis
// "(report_id)", dan report_id wajib valid - jangan sampai LIKE '%%' menghapus semua ledger).
// $items = null -> hanya hapus (dipakai saat laporan stok dihapus).
function hokiSinkronLedgerAmbil($conn, $rid, $cbRaw, $items, $tgl) {
    if (strlen($rid) < 5 || trim($cbRaw) === '') { return; }
    $del = $conn->prepare("DELETE FROM warehouse_ledger WHERE cabang = ? AND catatan LIKE CONCAT('%(', ?, ')%')");
    $del->bind_param('ss', $cbRaw, $rid);
    $del->execute();
    if ($items === null || hokiTipeLokasi($conn, $cbRaw) !== 'cabang') { return; }

    $map = [];
    $rm = $conn->query("SELECT nama_item, bahan_id FROM stok_master WHERE bahan_id IS NOT NULL");
    while ($rm && $r = $rm->fetch_assoc()) { $map[strtolower(trim($r['nama_item']))] = (int)$r['bahan_id']; }
    $perBahan = [];
    foreach ((array)$items as $it) {
        $bid = $map[strtolower(trim($it['item'] ?? ''))] ?? 0;
        $q = (float)($it['qty'] ?? 0);
        if ($bid > 0 && $q > 0) { $perBahan[$bid] = ($perBahan[$bid] ?? 0) + $q; }
    }
    foreach ($perBahan as $bid => $q) {
        $rb = $conn->query("SELECT nama, satuan, model_awal FROM bahan_baku WHERE id=" . (int)$bid);
        $bb = $rb ? $rb->fetch_assoc() : null;
        if (!$bb || $bb['model_awal'] !== 'ambil') { continue; }
        $sku = $conn->real_escape_string($bb['satuan'] ? "{$bb['nama']} ({$bb['satuan']})" : $bb['nama']);
        $cbE = $conn->real_escape_string($cbRaw);
        $ket = $conn->real_escape_string("Diambil cabang $cbRaw, Laporan Stok ($rid)");
        $conn->query("INSERT INTO warehouse_ledger (tgl, sku, bahan_id, masuk, keluar, cabang, catatan)
                      VALUES ('$tgl', '$sku', " . (int)$bid . ", 0, $q, '$cbE', '$ket')");
    }
}

// Barang Stok Harian yang isiannya di Input Laporan (sub-gudang) AUTO (terkunci utk staff) atau manual (hitung fisik).
$chkAutoIsi = $conn->query("SHOW COLUMNS FROM stok_master LIKE 'auto_isi'");
if ($chkAutoIsi && $chkAutoIsi->num_rows === 0) {
    $conn->query("ALTER TABLE stok_master ADD COLUMN auto_isi TINYINT(1) NOT NULL DEFAULT 0");
    // Awal: barang yang sudah terhubung ke bahan baku audit = auto
    $conn->query("UPDATE stok_master m INNER JOIN bahan_baku b ON b.id = m.bahan_id AND b.is_stok_harian = 1 SET m.auto_isi = 1");
}
$conn->query("CREATE TABLE IF NOT EXISTS stok_history (
    id INT AUTO_INCREMENT PRIMARY KEY,
    waktu TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    report_id VARCHAR(100) DEFAULT '',
    petugas VARCHAR(100) DEFAULT '',
    cabang VARCHAR(100) DEFAULT '',
    items_json TEXT
)");
// ── Fix bug: save_laporan_stok dulu selalu INSERT (edit laporan bikin duplikat report_id).
// Bersihkan duplikat lama (sisakan baris terbaru per report_id) sebelum tambah unique key.
$conn->query("DELETE t1 FROM stok_history t1 INNER JOIN stok_history t2
              WHERE t1.report_id = t2.report_id AND t1.id < t2.id");
$idxStokHistory = $conn->query("SHOW INDEX FROM stok_history WHERE Key_name = 'uq_report_id'");
if ($idxStokHistory && $idxStokHistory->num_rows === 0) {
    $conn->query("ALTER TABLE stok_history ADD UNIQUE KEY uq_report_id (report_id)");
}
$conn->query("CREATE TABLE IF NOT EXISTS restock_history (
    id INT AUTO_INCREMENT PRIMARY KEY,
    waktu TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    report_id VARCHAR(100) DEFAULT '',
    waktu_teks VARCHAR(100) DEFAULT '',
    petugas VARCHAR(100) DEFAULT '',
    cabang VARCHAR(100) DEFAULT '',
    items_json TEXT
)");
$conn->query("CREATE TABLE IF NOT EXISTS warehouse_stok (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tgl DATE NOT NULL,
    bahan_id INT NOT NULL,
    stok_awal FLOAT DEFAULT 0,
    stok_masuk FLOAT DEFAULT 0,
    UNIQUE KEY uq_wh (tgl, bahan_id)
)");
$conn->query("CREATE TABLE IF NOT EXISTS warehouse_ledger (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tgl DATE NOT NULL,
    sku VARCHAR(50) NOT NULL,
    masuk FLOAT DEFAULT 0,
    keluar FLOAT DEFAULT 0,
    cabang VARCHAR(100) DEFAULT '',
    catatan VARCHAR(255) DEFAULT '',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

// Tambahkan kolom keluar & cabang jika belum ada (untuk database yang sudah ada sebelumnya)
$checkKeluar = $conn->query("SHOW COLUMNS FROM warehouse_ledger LIKE 'keluar'");
if ($checkKeluar && $checkKeluar->num_rows === 0) {
    $conn->query("ALTER TABLE warehouse_ledger ADD COLUMN keluar FLOAT DEFAULT 0 AFTER masuk");
}
$checkCabang = $conn->query("SHOW COLUMNS FROM warehouse_ledger LIKE 'cabang'");
if ($checkCabang && $checkCabang->num_rows === 0) {
    $conn->query("ALTER TABLE warehouse_ledger ADD COLUMN cabang VARCHAR(100) DEFAULT '' AFTER keluar");
}
// bahan_id: identity key baru ke bahan_baku.id (nullable, tanpa FK constraint - project ini
// belum pakai FK di tabel lain). Kolom 'sku' tetap dipertahankan sbg snapshot teks display/
// histori saja, TIDAK lagi dipakai utk matching/grouping antar baris ke depannya - supaya
// histori satu bahan baku tidak lagi terpecah hanya gara2 variasi casing teks sku (mis.
// "Pcs" vs "pcs"), seperti yg menyebabkan duplikat card di warehouse.html.
$checkBahanId = $conn->query("SHOW COLUMNS FROM warehouse_ledger LIKE 'bahan_id'");
if ($checkBahanId && $checkBahanId->num_rows === 0) {
    $conn->query("ALTER TABLE warehouse_ledger ADD COLUMN bahan_id INT NULL AFTER sku");
    $conn->query("ALTER TABLE warehouse_ledger ADD INDEX idx_bahan_id (bahan_id)");
}

// Pencatatan MANUAL Stok Gudang - tabel TERPISAH dari warehouse_ledger (yang khusus Bahan
// Baku). Kunci = inventory_id, bukan tebakan nama. Jika barang gudang dihapus, baris
// ledger-nya ikut dihapus (lihat del_inventory).
$conn->query("CREATE TABLE IF NOT EXISTS stok_gudang_ledger (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tgl DATE NOT NULL,
    inventory_id INT NOT NULL,
    nama_barang VARCHAR(255) NOT NULL,
    masuk FLOAT DEFAULT 0,
    keluar FLOAT DEFAULT 0,
    catatan VARCHAR(255) DEFAULT '',
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_inv (inventory_id),
    INDEX idx_tgl (tgl)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

// Buat tabel inventory jika belum ada (untuk Stok Gudang / Logistik)
$conn->query("CREATE TABLE IF NOT EXISTS inventory (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama_barang VARCHAR(100) NOT NULL,
    satuan VARCHAR(50) DEFAULT 'pcs',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

$conn->query("CREATE TABLE IF NOT EXISTS hoki_salary_config (
    role_name VARCHAR(50) UNIQUE PRIMARY KEY,
    gaji_weekday INT DEFAULT 0,
    gaji_weekend INT DEFAULT 0,
    gaji_bulanan INT DEFAULT 0,
    tunjangan_jabatan INT DEFAULT 0,
    bonus_harian INT DEFAULT 0,
    bonus_mingguan INT DEFAULT 0,
    bonus_bulanan INT DEFAULT 0,
    bonus_harian_jabatan INT DEFAULT 0,
    bonus_mingguan_jabatan INT DEFAULT 0,
    bonus_bulanan_jabatan INT DEFAULT 0,
    target_omset_harian INT DEFAULT 450000,
    target_omset_mingguan INT DEFAULT 3500000,
    target_omset_bulanan_30 INT DEFAULT 15000000,
    target_omset_bulanan_31 INT DEFAULT 15500000,
    target_hadir_mingguan INT DEFAULT 5,
    target_hadir_bulanan INT DEFAULT 25
)");

$roles_default = ['Junior Staff', 'Senior Staff', 'Supervisor', 'Lead Supervisor', 'Manager Operasional', 'Finance & Accounting', 'HRD', 'Supply Chain & Logistics', 'Marketing', 'Magang'];
foreach ($roles_default as $r_def) {
    $conn->query("INSERT IGNORE INTO hoki_salary_config (role_name) VALUES ('$r_def')");
}

$conn->query("CREATE TABLE IF NOT EXISTS hoki_staff_hierarchy (
    id INT AUTO_INCREMENT PRIMARY KEY,
    atasan_username VARCHAR(100) NOT NULL,
    bawahan_username VARCHAR(100) NOT NULL,
    UNIQUE KEY uq_hierarchy (atasan_username, bawahan_username)
)");

$conn->query("CREATE TABLE IF NOT EXISTS hoki_investor_access (
    id INT AUTO_INCREMENT PRIMARY KEY,
    investor_username VARCHAR(100) NOT NULL,
    nama_cabang VARCHAR(100) NOT NULL,
    persentase_bagi_hasil FLOAT DEFAULT 0,
    UNIQUE KEY uq_inv_cb (investor_username, nama_cabang)
)");

$conn->query("INSERT IGNORE INTO hoki_roles (nama_role) VALUES ('Investor')");

$conn->query("CREATE TABLE IF NOT EXISTS hoki_profit_sharing_history (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tanggal_rekam DATE NOT NULL,
    bulan_tahun VARCHAR(50) NOT NULL,
    investor_username VARCHAR(100) NOT NULL,
    cabang TEXT,
    omset BIGINT DEFAULT 0,
    laba_kotor BIGINT DEFAULT 0,
    dana_operasional BIGINT DEFAULT 0,
    hak_investor BIGINT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

// ── Tabel Pelanggan (Member) ──
$conn->query("CREATE TABLE IF NOT EXISTS hoki_pelanggan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(150) NOT NULL DEFAULT '',
    telepon VARCHAR(50) UNIQUE
)");

// ── Tambah kolom pelanggan ke tabel transaksi secara aman ──
$checkCol1 = $conn->query("SHOW COLUMNS FROM transaksi LIKE 'pelanggan_nama'");
if ($checkCol1 && $checkCol1->num_rows === 0) {
    $conn->query("ALTER TABLE transaksi ADD COLUMN pelanggan_nama VARCHAR(150) DEFAULT 'No Cust'");
}

$checkCol2 = $conn->query("SHOW COLUMNS FROM transaksi LIKE 'pelanggan_telepon'");
if ($checkCol2 && $checkCol2->num_rows === 0) {
    $conn->query("ALTER TABLE transaksi ADD COLUMN pelanggan_telepon VARCHAR(50) DEFAULT ''");
}

// ── Migrasi data lama dari 'Umum / Non Member' menjadi 'No Cust' ──
$conn->query("UPDATE transaksi SET pelanggan_nama = 'No Cust' WHERE pelanggan_nama = 'Umum / Non Member'");

// ── Tabel Kupon/Promo ──
$conn->query("CREATE TABLE IF NOT EXISTS promo_kupon (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kode VARCHAR(50) UNIQUE NOT NULL,
    nama VARCHAR(150) NOT NULL,
    diskon_tipe ENUM('persen','nominal') NOT NULL DEFAULT 'nominal',
    diskon_nilai INT NOT NULL DEFAULT 0,
    min_belanja INT DEFAULT 0,
    kuota_harian INT NULL,
    kuota_total INT NULL,
    jam_mulai TIME NULL,
    jam_selesai TIME NULL,
    tanggal_mulai DATE NULL,
    tanggal_selesai DATE NULL,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");
$checkColDiskonMaks = $conn->query("SHOW COLUMNS FROM promo_kupon LIKE 'diskon_maks'");
if ($checkColDiskonMaks && $checkColDiskonMaks->num_rows === 0) {
    $conn->query("ALTER TABLE promo_kupon ADD COLUMN diskon_maks INT NULL");
}
$conn->query("CREATE TABLE IF NOT EXISTS promo_kupon_cabang (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kupon_id INT NOT NULL,
    cabang_nama VARCHAR(100) NOT NULL
)");
$conn->query("CREATE TABLE IF NOT EXISTS promo_kupon_produk (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kupon_id INT NOT NULL,
    produk_sku VARCHAR(20) NOT NULL
)");
$conn->query("CREATE TABLE IF NOT EXISTS promo_kupon_usage (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kupon_id INT NOT NULL,
    sumber ENUM('kasir','order_online') NOT NULL,
    cabang_nama VARCHAR(100) NOT NULL,
    referensi VARCHAR(50) DEFAULT '',
    waktu TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

$checkColDiskon = $conn->query("SHOW COLUMNS FROM transaksi LIKE 'diskon'");
if ($checkColDiskon && $checkColDiskon->num_rows === 0) {
    $conn->query("ALTER TABLE transaksi ADD COLUMN diskon BIGINT DEFAULT 0");
}
$checkColKupon = $conn->query("SHOW COLUMNS FROM transaksi LIKE 'kupon_kode'");
if ($checkColKupon && $checkColKupon->num_rows === 0) {
    $conn->query("ALTER TABLE transaksi ADD COLUMN kupon_kode VARCHAR(50) DEFAULT ''");
}

// ── Kolom tambahan produk utk Order Online (nama tampilan, deskripsi, kategori) ──
$checkColNamaDisplay = $conn->query("SHOW COLUMNS FROM produk LIKE 'nama_display'");
if ($checkColNamaDisplay && $checkColNamaDisplay->num_rows === 0) {
    $conn->query("ALTER TABLE produk ADD COLUMN nama_display VARCHAR(150) NULL");
}
$checkColDeskripsi = $conn->query("SHOW COLUMNS FROM produk LIKE 'deskripsi'");
if ($checkColDeskripsi && $checkColDeskripsi->num_rows === 0) {
    $conn->query("ALTER TABLE produk ADD COLUMN deskripsi TEXT NULL");
}
$checkColKategori = $conn->query("SHOW COLUMNS FROM produk LIKE 'kategori'");
if ($checkColKategori && $checkColKategori->num_rows === 0) {
    $conn->query("ALTER TABLE produk ADD COLUMN kategori VARCHAR(100) NULL DEFAULT 'Umum'");
}
// ── Status aktif/nonaktif menu khusus tampilan Kasir (dashboard.html) ──
// DEFAULT 1 supaya produk lama otomatis tetap aktif, tidak mendadak hilang dari kasir.
$checkColAktifKasir = $conn->query("SHOW COLUMNS FROM produk LIKE 'aktif_kasir'");
if ($checkColAktifKasir && $checkColAktifKasir->num_rows === 0) {
    $conn->query("ALTER TABLE produk ADD COLUMN aktif_kasir TINYINT(1) NOT NULL DEFAULT 1");
}

// ── Perbaikan data: dimsumPcs paket bundling HM1-HM4 masih 0, padahal isinya jelas dimsum
// (nilai terverifikasi dari SUM qty hpp_produk_detail bahan_id=9/Dimsum Shaomai per resep).
// Guard "AND dimsumPcs=0" supaya tidak menimpa kalau sudah pernah dikoreksi manual.
// HM5 (FO35 + SAUS 200GR + Nori) SENGAJA tidak diisi (tetap 0) - itu paket frozen, bukan dimsum
// matang, jadi dipisah dari breakdown "dimsum terjual" harian.
$conn->query("UPDATE produk SET dimsumPcs = 10 WHERE sku = 'HM1' AND dimsumPcs = 0");
$conn->query("UPDATE produk SET dimsumPcs = 8  WHERE sku = 'HM2' AND dimsumPcs = 0");
$conn->query("UPDATE produk SET dimsumPcs = 13 WHERE sku = 'HM3' AND dimsumPcs = 0");
$conn->query("UPDATE produk SET dimsumPcs = 19 WHERE sku = 'HM4' AND dimsumPcs = 0");

// ── Ketersediaan menu per-cabang (opt-out: baris di sini = produk itu NONAKTIF di cabang itu) ──
$conn->query("CREATE TABLE IF NOT EXISTS produk_cabang_nonaktif (
    id INT AUTO_INCREMENT PRIMARY KEY,
    produk_id INT NOT NULL,
    cabang_nama VARCHAR(100) NOT NULL,
    UNIQUE KEY uniq_produk_cabang (produk_id, cabang_nama),
    FOREIGN KEY (produk_id) REFERENCES produk(id) ON DELETE CASCADE
)");

// ── Tabel Edukasi & SOP ──
$conn->query("CREATE TABLE IF NOT EXISTS hoki_edukasi (
    id INT AUTO_INCREMENT PRIMARY KEY,
    judul VARCHAR(255) NOT NULL,
    kategori VARCHAR(100) NOT NULL DEFAULT 'SOP Umum',
    url_pdf TEXT NOT NULL,
    role_access VARCHAR(255) DEFAULT 'Semua',
    uploaded_by VARCHAR(100) NOT NULL DEFAULT '',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");


// ── Tabel History Rekap Keuangan ──
$conn->query("CREATE TABLE IF NOT EXISTS hoki_history_rekap (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tanggal_rekap TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    filter_cabang VARCHAR(100),
    filter_tanggal VARCHAR(100),
    pemasukan_json LONGTEXT,
    pengeluaran_json LONGTEXT,
    total_pemasukan INT,
    total_pengeluaran INT,
    total_setoran INT,
    petugas VARCHAR(100)
)");
try {
    $conn->query("ALTER TABLE hoki_history_rekap ADD COLUMN total_setoran INT AFTER total_pengeluaran");
} catch (Exception $e) {
    // Abaikan jika kolom sudah ada
}

// ── Validasi kupon (dipakai oleh action cek_kupon & save_transaksi) ──
// $items: array of ['sku'=>string, 'qty'=>int]
function validasi_kupon_internal(mysqli $conn, string $kode, string $cabang, array $items, int $subtotal): array {
    $kode = trim($kode);
    if ($kode === '') {
        return ['valid' => false, 'message' => 'Kode kupon kosong'];
    }
    $kodeEsc = $conn->real_escape_string($kode);
    $res = $conn->query("SELECT * FROM promo_kupon WHERE UPPER(kode)=UPPER('$kodeEsc')");
    $kupon = ($res && $res->num_rows > 0) ? $res->fetch_assoc() : null;
    if (!$kupon) {
        return ['valid' => false, 'message' => 'Kode kupon tidak ditemukan'];
    }
    if (!(int)$kupon['is_active']) {
        return ['valid' => false, 'message' => 'Kupon ini sudah tidak aktif'];
    }

    $today = date('Y-m-d');
    if (!empty($kupon['tanggal_mulai']) && $today < $kupon['tanggal_mulai']) {
        return ['valid' => false, 'message' => 'Kupon belum berlaku (mulai ' . date('d/m/Y', strtotime($kupon['tanggal_mulai'])) . ')'];
    }
    if (!empty($kupon['tanggal_selesai']) && $today > $kupon['tanggal_selesai']) {
        return ['valid' => false, 'message' => 'Kupon sudah kadaluarsa'];
    }

    if (!empty($kupon['jam_mulai']) && !empty($kupon['jam_selesai'])) {
        $now = date('H:i:s');
        if ($now < $kupon['jam_mulai'] || $now > $kupon['jam_selesai']) {
            return ['valid' => false, 'message' => 'Kupon hanya berlaku jam ' . substr($kupon['jam_mulai'], 0, 5) . '-' . substr($kupon['jam_selesai'], 0, 5)];
        }
    }

    $kuponId = (int)$kupon['id'];

    $cabRes = $conn->query("SELECT cabang_nama FROM promo_kupon_cabang WHERE kupon_id=$kuponId");
    $cabangList = $cabRes ? array_map(fn($r) => strtolower($r['cabang_nama']), $cabRes->fetch_all(MYSQLI_ASSOC)) : [];
    if (!empty($cabangList) && !in_array(strtolower(trim($cabang)), $cabangList, true)) {
        return ['valid' => false, 'message' => 'Kupon tidak berlaku untuk cabang ini'];
    }

    $prodRes = $conn->query("SELECT produk_sku FROM promo_kupon_produk WHERE kupon_id=$kuponId");
    $skuList = $prodRes ? array_map(fn($r) => strtolower($r['produk_sku']), $prodRes->fetch_all(MYSQLI_ASSOC)) : [];
    if (!empty($skuList)) {
        $cartSkus = array_map(fn($it) => strtolower(trim($it['sku'] ?? '')), $items);
        if (!array_intersect($skuList, $cartSkus)) {
            return ['valid' => false, 'message' => 'Kupon tidak berlaku untuk menu di keranjangmu'];
        }
    }

    $minBelanja = (int)$kupon['min_belanja'];
    if ($subtotal < $minBelanja) {
        return ['valid' => false, 'message' => 'Kupon berlaku minimal belanja Rp' . number_format($minBelanja, 0, ',', '.')];
    }

    if ($kupon['kuota_harian'] !== null) {
        $r = $conn->query("SELECT COUNT(*) c FROM promo_kupon_usage WHERE kupon_id=$kuponId AND DATE(waktu)=CURDATE()");
        $used = $r ? (int)$r->fetch_assoc()['c'] : 0;
        if ($used >= (int)$kupon['kuota_harian']) {
            return ['valid' => false, 'message' => 'Kuota kupon hari ini sudah habis'];
        }
    }
    if ($kupon['kuota_total'] !== null) {
        $r = $conn->query("SELECT COUNT(*) c FROM promo_kupon_usage WHERE kupon_id=$kuponId");
        $used = $r ? (int)$r->fetch_assoc()['c'] : 0;
        if ($used >= (int)$kupon['kuota_total']) {
            return ['valid' => false, 'message' => 'Kuota kupon sudah habis'];
        }
    }

    // Diskon dihitung dari total belanja keseluruhan ($subtotal), bukan cuma subtotal produk trigger-nya.
    $diskon = $kupon['diskon_tipe'] === 'persen'
        ? (int)round($subtotal * ((int)$kupon['diskon_nilai'] / 100))
        : (int)$kupon['diskon_nilai'];
    // Cap ke nominal maksimum kalau diset (generik per kupon, bukan hardcode) - berlaku utk tipe persen maupun nominal.
    if (!empty($kupon['diskon_maks']) && (int)$kupon['diskon_maks'] > 0) {
        $diskon = min($diskon, (int)$kupon['diskon_maks']);
    }
    $diskon = min($diskon, $subtotal);

    return [
        'valid'    => true,
        'message'  => 'Kupon valid',
        'kupon_id' => $kuponId,
        'kode'     => $kupon['kode'],
        'diskon'   => $diskon,
    ];
}

// (Helper tebak-nama warehouse_ledger sudah dihapus: Stok Gudang kini punya tabel sendiri
//  stok_gudang_ledger, Bahan Baku memakai warehouse_ledger dgn bahan_id wajib.)

// ── Helper log login: IP, device, lokasi (dipakai action add_log) ──
function get_client_ip(): string {
    if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $parts = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
        return trim($parts[0]);
    }
    return $_SERVER['REMOTE_ADDR'] ?? '';
}

// Parsing string ringkas (bukan library UA-parser) - cukup buat kebutuhan history login.
function detect_device(string $ua): string {
    $os = 'Unknown OS';
    if (stripos($ua, 'Android') !== false) $os = 'Android';
    elseif (stripos($ua, 'iPhone') !== false || stripos($ua, 'iPad') !== false || stripos($ua, 'iOS') !== false) $os = 'iOS';
    elseif (stripos($ua, 'Windows') !== false) $os = 'Windows';
    elseif (stripos($ua, 'Mac OS') !== false || stripos($ua, 'Macintosh') !== false) $os = 'Mac';
    elseif (stripos($ua, 'Linux') !== false) $os = 'Linux';

    // Urutan cek penting: Edge & Chrome sama-sama mengandung substring "Safari" di UA-nya,
    // dan Edge (Chromium) juga mengandung "Chrome" - jadi yang paling spesifik dicek duluan.
    $browser = 'Browser';
    if (stripos($ua, 'Edg/') !== false) $browser = 'Edge';
    elseif (stripos($ua, 'Chrome') !== false) $browser = 'Chrome';
    elseif (stripos($ua, 'Firefox') !== false) $browser = 'Firefox';
    elseif (stripos($ua, 'Safari') !== false) $browser = 'Safari';

    return trim($os . ' - ' . $browser);
}

// Lokasi dari IP publik lewat ip-api.com (free tier, tanpa API key). Timeout pendek & gagal-diam-diam
// supaya proses login/add_log TIDAK PERNAH gagal gara-gara API eksternal ini lambat/down.
function get_geo_location(string $ip): string {
    if ($ip === '' || filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
        return ''; // IP kosong/localhost/private range - API publik tidak akan hasilkan apa-apa
    }
    try {
        $ch = curl_init("http://ip-api.com/json/" . urlencode($ip) . "?fields=status,city,country");
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 2,
            CURLOPT_CONNECTTIMEOUT => 2,
        ]);
        $res = curl_exec($ch);
        curl_close($ch);
        if ($res === false) return '';
        $data = json_decode($res, true);
        if (!is_array($data) || ($data['status'] ?? '') !== 'success') return '';
        $city    = trim($data['city']    ?? '');
        $country = trim($data['country'] ?? '');
        if ($city !== '' && $country !== '') return "$city, $country";
        return $city !== '' ? $city : $country;
    } catch (Exception $e) {
        return '';
    }
}

// ── Bersihkan buffer sebelum mengirim JSON ──
ob_end_clean();

switch ($action) {

    // ── AUTH ──────────────────────────────────────────
    case 'login':
        $u = $conn->real_escape_string($input['user'] ?? '');
        $p = $conn->real_escape_string($input['pass'] ?? '');
        $res = $conn->query("SELECT * FROM users WHERE LOWER(username)=LOWER('$u') AND password='$p'");
        if ($res && $res->num_rows > 0) {
            $user  = $res->fetch_assoc();
            $token = md5(uniqid($user['username'], true) . time());
            $uid   = (int)$user['id'];
            $conn->query("UPDATE users SET session_token='$token' WHERE id=$uid");
            $fullName = $user['fullName'] ?? $user['fullname'] ?? $user['full_name'] ?? $user['username'];
            echo json_encode([
                "status" => "success",
                "user"   => [
                    "user"     => $user['username'],
                    "fullName" => $fullName,
                    "role"     => $user['role'],
                    "cabang"   => $user['cabang']
                ],
                "token" => $token
            ]);
        } else {
            echo json_encode(["status"=>"error","message"=>"Username atau Password salah!"]);
        }
        break;

    // ── SESSION CHECK ──────────────────────────────────
    case 'check_session':
        $u     = $conn->real_escape_string($_GET['user']  ?? '');
        $token = $conn->real_escape_string($_GET['token'] ?? '');
        if (empty($u) || empty($token)) {
            echo json_encode(["valid"=>false]);
            break;
        }
        $res = $conn->query("SELECT session_token FROM users WHERE LOWER(username)=LOWER('$u')");
        if ($res && $res->num_rows > 0) {
            $row = $res->fetch_assoc();
            echo json_encode(["valid" => ($row['session_token'] === $token)]);
        } else {
            echo json_encode(["valid"=>false]);
        }
        break;

    // ── CABANG ────────────────────────────────────────
    case 'get_cabang':
    case 'get_branches':
        $res = $conn->query("SELECT id, nama_cabang, tipe, induk_id FROM hoki_cabang ORDER BY nama_cabang ASC");
        echo json_encode($res ? $res->fetch_all(MYSQLI_ASSOC) : []);
        break;

    // Atur struktur: tipe (cabang / sub_gudang) + induk (sub-gudang tempat cabang ambil stok)
    case 'update_cabang_struktur':
        $id    = (int)($input['id'] ?? 0);
        $tipe  = ($input['tipe'] ?? '') === 'sub_gudang' ? 'sub_gudang' : 'cabang';
        $induk = (int)($input['induk_id'] ?? 0);
        $rc = $conn->query("SELECT id FROM hoki_cabang WHERE id=$id");
        if (!$rc || !$rc->fetch_assoc()) { echo json_encode(["status"=>"error","message"=>"Cabang tidak ditemukan"]); break; }
        if ($tipe === 'sub_gudang') {
            $induk = 0; // sub-gudang langsung di bawah Gudang Utama
        } else {
            if ($induk > 0) {
                $ri = $conn->query("SELECT tipe FROM hoki_cabang WHERE id=$induk");
                $rowI = $ri ? $ri->fetch_assoc() : null;
                if (!$rowI || $rowI['tipe'] !== 'sub_gudang' || $induk === $id) {
                    echo json_encode(["status"=>"error","message"=>"Induk harus berupa sub-gudang"]); break;
                }
            }
            // Turun dari sub-gudang jadi cabang biasa: tolak kalau masih punya cabang di bawahnya
            $rk = $conn->query("SELECT COUNT(*) c FROM hoki_cabang WHERE induk_id=$id");
            $kids = $rk ? (int)$rk->fetch_assoc()['c'] : 0;
            if ($kids > 0) {
                echo json_encode(["status"=>"error","message"=>"Masih ada $kids cabang di bawah lokasi ini. Pindahkan dulu cabangnya."]); break;
            }
        }
        $indukSql = $induk > 0 ? $induk : 'NULL';
        $conn->query("UPDATE hoki_cabang SET tipe='$tipe', induk_id=$indukSql WHERE id=$id");
        echo json_encode(["status"=>"success"]);
        break;

    case 'save_cabang':
        $nama = $conn->real_escape_string($input['nama'] ?? '');
        if (!empty($nama)) {
            $conn->query("INSERT IGNORE INTO hoki_cabang (nama_cabang) VALUES ('$nama')");
            echo json_encode(["status"=>"success"]);
        } else {
            echo json_encode(["status"=>"error","message"=>"Nama cabang kosong"]);
        }
        break;

    case 'del_cabang':
        $id = (int)($_GET['id'] ?? 0);
        $rk = $conn->query("SELECT COUNT(*) c FROM hoki_cabang WHERE induk_id=$id");
        if ($rk && (int)$rk->fetch_assoc()['c'] > 0) {
            echo json_encode(["status"=>"error","message"=>"Tidak bisa dihapus: masih ada cabang di bawah sub-gudang ini."]);
            break;
        }
        $conn->query("DELETE FROM hoki_cabang WHERE id=$id");
        echo json_encode(["status"=>"success"]);
        break;

    // ── ROLES ─────────────────────────────────────────
    case 'get_roles':
        $res = $conn->query("SELECT * FROM hoki_roles ORDER BY nama_role ASC");
        echo json_encode($res ? $res->fetch_all(MYSQLI_ASSOC) : []);
        break;

    case 'save_role':
        $nama = $conn->real_escape_string($input['nama'] ?? '');
        if (!empty($nama)) {
            $conn->query("INSERT IGNORE INTO hoki_roles (nama_role) VALUES ('$nama')");
            echo json_encode(["status"=>"success"]);
        } else {
            echo json_encode(["status"=>"error","message"=>"Nama role kosong"]);
        }
        break;

    case 'del_role':
        $id = (int)($_GET['id'] ?? 0);
        $conn->query("DELETE FROM hoki_roles WHERE id=$id");
        echo json_encode(["status"=>"success"]);
        break;


    case 'calculate_investor_profit':
        $tglMulai = $conn->real_escape_string($_GET['tgl_mulai'] ?? '');
        $tglSelesai = $conn->real_escape_string($_GET['tgl_selesai'] ?? '');
        $investor = $conn->real_escape_string($_GET['investor_username'] ?? '');
        
        if (empty($tglMulai) || empty($tglSelesai)) {
            echo json_encode(["status" => "error", "message" => "Rentang tanggal belum dipilih."]);
            break;
        }
        
        $resUser = $conn->query("SELECT cabang FROM users WHERE username = '$investor' AND role = 'Investor'");
        if (!$resUser || $resUser->num_rows === 0) {
            echo json_encode(["status" => "error", "message" => "Investor tidak ditemukan atau role tidak sesuai."]);
            break;
        }
        $userData = $resUser->fetch_assoc();
        $cabangListStr = $userData['cabang'];
        $cabangArray = array_filter(array_map('trim', explode(',', $cabangListStr)));
        
        // Ambil data HPP Produk sekali
        $resProduk = $conn->query("SELECT sku, nama, harga, hpp FROM produk");
        $produkMap = [];
        if ($resProduk) {
            while ($p = $resProduk->fetch_assoc()) {
                $produkMap[] = $p;
            }
        }

        $results = [];
        $totalOmset = 0;
        $totalLabaKotor = 0;
        
        if (count($cabangArray) > 0) {
            $cabangQuoted = array_map(function($c) use ($conn) { return "'" . $conn->real_escape_string($c) . "'"; }, $cabangArray);
            $cabangIn = implode(',', $cabangQuoted);
            
            // Hitung Omset dan Kumpulkan JSON transaksi untuk Laba Kotor (HPP)
            $resLap = $conn->query("SELECT total, items_json FROM transaksi WHERE cabang IN ($cabangIn) AND waktu >= '{$tglMulai} 00:00:00' AND waktu <= '{$tglSelesai} 23:59:59'");
            
            if ($resLap) {
                while ($lap = $resLap->fetch_assoc()) {
                    $totalOmset += (int)$lap['total'];
                    
                    $itemsArr = json_decode($lap['items_json'], true) ?: [];
                    foreach ($itemsArr as $item) {
                        $skuTrx = trim($item['sku'] ?? '');
                        $namaTrx = strtolower(trim($item['nama'] ?? ''));
                        $qty = (int)($item['qty'] ?? 1);
                        
                        $found = null;
                        foreach ($produkMap as $pm) {
                            if (!empty($pm['sku']) && !empty($skuTrx) && $pm['sku'] === $skuTrx) {
                                $found = $pm;
                                break;
                            }
                            if (strtolower(trim($pm['nama'])) === $namaTrx) {
                                $found = $pm;
                                break;
                            }
                        }
                        
                        if ($found) {
                            $hargaJual = (int)$found['harga'];
                            $hpp = (int)$found['hpp'];
                            $margin = $hargaJual - $hpp;
                            $totalLabaKotor += ($margin * $qty);
                        }
                    }
                }
            }
        }
        
        $danaOperasional = $totalLabaKotor * 0.10;
        $sisaLaba = $totalLabaKotor - $danaOperasional;
        $hakInvestor = $sisaLaba * 0.50;
        
        // Return satu baris akumulasi
        $results[] = [
            'cabang' => implode(', ', $cabangArray),
            'omset' => $totalOmset,
            'laba_kotor' => $totalLabaKotor,
            'dana_operasional' => $danaOperasional,
            'hak_investor' => $hakInvestor
        ];
        
        echo json_encode($results);
        break;

    // ── USERS ─────────────────────────────────────────
    case 'get_users':
        $filter = $_GET['filter'] ?? '';
        if ($filter === 'salary') {
            $res = $conn->query("SELECT username, fullName, role, cabang FROM users WHERE role != 'Owner' AND role != 'VIP' AND role != 'Investor' ORDER BY fullName ASC");
        } else {
            $res = $conn->query("SELECT * FROM users ORDER BY id DESC");
        }
        echo json_encode($res ? $res->fetch_all(MYSQLI_ASSOC) : []);
        break;

    case 'save_user':
        $u    = $conn->real_escape_string($input['username'] ?? '');
        $p    = $conn->real_escape_string($input['pass'] ?? '');
        $r    = $conn->real_escape_string($input['role'] ?? '');
        $fn   = $conn->real_escape_string($input['fullName'] ?? '');
        $cb   = $conn->real_escape_string($input['cabang'] ?? '');
        $docs = $conn->real_escape_string(json_encode($input['docs'] ?? []));
        // tgl_gabung: format YYYY-MM-DD valid; kalau kosong/tidak valid pakai hari ini (akun baru)
        $tgRaw = trim($input['tgl_gabung'] ?? '');
        $tgOk  = preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgRaw) && checkdate((int)substr($tgRaw,5,2), (int)substr($tgRaw,8,2), (int)substr($tgRaw,0,4));
        $tgSql = $tgOk ? "'$tgRaw'" : "CURDATE()";
        $tgUpd = $tgOk ? ", tgl_gabung='$tgRaw'" : "";
        $sql  = "INSERT INTO users (username, password, role, fullName, cabang, docs_json, tgl_gabung) VALUES ('$u','$p','$r','$fn','$cb','$docs',$tgSql) ON DUPLICATE KEY UPDATE password='$p', role='$r', fullName='$fn', cabang='$cb', docs_json='$docs'$tgUpd";
        echo $conn->query($sql)
            ? json_encode(["status"=>"success"])
            : json_encode(["status"=>"error","message"=>$conn->error]);
        break;

    case 'del_user':
        $id = (int)($_GET['id'] ?? 0);
        $conn->query("DELETE FROM users WHERE id=$id");
        echo json_encode(["status"=>"success"]);
        break;

    case 'update_user_cabang':
        $id     = (int)($input['id'] ?? 0);
        $cabang = $conn->real_escape_string($input['cabang'] ?? '');
        echo $conn->query("UPDATE users SET cabang='$cabang' WHERE id=$id")
            ? json_encode(["status"=>"success"])
            : json_encode(["status"=>"error","message"=>$conn->error]);
        break;

    // Task 4: edit user lengkap (nama/username/password/role) dari modal Edit di Database Tim.
    // UPDATE by id (bukan username seperti save_user) supaya username bisa diganti tanpa
    // bikin baris baru. docs dikirim opsional per slot - slot yang tidak dikirim/kosong
    // di-merge dengan docs_json lama, tidak menimpanya jadi kosong.
    case 'update_user':
        $id = (int)($input['id'] ?? 0);
        if ($id <= 0) {
            echo json_encode(["status"=>"error","message"=>"ID user tidak valid"]);
            break;
        }

        $u  = $conn->real_escape_string($input['username'] ?? '');
        $p  = $conn->real_escape_string($input['password'] ?? '');
        $r  = $conn->real_escape_string($input['role'] ?? '');
        $fn = $conn->real_escape_string($input['fullName'] ?? '');
        $cb = $conn->real_escape_string($input['cabang'] ?? '');

        if ($u === '' || $p === '' || $fn === '') {
            echo json_encode(["status"=>"error","message"=>"Nama, username, dan password wajib diisi"]);
            break;
        }

        $docsRes = $conn->query("SELECT docs_json FROM users WHERE id=$id");
        $docsRow = $docsRes ? $docsRes->fetch_assoc() : null;
        if (!$docsRow) {
            echo json_encode(["status"=>"error","message"=>"User tidak ditemukan"]);
            break;
        }
        $oldDocs = json_decode($docsRow['docs_json'] ?? '{}', true);
        if (!is_array($oldDocs)) $oldDocs = [];
        $newDocs = is_array($input['docs'] ?? null) ? $input['docs'] : [];
        foreach (['ktp', 'kk', 'spk'] as $slot) {
            if (!empty($newDocs[$slot])) $oldDocs[$slot] = $newDocs[$slot];
        }
        $docs = $conn->real_escape_string(json_encode($oldDocs));

        // tgl_gabung: dikirim = ubah (kosong = NULL); tidak dikirim = biarkan
        $tgSet = '';
        if (array_key_exists('tgl_gabung', $input)) {
            $tgRaw = trim((string)$input['tgl_gabung']);
            if ($tgRaw === '') {
                $tgSet = ", tgl_gabung=NULL";
            } elseif (preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgRaw) && checkdate((int)substr($tgRaw,5,2), (int)substr($tgRaw,8,2), (int)substr($tgRaw,0,4))) {
                $tgSet = ", tgl_gabung='$tgRaw'";
            } else {
                echo json_encode(["status"=>"error","message"=>"Format tanggal gabung tidak valid"]);
                break;
            }
        }

        $sql = "UPDATE users SET username='$u', password='$p', role='$r', fullName='$fn', cabang='$cb', docs_json='$docs'$tgSet WHERE id=$id";

        // Username diketik ulang bebas di form ini (beda dari save_user yang UPSERT by username),
        // jadi bentrok ke UNIQUE KEY username user lain realistis terjadi - tangkap manual di sini
        // karena PHP 8.1+ default mysqli_report melempar mysqli_sql_exception (bukan return false)
        // saat query gagal, yang kalau dibiarkan bikin fatal error/HTTP 500 tanpa JSON ke frontend.
        try {
            $ok = $conn->query($sql);
            echo $ok
                ? json_encode(["status"=>"success"])
                : json_encode(["status"=>"error","message"=>$conn->error]);
        } catch (\mysqli_sql_exception $ex) {
            $msg = (stripos($ex->getMessage(), 'Duplicate entry') !== false)
                ? "Username '$u' sudah dipakai user lain"
                : $ex->getMessage();
            echo json_encode(["status"=>"error","message"=>$msg]);
        }
        break;

    // ── PRODUK ────────────────────────────────────────
    case 'get_produk':
        $res = $conn->query("SELECT * FROM produk ORDER BY urutan ASC, nama ASC");
        $produk_list = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
        
        // Fetch all HPP formulas to build a real-time calculated HPP map by SKU
        $hpp_res = $conn->query("SELECT sku, id FROM hpp_produk");
        $hpp_list = $hpp_res ? $hpp_res->fetch_all(MYSQLI_ASSOC) : [];
        $hpp_map = [];
        foreach ($hpp_list as $hp) {
            $hid = (int)$hp['id'];
            $dr  = $conn->query("SELECT d.qty, b.harga_satuan
                                 FROM hpp_produk_detail d
                                 LEFT JOIN bahan_baku b ON b.id = d.bahan_id
                                 WHERE d.hpp_id = $hid");
            $real_hpp = 0;
            if ($dr) {
                while ($d = $dr->fetch_assoc()) {
                    $real_hpp += (float)($d['harga_satuan'] ?? 0) * (float)($d['qty'] ?? 0);
                }
            }
            $hpp_map[$hp['sku']] = round($real_hpp); // Bulatkan agar tidak ada desimal
        }
        
        // Override product HPP dynamically if SKU matches
        foreach ($produk_list as &$p) {
            if (!empty($p['sku']) && isset($hpp_map[$p['sku']])) {
                $p['hpp'] = $hpp_map[$p['sku']];
            } else {
                $p['hpp'] = round((float)($p['hpp'] ?? 0));
            }
        }
        unset($p);

        // Lampirkan daftar cabang yg menonaktifkan tiap produk (dipakai Order Online utk filter ketersediaan)
        $nonaktifRes = $conn->query("SELECT produk_id, cabang_nama FROM produk_cabang_nonaktif");
        $nonaktifMap = [];
        if ($nonaktifRes) {
            while ($row = $nonaktifRes->fetch_assoc()) {
                $nonaktifMap[(int)$row['produk_id']][] = $row['cabang_nama'];
            }
        }
        foreach ($produk_list as &$p) {
            $p['nonaktif_cabang'] = $nonaktifMap[(int)$p['id']] ?? [];
        }
        unset($p);

        echo json_encode($produk_list);
        break;

    case 'save_produk':
        $id     = (int)($input['id'] ?? 0);
        $sku    = $conn->real_escape_string($input['sku']    ?? '');
        $nama   = $conn->real_escape_string($input['nama']   ?? '');
        $harga  = (int)($input['harga']     ?? 0);
        $hpp    = (int)($input['hpp']       ?? 0);
        $dimsum = (int)($input['dimsumPcs'] ?? 0);
        $alu    = (int)($input['aluTrayPcs'] ?? 0);
        $namaDisplay = $conn->real_escape_string(trim($input['nama_display'] ?? ''));
        $deskripsi   = $conn->real_escape_string(trim($input['deskripsi'] ?? ''));
        $kategori    = $conn->real_escape_string(trim($input['kategori'] ?? '') ?: 'Umum');
        if ($id > 0) {
            $sql = "UPDATE produk SET sku='$sku', nama='$nama', harga=$harga, hpp=$hpp, dimsumPcs=$dimsum, aluTrayPcs=$alu, nama_display='$namaDisplay', deskripsi='$deskripsi', kategori='$kategori' WHERE id=$id";
            $conn->query($sql);
        } else {
            $sql = "INSERT INTO produk (sku, nama, harga, hpp, dimsumPcs, aluTrayPcs, nama_display, deskripsi, kategori) VALUES ('$sku','$nama',$harga,$hpp,$dimsum,$alu,'$namaDisplay','$deskripsi','$kategori')";
            $conn->query($sql);
            $id = $conn->insert_id;
        }

        // Simpan ulang daftar cabang yg menonaktifkan produk ini (delete-lalu-insert, sama pola dgn kupon).
        // Cuma dijalankan kalau 'nonaktif_cabang' memang dikirim eksplisit - sejak toggle per-cabang
        // dipindah ke tabel (lihat toggle_produk_cabang), form tambah/edit ini TIDAK lagi mengirim
        // key ini, jadi data nonaktif-cabang yang sudah ada tidak boleh ikut kehapus tiap simpan biasa.
        if (array_key_exists('nonaktif_cabang', $input)) {
            $conn->query("DELETE FROM produk_cabang_nonaktif WHERE produk_id=$id");
            $nonaktifCabang = $input['nonaktif_cabang'] ?? [];
            if (is_array($nonaktifCabang)) {
                foreach ($nonaktifCabang as $cabangNama) {
                    $cabangNamaEsc = $conn->real_escape_string($cabangNama);
                    if ($cabangNamaEsc !== '') {
                        $conn->query("INSERT IGNORE INTO produk_cabang_nonaktif (produk_id, cabang_nama) VALUES ($id, '$cabangNamaEsc')");
                    }
                }
            }
        }

        echo json_encode(["status"=>"success"]);
        break;

    case 'del_produk':
        $id = (int)($_GET['id'] ?? 0);
        $conn->query("DELETE FROM produk WHERE id=$id");
        echo json_encode(["status"=>"success"]);
        break;

    case 'update_urutan':
        $ids = $input['ids'] ?? [];
        foreach ($ids as $urutan => $id) {
            $id = (int)$id;
            $ur = (int)$urutan + 1;
            $conn->query("UPDATE produk SET urutan=$ur WHERE id=$id");
        }
        echo json_encode(["status"=>"success"]);
        break;

    // Toggle 1 baris aktif/nonaktif tampilan di Kasir - dipanggil langsung dari tabel produk.html,
    // auto-save per klik tanpa perlu form Simpan terpisah.
    case 'toggle_aktif_kasir':
        $id     = (int)($input['id'] ?? 0);
        $aktif  = !empty($input['aktif_kasir']) ? 1 : 0;
        if ($id > 0) {
            $conn->query("UPDATE produk SET aktif_kasir=$aktif WHERE id=$id");
            echo json_encode(["status"=>"success"]);
        } else {
            echo json_encode(["status"=>"error","message"=>"ID produk tidak valid"]);
        }
        break;

    // Toggle nonaktif produk ini di 1 cabang tertentu - dipanggil langsung dari chip per-cabang
    // di tabel produk.html. Data ditulis ke produk_cabang_nonaktif yang sama dipakai Order Online,
    // jadi behavior order online tidak berubah, cuma cara mengontrolnya yang pindah ke sini.
    case 'toggle_produk_cabang':
        $id         = (int)($input['id'] ?? 0);
        $cabangNama = $conn->real_escape_string(trim($input['cabang_nama'] ?? ''));
        $nonaktif   = !empty($input['nonaktif']);
        if ($id > 0 && $cabangNama !== '') {
            if ($nonaktif) {
                $conn->query("INSERT IGNORE INTO produk_cabang_nonaktif (produk_id, cabang_nama) VALUES ($id, '$cabangNama')");
            } else {
                $conn->query("DELETE FROM produk_cabang_nonaktif WHERE produk_id=$id AND cabang_nama='$cabangNama'");
            }
            echo json_encode(["status"=>"success"]);
        } else {
            echo json_encode(["status"=>"error","message"=>"Data tidak lengkap"]);
        }
        break;

    // ── TRANSAKSI ─────────────────────────────────────
    case 'save_transaksi':
        $cb = $conn->real_escape_string($input['cabang'] ?? '');
        $pt = $conn->real_escape_string($input['petugas'] ?? '');
        $tt = (int)($input['total'] ?? 0);
        $mt = $conn->real_escape_string($input['metode'] ?? '');
        $itemsArr = $input['items'] ?? [];
        $it = $conn->real_escape_string(json_encode($itemsArr));
        $pn = $conn->real_escape_string($input['pelanggan_nama'] ?? 'No Cust');
        $ph = $conn->real_escape_string($input['pelanggan_telepon'] ?? '');

        $diskon = 0;
        $kuponKodeSaved = '';
        $kuponIdUsed = null;
        $kuponKodeInput = trim($input['kupon_kode'] ?? '');
        if ($kuponKodeInput !== '') {
            $subtotalForCoupon = $tt; // total dikirim dari client sebelum diskon
            $cek = validasi_kupon_internal($conn, $kuponKodeInput, $cb, $itemsArr, $subtotalForCoupon);
            if ($cek['valid']) {
                $diskon = $cek['diskon'];
                $kuponKodeSaved = $conn->real_escape_string($cek['kode']);
                $kuponIdUsed = $cek['kupon_id'];
                $tt = max(0, $tt - $diskon);
            }
            // Kalau kupon tidak valid lagi saat submit (mis. kuota keburu habis), diam-diam abaikan
            // diskonnya (tetap simpan transaksi tanpa diskon) daripada gagal total di kasir.
        }

        $sql = "INSERT INTO transaksi (waktu, cabang, petugas, total, metode, items_json, pelanggan_nama, pelanggan_telepon, diskon, kupon_kode) VALUES (NOW(),'$cb','$pt',$tt,'$mt','$it','$pn','$ph',$diskon,'$kuponKodeSaved')";
        $ok = $conn->query($sql);
        if ($ok && $kuponIdUsed) {
            $trxId = $conn->insert_id;
            $conn->query("INSERT INTO promo_kupon_usage (kupon_id, sumber, cabang_nama, referensi) VALUES ($kuponIdUsed, 'kasir', '$cb', '$trxId')");
        }
        echo $ok
            ? json_encode(["status"=>"success","id"=>$conn->insert_id,"diskon"=>$diskon,"total"=>$tt])
            : json_encode(["status"=>"error","message"=>$conn->error]);
        break;

    // Dipanggil server-to-server dari order.pos-hokidimsum.com (order/admin/pesanan.php) begitu
    // sebuah order online ditandai 'paid', supaya masuk ke histori transaksi POS otomatis.
    case 'sync_order_transaksi':
        $orderIdSync = (int)($input['order_id'] ?? $_GET['order_id'] ?? 0);
        if ($orderIdSync <= 0) {
            echo json_encode(["status"=>"error","message"=>"order_id tidak valid"]);
            break;
        }
        $hasilSync = sync_order_online_transaksi($conn, order_db(), $orderIdSync);
        echo json_encode($hasilSync);
        break;

    // ── KUPON/PROMO ─────────────────────────────────────
    case 'cek_kupon':
        $kode = $_GET['kode'] ?? '';
        $cabangCek = $_GET['cabang'] ?? '';
        $subtotalCek = (int)($_GET['subtotal'] ?? 0);
        $itemsCek = json_decode($_GET['items'] ?? '[]', true);
        if (!is_array($itemsCek)) $itemsCek = [];
        $hasilCek = validasi_kupon_internal($conn, $kode, $cabangCek, $itemsCek, $subtotalCek);

        // Dipanggil server-to-server dari order.pos-hokidimsum.com setelah order berhasil dibuat,
        // supaya kuota kupon ikut tercatat untuk order online (bukan cuma kasir).
        if ($hasilCek['valid'] && !empty($_GET['pakai'])) {
            $sumberPakai = $conn->real_escape_string($_GET['sumber'] ?? 'order_online');
            $refPakai = $conn->real_escape_string($_GET['referensi'] ?? '');
            $cabangPakai = $conn->real_escape_string($cabangCek);
            $conn->query("INSERT INTO promo_kupon_usage (kupon_id, sumber, cabang_nama, referensi) VALUES ({$hasilCek['kupon_id']}, '$sumberPakai', '$cabangPakai', '$refPakai')");
        }

        echo json_encode($hasilCek);
        break;

    case 'get_kupon':
        $kupons = $conn->query("SELECT * FROM promo_kupon ORDER BY id DESC")->fetch_all(MYSQLI_ASSOC);
        foreach ($kupons as &$k) {
            $kid = (int)$k['id'];
            $cabRes = $conn->query("SELECT cabang_nama FROM promo_kupon_cabang WHERE kupon_id=$kid");
            $k['cabang'] = $cabRes ? array_column($cabRes->fetch_all(MYSQLI_ASSOC), 'cabang_nama') : [];
            $prodRes = $conn->query("SELECT produk_sku FROM promo_kupon_produk WHERE kupon_id=$kid");
            $k['produk'] = $prodRes ? array_column($prodRes->fetch_all(MYSQLI_ASSOC), 'produk_sku') : [];
            $usedTotalRes = $conn->query("SELECT COUNT(*) c FROM promo_kupon_usage WHERE kupon_id=$kid");
            $k['terpakai_total'] = $usedTotalRes ? (int)$usedTotalRes->fetch_assoc()['c'] : 0;
            $usedTodayRes = $conn->query("SELECT COUNT(*) c FROM promo_kupon_usage WHERE kupon_id=$kid AND DATE(waktu)=CURDATE()");
            $k['terpakai_hari_ini'] = $usedTodayRes ? (int)$usedTodayRes->fetch_assoc()['c'] : 0;
        }
        unset($k);
        echo json_encode(["status"=>"success","data"=>$kupons]);
        break;

    case 'save_kupon':
        $tknK = $conn->real_escape_string($input['token'] ?? '');
        $unameK = $conn->real_escape_string($input['user'] ?? '');
        $chkK = $conn->query("SELECT role FROM users WHERE LOWER(username)=LOWER('$unameK') AND session_token='$tknK'");
        $actorK = ($chkK && $chkK->num_rows > 0) ? $chkK->fetch_assoc() : null;
        if (!$actorK || !in_array($actorK['role'], ['Owner','VIP'], true)) {
            http_response_code(403);
            echo json_encode(["status"=>"error","message"=>"Akses ditolak"]);
            break;
        }

        $kid = (int)($input['id'] ?? 0);
        $kode = $conn->real_escape_string(trim($input['kode'] ?? ''));
        $nama = $conn->real_escape_string(trim($input['nama'] ?? ''));
        $tipe = ($input['diskon_tipe'] ?? 'nominal') === 'persen' ? 'persen' : 'nominal';
        $nilai = (int)($input['diskon_nilai'] ?? 0);
        $diskonMaksRaw = $input['diskon_maks'] ?? '';
        $diskonMaks = $diskonMaksRaw !== '' && $diskonMaksRaw !== null ? (int)$diskonMaksRaw : null;
        $minBelanja = (int)($input['min_belanja'] ?? 0);
        $kuotaHarian = $input['kuota_harian'] !== '' && $input['kuota_harian'] !== null ? (int)$input['kuota_harian'] : null;
        $kuotaTotal = $input['kuota_total'] !== '' && $input['kuota_total'] !== null ? (int)$input['kuota_total'] : null;
        $jamMulai = !empty($input['jam_mulai']) ? $conn->real_escape_string($input['jam_mulai']) : null;
        $jamSelesai = !empty($input['jam_selesai']) ? $conn->real_escape_string($input['jam_selesai']) : null;
        $tglMulai = !empty($input['tanggal_mulai']) ? $conn->real_escape_string($input['tanggal_mulai']) : null;
        $tglSelesai = !empty($input['tanggal_selesai']) ? $conn->real_escape_string($input['tanggal_selesai']) : null;
        $isActive = !empty($input['is_active']) ? 1 : 0;
        $cabangArr = is_array($input['cabang'] ?? null) ? $input['cabang'] : [];
        $produkArr = is_array($input['produk'] ?? null) ? $input['produk'] : [];

        if ($kode === '' || $nama === '' || $nilai <= 0) {
            echo json_encode(["status"=>"error","message"=>"Kode, nama, dan nilai diskon wajib diisi"]);
            break;
        }

        $jamMulaiSql = $jamMulai ? "'$jamMulai'" : "NULL";
        $jamSelesaiSql = $jamSelesai ? "'$jamSelesai'" : "NULL";
        $tglMulaiSql = $tglMulai ? "'$tglMulai'" : "NULL";
        $tglSelesaiSql = $tglSelesai ? "'$tglSelesai'" : "NULL";
        $kuotaHarianSql = $kuotaHarian !== null ? $kuotaHarian : "NULL";
        $kuotaTotalSql = $kuotaTotal !== null ? $kuotaTotal : "NULL";
        $diskonMaksSql = $diskonMaks !== null ? $diskonMaks : "NULL";

        // Cek duplikat kode (selain diri sendiri saat edit)
        $dupCheck = $conn->query("SELECT id FROM promo_kupon WHERE UPPER(kode)=UPPER('$kode') AND id != $kid");
        if ($dupCheck && $dupCheck->num_rows > 0) {
            echo json_encode(["status"=>"error","message"=>"Kode kupon sudah dipakai kupon lain"]);
            break;
        }

        if ($kid > 0) {
            $conn->query("UPDATE promo_kupon SET kode='$kode', nama='$nama', diskon_tipe='$tipe', diskon_nilai=$nilai, diskon_maks=$diskonMaksSql,
                min_belanja=$minBelanja, kuota_harian=$kuotaHarianSql, kuota_total=$kuotaTotalSql,
                jam_mulai=$jamMulaiSql, jam_selesai=$jamSelesaiSql, tanggal_mulai=$tglMulaiSql, tanggal_selesai=$tglSelesaiSql,
                is_active=$isActive WHERE id=$kid");
        } else {
            $conn->query("INSERT INTO promo_kupon (kode, nama, diskon_tipe, diskon_nilai, diskon_maks, min_belanja, kuota_harian, kuota_total, jam_mulai, jam_selesai, tanggal_mulai, tanggal_selesai, is_active)
                VALUES ('$kode','$nama','$tipe',$nilai,$diskonMaksSql,$minBelanja,$kuotaHarianSql,$kuotaTotalSql,$jamMulaiSql,$jamSelesaiSql,$tglMulaiSql,$tglSelesaiSql,$isActive)");
            $kid = $conn->insert_id;
        }

        $conn->query("DELETE FROM promo_kupon_cabang WHERE kupon_id=$kid");
        foreach ($cabangArr as $cb) {
            $cbEsc = $conn->real_escape_string(trim($cb));
            if ($cbEsc !== '') $conn->query("INSERT INTO promo_kupon_cabang (kupon_id, cabang_nama) VALUES ($kid, '$cbEsc')");
        }
        $conn->query("DELETE FROM promo_kupon_produk WHERE kupon_id=$kid");
        foreach ($produkArr as $sku) {
            $skuEsc = $conn->real_escape_string(trim($sku));
            if ($skuEsc !== '') $conn->query("INSERT INTO promo_kupon_produk (kupon_id, produk_sku) VALUES ($kid, '$skuEsc')");
        }

        echo json_encode(["status"=>"success","id"=>$kid]);
        break;

    case 'del_kupon':
        $tknK = $conn->real_escape_string($_GET['token'] ?? '');
        $unameK = $conn->real_escape_string($_GET['user'] ?? '');
        $chkK = $conn->query("SELECT role FROM users WHERE LOWER(username)=LOWER('$unameK') AND session_token='$tknK'");
        $actorK = ($chkK && $chkK->num_rows > 0) ? $chkK->fetch_assoc() : null;
        if (!$actorK || !in_array($actorK['role'], ['Owner','VIP'], true)) {
            http_response_code(403);
            echo json_encode(["status"=>"error","message"=>"Akses ditolak"]);
            break;
        }
        $kid = (int)($_GET['id'] ?? 0);
        $conn->query("DELETE FROM promo_kupon WHERE id=$kid");
        $conn->query("DELETE FROM promo_kupon_cabang WHERE kupon_id=$kid");
        $conn->query("DELETE FROM promo_kupon_produk WHERE kupon_id=$kid");
        echo json_encode(["status"=>"success"]);
        break;

    case 'get_history':
        // Cek filter opsional untuk optimasi performa load data
        $tglMulai = isset($_GET['tgl_mulai']) ? $conn->real_escape_string($_GET['tgl_mulai']) : '';
        $tglSelesai = isset($_GET['tgl_selesai']) ? $conn->real_escape_string($_GET['tgl_selesai']) : '';
        $cab = isset($_GET['cabang']) ? $conn->real_escape_string($_GET['cabang']) : '';
        $role = isset($_GET['role']) ? $_GET['role'] : '';

        // Pastikan index di database dibuat demi kecepatan pencarian
        $conn->query("ALTER TABLE transaksi ADD INDEX IF NOT EXISTS idx_waktu_cabang (waktu, cabang)");

        $where = [];
        if ($tglMulai) {
            $where[] = "DATE(waktu) >= '$tglMulai'";
        }
        if ($tglSelesai) {
            $where[] = "DATE(waktu) <= '$tglSelesai'";
        }
        if ($cab && strtolower($cab) !== 'semua') {
            $where[] = "LOWER(cabang) = LOWER('$cab')";
        }

        $whereClause = count($where) > 0 ? "WHERE " . implode(" AND ", $where) : "";
        
        // Batasi baris default (misal 500 teratas jika tidak difilter tanggal) agar load cepat,
        // namun tetap mengembalikan semua jika user secara spesifik memfilter rentang tanggal.
        $limitClause = ($tglMulai || $tglSelesai) ? "" : "LIMIT 500";

        $res = $conn->query("SELECT * FROM transaksi $whereClause ORDER BY id DESC $limitClause");
        echo json_encode($res ? $res->fetch_all(MYSQLI_ASSOC) : []);
        break;

    case 'del_transaksi':
        // ── GUARD: Owner/VIP kapan saja, role lain hanya dalam 5 menit setelah transaksi dibuat ──
        $tkn  = $conn->real_escape_string($_GET['token'] ?? '');
        $uname= $conn->real_escape_string($_GET['user']  ?? '');
        $chk  = $conn->query("SELECT role FROM users WHERE LOWER(username)=LOWER('$uname') AND session_token='$tkn'");
        $actor= ($chk && $chk->num_rows > 0) ? $chk->fetch_assoc() : null;
        if (!$actor) {
            http_response_code(403);
            echo json_encode(["status"=>"error","message"=>"Akses ditolak! Sesi tidak valid."]);
            break;
        }

        $id = (int)($_GET['id'] ?? 0);
        $trx = $conn->query("SELECT waktu FROM transaksi WHERE id=$id");
        $trxRow = ($trx && $trx->num_rows > 0) ? $trx->fetch_assoc() : null;
        if (!$trxRow) {
            echo json_encode(["status"=>"error","message"=>"Transaksi tidak ditemukan."]);
            break;
        }

        if (!in_array($actor['role'], ['Owner', 'VIP'])) {
            $menit = (time() - strtotime($trxRow['waktu'])) / 60;
            if ($menit > 5) {
                http_response_code(403);
                echo json_encode(["status"=>"error","message"=>"Batas waktu hapus (5 menit) sudah lewat. Hubungi Owner/VIP."]);
                break;
            }
        }

        $conn->query("DELETE FROM transaksi WHERE id=$id");
        echo json_encode(["status"=>"success"]);
        break;

    case 'clear_history':
        $conn->query("TRUNCATE TABLE transaksi");
        echo json_encode(["status"=>"success"]);
        break;

    // ── OMSET HARIAN (dashboard) ──────────────────────
    case 'get_omset_harian':
        $cabang = $conn->real_escape_string($_GET['cabang'] ?? '');
        $today  = date('Y-m-d');
        if (empty($cabang) || $cabang === 'Semua') {
            $sql = "SELECT SUM(total) as total, COUNT(*) as jumlah FROM transaksi WHERE DATE(waktu)='$today'";
        } else {
            $sql = "SELECT SUM(total) as total, COUNT(*) as jumlah FROM transaksi WHERE DATE(waktu)='$today' AND cabang='$cabang'";
        }
        $res  = $conn->query($sql);
        $data = ($res && $res->num_rows > 0) ? $res->fetch_assoc() : [];
        echo json_encode(["total"=>(int)($data['total']??0),"jumlah"=>(int)($data['jumlah']??0)]);
        break;

    // ── LOGIN LOG ─────────────────────────────────────
    case 'add_log':
        $u = $conn->real_escape_string($input['user'] ?? '');
        $r = $conn->real_escape_string($input['role'] ?? '');
        $c = $conn->real_escape_string($input['cabang'] ?? '');
        $ipRaw    = get_client_ip();
        $ip       = $conn->real_escape_string($ipRaw);
        $device   = $conn->real_escape_string(detect_device($_SERVER['HTTP_USER_AGENT'] ?? ''));
        $location = $conn->real_escape_string(get_geo_location($ipRaw));

        // GPS presisi dari browser - sekarang WAJIB di alur login normal (index.html
        // memblok login total kalau user menolak/timeout izin lokasi, lihat
        // requestGpsMandatory()/cekAksesLogin()), jadi harusnya selalu ada di payload.
        // Endpoint ini tetap ditangani secara defensif (tidak pernah 500) buat jaga-jaga
        // request tak terduga/lama - divalidasi sebagai angka & dibatasi ke rentang
        // lat/lng yang valid supaya tidak ada input sampah masuk kolom DECIMAL; NULL
        // kalau tidak dikirim/tidak valid - "location" dari IP-geolocation di atas tetap
        // jadi fallback informasi (dipertahankan di skema, bukan dihapus).
        $gpsLatRaw = $input['gps_lat'] ?? null;
        $gpsLngRaw = $input['gps_lng'] ?? null;
        $gpsLat = 'NULL';
        $gpsLng = 'NULL';
        if (is_numeric($gpsLatRaw) && is_numeric($gpsLngRaw) &&
            (float)$gpsLatRaw >= -90 && (float)$gpsLatRaw <= 90 &&
            (float)$gpsLngRaw >= -180 && (float)$gpsLngRaw <= 180) {
            $gpsLat = (float)$gpsLatRaw;
            $gpsLng = (float)$gpsLngRaw;
        }

        $conn->query("INSERT INTO logs_login (waktu, username, role, cabang, ip, device, location, gps_lat, gps_lng) VALUES (NOW(),'$u','$r','$c','$ip','$device','$location',$gpsLat,$gpsLng)");
        echo json_encode(["status"=>"success"]);
        break;

    case 'get_logs':
        $res = $conn->query("SELECT id, DATE_FORMAT(waktu,'%Y-%m-%d %H:%i:%s') as waktu, username, role, cabang, ip, device, location, gps_lat, gps_lng FROM logs_login ORDER BY waktu DESC LIMIT 200");
        echo json_encode($res ? $res->fetch_all(MYSQLI_ASSOC) : []);
        break;

    case 'clear_logs':
        echo $conn->query("TRUNCATE TABLE logs_login")
            ? json_encode(["status"=>"success"])
            : json_encode(["status"=>"error","message"=>$conn->error]);
        break;

    // ── INVENTORY (LOGISTIK/GUDANG) ───────────────────
    case 'get_inventory':
        $res = $conn->query("SELECT * FROM inventory ORDER BY nama_barang ASC");
        echo json_encode($res ? $res->fetch_all(MYSQLI_ASSOC) : []);
        break;
        
    case 'add_inventory':
        $nama_barang = $conn->real_escape_string($input['nama_barang'] ?? '');
        $satuan = $conn->real_escape_string($input['satuan'] ?? '');
        
        if (empty($nama_barang) || empty($satuan)) {
            echo json_encode(["status"=>"error", "message"=>"Nama barang dan satuan harus diisi."]);
            break;
        }

        // Check if exists
        $check = $conn->query("SELECT id FROM inventory WHERE nama_barang = '$nama_barang'");
        if ($check && $check->num_rows > 0) {
            echo json_encode(["status"=>"error", "message"=>"Barang sudah ada di inventory."]);
            break;
        }

        $res = $conn->query("INSERT INTO inventory (nama_barang, satuan) VALUES ('$nama_barang', '$satuan')");
        if ($res) {
            echo json_encode(["status"=>"success"]);
        } else {
            echo json_encode(["status"=>"error", "message"=>$conn->error]);
        }
        break;

    case 'del_inventory':
        $id = (int)($_GET['id'] ?? 0);
        if ($id > 0) {
            // Keputusan: barang gudang yang dihapus -> riwayat ledger-nya ikut hilang,
            // supaya tidak ada data yatim yang nyangkut di Marajo / laporan lain.
            $conn->query("DELETE FROM stok_gudang_ledger WHERE inventory_id=$id");
            $conn->query("DELETE FROM inventory WHERE id=$id");
        }
        echo json_encode(["status"=>"success"]);
        break;

    // ── MASTER STOK ───────────────────────────────────
    case 'get_master_stok':
        $res = $conn->query("SELECT * FROM stok_master ORDER BY nama_item ASC");
        echo json_encode($res ? $res->fetch_all(MYSQLI_ASSOC) : []);
        break;

    case 'save_master_stok':
        $nama = $conn->real_escape_string($input['nama'] ?? '');
        $conn->query("INSERT IGNORE INTO stok_master (nama_item) VALUES ('$nama')");
        echo json_encode(["status"=>"success"]);
        break;

    // Hubungkan / lepas barang Stok Harian dari Bahan Baku (bahan_id 0 = lepas)
    case 'set_master_bahan':
        $mid = (int)($input['id'] ?? 0);
        $bid = (int)($input['bahan_id'] ?? 0);
        $bidSql = $bid > 0 ? $bid : 'NULL';
        $conn->query("UPDATE stok_master SET bahan_id=$bidSql WHERE id=$mid");
        echo json_encode(["status"=>"success"]);
        break;

    // Dari sisi Bahan Baku: tentukan barang Stok Harian yang terhubung (master_id 0 = lepas). 1 bahan = 1 barang.
    case 'set_bahan_master':
        $bid = (int)($input['bahan_id'] ?? 0);
        $mid = (int)($input['master_id'] ?? 0);
        if ($bid <= 0) { echo json_encode(["status"=>"error","message"=>"Bahan baku tidak valid"]); break; }
        $conn->query("UPDATE stok_master SET bahan_id=NULL WHERE bahan_id=$bid");
        if ($mid > 0) { $conn->query("UPDATE stok_master SET bahan_id=$bid WHERE id=$mid"); }
        echo json_encode(["status"=>"success"]);
        break;

    // Barang Stok Harian: isian laporan sub-gudang AUTO (terkunci) atau manual (hitung fisik)
    case 'set_master_auto':
        $mid  = (int)($input['id'] ?? 0);
        $auto = !empty($input['auto']) ? 1 : 0;
        $conn->query("UPDATE stok_master SET auto_isi=$auto WHERE id=$mid");
        echo json_encode(["status"=>"success"]);
        break;

    case 'del_master_stok':
        $id = (int)($_GET['id'] ?? 0);
        $conn->query("DELETE FROM stok_master WHERE id=$id");
        echo json_encode(["status"=>"success"]);
        break;

    // ── LAPORAN STOK ──────────────────────────────────
    case 'get_laporan_stok':
        $role  = $_GET['role'] ?? 'Staff';
        $akses = $_GET['cabang'] ?? '';
        if ($role === 'Owner' || $role === 'VIP' || $akses === 'Semua') {
            $sql = "SELECT * FROM stok_history ORDER BY waktu DESC LIMIT 100";
        } elseif (empty($akses)) {
            echo json_encode([]); break;
        } else {
            $cabangArr  = explode(',', $akses);
            $cleanCabang = array_map(fn($i) => "'".$conn->real_escape_string(trim($i))."'", $cabangArr);
            $cabangList  = implode(',', $cleanCabang);
            $sql = "SELECT * FROM stok_history WHERE cabang IN ($cabangList) ORDER BY waktu DESC LIMIT 50";
        }
        $res = $conn->query($sql);
        echo json_encode($res ? $res->fetch_all(MYSQLI_ASSOC) : []);
        break;

    case 'save_laporan_stok':
        $rid = $conn->real_escape_string($input['report_id'] ?? '');
        $pt  = $conn->real_escape_string($input['petugas'] ?? '');
        $cb  = $conn->real_escape_string($input['cabang'] ?? '');
        $it  = $conn->real_escape_string(json_encode($input['items'] ?? []));
        $sql = "INSERT INTO stok_history (report_id, petugas, cabang, items_json) VALUES ('$rid','$pt','$cb','$it')
                ON DUPLICATE KEY UPDATE petugas='$pt', cabang='$cb', items_json='$it'";
        if ($conn->query($sql)) {
            // Cabang ambil stok -> kurangi sub-gudang (kecuali dimsum)
            $rw = $conn->query("SELECT DATE(waktu) AS tgl FROM stok_history WHERE report_id='$rid' LIMIT 1");
            $tglAmbil = ($rw && ($rowW = $rw->fetch_assoc())) ? $rowW['tgl'] : date('Y-m-d');
            hokiSinkronLedgerAmbil($conn, trim($input['report_id'] ?? ''), trim($input['cabang'] ?? ''), $input['items'] ?? [], $tglAmbil);
            echo json_encode(["status"=>"success"]);
        } else {
            echo json_encode(["status"=>"error","message"=>$conn->error]);
        }
        break;

    case 'del_laporan_stok':
        $id = (int)($_GET['id'] ?? 0);
        $rdl = $conn->query("SELECT report_id, cabang FROM stok_history WHERE id=$id");
        if ($rdl && ($rowDl = $rdl->fetch_assoc())) {
            hokiSinkronLedgerAmbil($conn, $rowDl['report_id'], $rowDl['cabang'], null, date('Y-m-d'));
        }
        $conn->query("DELETE FROM stok_history WHERE id=$id");
        echo json_encode(["status"=>"success"]);
        break;

    // ── LAPORAN RESTOCK ───────────────────────────────
    case 'get_laporan_restock':
        $role  = $_GET['role'] ?? 'Staff';
        $akses = $_GET['cabang'] ?? '';
        if ($role === 'Owner' || $role === 'VIP' || $akses === 'Semua') {
            $sql = "SELECT * FROM restock_history ORDER BY id DESC LIMIT 100";
        } else {
            $cabangArr  = explode(',', $akses);
            $cleanCabang = array_map(fn($i) => "'".$conn->real_escape_string(trim($i))."'", $cabangArr);
            $cabangList  = implode(',', $cleanCabang);
            $sql = "SELECT * FROM restock_history WHERE cabang IN ($cabangList) ORDER BY id DESC LIMIT 50";
        }
        $res = $conn->query($sql);
        echo json_encode($res ? $res->fetch_all(MYSQLI_ASSOC) : []);
        break;

    case 'save_laporan_restock':
        $rid = $conn->real_escape_string($input['id'] ?? '');
        $wkt = $conn->real_escape_string($input['waktu'] ?? '');
        $pt  = $conn->real_escape_string($input['petugas'] ?? '');
        $cb  = $conn->real_escape_string($input['cabang'] ?? '');
        $it  = $conn->real_escape_string(json_encode($input['items'] ?? []));
        $sql = "INSERT INTO restock_history (report_id, waktu_teks, petugas, cabang, items_json) VALUES ('$rid','$wkt','$pt','$cb','$it')";
        $conn->query($sql);
        echo json_encode(["status"=>"success"]);
        break;

    case 'del_laporan_restock':
        $id = (int)($_GET['id'] ?? 0);
        $conn->query("DELETE FROM restock_history WHERE id=$id");
        echo json_encode(["status"=>"success"]);
        break;

    // ── BUKU KAS / BELANJA ────────────────────────────
    case 'get_kas_jenis':
        $res = $conn->query("SELECT nama_jenis FROM hoki_kas_jenis ORDER BY nama_jenis ASC");
        echo json_encode($res ? $res->fetch_all(MYSQLI_ASSOC) : []);
        break;

    case 'save_kas_jenis':
        $nama = $conn->real_escape_string($input['nama'] ?? '');
        $conn->query("INSERT IGNORE INTO hoki_kas_jenis (nama_jenis) VALUES ('$nama')");
        echo json_encode(["status"=>"success"]);
        break;

    case 'del_kas_jenis':
        $nama = $conn->real_escape_string($_GET['nama'] ?? '');
        $conn->query("DELETE FROM hoki_kas_jenis WHERE nama_jenis='$nama'");
        echo json_encode(["status"=>"success"]);
        break;

    case 'get_kas_data':
        $role  = $_GET['role'] ?? '';
        $akses = $_GET['cabang'] ?? '';
        $tglMulai   = isset($_GET['tgl_mulai']) ? $conn->real_escape_string($_GET['tgl_mulai']) : '';
        $tglSelesai = isset($_GET['tgl_selesai']) ? $conn->real_escape_string($_GET['tgl_selesai']) : '';
        
        $where = [];
        if (!($role === 'Owner' || $role === 'VIP' || $akses === 'Semua')) {
            $cabangArr  = explode(',', $akses);
            $cleanCabang = array_map(fn($i) => "'".$conn->real_escape_string(trim($i))."'", $cabangArr);
            $cabangList  = implode(',', $cleanCabang);
            $where[] = "cabang IN ($cabangList)";
        }

        if ($tglMulai) {
            $where[] = "waktu >= '{$tglMulai} 00:00:00'";
        }
        if ($tglSelesai) {
            $where[] = "waktu <= '{$tglSelesai} 23:59:59'";
        }

        $whereClause = count($where) > 0 ? "WHERE " . implode(" AND ", $where) : "";
        $limitClause = ($tglMulai || $tglSelesai) ? "" : "LIMIT 2000";

        $sql = "SELECT * FROM hoki_kas_data $whereClause ORDER BY waktu DESC $limitClause";
        
        $res = $conn->query($sql);
        echo json_encode($res ? $res->fetch_all(MYSQLI_ASSOC) : []);
        break;

    case 'save_kas_data':
        $wkt = $conn->real_escape_string($input['waktu'] ?? '');
        $usr = $conn->real_escape_string($input['user'] ?? '');
        $jns = $conn->real_escape_string($input['jenis'] ?? '');
        $nam = $conn->real_escape_string($input['nama'] ?? '');
        $qty = (int)($input['qty'] ?? 1);
        $mod = $conn->real_escape_string($input['mode'] ?? '');
        $nom = (int)($input['nominal'] ?? 0);
        $ket = $conn->real_escape_string($input['ket'] ?? '');
        $cab = $conn->real_escape_string($input['cabang'] ?? '');
        $conn->query("INSERT INTO hoki_kas_data (waktu, user, jenis, nama, qty, mode, nominal, ket, cabang) VALUES ('$wkt','$usr','$jns','$nam',$qty,'$mod',$nom,'$ket','$cab')");
        echo json_encode(["status"=>"success"]);
        break;

    case 'edit_kas_data':
        $id  = (int)($input['id'] ?? 0);
        $wkt = $conn->real_escape_string($input['waktu'] ?? '');
        $usr = $conn->real_escape_string($input['user'] ?? '');
        $jns = $conn->real_escape_string($input['jenis'] ?? '');
        $nam = $conn->real_escape_string($input['nama'] ?? '');
        $qty = (int)($input['qty'] ?? 1);
        $mod = $conn->real_escape_string($input['mode'] ?? '');
        $nom = (int)($input['nominal'] ?? 0);
        $ket = $conn->real_escape_string($input['ket'] ?? '');
        $cab = $conn->real_escape_string($input['cabang'] ?? '');

        $conn->query("UPDATE hoki_kas_data SET waktu='$wkt', user='$usr', jenis='$jns', nama='$nam', qty=$qty, mode='$mod', nominal=$nom, ket='$ket', cabang='$cab' WHERE id=$id");
        echo json_encode(["status"=>"success"]);
        break;

    case 'del_kas_data':
        // ── GUARD: hanya role VIP ──
        $tkn  = $conn->real_escape_string($_GET['token'] ?? '');
        $uname= $conn->real_escape_string($_GET['user']  ?? '');
        $chk  = $conn->query("SELECT role FROM users WHERE LOWER(username)=LOWER('$uname') AND session_token='$tkn'");
        $actor= ($chk && $chk->num_rows > 0) ? $chk->fetch_assoc() : null;
        if (!$actor || $actor['role'] !== 'VIP') {
            http_response_code(403);
            echo json_encode(["status"=>"error","message"=>"Akses ditolak! Hanya VIP yang dapat menghapus catatan."]);
            break;
        }
        $id = (int)($_GET['id'] ?? 0);
        $conn->query("DELETE FROM hoki_kas_data WHERE id=$id");
        echo json_encode(["status"=>"success"]);
        break;

    // ── LAPORAN SETTLEMENT / KEUANGAN ─────────────────
    case 'get_laporan_history':
        $role  = $_GET['role'] ?? 'Staff';
        $akses = $_GET['cabang'] ?? '';
        
        // Tangkap parameter tanggal yang dikirim dari tombol Cari
        $tglMulai   = isset($_GET['tgl_mulai']) ? $conn->real_escape_string($_GET['tgl_mulai']) : '';
        $tglSelesai = isset($_GET['tgl_selesai']) ? $conn->real_escape_string($_GET['tgl_selesai']) : '';

        $where = [];

        // Filter berdasarkan hak akses cabang
        if (!($role === 'Owner' || $role === 'VIP' || $akses === 'Semua')) {
            $cabangArr   = explode(',', $akses);
            $cleanCabang = array_map(fn($i) => "'".$conn->real_escape_string(trim($i))."'", $cabangArr);
            $cabangList  = implode(',', $cleanCabang);
            $where[] = "cabang IN ($cabangList)";
        }

        // Filter berdasarkan tanggal jika parameter dikirim dari tombol Cari
        if ($tglMulai) {
            $where[] = "waktu >= '{$tglMulai} 00:00:00'";
        }
        if ($tglSelesai) {
            $where[] = "waktu <= '{$tglSelesai} 23:59:59'";
        }

        // Gabungkan semua filter kondisi WHERE
        $whereClause = count($where) > 0 ? "WHERE " . implode(" AND ", $where) : "";
        
        // Batasi default 200 data teratas jika tidak sedang memfilter tanggal agar query tetap instan
        $limitClause = ($tglMulai || $tglSelesai) ? "" : "LIMIT 200";

        $sql = "SELECT *, DATE_FORMAT(waktu,'%Y-%m-%d %H:%i:%s') as waktu 
                FROM laporan_settlement 
                $whereClause 
                ORDER BY waktu DESC 
                $limitClause";

        $res = $conn->query($sql);
        echo json_encode($res ? $res->fetch_all(MYSQLI_ASSOC) : []);
        break;

    // Sisa stok per item dari laporan penjualan TERAKHIR sebuah cabang sebelum tanggal tertentu
    // (dipakai utk prefill "Awal" laporan malam = sisa semalam + ambil pagi).
    case 'get_sisa_terakhir':
        $cb  = $conn->real_escape_string($_GET['cabang'] ?? '');
        $sbl = $_GET['sebelum'] ?? '';
        if ($cb === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $sbl)) {
            echo json_encode(["tgl" => null, "items" => []]);
            break;
        }
        $res = $conn->query("SELECT DATE(waktu) AS tgl, waktu AS wk, audit_json FROM laporan_settlement
                             WHERE cabang='$cb' AND waktu < '$sbl 00:00:00'
                             ORDER BY waktu DESC LIMIT 1");
        $row = $res ? $res->fetch_assoc() : null;
        $items = [];
        if ($row) {
            foreach ((json_decode($row['audit_json'] ?? '[]', true) ?: []) as $it) {
                $items[(int)($it['bahanId'] ?? 0) . '|' . ($it['nama'] ?? '')] = [
                    'bahanId' => (int)($it['bahanId'] ?? 0),
                    'nama'    => $it['nama'] ?? '',
                    'sisa'    => (float)($it['sisa'] ?? 0),
                ];
            }
        }
        // Koreksi manual (Warehouse > Cabang) sesudah laporan terakhir s/d tanggal laporan yg sedang dibuka
        $sampaiTgl = $_GET['sampai'] ?? $sbl;
        $man = hokiManualCabang($conn, $cb, $row ? $row['wk'] : null, $sampaiTgl);
        foreach ($man as $bid => $q) {
            $ketemu = false;
            foreach ($items as $k => $v) { if ($v['bahanId'] === $bid) { $items[$k]['sisa'] += $q; $ketemu = true; } }
            if (!$ketemu) { $items["$bid|"] = ['bahanId'=>$bid, 'nama'=>'', 'sisa'=>$q]; }
        }
        echo json_encode(["tgl" => $row ? $row['tgl'] : null, "items" => array_values($items)]);
        break;

    case 'save_laporan':
        $ridRaw  = trim($input['report_id'] ?? '');
        $rid     = $conn->real_escape_string($ridRaw);
        $petugas = $conn->real_escape_string($input['petugas'] ?? '');
        $cb      = $conn->real_escape_string($input['cabang'] ?? '');
        $mt      = $conn->real_escape_string(json_encode($input['metode'] ?? []));
        $au_data = $input['audit'] ?? [];
        $au      = $conn->real_escape_string(json_encode($au_data));
        $ex      = $conn->real_escape_string(json_encode($input['expens'] ?? []));
        $tt      = (int)($input['total'] ?? 0);

        // AMBIL WAKTU: Jika dari JS ada, pakai itu. Jika tidak ada, baru pakai jam sekarang.
        $wkt     = $conn->real_escape_string($input['waktu'] ?? date('Y-m-d H:i:s'));

        // Konversi ke format YYYY-MM-DD untuk tabel ledger
        $tglOnly = date('Y-m-d', strtotime($wkt));

        // GUARD WAJIB: report_id dipakai di bawah untuk "DELETE ... WHERE catatan LIKE
        // '%$rid%'" (hapus entri ledger lama punya laporan INI sebelum insert ulang,
        // supaya edit/resubmit laporan tidak dobel). Kalau report_id kosong/rusak
        // (mis. elemen #reportID belum sempat terisi karena fetchLaporanData() gagal),
        // LIKE '%%' itu cocok ke SEMUA baris dan MENGHAPUS SELURUH warehouse_ledger -
        // ini penyebab kejadian hilangnya riwayat stok gudang 2026-09-30. Tolak di sini
        // sebelum sempat menyentuh DB sama sekali.
        if ($ridRaw === '' || strlen($ridRaw) < 5) {
            echo json_encode(["status" => "error", "message" => "ID laporan tidak valid/kosong. Muat ulang halaman lalu coba simpan lagi."]);
            break;
        }

        $sql = "INSERT INTO laporan_settlement (report_id, waktu, petugas, cabang, metode_json, audit_json, pengeluaran_json, grand_total)
                VALUES ('$rid','$wkt','$petugas','$cb','$mt','$au','$ex',$tt)
                ON DUPLICATE KEY UPDATE waktu='$wkt', petugas='$petugas', cabang='$cb', metode_json='$mt', audit_json='$au', pengeluaran_json='$ex', grand_total=$tt";

        if ($conn->query($sql)) {
            // Lapis pertahanan kedua: selain report_id sudah divalidasi non-kosong di
            // atas, hapus ledger lama laporan ini di-scope juga ke cabang yang sama DAN
            // ke pola persis "(report_id)" seperti saat di-insert - supaya walau rid
            // suatu saat kebetulan generik, blast radius-nya maksimal cuma 1 cabang,
            // bukan seluruh tabel.
            // Cabang biasa: bahan ber-model 'ambil' TIDAK ditulis lagi ke ledger (sudah dikurangi saat diambil).
            // Baris lama laporan ini utk bahan tsb (data sebelum aturan ini) dibiarkan, jangan ikut terhapus.
            $cabangBiasa = (hokiTipeLokasi($conn, trim($input['cabang'] ?? '')) === 'cabang');
            $lindungi = '';
            if ($cabangBiasa) {
                $idsAmbil = [];
                $rAmb = $conn->query("SELECT id FROM bahan_baku WHERE model_awal = 'ambil'");
                while ($rAmb && $rowAmb = $rAmb->fetch_assoc()) { $idsAmbil[] = (int)$rowAmb['id']; }
                if ($idsAmbil) { $lindungi = ' AND (bahan_id IS NULL OR bahan_id NOT IN (' . implode(',', $idsAmbil) . '))'; }
            }
            $stmtDelLedger = $conn->prepare("DELETE FROM warehouse_ledger WHERE cabang = ? AND catatan LIKE CONCAT('%(', ?, ')%')" . $lindungi);
            $stmtDelLedger->bind_param('ss', $cb, $rid);
            $stmtDelLedger->execute();

            // Keputusan: semua item audit HARUS dari menu Bahan Baku (punya bahanId). Item custom
            // tanpa bahanId tidak lagi ditulis ke ledger - dicatat di $dilewati & dilaporkan balik.
            $dilewati = [];
            // Cabang biasa: non-dimsum sudah dikurangi dari sub-gudang saat DIAMBIL (Stok Harian), jadi Laku
            // tidak dicatat lagi ke ledger sub-gudang (hindari dobel). Dimsum & sub-gudang sendiri tetap.
            foreach ($au_data as $item) {
                $laku = (float)($item['laku'] ?? 0);
                if ($laku > 0) {
                    $bahanIdItem = (int)($item['bahanId'] ?? 0);
                    $namaRaw     = trim($item['nama'] ?? '');
                    $rbb = $bahanIdItem > 0 ? $conn->query("SELECT nama, satuan, model_awal FROM bahan_baku WHERE id=$bahanIdItem") : null;
                    $bbRow = $rbb ? $rbb->fetch_assoc() : null;
                    if (!$bbRow) { $dilewati[] = $namaRaw; continue; }
                    if ($cabangBiasa && $bbRow['model_awal'] === 'ambil') { continue; }
                    $satuanRaw = trim($bbRow['satuan'] ?? '');
                    $skuDisplay = $satuanRaw !== '' ? "{$bbRow['nama']} ($satuanRaw)" : $bbRow['nama'];
                    $namaItem = $conn->real_escape_string($skuDisplay);
                    $ket = "Laporan $cb ($rid)";

                    $conn->query("INSERT INTO warehouse_ledger (tgl, sku, bahan_id, masuk, keluar, cabang, catatan)
                                  VALUES ('$tglOnly', '$namaItem', $bahanIdItem, 0, $laku, '$cb', '$ket')");
                }
            }
            echo json_encode(["status" => "success", "dilewati" => $dilewati]);
        }
        break;

    case 'del_laporan':
        $rid = (int)($_GET['id'] ?? 0);
        $conn->query("DELETE FROM laporan_settlement WHERE id=$rid");
        echo json_encode(["status"=>"success"]);
        break;

    // ── BAHAN BAKU ────────────────────────────────────
    case 'get_bahan_baku':
        $res = $conn->query("SELECT b.*,
                (SELECT m.id FROM stok_master m WHERE m.bahan_id = b.id ORDER BY m.id LIMIT 1) AS master_id,
                (SELECT m.nama_item FROM stok_master m WHERE m.bahan_id = b.id ORDER BY m.id LIMIT 1) AS master_nama
                FROM bahan_baku b ORDER BY b.nama ASC");
        echo json_encode($res ? $res->fetch_all(MYSQLI_ASSOC) : []);
        break;

    case 'save_bahan_baku':
        $id      = (int)($input['id'] ?? 0);
        $namaRaw = trim($input['nama'] ?? '');
        $nama = $conn->real_escape_string($namaRaw);
        $hrg  = (float)($input['harga'] ?? 0);
        $byk  = (float)($input['banyak'] ?? 0);
        $sat  = $conn->real_escape_string($input['satuan'] ?? '');
        $hs   = $byk > 0 ? $hrg / $byk : 0;
        $stokHarian = !empty($input['is_stok_harian']) ? 1 : 0;
        // is_dimsum hanya diubah kalau dikirim (toggle audit dari tabel tidak menimpanya)
        $dimsumKirim = array_key_exists('is_dimsum', $input);
        $dimsum      = !empty($input['is_dimsum']) ? 1 : 0;
        // model_awal (manual/ambil/laku) hanya diubah kalau dikirim; is_dimsum ikut disinkronkan
        $modelKirim = array_key_exists('model_awal', $input) && in_array($input['model_awal'], ['manual','ambil','laku'], true);
        $model      = $modelKirim ? $input['model_awal'] : 'manual';
        if ($modelKirim) { $dimsumKirim = true; $dimsum = ($model === 'laku') ? 1 : 0; }
        $modelSql = $modelKirim ? ", model_awal='$model'" : '';

        // Cegah nama bahan baku duplikat (case-insensitive) - dulu nama jadi identity key
        // string di warehouse_ledger.sku, dua bahan dgn nama sama (beda casing) bikin histori
        // kebagi/duplikat. Dicek sebelum insert MAUPUN rename lewat edit (exclude diri sendiri).
        $dupStmt = $conn->prepare("SELECT id FROM bahan_baku WHERE LOWER(TRIM(nama)) = LOWER(?) AND id != ?");
        $namaLower = strtolower($namaRaw);
        $dupStmt->bind_param('si', $namaLower, $id);
        $dupStmt->execute();
        if ($dupStmt->get_result()->fetch_assoc()) {
            echo json_encode(["status" => "error", "message" => "Nama bahan baku \"$namaRaw\" sudah terdaftar. Gunakan nama lain atau edit data yang sudah ada."]);
            break;
        }

        if ($id > 0) {
            $sql = "UPDATE bahan_baku SET nama='$nama', harga=$hrg, banyak=$byk, satuan='$sat', harga_satuan=$hs, is_stok_harian=$stokHarian" . ($dimsumKirim ? ", is_dimsum=$dimsum" : '') . $modelSql . " WHERE id=$id";
        } else {
            $sql = "INSERT INTO bahan_baku (nama, harga, banyak, satuan, harga_satuan, is_stok_harian, is_dimsum, model_awal) VALUES ('$nama',$hrg,$byk,'$sat',$hs,$stokHarian,$dimsum,'$model')";
        }

        if ($conn->query($sql)) {
            // ── LOGIKA OTOMATISASI HPP ──
            // 1. Update subtotal di semua rincian HPP yang menggunakan bahan ini
            $conn->query("UPDATE hpp_produk_detail d 
                          JOIN bahan_baku b ON d.bahan_id = b.id 
                          SET d.subtotal = d.qty * b.harga_satuan 
                          WHERE d.bahan_id = " . ($id > 0 ? $id : $conn->insert_id));

            // 2. Hitung ulang total harga_pokok di tabel hpp_produk
            $conn->query("UPDATE hpp_produk h 
                          SET harga_pokok = (
                              SELECT SUM(subtotal) 
                              FROM hpp_produk_detail 
                              WHERE hpp_id = h.id
                          )");

            // 3. Sinkronkan nilai HPP baru ke tabel produk utama berdasarkan SKU
            $conn->query("UPDATE produk p 
                          JOIN hpp_produk h ON p.sku = h.sku 
                          SET p.hpp = h.harga_pokok");

            echo json_encode(["status" => "success"]);
        } else {
            echo json_encode(["status" => "error", "message" => $conn->error]);
        }
        break;

    case 'del_bahan_baku':
        $id = (int)($_GET['id'] ?? 0);
        $conn->query("DELETE FROM bahan_baku WHERE id=$id");
        echo json_encode(["status"=>"success"]);
        break;

    // ── HPP PRODUK ────────────────────────────────────
    case 'get_hpp_produk':
        $res  = $conn->query("SELECT * FROM hpp_produk ORDER BY nama_produk ASC");
        $list = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
        foreach ($list as &$h) {
            $hid = (int)$h['id'];
            $dr  = $conn->query("SELECT d.bahan_id, d.qty, d.subtotal, b.nama, b.satuan, b.harga_satuan
                                 FROM hpp_produk_detail d
                                 LEFT JOIN bahan_baku b ON b.id = d.bahan_id
                                 WHERE d.hpp_id = $hid");
            $details = $dr ? $dr->fetch_all(MYSQLI_ASSOC) : [];
            
            // Recalculate real HPP dynamically based on current raw material prices
            $real_hpp = 0;
            foreach ($details as $d) {
                $real_hpp += (float)($d['harga_satuan'] ?? 0) * (float)($d['qty'] ?? 0);
            }
            $h['harga_pokok'] = round($real_hpp); // Bulatkan agar tidak ada desimal
            $h['detail_json'] = json_encode($details);
        }
        unset($h);
        echo json_encode($list);
        break;

    case 'save_hpp_produk':
        $id    = (int)($input['id'] ?? 0);
        $nama  = $conn->real_escape_string($input['nama_produk'] ?? '');
        $sku   = $conn->real_escape_string($input['sku'] ?? '');
        $hpp   = (float)($input['harga_pokok'] ?? 0);
        $bahan = $input['bahan'] ?? [];

        if ($id > 0) {
            $conn->query("UPDATE hpp_produk SET nama_produk='$nama', sku='$sku', harga_pokok=$hpp WHERE id=$id");
            $conn->query("DELETE FROM hpp_produk_detail WHERE hpp_id=$id");
        } else {
            $conn->query("INSERT INTO hpp_produk (nama_produk, sku, harga_pokok) VALUES ('$nama','$sku',$hpp)");
            $id = $conn->insert_id;
        }

        foreach ($bahan as $b) {
            $bid  = (int)($b['bahan_id'] ?? 0);
            $qty  = (float)($b['qty'] ?? 0);
            $sub  = (float)($b['subtotal'] ?? 0);
            $conn->query("INSERT INTO hpp_produk_detail (hpp_id, bahan_id, qty, subtotal) VALUES ($id,$bid,$qty,$sub)");
        }

        // Hitung ulang harga_pokok dari rincian bahan yang BARU DIINSERT (bukan
        // percaya $hpp kiriman client - sama seperti pola otomatisasi HPP di
        // save_bahan_baku). COALESCE ke 0 supaya kalau daftar bahan kosong,
        // harga_pokok jadi 0 (bukan NULL yang bisa ngerusak produk.hpp).
        $conn->query("UPDATE hpp_produk SET harga_pokok = (
            SELECT COALESCE(SUM(subtotal), 0) FROM hpp_produk_detail WHERE hpp_id = $id
        ) WHERE id = $id");

        // Sync HPP ke tabel produk berdasarkan SKU, pakai nilai yang baru saja
        // dihitung ulang di atas (bukan $hpp) supaya produk.hpp & hpp_produk.harga_pokok
        // selalu satu sumber kebenaran yang sama.
        $conn->query("UPDATE produk p JOIN hpp_produk h ON p.sku = h.sku
                      SET p.hpp = h.harga_pokok WHERE h.id = $id");

        echo json_encode(["status"=>"success"]);
        break;

    case 'del_hpp_produk':
        $id = (int)($_GET['id'] ?? 0);
        $conn->query("DELETE FROM hpp_produk_detail WHERE hpp_id=$id");
        $conn->query("DELETE FROM hpp_produk WHERE id=$id");
        echo json_encode(["status"=>"success"]);
        break;

    // ── WAREHOUSE STOK ────────────────────────────────
    case 'get_warehouse_stok':
        $tgl = $conn->real_escape_string($_GET['tgl'] ?? date('Y-m-d'));
        $res = $conn->query("SELECT bahan_id, stok_awal, stok_masuk FROM warehouse_stok WHERE tgl='$tgl'");
        echo json_encode($res ? $res->fetch_all(MYSQLI_ASSOC) : []);
        break;

    case 'save_warehouse_stok':
        $tgl   = $conn->real_escape_string($input['tgl'] ?? date('Y-m-d'));
        $items = $input['items'] ?? [];
        $ok    = true;
        foreach ($items as $item) {
            $bid  = (int)($item['bahan_id'] ?? 0);
            $awal = (float)($item['stok_awal'] ?? 0);
            if ($bid <= 0) continue;
            $r = $conn->query("INSERT INTO warehouse_stok (tgl, bahan_id, stok_awal)
                VALUES ('$tgl', $bid, $awal)
                ON DUPLICATE KEY UPDATE stok_awal=$awal");
            if (!$r) $ok = false;
        }
        echo json_encode($ok ? ["status"=>"success"] : ["status"=>"error","message"=>$conn->error]);
        break;

    // ── WAREHOUSE LEDGER: BAHAN BAKU (tabel warehouse_ledger, kunci bahan_id) ──
    // Stok Gudang manual TIDAK ada di sini - lihat *_gudang_* di bawah.
    case 'get_warehouse_ledger':
        $bahanIdReq = (int)($_GET['bahan_id'] ?? 0);
        if ($bahanIdReq <= 0) { echo json_encode([]); break; }
        $res = $conn->query("SELECT *, DATE_FORMAT(tgl, '%d/%m/%Y') as waktu_tampil
                             FROM warehouse_ledger
                             WHERE bahan_id=$bahanIdReq
                             ORDER BY tgl ASC, created_at ASC, id ASC");
        $history = [];
        $saldo = 0;
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $masuk  = (float)$row['masuk'];
                $keluar = (float)$row['keluar'];
                $saldo  = $saldo + $masuk - $keluar;
                $history[] = [
                    'id'      => $row['id'],
                    'tgl'     => $row['waktu_tampil'],
                    'catatan' => $row['catatan'] ?: ($masuk > 0 ? 'Input Manual' : 'Penjualan'),
                    'masuk'   => $masuk,
                    'keluar'  => $keluar,
                    'sisa'    => $saldo
                ];
            }
        }
        echo json_encode(array_reverse($history));
        break;

    // Sisa stok SEMUA bahan baku sekaligus: {"bid:<id>": sisa}. Murni per bahan_id.
    case 'get_warehouse_stok_semua':
        $res = $conn->query("SELECT bahan_id, COALESCE(SUM(masuk),0) - COALESCE(SUM(keluar),0) AS sisa
                             FROM warehouse_ledger WHERE bahan_id > 0 GROUP BY bahan_id");
        $stokMap = [];
        if ($res) {
            while ($row = $res->fetch_assoc()) $stokMap['bid:' . (int)$row['bahan_id']] = (float)$row['sisa'];
        }
        echo json_encode($stokMap);
        break;

    case 'delete_warehouse_ledger':
        $data = json_decode(file_get_contents('php://input'), true);
        $id = (int)($data['id'] ?? 0);
        if ($id <= 0) {
            echo json_encode(['status' => 'error', 'message' => 'ID tidak ditemukan di server']);
            break;
        }
        $conn->query("DELETE FROM warehouse_ledger WHERE id = $id");
        echo json_encode($conn->affected_rows > 0
            ? ['status' => 'success', 'message' => 'Data berhasil dihapus']
            : ['status' => 'error', 'message' => 'Data sudah tidak ada']);
        break;

    case 'save_warehouse_masuk':
        $bahanId = (int)($input['bahan_id'] ?? 0);
        $masuk   = (float)($input['masuk']   ?? 0);
        $keluar  = (float)($input['keluar']  ?? 0);
        $catatan = $conn->real_escape_string($input['catatan'] ?? '');
        $tgl     = $conn->real_escape_string($input['tgl']     ?? date('Y-m-d'));
        if ($bahanId <= 0 || ($masuk <= 0 && $keluar <= 0)) { echo json_encode(['status'=>'error','message'=>'Data tidak valid (bahan baku wajib dipilih dari menu Bahan Baku)']); break; }
        $rb = $conn->query("SELECT nama, satuan FROM bahan_baku WHERE id=$bahanId");
        $bb = $rb ? $rb->fetch_assoc() : null;
        if (!$bb) { echo json_encode(['status'=>'error','message'=>'Bahan baku tidak ditemukan']); break; }
        $skuDisp = $conn->real_escape_string($bb['satuan'] !== '' && $bb['satuan'] !== null ? "{$bb['nama']} ({$bb['satuan']})" : $bb['nama']);
        $ok = $conn->query("INSERT INTO warehouse_ledger (tgl, sku, bahan_id, masuk, keluar, catatan) VALUES ('$tgl','$skuDisp',$bahanId,$masuk,$keluar,'$catatan')");
        echo json_encode($ok ? ['status'=>'success'] : ['status'=>'error','message'=>$conn->error]);
        break;

    // ── STOK GUDANG MANUAL (tabel stok_gudang_ledger, kunci inventory_id) ──
    case 'get_gudang_ledger':
        $invId = (int)($_GET['inventory_id'] ?? 0);
        if ($invId <= 0) { echo json_encode([]); break; }
        $res = $conn->query("SELECT *, DATE_FORMAT(tgl, '%d/%m/%Y') as waktu_tampil
                             FROM stok_gudang_ledger
                             WHERE inventory_id=$invId
                             ORDER BY tgl ASC, created_at ASC, id ASC");
        $history = [];
        $saldo = 0;
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $masuk  = (float)$row['masuk'];
                $keluar = (float)$row['keluar'];
                $saldo  = $saldo + $masuk - $keluar;
                $history[] = [
                    'id'      => $row['id'],
                    'tgl'     => $row['waktu_tampil'],
                    'catatan' => $row['catatan'] ?: ($masuk > 0 ? 'Input Manual' : 'Penjualan'),
                    'masuk'   => $masuk,
                    'keluar'  => $keluar,
                    'sisa'    => $saldo
                ];
            }
        }
        echo json_encode(array_reverse($history));
        break;

    // {"inv:<inventory_id>": sisa}
    case 'get_gudang_stok_semua':
        $res = $conn->query("SELECT inventory_id, COALESCE(SUM(masuk),0) - COALESCE(SUM(keluar),0) AS sisa
                             FROM stok_gudang_ledger GROUP BY inventory_id");
        $stokMap = [];
        if ($res) {
            while ($row = $res->fetch_assoc()) $stokMap['inv:' . (int)$row['inventory_id']] = (float)$row['sisa'];
        }
        echo json_encode($stokMap);
        break;

    case 'save_gudang_ledger':
        $invId   = (int)($input['inventory_id'] ?? 0);
        $masuk   = (float)($input['masuk']  ?? 0);
        $keluar  = (float)($input['keluar'] ?? 0);
        $catatan = $conn->real_escape_string($input['catatan'] ?? '');
        $tgl     = $conn->real_escape_string($input['tgl'] ?? date('Y-m-d'));
        if ($invId <= 0 || ($masuk <= 0 && $keluar <= 0)) { echo json_encode(['status'=>'error','message'=>'Data tidak valid']); break; }
        $ri = $conn->query("SELECT nama_barang FROM inventory WHERE id=$invId");
        $iv = $ri ? $ri->fetch_assoc() : null;
        if (!$iv) { echo json_encode(['status'=>'error','message'=>'Barang gudang tidak ditemukan']); break; }
        $nm = $conn->real_escape_string($iv['nama_barang']);
        $ok = $conn->query("INSERT INTO stok_gudang_ledger (tgl, inventory_id, nama_barang, masuk, keluar, catatan) VALUES ('$tgl',$invId,'$nm',$masuk,$keluar,'$catatan')");
        echo json_encode($ok ? ['status'=>'success'] : ['status'=>'error','message'=>$conn->error]);
        break;

    case 'delete_gudang_ledger':
        $data = json_decode(file_get_contents('php://input'), true);
        $id = (int)($data['id'] ?? 0);
        if ($id <= 0) { echo json_encode(['status' => 'error', 'message' => 'ID tidak ditemukan di server']); break; }
        $conn->query("DELETE FROM stok_gudang_ledger WHERE id = $id");
        echo json_encode($conn->affected_rows > 0
            ? ['status' => 'success', 'message' => 'Data berhasil dihapus']
            : ['status' => 'error', 'message' => 'Data sudah tidak ada']);
        break;


    case 'get_salary_config':
        header('Content-Type: application/json');
        $res = $conn->query("SELECT * FROM hoki_salary_config ORDER BY role_name ASC");
        $data = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
        echo json_encode(is_array($data) ? $data : []);
        break;

    case 'save_salary_config':
        header('Content-Type: application/json');
        $role_name = $conn->real_escape_string($input['role'] ?? '');
        $gaji_weekday = (int)($input['gaji_weekday'] ?? 0);
        $gaji_weekend = (int)($input['gaji_weekend'] ?? 0);
        $gaji_bulanan = (int)($input['gaji_bulanan'] ?? 0);
        $tunjangan_jabatan = (int)($input['tunjangan_jabatan'] ?? 0);
        $bonus_harian = (int)($input['bonus_harian'] ?? 0);
        $bonus_mingguan = (int)($input['bonus_mingguan'] ?? 0);
        $bonus_bulanan = (int)($input['bonus_bulanan'] ?? 0);
        $bonus_harian_jabatan = (int)($input['bonus_harian_jabatan'] ?? 0);
        $bonus_mingguan_jabatan = (int)($input['bonus_mingguan_jabatan'] ?? 0);
        $bonus_bulanan_jabatan = (int)($input['bonus_bulanan_jabatan'] ?? 0);
        $target_omset_harian = (int)($input['target_omset_harian'] ?? 450000);
        $target_omset_mingguan = (int)($input['target_omset_mingguan'] ?? 3500000);
        $target_omset_bulanan_30 = (int)($input['target_omset_bulanan_30'] ?? 15000000);
        $target_omset_bulanan_31 = (int)($input['target_omset_bulanan_31'] ?? 15500000);
        $target_hadir_mingguan = (int)($input['target_hadir_mingguan'] ?? 5);
        $target_hadir_bulanan = (int)($input['target_hadir_bulanan'] ?? 25);

        if (empty($role_name)) { echo json_encode(['status'=>'error','message'=>'Role kosong']); break; }

        $sql = "INSERT INTO hoki_salary_config (role_name, gaji_weekday, gaji_weekend, gaji_bulanan, tunjangan_jabatan, bonus_harian, bonus_mingguan, bonus_bulanan, bonus_harian_jabatan, bonus_mingguan_jabatan, bonus_bulanan_jabatan, target_omset_harian, target_omset_mingguan, target_omset_bulanan_30, target_omset_bulanan_31, target_hadir_mingguan, target_hadir_bulanan)
                VALUES ('$role_name', $gaji_weekday, $gaji_weekend, $gaji_bulanan, $tunjangan_jabatan, $bonus_harian, $bonus_mingguan, $bonus_bulanan, $bonus_harian_jabatan, $bonus_mingguan_jabatan, $bonus_bulanan_jabatan, $target_omset_harian, $target_omset_mingguan, $target_omset_bulanan_30, $target_omset_bulanan_31, $target_hadir_mingguan, $target_hadir_bulanan)
                ON DUPLICATE KEY UPDATE 
                    gaji_weekday = $gaji_weekday,
                    gaji_weekend = $gaji_weekend,
                    gaji_bulanan = $gaji_bulanan,
                    tunjangan_jabatan = $tunjangan_jabatan,
                    bonus_harian = $bonus_harian,
                    bonus_mingguan = $bonus_mingguan,
                    bonus_bulanan = $bonus_bulanan,
                    bonus_harian_jabatan = $bonus_harian_jabatan,
                    bonus_mingguan_jabatan = $bonus_mingguan_jabatan,
                    bonus_bulanan_jabatan = $bonus_bulanan_jabatan,
                    target_omset_harian = $target_omset_harian,
                    target_omset_mingguan = $target_omset_mingguan,
                    target_omset_bulanan_30 = $target_omset_bulanan_30,
                    target_omset_bulanan_31 = $target_omset_bulanan_31,
                    target_hadir_mingguan = $target_hadir_mingguan,
                    target_hadir_bulanan = $target_hadir_bulanan";
        $ok = $conn->query($sql);
        echo json_encode($ok ? ['status'=>'success'] : ['status'=>'error','message'=>$conn->error]);
        break;

    case 'get_hierarchy':
        header('Content-Type: application/json');
        $res = $conn->query("SELECT * FROM hoki_staff_hierarchy ORDER BY atasan_username ASC");
        $data = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
        echo json_encode(is_array($data) ? $data : []);
        break;

    case 'save_hierarchy':
        header('Content-Type: application/json');
        $atasan = $conn->real_escape_string($input['atasan'] ?? '');
        $bawahan = $conn->real_escape_string($input['bawahan'] ?? '');
        if (empty($atasan) || empty($bawahan)) { echo json_encode(['status'=>'error','message'=>'Form tidak lengkap']); break; }
        if ($atasan === $bawahan) { echo json_encode(['status'=>'error','message'=>'Atasan dan Bawahan tidak boleh sama']); break; }

        $ok = $conn->query("INSERT IGNORE INTO hoki_staff_hierarchy (atasan_username, bawahan_username) VALUES ('$atasan', '$bawahan')");
        echo json_encode($ok ? ['status'=>'success'] : ['status'=>'error','message'=>$conn->error]);
        break;

    case 'del_hierarchy':
        header('Content-Type: application/json');
        $id = (int)($_GET['id'] ?? 0);
        $ok = $conn->query("DELETE FROM hoki_staff_hierarchy WHERE id=$id");
        echo json_encode($ok ? ['status'=>'success'] : ['status'=>'error','message'=>$conn->error]);
        break;

    case 'calculate_payroll':
        header('Content-Type: application/json');
        $tgl_mulai = $conn->real_escape_string($_GET['tgl_mulai'] ?? '');
        $tgl_selesai = $conn->real_escape_string($_GET['tgl_selesai'] ?? '');
        
        if (empty($tgl_mulai) || empty($tgl_selesai)) {
            echo json_encode(["status"=>"error","message"=>"Rentang tanggal belum dipilih."]);
            break;
        }

        $satuan_minggu_ini = $tgl_selesai;
        $sabtu_kemarin = date('Y-m-d', strtotime('-1 day', strtotime($satuan_minggu_ini)));
        $minggu_lalu = date('Y-m-d', strtotime('-7 days', strtotime($satuan_minggu_ini)));
        $senin_dua_minggu_lalu = date('Y-m-d', strtotime('-7 days', strtotime($tgl_mulai)));
        $minggu_lalu_penuh = date('Y-m-d', strtotime('-7 days', strtotime($tgl_selesai)));

        if (!$conn) {
            echo json_encode(["status"=>"error","message"=>"Koneksi database gagal atau tidak tersedia."]);
            break;
        }

        $resUsers = $conn->query("SELECT username, fullName, role, cabang FROM users WHERE role != 'Owner' AND role != 'VIP' AND role != 'Investor' ORDER BY fullName ASC");
        if (!$resUsers) {
            echo json_encode(["status"=>"error","message"=>"Query users gagal: " . $conn->error]);
            break;
        }
        $users = $resUsers->fetch_all(MYSQLI_ASSOC);

        $resSalConfig = $conn->query("SELECT * FROM hoki_salary_config");
        if (!$resSalConfig) {
            echo json_encode(["status"=>"error","message"=>"Query salary config gagal: " . $conn->error]);
            break;
        }
        $salConfigsLower = [];
        while ($sc = $resSalConfig->fetch_assoc()) {
            $salConfigsLower[strtolower(trim($sc['role_name']))] = $sc;
        }

        $resHierarchy = $conn->query("SELECT * FROM hoki_staff_hierarchy");
        if (!$resHierarchy) {
            echo json_encode(["status"=>"error","message"=>"Query hierarchy gagal: " . $conn->error]);
            break;
        }
        $atasanMapping = [];
        while ($h = $resHierarchy->fetch_assoc()) {
            $atasanMapping[$h['atasan_username']][] = $h['bawahan_username'];
        }

        // 4. Fetch data settlement for daily salary & daily bonus ($minggu_lalu s/d $sabtu_kemarin)
        $resSettlementGP = $conn->query("SELECT waktu, petugas, cabang, grand_total, DAYOFWEEK(waktu) as dow FROM laporan_settlement WHERE waktu >= '{$minggu_lalu} 00:00:00' AND waktu <= '{$sabtu_kemarin} 23:59:59'");
        if (!$resSettlementGP) {
            echo json_encode(["status"=>"error","message"=>"Query settlement GP gagal: " . $conn->error]);
            break;
        }
        $settlementsGP = $resSettlementGP->fetch_all(MYSQLI_ASSOC);

        $omsetHarianCabangGP = [];
        $kehadiranStaffGP = [];

        foreach ($settlementsGP as $set) {
            $tgl = date('Y-m-d', strtotime($set['waktu']));
            $cab = $set['cabang'];
            $omsetHarianCabangGP[$tgl][$cab] = ($omsetHarianCabangGP[$tgl][$cab] ?? 0) + (int)$set['grand_total'];

            $petugasNames = array_map('trim', preg_split('/[,&]/', $set['petugas']));
            foreach ($users as $u) {
                if (in_array(strtolower($u['username']), array_map('strtolower', $petugasNames)) || in_array(strtolower($u['fullName']), array_map('strtolower', $petugasNames))) {
                    $kehadiranStaffGP[$u['username']][$tgl] = [
                        'cabang' => $cab,
                        'dow' => (int)$set['dow']
                    ];
                }
            }
        }

        // 5. Fetch data settlement for weekly bonus ($senin_dua_minggu_lalu s/d $minggu_lalu_penuh)
        $resSettlementBM = $conn->query("SELECT waktu, petugas, cabang, grand_total FROM laporan_settlement WHERE waktu >= '{$senin_dua_minggu_lalu} 00:00:00' AND waktu <= '{$minggu_lalu_penuh} 23:59:59'");
        if (!$resSettlementBM) {
            echo json_encode(["status"=>"error","message"=>"Query settlement BM gagal: " . $conn->error]);
            break;
        }
        $settlementsBM = $resSettlementBM->fetch_all(MYSQLI_ASSOC);

        $omsetHarianCabangBM = [];
        $kehadiranStaffBM = [];

        foreach ($settlementsBM as $set) {
            $tgl = date('Y-m-d', strtotime($set['waktu']));
            $cab = $set['cabang'];
            $omsetHarianCabangBM[$tgl][$cab] = ($omsetHarianCabangBM[$tgl][$cab] ?? 0) + (int)$set['grand_total'];

            $petugasNames = array_map('trim', preg_split('/[,&]/', $set['petugas']));
            foreach ($users as $u) {
                if (in_array(strtolower($u['username']), array_map('strtolower', $petugasNames)) || in_array(strtolower($u['fullName']), array_map('strtolower', $petugasNames))) {
                    $kehadiranStaffBM[$u['username']][$tgl] = [
                        'cabang' => $cab
                    ];
                }
            }
        }

        // 6. Fetch data settlement for monthly bonus (if transition week)
        $bulan_filter = date('m', strtotime($tgl_mulai));
        $bulan_sekarang = date('m');
        $is_transisi_bulan = ($bulan_filter !== $bulan_sekarang);
        
        $settlementsBB = [];
        $omsetHarianCabangBB = [];
        $kehadiranStaffBB = [];
        $tgl_awal_bulan_lalu = '';
        $tgl_akhir_bulan_lalu = '';

        if ($is_transisi_bulan) {
            $tgl_awal_bulan_lalu = date('Y-m-01', strtotime($tgl_mulai));
            $tgl_akhir_bulan_lalu = date('Y-m-t', strtotime($tgl_mulai));

            $resSettlementBB = $conn->query("SELECT waktu, petugas, cabang, grand_total FROM laporan_settlement WHERE waktu >= '{$tgl_awal_bulan_lalu} 00:00:00' AND waktu <= '{$tgl_akhir_bulan_lalu} 23:59:59'");
            if (!$resSettlementBB) {
                echo json_encode(["status"=>"error","message"=>"Query settlement BB gagal: " . $conn->error]);
                break;
            }
            $settlementsBB = $resSettlementBB->fetch_all(MYSQLI_ASSOC);

            foreach ($settlementsBB as $set) {
                $tgl = date('Y-m-d', strtotime($set['waktu']));
                $cab = $set['cabang'];
                $omsetHarianCabangBB[$tgl][$cab] = ($omsetHarianCabangBB[$tgl][$cab] ?? 0) + (int)$set['grand_total'];

                $petugasNames = array_map('trim', preg_split('/[,&]/', $set['petugas']));
                foreach ($users as $u) {
                    if (in_array(strtolower($u['username']), array_map('strtolower', $petugasNames)) || in_array(strtolower($u['fullName']), array_map('strtolower', $petugasNames))) {
                        $kehadiranStaffBB[$u['username']][$tgl] = [
                            'cabang' => $cab
                        ];
                    }
                }
            }
        }

        $payrollResults = [];
        foreach ($users as $u) {
            $username = $u['username'];
            $role = trim($u['role']);
            $role_lower = strtolower($role);
            if ($role_lower === 'staff' || $role_lower === 'junior staff') {
                $role_lower = 'junior staff';
            }
            $conf = $salConfigsLower[$role_lower] ?? [
                'gaji_weekday' => 0,
                'gaji_weekend' => 0,
                'gaji_bulanan' => 0,
                'tunjangan_jabatan' => 0,
                'bonus_harian' => 0,
                'bonus_mingguan' => 0,
                'bonus_bulanan' => 0,
                'bonus_harian_jabatan' => 0,
                'bonus_mingguan_jabatan' => 0,
                'bonus_bulanan_jabatan' => 0,
                'target_omset_harian' => 450000,
                'target_omset_mingguan' => 3500000,
                'target_omset_bulanan_30' => 15000000,
                'target_omset_bulanan_31' => 15500000,
                'target_hadir_mingguan' => 5,
                'target_hadir_bulanan' => 25
            ];

            // 1. Gaji Pokok & Bonus Harian ($minggu_lalu s/d $sabtu_kemarin)
            $logsKehadiranGP = $kehadiranStaffGP[$username] ?? [];
            $daysWeekday = 0;
            $daysWeekend = 0;
            $subtotalWeekday = 0;
            $subtotalWeekend = 0;
            $totalBonusHarian = 0;
            $qtyBonusHarian = 0;
            $totalOmsetStaffGP = 0;
            $rincian = [];

            foreach ($logsKehadiranGP as $tgl => $log) {
                $cabOmset = $omsetHarianCabangGP[$tgl][$log['cabang']] ?? 0;
                $totalOmsetStaffGP += $cabOmset;

                $dow = (int)$log['dow'];
                if ($dow === 1 || $dow === 7) { // 1 = Minggu, 7 = Sabtu -> WEEKEND
                    $daysWeekend++;
                    $subtotalWeekend += (int)$conf['gaji_weekend'];
                } else if ($dow >= 2 && $dow <= 6) { // 2 s/d 6 = Senin s/d Jumat -> WEEKDAY
                    $daysWeekday++;
                    $subtotalWeekday += (int)$conf['gaji_weekday'];
                }

                if ($cabOmset >= (int)$conf['target_omset_harian'] && (int)$conf['bonus_harian'] > 0) {
                    $totalBonusHarian += (int)$conf['bonus_harian'];
                    $qtyBonusHarian++;
                }
            }

            if ($daysWeekday > 0) {
                $rincian[] = ["kategori" => "Gaji Weekday (Cut-off)", "nominal" => (int)$conf['gaji_weekday'], "qty" => $daysWeekday, "subtotal" => $subtotalWeekday];
            }
            if ($daysWeekend > 0) {
                $rincian[] = ["kategori" => "Gaji Weekend (Cut-off)", "nominal" => (int)$conf['gaji_weekend'], "qty" => $daysWeekend, "subtotal" => $subtotalWeekend];
            }
            if ((int)$conf['gaji_bulanan'] > 0) {
                $rincian[] = ["kategori" => "Gaji Bulanan", "nominal" => (int)$conf['gaji_bulanan'], "qty" => 1, "subtotal" => (int)$conf['gaji_bulanan']];
            }
            if ((int)$conf['tunjangan_jabatan'] > 0) {
                $rincian[] = ["kategori" => "Tunjangan Jabatan", "nominal" => (int)$conf['tunjangan_jabatan'], "qty" => 1, "subtotal" => (int)$conf['tunjangan_jabatan']];
            }
            if ($totalBonusHarian > 0) {
                $rincian[] = ["kategori" => "Bonus Harian Cabang", "nominal" => (int)$conf['bonus_harian'], "qty" => $qtyBonusHarian, "subtotal" => $totalBonusHarian];
            }

            $totalMasuk = count($logsKehadiranGP);

            // 2. Bonus Mingguan ($senin_dua_minggu_lalu s/d $minggu_lalu_penuh)
            $logsKehadiranBM = $kehadiranStaffBM[$username] ?? [];
            $totalMasukBM = count($logsKehadiranBM);
            $totalOmsetStaffBM = 0;
            foreach ($logsKehadiranBM as $tgl => $log) {
                $totalOmsetStaffBM += $omsetHarianCabangBM[$tgl][$log['cabang']] ?? 0;
            }

            $targetHadirMingguan = isset($conf['target_hadir_mingguan']) ? (int)$conf['target_hadir_mingguan'] : 6;
            $winMingguan = ($totalOmsetStaffBM >= (int)$conf['target_omset_mingguan'] && $totalMasukBM >= $targetHadirMingguan);
            $totalBonusMingguan = $winMingguan ? (int)$conf['bonus_mingguan'] : 0;
            if ($totalBonusMingguan > 0) {
                $rincian[] = ["kategori" => "Bonus Mingguan (Periode Lalu)", "nominal" => $totalBonusMingguan, "qty" => 1, "subtotal" => $totalBonusMingguan];
            }

            // 3. Bonus Bulanan (Cut-off Tanggal 1 s/d Tanggal Terakhir bulan lalu)
            $winBulanan = false;
            $totalBonusBulanan = 0;
            if ($is_transisi_bulan) {
                $logsKehadiranBB = $kehadiranStaffBB[$username] ?? [];
                $totalMasukBB = count($logsKehadiranBB);
                $totalOmsetStaffBB = 0;
                foreach ($logsKehadiranBB as $tgl => $log) {
                    $totalOmsetStaffBB += $omsetHarianCabangBB[$tgl][$log['cabang']] ?? 0;
                }

                $daysInMonth = (int)date('t', strtotime($tgl_mulai));
                $targetBulan = ($daysInMonth >= 31) ? (int)$conf['target_omset_bulanan_31'] : (int)$conf['target_omset_bulanan_30'];
                $targetHadirBulanan = isset($conf['target_hadir_bulanan']) ? (int)$conf['target_hadir_bulanan'] : 25;

                $winBulanan = ($totalOmsetStaffBB >= $targetBulan && $totalMasukBB >= $targetHadirBulanan);
                $totalBonusBulanan = $winBulanan ? (int)$conf['bonus_bulanan'] : 0;
                if ($totalBonusBulanan > 0) {
                    $rincian[] = ["kategori" => "Bonus Bulanan (Bulan Lalu)", "nominal" => $totalBonusBulanan, "qty" => 1, "subtotal" => $totalBonusBulanan];
                }
            }

            $totalGajiFix = $subtotalWeekday + $subtotalWeekend + (int)$conf['gaji_bulanan'] + (int)$conf['tunjangan_jabatan'] + $totalBonusHarian + $totalBonusMingguan + $totalBonusBulanan;

            $payrollResults[$username] = [
                'username' => $username,
                'fullName' => $u['fullName'],
                'role' => $role,
                'cabang' => $u['cabang'],
                'days_weekday' => $daysWeekday,
                'days_weekend' => $daysWeekend,
                'total_masuk' => $totalMasuk,
                'total_omset' => $totalOmsetStaffGP,
                'win_bonus_harian_qty' => $qtyBonusHarian,
                'win_bonus_mingguan' => $winMingguan,
                'win_bonus_bulanan' => $winBulanan,
                'total_gapok' => $subtotalWeekday + $subtotalWeekend + (int)$conf['gaji_bulanan'] + (int)$conf['tunjangan_jabatan'],
                'total_bonus_harian' => $totalBonusHarian,
                'total_bonus_mingguan' => $totalBonusMingguan,
                'total_bonus_bulanan' => $totalBonusBulanan,
                'total_bonus_jabatan' => 0,
                'rincian' => $rincian,
                'total_gaji' => $totalGajiFix
            ];
        }

        // 5. Kalkulasi Tambahan untuk Bonus Jabatan (Atasan yang memantau Bawahan)
        foreach ($payrollResults as $username => &$pData) {
            if (isset($atasanMapping[$username])) {
                $bawahans = $atasanMapping[$username];
                $role = trim($pData['role']);
                $role_lower = strtolower($role);
                if ($role_lower === 'staff' || $role_lower === 'junior staff') {
                    $role_lower = 'junior staff';
                }
                $conf = $salConfigsLower[$role_lower] ?? [
                    'gaji_weekday' => 0,
                    'gaji_weekend' => 0,
                    'gaji_bulanan' => 0,
                    'tunjangan_jabatan' => 0,
                    'bonus_harian' => 0,
                    'bonus_mingguan' => 0,
                    'bonus_bulanan' => 0,
                    'bonus_harian_jabatan' => 0,
                    'bonus_mingguan_jabatan' => 0,
                    'bonus_bulanan_jabatan' => 0,
                    'target_omset_harian' => 450000,
                    'target_omset_mingguan' => 3500000,
                    'target_omset_bulanan_30' => 15000000,
                    'target_omset_bulanan_31' => 15500000,
                    'target_hadir_mingguan' => 5,
                    'target_hadir_bulanan' => 25
                ];

                $qtyJabHarian = 0;
                $qtyJabMingguan = 0;
                $qtyJabBulanan = 0;

                foreach ($bawahans as $bUser) {
                    if (isset($payrollResults[$bUser])) {
                        $qtyJabHarian += $payrollResults[$bUser]['win_bonus_harian_qty'];
                        if ($payrollResults[$bUser]['win_bonus_mingguan']) { $qtyJabMingguan++; }
                        if ($payrollResults[$bUser]['win_bonus_bulanan']) { $qtyJabBulanan++; }
                    }
                }

                $bonusJabatanNominal = 0;
                if ($qtyJabHarian > 0 && (int)$conf['bonus_harian_jabatan'] > 0) {
                    $sub = (int)$conf['bonus_harian_jabatan'] * $qtyJabHarian;
                    $bonusJabatanNominal += $sub;
                    $pData['rincian'][] = ["kategori" => "Bonus Jabatan Harian (Bawahan Tembus)", "nominal" => (int)$conf['bonus_harian_jabatan'], "qty" => $qtyJabHarian, "subtotal" => $sub];
                }
                if ($qtyJabMingguan > 0 && (int)$conf['bonus_mingguan_jabatan'] > 0) {
                    $sub = (int)$conf['bonus_mingguan_jabatan'] * $qtyJabMingguan;
                    $bonusJabatanNominal += $sub;
                    $pData['rincian'][] = ["kategori" => "Bonus Jabatan Mingguan (Bawahan Tembus)", "nominal" => (int)$conf['bonus_mingguan_jabatan'], "qty" => $qtyJabMingguan, "subtotal" => $sub];
                }
                if ($qtyJabBulanan > 0 && (int)$conf['bonus_bulanan_jabatan'] > 0) {
                    $sub = (int)$conf['bonus_bulanan_jabatan'] * $qtyJabBulanan;
                    $bonusJabatanNominal += $sub;
                    $pData['rincian'][] = ["kategori" => "Bonus Jabatan Bulanan (Bawahan Tembus)", "nominal" => (int)$conf['bonus_bulanan_jabatan'], "qty" => $qtyJabBulanan, "subtotal" => $sub];
                }

                $pData['total_bonus_jabatan'] = $bonusJabatanNominal;
                $pData['total_gaji'] += $bonusJabatanNominal; // Akumulasi final ke total_gaji
            }
        }
        unset($pData);

        echo json_encode(array_values($payrollResults));
        break;

    // ── PERFORMA STAFF (Mingguan/Bulanan/Custom - omset & absensi) ─────
    // Sumber data sama dengan Laporan Penjualan (laporan_settlement). Atribusi
    // per staff pakai pola yang sama seperti calculate_payroll: kolom petugas
    // bisa berisi beberapa nama dipisah koma/"&" (shift bareng) - setiap nama
    // yang match username/fullName seorang staff dapat kredit PENUH atas
    // grand_total settlement itu (bukan dibagi rata), dan tanggalnya dihitung
    // sebagai 1 hari kerja/absensi buat staff itu.
    case 'get_performa':
        header('Content-Type: application/json');

        // Role tidak dipercaya dari parameter client begitu saja (data ini per-individu,
        // beda dari kebanyakan endpoint get_* lain yang cuma filter per-cabang) - jadi
        // identitas & role asli diverifikasi ke DB via session_token, sama seperti pola
        // $actor di action del_transaksi/del_kas_data.
        $callerUser  = $conn->real_escape_string($_GET['user']  ?? '');
        $callerToken = $conn->real_escape_string($_GET['token'] ?? '');
        if (empty($callerUser) || empty($callerToken)) {
            echo json_encode(["status"=>"error","message"=>"Sesi tidak valid."]);
            break;
        }
        $chkActorPerforma = $conn->query("SELECT username, fullName, role FROM users WHERE LOWER(username)=LOWER('$callerUser') AND session_token='$callerToken'");
        $actorPerforma = ($chkActorPerforma && $chkActorPerforma->num_rows > 0) ? $chkActorPerforma->fetch_assoc() : null;
        if (!$actorPerforma) {
            http_response_code(403);
            echo json_encode(["status"=>"error","message"=>"Sesi tidak valid atau sudah berakhir. Silakan login ulang."]);
            break;
        }
        $callerRole = $actorPerforma['role'];
        $callerUsernameReal = $actorPerforma['username'];

        // Semua staff operasional (Owner/VIP/Investor bukan staff yang punya performa lapangan)
        $resAllUsersPerforma = $conn->query("SELECT username, fullName, role, cabang FROM users WHERE role NOT IN ('Owner','VIP','Investor') ORDER BY fullName ASC");
        $allUsersPerforma = $resAllUsersPerforma ? $resAllUsersPerforma->fetch_all(MYSQLI_ASSOC) : [];

        // Peta atasan -> daftar bawahan langsung
        $resHierPerforma = $conn->query("SELECT atasan_username, bawahan_username FROM hoki_staff_hierarchy");
        $hierMapPerforma = [];
        while ($resHierPerforma && ($hRow = $resHierPerforma->fetch_assoc())) {
            $hierMapPerforma[strtolower($hRow['atasan_username'])][] = $hRow['bawahan_username'];
        }

        // Kumpulkan seluruh anak buah transitif (bawahan dari bawahan, dst) seorang atasan
        $collectSubordinatesPerforma = function ($atasanUsername) use ($hierMapPerforma) {
            $result = [];
            $visited = [];
            $queue = [strtolower($atasanUsername)];
            while (!empty($queue)) {
                $cur = array_shift($queue);
                if (isset($visited[$cur])) continue;
                $visited[$cur] = true;
                foreach (($hierMapPerforma[$cur] ?? []) as $bawahan) {
                    $result[] = $bawahan;
                    $queue[] = strtolower($bawahan);
                }
            }
            return $result;
        };

        // Tentukan cakupan visibilitas berdasar role asli (bukan dari client)
        if (in_array($callerRole, ['Owner', 'VIP'])) {
            $scopePerforma = 'all';
            $visibleUsernamesPerforma = null; // null = tanpa batasan (semua staff)
        } elseif (in_array($callerRole, ['Senior Staff', 'SPV'])) {
            $scopePerforma = 'team';
            $subsPerforma = $collectSubordinatesPerforma($callerUsernameReal);
            $visibleUsernamesPerforma = array_map('strtolower', array_merge([$callerUsernameReal], $subsPerforma));
        } else {
            $scopePerforma = 'self';
            $visibleUsernamesPerforma = [strtolower($callerUsernameReal)];
        }

        $visibleUsersPerforma = $allUsersPerforma;
        if ($visibleUsernamesPerforma !== null) {
            $visibleUsersPerforma = array_values(array_filter($allUsersPerforma, function ($u) use ($visibleUsernamesPerforma) {
                return in_array(strtolower($u['username']), $visibleUsernamesPerforma);
            }));
        }

        // Helper: hitung omset & hari-kerja per staff dalam 1 rentang tanggal [start, end]
        $aggregatePerformaRange = function ($startYmd, $endYmd, $usersForAgg) use ($conn) {
            $start = $conn->real_escape_string($startYmd);
            $end   = $conn->real_escape_string($endYmd);
            $resRows = $conn->query("SELECT waktu, petugas, grand_total FROM laporan_settlement WHERE waktu >= '$start 00:00:00' AND waktu <= '$end 23:59:59'");
            $rows = $resRows ? $resRows->fetch_all(MYSQLI_ASSOC) : [];

            $result = [];
            foreach ($usersForAgg as $u) {
                $result[$u['username']] = [
                    'username'   => $u['username'],
                    'fullName'   => $u['fullName'] ?: $u['username'],
                    'role'       => $u['role'],
                    'cabang'     => $u['cabang'],
                    'omset'      => 0,
                    'hari_kerja' => 0,
                    '_tanggal'   => [],
                ];
            }
            foreach ($rows as $row) {
                $tgl = date('Y-m-d', strtotime($row['waktu']));
                $petugasNames = array_map('trim', preg_split('/[,&]/', $row['petugas']));
                $petugasNamesLower = array_map('strtolower', $petugasNames);
                foreach ($usersForAgg as $u) {
                    if (in_array(strtolower($u['username']), $petugasNamesLower) || in_array(strtolower($u['fullName']), $petugasNamesLower)) {
                        $result[$u['username']]['omset'] += (int)$row['grand_total'];
                        $result[$u['username']]['_tanggal'][$tgl] = true;
                    }
                }
            }
            foreach ($result as $k => $v) {
                $result[$k]['hari_kerja'] = count($v['_tanggal']);
                unset($result[$k]['_tanggal']);
            }
            return array_values($result);
        };

        // Helper: bagi 1 bulan jadi minggu Senin-Minggu (bukan potongan tanggal), diberi
        // label "Minggu 1","Minggu 2",dst sesuai urutan kemunculan di bulan tsb. Kalau
        // minggu itu menyambung ke bulan sebelum/sesudahnya, rentang yang dipakai tetap
        // Senin-Minggu penuh (bukan dipotong tanggal 1 / tanggal akhir bulan).
        $computeWeeksOfMonthPerforma = function ($year, $month) {
            $first = new DateTime(sprintf('%04d-%02d-01', $year, $month));
            $last  = clone $first;
            $last->modify('last day of this month');
            $weeks  = [];
            $cursor = clone $first;
            while ($cursor <= $last) {
                $dow = (int)$cursor->format('N'); // 1=Senin .. 7=Minggu
                $weekStart = clone $cursor;
                $weekStart->modify('-' . ($dow - 1) . ' days');
                $weekEnd = clone $weekStart;
                $weekEnd->modify('+6 days');
                $key = $weekStart->format('Y-m-d');
                if (!isset($weeks[$key])) {
                    $weeks[$key] = ['start' => $weekStart->format('Y-m-d'), 'end' => $weekEnd->format('Y-m-d')];
                }
                $cursor->modify('+1 day');
            }
            $out = [];
            $i = 1;
            foreach ($weeks as $w) {
                $out[] = ['label' => 'Minggu ' . $i, 'start' => $w['start'], 'end' => $w['end']];
                $i++;
            }
            return $out;
        };

        $periodMode = $_GET['period'] ?? 'weekly';
        $tahunPerforma = (int)($_GET['tahun'] ?? date('Y'));
        $bulanPerforma = (int)($_GET['bulan'] ?? date('n'));

        $dataPerforma = [];
        $periodInfo   = [];

        if ($periodMode === 'custom') {
            $cTglMulai   = $conn->real_escape_string($_GET['tgl_mulai'] ?? '');
            $cTglSelesai = $conn->real_escape_string($_GET['tgl_selesai'] ?? '');
            if (empty($cTglMulai) || empty($cTglSelesai)) {
                echo json_encode(["status"=>"error","message"=>"Rentang tanggal belum dipilih."]);
                break;
            }
            $dataPerforma = $aggregatePerformaRange($cTglMulai, $cTglSelesai, $visibleUsersPerforma);
            $periodInfo = ['mode'=>'custom', 'start'=>$cTglMulai, 'end'=>$cTglSelesai];
        } elseif ($periodMode === 'monthly') {
            $mFirst = sprintf('%04d-%02d-01', $tahunPerforma, $bulanPerforma);
            $mLastDt = new DateTime($mFirst);
            $mLastDt->modify('last day of this month');
            $mLast = $mLastDt->format('Y-m-d');
            $dataPerforma = $aggregatePerformaRange($mFirst, $mLast, $visibleUsersPerforma);
            $periodInfo = ['mode'=>'monthly', 'tahun'=>$tahunPerforma, 'bulan'=>$bulanPerforma, 'start'=>$mFirst, 'end'=>$mLast];
        } else { // weekly
            $weeksPerforma = $computeWeeksOfMonthPerforma($tahunPerforma, $bulanPerforma);
            $mingguKeFilter = (isset($_GET['minggu_ke']) && $_GET['minggu_ke'] !== '') ? (int)$_GET['minggu_ke'] : null;

            $perStaffPerforma = [];
            foreach ($visibleUsersPerforma as $u) {
                $perStaffPerforma[$u['username']] = [
                    'username'   => $u['username'],
                    'fullName'   => $u['fullName'] ?: $u['username'],
                    'role'       => $u['role'],
                    'cabang'     => $u['cabang'],
                    'omset'      => 0,
                    'hari_kerja' => 0,
                    'per_minggu' => [],
                ];
            }
            foreach ($weeksPerforma as $idx => $w) {
                $wNum = $idx + 1;
                if ($mingguKeFilter !== null && $wNum !== $mingguKeFilter) continue;
                $weekAgg = $aggregatePerformaRange($w['start'], $w['end'], $visibleUsersPerforma);
                foreach ($weekAgg as $row) {
                    $perStaffPerforma[$row['username']]['omset'] += $row['omset'];
                    $perStaffPerforma[$row['username']]['hari_kerja'] += $row['hari_kerja'];
                    $perStaffPerforma[$row['username']]['per_minggu'][] = [
                        'label'      => $w['label'],
                        'start'      => $w['start'],
                        'end'        => $w['end'],
                        'omset'      => $row['omset'],
                        'hari_kerja' => $row['hari_kerja'],
                    ];
                }
            }
            $dataPerforma = array_values($perStaffPerforma);
            $periodInfo = ['mode'=>'weekly', 'tahun'=>$tahunPerforma, 'bulan'=>$bulanPerforma, 'weeks'=>$weeksPerforma, 'minggu_ke'=>$mingguKeFilter];
        }

        usort($dataPerforma, function ($a, $b) { return $b['omset'] <=> $a['omset']; });

        // Leaderboard "tertinggi minggu ini / bulan ini" - boleh dilihat SEMUA role
        // (termasuk Staff), selalu berdasar minggu/bulan yang sedang BERJALAN sekarang
        // (independen dari filter periode yang lagi dilihat user), dan company-wide
        // (tidak dibatasi cakupan visibilitas individu di atas).
        $curDow = (int)date('N');
        $curWeekStart = date('Y-m-d', strtotime('-' . ($curDow - 1) . ' days'));
        $curWeekEnd   = date('Y-m-d', strtotime($curWeekStart . ' +6 days'));
        $curMonthStart = date('Y-m-01');
        $curMonthEnd   = date('Y-m-t');

        $boardWeek  = $aggregatePerformaRange($curWeekStart, $curWeekEnd, $allUsersPerforma);
        $boardMonth = $aggregatePerformaRange($curMonthStart, $curMonthEnd, $allUsersPerforma);
        usort($boardWeek, function ($a, $b) { return $b['omset'] <=> $a['omset']; });
        usort($boardMonth, function ($a, $b) { return $b['omset'] <=> $a['omset']; });
        $topWeek  = (!empty($boardWeek) && $boardWeek[0]['omset'] > 0) ? $boardWeek[0] : null;
        $topMonth = (!empty($boardMonth) && $boardMonth[0]['omset'] > 0) ? $boardMonth[0] : null;

        echo json_encode([
            'status' => 'success',
            'scope'  => $scopePerforma,
            'caller' => ['username'=>$callerUsernameReal, 'fullName'=>$actorPerforma['fullName'] ?: $callerUsernameReal, 'role'=>$callerRole],
            'period' => $periodInfo,
            'data'   => $dataPerforma,
            'leaderboard' => [
                'minggu_ini' => $topWeek ? ['fullName'=>$topWeek['fullName'], 'username'=>$topWeek['username'], 'cabang'=>$topWeek['cabang'], 'omset'=>$topWeek['omset'], 'range'=>['start'=>$curWeekStart,'end'=>$curWeekEnd]] : null,
                'bulan_ini'  => $topMonth ? ['fullName'=>$topMonth['fullName'], 'username'=>$topMonth['username'], 'cabang'=>$topMonth['cabang'], 'omset'=>$topMonth['omset'], 'range'=>['start'=>$curMonthStart,'end'=>$curMonthEnd]] : null,
            ],
        ]);
        break;

    // ── INVESTOR PROFIT HISTORY ───────────────────────
    case 'save_profit_history':
        $tgl_rekam = $conn->real_escape_string($input['tanggal_rekam'] ?? date('Y-m-d'));
        $bln_thn = $conn->real_escape_string($input['bulan_tahun'] ?? '');
        $inv = $conn->real_escape_string($input['investor_username'] ?? '');
        $cab = $conn->real_escape_string($input['cabang'] ?? '');
        $omset = (int)($input['omset'] ?? 0);
        $lk = (int)($input['laba_kotor'] ?? 0);
        $do = (int)($input['dana_operasional'] ?? 0);
        $hi = (int)($input['hak_investor'] ?? 0);
        
        $sql = "INSERT INTO hoki_profit_sharing_history (tanggal_rekam, bulan_tahun, investor_username, cabang, omset, laba_kotor, dana_operasional, hak_investor) 
                VALUES ('$tgl_rekam', '$bln_thn', '$inv', '$cab', $omset, $lk, $do, $hi)";
        if ($conn->query($sql)) {
            echo json_encode(["status" => "success"]);
        } else {
            echo json_encode(["status" => "error", "message" => $conn->error]);
        }
        break;
        
    case 'get_profit_history':
        $res = $conn->query("SELECT *, DATE_FORMAT(tanggal_rekam, '%d %M %Y') as tgl_fmt FROM hoki_profit_sharing_history ORDER BY id DESC");
        echo json_encode($res ? $res->fetch_all(MYSQLI_ASSOC) : []);
        break;
        
    case 'del_profit_history':
        $id = (int)($_GET['id'] ?? 0);
        $conn->query("DELETE FROM hoki_profit_sharing_history WHERE id=$id");
        echo json_encode(["status" => "success"]);
        break;

    // ── PELANGGAN (MEMBER) ────────────────────────────
    case 'get_pelanggan':
        $res = $conn->query("SELECT * FROM hoki_pelanggan ORDER BY nama ASC");
        $data = [];
        if ($res) { while ($r = $res->fetch_assoc()) $data[] = $r; }
        echo json_encode(["status"=>"success","data"=>$data]);
        break;

    case 'save_pelanggan':
        $nama = $conn->real_escape_string(trim($input['nama'] ?? ''));
        $telepon = preg_replace('/[^0-9]/', '', $input['telepon'] ?? '');
        if (!$nama || !$telepon) {
            echo json_encode(["status"=>"error","message"=>"Nama dan No. HP wajib diisi."]);
            break;
        }
        $telepon = $conn->real_escape_string($telepon);
        $conn->query("INSERT INTO hoki_pelanggan (nama, telepon) VALUES ('$nama','$telepon') ON DUPLICATE KEY UPDATE nama = VALUES(nama)");
        $newId = $conn->insert_id ?: 0;
        if (!$newId) {
            $r = $conn->query("SELECT id FROM hoki_pelanggan WHERE telepon='$telepon'")->fetch_assoc();
            $newId = $r['id'] ?? 0;
        }
        echo json_encode(["status"=>"success","id"=>$newId,"nama"=>$nama,"telepon"=>$telepon]);
        break;

    case 'get_customer_loyalty':
        $sql = "
            SELECT 
                pelanggan_telepon as telepon,
                COUNT(id) as total_order,
                COALESCE(SUM(total), 0) as total_belanja
            FROM transaksi
            WHERE pelanggan_telepon IS NOT NULL AND pelanggan_telepon != ''
            GROUP BY pelanggan_telepon
        ";
        $res = $conn->query($sql);
        $data = [];
        if ($res) { 
            while ($r = $res->fetch_assoc()) {
                $r['total_order'] = (int)$r['total_order'];
                $r['total_belanja'] = (float)$r['total_belanja'];
                $data[] = $r;
            }
        }
        echo json_encode(["status"=>"success","data"=>$data]);
        break;

    case 'get_top_customers':
        $sql = "
            SELECT 
                pelanggan_nama as nama,
                pelanggan_telepon as telepon,
                COUNT(id) as total_order,
                SUM(total) as total_rupiah,
                GROUP_CONCAT(DISTINCT cabang SEPARATOR ', ') as cabang_belanja
            FROM transaksi
            WHERE pelanggan_nama != 'Umum / Non Member' AND pelanggan_nama != 'No Cust' AND pelanggan_nama != '' AND pelanggan_telepon != ''
            GROUP BY pelanggan_telepon, pelanggan_nama
            ORDER BY total_order DESC, total_rupiah DESC
            LIMIT 10
        ";
        $res = $conn->query($sql);
        $data = [];
        if ($res) { 
            while ($r = $res->fetch_assoc()) {
                $r['total_order'] = (int)$r['total_order'];
                $r['total_rupiah'] = (float)$r['total_rupiah'];
                $data[] = $r;
            }
        }
        echo json_encode(["status"=>"success","data"=>$data]);
        break;


    case 'update_pelanggan':
        $id = (int)($input['id'] ?? 0);
        $nama = $conn->real_escape_string(trim($input['nama'] ?? ''));
        $telepon = preg_replace('/[^0-9]/', '', $input['telepon'] ?? '');
        
        if (!$id || !$nama || !$telepon) {
            echo json_encode(["status"=>"error","message"=>"ID, Nama, dan No. HP wajib diisi."]);
            break;
        }
        
        $telepon = $conn->real_escape_string($telepon);
        
        // Cek duplikasi no telp pada ID lain
        $cek = $conn->query("SELECT id FROM hoki_pelanggan WHERE telepon='$telepon' AND id != $id");
        if ($cek && $cek->num_rows > 0) {
            echo json_encode(["status"=>"error","message"=>"Nomor telepon ini sudah digunakan pelanggan lain."]);
            break;
        }
        
        $sql = "UPDATE hoki_pelanggan SET nama='$nama', telepon='$telepon' WHERE id=$id";
        if ($conn->query($sql)) {
            echo json_encode(["status"=>"success"]);
        } else {
            echo json_encode(["status"=>"error","message"=>$conn->error]);
        }
        break;

    case 'delete_pelanggan':
        $id = (int)($_GET['id'] ?? 0);
        if (!$id) {
            echo json_encode(["status"=>"error","message"=>"ID pelanggan tidak valid."]);
            break;
        }
        
        $sql = "DELETE FROM hoki_pelanggan WHERE id=$id";
        if ($conn->query($sql)) {
            echo json_encode(["status"=>"success"]);
        } else {
            echo json_encode(["status"=>"error","message"=>$conn->error]);
        }
        break;

    // ── EDUKASI & SOP ─────────────────────────────────
    case 'get_edukasi':
        $role = $conn->real_escape_string($_GET['role'] ?? '');
        $sql = "SELECT * FROM hoki_edukasi WHERE role_access = 'Semua' OR FIND_IN_SET('$role', role_access) ORDER BY id DESC";
        $res = $conn->query($sql);
        $data = [];
        if ($res) { while ($r = $res->fetch_assoc()) $data[] = $r; }
        echo json_encode(["status"=>"success","data"=>$data]);
        break;

    case 'save_edukasi':
        $judul = $conn->real_escape_string(trim($input['judul'] ?? ''));
        $kategori = $conn->real_escape_string(trim($input['kategori'] ?? 'SOP Umum'));
        $url_pdf = $conn->real_escape_string(trim($input['url_pdf'] ?? ''));
        $role_access = $conn->real_escape_string(trim($input['role_access'] ?? 'Semua'));
        $uploaded_by = $conn->real_escape_string(trim($input['uploaded_by'] ?? ''));
        if (!$judul || !$url_pdf) {
            echo json_encode(["status"=>"error","message"=>"Judul dan URL PDF wajib diisi."]);
            break;
        }
        $sql = "INSERT INTO hoki_edukasi (judul, kategori, url_pdf, role_access, uploaded_by) VALUES ('$judul','$kategori','$url_pdf','$role_access','$uploaded_by')";
        if ($conn->query($sql)) {
            echo json_encode(["status"=>"success","id"=>$conn->insert_id]);
        } else {
            echo json_encode(["status"=>"error","message"=>$conn->error]);
        }
        break;

    case 'del_edukasi':
        $id = (int)($_GET['id'] ?? 0);
        $role = $_GET['role'] ?? '';
        if ($role !== 'VIP') {
            echo json_encode(["status"=>"error","message"=>"Hanya VIP yang dapat menghapus dokumen."]);
            break;
        }
        if (!$id) {
            echo json_encode(["status"=>"error","message"=>"ID dokumen tidak valid."]);
            break;
        }
        if ($conn->query("DELETE FROM hoki_edukasi WHERE id=$id")) {
            echo json_encode(["status"=>"success"]);
        } else {
            echo json_encode(["status"=>"error","message"=>$conn->error]);
        }
        break;

    // ── HISTORY REKAP KEUANGAN ────────────────────────
    case 'save_rekap_keuangan':
        $filter_cabang = $conn->real_escape_string($input['filter_cabang'] ?? '');
        $filter_tanggal = $conn->real_escape_string($input['filter_tanggal'] ?? '');
        $pemasukan_json = $conn->real_escape_string(json_encode($input['pemasukan'] ?? []));
        $pengeluaran_json = $conn->real_escape_string(json_encode($input['pengeluaran'] ?? []));
        $total_pemasukan = (int)($input['total_pemasukan'] ?? 0);
        $total_pengeluaran = (int)($input['total_pengeluaran'] ?? 0);
        $total_setoran = $total_pemasukan - $total_pengeluaran;
        $petugas = $conn->real_escape_string($input['petugas'] ?? '');

        $sql = "INSERT INTO hoki_history_rekap (filter_cabang, filter_tanggal, pemasukan_json, pengeluaran_json, total_pemasukan, total_pengeluaran, total_setoran, petugas) 
                VALUES ('$filter_cabang', '$filter_tanggal', '$pemasukan_json', '$pengeluaran_json', $total_pemasukan, $total_pengeluaran, $total_setoran, '$petugas')";
        if ($conn->query($sql)) {
            echo json_encode(["status"=>"success"]);
        } else {
            echo json_encode(["status"=>"error","message"=>$conn->error]);
        }
        break;

    case 'get_history_rekap':
        $res = $conn->query("SELECT * FROM hoki_history_rekap ORDER BY id DESC");
        $data = [];
        if ($res) {
            while ($r = $res->fetch_assoc()) {
                $r['pemasukan'] = json_decode($r['pemasukan_json'], true);
                $r['pengeluaran'] = json_decode($r['pengeluaran_json'], true);
                unset($r['pemasukan_json']);
                unset($r['pengeluaran_json']);
                $data[] = $r;
            }
        }
        echo json_encode(["status"=>"success","data"=>$data]);
        break;

    case 'del_history_rekap':
        $id = (int)($_GET['id'] ?? 0);
        if (!$id) {
            echo json_encode(["status"=>"error","message"=>"ID rekap tidak valid."]);
            break;
        }
        if ($conn->query("DELETE FROM hoki_history_rekap WHERE id=$id")) {
            echo json_encode(["status"=>"success"]);
        } else {
            echo json_encode(["status"=>"error","message"=>$conn->error]);
        }
        break;

    // ─────────────────────────────────────────────────
    default:
        echo json_encode(["status"=>"error","message"=>"Action '$action' tidak dikenali."]);
        break;
        
        
    // ── AUDIT ITEM ──────────────────────────────
    // Stok per CABANG utk Warehouse > Cabang. Item = sama dgn sub-gudang (bahan baku yg dicentang
    // Audit Stok Harian) KECUALI dimsum (dikembalikan ke sub-gudang tiap tutup).
    // Stok = sisa di laporan penjualan terakhir cabang itu + stok yg diambil (stok_history) SESUDAH
    // tanggal laporan itu. Ambil di hari yg sama dgn laporan sudah tercakup di kolom Awal laporan.
    case 'get_stok_cabang':
        $cb = $conn->real_escape_string($_GET['cabang'] ?? '');
        if ($cb === '') { echo json_encode(["tgl_laporan"=>null,"items"=>[]]); break; }

        $items = [];
        $rb = $conn->query("SELECT id, nama, satuan FROM bahan_baku WHERE is_stok_harian = 1 AND is_dimsum = 0 ORDER BY nama ASC");
        while ($rb && $r = $rb->fetch_assoc()) {
            $items[(int)$r['id']] = ['bahan_id'=>(int)$r['id'], 'nama'=>$r['nama'], 'satuan'=>$r['satuan'], 'stok'=>0.0];
        }

        // Peta nama barang Stok Harian (lowercase) -> bahan_id
        $mapMaster = [];
        $rm = $conn->query("SELECT nama_item, bahan_id FROM stok_master WHERE bahan_id IS NOT NULL");
        while ($rm && $r = $rm->fetch_assoc()) { $mapMaster[strtolower(trim($r['nama_item']))] = (int)$r['bahan_id']; }

        // Dasar: laporan penjualan terakhir cabang
        $tglLap = null;
        $rl = $conn->query("SELECT DATE(waktu) AS tgl, waktu AS wk, audit_json FROM laporan_settlement WHERE cabang='$cb' ORDER BY waktu DESC LIMIT 1");
        $lap = $rl ? $rl->fetch_assoc() : null;
        if ($lap) {
            $tglLap = $lap['tgl'];
            foreach ((json_decode($lap['audit_json'] ?? '[]', true) ?: []) as $it) {
                $bid = (int)($it['bahanId'] ?? 0);
                if ($bid > 0 && isset($items[$bid])) { $items[$bid]['stok'] += (float)($it['sisa'] ?? 0); }
            }
        }

        // Tambah pengambilan dari sub-gudang sesudah tanggal laporan (atau semuanya kalau belum ada laporan)
        $cond = $tglLap ? "AND waktu >= DATE_ADD('$tglLap', INTERVAL 1 DAY)" : "";
        $rs = $conn->query("SELECT items_json FROM stok_history WHERE cabang='$cb' $cond");
        while ($rs && $r = $rs->fetch_assoc()) {
            foreach ((json_decode($r['items_json'] ?? '[]', true) ?: []) as $it) {
                $bid = $mapMaster[strtolower(trim($it['item'] ?? ''))] ?? 0;
                if ($bid > 0 && isset($items[$bid])) { $items[$bid]['stok'] += (float)($it['qty'] ?? 0); }
            }
        }
        // Koreksi manual sesudah laporan terakhir
        foreach (hokiManualCabang($conn, $cb, $lap ? $lap['wk'] : null) as $bid => $q) {
            if (isset($items[$bid])) { $items[$bid]['stok'] += $q; }
        }
        echo json_encode(["tgl_laporan"=>$tglLap, "items"=>array_values($items)]);
        break;

    // Tambah / kurangi stok cabang manual. 'tambah' = barang diambil dari sub-gudang -> KELUAR di
    // sub-gudang; 'kurang' = barang dikembalikan ke sub-gudang -> MASUK di sub-gudang.
    case 'save_stok_cabang_manual':
        $cbRaw = trim($input['cabang'] ?? '');
        $cb    = $conn->real_escape_string($cbRaw);
        $bid   = (int)($input['bahan_id'] ?? 0);
        $qty   = (float)($input['qty'] ?? 0);
        $mode  = ($input['mode'] ?? '') === 'kurang' ? 'kurang' : 'tambah';
        $tgl   = $input['tgl'] ?? date('Y-m-d');
        $cat   = trim($input['catatan'] ?? '');
        $ptg   = $conn->real_escape_string($input['petugas'] ?? '');
        if ($cbRaw === '' || $bid <= 0 || $qty <= 0 || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl)) {
            echo json_encode(["status"=>"error","message"=>"Data tidak valid (cabang, barang, jumlah > 0, tanggal)"]); break;
        }
        $rb = $conn->query("SELECT nama, satuan FROM bahan_baku WHERE id=$bid");
        $bb = $rb ? $rb->fetch_assoc() : null;
        if (!$bb) { echo json_encode(["status"=>"error","message"=>"Bahan baku tidak ditemukan"]); break; }
        $rc = $conn->query("SELECT c.nama_cabang, p.nama_cabang AS induk FROM hoki_cabang c LEFT JOIN hoki_cabang p ON p.id = c.induk_id WHERE c.nama_cabang='$cb'");
        $cr = $rc ? $rc->fetch_assoc() : null;
        if (!$cr) { echo json_encode(["status"=>"error","message"=>"Cabang tidak ditemukan"]); break; }
        $induk = $cr['induk'] ?: 'Gudang Utama';

        $signed = $mode === 'kurang' ? -$qty : $qty;
        $ketLedger = ($mode === 'kurang' ? "Kembali dari cabang $cbRaw" : "Diambil cabang $cbRaw") . " (manual, oleh " . ($input['petugas'] ?? '-') . ")" . ($cat !== '' ? ": $cat" : '');
        $ketLedgerEsc = $conn->real_escape_string(mb_substr($ketLedger, 0, 250));
        $skuDisp = $conn->real_escape_string($bb['satuan'] ? "{$bb['nama']} ({$bb['satuan']})" : $bb['nama']);
        $masukL  = $mode === 'kurang' ? $qty : 0;
        $keluarL = $mode === 'tambah' ? $qty : 0;
        $okL = $conn->query("INSERT INTO warehouse_ledger (tgl, sku, bahan_id, masuk, keluar, cabang, catatan)
                             VALUES ('$tgl', '$skuDisp', $bid, $masukL, $keluarL, '$cb', '$ketLedgerEsc')");
        if (!$okL) { echo json_encode(["status"=>"error","message"=>$conn->error]); break; }
        $ledgerId = (int)$conn->insert_id;
        $catEsc = $conn->real_escape_string($cat);
        $ok = $conn->query("INSERT INTO stok_cabang_manual (tgl, cabang, bahan_id, qty, catatan, petugas, ledger_id)
                            VALUES ('$tgl', '$cb', $bid, $signed, '$catEsc', '$ptg', $ledgerId)");
        if (!$ok) {
            $conn->query("DELETE FROM warehouse_ledger WHERE id=$ledgerId");
            echo json_encode(["status"=>"error","message"=>$conn->error]); break;
        }
        echo json_encode(["status"=>"success", "sub_gudang"=>$induk]);
        break;

    case 'del_stok_cabang_manual':
        $mid = (int)($_GET['id'] ?? 0);
        $rm = $conn->query("SELECT ledger_id FROM stok_cabang_manual WHERE id=$mid");
        $mr = $rm ? $rm->fetch_assoc() : null;
        if (!$mr) { echo json_encode(["status"=>"error","message"=>"Data tidak ditemukan"]); break; }
        if ((int)$mr['ledger_id'] > 0) { $conn->query("DELETE FROM warehouse_ledger WHERE id=" . (int)$mr['ledger_id']); }
        $conn->query("DELETE FROM stok_cabang_manual WHERE id=$mid");
        echo json_encode(["status"=>"success"]);
        break;

    // Jejak (riwayat) satu bahan baku di satu cabang: ambil stok (Stok Harian), laporan penjualan, koreksi manual.
    // Saldo mengikuti rumus stok cabang: laporan penjualan = titik acuan (saldo := sisa), ambil/manual = tambah/kurang.
    case 'get_jejak_stok_cabang':
        $cb  = $conn->real_escape_string($_GET['cabang'] ?? '');
        $bid = (int)($_GET['bahan_id'] ?? 0);
        if ($cb === '' || $bid <= 0) { echo json_encode([]); break; }
        $ev = [];

        $mapMaster = [];
        $rm = $conn->query("SELECT nama_item, bahan_id FROM stok_master WHERE bahan_id IS NOT NULL");
        while ($rm && $r = $rm->fetch_assoc()) { $mapMaster[strtolower(trim($r['nama_item']))] = (int)$r['bahan_id']; }

        $rs = $conn->query("SELECT report_id, petugas, waktu, items_json FROM stok_history WHERE cabang='$cb' ORDER BY waktu DESC LIMIT 400");
        while ($rs && $r = $rs->fetch_assoc()) {
            $q = 0;
            foreach ((json_decode($r['items_json'] ?? '[]', true) ?: []) as $it) {
                if (($mapMaster[strtolower(trim($it['item'] ?? ''))] ?? 0) === $bid) { $q += (float)($it['qty'] ?? 0); }
            }
            if ($q > 0) {
                $ev[] = ['key'=>substr($r['waktu'],0,10).' 00:00:01', 'waktu'=>$r['waktu'], 'jenis'=>'ambil',
                         'ket'=>"Ambil stok dari sub-gudang (Laporan Stok {$r['report_id']})", 'masuk'=>$q, 'keluar'=>0,
                         'petugas'=>$r['petugas'], 'anchor'=>null, 'manual_id'=>null];
            }
        }

        $rl = $conn->query("SELECT report_id, petugas, waktu, audit_json FROM laporan_settlement WHERE cabang='$cb' ORDER BY waktu DESC LIMIT 400");
        while ($rl && $r = $rl->fetch_assoc()) {
            foreach ((json_decode($r['audit_json'] ?? '[]', true) ?: []) as $it) {
                if ((int)($it['bahanId'] ?? 0) !== $bid) { continue; }
                $aw = (float)($it['awal'] ?? 0); $lk = (float)($it['laku'] ?? 0); $ss = (float)($it['sisa'] ?? 0);
                $ev[] = ['key'=>$r['waktu'], 'waktu'=>$r['waktu'], 'jenis'=>'laporan',
                         'ket'=>"Laporan Penjualan {$r['report_id']}: Awal $aw, Laku $lk, Sisa $ss", 'masuk'=>0, 'keluar'=>$lk,
                         'petugas'=>$r['petugas'], 'anchor'=>$ss, 'manual_id'=>null];
            }
        }

        $rmn = $conn->query("SELECT id, tgl, qty, catatan, petugas, created_at FROM stok_cabang_manual WHERE cabang='$cb' AND bahan_id=$bid ORDER BY id DESC LIMIT 400");
        while ($rmn && $r = $rmn->fetch_assoc()) {
            $q = (float)$r['qty'];
            $dibuat = $r['created_at'] ?: ($r['tgl'] . ' 12:00:00');
            $key = (substr($dibuat, 0, 10) === $r['tgl']) ? $dibuat : ($r['tgl'] . ' 12:00:00');
            $ev[] = ['key'=>$key, 'waktu'=>$key, 'jenis'=>'manual',
                     'ket'=>($q >= 0 ? 'Tambah manual' : 'Kurangi manual') . ($r['catatan'] !== '' ? ': ' . $r['catatan'] : '') . ' (tercatat di sub-gudang)',
                     'masuk'=>$q > 0 ? $q : 0, 'keluar'=>$q < 0 ? -$q : 0,
                     'petugas'=>$r['petugas'], 'anchor'=>null, 'manual_id'=>(int)$r['id']];
        }

        usort($ev, function ($x, $y) {
            $c = strcmp($x['key'], $y['key']);
            if ($c !== 0) { return $c; }
            if (($x['jenis'] === 'laporan') !== ($y['jenis'] === 'laporan')) { return $x['jenis'] === 'laporan' ? 1 : -1; }
            return ((int)$x['manual_id']) <=> ((int)$y['manual_id']);
        });
        $saldo = 0.0;
        foreach ($ev as &$e) {
            if ($e['anchor'] !== null) { $saldo = $e['anchor']; }
            else { $saldo += $e['masuk'] - $e['keluar']; }
            $e['saldo'] = $saldo;
            unset($e['key'], $e['anchor']);
        }
        unset($e);
        echo json_encode(array_slice(array_reverse($ev), 0, 150));
        break;

    // Isian "Input Laporan Harian" Stok Harian utk SUB-GUDANG. Tiap barang master: flag auto (auto_isi) +
    // nilai rekomendasi. Auto: terhubung ke bahan baku audit -> stok warehouse sub-gudang (barang 'ambil' sudah
    // dikurangi pengambilan cabang; dimsum tidak dikurangi pengambilan), selain itu -> laporan stok sub-gudang
    // sebelumnya. Bukan auto -> tidak ada nilai (staff hitung fisik).
    case 'get_rekomendasi_stok_subgudang':
        $nmSub = trim($_GET['cabang'] ?? '');
        if ($nmSub === '' || hokiTipeLokasi($conn, $nmSub) !== 'sub_gudang') { echo json_encode([]); break; }
        $tglRek = (isset($_GET['tgl']) && preg_match('/^\\d{4}-\\d{2}-\\d{2}$/', $_GET['tgl'])) ? $_GET['tgl'] : date('Y-m-d');

        $stokW = [];
        $rw = $conn->query("SELECT bahan_id, COALESCE(SUM(masuk),0) - COALESCE(SUM(keluar),0) AS sisa FROM warehouse_ledger WHERE bahan_id > 0 GROUP BY bahan_id");
        while ($rw && $r = $rw->fetch_assoc()) { $stokW[(int)$r['bahan_id']] = (float)$r['sisa']; }

        $terakhir = [];
        $nmSubEsc = $conn->real_escape_string($nmSub);
        $rh = $conn->query("SELECT waktu, items_json FROM stok_history WHERE cabang='$nmSubEsc' AND DATE(waktu) < '$tglRek' ORDER BY waktu DESC LIMIT 30");
        while ($rh && $r = $rh->fetch_assoc()) {
            foreach ((json_decode($r['items_json'] ?? '[]', true) ?: []) as $it) {
                $k = strtolower(trim($it['item'] ?? ''));
                if ($k !== '' && !isset($terakhir[$k])) { $terakhir[$k] = ['qty'=>(float)($it['qty'] ?? 0), 'tgl'=>substr($r['waktu'], 0, 10)]; }
            }
        }

        $out = [];
        $rm = $conn->query("SELECT m.id, m.nama_item, m.bahan_id, m.auto_isi, b.is_stok_harian, b.model_awal
                            FROM stok_master m LEFT JOIN bahan_baku b ON b.id = m.bahan_id ORDER BY m.nama_item ASC");
        while ($rm && $r = $rm->fetch_assoc()) {
            $k = strtolower(trim($r['nama_item']));
            $auto = (int)$r['auto_isi'] === 1;
            $row = ['nama_item'=>$r['nama_item'], 'bahan_id'=>(int)$r['bahan_id'], 'auto'=>$auto, 'sumber'=>null, 'rekomendasi'=>null,
                    'model_awal'=>$r['model_awal'], 'tgl_terakhir'=>null];
            if ($auto) {
                if ((int)$r['bahan_id'] > 0 && (int)$r['is_stok_harian'] === 1) {
                    $row['sumber'] = 'warehouse';
                    $row['rekomendasi'] = max(0, (int)round($stokW[(int)$r['bahan_id']] ?? 0));
                } elseif (isset($terakhir[$k])) {
                    $row['sumber'] = 'laporan_terakhir';
                    $row['tgl_terakhir'] = $terakhir[$k]['tgl'];
                    $row['rekomendasi'] = max(0, (int)round($terakhir[$k]['qty']));
                }
            }
            $out[] = $row;
        }
        echo json_encode($out);
        break;

    // Data utk Awal laporan penjualan SUB-GUDANG pada tanggal tertentu, dari cabang-cabang di bawahnya:
    //  - model 'laku' (Dimsum): total Laku seluruh cabang (Awal = absen pagi - Laku cabang)
    //  - model 'ambil'        : pengambilan cabang yang terjadi SESUDAH absen pagi sub-gudang disimpan
    //                           (yang sebelumnya sudah tercermin di angka absen; yang sesudahnya harus dikurangkan)
    // Juga mengembalikan rincian pengambilan (cabang, jam, jumlah) supaya mudah dicek kapan diambil.
    case 'get_dimsum_subgudang':
        $nmSub = trim($_GET['cabang'] ?? '');
        $tgl   = (isset($_GET['tgl']) && preg_match('/^\\d{4}-\\d{2}-\\d{2}$/', $_GET['tgl'])) ? $_GET['tgl'] : date('Y-m-d');
        if ($nmSub === '' || hokiTipeLokasi($conn, $nmSub) !== 'sub_gudang') { echo json_encode(["items"=>new stdClass(), "belum_lapor"=>[], "absen_waktu"=>null, "rincian"=>[]]); break; }

        $anak = [];
        $stA = $conn->prepare("SELECT c.nama_cabang FROM hoki_cabang c INNER JOIN hoki_cabang p ON p.id = c.induk_id WHERE p.nama_cabang = ?");
        $stA->bind_param('s', $nmSub);
        $stA->execute();
        $ra = $stA->get_result();
        while ($ra && $r = $ra->fetch_assoc()) { $anak[] = $r['nama_cabang']; }

        $kind = []; // bahan_id => 'laku' | 'ambil'
        $rd = $conn->query("SELECT id, model_awal FROM bahan_baku WHERE model_awal IN ('laku','ambil')");
        while ($rd && $r = $rd->fetch_assoc()) { $kind[(int)$r['id']] = $r['model_awal']; }
        $namaBahan = [];
        $rn = $conn->query("SELECT id, nama FROM bahan_baku");
        while ($rn && $r = $rn->fetch_assoc()) { $namaBahan[(int)$r['id']] = $r['nama']; }
        $mapMaster = [];
        $rm = $conn->query("SELECT nama_item, bahan_id FROM stok_master WHERE bahan_id IS NOT NULL");
        while ($rm && $r = $rm->fetch_assoc()) { $mapMaster[strtolower(trim($r['nama_item']))] = (int)$r['bahan_id']; }

        // Waktu absen pagi (laporan stok) terakhir milik sub-gudang pada tanggal tsb
        $nmSubE = $conn->real_escape_string($nmSub);
        $ab = $conn->query("SELECT MAX(waktu) AS w FROM stok_history WHERE cabang='$nmSubE' AND DATE(waktu)='$tgl'");
        $abRow = $ab ? $ab->fetch_assoc() : null;
        $absenWaktu = $abRow['w'] ?? null;

        $items = [];
        $rincian = [];
        $sudahLapor = [];
        foreach ($anak as $nmA) {
            $e = $conn->real_escape_string($nmA);
            $rs = $conn->query("SELECT waktu, items_json FROM stok_history WHERE cabang='$e' AND DATE(waktu)='$tgl' ORDER BY waktu");
            while ($rs && $r = $rs->fetch_assoc()) {
                foreach ((json_decode($r['items_json'] ?? '[]', true) ?: []) as $it) {
                    $bid = $mapMaster[strtolower(trim($it['item'] ?? ''))] ?? 0;
                    if ($bid <= 0 || !isset($kind[$bid])) { continue; }
                    $q = (float)($it['qty'] ?? 0);
                    if (!isset($items[$bid])) { $items[$bid] = ['model'=>$kind[$bid], 'diambil'=>0, 'laku'=>0, 'ambil_setelah_absen'=>0]; }
                    $items[$bid]['diambil'] += $q;
                    $setelah = ($absenWaktu !== null) && (strcmp($r['waktu'], $absenWaktu) > 0);
                    if ($kind[$bid] === 'ambil' && $setelah) { $items[$bid]['ambil_setelah_absen'] += $q; }
                    if ($kind[$bid] === 'ambil' && $q > 0) {
                        $rincian[] = ['bahan_id'=>$bid, 'nama'=>$namaBahan[$bid] ?? '', 'cabang'=>$nmA, 'jam'=>substr($r['waktu'], 11, 5), 'qty'=>$q, 'setelah_absen'=>$setelah];
                    }
                }
            }
            $rl = $conn->query("SELECT audit_json FROM laporan_settlement WHERE cabang='$e' AND DATE(waktu)='$tgl'");
            while ($rl && $r = $rl->fetch_assoc()) {
                $sudahLapor[$nmA] = true;
                foreach ((json_decode($r['audit_json'] ?? '[]', true) ?: []) as $it) {
                    $bid = (int)($it['bahanId'] ?? 0);
                    if ($bid > 0 && ($kind[$bid] ?? '') === 'laku') {
                        if (!isset($items[$bid])) { $items[$bid] = ['model'=>'laku', 'diambil'=>0, 'laku'=>0, 'ambil_setelah_absen'=>0]; }
                        $items[$bid]['laku'] += (float)($it['laku'] ?? 0);
                    }
                }
            }
        }
        $belum = [];
        foreach ($anak as $nmA) { if (empty($sudahLapor[$nmA])) { $belum[] = $nmA; } }
        echo json_encode(["items"=>$items ? $items : new stdClass(), "belum_lapor"=>$belum, "absen_waktu"=>$absenWaktu, "rincian"=>$rincian]);
        break;

    case 'get_audit_items_master':
        // Dipakai grid "Bahan Baku (Otomatis)" di warehouse.html. HANYA bahan baku yang
        // dicentang "Audit Stok Harian" (bahan_baku.is_stok_harian=1). Item yang centangnya
        // dimatikan disembunyikan, tapi riwayat ledger-nya tetap tersimpan di DB.
        $output = [];
        $resMaster = $conn->query("SELECT id, nama, satuan FROM bahan_baku WHERE is_stok_harian = 1 ORDER BY nama ASC");
        if ($resMaster) {
            while ($r = $resMaster->fetch_assoc()) {
                $output[] = ["key" => 'bid:' . $r['id'], "bahan_id" => (int)$r['id'], "nama" => $r['nama'], "satuan" => $r['satuan']];
            }
        }
        echo json_encode($output);
        break;
}

$conn->close();
?>