<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Simpan di: application/controllers/Konversi_cepat.php
 * Endpoint (semua POST/GET lewat AJAX dari halaman AI Soal):
 *   POST konversi_cepat/proses          field file: "berkas" (.docx)  -> JSON ringkasan + soal + token
 *   POST konversi_cepat/buat            token, kunci, jawaban          -> buat ulang .docx dengan kunci suntingan
 *   GET  konversi_cepat/unduh/<token>   -> hasil .docx siap impor
 *   GET  konversi_cepat/daftar/<token>  -> daftar "perlu dicek" (.txt)
 *   GET  konversi_cepat/lihat/<token>/<n> -> gambar ke-n untuk pratinjau
 *   POST konversi_cepat/gambar          token, idx, tempat (q|o0|o1..), gbr  -> pasang gambar manual di soal/opsi
 *   POST konversi_cepat/gambar_hapus    token, idx, tempat, n               -> buang penanda gambar [[IMG:n]]
 * Memakai: Ai_converter (baca docx -> teks + gambar + rumus), Cepat_converter, Docx_template.
 * Template: application/third_party/Template_.docx
 */
class Konversi_cepat extends CI_Controller
{
    private $dir;

    public function __construct()
    {
        parent::__construct();
        // pagar yang sama dengan controller Converter
        $this->load->helper('license');
        $lg = lg_evaluate_access();
        if ($lg['block']) { echo $this->load->view('errors/html/error_license', $lg['error'], TRUE); exit(); }
        if (!$this->ion_auth->logged_in()) redirect('auth/login', 'refresh');

        $this->dir = APPPATH . 'cache/konversi_cepat/';
        if (!is_dir($this->dir)) @mkdir($this->dir, 0775, true);
        $this->bersih_lama();
    }

    private function json($d, $code = 200)
    {
        return $this->output->set_status_header($code)->set_content_type('application/json')
            ->set_output(json_encode($d, JSON_UNESCAPED_UNICODE | (defined('JSON_INVALID_UTF8_SUBSTITUTE') ? JSON_INVALID_UTF8_SUBSTITUTE : 0)));
    }

    public function proses()
    {
        if ($this->input->method() !== 'post') return $this->json(['status' => 'error', 'message' => 'Metode tidak valid.'], 405);
        if (empty($_FILES['berkas']['tmp_name']) || $_FILES['berkas']['error'] !== UPLOAD_ERR_OK)
            return $this->json(['status' => 'error', 'message' => 'Berkas belum dipilih atau gagal diunggah.'], 400);
        $nama = $_FILES['berkas']['name'];
        if (strtolower(pathinfo($nama, PATHINFO_EXTENSION)) !== 'docx')
            return $this->json(['status' => 'error', 'message' => 'Berkas harus berformat .docx.'], 400);
        if ($_FILES['berkas']['size'] > 20 * 1024 * 1024)
            return $this->json(['status' => 'error', 'message' => 'Ukuran berkas maksimal 20 MB.'], 400);

        $tpl = APPPATH . 'third_party/Template_.docx';
        if (!is_file($tpl)) return $this->json(['status' => 'error', 'message' => 'Template_.docx tidak ditemukan di application/third_party/.'], 500);

        $t0 = microtime(true);
        try {
            $this->load->library('Ai_converter');
            $this->load->library('Cepat_converter');
            $this->load->library('Docx_template');

            $this->ai_converter->tandai_kunci = true;   // opsi bercetak tebal / bergaris bawah / di-highlight / merah dibaca sebagai kunci
            $b = $this->ai_converter->baca_file($_FILES['berkas']['tmp_name'], 'docx');
            if (trim((string)($b['text'] ?? '')) === '') throw new Exception('Isi berkas kosong atau tidak bisa dibaca.');

            $h = $this->cepat_converter->konversi($b['text']);
            $soal = $this->ai_converter->bersihkan($h['soal']);
            $soal = $this->cepat_converter->hapus_gambar_ganda($soal, $this->ai_converter->images);
            if (!$soal) throw new Exception('Tidak ada soal yang terbaca. Periksa format nomor soal, opsi, dan kunci.');

            $token = bin2hex(random_bytes(16));
            $this->docx_template->generate($tpl, $soal, $this->dir . $token . '.docx', $this->ai_converter->images, $this->ai_converter->equations);
            $this->simpan_gambar($token, $this->ai_converter->images);
            file_put_contents($this->dir . $token . '.dat', serialize([
                'soal' => $soal, 'images' => $this->ai_converter->images, 'equations' => $this->ai_converter->equations,
            ]));
            file_put_contents($this->dir . $token . '.txt', $this->cepat_converter->daftar_txt($h['masalah']));
            file_put_contents($this->dir . $token . '.nama', pathinfo($nama, PATHINFO_FILENAME));
        } catch (Exception $e) {
            return $this->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }

        return $this->json([
            'status'   => 'success',
            'versi'    => Cepat_converter::VERSI,
            'mentah'   => $this->cepat_converter->tampak($b['text']),   // teks apa adanya dari Word, spasi dibuat kelihatan
            'token'    => $token,
            'berkas'   => $nama,
            'detik'    => round(microtime(true) - $t0, 1),
            'total'    => count($soal),
            'per_tipe' => $h['ringkas']['per_tipe'],      // [1=>PG, 2=>PG kompleks, 3=>menjodohkan, 4=>isian, 5=>uraian]
            'gambar'   => count($this->ai_converter->images),
            'rumus'    => count($this->ai_converter->equations),
            'masalah'  => $h['masalah'],                  // [{no, teks, pesan:[...]}]
            'soal'     => $soal,                          // untuk preview + penetapan kunci manual
        ]);
    }

