<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/*
| STATUS JADWAL OTOMATIS
| Sebuah jadwal dianggap AKTIF (status = 1) hanya jika:
|   - tanggal hari ini ada di antara Tanggal Mulai dan Tanggal Expired, DAN
|   - jam sekarang ada di antara Jam Mulai dan Jam Selesai.
|     Jam Mulai = diisi manual di form (kosong = saat jadwal disimpan),
|     Jam Selesai = Jam Mulai + Durasi (menit), dihitung otomatis oleh jadwal_jam_dari_durasi.
| Di luar itu status = 0 (nonaktif). Tidak ada lagi pengaturan manual.
| Jam yang dipakai adalah jam server, zona waktu Asia/Jakarta.
| Pengecualian: jadwal tetap aktif selama ada siswa yang dijeda atau diberi tambahan waktu
| dan waktunya belum habis (lihat jadwal_syarat_perpanjangan).
|
| CATATAN PERBAIKAN:
| Kolom tgl_mulai / tgl_selesai di database bertipe DATETIME (contoh "2026-11-01 00:00:00"),
| sedangkan tanggal hari ini berformat "2026-11-01". Jika dibandingkan sebagai teks, nilai DATETIME
| selalu dianggap lebih besar sehingga jadwal ditolak tepat di hari mulainya (Kode 003).
| Karena itu semua tanggal & jam dinormalisasi dulu lewat jadwal_normalisasi_tanggal()
| dan jadwal_normalisasi_jam() sebelum dibandingkan.
|
| PERBAIKAN PERFORMA (saat ujian ramai):
| Versi lama menjalankan "UPDATE cbt_jadwal SET status = CASE ..." TANPA WHERE pada SETIAP request,
| lalu jadwal yang diperpanjang dimatikan (0) dan dihidupkan lagi (1) pada request yang sama.
| Dengan ratusan siswa, itu menjadi antrean kunci (lock) di tabel cbt_jadwal dan status sempat
| berkedip 0 bagi request lain. Versi ini:
|   1) menghitung status akhir (jendela waktu ATAU perpanjangan) dalam SATU ekspresi, tanpa kedip,
|   2) mengecek dulu dengan SELECT (tanpa kunci) dan hanya meng-UPDATE bila ada yang benar-benar berubah,
|   3) menyimpan hasil pengecekan kolom (field_exists) dalam variabel static.
*/

if (!function_exists('jadwal_normalisasi_tanggal')) {
    // Mengambil bagian tanggal saja (Y-m-d) dari nilai DATE atau DATETIME.
    // Mengembalikan '' jika kosong atau tidak valid.
    function jadwal_normalisasi_tanggal($nilai) {
        $nilai = trim((string) $nilai);
        if ($nilai === '' || strpos($nilai, '0000-00-00') === 0) {
            return '';
        }
        $tgl = substr($nilai, 0, 10);
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl) ? $tgl : '';
    }
}

if (!function_exists('jadwal_normalisasi_jam')) {
    // Mengubah nilai jam (HH:MM, HH:MM:SS, atau DATETIME) menjadi HH:MM:SS.
    // Mengembalikan '' jika kosong atau tidak valid.
    function jadwal_normalisasi_jam($nilai) {
        $nilai = trim((string) $nilai);
        if ($nilai === '') {
            return '';
        }
        // jika berupa DATETIME, ambil bagian jamnya
        if (strpos($nilai, ' ') !== false) {
            $bagian = explode(' ', $nilai);
            $nilai = end($bagian);
        }
        if (preg_match('/^([01]?\d|2[0-3]):([0-5]\d)(?::([0-5]\d))?$/', $nilai, $m)) {
            return sprintf('%02d:%02d:%02d', (int) $m[1], (int) $m[2], isset($m[3]) ? (int) $m[3] : 0);
        }
        return '';
    }
}

if (!function_exists('jadwal_status_otomatis')) {
    // Mengembalikan '1' atau '0' untuk sebuah jadwal pada waktu sekarang.
    // $tgl_mulai/$tgl_selesai format Y-m-d atau DATETIME, $jam_* format HH:MM atau HH:MM:SS (boleh kosong).
    function jadwal_status_otomatis($tgl_mulai, $tgl_selesai, $jam_mulai = null, $jam_selesai = null) {
        $now = new DateTime('now', new DateTimeZone('Asia/Jakarta'));
        $tgl = $now->format('Y-m-d');
        $jam = $now->format('H:i:s');

        $tgl_mulai   = jadwal_normalisasi_tanggal($tgl_mulai);
        $tgl_selesai = jadwal_normalisasi_tanggal($tgl_selesai);

        if ($tgl_mulai === '' || $tgl_selesai === '') {
            return '0';
        }
        if (!($tgl_mulai <= $tgl && $tgl_selesai >= $tgl)) {
            return '0';
        }

        $jm = jadwal_normalisasi_jam($jam_mulai);
        $js = jadwal_normalisasi_jam($jam_selesai);
        if ($jm !== '' && $js !== '') {
            if (!($jm <= $jam && $js > $jam)) {
                return '0';
            }
        }
        return '1';
    }
}

