<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Sinkronpjok extends CI_Controller
{
    const TOKEN = '51a1226d9b3edca35069ad2c659c5b1823015dcc268e84d3';
    const URL_API = 'https://pjok.tail88b1a.ts.net/api_pas.php';
    const BATAS_REMEDIAL = 100; // ubah mis. 75 jika nilai remedial dibatasi KKM

    public function __construct()
    {
        parent::__construct();
        if (!$this->ion_auth->logged_in()) redirect('auth');
        if (!$this->ion_auth->is_admin()) show_error('Hanya untuk Administrator', 403, 'Akses Terlarang');
        $this->load->model('Dashboard_model', 'dashboard');
    }

    private function api($kirim = null)
    {
        $ch = curl_init(self::URL_API);
        $opsi = [CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'X-API-KEY: ' . self::TOKEN],
            CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 30];
        if ($kirim !== null) $opsi += [CURLOPT_POST => true, CURLOPT_POSTFIELDS => json_encode($kirim)];
        curl_setopt_array($ch, $opsi);
        $hasil = curl_exec($ch);
        if ($hasil === false) return ['error' => 'Gagal terhubung: ' . curl_error($ch)];
        return json_decode($hasil, true) ?: ['error' => 'HTTP ' . curl_getinfo($ch, CURLINFO_HTTP_CODE) . ' (jawaban server tidak dikenali)'];
    }

    public function index()
    {
        $user = $this->ion_auth->user()->row();
        $jawab = $this->api();
        $terms = isset($jawab['terms']) ? $jawab['terms'] : [];
        $aktif = [];
        foreach ($terms as $t) if ((int) $t['active'] === 1) $aktif = $t;

        $kelas = (int) ($this->input->get('kelas') ?: 6);
        $th = (string) ($this->input->get('tahun') ?: (isset($aktif['school_year']) ? $aktif['school_year'] : ''));
        $smt = (int) ($this->input->get('smt') ?: (isset($aktif['semester']) ? $aktif['semester'] : 1));
        $term = 0;
        foreach ($terms as $t) if ($t['school_year'] === $th && (int) $t['semester'] === $smt) $term = (int) $t['id'];

        $jadwal = [];
        $rows = $this->db->query("SELECT j.*, b.bank_kode FROM cbt_jadwal j JOIN cbt_bank_soal b ON b.id_bank=j.id_bank
            WHERE b.bank_level=? AND b.bank_kode LIKE 'PJOK%' ORDER BY j.id_jadwal DESC", [$kelas])->result_array();
        foreach ($rows as $j) {
            $tgl = isset($j['tgl_mulai']) ? substr($j['tgl_mulai'], 0, 10) : '';
            $jadwal[(int) $j['id_jadwal']] = $j['bank_kode'] . ' - ' . $tgl . ' (ID ' . $j['id_jadwal'] . ')';
        }
        $pas = (int) $this->input->get('pas');
        $rem = (int) $this->input->get('rem');
        if (!isset($jadwal[$pas])) $pas = 0;
        if (!isset($jadwal[$rem])) $rem = 0;

        $nilai = [];
        if ($pas) {
            $rows = $this->db->query('SELECT s.nama, n.id_jadwal,
                ROUND(n.pg_nilai+n.essai_nilai+n.kompleks_nilai+n.jodohkan_nilai+n.isian_nilai,2) AS nilai
                FROM cbt_nilai n JOIN master_siswa s ON s.id_siswa=n.id_siswa WHERE n.id_jadwal IN (?,?)', [$pas, $rem])->result_array();
            $n = [];
            foreach ($rows as $r) $n[$r['nama']][(int) $r['id_jadwal']] = (float) $r['nilai'];
            ksort($n);
            foreach ($n as $nama => $v) {
                if (!isset($v[$pas])) continue;
                $skor = $v[$pas];
                if ($rem && isset($v[$rem])) $skor = max($skor, min($v[$rem], self::BATAS_REMEDIAL));
                $nilai[] = ['kelas' => $kelas, 'nama' => $nama, 'nilai' => $skor];
            }
        }

        $hasil = null;
        if ($this->input->method() === 'post' && $term && $nilai) $hasil = $this->api(['term' => $term, 'nilai' => $nilai]);

        $data = ['user' => $user, 'judul' => 'Sinkron Nilai PJOK', 'subjudul' => 'Kirim Nilai',
            'setting' => $this->dashboard->getSetting(), 'profile' => $this->dashboard->getProfileAdmin($user->id),
            'tp' => $this->dashboard->getTahun(), 'tp_active' => $this->dashboard->getTahunActive(),
            'smt' => $this->dashboard->getSemester(), 'smt_active' => $this->dashboard->getSemesterActive()];
        $halaman = ['error' => isset($jawab['error']) ? $jawab['error'] : '', 'hasil' => $hasil, 'nilai' => $nilai,
            'term' => $term, 'pilihan' => [
                'kelas' => ['Kelas', array_combine(range(1, 6), range(1, 6)), $kelas],
                'tahun' => ['Tahun ajaran', $terms ? array_column($terms, 'school_year', 'school_year') : ['' => '-- belum tersedia --'], $th],
                'smt' => ['Semester', [1 => 'Semester 1', 2 => 'Semester 2'], $smt],
                'pas' => ['Ujian PAS/PAT', [0 => '-- pilih --'] + $jadwal, $pas],
                'rem' => ['Remedial', [0 => '-- tanpa remedial --'] + $jadwal, $rem]]];

        $this->load->view('_templates/dashboard/_header', $data);
        $this->load->view('sinkronpjok', $halaman);
        $this->load->view('_templates/dashboard/_footer');
    }
}
