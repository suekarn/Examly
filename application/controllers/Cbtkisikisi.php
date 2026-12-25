<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Cbtkisikisi - Halaman Kisi-kisi Bank Soal
 * Letakkan di: application/controllers/Cbtkisikisi.php
 *
 * - Daftar soal dibaca langsung dari tabel soal (otomatis ikut berubah saat soal diupload/diedit).
 * - Materi, indikator, level disimpan di tabel cbt_kisikisi (kunci: id_bank + nomor_soal).
 * - Isi otomatis memakai Claude API (lihat config/kisikisi.php).
 * - Import / template CSV untuk pengisian dari Excel.
 */
class Cbtkisikisi extends CI_Controller
{
    private $tbl_soal  = 'cbt_soal';
    private $tbl_bank  = 'cbt_bank_soal';
    private $tbl_mapel = 'master_mapel';

    private $jenis = [
        '1' => 'Pilihan Ganda',
        '2' => 'PG Kompleks',
        '3' => 'Menjodohkan',
        '4' => 'Isian Singkat',
        '5' => 'Uraian',
    ];
    private $level_default = ['1' => 'L1', '2' => 'L2', '3' => 'L2', '4' => 'L2', '5' => 'L3'];

    public function __construct()
    {
        parent::__construct();
        if (!$this->ion_auth->logged_in()) {
            redirect('auth');
        }
        if (!$this->ion_auth->is_admin() && !$this->ion_auth->in_group('guru')) {
            show_error('Hanya Administrator dan guru yang diberi hak untuk mengakses halaman ini', 403, 'Akses Terlarang');
        }
        $this->load->database();
        $this->config->load('kisikisi', false, true);
        $this->_buat_tabel();
    }