if (!function_exists('jadwal_jam_dari_durasi')) {
    // Menghitung [jam_mulai, jam_selesai] format HH:MM:SS.
    //   - $jam_mulai (HH:MM / HH:MM:SS) diisi manual di form -> dipakai apa adanya.
    //   - $jam_mulai kosong -> memakai waktu saat jadwal disimpan.
    //   - jam_selesai = jam_mulai + durasi (menit).
    // Tanggal TIDAK diubah, tetap memakai Tanggal Mulai & Tanggal Expired dari form.
    // Jika melewati tengah malam, jam_selesai dibatasi 23:59:59 (jadwal tidak menyeberang hari).
    function jadwal_jam_dari_durasi($durasi, $jam_mulai = null) {
        $durasi = max(1, (int) $durasi);
        $tz = new DateTimeZone('Asia/Jakarta');
        $mulai = new DateTime('now', $tz);
        if (!empty($jam_mulai) && preg_match('/^([01]?\d|2[0-3]):([0-5]\d)(?::([0-5]\d))?$/', trim($jam_mulai), $m)) {
            $mulai->setTime((int) $m[1], (int) $m[2], isset($m[3]) ? (int) $m[3] : 0);
        }
        $selesai = clone $mulai;
        $selesai->modify('+' . $durasi . ' minutes');
        $jam_selesai = ($selesai->format('Y-m-d') === $mulai->format('Y-m-d')) ? $selesai->format('H:i:s') : '23:59:59';
        return [$mulai->format('H:i:s'), $jam_selesai];
    }
}

if (!function_exists('jadwal_info_kolom')) {
    // Hasil field_exists disimpan agar tidak ada query metadata berulang dalam satu request.
    function jadwal_info_kolom() {
        static $info = null;
        if ($info === null) {
            $CI =& get_instance();
            $info = [
                'jam'          => $CI->db->field_exists('jam_mulai', 'cbt_jadwal') && $CI->db->field_exists('jam_selesai', 'cbt_jadwal'),
                'jeda'         => $CI->db->field_exists('jeda', 'cbt_durasi_siswa'),
                'waktu_tambah' => $CI->db->field_exists('waktu_tambahan', 'cbt_durasi_siswa'),
                'pernah_jeda'  => $CI->db->field_exists('pernah_jeda', 'cbt_durasi_siswa'),
            ];
        }
        return $info;
    }
}

if (!function_exists('jadwal_syarat_perpanjangan')) {
    // Mengembalikan ['sql' => ..., 'bind' => [...]] berupa kondisi EXISTS yang bernilai benar bila
    // sebuah jadwal masih dipakai siswa yang:
    //   - sedang DIJEDA oleh pengawas (maksimal 24 jam sejak dijeda), atau
    //   - mendapat TAMBAHAN WAKTU dan waktu barunya (mulai + durasi + tambahan) belum habis, atau
    //   - pernah dijeda lalu dilanjutkan dan sisa waktu pribadinya belum habis.
    // Kondisi memakai nama tabel "cbt_jadwal" (tanpa alias) sehingga dapat dipakai di SELECT maupun UPDATE.
    // Mengembalikan null bila tidak ada kolom pendukung.
    function jadwal_syarat_perpanjangan($sekarang) {
        $k = jadwal_info_kolom();
        $syarat = [];
        $bind = [];

        if ($k['jeda']) {
            $batas = clone $sekarang;
            $batas->modify('-1 day');
            $syarat[] = "(d.jeda IS NOT NULL AND d.jeda >= ?)";
            $bind[] = $batas->format('Y-m-d H:i:s');
        }
        if ($k['waktu_tambah']) {
            $syarat[] = "(d.waktu_tambahan > 0 AND DATE_ADD(d.mulai, INTERVAL (cbt_jadwal.durasi_ujian + d.waktu_tambahan) MINUTE) > ?)";
            $bind[] = $sekarang->format('Y-m-d H:i:s');
        }
        if ($k['pernah_jeda']) {
            $plus = $k['waktu_tambah'] ? " + COALESCE(d.waktu_tambahan, 0)" : "";
            $syarat[] = "(d.pernah_jeda = 1 AND DATE_ADD(d.mulai, INTERVAL (cbt_jadwal.durasi_ujian" . $plus . ") MINUTE) > ?)";
            $bind[] = $sekarang->format('Y-m-d H:i:s');
        }
        if (empty($syarat)) {
            return null;
        }

        $sql = "EXISTS (SELECT 1 FROM cbt_durasi_siswa d WHERE d.id_jadwal = cbt_jadwal.id_jadwal"
             . " AND d.selesai IS NULL AND d.mulai IS NOT NULL AND (" . implode(' OR ', $syarat) . "))";
        return ['sql' => $sql, 'bind' => $bind];
    }
}

