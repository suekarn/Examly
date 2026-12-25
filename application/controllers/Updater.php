<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Updater extends CI_Controller {

    public function __construct() {
        parent::__construct();
        $this->load->library('session');
        $this->load->library('app_updater');
        if (!is_cli() && !$this->is_allowed()) {
            // Skrip banner dipasang di footer bersama; untuk non-admin cukup kosong (tanpa error di console)
            if ($this->router->fetch_method() === 'notice') {
                header('Content-Type: application/javascript; charset=utf-8');
                echo '/* updater: tidak ada akses */';
                exit;
            }
            show_404();
        }
    }

    // Siapa yang boleh membuka halaman updater
    private function is_allowed() {
        if ($this->config->item('updater_allow_localhost') !== FALSE
            && in_array($this->input->ip_address(), array('127.0.0.1', '::1'))) {
            return TRUE;
        }
        // Ion Auth (dipakai banyak aplikasi CI3)
        if (file_exists(APPPATH . 'libraries/Ion_auth.php')) {
            try {
                $this->load->library('ion_auth');
                if ($this->ion_auth->logged_in() && $this->ion_auth->is_admin()) return TRUE;
            } catch (Exception $e) { /* lanjut ke cek session */ }
        }
        // Cadangan: cek session
        $key = $this->config->item('updater_admin_session_key');
        if ($key) {
            $vals = (array) $this->config->item('updater_admin_session_values');
            if (in_array($this->session->userdata($key), $vals, TRUE)) return TRUE;
        }
        return FALSE;
    }

    private function json($data, $status = 200) {
        $data['csrf'] = $this->security->get_csrf_hash();
        $this->output->set_status_header($status)
            ->set_content_type('application/json')
            ->set_output(json_encode($data));
    }

    // Halaman dashboard updater
    public function index() {
        $this->load->view('updater/index', array(
            'current'   => $this->app_updater->current_version(),
            'csrf_name' => $this->security->get_csrf_token_name(),
            'csrf_hash' => $this->security->get_csrf_hash(),
        ));
    }

    // GET /updater/check?force=1
    public function check() {
        try {
            $info = $this->app_updater->check((bool) $this->input->get('force'));
            $info['backups'] = $this->app_updater->backups();
            $this->json(array('ok' => TRUE, 'info' => $info));
        } catch (Exception $e) {
            $this->json(array('ok' => FALSE, 'error' => $e->getMessage()));
        }
    }

    // GET /updater/status -> dipakai banner notifikasi (memakai cache, ringan, tidak pernah error ke pengguna)
    public function status() {
        // HEMAT CPU: endpoint ini hanya membaca, jadi lepas kunci sesi (tidak menahan halaman lain),
        // dan hasilnya (termasuk kegagalan saat internet mati) disimpan 10 menit supaya tidak
        // memanggil library updater / GitHub di setiap halaman.
        if (function_exists('session_status') && session_status() === PHP_SESSION_ACTIVE) { session_write_close(); }
        $cf = APPPATH . 'cache/updater_status.json';
        if (is_file($cf) && (time() - (int) @filemtime($cf)) < 600) {
            $tersimpan = json_decode((string) @file_get_contents($cf), TRUE);
            if (is_array($tersimpan)) { $this->json($tersimpan); return; }
        }
        try {
            $i = $this->app_updater->check(FALSE);
            $hasil = array(
                'ok'        => TRUE,
                'available' => (bool) $i['available'],
                'current'   => $i['current'],
                'latest'    => $i['latest'],
                'changelog' => $i['changelog'],
            );
        } catch (Exception $e) {
            $hasil = array('ok' => FALSE);
        }
        @file_put_contents($cf, json_encode($hasil), LOCK_EX);
        $this->json($hasil);
    }

    // GET /updater/progress -> status proses update yang sedang berjalan (dibaca tiap detik oleh halaman updater)
    public function progress() {
        session_write_close(); // jangan menahan sesi, supaya tidak saling tunggu dengan proses update
        $this->json(array('ok' => TRUE, 'progress' => $this->app_updater->progress_state()));
    }

    // GET /updater/notice -> banner "Pembaruan tersedia" DIMATIKAN.
    public function notice() {
        if (function_exists('session_status') && session_status() === PHP_SESSION_ACTIVE) { session_write_close(); }
        $this->output->set_content_type('application/javascript')->set_output('/* notif pembaruan dimatikan */');
    }

    // POST /updater/run
    public function run() {
        if ($this->input->method() !== 'post') {
            return $this->json(array('ok' => FALSE, 'error' => 'Gunakan POST'), 405);
        }
        session_write_close(); // lepas kunci sesi agar endpoint progress bisa dibaca selama update berjalan
        try {
            $this->json(array_merge(array('ok' => TRUE), $this->app_updater->run()));
            @unlink(APPPATH . 'cache/updater_status.json');
        } catch (Exception $e) {
            $this->json(array('ok' => FALSE, 'error' => $e->getMessage(), 'steps' => $this->app_updater->steps()));
        } catch (Throwable $e) {
            $this->app_updater->mark_failed($e->getMessage());
            $this->json(array('ok' => FALSE, 'error' => 'Kesalahan: ' . $e->getMessage(), 'steps' => $this->app_updater->steps()));
        }
    }

    // POST /updater/rollback  (file=files_x_to_y_....zip)
    public function rollback() {
        if ($this->input->method() !== 'post') {
            return $this->json(array('ok' => FALSE, 'error' => 'Gunakan POST'), 405);
        }
        try {
            $this->json(array_merge(array('ok' => TRUE), $this->app_updater->rollback((string) $this->input->post('file'))));
        } catch (Exception $e) {
            $this->json(array('ok' => FALSE, 'error' => $e->getMessage()));
        }
    }

    // Command line: php index.php updater cli_check
    public function cli_check() {
        if (!is_cli()) show_404();
        try {
            $i = $this->app_updater->check(TRUE);
            echo "Terpasang: {$i['current']} | Terbaru: {$i['latest']} | " . ($i['available'] ? 'ADA UPDATE' : 'sudah terbaru') . "\n";
        } catch (Exception $e) {
            echo 'Gagal: ' . $e->getMessage() . "\n";
        }
    }

    // Command line (Task Scheduler): php index.php updater cli_run
    public function cli_run() {
        if (!is_cli()) show_404();
        try {
            $i = $this->app_updater->check(TRUE);
            if (!$i['available']) { echo "Sudah versi terbaru ({$i['current']})\n"; return; }
            if (!$this->config->item('updater_auto_apply')) {
                echo "Update {$i['latest']} tersedia, tetapi updater_auto_apply nonaktif.\n"; return;
            }
            $hours = (array) $this->config->item('updater_auto_hours');
            if (!in_array((int) date('G'), $hours, TRUE)) { echo "Di luar jam update otomatis, ditunda.\n"; return; }
            $r = $this->app_updater->run();
            echo implode("\n", $r['steps']) . "\n";
        } catch (Exception $e) {
            echo 'Gagal: ' . $e->getMessage() . "\n";
        }
    }
}