    private function _buat_tabel()
    {
        $this->db->query("CREATE TABLE IF NOT EXISTS `cbt_kisikisi` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `id_bank` INT(11) NOT NULL,
            `nomor_soal` INT(11) NOT NULL,
            `materi` VARCHAR(255) DEFAULT NULL,
            `indikator` TEXT DEFAULT NULL,
            `level` VARCHAR(10) DEFAULT NULL,
            `updated` DATETIME DEFAULT NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uk_bank_nomor` (`id_bank`,`nomor_soal`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }

    /* ---------- Data bank & soal ---------- */

    private function _ambil_data($id_bank, $dengan_opsi = false)
    {
        $id_bank = (int)$id_bank;
        if (!$id_bank) {
            show_error('ID bank soal tidak valid.', 400);
        }
        if (!$this->db->table_exists($this->tbl_soal) || !$this->db->table_exists($this->tbl_bank)) {
            show_error('Tabel <b>' . html_escape($this->tbl_soal) . '</b> atau <b>' . html_escape($this->tbl_bank)
                . '</b> tidak ditemukan. Ubah nama tabel di bagian atas file Cbtkisikisi.php.', 500);
        }

        $this->db->select('b.*')->from($this->tbl_bank . ' b')->where('b.id_bank', $id_bank);
        if ($this->db->table_exists($this->tbl_mapel) && $this->db->field_exists('id_mapel', $this->tbl_bank)) {
            $this->db->select('m.nama_mapel')->join($this->tbl_mapel . ' m', 'm.id_mapel = b.id_mapel', 'left');
        }
        $bank = $this->db->get()->row();
        if (!$bank) {
            show_404();
        }

        $fields = $this->db->list_fields($this->tbl_soal);
        $kolom_bank = null;
        $nilai_bank = null;
        foreach (['id_bank', 'bank_id', 'id_bank_soal', 'id_banksoal', 'bank_soal', 'bank_kode', 'kode_bank'] as $c) {
            if (in_array($c, $fields)) {
                $kolom_bank = $c;
                $nilai_bank = ($c === 'bank_kode' || $c === 'kode_bank') ? $bank->bank_kode : $id_bank;
                break;
            }
        }
        $kn = in_array('nomor_soal', $fields) ? 'nomor_soal' : (in_array('nomor', $fields) ? 'nomor' : null);
        if (!$kolom_bank || !$kn || !in_array('jenis', $fields) || !in_array('soal', $fields)) {
            show_error('Kolom tabel <b>' . html_escape($this->tbl_soal) . '</b> tidak cocok. Kolom yang ada: <b>'
                . html_escape(implode(', ', $fields)) . '</b>. Kirim daftar kolom ini agar controller disesuaikan.', 500);
        }

        $select = "$kn AS nomor_soal, jenis, soal";
        $opsi_cols = [];
        if ($dengan_opsi) {
            foreach (['opsi_a', 'opsi_b', 'opsi_c', 'opsi_d', 'opsi_e'] as $o) {
                if (in_array($o, $fields)) {
                    $opsi_cols[] = $o;
                    $select .= ", $o";
                }
            }
        }
        $soal = $this->db->select($select, false)
            ->where($kolom_bank, $nilai_bank)
            ->order_by("CAST($kn AS UNSIGNED)", 'ASC', false)
            ->get($this->tbl_soal)->result();

        $rows = [];
        foreach ($soal as $s) {
            $teks = trim(preg_replace('/\s+/', ' ', strip_tags(html_entity_decode($s->soal))));
            $opsi = [];
            foreach ($opsi_cols as $o) {
                $v = $s->$o;
                $dec = json_decode($v, true);
                if (is_array($dec)) {
                    $v = implode(' | ', array_map('strval', array_filter($dec, 'is_scalar')));
                }
                $v = trim(preg_replace('/\s+/', ' ', strip_tags(html_entity_decode((string)$v))));
                if ($v !== '') {
                    $opsi[] = $v;
                }
            }
            $rows[] = (object)['nomor' => (int)$s->nomor_soal, 'jenis' => (string)$s->jenis, 'teks' => $teks, 'opsi' => $opsi];
        }
        return [$bank, $rows];
    }

    private function _tersimpan($id_bank)
    {
        $out = [];
        foreach ($this->db->get_where('cbt_kisikisi', ['id_bank' => (int)$id_bank])->result() as $r) {
            $out[(int)$r->nomor_soal] = $r;
        }
        return $out;
    }

    private function _level($v)
    {
        $v = strtoupper(trim((string)$v));
        if (in_array($v, ['1', '2', '3'])) {
            $v = 'L' . $v;
        }
        return in_array($v, ['L1', 'L2', 'L3']) ? $v : '';
    }

    private function _upsert($id_bank, $nomor, $materi, $indikator, $level)
    {
        $this->db->query(
            "INSERT INTO cbt_kisikisi (id_bank, nomor_soal, materi, indikator, level, updated)
             VALUES (?, ?, ?, ?, ?, NOW())
             ON DUPLICATE KEY UPDATE materi = VALUES(materi), indikator = VALUES(indikator),
                                     level = VALUES(level), updated = NOW()",
            [(int)$id_bank, (int)$nomor, $materi, $indikator, $level]
        );
    }

    /* ---------- Halaman utama ---------- */

    public function index($id_bank = null)
    {
        list($bank, $soal) = $this->_ambil_data($id_bank, true);
        $tersimpan = $this->_tersimpan($bank->id_bank);

        $rows = [];
        $untuk_ai = [];
        foreach ($soal as $s) {
            $k = isset($tersimpan[$s->nomor]) ? $tersimpan[$s->nomor] : null;
            $teks = $s->teks;
            $untuk_ai[] = [
                'nomor'  => $s->nomor,
                'bentuk' => isset($this->jenis[$s->jenis]) ? $this->jenis[$s->jenis] : 'Soal',
                'teks'   => $s->teks,
                'opsi'   => $s->opsi,
            ];
            if (function_exists('mb_substr') && mb_strlen($teks) > 140) {
                $teks = mb_substr($teks, 0, 140) . '...';
            }
            $rows[] = (object)[
                'nomor'     => $s->nomor,
                'bentuk'    => isset($this->jenis[$s->jenis]) ? $this->jenis[$s->jenis] : '-',
                'teks'      => $teks,
                'materi'    => $k ? $k->materi : '',
                'indikator' => $k ? $k->indikator : '',
                'level'     => ($k && $k->level) ? $k->level : (isset($this->level_default[$s->jenis]) ? $this->level_default[$s->jenis] : 'L2'),
            ];
        }

        $this->load->view('cbt/kisikisi/index', [
            'bank'      => $bank,
            'rows'      => $rows,
            'untuk_ai'  => $untuk_ai,
            'konteks'   => (string)$this->config->item('kisikisi_konteks'),
            'csrf_name' => $this->security->get_csrf_token_name(),
            'csrf_hash' => $this->security->get_csrf_hash(),
            'sukses'    => $this->session->flashdata('kisikisi_ok'),
            'galat'     => $this->session->flashdata('kisikisi_err'),
        ]);
    }

    public function simpan()
    {
        if ($this->input->method() !== 'post') {
            show_404();
        }
        $id_bank   = (int)$this->input->post('id_bank');
        $materi    = (array)$this->input->post('materi');
        $indikator = (array)$this->input->post('indikator');
        $level     = (array)$this->input->post('level');

        foreach ($materi as $nomor => $val) {
            $this->_upsert(
                $id_bank, $nomor, $val,
                isset($indikator[$nomor]) ? $indikator[$nomor] : '',
                isset($level[$nomor]) ? $this->_level($level[$nomor]) : ''
            );
        }
        $this->session->set_flashdata('kisikisi_ok', 'Kisi-kisi berhasil disimpan.');
        redirect('cbtkisikisi/index/' . $id_bank);
    }

    /* ---------- Opsi 3: Template & Import CSV ---------- */

    public function template($id_bank = null)
    {
        list($bank, $soal) = $this->_ambil_data($id_bank, false);
        $tersimpan = $this->_tersimpan($bank->id_bank);

        $nama = preg_replace('/[^A-Za-z0-9_-]/', '_', $bank->bank_kode);
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="kisikisi_' . $nama . '.csv"');
        echo "\xEF\xBB\xBF";
        $out = fopen('php://output', 'w');
        fputcsv($out, ['nomor', 'bentuk', 'soal', 'materi', 'indikator', 'level'], ';');
        foreach ($soal as $s) {
            $k = isset($tersimpan[$s->nomor]) ? $tersimpan[$s->nomor] : null;
            fputcsv($out, [
                $s->nomor,
                isset($this->jenis[$s->jenis]) ? $this->jenis[$s->jenis] : '',
                $s->teks,
                $k ? $k->materi : '',
                $k ? $k->indikator : '',
                $k ? $k->level : '',
            ], ';');
        }
        fclose($out);
        exit;
    }

    public function import()
    {
        if ($this->input->method() !== 'post') {
            show_404();
        }
        $id_bank = (int)$this->input->post('id_bank');
        $balik = 'cbtkisikisi/index/' . $id_bank;

        if (empty($_FILES['file']['tmp_name']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
            $this->session->set_flashdata('kisikisi_err', 'File CSV belum dipilih atau gagal diupload.');
            redirect($balik);
        }
        $isi = file_get_contents($_FILES['file']['tmp_name']);
        $isi = preg_replace('/^\xEF\xBB\xBF/', '', $isi);
        if (function_exists('mb_check_encoding') && !mb_check_encoding($isi, 'UTF-8')) {
            $isi = mb_convert_encoding($isi, 'UTF-8', 'Windows-1252');
        }
        $baris1 = strtok($isi, "\n");
        $delim = ';';
        if (substr_count($baris1, "\t") > substr_count($baris1, ';') && substr_count($baris1, "\t") > substr_count($baris1, ',')) {
            $delim = "\t";
        } elseif (substr_count($baris1, ',') > substr_count($baris1, ';')) {
            $delim = ',';
        }

        $fh = fopen('php://temp', 'r+');
        fwrite($fh, $isi);
        rewind($fh);

        $header = fgetcsv($fh, 0, $delim);
        $idx = [];
        foreach ((array)$header as $i => $h) {
            $idx[strtolower(trim($h))] = $i;
        }
        if (!isset($idx['nomor'])) {
            fclose($fh);
            $this->session->set_flashdata('kisikisi_err', 'Baris pertama harus berisi judul kolom: nomor, materi, indikator, level.');
            redirect($balik);
        }

        $ok = 0;
        while (($c = fgetcsv($fh, 0, $delim)) !== false) {
            $nomor = isset($c[$idx['nomor']]) ? (int)trim($c[$idx['nomor']]) : 0;
            if ($nomor <= 0) {
                continue;
            }
            $materi    = isset($idx['materi']) && isset($c[$idx['materi']]) ? trim($c[$idx['materi']]) : '';
            $indikator = isset($idx['indikator']) && isset($c[$idx['indikator']]) ? trim($c[$idx['indikator']]) : '';
            $level     = isset($idx['level']) && isset($c[$idx['level']]) ? $this->_level($c[$idx['level']]) : '';
            $this->_upsert($id_bank, $nomor, $materi, $indikator, $level);
            $ok++;
        }
        fclose($fh);
        $this->session->set_flashdata('kisikisi_ok', "Import selesai: $ok baris kisi-kisi diperbarui.");
        redirect($balik);
    }

    /* ---------- Opsi 1: Isi otomatis dengan Claude API ---------- */

    private function _json($data)
    {
        $data['csrf'] = $this->security->get_csrf_hash();
        $this->output->set_content_type('application/json')->set_output(json_encode($data));
    }

    public function isi_otomatis()
    {
        if ($this->input->method() !== 'post') {
            show_404();
        }
        @set_time_limit(180);

        $key = trim((string)$this->config->item('kisikisi_api_key'));
        if ($key === '') {
            return $this->_json(['ok' => false, 'pesan' => 'API key belum diisi. Isi dulu di application/config/kisikisi.php']);
        }
        if (!function_exists('curl_init')) {
            return $this->_json(['ok' => false, 'pesan' => 'Ekstensi cURL PHP belum aktif (aktifkan extension=curl di php.ini lalu restart Apache).']);
        }

        $id_bank = (int)$this->input->post('id_bank');
        $mulai   = max(0, (int)$this->input->post('mulai'));
        $jumlah  = 8;

        list($bank, $soal) = $this->_ambil_data($id_bank, true);
        $total = count($soal);
        $batch = array_slice($soal, $mulai, $jumlah);
        if (empty($batch)) {
            return $this->_json(['ok' => true, 'items' => [], 'total' => $total, 'next' => $total]);
        }

        $mapel   = !empty($bank->nama_mapel) ? $bank->nama_mapel : $bank->bank_kode;
        $konteks = $this->config->item('kisikisi_konteks');
        $daftar  = '';
        foreach ($batch as $s) {
            $bentuk = isset($this->jenis[$s->jenis]) ? $this->jenis[$s->jenis] : 'Soal';
            $daftar .= "Nomor {$s->nomor} [{$bentuk}]: {$s->teks}\n";
            if (!empty($s->opsi)) {
                $daftar .= '  Opsi: ' . implode(' / ', $s->opsi) . "\n";
            }
            $daftar .= "\n";
        }

        $prompt = "Kamu membantu guru menyusun kisi-kisi soal ujian.\n"
            . "Mata pelajaran: {$mapel}. Konteks: {$konteks}.\n\n"
            . "Untuk setiap soal di bawah, tentukan:\n"
            . "Kisi-kisi ini akan dibaca oleh siswa SEKOLAH DASAR (kelas 1-6), jadi pakai bahasa yang sangat sederhana.\n"
            . "- materi: nama materi singkat (maks 5 kata) dengan kata yang mudah dipahami anak SD\n"
            . "- indikator: satu kalimat pendek (maks 15 kata) yang menjelaskan apa yang harus bisa dilakukan siswa. "
            . "Awali dengan \"Siswa dapat ...\" lalu kata kerja sederhana (menyebutkan, menghitung, membandingkan, memilih, menjelaskan). "
            . "JANGAN pakai kata \"disajikan\", \"peserta didik\", \"menganalisis\", \"mengevaluasi\", atau istilah sulit lain.\n"
            . "- level: L1 (mengingat/memahami), L2 (menerapkan), atau L3 (menalar/HOTS)\n\n"
            . "Balas HANYA dengan JSON array, tanpa teks lain dan tanpa tanda ```, contoh:\n"
            . "[{\"nomor\":1,\"materi\":\"...\",\"indikator\":\"...\",\"level\":\"L1\"}]\n\n"
            . "Daftar soal:\n\n" . $daftar;

        $err = '';
        $teks = $this->_panggil_claude($key, $prompt, $err);
        if ($teks === null) {
            return $this->_json(['ok' => false, 'pesan' => $err]);
        }

        $awal = strpos($teks, '[');
        $akhir = strrpos($teks, ']');
        $arr = ($awal !== false && $akhir !== false) ? json_decode(substr($teks, $awal, $akhir - $awal + 1), true) : null;
        if (!is_array($arr)) {
            return $this->_json(['ok' => false, 'pesan' => 'Jawaban AI tidak bisa dibaca. Coba lagi.']);
        }

        $items = [];
        foreach ($arr as $a) {
            if (!isset($a['nomor'])) {
                continue;
            }
            $items[] = [
                'nomor'     => (int)$a['nomor'],
                'materi'    => isset($a['materi']) ? trim($a['materi']) : '',
                'indikator' => isset($a['indikator']) ? trim($a['indikator']) : '',
                'level'     => $this->_level(isset($a['level']) ? $a['level'] : ''),
            ];
        }
        return $this->_json(['ok' => true, 'items' => $items, 'total' => $total, 'next' => $mulai + count($batch)]);
    }

    private function _panggil_claude($key, $prompt, &$err)
    {
        $ch = curl_init('https://api.anthropic.com/v1/messages');
        $opt = [
            CURLOPT_POST           => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 150,
            CURLOPT_HTTPHEADER     => [
                'content-type: application/json',
                'x-api-key: ' . $key,
                'anthropic-version: 2023-06-01',
            ],
            CURLOPT_POSTFIELDS     => json_encode([
                'model'      => $this->config->item('kisikisi_model') ?: 'claude-sonnet-5-5',
                'max_tokens' => 4000,
                'messages'   => [['role' => 'user', 'content' => $prompt]],
            ]),
        ];
        $ca = trim((string)$this->config->item('kisikisi_ca_bundle'));
        if ($ca !== '') {
            $opt[CURLOPT_CAINFO] = $ca;
        }
        curl_setopt_array($ch, $opt);
        $res = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $cerr = curl_error($ch);
        curl_close($ch);

        if ($res === false) {
            $err = 'Gagal terhubung ke Claude API: ' . $cerr
                . (stripos($cerr, 'SSL') !== false ? ' (isi kisikisi_ca_bundle di config/kisikisi.php)' : '');
            return null;
        }
        $j = json_decode($res, true);
        if ($code !== 200 || empty($j['content'][0]['text'])) {
            $err = 'Claude API menolak permintaan (HTTP ' . $code . '): '
                . (isset($j['error']['message']) ? $j['error']['message'] : substr($res, 0, 200));
            return null;
        }
        return $j['content'][0]['text'];
    }
}