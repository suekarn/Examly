<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Sinkronisasi data Dapodik -> Examly (kelas/rombel, siswa, keanggotaan kelas).
 * Tabel yang dipakai: master_siswa, buku_induk, master_kelas, kelas_siswa, pengaturan_dapodik.
 */
class Dapodik extends CI_Controller
{
    // ===================================================================
    // PEMETAAN FIELD DAPODIK. Nama field berbeda antarversi Dapodik.
    // Klik "Tes Koneksi" di halaman Sinkron Dapodik untuk melihat nama
    // field yang sebenarnya, lalu sesuaikan nilai di sebelah kanan (=>).
    // ===================================================================
    private $f_siswa = [
        'id'            => 'peserta_didik_id',
        'nama'          => 'nama',
        'nis'           => 'nipd',
        'nisn'          => 'nisn',
        'jk'            => 'jenis_kelamin',
        'tempat_lahir'  => 'tempat_lahir',
        'tanggal_lahir' => 'tanggal_lahir',
        'agama'         => 'agama_id_str',
        'alamat'        => 'alamat_jalan',
        'rt'            => 'rt',
        'rw'            => 'rw',
        'kelurahan'     => 'desa_kelurahan',
        'kecamatan'     => 'kecamatan',
        'kode_pos'      => 'kode_pos',
        'hp'            => 'nomor_telepon_seluler',
        'nama_ayah'     => 'nama_ayah',
        'nama_ibu'      => 'nama_ibu',
        'tgl_masuk'     => 'tanggal_masuk_sekolah',
    ];
    private $f_rombel = [
        'id'       => 'rombongan_belajar_id',
        'nama'     => 'nama',
        'tingkat'  => 'tingkat_pendidikan_id',
        'jenis'    => 'jenis_rombel',      // 1 = kelas reguler
        'anggota'  => 'anggota_rombel',    // daftar anggota di dalam data rombel
        'semester' => 'semester_id',       // contoh: 20261 = 2026/2027 semester 1
    ];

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
        $this->load->model('Master_model', 'master');
    }

    private function output_json($data)
    {
        $this->output->set_content_type('application/json')->set_output(json_encode($data));
    }

    // -------------------------------------------------------------------
    // Halaman utama
    // -------------------------------------------------------------------
    public function index()
    {
        $user = $this->ion_auth->user()->row();
        $data = [
            'user'     => $user,
            'judul'    => 'Data Umum',
            'subjudul' => 'Sinkron Dapodik',
            'setting'  => $this->dashboard->getSetting(),
        ];
        $data['tp']         = $this->dashboard->getTahun();
        $data['tp_active']  = $this->dashboard->getTahunActive();
        $data['smt']        = $this->dashboard->getSemester();
        $data['smt_active'] = $this->dashboard->getSemesterActive();
        $data['profile']    = $this->dashboard->getProfileAdmin($user->id);
        $data['cfg']        = $this->db->get('pengaturan_dapodik')->row();

        $this->load->view('_templates/dashboard/_header', $data);
        $this->load->view('dapodik/index');
        $this->load->view('_templates/dashboard/_footer');
    }

    // -------------------------------------------------------------------
    // Simpan pengaturan koneksi
    // -------------------------------------------------------------------
    public function simpan()
    {
        $url   = rtrim(trim($this->input->post('url', true)), '/');
        $npsn  = trim($this->input->post('npsn', true));
        $token = trim($this->input->post('token', false));

        if (!preg_match('#^https?://#i', $url) || !preg_match('/^\d{8}$/', $npsn)) {
            return $this->output_json(['ok' => false, 'pesan' => 'URL harus diawali http:// dan NPSN harus 8 digit angka.']);
        }

        $cfg = $this->db->get('pengaturan_dapodik')->row();
        if ($token === '' && $cfg) {
            $token = $cfg->token; // kosong = pakai token lama
        }
        if ($token === '') {
            return $this->output_json(['ok' => false, 'pesan' => 'Token wajib diisi.']);
        }

        $row = ['url' => $url, 'npsn' => $npsn, 'token' => $token];
        if ($cfg) {
            $this->db->where('id', $cfg->id)->update('pengaturan_dapodik', $row);
        } else {
            $this->db->insert('pengaturan_dapodik', $row);
        }
        $this->output_json(['ok' => true, 'pesan' => 'Pengaturan tersimpan.']);
    }

    // -------------------------------------------------------------------
    // Tes koneksi: tampilkan jumlah data dan nama-nama field dari Dapodik
    // -------------------------------------------------------------------
    public function tes()
    {
        try {
            $r = $this->dapodik_get('getRombonganBelajar', 0, 1);
            $s = $this->dapodik_get('getPesertaDidik', 0, 1);
            $this->output_json([
                'ok'           => true,
                'jumlah_rombel' => isset($r['results']) ? $r['results'] : null,
                'jumlah_siswa'  => isset($s['results']) ? $s['results'] : null,
                'field_rombel'  => isset($r['rows'][0]) ? array_keys($r['rows'][0]) : [],
                'field_siswa'   => isset($s['rows'][0]) ? array_keys($s['rows'][0]) : [],
            ]);
        } catch (Exception $e) {
            $this->output_json(['ok' => false, 'pesan' => $e->getMessage()]);
        }
    }

    // -------------------------------------------------------------------
    // Sinkronisasi
    // -------------------------------------------------------------------
    public function sinkron()
    {
        @set_time_limit(300);
        $this->db->db_debug = false; // error DB ditangkap manual, tidak menghentikan proses

        $stat = ['siswa_baru' => 0, 'siswa_diperbarui' => 0, 'siswa_dilewati' => 0,
                 'kelas_baru' => 0, 'kelas_diperbarui' => 0, 'anggota_kelas' => 0];
        $catatan = [];

        try {
            $id_tp  = $this->master->getTahunActive()->id_tp;
            $id_smt = $this->master->getSemesterActive()->id_smt;

            $fr = $this->f_rombel;
            $fs = $this->f_siswa;

            $rombels = $this->fetch_all('getRombonganBelajar', $fr['id']);
            $siswas  = $this->fetch_all('getPesertaDidik', $fs['id']);

            // Pastikan periode Dapodik sama dengan TP/semester aktif di Examly
            if ($this->input->post('paksa') != '1') {
                $cek = $this->cek_periode($rombels, $fr);
                if ($cek !== true) {
                    return $this->output_json(['ok' => false, 'perlu_konfirmasi' => true, 'pesan' => $cek, 'ringkasan' => $stat]);
                }
            }

            // 1) Susun keanggotaan: rombel -> [peserta_didik_id], dan tingkat tiap siswa
            $anggota = [];
            $tingkat_siswa = [];
            foreach ($rombels as $rid => $r) {
                if (isset($r[$fr['jenis']]) && (int)$r[$fr['jenis']] !== 1) {
                    unset($rombels[$rid]); // lewati ekskul / mapel pilihan
                    continue;
                }
                $anggota[$rid] = [];
                $list = isset($r[$fr['anggota']]) && is_array($r[$fr['anggota']]) ? $r[$fr['anggota']] : [];
                foreach ($list as $a) {
                    if (!empty($a['peserta_didik_id'])) {
                        $anggota[$rid][] = $a['peserta_didik_id'];
                        $tingkat_siswa[$a['peserta_didik_id']] = isset($r[$fr['tingkat']]) ? $r[$fr['tingkat']] : '';
                    }
                }
            }
            // Cadangan: bila siswa membawa field rombongan_belajar_id sendiri
            foreach ($siswas as $did => $p) {
                if (!empty($p['rombongan_belajar_id']) && isset($anggota[$p['rombongan_belajar_id']])
                    && !in_array($did, $anggota[$p['rombongan_belajar_id']])) {
                    $anggota[$p['rombongan_belajar_id']][] = $did;
                }
            }

            // 2) Siswa (upsert)
            $peta_siswa = []; // peserta_didik_id Dapodik -> id_siswa Examly
            foreach ($siswas as $did => $p) {
                $nisn = isset($p[$fs['nisn']]) ? trim($p[$fs['nisn']]) : '';
                if ($nisn === '') {
                    $stat['siswa_dilewati']++;
                    $catatan[] = 'Dilewati (NISN kosong): ' . (isset($p[$fs['nama']]) ? $p[$fs['nama']] : $did);
                    continue;
                }
                $g = function ($k) use ($p, $fs) {
                    return isset($fs[$k], $p[$fs[$k]]) && $p[$fs[$k]] !== null ? $p[$fs[$k]] : '';
                };
                $bio = [
                    'nama'          => $g('nama'),
                    'nisn'          => $nisn,
                    'jenis_kelamin' => $g('jk'),
                    'tempat_lahir'  => $g('tempat_lahir'),
                    'tanggal_lahir' => $g('tanggal_lahir'),
                    'agama'         => $g('agama'),
                    'alamat'        => $g('alamat'),
                    'rt'            => $g('rt'),
                    'rw'            => $g('rw'),
                    'kelurahan'     => $g('kelurahan'),
                    'kecamatan'     => $g('kecamatan'),
                    'kode_pos'      => $g('kode_pos'),
                    'hp'            => $g('hp'),
                    'nama_ayah'     => $g('nama_ayah'),
                    'nama_ibu'      => $g('nama_ibu'),
                    'dapodik_id'    => $did,
                ];

                $row = $this->db->get_where('master_siswa', ['dapodik_id' => $did])->row();
                if (!$row) {
                    $row = $this->db->get_where('master_siswa', ['nisn' => $nisn])->row();
                }

                if ($row) {
                    // Siswa sudah ada: perbarui biodata saja. Username, password, dan NIS tidak disentuh.
                    // Field yang tidak dikirim Dapodik tidak ditimpa, supaya data lama di Examly tidak terhapus.
                    $peta_bio = ['jenis_kelamin' => 'jk', 'tempat_lahir' => 'tempat_lahir', 'tanggal_lahir' => 'tanggal_lahir',
                                 'agama' => 'agama', 'alamat' => 'alamat', 'rt' => 'rt', 'rw' => 'rw',
                                 'kelurahan' => 'kelurahan', 'kecamatan' => 'kecamatan', 'kode_pos' => 'kode_pos',
                                 'hp' => 'hp', 'nama_ayah' => 'nama_ayah', 'nama_ibu' => 'nama_ibu'];
                    foreach ($peta_bio as $kolom => $kunci) {
                        if (!isset($fs[$kunci]) || !array_key_exists($fs[$kunci], $p)) {
                            unset($bio[$kolom]);
                        }
                    }
                    $ok = $this->db->where('id_siswa', $row->id_siswa)->update('master_siswa', $bio);
                    if ($ok) { $stat['siswa_diperbarui']++; $peta_siswa[$did] = $row->id_siswa; }
                    else { $catatan[] = 'Gagal memperbarui ' . $bio['nama'] . ': ' . $this->db_error(); }
                } else {
                    $nis = $g('nis') !== '' ? $g('nis') : $nisn;
                    if ($this->db->where('nis', $nis)->count_all_results('master_siswa') > 0) {
                        $nis = $nisn; // NIS bentrok dengan siswa lain
                    }
                    $bio['nis']         = $nis;
                    $bio['username']    = $nisn;
                    $bio['password']    = $nisn; // password awal = NISN
                    $bio['foto']        = 'uploads/foto_siswa/' . $nis . 'jpg';
                    $bio['tahun_masuk'] = substr($g('tgl_masuk'), 0, 4);
                    $bio['kelas_awal']  = isset($tingkat_siswa[$did]) ? $tingkat_siswa[$did] : '';

                    $this->db->set('uid', 'UUID()', false);
                    if ($this->db->insert('master_siswa', $bio)) {
                        $id = $this->db->insert_id();
                        $baru = $this->master->getSiswaById($id);
                        $this->db->insert('buku_induk', ['id_siswa' => $id, 'uid' => $baru->uid, 'status' => 1]);
                        $stat['siswa_baru']++;
                        $peta_siswa[$did] = $id;
                    } else {
                        $catatan[] = 'Gagal menambah ' . $bio['nama'] . ': ' . $this->db_error();
                    }
                }
            }

            // 3) Kelas / rombel (upsert) + keanggotaan
            $jur = $this->db->select('jurusan_id')->limit(1)->get('master_kelas')->row();
            $jurusan_default = $jur ? $jur->jurusan_id : '';

            foreach ($rombels as $rid => $r) {
                $nama = trim(isset($r[$fr['nama']]) ? $r[$fr['nama']] : '');
                if ($nama === '') { continue; }
                $level = isset($r[$fr['tingkat']]) ? (int)$r[$fr['tingkat']] : 0;

                $kelas = $this->db->get_where('master_kelas', ['dapodik_id' => $rid, 'id_tp' => $id_tp, 'id_smt' => $id_smt])->row();
                if (!$kelas) {
                    $kelas = $this->db->get_where('master_kelas', ['nama_kelas' => $nama, 'id_tp' => $id_tp, 'id_smt' => $id_smt])->row();
                }

                if ($kelas) {
                    $id_kelas = $kelas->id_kelas;
                    $this->db->where('id_kelas', $id_kelas)->update('master_kelas', ['dapodik_id' => $rid]);
                    $stat['kelas_diperbarui']++;
                } else {
                    $ok = $this->db->insert('master_kelas', [
                        'nama_kelas'    => $nama,
                        'kode_kelas'    => $nama,
                        'jurusan_id'    => $jurusan_default,
                        'id_tp'         => $id_tp,
                        'id_smt'        => $id_smt,
                        'level_id'      => $level,
                        'guru_id'       => '',
                        'siswa_id'      => '',
                        'jumlah_siswa'  => serialize([]),
                        'dapodik_id'    => $rid,
                    ]);
                    if (!$ok) { $catatan[] = 'Gagal menambah kelas ' . $nama . ': ' . $this->db_error(); continue; }
                    $id_kelas = $this->db->insert_id();
                    $stat['kelas_baru']++;
                }

                // Keanggotaan (replace, sama seperti Datakelas::save)
                foreach ($anggota[$rid] as $did) {
                    if (!isset($peta_siswa[$did])) { continue; }
                    $sid = $peta_siswa[$did];
                    $this->db->replace('kelas_siswa', [
                        'id_kelas_siswa' => $id_tp . $id_smt . $sid,
                        'id_tp'          => $id_tp,
                        'id_smt'         => $id_smt,
                        'id_kelas'       => $id_kelas,
                        'id_siswa'       => $sid,
                    ]);
                    $stat['anggota_kelas']++;
                }

                // jumlah_siswa di master_kelas disimpan sebagai array serialize [['id'=>..],..]
                $isi = [];
                foreach ($this->db->select('id_siswa')->get_where('kelas_siswa', ['id_kelas' => $id_kelas])->result() as $ks) {
                    $isi[] = ['id' => $ks->id_siswa];
                }
                $this->db->where('id_kelas', $id_kelas)->update('master_kelas', ['jumlah_siswa' => serialize($isi)]);
            }

            $this->db->update('pengaturan_dapodik', ['terakhir_sinkron' => date('Y-m-d H:i:s')]);
            $this->output_json(['ok' => true, 'ringkasan' => $stat, 'catatan' => array_slice($catatan, 0, 50)]);
        } catch (Exception $e) {
            $this->output_json(['ok' => false, 'pesan' => $e->getMessage(), 'ringkasan' => $stat]);
        }
    }

    // -------------------------------------------------------------------
    // Pembantu
    // -------------------------------------------------------------------
    private function db_error()
    {
        $e = $this->db->error();
        return isset($e['message']) ? $e['message'] : 'kesalahan database';
    }

    /**
     * Bandingkan semester_id Dapodik (mis. 20261) dengan TP/semester aktif Examly.
     * Mengembalikan true bila cocok atau tidak bisa dipastikan; selain itu teks peringatan.
     */
    private function cek_periode($rombels, $fr)
    {
        $tp  = $this->master->getTahunActive();
        $smt = $this->master->getSemesterActive();

        $tahun = null;
        foreach ((array)$tp as $v) {
            if (is_string($v) && preg_match('#(\d{4})\s*[/\-]\s*(\d{4})#', $v, $m)) { $tahun = (int)$m[1]; break; }
        }
        $sem = null;
        foreach (['nama_smt', 'smt', 'semester', 'nama'] as $k) {
            if (isset($smt->$k)) {
                $t = strtolower(trim((string)$smt->$k));
                if (preg_match('/\b(2|ii|dua|genap)\b/', $t)) { $sem = 2; break; }
                if (preg_match('/\b(1|i|satu|ganjil)\b/', $t)) { $sem = 1; break; }
            }
        }
        if ($tahun === null || $sem === null) {
            return true; // periode Examly tidak terbaca, pengecekan dilewati
        }

        $ada = [];
        foreach ($rombels as $r) {
            if (!empty($r[$fr['semester']])) { $ada[(string)$r[$fr['semester']]] = true; }
        }
        $ada = array_keys($ada);
        $harap = $tahun . $sem;
        if (!$ada || (count($ada) === 1 && $ada[0] === $harap)) {
            return true;
        }

        $label = function ($id) {
            return strlen($id) === 5 ? substr($id, 0, 4) . '/' . (substr($id, 0, 4) + 1) . ' Semester ' . substr($id, 4) : $id;
        };
        return 'Periode berbeda. Dapodik: ' . implode(', ', array_map($label, $ada)) .
               '. Examly (aktif): ' . $label($harap) . '.';
    }

    private function dapodik_get($endpoint, $start = 0, $limit = 500)
    {
        $cfg = $this->db->get('pengaturan_dapodik')->row();
        if (!$cfg) {
            throw new Exception('Pengaturan Dapodik belum disimpan.');
        }
        $url = rtrim($cfg->url, '/') . '/WebService/' . $endpoint . '?' .
               http_build_query(['npsn' => $cfg->npsn, 'start' => $start, 'limit' => $limit]);

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT        => 120,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_ENCODING       => '',   // terima gzip/deflate
            CURLOPT_HTTPHEADER     => ['Authorization: Bearer ' . $cfg->token, 'Accept: application/json'],
        ]);
        $res  = curl_exec($ch);
        $err  = curl_error($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($res === false) {
            throw new Exception('Tidak bisa terhubung ke Dapodik: ' . $err);
        }
        if ($code == 401 || $code == 403) {
            throw new Exception('Token ditolak Dapodik (HTTP ' . $code . '). Periksa token.');
        }
        // Dapodik kadang menaruh baris header HTTP mentah di awal isi balasan;
        // ambil mulai dari tanda { atau [ pertama.
        $bersih = preg_replace('/^\xEF\xBB\xBF/', '', trim($res));
        $pos = strcspn($bersih, '{[');
        $json = $pos < strlen($bersih) ? json_decode(substr($bersih, $pos), true) : null;

        if (!is_array($json)) {
            $cuplikan = trim(preg_replace('/\s+/', ' ', strip_tags($bersih)));
            $cuplikan = mb_substr($cuplikan, 0, 200, 'UTF-8');
            throw new Exception('Respons Dapodik bukan JSON (HTTP ' . $code . '). URL yang dipanggil: ' . $url .
                ' | Isi respons: "' . ($cuplikan !== '' ? $cuplikan : '(kosong)') . '"');
        }
        if (array_key_exists('success', $json) && $json['success'] === false) {
            $kode = isset($json['http_code']) ? $json['http_code'] : $code;
            $pesan = isset($json['message']) ? $json['message'] : 'ditolak oleh Dapodik';
            throw new Exception('Dapodik menolak permintaan (' . $kode . '): ' . $pesan);
        }
        return $json;
    }

    /** Ambil semua halaman, hasilnya diindeks dengan field id (anti duplikat). */
    private function fetch_all($endpoint, $id_field)
    {
        $all = [];
        $start = 0;
        $limit = 500;
        do {
            $j = $this->dapodik_get($endpoint, $start, $limit);
            $rows = isset($j['rows']) && is_array($j['rows']) ? $j['rows'] : [];
            $before = count($all);
            foreach ($rows as $row) {
                if (isset($row[$id_field])) {
                    $all[$row[$id_field]] = $row;
                }
            }
            $start += $limit;
            $lanjut = count($rows) >= $limit && count($all) > $before;
        } while ($lanjut);
        return $all;
    }
}