    /**
     * POST konversi_cepat/buat  (token, kunci={"0":["B"],...}, jawaban={"3":"teks"})
     * Menerapkan kunci/jawaban hasil suntingan guru ke data soal lalu membuat ulang .docx.
     */
    public function buat()
    {
        $token = (string)$this->input->post('token');
        $dat = $this->dir . $token . '.dat';
        if (!preg_match('/^[a-f0-9]{32}$/', $token) || !is_file($dat)) return $this->json(['status' => 'error', 'message' => 'Sesi konversi sudah kedaluwarsa. Unggah ulang berkas.'], 404);
        $tpl = APPPATH . 'third_party/Template_.docx';
        $d = @unserialize(file_get_contents($dat), ['allowed_classes' => false]);
        if (!is_array($d) || empty($d['soal'])) return $this->json(['status' => 'error', 'message' => 'Data sesi rusak.'], 500);

        $tipeBaru = json_decode((string)$this->input->post('tipe', FALSE), true);   $tipeBaru = is_array($tipeBaru) ? $tipeBaru : [];
        $opsiBaru = json_decode((string)$this->input->post('opsi', FALSE), true);   $opsiBaru = is_array($opsiBaru) ? $opsiBaru : [];
        $kunci   = json_decode((string)$this->input->post('kunci', FALSE), true);   $kunci   = is_array($kunci) ? $kunci : [];
        $jawaban = json_decode((string)$this->input->post('jawaban', FALSE), true); $jawaban = is_array($jawaban) ? $jawaban : [];
        foreach ($d['soal'] as $i => &$q) {
            $t = (int)$q['tipe'];
            // jenis soal tanpa opsi boleh diganti guru: isian singkat (4) <-> uraian (5)
            if (($t === 4 || $t === 5) && isset($tipeBaru[$i]) && in_array((int)$tipeBaru[$i], [4, 5], true)) { $t = (int)$tipeBaru[$i]; $q['tipe'] = $t; }
            // opsi yang diketik guru (mis. opsi aslinya berupa gambar): soal menjadi pilihan ganda dengan opsi itu
            if (isset($opsiBaru[$i]) && is_array($opsiBaru[$i])) {
                $ob = [];
                foreach ($opsiBaru[$i] as $o) { $o = trim(preg_replace('/\s+/u', ' ', (string)$o)); if ($o !== '') $ob[] = mb_substr($o, 0, 1000); }
                if (count($ob) >= 2) {
                    $q['opsi'] = array_slice($ob, 0, 10);
                    if ($t !== 1 && $t !== 2) { $t = 1; $q['tipe'] = 1; unset($q['jawaban']); }
                    $q['kunci'] = []; $q['kunci_ai'] = false;
                }
            }
            if (($t === 1 || $t === 2) && isset($kunci[$i]) && is_array($kunci[$i])) {
                $n = count($q['opsi']); $ok = [];
                foreach ($kunci[$i] as $h) {
                    $h = strtoupper(substr(trim((string)$h), 0, 1));
                    if ($h !== '' && ord($h) >= 65 && ord($h) < 65 + $n && !in_array($h, $ok, true)) $ok[] = $h;
                }
                $q['kunci'] = ($t === 1) ? array_slice($ok, 0, 1) : $ok;
                $q['kunci_ai'] = false;
            } elseif (($t === 4 || $t === 5) && isset($jawaban[$i])) {
                $q['jawaban'] = mb_substr(trim((string)$jawaban[$i]), 0, 1000);
            }
        }
        unset($q);
        try {
            $this->load->library('Docx_template');
            $this->docx_template->generate($tpl, $d['soal'], $this->dir . $token . '.docx', $d['images'], $d['equations']);
        } catch (Exception $e) {
            return $this->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
        return $this->json(['status' => 'success', 'token' => $token]);
    }

    /** Simpan gambar hasil baca (mulai urutan $dari) sebagai berkas terpisah agar bisa ditampilkan di pratinjau */
    private function simpan_gambar($token, array $images, $dari = 0)
    {
        for ($n = (int)$dari; $n < count($images); $n++) {
            $ext = preg_replace('/[^a-z]/', '', strtolower((string)$images[$n]['ext']));
            if ($ext !== '') file_put_contents($this->dir . $token . '_g' . ($n + 1) . '.' . $ext, $images[$n]['data']);
        }
    }

    /** GET konversi_cepat/lihat/<token>/<n>: kirim gambar ke-n (pratinjau) */
    public function lihat($token = '', $n = 0)
    {
        $n = (int)$n;
        if (!preg_match('/^[a-f0-9]{32}$/', (string)$token) || $n < 1) show_404();
        $f = (array)glob($this->dir . $token . '_g' . $n . '.*');
        if (!$f || !is_file($f[0])) show_404();
        $mime = ['png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'gif' => 'image/gif'];
        $ext = strtolower(pathinfo($f[0], PATHINFO_EXTENSION));
        if (!isset($mime[$ext])) show_404();
        header('Content-Type: ' . $mime[$ext]);
        header('Content-Length: ' . filesize($f[0]));
        header('Cache-Control: private, max-age=3600');
        header('X-Content-Type-Options: nosniff');
        readfile($f[0]);
        exit;
    }

    /** Muat data sesi (.dat) dari token. Mengembalikan [path, data] atau null. */
    private function muat($token)
    {
        $dat = $this->dir . $token . '.dat';
        if (!preg_match('/^[a-f0-9]{32}$/', (string)$token) || !is_file($dat)) return null;
        $d = @unserialize(file_get_contents($dat), ['allowed_classes' => false]);
        return (is_array($d) && !empty($d['soal'])) ? [$dat, $d] : null;
    }

    /**
     * POST konversi_cepat/gambar  (token, idx, tempat = "q" untuk teks soal atau "o0","o1",.. untuk opsi, gbr = berkas gambar)
     * Memasang gambar buatan guru: penanda [GAMBAR: ...] ditaruh di tempat yang dipilih, lalu dipasang lewat
     * Ai_converter->pasang_gambar() (jalur yang sama dengan unggah gambar di alur Gemini).
     */
    public function gambar()
    {
        if ($this->input->method() !== 'post') return $this->json(['status' => 'error', 'message' => 'Metode tidak valid.'], 405);
        $m = $this->muat((string)$this->input->post('token'));
        if (!$m) return $this->json(['status' => 'error', 'message' => 'Sesi konversi sudah kedaluwarsa. Unggah ulang berkas.'], 404);
        list($dat, $d) = $m;
        $token_sesi = (string)$this->input->post('token');

        $i = (int)$this->input->post('idx');
        $tempat = (string)$this->input->post('tempat');
        if (!isset($d['soal'][$i])) return $this->json(['status' => 'error', 'message' => 'Nomor soal tidak ditemukan.'], 400);

        $f = isset($_FILES['gbr']) ? $_FILES['gbr'] : null;
        if (!$f || empty($f['tmp_name']) || $f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name']))
            return $this->json(['status' => 'error', 'message' => 'Gambar belum dipilih atau gagal diunggah.'], 400);
        if ($f['size'] > 5 * 1024 * 1024) return $this->json(['status' => 'error', 'message' => 'Ukuran gambar maksimal 5 MB.'], 400);
        $info = @getimagesize($f['tmp_name']);
        if (!$info || !in_array($info[2], [IMAGETYPE_PNG, IMAGETYPE_JPEG, IMAGETYPE_GIF], true))
            return $this->json(['status' => 'error', 'message' => 'Gambar harus berformat PNG, JPG, atau GIF.'], 400);

        $q = $d['soal'][$i];
        $penanda = '[GAMBAR: ditambahkan manual]';
        if ($tempat === 'q') {
            $q['pertanyaan'] = rtrim((string)$q['pertanyaan']) . "\n" . $penanda;
        } elseif (preg_match('/^o(\d+)$/', $tempat, $mm) && isset($q['opsi'][(int)$mm[1]])) {
            $k = (int)$mm[1];
            $lama = trim((string)$q['opsi'][$k]);
            $q['opsi'][$k] = ($lama === '' || $lama === '[CEK]') ? $penanda : $lama . ' ' . $penanda;   // opsi kosong/[CEK] diganti gambar
        } else {
            return $this->json(['status' => 'error', 'message' => 'Tempat gambar tidak valid.'], 400);
        }

        try {
            $this->load->library('Ai_converter');
            if (!method_exists($this->ai_converter, 'pasang_gambar')) throw new Exception('Ai_converter tidak punya pasang_gambar().');
            $sebelum = count($d['images']);
            $this->ai_converter->images = $d['images'];
            // satu soal saja dikirim, jadi satu-satunya penanda [GAMBAR:] pada daftar ini adalah slot 0
            $hasil = $this->ai_converter->pasang_gambar([$q], [0 => ['tmp' => $f['tmp_name']]]);
            $baru = is_array($hasil) ? reset($hasil) : null;
            $gambar = $this->ai_converter->images;
            $teks = $baru ? json_encode($baru, JSON_UNESCAPED_UNICODE) : '';
            if (!is_array($baru) || count($gambar) <= $sebelum || strpos($teks, '[GAMBAR:') !== false || strpos($teks, '[[IMG:') === false)
                throw new Exception('Gambar tidak berhasil dipasang di soal ini.');
            $d['soal'][$i] = $baru;
            $d['images'] = $gambar;
            $this->simpan_gambar($token_sesi, $gambar, $sebelum);
            file_put_contents($dat, serialize($d));
        } catch (Throwable $e) {
            return $this->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
        return $this->json(['status' => 'success', 'soal' => $d['soal'][$i], 'gambar' => count($d['images'])]);
    }

    /** POST konversi_cepat/gambar_hapus (token, idx, tempat, n): buang penanda gambar [[IMG:n]] dari soal/opsi yang dipilih */
    public function gambar_hapus()
    {
        if ($this->input->method() !== 'post') return $this->json(['status' => 'error', 'message' => 'Metode tidak valid.'], 405);
        $m = $this->muat((string)$this->input->post('token'));
        if (!$m) return $this->json(['status' => 'error', 'message' => 'Sesi konversi sudah kedaluwarsa. Unggah ulang berkas.'], 404);
        list($dat, $d) = $m;
        $i = (int)$this->input->post('idx');
        $tempat = (string)$this->input->post('tempat');
        $pola = '/[ \t]*\[\[IMG:' . (int)$this->input->post('n') . '\]\]/';
        if (!isset($d['soal'][$i])) return $this->json(['status' => 'error', 'message' => 'Nomor soal tidak ditemukan.'], 400);
        if ($tempat === 'q') {
            $d['soal'][$i]['pertanyaan'] = trim(preg_replace($pola, '', (string)$d['soal'][$i]['pertanyaan']));
        } elseif (preg_match('/^o(\d+)$/', $tempat, $mm) && isset($d['soal'][$i]['opsi'][(int)$mm[1]])) {
            $k = (int)$mm[1];
            $d['soal'][$i]['opsi'][$k] = trim(preg_replace($pola, '', (string)$d['soal'][$i]['opsi'][$k]));
        } else {
            return $this->json(['status' => 'error', 'message' => 'Tempat gambar tidak valid.'], 400);
        }
        file_put_contents($dat, serialize($d));
        return $this->json(['status' => 'success', 'soal' => $d['soal'][$i]]);
    }

    public function unduh($token = '')  { $this->kirim($token, 'docx', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', '_hasil.docx'); }
    public function daftar($token = '') { $this->kirim($token, 'txt', 'text/plain; charset=utf-8', '_perlu_dicek.txt'); }

    private function kirim($token, $ext, $mime, $akhiran)
    {
        if (!preg_match('/^[a-f0-9]{32}$/', (string)$token) || !is_file($this->dir . $token . '.' . $ext)) show_404();
        $nama = is_file($this->dir . $token . '.nama') ? file_get_contents($this->dir . $token . '.nama') : 'soal';
        $nama = preg_replace('/[^\w\-\. ]+/u', '_', $nama) . $akhiran;
        header('Content-Type: ' . $mime);
        header('Content-Disposition: attachment; filename="' . $nama . '"');
        header('Content-Length: ' . filesize($this->dir . $token . '.' . $ext));
        readfile($this->dir . $token . '.' . $ext);
        exit;
    }

    /** Hapus berkas sementara yang lebih dari 6 jam */
    private function bersih_lama()
    {
        foreach ((array)glob($this->dir . '*') as $f) if (is_file($f) && filemtime($f) < time() - 6 * 3600) @unlink($f);
    }
}