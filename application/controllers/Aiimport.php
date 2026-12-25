<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Simpan di: application/controllers/Aiimport.php
 * Buka: http://localhost/ujian/aiimport
 *
 * Template_.docx (milik aplikasi Anda) taruh di: application/third_party/Template_.docx
 */
class Aiimport extends CI_Controller
{
    /** Ekstensi yang ditangani importer PDF/foto (Ai_converter_pdf). Selain ini (docx/txt) memakai Ai_converter. */
    const EKS_PDF = ['pdf', 'png', 'jpg', 'jpeg', 'webp'];

    /** Berkas cache aiimport_* yang lebih tua dari ini (dalam jam) dihapus otomatis. */
    const CACHE_JAM = 24;

    /** Mesin konversi yang sedang dipakai pada request ini (untuk log, gambar, dll). */
    private $mesin;
    private $prompt_ulang = '';   // teks lanjutan untuk membaca ulang opsi yang masih bertanda [CEK] (mode PDF/foto)

    public function __construct()
    {
        parent::__construct();
        // Hanya admin yang sudah login (GarudaCBT memakai ion_auth). Sesuaikan jika berbeda.
        $this->load->library('ion_auth');
        if (!$this->ion_auth->logged_in() || !$this->ion_auth->is_admin()) {
            show_error('Akses ditolak', 403);
        }
        // Gerbang lisensi: 1 kode lisensi = 1 komputer. Kalau tidak sah, tampilkan halaman terkunci
        // (bukan hanya menyembunyikan menu, supaya alamat /aiimport tidak bisa dibuka langsung).
        $this->load->helper('license');
        $akses = lg_gate_ai_soal();
        if (!empty($akses['block'])) {
            // Belum berlisensi di komputer ini: deteksi MAC otomatis, lalu minta kode lisensi (aktivasi).
            $pesan_gagal = '';
            $kode_isi    = '';
            $mac_isi     = '';
            if ($this->input->method() === 'post' && $this->input->post('lg_activate_code') !== null) {
                $kode_isi = (string)$this->input->post('lg_activate_code', TRUE);
                $mac_isi  = (string)$this->input->post('lg_activate_mac', TRUE);
                $hasil    = lg_activate($kode_isi, $mac_isi);
                if (!empty($hasil['ok'])) {
                    redirect(site_url('aiimport'));   // aktivasi berhasil -> buka AI Soal
                    return;
                }
                $pesan_gagal = $hasil['message'];
            }
            $ident = lg_ident();
            $err   = is_array($akses['error']) ? $akses['error'] : [];
            $this->load->view('aiimport/aktivasi', [
                'lisensi_terkunci' => true,   // index.php menampilkan form aktivasi, bukan halaman AI Soal
                'title'      => $err['title']   ?? 'Registrasi Lisensi',
                'message'    => $err['message'] ?? 'Isi kode lisensi dan MAC address untuk mendaftarkan komputer ini.',
                'contact'    => $err['contact'] ?? '081234567890',
                'mac'        => lg_local_mac(),                 // hasil deteksi otomatis ('' bila gagal)
                'mac_input'  => $mac_isi !== '' ? $mac_isi : (lg_manual_mac()),
                'csrf_name'  => $this->security->get_csrf_token_name(),
                'csrf_hash'  => $this->security->get_csrf_hash(),
                'action'     => site_url('aiimport'),
                'error'      => $pesan_gagal,
                'code_value' => $kode_isi,
            ]);
            echo $this->output->get_output();
            exit;
        }
        $this->load->vars(['lisensi_sampai' => $akses['expired_date'] ?? '']);   // untuk countdown masa aktif
        $this->pastikan_tabel();   // buat tabel ai_template & ai_provider otomatis bila belum ada
        $this->load->library('ai_converter');
        $this->load->library('ai_converter_pdf');
        $this->load->library('docx_template');
        $this->mesin = $this->ai_converter;
    }

