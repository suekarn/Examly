<?php
// AMBIL_SKOR.PHP - endpoint live score (versi rapi)
// LETAKKAN DI: C:\xampp\htdocs\ambil_skor.php  (folder root, BUKAN di dalam application)

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

// ---------- Pengaturan ----------
// Isi dengan IP komputer pengawas/guru agar siswa tidak bisa membuka halaman ini.
// Contoh: ['127.0.0.1', '192.168.1.10']  | Kosongkan [] untuk mematikan pembatasan.
$IP_DIIZINKAN = [];

// Jumlah siswa maksimal yang ditampilkan
$BATAS = 50;

// Lama hasil disimpan di cache (detik). Selama waktu ini, berapa pun monitor yang
// terbuka, database HANYA di-query satu kali. Naikkan jika ingin lebih ringan.
$CACHE_DETIK = 8;
// --------------------------------

if (!empty($IP_DIIZINKAN) && !in_array($_SERVER['REMOTE_ADDR'], $IP_DIIZINKAN, true)) {
    http_response_code(403);
    echo json_encode([]);
    exit;
}

// 0. CACHE: jika hasil masih segar, langsung kirim tanpa menyentuh database sama sekali
$file_cache = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'garuda_livescore_cache.json';
if (is_file($file_cache) && (time() - filemtime($file_cache)) < $CACHE_DETIK) {
    readfile($file_cache);
    exit;
}

// Hanya satu proses yang boleh menyegarkan cache. Yang lain memakai data lama
// supaya tidak terjadi penumpukan query saat cache kedaluwarsa.
$kunci = @fopen($file_cache . '.lock', 'c');
if ($kunci && !flock($kunci, LOCK_EX | LOCK_NB)) {
    if (is_file($file_cache)) {
        readfile($file_cache);
    } else {
        echo json_encode([]);
    }
    exit;
}

// 1. Baca konfigurasi database asli GarudaCBT
define('BASEPATH', true);
$config_file = __DIR__ . '/application/config/database.php';
if (!file_exists($config_file)) {
    http_response_code(500);
    echo json_encode(['error' => 'database.php tidak ditemukan. Pastikan file ini di folder htdocs (root).']);
    exit;
}
include $config_file;
$cfg = $db['default'];

mysqli_report(MYSQLI_REPORT_OFF);
$koneksi = new mysqli($cfg['hostname'], $cfg['username'], $cfg['password'], $cfg['database']);
if ($koneksi->connect_error) {
    http_response_code(500);
    echo json_encode(['error' => 'Koneksi database gagal']);
    exit;
}
$koneksi->set_charset('utf8mb4');

// 2. Tentukan kolom penilaian SEKALI saja, lalu disimpan di file cache kecil
$cache_kolom = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'garuda_kolom_eval.txt';
$kolom_evaluasi = @file_get_contents($cache_kolom);

if (!in_array($kolom_evaluasi, ['ss.status_jawaban', 'ss.is_benar', 'ss.jawaban_siswa = ss.jawaban_benar'], true)) {
    $kolom_evaluasi = 'ss.jawaban_siswa = ss.jawaban_benar';
    $r = $koneksi->query("SHOW COLUMNS FROM cbt_soal_siswa LIKE 'status_jawaban'");
    if ($r && $r->num_rows > 0) {
        $kolom_evaluasi = 'ss.status_jawaban';
    } else {
        $r2 = $koneksi->query("SHOW COLUMNS FROM cbt_soal_siswa LIKE 'is_benar'");
        if ($r2 && $r2->num_rows > 0) {
            $kolom_evaluasi = 'ss.is_benar';
        }
    }
    @file_put_contents($cache_kolom, $kolom_evaluasi);
}

if ($kolom_evaluasi === 'ss.jawaban_siswa = ss.jawaban_benar') {
    $benar = "(ss.jawaban_siswa = ss.jawaban_benar)";
    $salah = "(ss.jawaban_siswa <> ss.jawaban_benar)";
} else {
    $benar = "({$kolom_evaluasi} = '1')";
    $salah = "({$kolom_evaluasi} = '0')";
}

// 3. Query siswa yang sedang ujian (status = 1)
$sql = "SELECT
            s.nama AS nama_siswa,
            d.mulai AS mulai,
            COALESCE(SUM(CASE WHEN {$benar} THEN 1 ELSE 0 END), 0) AS jml_benar,
            COALESCE(SUM(CASE WHEN {$salah} THEN 1 ELSE 0 END), 0) AS jml_salah
        FROM cbt_durasi_siswa d
        INNER JOIN master_siswa s ON d.id_siswa = s.id_siswa
        LEFT JOIN cbt_soal_siswa ss ON d.id_siswa = ss.id_siswa AND d.id_jadwal = ss.id_jadwal
        WHERE d.status = 1
        GROUP BY d.id_siswa, d.id_jadwal, s.nama, d.mulai
        ORDER BY d.mulai DESC
        LIMIT " . (int)$BATAS;

$result = $koneksi->query($sql);
$data = [];

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $benar_n = (int)$row['jml_benar'];
        $salah_n = (int)$row['jml_salah'];
        $dijawab = $benar_n + $salah_n;
        $row['jml_benar'] = $benar_n;
        $row['jml_salah'] = $salah_n;
        $row['nilai'] = $dijawab > 0 ? round(($benar_n / $dijawab) * 100, 1) : 0;
        $data[] = $row;
    }
} else {
    http_response_code(500);
    echo json_encode(['error' => 'Query gagal: ' . $koneksi->error]);
    $koneksi->close();
    exit;
}

$json = json_encode($data);

// Simpan ke cache (tulis ke file sementara dulu lalu diganti, agar tidak terbaca setengah jadi)
$tmp = $file_cache . '.' . getmypid() . '.tmp';
if (@file_put_contents($tmp, $json) !== false) {
    @rename($tmp, $file_cache);
    @unlink($tmp);
}

echo $json;
$koneksi->close();