if (!function_exists('jadwal_pertahankan_perpanjangan')) {
    // Dipertahankan untuk kompatibilitas bila dipanggil dari tempat lain.
    // Menghidupkan (status = 1) jadwal yang masih punya siswa dijeda/tambahan waktu.
    function jadwal_pertahankan_perpanjangan($sekarang) {
        $CI =& get_instance();
        $p = jadwal_syarat_perpanjangan($sekarang);
        if ($p === null) {
            return 0;
        }
        $cek = $CI->db->query("SELECT 1 FROM cbt_jadwal WHERE status <> '1' AND " . $p['sql'] . " LIMIT 1", $p['bind']);
        if ($cek->num_rows() == 0) {
            return 0;
        }
        $CI->db->query("UPDATE cbt_jadwal SET status = '1' WHERE status <> '1' AND " . $p['sql'], $p['bind']);
        return $CI->db->affected_rows();
    }
}

if (!function_exists('jadwal_sinkron_status')) {
    // Menyamakan kolom status SEMUA jadwal dengan tanggal & jam sekarang (+ perpanjangan siswa).
    // Dijalankan maksimal sekali per request, dan hanya menulis ke database bila ada yang berubah.
    // Perbandingan tanggal memakai DATE() agar kolom DATE maupun DATETIME diperlakukan sama
    // dengan jadwal_status_otomatis() di PHP.
    function jadwal_sinkron_status() {
        static $sudah = false;
        if ($sudah) {
            return 0;
        }
        $sudah = true;

        $CI =& get_instance();
        if (!isset($CI->db)) {
            $CI->load->database();
        }
        $now = new DateTime('now', new DateTimeZone('Asia/Jakarta'));
        $tgl = $now->format('Y-m-d');
        $jam = $now->format('H:i:s');

        $k = jadwal_info_kolom();

        $kondisi = "tgl_mulai IS NOT NULL AND tgl_selesai IS NOT NULL AND tgl_mulai <> '0000-00-00' AND tgl_selesai <> '0000-00-00'"
                 . " AND DATE(tgl_mulai) <= ? AND DATE(tgl_selesai) >= ?";
        $bind = [$tgl, $tgl];
        if ($k['jam']) {
            $kondisi .= " AND (jam_mulai IS NULL OR jam_selesai IS NULL OR (jam_mulai <= ? AND jam_selesai > ?))";
            $bind[] = $jam;
            $bind[] = $jam;
        }

        // jendela waktu ATAU masih diperpanjang (dijeda / tambahan waktu)
        $aktif = "(" . $kondisi . ")";
        $perp = jadwal_syarat_perpanjangan($now);
        if ($perp !== null) {
            $aktif = "(" . $aktif . " OR " . $perp['sql'] . ")";
            $bind = array_merge($bind, $perp['bind']);
        }
        $ekspresi = "CASE WHEN " . $aktif . " THEN '1' ELSE '0' END";

        // 1) cek tanpa kunci: ada jadwal yang statusnya perlu berubah?
        $cek = $CI->db->query("SELECT 1 FROM cbt_jadwal WHERE status <> " . $ekspresi . " LIMIT 1", $bind);
        if ($cek->num_rows() == 0) {
            return 0;
        }

        // 2) hanya baris yang berubah yang ditulis
        $CI->db->query(
            "UPDATE cbt_jadwal SET status = " . $ekspresi . " WHERE status <> " . $ekspresi,
            array_merge($bind, $bind)
        );
        return $CI->db->affected_rows();
    }
}

if (!function_exists('jadwal_aktif_sekarang')) {
    // Daftar jadwal yang sedang berlangsung (dipakai dropdown login & pengecekan login siswa).
    function jadwal_aktif_sekarang() {
        jadwal_sinkron_status();

        $CI =& get_instance();
        $CI->db->select('id_jadwal, id_bank');
        $CI->db->from('cbt_jadwal');
        $CI->db->where('status', '1');
        $CI->db->order_by('jam_ke', 'ASC');
        return $CI->db->get()->result_array();
    }
}

if (!function_exists('jadwal_login_pesan')) {
    function jadwal_login_pesan() {
        return 'Ujian untuk mata pelajaran ini belum dibuka atau sudah berakhir. Periksa tanggal dan jam ujian.';
    }
}