    /** Buat tabel ai_template & ai_provider jika belum ada (mis. database baru / hasil restore tanpa tabel ini). */
    private function pastikan_tabel()
    {
        $this->db->query("CREATE TABLE IF NOT EXISTS `ai_template` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `nama` VARCHAR(150) NOT NULL DEFAULT '',
            `prompt` LONGTEXT NULL,
            `opsi_maks` INT(11) NOT NULL DEFAULT 5,
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $this->db->query("CREATE TABLE IF NOT EXISTS `ai_provider` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `nama` VARCHAR(100) NOT NULL DEFAULT '',
            `driver` VARCHAR(50) NOT NULL DEFAULT '',
            `base_url` VARCHAR(255) NULL,
            `api_key` TEXT NULL,
            `model` VARCHAR(100) NULL,
            `prioritas` INT(11) NOT NULL DEFAULT 1,
            `aktif` TINYINT(1) NOT NULL DEFAULT 1,
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        // Isi template bawaan bila masih kosong, supaya pilihan template tidak kosong.
        if ($this->db->count_all('ai_template') === 0) {
            $this->db->insert('ai_template', [
                'nama'      => 'Template Standar',
                'prompt'    => 'Ubah soal berikut menjadi format Template_.docx. Pertahankan nomor, teks soal, opsi jawaban, dan kunci jawaban apa adanya.',
                'opsi_maks' => 5,
            ]);
        }
    }

    /** Pilih mesin menurut ekstensi berkas: PDF/foto -> Ai_converter_pdf, lainnya -> Ai_converter. */
    private function pilih_mesin($ext)
    {
        return in_array(strtolower((string)$ext), self::EKS_PDF, true) ? $this->ai_converter_pdf : $this->ai_converter;
    }

    /**
     * Mode PDF/foto = token kosong (langkah 1 untuk PDF/foto memang tidak membuat token).
     * Pada mode ini gambar tidak diekstrak server, jadi setiap soal yang butuh gambar harus punya slot unggah.
     */
    private function mode_pdf()
    {
        return (string)$this->input->post('token') === '';
    }

    public function index()
    {
        $this->bersihkan_cache();
        $data['templates'] = $this->db->get('ai_template')->result();
        $data['providers'] = $this->db->order_by('prioritas')->get('ai_provider')->result();
        $data['csrf_name'] = $this->security->get_csrf_token_name();
        $data['csrf_hash'] = $this->security->get_csrf_hash();
        $this->load->view('aiimport/index', $data);
    }

    /** Halaman AI Soal V2: sama dengan index, ditambah mode cepat (tanpa AI) dari _cepat.php */
    public function v2()
    {
        $this->bersihkan_cache();
        $data['templates'] = $this->db->get('ai_template')->result();
        $data['providers'] = $this->db->order_by('prioritas')->get('ai_provider')->result();
        $data['csrf_name'] = $this->security->get_csrf_token_name();
        $data['csrf_hash'] = $this->security->get_csrf_hash();
        $data['mode_v2']   = true;
        $this->load->view('aiimport/index', $data);
    }

    /* ================= MODE OTOMATIS (pakai API key) ================= */

    public function proses()
    {
        set_time_limit(0);
        header('Content-Type: application/json');
        try {
            $tpl = $this->ambil_template();
            $text = trim((string)$this->input->post('teks')); $binary = null;
            if (!empty($_FILES['berkas']['tmp_name'])) {
                $ext = pathinfo($_FILES['berkas']['name'], PATHINFO_EXTENSION);
                $this->mesin = $this->pilih_mesin($ext);
                $r = $this->mesin->baca_file($_FILES['berkas']['tmp_name'], $ext);
                if (isset($r['binary'])) $binary = $r['binary']; else $text = trim($r['text'] . "\n" . $text);
            }
            if ($text === '' && !$binary) throw new Exception('Teks soal / berkas kosong.');

            $soal = $this->mesin->proses($text, $binary, $tpl, (bool)$this->input->post('tebak_kunci'));
            if (!$soal) throw new Exception('Tidak ada soal yang berhasil dikonversi. Lihat log.');
            $this->selesai($soal, $this->mesin->images, $this->mesin->equations);
        } catch (Throwable $e) {
            $this->gagal($e);
        }
    }

    /* ================= MODE MANUAL (Gemini web / chatbot lain, tanpa API key) ================= */

    /** Kumpulkan berkas unggahan (mendukung berkas[] banyak berkas maupun berkas tunggal) */
    private function kumpulkan_berkas()
    {
        $out = [];
        if (empty($_FILES['berkas']['tmp_name'])) return $out;
        $tmp = (array)$_FILES['berkas']['tmp_name'];
        $nama = (array)$_FILES['berkas']['name'];
        $err = (array)$_FILES['berkas']['error'];
        foreach ($tmp as $i => $t) {
            if (!$t || (int)$err[$i] !== UPLOAD_ERR_OK) continue;
            $out[] = ['tmp' => $t, 'name' => $nama[$i]];
        }
        return $out;
    }

    /** Langkah 1: ekstrak teks dari docx + susun paket "prompt + soal" untuk ditempel ke Gemini (boleh banyak berkas) */
    public function ekstrak()
    {
        header('Content-Type: application/json');
        $this->bersihkan_cache();
        try {
            $tpl = $this->ambil_template();
            $files = $this->kumpulkan_berkas();
            if (!$files) throw new Exception('Pilih berkas Word (.docx) atau .txt.');
            if (count($files) > 10) throw new Exception('Maksimal 10 berkas sekali proses.');
            $banyak = count($files) > 1;

            $teks = ''; $mode_lampiran = null; $nama_lampiran = [];
            $gambar = []; $persamaan = []; $dilewati = 0;
            foreach ($files as $n => $f) {
                $ext = pathinfo($f['name'], PATHINFO_EXTENSION);
                $r = $this->ai_converter->baca_file($f['tmp'], $ext);
                $lampiran = isset($r['binary']);
                if ($mode_lampiran !== null && $mode_lampiran !== $lampiran) {
                    throw new Exception('Satu kali proses tidak bisa mencampur Word/teks dengan PDF/foto. Proses secara terpisah.');
                }
                $mode_lampiran = $lampiran;
                if ($lampiran) { $nama_lampiran[] = $f['name']; continue; }

                if (trim($r['text']) === '') throw new Exception('Berkas "' . $f['name'] . '" kosong atau tidak terbaca. Jika berupa hasil scan, simpan sebagai PDF atau foto lalu unggah lagi.');
                // Gambar/persamaan milik berkas ini (txt tidak punya; jangan ikut yang tersisa dari berkas sebelumnya)
                $im = strtolower($ext) === 'docx' ? $this->ai_converter->images : [];
                $eq = strtolower($ext) === 'docx' ? $this->ai_converter->equations : [];
                $isi = $r['text'];
                if ($banyak) {
                    // Nomor penanda tiap berkas dimulai dari 1; geser agar tidak bertabrakan dengan berkas sebelumnya
                    $offI = count($gambar); $offE = count($persamaan);
                    if ($offI || $offE) {
                        $isi = preg_replace_callback('/\[\[IMG:(\d+)\]\]/', function ($m) use ($offI) { return '[[IMG:' . ((int)$m[1] + $offI) . ']]'; }, $isi);
                        $isi = preg_replace_callback('/\[\[EQ:(\d+)\|/', function ($m) use ($offE) { return '[[EQ:' . ((int)$m[1] + $offE) . '|'; }, $isi);
                    }
                    $teks .= ($teks === '' ? '' : "\n\n") . '=== BERKAS ' . ($n + 1) . ': ' . $f['name'] . " ===\n";
                }
                $teks .= $isi;
                $gambar = array_merge($gambar, $im);
                $persamaan = array_merge($persamaan, $eq);
                if (strtolower($ext) === 'docx') $dilewati += $this->ai_converter->gambar_dilewati;
            }

            if ($mode_lampiran) {
                // PDF / gambar: tidak diekstrak di server. Pengguna melampirkan berkasnya sendiri di Gemini, kita hanya beri prompt.
                $prompt = $this->ai_converter_pdf->prompt_manual_pdf((bool)$this->input->post('tebak_kunci'), $tpl->prompt)
                        . "\n\nSUMBER SOAL: " . ($banyak
                            ? count($nama_lampiran) . " berkas PDF/gambar yang saya lampirkan (" . implode(', ', $nama_lampiran) . "). Baca SEMUA halaman dari SEMUA berkas sesuai urutan, lalu gabungkan menjadi satu daftar soal bernomor berurutan."
                            : "berkas PDF/gambar yang saya lampirkan. Baca SEMUA halaman dari awal sampai akhir.");
                echo json_encode(['ok' => true, 'lampiran' => true, 'token' => '', 'gambar' => 0,
                                  'paket' => $prompt, 'csrf' => $this->security->get_csrf_hash()]);
                return;
            }

            $token = bin2hex(random_bytes(8));
            if ($gambar || $persamaan) {
                file_put_contents(APPPATH . 'cache/aiimport_img_' . $token . '.dat',
                    serialize(['images' => $gambar, 'equations' => $persamaan]));
            }
            $prompt = $this->ai_converter->prompt_manual((bool)$this->input->post('tebak_kunci'), $tpl->prompt,
                      $gambar ? 'penanda' : 'teks');
            if ($banyak) $prompt .= "\n\nCATATAN: sumber soal terdiri dari " . count($files) . " berkas yang dipisah penanda \"=== BERKAS n: nama ===\". Gabungkan semuanya menjadi satu daftar soal bernomor berurutan.";
            echo json_encode([
                'ok' => true, 'token' => $token, 'gambar' => count($gambar), 'persamaan' => count($persamaan),
                'gambar_dilewati' => $dilewati,
                'paket' => $prompt . "\n\nSUMBER SOAL:\n" . $teks,
                'csrf' => $this->security->get_csrf_hash(),
            ]);
        } catch (Throwable $e) {
            $this->gagal($e);
        }
    }

    /** Daftar tempat [GAMBAR: ...] pada JSON hasil Gemini (untuk form unggah gambar di halaman) */
    public function cek_gambar()
    {
        header('Content-Type: application/json');
        $mesin = $this->mode_pdf() ? $this->ai_converter_pdf : $this->ai_converter;
        $list = $mesin->parse_json($this->input->post('json'));
        // Mode PDF/foto: soal yang merujuk gambar tetapi tanpa penanda otomatis diberi slot, jadi kotak unggah selalu muncul.
        if ($list && $this->mode_pdf()) $list = $this->ai_converter_pdf->tandai_gambar_hilang($list);
        $tempat = $list ? $mesin->tempat_gambar($list) : [];
        echo json_encode(['ok' => true, 'tempat' => $tempat, 'csrf' => $this->security->get_csrf_hash()]);
    }

    /** Langkah 3: JSON hasil Gemini ditempel -> isi Template_.docx (gambar dari langkah 1 / unggahan ikut) */
    public function dari_json()
    {
        header('Content-Type: application/json');
        try {
            $pdf = $this->mode_pdf();
            $this->mesin = $pdf ? $this->ai_converter_pdf : $this->ai_converter;
            $list = $this->mesin->parse_json($this->input->post('json'));
            if (!$list) throw new Exception('JSON tidak terbaca' . ($this->mesin->json_error ? ' (' . $this->mesin->json_error . ')' : '') . '. Pastikan seluruh jawaban Gemini (mulai { sampai }) ikut ditempel. Jika masih gagal, minta Gemini: "ulangi jawabanmu sebagai JSON valid saja, tanpa penanda sitasi".');

            $images = []; $equations = [];
            $token = (string)$this->input->post('token');
            if (preg_match('/^[a-f0-9]{16}$/', $token) && is_file(APPPATH . 'cache/aiimport_img_' . $token . '.dat')) {
                $data = @unserialize(file_get_contents(APPPATH . 'cache/aiimport_img_' . $token . '.dat'), ['allowed_classes' => false]);
                if (is_array($data)) { $images = $data['images'] ?? []; $equations = $data['equations'] ?? []; }
            }

            // hasil baca ulang opsi dari Gemini (opsional, bisa lebih dari satu putaran); id = nomor urut soal pada JSON ini
            if ($pdf) {
                foreach ((array)$this->input->post('koreksi') as $kor) {
                    if (trim((string)$kor) === '') continue;
                    $kl = $this->ai_converter_pdf->parse_json($kor);
                    if (!is_array($kl)) throw new Exception('Jawaban baca ulang tidak terbaca. Tempel seluruh jawaban Gemini (mulai { sampai }) di kotak baca ulang.');
                    $list = $this->ai_converter_pdf->terapkan_koreksi($list, $kl);
                }
                $this->prompt_ulang = $this->ai_converter_pdf->prompt_ulang($list);
            }

            // gambar yang diunggah pengguna untuk penanda [GAMBAR: ...] (soal dari PDF/foto)
            $unggah = [];
            if (!empty($_FILES['gbr']['tmp_name']) && is_array($_FILES['gbr']['tmp_name'])) {
                foreach ($_FILES['gbr']['tmp_name'] as $k => $tmp) {
                    if (!$tmp || (int)$_FILES['gbr']['error'][$k] !== UPLOAD_ERR_OK || !is_uploaded_file($tmp)) continue;
                    $unggah[(int)$k] = ['tmp' => $tmp];
                }
            }
            // Urutan slot harus sama persis dengan cek_gambar(): tandai dulu, baru pasang gambar unggahan.
            if ($pdf) $list = $this->ai_converter_pdf->tandai_gambar_hilang($list);
            if ($unggah) {
                $this->mesin->images = $images;
                $list = $this->mesin->pasang_gambar($list, $unggah);
                $images = $this->mesin->images;
            }

            $soal = $this->mesin->bersihkan($list);
            if (!$soal) throw new Exception('Tidak ada soal valid di JSON tersebut.');
            $this->selesai($soal, $images, $equations);
        } catch (Throwable $e) {
            $this->gagal($e);
        }
    }

    /* ================= util ================= */

    /**
     * Hapus otomatis berkas sementara di application/cache yang sudah lebih tua dari CACHE_JAM jam:
     * aiimport_*.docx, aiimport_*.docx.nama, dan aiimport_img_*.dat.
     * Berkas lain di folder cache (index.html, .htaccess, cache CI lain) tidak disentuh.
     */
    private function bersihkan_cache()
    {
        $batas = time() - (self::CACHE_JAM * 3600);
        $daftar = glob(APPPATH . 'cache/aiimport_*');
        if (!$daftar) return;
        foreach ($daftar as $f) {
            if (is_file($f) && @filemtime($f) < $batas) @unlink($f);
        }
    }

    private function ambil_template()
    {
        $tpl = $this->db->get_where('ai_template', ['id' => (int)$this->input->post('id_template')])->row();
        if (!$tpl) throw new Exception('Pilih template.');
        return $tpl;
    }

    private function selesai(array $soal, array $images, array $equations = [])
    {
        $nama = bin2hex(random_bytes(8)) . '.docx';
        $this->docx_template->generate(APPPATH . 'third_party/Template_.docx', $soal, APPPATH . 'cache/aiimport_' . $nama, $images, $equations);
        $this->rapikan_content_types(APPPATH . 'cache/aiimport_' . $nama); // cegah pesan Word "unreadable content"
        // nama unduhan mengikuti nama berkas soal yang diunggah (disimpan di berkas pendamping untuk unduhan biasa)
        $dasar = trim((string)preg_replace('/[\\\\\/:*?"<>|\x00-\x1f]/', '_', (string)$this->input->post('nama_unduh')));
        $dasar = preg_replace('/\.docx$/i', '', $dasar);
        if ($dasar !== '') @file_put_contents(APPPATH . 'cache/aiimport_' . $nama . '.nama', mb_substr($dasar, 0, 120));

        $hit = [1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0]; $tanpa_kunci = 0; $kunci_ai = 0;
        foreach ($soal as $s) {
            $hit[$s['tipe']]++;
            if (!empty($s['kunci_ai'])) $kunci_ai++;
            if (($s['tipe'] <= 2 && !$s['kunci']) || ($s['tipe'] == 3 && !$s['pasangan']) || ($s['tipe'] == 4 && $s['jawaban'] === '')) $tanpa_kunci++;
        }
        echo json_encode([
            'ok' => true, 'jumlah' => count($soal), 'per_jenis' => $hit, 'tanpa_kunci' => $tanpa_kunci,
            'kunci_ai' => $kunci_ai, 'gambar_kosong' => substr_count(json_encode($soal), '[GAMBAR:'), 'gambar_dilewati' => $this->mesin->gambar_dilewati, 'gambar' => count($images), 'persamaan' => count($equations), 'diharapkan' => $this->mesin->expected_total,
            'unduh' => site_url('aiimport/unduh/' . $nama),
            'kisi_paket' => $this->susun_prompt_kisi($soal), 'kisi_token' => substr($nama, 0, 16),
            'prompt_ulang' => $this->prompt_ulang,
            'log' => $this->mesin->log, 'csrf' => $this->security->get_csrf_hash(),
        ]);
    }

    /**
     * Merapikan [Content_Types].xml pada docx hasil generate:
     * - menghapus entri <Default Extension="..."> ganda (penyebab Word: "found unreadable content"),
     * - mendaftarkan tipe gambar (jpg, gif, dll.) yang dipakai di word/media tetapi belum terdaftar.
     */
    private function rapikan_content_types($path)
    {
        if (!class_exists('ZipArchive')) return;
        $zip = new ZipArchive();
        if ($zip->open($path) !== true) return;
        $xml = $zip->getFromName('[Content_Types].xml');
        if ($xml === false) { $zip->close(); return; }
        $tipe = ['png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'gif' => 'image/gif',
                 'bmp' => 'image/bmp', 'webp' => 'image/webp', 'emf' => 'image/x-emf', 'wmf' => 'image/x-wmf'];
        $ada = [];
        $xml = preg_replace_callback('/<Default\s+[^>]*?Extension="([^"]+)"[^>]*\/>/i', function ($m) use (&$ada) {
            $e = strtolower($m[1]);
            if (isset($ada[$e])) return '';
            $ada[$e] = true;
            return $m[0];
        }, $xml);
        $tambah = '';
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $nama = (string)$zip->getNameIndex($i);
            if (strpos($nama, 'word/media/') !== 0) continue;
            $e = strtolower(pathinfo($nama, PATHINFO_EXTENSION));
            if (isset($tipe[$e]) && empty($ada[$e])) {
                $ada[$e] = true;
                $tambah .= '<Default Extension="' . $e . '" ContentType="' . $tipe[$e] . '"/>';
            }
        }
        if ($tambah !== '') $xml = preg_replace('/(<Types[^>]*>)/', '$1' . $tambah, $xml, 1);
        $zip->addFromString('[Content_Types].xml', $xml);
        $zip->close();
    }

    private function gagal($e)
    {
        echo json_encode(['ok' => false, 'pesan' => $e->getMessage() . (($e instanceof Exception) ? '' : ' [' . basename($e->getFile()) . ':' . $e->getLine() . ']'), 'log' => $this->mesin->log,
                          'csrf' => $this->security->get_csrf_hash()]);
    }

    public function unduh($nama = '')
    {
        if (!preg_match('/^[a-f0-9]{16}\.docx$/', $nama)) show_404();
        $path = APPPATH . 'cache/aiimport_' . $nama;
        if (!is_file($path)) {
            show_error('Berkas hasil tidak ditemukan. Kemungkinan sudah kedaluwarsa (dihapus otomatis setelah ' . self::CACHE_JAM . ' jam) atau belum berhasil dibuat. Silakan proses ulang soalnya.', 404, 'Berkas Tidak Ditemukan');
        }
        $this->load->helper('download');
        $asal = is_file($path . '.nama') ? trim((string)@file_get_contents($path . '.nama')) : '';
        // Berkas TIDAK dihapus di sini, supaya unduhan ulang / refresh / download manager tidak menghasilkan 404.
        // Pembersihan dilakukan otomatis oleh bersihkan_cache() untuk berkas yang lebih tua dari CACHE_JAM jam.
        $isi = file_get_contents($path);
        if ($isi === false) show_error('Berkas tidak bisa dibaca.', 500);
        force_download(($asal !== '' ? $asal : 'Soal_Siap_Import_' . date('Ymd_His')) . '.docx', $isi);
    }

    /* ================= KISI-KISI OTOMATIS ================= */

    /** Susun paket "prompt + soal" untuk membuat kisi-kisi; dikirim ke halaman bersama hasil konversi soal. */
    private function susun_prompt_kisi(array $soal)
    {
        $daftar = [];
        foreach (array_values($soal) as $i => $s) {
            if (is_array($s)) unset($s['kunci_ai']);
            $daftar[] = ['nomor' => $i + 1, 'soal' => $s];
        }
        $json = json_encode($daftar, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($json === false) $json = '[]';
        $prompt = <<<'TXT'
Kamu adalah guru berpengalaman. Berdasarkan daftar soal ujian di bagian "DAFTAR SOAL" di bawah, buatlah kisi-kisi ujian.
Balas HANYA dengan JSON valid (mulai { sampai }), tanpa teks lain, tanpa markdown, tanpa penanda sitasi.

Format:
{
  "mapel": "nama mata pelajaran (tebak dari isi soal)",
  "kisi_kisi": [
    {
      "materi": "nama materi/topik",
      "indikator": "indikator soal untuk guru, diawali \"Peserta didik dapat ...\"",
      "indikator_siswa": "indikator yang sama, ditulis ulang dengan bahasa anak SD, diawali \"Kamu bisa ...\"",
      "level_kognitif": "C1 sampai C6 (atau L1, L2, L3)",
      "bentuk_soal": "Pilihan Ganda / Uraian / Menjodohkan / dll",
      "nomor_soal": [1, 2, 3]
    }
  ],
  "panduan_siswa": [
    {
      "topik": "nama topik",
      "yang_perlu_dipelajari": "1-2 kalimat bahasa sederhana untuk siswa tentang apa yang perlu dipelajari",
      "tips": "satu tips belajar singkat dan menyemangati"
    }
  ]
}

Aturan:
- Kelompokkan soal yang materinya sama menjadi satu baris kisi-kisi.
- Setiap nomor soal harus muncul tepat satu kali di seluruh "nomor_soal".
- "indikator_siswa" WAJIB memakai bahasa anak sekolah dasar: kalimat pendek (maksimal 15 kata), kata sehari-hari, tanpa istilah sulit. Kalau ada istilah penting, jelaskan dengan kata sederhana. Contoh: "Peserta didik dapat menentukan hasil penjumlahan pecahan berpenyebut berbeda" menjadi "Kamu bisa menjumlahkan pecahan yang bawahnya tidak sama".
- "panduan_siswa" juga memakai bahasa anak SD: ramah, singkat, seperti guru yang berbicara kepada murid. Satu topik = satu kartu.
- JANGAN membocorkan jawaban soal, baik di kisi-kisi maupun di panduan siswa.
- Abaikan penanda seperti [GAMBAR: ...] atau [[IMG:n]]; cukup pahami isi soalnya.

DAFTAR SOAL (JSON):

TXT;
        return $prompt . $json;
    }

    private function e($s)
    {
        return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
    }

    /** Ambil objek JSON dari jawaban Gemini (toleran terhadap pagar ```json dan teks pembuka). */
    private function parse_json_kisi($raw)
    {
        $raw = trim((string)$raw);
        $raw = preg_replace('/^```(?:json)?\s*|\s*```$/i', '', $raw);
        $a = strpos($raw, '{'); $b = strrpos($raw, '}');
        if ($a === false || $b === false || $b < $a) return null;
        $d = json_decode(substr($raw, $a, $b - $a + 1), true);
        return is_array($d) ? $d : null;
    }

    /** [1,2,3,5,7,8] -> "1-3, 5, 7-8" */
    private function ringkas_nomor(array $n)
    {
        if (!$n) return '-';
        $out = []; $awal = $n[0]; $prev = $n[0];
        for ($i = 1; $i <= count($n); $i++) {
            if ($i < count($n) && $n[$i] === $prev + 1) { $prev = $n[$i]; continue; }
            $out[] = $awal === $prev ? (string)$awal : $awal . '-' . $prev;
            if ($i < count($n)) { $awal = $prev = $n[$i]; }
        }
        return implode(', ', $out);
    }

    private function html_kisi_guru($judul, array $baris, $jumlah)
    {
        $th = 'border:1px solid #555;padding:6px;background:#dfe6f5;text-align:center;';
        $td = 'border:1px solid #555;padding:6px;vertical-align:top;';
        $h = '<h2 style="text-align:center;margin:0 0 4px;">' . $this->e($judul) . '</h2>'
           . '<p style="text-align:center;margin:0 0 12px;">Jumlah soal: ' . (int)$jumlah . '</p>'
           . '<table style="border-collapse:collapse;width:100%;font-size:11pt;" border="1" cellspacing="0" cellpadding="4"><thead><tr>'
           . '<th style="' . $th . 'width:4%">No</th><th style="' . $th . 'width:14%">Materi</th><th style="' . $th . 'width:27%">Indikator Soal</th>'
           . '<th style="' . $th . 'width:25%">Artinya (bahasa anak)</th>'
           . '<th style="' . $th . 'width:8%">Level Kognitif</th><th style="' . $th . 'width:12%">Bentuk Soal</th><th style="' . $th . 'width:10%">No. Soal</th>'
           . '</tr></thead><tbody>';
        foreach ($baris as $i => $r) {
            $h .= '<tr><td style="' . $td . 'text-align:center;">' . ($i + 1) . '</td>'
                . '<td style="' . $td . '">' . $this->e($r['materi']) . '</td>'
                . '<td style="' . $td . '">' . $this->e($r['indikator']) . '</td>'
                . '<td style="' . $td . '">' . $this->e($r['indikator_siswa'] !== '' ? $r['indikator_siswa'] : $r['indikator']) . '</td>'
                . '<td style="' . $td . 'text-align:center;">' . $this->e($r['level']) . '</td>'
                . '<td style="' . $td . '">' . $this->e($r['bentuk']) . '</td>'
                . '<td style="' . $td . 'text-align:center;">' . $this->e($this->ringkas_nomor($r['nomor'])) . '</td></tr>';
        }
        return $h . '</tbody></table>';
    }

    private function html_kisi_siswa($judul, array $panduan, array $baris = [])
    {
        $h = '<h2 style="text-align:center;margin:0 0 4px;">Panduan Belajar</h2>'
           . '<p style="text-align:center;margin:0 0 14px;">' . $this->e($judul) . '</p>'
           . '<p>Halo! Supaya ujianmu lancar, pelajari hal-hal berikut ya:</p>';
        if ($baris) {
            $h .= '<div style="border:1px solid #9bb3e0;border-radius:8px;padding:10px 12px;margin:0 0 12px;background:#fffbe9;">'
                . '<p style="margin:0 0 6px;font-weight:bold;font-size:12pt;">Kamu harus bisa:</p>';
            foreach ($baris as $r) {
                $kata = $r['indikator_siswa'] !== '' ? $r['indikator_siswa'] : $r['indikator'];
                $h .= '<p style="margin:0 0 4px;">&#9744; <b>' . $this->e($r['materi']) . '</b>: ' . $this->e($kata)
                    . ' <span style="color:#666;">(soal no. ' . $this->e($this->ringkas_nomor($r['nomor'])) . ')</span></p>';
            }
            $h .= '</div>';
        }
        foreach ($panduan as $i => $p) {
            $h .= '<div style="border:1px solid #9bb3e0;border-radius:8px;padding:10px 12px;margin:0 0 10px;background:#f3f6fd;">'
                . '<p style="margin:0 0 4px;font-weight:bold;font-size:12pt;">' . ($i + 1) . '. ' . $this->e($p['topik']) . '</p>'
                . '<p style="margin:0 0 4px;">' . $this->e($p['belajar']) . '</p>'
                . ($p['tips'] !== '' ? '<p style="margin:0;color:#1a6b3c;"><i>Tips: ' . $this->e($p['tips']) . '</i></p>' : '')
                . '</div>';
        }
        return $h . '<p style="text-align:center;">Semangat belajar, kamu pasti bisa!</p>';
    }

    /** Bungkus HTML menjadi berkas .doc (Word membuka HTML berekstensi .doc tanpa pustaka tambahan). */
    private function bungkus_doc($judul, $body, $landscape)
    {
        $page = $landscape ? 'size:841.9pt 595.3pt;mso-page-orientation:landscape;margin:40pt;' : 'size:595.3pt 841.9pt;margin:50pt;';
        return '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:w="urn:schemas-microsoft-com:office:word" xmlns="http://www.w3.org/TR/REC-html40">'
             . '<head><meta charset="utf-8"><title>' . $this->e($judul) . '</title>'
             . '<style>@page Section1{' . $page . '} div.Section1{page:Section1;} body{font-family:Calibri,Arial,sans-serif;font-size:11pt;}</style></head>'
             . '<body><div class="Section1">' . $body . '</div></body></html>';
    }

    /** Langkah 4: JSON kisi-kisi hasil Gemini ditempel -> validasi, pratinjau, dan berkas unduhan (guru & siswa). */
    public function kisi_simpan()
    {
        header('Content-Type: application/json');
        try {
            $d = $this->parse_json_kisi($this->input->post('json'));
            if (!$d) throw new Exception('JSON kisi-kisi tidak terbaca. Tempel seluruh jawaban Gemini (mulai { sampai }). Jika masih gagal, minta Gemini: "ulangi jawabanmu sebagai JSON valid saja, tanpa penanda sitasi".');

            $jumlah = max(0, (int)$this->input->post('jumlah'));
            $semua = []; $baris = [];
            foreach ((array)($d['kisi_kisi'] ?? []) as $r) {
                if (!is_array($r)) continue;
                $nomor = [];
                foreach ((array)($r['nomor_soal'] ?? []) as $n) if (is_numeric($n)) $nomor[] = (int)$n;
                $semua = array_merge($semua, $nomor);
                $nomor = array_values(array_unique($nomor)); sort($nomor);
                $materi = trim((string)($r['materi'] ?? ''));
                if ($materi === '' && !$nomor) continue;
                $baris[] = [
                    'materi' => $materi, 'indikator' => trim((string)($r['indikator'] ?? '')),
                    'indikator_siswa' => trim((string)($r['indikator_siswa'] ?? '')),
                    'level' => trim((string)($r['level_kognitif'] ?? '')), 'bentuk' => trim((string)($r['bentuk_soal'] ?? '')),
                    'nomor' => $nomor,
                ];
            }
            if (!$baris) throw new Exception('Kisi-kisi kosong. Pastikan Gemini mengisi bagian "kisi_kisi".');

            $panduan = [];
            foreach ((array)($d['panduan_siswa'] ?? []) as $p) {
                if (!is_array($p) || trim((string)($p['topik'] ?? '')) === '') continue;
                $panduan[] = ['topik' => trim((string)$p['topik']), 'belajar' => trim((string)($p['yang_perlu_dipelajari'] ?? '')), 'tips' => trim((string)($p['tips'] ?? ''))];
            }

            // Pemeriksaan: setiap nomor soal harus muncul tepat satu kali
            $peringatan = [];
            if ($jumlah > 0) {
                $hitung = array_count_values($semua);
                $hilang = []; $ganda = [];
                for ($i = 1; $i <= $jumlah; $i++) { if (empty($hitung[$i])) $hilang[] = $i; elseif ($hitung[$i] > 1) $ganda[] = $i; }
                if ($hilang) $peringatan[] = 'Nomor soal belum masuk kisi-kisi: ' . implode(', ', $hilang) . '.';
                if ($ganda) $peringatan[] = 'Nomor soal muncul lebih dari sekali: ' . implode(', ', $ganda) . '.';
                $luar = array_values(array_filter(array_unique($semua), function ($n) use ($jumlah) { return $n < 1 || $n > $jumlah; }));
                if ($luar) $peringatan[] = 'Nomor di luar jumlah soal: ' . implode(', ', $luar) . '.';
            }
            if (!$jumlah) $jumlah = count(array_unique($semua));

            $judul = trim((string)$this->input->post('judul'));
            if ($judul === '') $judul = 'Kisi-kisi ' . trim((string)($d['mapel'] ?? 'Ujian'));
            $judul = mb_substr($judul, 0, 150);

            $token = (string)$this->input->post('token');
            if (!preg_match('/^[a-f0-9]{16}$/', $token)) $token = bin2hex(random_bytes(8));

            $guru  = $this->html_kisi_guru($judul, $baris, $jumlah);
            $siswa = $this->html_kisi_siswa($judul, $panduan, $baris);
            file_put_contents(APPPATH . 'cache/aiimport_kisi_' . $token . '_guru.doc', $this->bungkus_doc($judul, $guru, true));
            file_put_contents(APPPATH . 'cache/aiimport_kisi_' . $token . '_siswa.doc', $this->bungkus_doc($judul, $siswa, false));

            echo json_encode([
                'ok' => true, 'html_guru' => $guru, 'html_siswa' => $siswa, 'peringatan' => $peringatan,
                'unduh_guru' => site_url('aiimport/kisi_unduh/' . $token . '_guru.doc'),
                'unduh_siswa' => site_url('aiimport/kisi_unduh/' . $token . '_siswa.doc'),
                'csrf' => $this->security->get_csrf_hash(),
            ]);
        } catch (Throwable $e) {
            echo json_encode(['ok' => false, 'pesan' => $e->getMessage(), 'csrf' => $this->security->get_csrf_hash()]);
        }
    }

    public function kisi_unduh($nama = '')
    {
        if (!preg_match('/^([a-f0-9]{16})_(guru|siswa)\.doc$/', $nama, $m)) show_404();
        $path = APPPATH . 'cache/aiimport_kisi_' . $nama;
        if (!is_file($path)) show_error('Berkas kisi-kisi tidak ditemukan (dihapus otomatis setelah ' . self::CACHE_JAM . ' jam). Silakan buat ulang.', 404, 'Berkas Tidak Ditemukan');
        $this->load->helper('download');
        force_download(($m[2] === 'guru' ? 'Kisi-kisi_Guru_' : 'Panduan_Belajar_Siswa_') . date('Ymd_His') . '.doc', file_get_contents($path));
    }

    /* ================= pengaturan provider & template ================= */

    public function simpan_provider()
    {
        $this->db->insert('ai_provider', [
            'nama' => $this->input->post('nama'), 'driver' => $this->input->post('driver'),
            'base_url' => $this->input->post('base_url'), 'api_key' => $this->input->post('api_key'),
            'model' => $this->input->post('model'), 'prioritas' => (int)$this->input->post('prioritas'), 'aktif' => 1,
        ]);
        redirect('aiimport');
    }

    public function hapus_provider($id)
    {
        $this->db->delete('ai_provider', ['id' => (int)$id]);
        redirect('aiimport');
    }

    public function simpan_template()
    {
        $this->db->insert('ai_template', [
            'nama' => $this->input->post('nama'), 'prompt' => $this->input->post('prompt'),
            'opsi_maks' => (int)$this->input->post('opsi_maks') ?: 5,
        ]);
        redirect('aiimport');
    }
}