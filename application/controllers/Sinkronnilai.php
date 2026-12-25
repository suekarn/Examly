<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Sinkron Nilai: tarik nilai hasil rekap dari Examly komputer sumber (lewat api_nilai.php)
 * ke tabel rekap_nilai di Examly ini. Meniru pola controller Dapodik.
 * Tabel: pengaturan_sinkron_nilai (otomatis dibuat), rekap_nilai, sinkron_log.
 * Letak file: application/controllers/Sinkronnilai.php
 */
class Sinkronnilai extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        if (!$this->ion_auth->logged_in()) {
            redirect('auth');
        }
        if (!$this->ion_auth->is_admin()) {
            show_error('Hanya Administrator yang diberi hak untuk mengakses halaman ini, <a href="' . base_url('dashboard') . '">Kembali ke menu awal</a>', 403, 'Akses Terlarang');
        }
        $this->load->model('Dashboard_model', 'dashboard');
        $this->siapkan_tabel();
    }

    private function output_json($data)
    {
        $this->output->set_content_type('application/json')->set_output(json_encode($data));
    }

    /** Buat tabel yang dibutuhkan bila belum ada (tidak menyentuh tabel yang sudah ada). */
    private function siapkan_tabel()
    {
        if (!$this->db->table_exists('pengaturan_sinkron_nilai')) {
            $this->db->query("CREATE TABLE IF NOT EXISTS pengaturan_sinkron_nilai (
                id INT AUTO_INCREMENT PRIMARY KEY,
                nama VARCHAR(100) NOT NULL DEFAULT 'Sumber nilai',
                url VARCHAR(255) NOT NULL,
                token VARCHAR(255) NOT NULL,
                terakhir_sinkron DATETIME NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        }
        if ($this->db->table_exists('pengaturan_sinkron_nilai') && !$this->db->field_exists('nama', 'pengaturan_sinkron_nilai')) {
            $this->db->query("ALTER TABLE pengaturan_sinkron_nilai ADD nama VARCHAR(100) NOT NULL DEFAULT 'Sumber nilai' AFTER id");
        }
        if (!$this->db->table_exists('rekap_nilai')) {
            $this->db->query("CREATE TABLE IF NOT EXISTS rekap_nilai (
                id INT AUTO_INCREMENT PRIMARY KEY,
                nis VARCHAR(30) NOT NULL,
                nama VARCHAR(150) NOT NULL,
                kelas VARCHAR(50) NOT NULL,
                mapel VARCHAR(150) NOT NULL,
                benar INT NOT NULL DEFAULT 0,
                salah INT NOT NULL DEFAULT 0,
                skor DECIMAL(6,2) NOT NULL DEFAULT 0,
                sumber VARCHAR(20) NOT NULL DEFAULT 'api',
                diambil_pada DATETIME NULL,
                UNIQUE KEY uq_nilai (nis, kelas, mapel)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        }
        if (!$this->db->table_exists('pengaturan_kkm_sinkron')) {
            $this->db->query("CREATE TABLE IF NOT EXISTS pengaturan_kkm_sinkron (
                id INT PRIMARY KEY,
                kkm DECIMAL(5,2) NOT NULL DEFAULT 70
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        }
        if (!$this->db->table_exists('sinkron_log')) {
            $this->db->query("CREATE TABLE IF NOT EXISTS sinkron_log (
                id INT AUTO_INCREMENT PRIMARY KEY,
                waktu DATETIME NOT NULL,
                kelas VARCHAR(50) NOT NULL,
                mapel VARCHAR(150) NOT NULL,
                masuk INT NOT NULL DEFAULT 0,
                ditolak INT NOT NULL DEFAULT 0,
                admin VARCHAR(100) NOT NULL DEFAULT ''
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        }
    }

    // -------------------------------------------------------------------
    // Halaman utama
    // -------------------------------------------------------------------
    public function index()
    {
        $user = $this->ion_auth->user()->row();
        $data = [
            'user'     => $user,
            'judul'    => 'Pelaksanaan Ujian',
            'subjudul' => 'Sinkron Nilai',
            'setting'  => $this->dashboard->getSetting(),
        ];
        $data['tp']         = $this->dashboard->getTahun();
        $data['tp_active']  = $this->dashboard->getTahunActive();
        $data['smt']        = $this->dashboard->getSemester();
        $data['smt_active'] = $this->dashboard->getSemesterActive();
        $data['profile']    = $this->dashboard->getProfileAdmin($user->id);
        $data['sumber']     = $this->db->order_by('id')->get('pengaturan_sinkron_nilai')->result_array();

        $this->load->view('_templates/dashboard/_header', $data);
        $this->load->view('sinkronnilai/index');
        $this->load->view('_templates/dashboard/_footer');
    }

    // -------------------------------------------------------------------
    // Daftar sumber (tabel ringkas: nama, alamat, token)
    // -------------------------------------------------------------------
    public function daftar()
    {
        $this->output_json(['ok' => true, 'sumber' => $this->db->order_by('id')->get('pengaturan_sinkron_nilai')->result_array()]);
    }

    /** Tambah (id kosong) atau ubah (id terisi) satu sumber. */
    public function simpan()
    {
        $id    = (int)$this->input->post('id');
        $nama  = trim($this->input->post('nama', true));
        $url   = rtrim(trim($this->input->post('url', true)), '/');
        $token = trim($this->input->post('token', false));

        if ($nama === '') {
            return $this->output_json(['ok' => false, 'pesan' => 'Nama sumber wajib diisi.']);
        }
        if (!preg_match('#^https?://[^\s/]+#i', $url)) {
            return $this->output_json(['ok' => false, 'pesan' => 'Alamat harus diawali http:// (contoh: http://192.168.3.226).']);
        }
        if ($token === '') {
            return $this->output_json(['ok' => false, 'pesan' => 'Token wajib diisi. Klik tombol Buat untuk membuat token acak.']);
        }

        $row = ['nama' => $nama, 'url' => $url, 'token' => $token];
        if ($id > 0 && $this->db->get_where('pengaturan_sinkron_nilai', ['id' => $id])->row()) {
            $this->db->where('id', $id)->update('pengaturan_sinkron_nilai', $row);
        } else {
            $this->db->insert('pengaturan_sinkron_nilai', $row);
            $id = $this->db->insert_id();
        }
        $this->output_json(['ok' => true, 'id' => (int)$id, 'pesan' => 'Sumber tersimpan.']);
    }

    public function hapus()
    {
        $id = (int)$this->input->post('id');
        if ($id > 0) {
            $this->db->where('id', $id)->delete('pengaturan_sinkron_nilai');
        }
        $this->output_json(['ok' => true]);
    }

    // -------------------------------------------------------------------
    // Tes koneksi: sekaligus mengambil daftar kelas & mapel dari sumber
    // -------------------------------------------------------------------
    public function tes()
    {
        // Lepas kunci session supaya request lain (muat rekap dll) tidak ikut menunggu
        session_write_close();
        try {
            $j = $this->sumber_get(['aksi' => 'opsi'], (int)$this->input->post('id'), 3, 8);
            $this->output_json([
                'ok'    => true,
                'kelas' => isset($j['kelas']) && is_array($j['kelas']) ? $j['kelas'] : [],
                'mapel' => isset($j['mapel']) && is_array($j['mapel']) ? $j['mapel'] : [],
            ]);
        } catch (Exception $e) {
            $this->output_json(['ok' => false, 'pesan' => $e->getMessage()]);
        }
    }

    // -------------------------------------------------------------------
    // Tarik: ambil dari sumber -> pratinjau (disimpan di session)
    // -------------------------------------------------------------------
    public function tarik()
    {
        $kelas = trim($this->input->post('kelas', true));
        $mapel = trim($this->input->post('mapel', true));
        $this->session->unset_userdata('pratinjau_nilai');

        if ($kelas === '' || $mapel === '') {
            return $this->output_json(['ok' => false, 'pesan' => 'Kelas dan mapel wajib diisi.']);
        }

        $id_sumber = (int)$this->input->post('id');
        try {
            $j = $this->sumber_get(['kelas' => $kelas, 'mapel' => $mapel], $id_sumber);
        } catch (Exception $e) {
            return $this->output_json(['ok' => false, 'pesan' => $e->getMessage()]);
        }

        $data = isset($j['data']) && is_array($j['data']) ? $j['data'] : [];
        if ($data) {
            list($data, $kelasCocok) = $this->saring_cocok($data, 'kelas', $kelas);
            list($data, $mapelCocok) = $this->saring_cocok($data, 'mapel', $mapel);
        }
        if (!$data) {
            return $this->output_json(['ok' => false, 'pesan' => 'Sumber tidak punya data untuk kelas/mapel tersebut. Cukup ketik sebagian nama (kelas: 6, mapel: ppkn) atau pilih dari daftar. Pastikan juga sudah dilakukan Rekap Nilai di Examly sumber.']);
        }
        if (count($kelasCocok) > 1) {
            return $this->output_json(['ok' => false, 'pesan' => 'Ada beberapa kelas yang cocok: ' . implode(' | ', $kelasCocok) . '. Ketik lebih lengkap atau pilih dari daftar.']);
        }
        if (count($mapelCocok) > 1) {
            return $this->output_json(['ok' => false, 'pesan' => 'Ada beberapa mapel yang cocok: ' . implode(' | ', $mapelCocok) . '. Ketik lebih lengkap atau pilih dari daftar.']);
        }
        $kelas = $kelasCocok[0];   // pakai nama kelas & mapel lengkap dari sumber
        $mapel = $mapelCocok[0];

        $lihat = [];
        foreach ($data as $d) {
            $d['nis']  = trim((string)(isset($d['nis']) ? $d['nis'] : ''));
            $d['nama'] = trim((string)(isset($d['nama']) ? $d['nama'] : ''));
            $skor = isset($d['skor']) ? $d['skor'] : null;
            $alasan = '';
            if ($d['nis'] === '')                                 $alasan = 'NIS kosong (siswa tidak ditemukan di data siswa sumber)';
            elseif (isset($lihat[$d['nis']]))                     $alasan = 'NIS dobel (hanya nilai terbaru yang dipakai)';
            elseif (!is_numeric($skor) || $skor < 0 || $skor > 100) $alasan = 'Skor tidak valid (harus 0-100)';
            $lihat[$d['nis'] !== '' ? $d['nis'] : uniqid()] = [
                'nis'    => $d['nis'],
                'nama'   => $d['nama'],
                'benar'  => (int)(isset($d['benar']) ? $d['benar'] : 0),
                'salah'  => (int)(isset($d['salah']) ? $d['salah'] : 0),
                'skor'   => is_numeric($skor) ? (float)$skor : 0,
                'alasan' => $alasan,
            ];
        }
        $rows = array_values($lihat);
        $ok   = 0;
        foreach ($rows as $r) { if ($r['alasan'] === '') { $ok++; } }

        $this->session->set_userdata('pratinjau_nilai', ['id' => $id_sumber, 'kelas' => $kelas, 'mapel' => $mapel, 'rows' => $rows]);
        $this->output_json(['ok' => true, 'kelas' => $kelas, 'mapel' => $mapel, 'rows' => $rows,
                            'total' => count($rows), 'siap' => $ok, 'lewat' => count($rows) - $ok]);
    }

    // -------------------------------------------------------------------
    // Simpan hasil pratinjau ke rekap_nilai
    // -------------------------------------------------------------------
    public function simpan_nilai()
    {
        $this->db->db_debug = false;
        $p = $this->session->userdata('pratinjau_nilai');
        if (!$p) {
            return $this->output_json(['ok' => false, 'pesan' => 'Tidak ada pratinjau. Tarik nilai dulu.']);
        }

        $now = date('Y-m-d H:i:s');
        $masuk = 0; $tolak = 0;
        $user = $this->ion_auth->user()->row();
        $admin = ($user && isset($user->username)) ? $user->username : 'admin';

        $this->db->trans_start();
        foreach ($p['rows'] as $d) {
            if ($d['alasan'] !== '') { $tolak++; continue; }
            $where = ['nis' => $d['nis'], 'kelas' => $p['kelas'], 'mapel' => $p['mapel']];
            $isi = ['nama' => $d['nama'], 'benar' => (int)$d['benar'], 'salah' => (int)$d['salah'],
                    'skor' => (float)$d['skor'], 'sumber' => 'api', 'diambil_pada' => $now];
            $ada = $this->db->get_where('rekap_nilai', $where)->row();
            if ($ada) {
                $this->db->where($where)->update('rekap_nilai', $isi);
            } else {
                $this->db->insert('rekap_nilai', array_merge($where, $isi));
            }
            $masuk++;
        }
        $this->db->insert('sinkron_log', ['waktu' => $now, 'kelas' => $p['kelas'], 'mapel' => $p['mapel'],
                                          'masuk' => $masuk, 'ditolak' => $tolak, 'admin' => $admin]);
        $this->db->trans_complete();

        if ($this->db->trans_status() === false) {
            $e = $this->db->error();
            return $this->output_json(['ok' => false, 'pesan' => 'Gagal menyimpan: ' . (isset($e['message']) ? $e['message'] : 'kesalahan database')]);
        }
        if (!empty($p['id'])) {
            $this->db->where('id', (int)$p['id'])->update('pengaturan_sinkron_nilai', ['terakhir_sinkron' => $now]);
        }
        $this->session->unset_userdata('pratinjau_nilai');
        $this->output_json(['ok' => true, 'masuk' => $masuk, 'lewat' => $tolak,
                            'pesan' => $masuk . ' nilai tersimpan ke Rekap Nilai' . ($tolak ? ', ' . $tolak . ' data dilewati.' : '.')]);
    }

    public function batal()
    {
        $this->session->unset_userdata('pratinjau_nilai');
        $this->output_json(['ok' => true]);
    }

    // -------------------------------------------------------------------
    // Rekap tersimpan (tabel rekap_nilai) + riwayat + unduh Excel (.xlsx)
    // -------------------------------------------------------------------
    public function rekap()
    {
        session_write_close();
        $kelas = trim($this->input->get('kelas', true));
        $mapel = trim($this->input->get('mapel', true));
        $this->output_json([
            'ok'     => true,
            'kelas'  => array_column($this->db->distinct()->select('kelas')->order_by('kelas')->get('rekap_nilai')->result_array(), 'kelas'),
            'mapel'  => array_column($this->db->distinct()->select('mapel')->order_by('mapel')->get('rekap_nilai')->result_array(), 'mapel'),
            'kkm'    => $this->ambil_kkm(),
            'rows'   => $this->ambil_rekap($kelas, $mapel),
            'log'    => $this->db->order_by('id', 'DESC')->limit(10)->get('sinkron_log')->result_array(),
        ]);
    }

    /** Simpan KKM (satu angka untuk semua mapel). */
    public function simpan_kkm()
    {
        $kkm = str_replace(',', '.', trim($this->input->post('kkm', true)));
        if ($kkm === '' || !is_numeric($kkm) || $kkm < 0 || $kkm > 100) {
            return $this->output_json(['ok' => false, 'pesan' => 'KKM harus berupa angka 0-100.']);
        }
        $kkm = round((float)$kkm, 2);
        $ada = $this->db->get_where('pengaturan_kkm_sinkron', ['id' => 1])->row();
        if ($ada) {
            $this->db->where('id', 1)->update('pengaturan_kkm_sinkron', ['kkm' => $kkm]);
        } else {
            $this->db->insert('pengaturan_kkm_sinkron', ['id' => 1, 'kkm' => $kkm]);
        }
        $this->output_json(['ok' => true, 'kkm' => $kkm, 'pesan' => 'KKM tersimpan.']);
    }

    /**
     * Hapus rekap nilai tersimpan.
     * - POST id            : hapus satu baris.
     * - POST kelas/mapel   : hapus semua baris yang cocok dengan filter (kosong = semua).
     */
    public function hapus_nilai()
    {
        $id = (int)$this->input->post('id');
        if ($id > 0) {
            $this->db->where('id', $id)->delete('rekap_nilai');
        } else {
            $kelas = trim($this->input->post('kelas', true));
            $mapel = trim($this->input->post('mapel', true));
            if ($kelas !== '') { $this->db->where('kelas', $kelas); }
            if ($mapel !== '') { $this->db->where('mapel', $mapel); }
            else if ($kelas === '') { $this->db->where('id >', 0); } // hapus semua
            $this->db->delete('rekap_nilai');
        }
        $this->output_json(['ok' => true, 'dihapus' => $this->db->affected_rows(), 'pesan' => 'Data nilai dihapus.']);
    }

    private function ambil_kkm()
    {
        $r = $this->db->get_where('pengaturan_kkm_sinkron', ['id' => 1])->row();
        return $r ? (float)$r->kkm : 70.0;
    }

    public function unduh()
    {
        $kelas = trim($this->input->get('kelas', true));
        $mapel = trim($this->input->get('mapel', true));
        $data  = $this->ambil_rekap($kelas, $mapel);

        // Format Excel sama dengan Rekap Nilai Examly (lihat application/helpers/rekap_xlsx.php)
        if (!defined('REKAP_KKM')) { define('REKAP_KKM', $this->ambil_kkm()); }
        require_once APPPATH . 'helpers/rekap_xlsx.php';

        $setting = $this->dashboard->getSetting();
        $sekolah = 'SD Negeri 14 Sungai Kunyit';
        if (is_object($setting)) {
            if (!empty($setting->nama_sekolah))   { $sekolah = $setting->nama_sekolah; }
            elseif (!empty($setting->sekolah))    { $sekolah = $setting->sekolah; }
        }

        $rows = [];
        foreach ($data as $r) {
            $rows[] = [
                'nama'  => function_exists('mb_strtoupper') ? mb_strtoupper($r['nama'], 'UTF-8') : strtoupper($r['nama']),
                'kelas' => $r['kelas'],
                'mapel' => $r['mapel'],
                'benar' => $r['benar'],
                'salah' => $r['salah'],
                'skor'  => $r['skor'],
                'diambil' => $r['diambil_pada'],
            ];
        }

        $nama = 'Nilai_' . preg_replace('/[^A-Za-z0-9_-]/', '', str_replace(' ', '_', ($kelas ?: 'Semua') . '_' . ($mapel ?: 'Semua'))) . '_' . date('Ymd') . '.xlsx';
        rekap_xlsx_kirim([
            'sekolah' => $sekolah,
            'kelas'   => $kelas !== '' ? $kelas : 'Semua',
            'mapel'   => $mapel !== '' ? $mapel : 'Semua',
        ], $rows, $nama);
    }

    private function ambil_rekap($kelas, $mapel)
    {
        if ($kelas !== '') { $this->db->where('kelas', $kelas); }
        if ($mapel !== '') { $this->db->where('mapel', $mapel); }
        return $this->db->order_by('kelas')->order_by('mapel')->order_by('nama')->get('rekap_nilai')->result_array();
    }

    // -------------------------------------------------------------------
    // Pembantu
    // -------------------------------------------------------------------
    /** Dari hasil pencarian longgar: kalau ada yang persis sama dengan ketikan, pakai itu saja. */
    private function saring_cocok(array $data, $kolom, $input)
    {
        $nilai = array_values(array_unique(array_column($data, $kolom)));
        foreach ($nilai as $n) {
            if (strtolower($n) === strtolower($input)) { $nilai = [$n]; break; }
        }
        $data = array_values(array_filter($data, function ($d) use ($nilai, $kolom) {
            return isset($d[$kolom]) && in_array($d[$kolom], $nilai, true);
        }));
        return [$data, $nilai];
    }

    /** Panggil api_nilai.php di komputer sumber. Mengembalikan array JSON atau melempar Exception. */
    private function sumber_get(array $params, $id = 0, $connect_timeout = 5, $timeout = 30)
    {
        if ($id > 0) {
            $cfg = $this->db->get_where('pengaturan_sinkron_nilai', ['id' => $id])->row();
        } else {
            $cfg = $this->db->order_by('id')->limit(1)->get('pengaturan_sinkron_nilai')->row();
        }
        if (!$cfg) {
            throw new Exception('Belum ada sumber. Klik Tambah, isi alamat dan token, lalu Simpan.');
        }
        $base = rtrim($cfg->url, '/');
        if (!preg_match('/\.php$/i', $base)) {
            $base .= '/api_nilai.php';
        }
        $url = $base . '?' . http_build_query($params);

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => (int)$connect_timeout,
            CURLOPT_TIMEOUT        => (int)$timeout,
            CURLOPT_HTTPHEADER     => ['X-API-Token: ' . $cfg->token, 'Accept: application/json'],
        ]);
        $res  = curl_exec($ch);
        $err  = curl_error($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($res === false) {
            throw new Exception('Tidak bisa terhubung ke sumber nilai (' . $err . '). Cek IP, Apache, dan firewall komputer sumber.');
        }
        $json = json_decode(preg_replace('/^\xEF\xBB\xBF/', '', trim($res)), true);
        if ($code === 401) {
            throw new Exception('Token ditolak sumber. Samakan token di kedua komputer.');
        }
        if (!is_array($json)) {
            $cuplikan = mb_substr(trim(preg_replace('/\s+/', ' ', strip_tags($res))), 0, 150, 'UTF-8');
            throw new Exception('Respons sumber bukan JSON (HTTP ' . $code . '). Pastikan api_nilai.php sudah ada di komputer sumber. Isi respons: "' . ($cuplikan !== '' ? $cuplikan : '(kosong)') . '"');
        }
        if ($code !== 200) {
            throw new Exception(isset($json['error']) ? $json['error'] : 'Respons sumber tidak valid (HTTP ' . $code . ').');
        }
        return $json;
    }
}