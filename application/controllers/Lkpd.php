<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Menu "Buat LKPD" - pembuat Master Prompt JSON.
 * Letakkan di application/controllers/Lkpd.php
 * Polanya mengikuti controller Pengumuman (admin dan guru boleh membuka).
 */
class Lkpd extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();

        if (!$this->ion_auth->logged_in()) {
            redirect('auth');
        } elseif (!$this->ion_auth->is_admin() && !$this->ion_auth->in_group('guru')) {
            show_error('Hanya Administrator dan guru yang diberi hak untuk mengakses halaman ini, <a href="' . base_url('dashboard') . '">Kembali ke menu awal</a>', 403, 'Akses Terlarang');
        }

        $this->load->model('Master_model', 'master');
        $this->load->model('Dashboard_model', 'dashboard');
    }

    public function index()
    {
        $user = $this->ion_auth->user()->row();
        $data = [
            'user'     => $user,
            'judul'    => 'Buat LKPD',
            'subjudul' => 'Master Prompt JSON',
            'setting'  => $this->dashboard->getSetting(),
        ];

        $st = $data['setting'];
        $data['nama_sekolah'] = $st->sekolah ?? ($st->nama_sekolah ?? '');
        $data['daftar_mapel'] = $this->getDaftarMapel();

        if ($this->ion_auth->is_admin()) {
            $data['profile'] = $this->dashboard->getProfileAdmin($user->id);
            $data['nama_guru'] = $data['profile']->nama_lengkap ?? '';

            $this->load->view('_templates/dashboard/_header', $data);
            $this->load->view('lkpd/index', $data);
            $this->load->view('_templates/dashboard/_footer');
        } else {
            $tp  = $this->master->getTahunActive();
            $smt = $this->master->getSemesterActive();
            $data['guru'] = $this->dashboard->getDataGuruByUserId($user->id, $tp->id_tp, $smt->id_smt);
            $data['nama_guru'] = $data['guru']->nama_guru ?? '';

            $this->load->view('members/guru/templates/header', $data);
            $this->load->view('lkpd/index', $data);
            $this->load->view('members/guru/templates/footer');
        }
    }

    /** Daftar mata pelajaran dari menu Data Umum > Mata Pelajaran; jika kosong dipakai daftar umum. */
    private function getDaftarMapel()
    {
        $list = [];
        if ($this->db->table_exists('master_mapel')) {
            $fields = $this->db->list_fields('master_mapel');
            $col = in_array('nama_mapel', $fields) ? 'nama_mapel' : (in_array('mapel', $fields) ? 'mapel' : null);
            if ($col) {
                $rows = $this->db->select($col)->distinct()->order_by($col)->get('master_mapel')->result();
                foreach ($rows as $r) {
                    if (trim($r->$col) !== '') $list[] = trim($r->$col);
                }
            }
        }
        if (empty($list)) {
            $list = ['Pendidikan Agama', 'Pendidikan Pancasila', 'Bahasa Indonesia', 'Matematika',
                     'IPAS', 'Ilmu Pengetahuan Alam (IPA)', 'Ilmu Pengetahuan Sosial (IPS)',
                     'Bahasa Inggris', 'PJOK', 'Seni Budaya', 'Informatika', 'Muatan Lokal'];
        }
        return $list;
    }
}