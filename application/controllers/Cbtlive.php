<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Cbtlive extends CI_Controller {

    // Lama hasil disimpan di cache (detik). Berapa pun monitor yang terbuka,
    // database hanya di-query sekali per rentang waktu ini.
    private $cache_detik = 8;

    // Jumlah siswa maksimal yang ditampilkan
    private $batas = 100;

    public function __construct() {
        parent::__construct();
        $this->load->helper('url');

        // Harus sudah login
        if (!$this->ion_auth->logged_in()) {
            $this->output->set_status_header(401);
            exit(json_encode(['status' => 'expired']));
        }
        // Siswa juga berstatus "login", jadi siswa HARUS ditolak di sini
        if ($this->ion_auth->in_group('siswa')) {
            $this->output->set_status_header(403);
            exit(json_encode(['status' => 'forbidden']));
        }
    }

    /**
     * Endpoint AJAX untuk view live_tabel.php
     * Opsional: ?jadwal=ID untuk membatasi ke satu jadwal ujian.
     * Hanya menampilkan siswa yang SEDANG ujian (status = 1).
     */
    public function ambil_tabel_ajax() {
        $id_jadwal = $this->input->get('jadwal', true);
        $id_jadwal = ($id_jadwal !== null && $id_jadwal !== '') ? (int)$id_jadwal : 0;

        // Cache file di application/cache (bukan folder Temp Windows yang sering ditolak aksesnya)
        $dir = $this->_dir_cache();
        $file_cache = $dir ? $dir . 'garuda_cbtlive_' . $id_jadwal . '.ser' : null;

        $materi = null;
        if ($file_cache && is_file($file_cache) && (time() - filemtime($file_cache)) < $this->cache_detik) {
            $isi = @file_get_contents($file_cache);
            $materi = $isi !== false ? @unserialize($isi, ['allowed_classes' => ['stdClass']]) : null;
        }

        if (!is_array($materi)) {
            $materi = $this->_query_live($id_jadwal);
            if ($file_cache) {
                $tmp = $file_cache . '.' . getmypid() . '.tmp';
                if (@file_put_contents($tmp, serialize($materi)) !== false) {
                    @rename($tmp, $file_cache);
                    @unlink($tmp);
                }
            }
        }

        $data['materi'] = $materi;
        $this->load->view('live_tabel', $data);
    }

    private function _dir_cache() {
        $d = APPPATH . 'cache' . DIRECTORY_SEPARATOR;
        return (is_dir($d) && is_writable($d)) ? $d : null;
    }

    // Mencari nama tabel siswa (dan kelas) yang BENAR di database ini, lalu menyimpannya 1 jam
    private function _tabel() {
        $dir = $this->_dir_cache();
        $f = $dir ? $dir . 'garuda_live_tabel.json' : null;
        if ($f && is_file($f) && (time() - filemtime($f)) < 3600) {
            $j = json_decode(@file_get_contents($f), true);
            if (is_array($j) && !empty($j['siswa'])) {
                return $j;
            }
        }

        // Tabel yang punya kolom id_siswa dan nama, namanya mengandung "siswa", bukan tabel cbt_/log_
        $q = $this->db->query(
            "SELECT table_name AS tbl FROM information_schema.columns
             WHERE table_schema = DATABASE() AND column_name IN ('id_siswa','nama')
               AND table_name LIKE '%siswa%' AND table_name NOT LIKE 'cbt\\_%' AND table_name NOT LIKE 'log\\_%'
             GROUP BY table_name HAVING COUNT(DISTINCT column_name) = 2
             ORDER BY (table_name = 'master_siswa') DESC, (table_name = 'm_siswa') DESC, LENGTH(table_name) ASC
             LIMIT 1"
        );
        $row = $q ? $q->row() : null;
        if (!$row) {
            return null;
        }
        $siswa = $row->tbl;

        // Kelas hanya dipakai jika tabel siswa punya kolom id_kelas dan ada tabel kelas yang cocok
        $kelas = null;
        $qk = $this->db->query(
            "SELECT 1 AS x FROM information_schema.columns
             WHERE table_schema = DATABASE() AND table_name = ? AND column_name = 'id_kelas' LIMIT 1",
            [$siswa]
        );
        if ($qk && $qk->num_rows() > 0) {
            $qt = $this->db->query(
                "SELECT table_name AS tbl FROM information_schema.columns
                 WHERE table_schema = DATABASE() AND column_name IN ('id_kelas','nama_kelas')
                   AND table_name LIKE '%kelas%'
                 GROUP BY table_name HAVING COUNT(DISTINCT column_name) = 2
                 ORDER BY LENGTH(table_name) ASC LIMIT 1"
            );
            $rk = $qt ? $qt->row() : null;
            if ($rk) {
                $kelas = $rk->tbl;
            }
        }

        $hasil = ['siswa' => $siswa, 'kelas' => $kelas];
        if ($f) {
            @file_put_contents($f, json_encode($hasil));
        }
        return $hasil;
    }

    // Query ringan: hanya siswa yang sedang ujian, dibatasi, tanpa menulis apa pun
    private function _query_live($id_jadwal) {
        $t = $this->_tabel();
        if (!$t) {
            log_message('error', 'Cbtlive: tabel siswa (kolom id_siswa + nama) tidak ditemukan di database');
            return [];
        }

        $ts = '`' . str_replace('`', '', $t['siswa']) . '`';
        if ($t['kelas']) {
            $tk = '`' . str_replace('`', '', $t['kelas']) . '`';
            $nama_expr = "CONCAT(s.nama, ' (', COALESCE(k.nama_kelas, '-'), ')')";
            $join_kelas = "LEFT JOIN {$tk} k ON k.id_kelas = s.id_kelas";
            $group_kelas = ", k.nama_kelas";
        } else {
            $nama_expr = "s.nama";
            $join_kelas = "";
            $group_kelas = "";
        }

        $sql = "SELECT
                    d.id_siswa AS id_siswa,
                    {$nama_expr} AS nama,
                    d.status AS status,
                    d.lama_ujian AS waktu,
                    COALESCE(SUM(CASE WHEN ss.jenis_soal = '1'
                        AND UPPER(ss.jawaban_siswa) = UPPER(ss.jawaban_benar) THEN 1 ELSE 0 END), 0) AS benar,
                    COALESCE(SUM(CASE WHEN ss.jenis_soal = '1'
                        AND ss.jawaban_siswa IS NOT NULL AND ss.jawaban_siswa <> ''
                        AND UPPER(ss.jawaban_siswa) <> UPPER(ss.jawaban_benar) THEN 1 ELSE 0 END), 0) AS salah,
                    COALESCE(SUM(CASE WHEN ss.jenis_soal = '1' THEN 1 ELSE 0 END), 0) AS total_pg
                FROM cbt_durasi_siswa d
                INNER JOIN {$ts} s ON s.id_siswa = d.id_siswa
                {$join_kelas}
                LEFT JOIN cbt_soal_siswa ss ON ss.id_siswa = d.id_siswa AND ss.id_jadwal = d.id_jadwal
                WHERE d.status = 1";
        $bind = [];
        if ($id_jadwal > 0) {
            $sql .= " AND d.id_jadwal = ?";
            $bind[] = $id_jadwal;
        }
        $sql .= " GROUP BY d.id_siswa, d.id_jadwal, s.nama, d.status, d.lama_ujian, d.mulai{$group_kelas}
                  ORDER BY d.mulai DESC
                  LIMIT " . (int)$this->batas;

        $query = $this->db->query($sql, $bind);
        if (!$query) {
            return [];
        }

        $hasil = [];
        foreach ($query->result() as $r) {
            $benar = (int)$r->benar;
            $salah = (int)$r->salah;
            $total = (int)$r->total_pg;
            $r->benar = $benar;
            $r->salah = $salah;
            // Skor sementara PG: benar dibagi total soal PG
            $r->skor = $total > 0 ? round($benar / $total * 100, 1) : 0;
            unset($r->total_pg);
            $hasil[] = $r;
        }
        return $hasil;
    }

    /**
     * NONAKTIF: versi lama memuat seluruh tabel kunci jawaban, menjalankan ratusan query
     * dan MENIMPA nilai resmi (cbt_nilai.pg_nilai) dengan hitungan sederhana tanpa bobot.
     * Nilai resmi dihitung oleh olahNilai() di controller Siswa saat ujian selesai.
     * Endpoint ini dipertahankan agar pemanggil lama tidak error, tetapi tidak menulis apa pun.
     */
    public function hitung_rekap_dashboard() {
        $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode(['status' => 'success', 'message' => 'Nonaktif (nilai resmi dihitung saat ujian selesai)']));
    }
} // Akhir dari Class Controller