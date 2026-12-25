<?php
defined('BASEPATH') OR exit('No direct script access allowed');

// =====================================================================================
// DEKLARASI DASAR
// VERSI CEPAT: seluruh data dimuat dengan segelintir query (bukan ribuan query bersarang).
// Hasil akhir ($data_siswa, $list_kelas_aktif, $list_mapel_aktif) SAMA dengan versi lama.
// =====================================================================================
$CI =& get_instance();
if (!isset($CI->db)) { $CI->load->database(); }
$CI->load->helper('url'); // Memastikan URL Helper aktif untuk fungsi site_url()

// Permintaan polling (?tabel_saja=1) hanya MEMBACA data. Kunci sesi PHP dilepas lebih awal supaya
// perpindahan menu / halaman lain tidak antre menunggu polling ini selesai (sesi berbasis file mengunci per permintaan).
if ($CI->input->get('tabel_saja') && function_exists('session_status') && session_status() === PHP_SESSION_ACTIVE) {
    session_write_close();
}

if (!function_exists('singkat_kode_mapel')) {
    // Cadangan: bila tabel master mapel tidak punya kolom kode, buat singkatan dari huruf awal tiap kata.
    // Contoh: "Pendidikan Jasmani, Olahraga dan Kesehatan" => PJOK, "Ilmu Pengetahuan Alam" => IPA.
    // Nama satu kata (mis. "Matematika") dibiarkan apa adanya.
    function singkat_kode_mapel($nama) {
        $nama = trim((string)$nama);
        if ($nama === '') { return ''; }
        $kata = preg_split('/[\s,\/\-&]+/', $nama, -1, PREG_SPLIT_NO_EMPTY);
        $abaikan = ['dan', 'dengan', 'di', 'dalam', 'untuk', 'atau', 'serta', 'yang', 'ke'];
        $inisial = '';
        $dipakai = 0;
        foreach ($kata as $k) {
            if (in_array(strtolower($k), $abaikan)) { continue; }
            $dipakai++;
            $inisial .= strtoupper(substr($k, 0, 1));
        }
        return ($dipakai >= 2) ? $inisial : $nama;
    }
}

// ------------------------------- PENGATURAN -------------------------------
// true = hanya tampilkan data ujian yang mulai HARI INI. Set false untuk menampilkan semua riwayat.
$hanya_hari_ini = true;
// Hasil hitungan disimpan sekian detik agar beberapa admin / layar proyektor berbagi satu hitungan.
// Set 0 untuk mematikan cache.
$cache_detik = 6;
// ---------------------------------------------------------------------------

$data_siswa = [];
$list_mapel_aktif = [];
$list_kelas_aktif = [];

$file_cache  = APPPATH . 'cache/live_tabel_data.json';
$pakai_cache = false;
if ($cache_detik > 0 && is_file($file_cache) && (time() - (int)@filemtime($file_cache)) < $cache_detik) {
    $isi_cache = json_decode((string)@file_get_contents($file_cache), true);
    if (is_array($isi_cache) && isset($isi_cache['data']) && isset($isi_cache['mapel']) && isset($isi_cache['kelas'])) {
        $data_siswa       = $isi_cache['data'];
        $list_mapel_aktif = $isi_cache['mapel'];
        $list_kelas_aktif = $isi_cache['kelas'];
        $pakai_cache      = true;
    }
}

if (!$pakai_cache) {
try {
    // ---- pembantu kecil ----
    $ada_tabel = function ($t) use ($CI) { return $CI->db->table_exists($t); };
    $ada_kolom = function ($k, $t) use ($CI) { return $CI->db->field_exists($k, $t); };
    $pilih_kolom = function ($kandidat, $t) use ($CI) {
        foreach ($kandidat as $k) {
            if ($CI->db->field_exists($k, $t)) { return $k; }
        }
        return '';
    };
    $potong_in = function ($arr) { return array_chunk(array_values($arr), 500); };

    // ---- deteksi tabel (sama seperti versi lama) ----
    $tabel_siswa = '';
    foreach (['master_siswa', 'm_siswa', 'siswa'] as $t) {
        if ($ada_tabel($t)) { $tabel_siswa = $t; break; }
    }
    $tabel_durasi = '';
    foreach (['cbt_durasi_siswa', 'cbt_durasi'] as $t) {
        if ($ada_tabel($t)) { $tabel_durasi = $t; break; }
    }
    $tabel_mapel = '';
    foreach ($CI->db->list_tables() as $tb) {
        if (in_array(strtolower($tb), ['cbt_mapel', 'master_mapel', 'mapel', 'm_mapel', 'mata_pelajaran', 'tbl_mapel'])) {
            $tabel_mapel = $tb;
            break;
        }
    }

    if ($tabel_siswa !== '' && $tabel_durasi !== '') {

        // =============================================================
        // QUERY 1: baris durasi (HANYA hari ini, difilter di SQL)
        // =============================================================
        $kol_mulai = [];
        foreach (['waktu_mulai', 'mulai'] as $kc) {
            if ($ada_kolom($kc, $tabel_durasi)) { $kol_mulai[] = '`' . $kc . '`'; }
        }
        $ekspr_mulai = '';
        if (count($kol_mulai) > 1) { $ekspr_mulai = 'COALESCE(' . implode(',', $kol_mulai) . ')'; }
        elseif (count($kol_mulai) == 1) { $ekspr_mulai = $kol_mulai[0]; }

        // Bila siswa punya >1 baris durasi (beberapa mapel dalam sehari), yang waktu mulainya paling baru didahulukan.
        $kolom_urut = [];
        foreach (['mulai', 'waktu_mulai'] as $kc) {
            if ($ada_kolom($kc, $tabel_durasi)) { $kolom_urut[] = '`' . $kc . '` DESC'; break; }
        }
        foreach (['id_durasi', 'id'] as $kc) {
            if ($ada_kolom($kc, $tabel_durasi)) { $kolom_urut[] = '`' . $kc . '` DESC'; break; }
        }
        $order_durasi = empty($kolom_urut) ? '' : ' ORDER BY ' . implode(', ', $kolom_urut);

        $sql_durasi  = 'SELECT * FROM `' . $tabel_durasi . '`';
        $bind_durasi = [];
        if ($hanya_hari_ini && $ekspr_mulai !== '') {
            $sql_durasi .= ' WHERE (' . $ekspr_mulai . ' IS NULL OR ' . $ekspr_mulai . ' >= ?)';
            $bind_durasi[] = date('Y-m-d') . ' 00:00:00';
        }
        $semua_durasi = $CI->db->query($sql_durasi . $order_durasi, $bind_durasi)->result_array();

        $durasi_per_siswa = [];
        $ids_jadwal = [];
        foreach ($semua_durasi as $d) {
            $sid = (string)(isset($d['id_siswa']) ? $d['id_siswa'] : '0');
            if ($sid === '0' || $sid === '') { continue; }
            $durasi_per_siswa[$sid][] = $d;
            $jid = (string)(isset($d['id_jadwal']) ? $d['id_jadwal'] : '0');
            if ($jid !== '0' && $jid !== '') { $ids_jadwal[$jid] = $jid; }
        }
        unset($semua_durasi);

        // =============================================================
        // QUERY 2: data siswa (hanya yang punya durasi hari ini)
        // =============================================================
        $kol_id_siswa = $ada_kolom('id_siswa', $tabel_siswa) ? 'id_siswa' : 'id';
        $siswa_map = [];
        foreach ($potong_in(array_keys($durasi_per_siswa)) as $potong) {
            $q = $CI->db->where_in($kol_id_siswa, $potong)->get($tabel_siswa)->result_array();
            foreach ($q as $r) {
                $kunci_s = isset($r['id_siswa']) ? $r['id_siswa'] : (isset($r['id']) ? $r['id'] : '0');
                $siswa_map[(string)$kunci_s] = $r;
            }
        }

        // =============================================================
        // QUERY 3-4: kelas (peta id_kelas => nama, dan tabel jembatan siswa => kelas)
        // =============================================================
        $kelas_nama = [];
        if (!empty($siswa_map) && $ada_tabel('master_kelas')) {
            $q = $CI->db->query('SELECT id_kelas, nama_kelas FROM master_kelas')->result_array();
            foreach ($q as $r) {
                if (isset($r['nama_kelas'])) { $kelas_nama[(string)$r['id_kelas']] = $r['nama_kelas']; }
            }
        }
        $kelas_jembatan = [];
        if (!empty($siswa_map) && $ada_tabel('kelas_siswa')) {
            $kol_id_S = $ada_kolom('id_siswa', 'kelas_siswa') ? 'id_siswa' : 'siswa_id';
            foreach ($potong_in(array_keys($siswa_map)) as $potong) {
                $q = $CI->db->select('`' . $kol_id_S . '` AS sid, id_kelas', false)->where_in($kol_id_S, $potong)->get('kelas_siswa')->result_array();
                foreach ($q as $r) {
                    if (!isset($kelas_jembatan[(string)$r['sid']])) { $kelas_jembatan[(string)$r['sid']] = $r['id_kelas']; }
                }
            }
        }

        // =============================================================
        // QUERY 5: jadwal (durasi ujian + bank soal)
        // =============================================================
        $ada_jadwal   = $ada_tabel('cbt_jadwal');
        $kol_durasi_j = $ada_jadwal ? $pilih_kolom(['durasi_ujian', 'lama_ujian'], 'cbt_jadwal') : '';
        $kol_bank_j   = $ada_jadwal ? $pilih_kolom(['id_bank', 'id_bk'], 'cbt_jadwal') : '';
        $jadwal_map = [];
        if ($ada_jadwal && !empty($ids_jadwal)) {
            foreach ($potong_in($ids_jadwal) as $potong) {
                $q = $CI->db->where_in('id_jadwal', $potong)->get('cbt_jadwal')->result_array();
                foreach ($q as $r) { $jadwal_map[(string)$r['id_jadwal']] = $r; }
            }
        }

        // Menentukan id_bank sebuah baris durasi (sama seperti logika lama)
        $tentukan_bank = function ($cek_durasi, $id_j) use ($ada_jadwal, $kol_bank_j, &$jadwal_map) {
            $id_b = (string)(isset($cek_durasi['id_bank']) ? $cek_durasi['id_bank'] : (isset($cek_durasi['id_bk']) ? $cek_durasi['id_bk'] : '1'));
            if ($id_j !== '0' && ($id_b === '0' || $id_b === '1' || empty($id_b)) && $ada_jadwal) {
                if (isset($jadwal_map[$id_j]) && $kol_bank_j !== '') {
                    $id_b = (string)(isset($jadwal_map[$id_j][$kol_bank_j]) ? $jadwal_map[$id_j][$kol_bank_j] : '1');
                } else {
                    $id_b = '1';
                }
            }
            return $id_b;
        };

        // =============================================================
        // QUERY 6-7: bank soal dan master mapel
        // =============================================================
        $ids_bank = [];
        foreach ($durasi_per_siswa as $rs) {
            foreach ($rs as $d) {
                $jid = (string)(isset($d['id_jadwal']) ? $d['id_jadwal'] : '0');
                if ($jid !== '0' && $jid !== '') {
                    $ib = $tentukan_bank($d, $jid);
                    $ids_bank[$ib] = $ib;
                }
            }
        }
        $bank_map = [];
        if (!empty($ids_bank) && $ada_tabel('cbt_bank_soal')) {
            foreach ($potong_in($ids_bank) as $potong) {
                $q = $CI->db->select('id_bank, bank_mapel_id, bank_kode')->where_in('id_bank', $potong)->get('cbt_bank_soal')->result_array();
                foreach ($q as $r) { $bank_map[(string)$r['id_bank']] = $r; }
            }
        }

        $mapel_map = [];
        if ($tabel_mapel !== '' && !empty($bank_map)) {
            $kol_nama_mapel = 'nama_mapel';
            if ($ada_kolom('nama_mapel', $tabel_mapel)) { $kol_nama_mapel = 'nama_mapel'; }
            elseif ($ada_kolom('nama', $tabel_mapel)) { $kol_nama_mapel = 'nama'; }
            elseif ($ada_kolom('nama_mata_pelajaran', $tabel_mapel)) { $kol_nama_mapel = 'nama_mata_pelajaran'; }

            $kol_kode_mapel = $pilih_kolom(['kode_mapel', 'kode', 'mapel_kode', 'kode_mata_pelajaran', 'kd_mapel', 'kode_pelajaran', 'singkatan', 'alias'], $tabel_mapel);

            $kol_id_mapel = 'id_mapel';
            if ($ada_kolom('id_mapel', $tabel_mapel)) { $kol_id_mapel = 'id_mapel'; }
            elseif ($ada_kolom('id', $tabel_mapel)) { $kol_id_mapel = 'id'; }
            elseif ($ada_kolom('mapel_id', $tabel_mapel)) { $kol_id_mapel = 'mapel_id'; }

            $ids_mapel = [];
            foreach ($bank_map as $b) {
                $mid = (string)(isset($b['bank_mapel_id']) ? $b['bank_mapel_id'] : '');
                if ($mid !== '' && $mid !== '0') { $ids_mapel[$mid] = $mid; }
            }
            $sel_mapel = '`' . $kol_id_mapel . '` AS mid, `' . $kol_nama_mapel . '` AS nm'
                       . ($kol_kode_mapel !== '' ? ', `' . $kol_kode_mapel . '` AS kd' : ", '' AS kd");
            foreach ($potong_in($ids_mapel) as $potong) {
                $q = $CI->db->select($sel_mapel, false)->where_in($kol_id_mapel, $potong)->get($tabel_mapel)->result_array();
                foreach ($q as $r) { $mapel_map[(string)$r['mid']] = $r; }
            }
        }

        // =============================================================
        // QUERY 8: jawaban siswa, dihitung di dalam database (pengganti 1 query PER SOAL di versi lama)
        // =============================================================
        $jawaban_map = [];
        if (!empty($ids_jadwal) && $ada_tabel('cbt_soal_siswa') && $ada_tabel('cbt_soal')) {
            $kol_kunci     = $pilih_kolom(['kunci', 'kunci_jawaban', 'jawaban'], 'cbt_soal');
            $kol_bank_soal = $pilih_kolom(['id_bank', 'id_bk'], 'cbt_soal');

            $e_jawab = "TRIM(COALESCE(ss.jawaban_siswa,'')) NOT IN ('','0')";
            if ($kol_kunci !== '') {
                // Dibandingkan sebagai BINARY (setelah UPPER/TRIM) supaya aman dari konflik collation antar-tabel.
                $e_benar = "CASE WHEN " . $e_jawab
                         . " AND TRIM(COALESCE(s.`" . $kol_kunci . "`,'')) <> ''"
                         . " AND CAST(UPPER(TRIM(ss.jawaban_siswa)) AS BINARY) = CAST(UPPER(TRIM(s.`" . $kol_kunci . "`)) AS BINARY)"
                         . " THEN 1 ELSE 0 END";
            } else {
                $e_benar = '0';
            }
            if ($kol_kunci !== '' && $kol_bank_soal !== '') {
                $e_bank = "MIN(CASE WHEN " . $e_jawab . " THEN s.`" . $kol_bank_soal . "` END)";
            } else {
                $e_bank = 'NULL';
            }

            $sql_jawab = "SELECT ss.id_siswa AS sid, ss.id_jadwal AS jid, COUNT(*) AS total, "
                       . "SUM(CASE WHEN " . $e_jawab . " THEN 1 ELSE 0 END) AS terjawab, "
                       . "SUM(" . $e_benar . ") AS benar, "
                       . $e_bank . " AS bank_soal "
                       . "FROM cbt_soal_siswa ss "
                       . "LEFT JOIN cbt_soal s ON s.id_soal = ss.id_soal "
                       . "WHERE ss.id_jadwal IN (%s) AND ss.id_siswa IN (%s) "
                       . "GROUP BY ss.id_siswa, ss.id_jadwal";

            // Dibatasi juga ke siswa yang punya durasi hari ini, jadi MySQL tidak menghitung
            // jawaban seluruh siswa lain yang pernah memakai jadwal yang sama.
            $ids_siswa_aktif = array_keys($durasi_per_siswa);
            foreach ($potong_in($ids_jadwal) as $potong_j) {
                $tanda_j = implode(',', array_fill(0, count($potong_j), '?'));
                foreach ($potong_in($ids_siswa_aktif) as $potong_s) {
                    $tanda_s = implode(',', array_fill(0, count($potong_s), '?'));
                    $q = $CI->db->query(sprintf($sql_jawab, $tanda_j, $tanda_s), array_merge($potong_j, $potong_s))->result_array();
                    foreach ($q as $r) { $jawaban_map[$r['sid'] . '|' . $r['jid']] = $r; }
                }
            }
        }

        // =============================================================
        // RAKIT DATA (tanpa query lagi)
        // =============================================================
        $hari_ini = date('Y-m-d');

        foreach ($durasi_per_siswa as $id_s_key => $baris_durasi) {
            $id_s = (string)$id_s_key;
            if (!isset($siswa_map[$id_s])) { continue; }
            $row = $siswa_map[$id_s];

            $nama_peserta = isset($row['nama']) ? $row['nama'] : (isset($row['nama_siswa']) ? $row['nama_siswa'] : 'Tanpa Nama');
            $jk = isset($row['jenis_kelamin']) ? strtoupper(trim($row['jenis_kelamin'])) : 'L';

            // kelas siswa
            $kelas_siswa = 'Tanpa Kelas';
            $cek_kolom_langsung = '';
            if (isset($row['kelas'])) { $cek_kolom_langsung = $row['kelas']; }
            elseif (isset($row['id_kelas'])) { $cek_kolom_langsung = $row['id_kelas']; }
            elseif (isset($row['nama_kelas'])) { $cek_kolom_langsung = $row['nama_kelas']; }
            if (!empty($cek_kolom_langsung) && !is_numeric($cek_kolom_langsung)) {
                $kelas_siswa = $cek_kolom_langsung;
            } else {
                $id_kelas_ditemukan = '';
                if (isset($row['id_kelas']) && !empty($row['id_kelas'])) {
                    $id_kelas_ditemukan = $row['id_kelas'];
                } elseif (isset($kelas_jembatan[$id_s])) {
                    $id_kelas_ditemukan = $kelas_jembatan[$id_s];
                }
                if (!empty($id_kelas_ditemukan) && isset($kelas_nama[(string)$id_kelas_ditemukan])) {
                    $kelas_siswa = $kelas_nama[(string)$id_kelas_ditemukan];
                }
            }

            foreach ($baris_durasi as $cek_durasi) {
                $status = '0';
                $id_j = (string)(isset($cek_durasi['id_jadwal']) ? $cek_durasi['id_jadwal'] : '0');
                $benar_tampil = '0';
                $salah_tampil = '0';
                $nilai_tampil = '0';
                $bobot_status = 0;
                $nilai_internal = 0.0;
                $waktu_selesai_timestamp = 0;
                $waktu_jeda_ts = 0;
                $progress_persen = 0;
                $nama_mapel_siswa = '';
                $kode_mapel_siswa = '';

                $waktu_mulai_raw = '';
                if (isset($cek_durasi['waktu_mulai'])) { $waktu_mulai_raw = $cek_durasi['waktu_mulai']; }
                elseif (isset($cek_durasi['mulai'])) { $waktu_mulai_raw = $cek_durasi['mulai']; }

                if ($hanya_hari_ini) {
                    if (!empty($waktu_mulai_raw) && date('Y-m-d', strtotime($waktu_mulai_raw)) !== $hari_ini) { continue; }
                }

                $status_clean = isset($cek_durasi['status']) ? trim(strtolower($cek_durasi['status'])) : '';
                $id_b = $tentukan_bank($cek_durasi, $id_j);

                // 1. Perkiraan waktu selesai
                if ($id_j !== '0' && !empty($waktu_mulai_raw)) {
                    $durasi_menit = 0;
                    if ($kol_durasi_j !== '' && isset($jadwal_map[$id_j][$kol_durasi_j])) {
                        $durasi_menit = intval($jadwal_map[$id_j][$kol_durasi_j]);
                    }
                    if ($durasi_menit > 0) {
                        // sertakan tambahan waktu dari admin (kolom waktu_tambahan)
                        $durasi_menit += intval(isset($cek_durasi['waktu_tambahan']) ? $cek_durasi['waktu_tambahan'] : 0);
                        $waktu_selesai_timestamp = strtotime($waktu_mulai_raw) + ($durasi_menit * 60);
                    }
                }

                // 2. Status berdasarkan database ujian ATAU batas waktu server
                // JEDA: saat dijeda, jam siswa berhenti di waktu jeda (bukan jam server sekarang)
                $jeda_raw = isset($cek_durasi['jeda']) ? $cek_durasi['jeda'] : null;
                $waktu_jeda_ts = !empty($jeda_raw) ? intval(strtotime($jeda_raw)) : 0;
                $sekarang_timestamp = $waktu_jeda_ts > 0 ? $waktu_jeda_ts : time();
                if ($status_clean === '2' || $status_clean === 'selesai') {
                    $status = 'selesai';
                    $bobot_status = 1;
                } elseif ($waktu_selesai_timestamp > 0 && $sekarang_timestamp >= $waktu_selesai_timestamp) {
                    // WAKTU HABIS SECARA TIMESTAMP SERVER -> PAKSA STATUS SELESAI
                    $status = 'selesai';
                    $bobot_status = 1;
                } else {
                    $status = '1';
                    $bobot_status = 2;
                }
                if ($status === 'selesai') { $waktu_jeda_ts = 0; }

                if ($id_j !== '0') {
                    // mapel
                    if (isset($bank_map[$id_b])) {
                        $bank_row = $bank_map[$id_b];
                        $id_mapel_referensi = isset($bank_row['bank_mapel_id']) ? $bank_row['bank_mapel_id'] : '';
                        if (!empty($id_mapel_referensi) && $tabel_mapel !== '' && isset($mapel_map[(string)$id_mapel_referensi])) {
                            $get_m = $mapel_map[(string)$id_mapel_referensi];
                            if (trim((string)$get_m['nm']) !== '') {
                                $nama_mapel_siswa = trim($get_m['nm']);
                                $kode_mapel_siswa = (trim((string)$get_m['kd']) !== '') ? trim($get_m['kd']) : singkat_kode_mapel($nama_mapel_siswa);
                            }
                        }
                        if ($nama_mapel_siswa === '' && isset($bank_row['bank_kode']) && trim((string)$bank_row['bank_kode']) !== '') {
                            $nama_mapel_siswa = trim($bank_row['bank_kode']);
                            $kode_mapel_siswa = $nama_mapel_siswa;
                        }
                    }
                    if ($nama_mapel_siswa === '') {
                        $nama_mapel_siswa = 'Mapel ID: ' . $id_b;
                        $kode_mapel_siswa = $nama_mapel_siswa;
                    }

                    // jawaban & nilai
                    $kunci_jawab = $id_s . '|' . $id_j;
                    if (isset($jawaban_map[$kunci_jawab])) {
                        $aj = $jawaban_map[$kunci_jawab];
                        $total_soal_siswa = intval($aj['total']);
                        $soal_terjawab    = intval($aj['terjawab']);
                        $hitung_benar     = intval($aj['benar']);

                        if ($total_soal_siswa > 0) {
                            if (($id_b === '1' || empty($id_b)) && isset($aj['bank_soal']) && $aj['bank_soal'] !== null && $aj['bank_soal'] !== '') {
                                $id_b = (string)$aj['bank_soal'];
                            }

                            $benar_tampil = $hitung_benar;
                            $salah_tampil = $total_soal_siswa - $hitung_benar;

                            $nilai_temp = ($hitung_benar / $total_soal_siswa) * 100;
                            $nilai_tampil = floatval(number_format($nilai_temp, 1, '.', ''));
                            $nilai_internal = $nilai_temp;

                            if ($status === 'selesai' || $soal_terjawab >= $total_soal_siswa) {
                                $progress_persen = 100;
                            } else {
                                $progress_persen = round(($soal_terjawab / $total_soal_siswa) * 100);
                            }
                        }
                    }
                }

                if ($status !== '0') {
                    $mapel_tampil = ($kode_mapel_siswa !== '' ? $kode_mapel_siswa : $nama_mapel_siswa);

                    $data_siswa[] = [
                        'row_key'        => $id_s . '_' . $id_j,
                        'id_siswa'       => $id_s,
                        'nama'           => $nama_peserta,
                        'kelas'          => $kelas_siswa,
                        'jenis_kelamin'  => $jk,
                        'nama_mapel'     => $mapel_tampil,
                        'nama_mapel_lengkap' => $nama_mapel_siswa,
                        'waktu_selesai'  => $waktu_selesai_timestamp,
                        'waktu_jeda'     => $waktu_jeda_ts,
                        'progress'       => $progress_persen,
                        'benar'          => $benar_tampil,
                        'salah'          => $salah_tampil,
                        'skor'           => $nilai_tampil,
                        'bobot_status'   => $bobot_status,
                        'nilai_internal' => $nilai_internal,
                        'status'         => $status,
                        'id_jadwal'      => $id_j,
                        'id_bank'        => $id_b
                    ];

                    $list_mapel_aktif[$mapel_tampil] = $mapel_tampil;
                    $list_kelas_aktif[$kelas_siswa]  = $kelas_siswa;
                }
            }
        }
    }

    $list_mapel_aktif = array_values($list_mapel_aktif);
    $list_kelas_aktif = array_values($list_kelas_aktif);
    sort($list_mapel_aktif);
    sort($list_kelas_aktif);

    usort($data_siswa, function($a, $b) {
        if ($b['nilai_internal'] !== $a['nilai_internal']) {
            return $b['nilai_internal'] <=> $a['nilai_internal'];
        }
        return $a['nama'] <=> $b['nama'];
    });

    // simpan cache (tulis atomik; gagal menulis tidak apa-apa)
    if ($cache_detik > 0) {
        $json_cache = json_encode(['data' => $data_siswa, 'mapel' => $list_mapel_aktif, 'kelas' => $list_kelas_aktif]);
        $dir_cache  = dirname($file_cache);
        if ($json_cache !== false && is_dir($dir_cache) && is_writable($dir_cache)) {
            $tmp_cache = $file_cache . '.' . getmypid() . '.tmp';
            if (@file_put_contents($tmp_cache, $json_cache) !== false) {
                if (!@rename($tmp_cache, $file_cache)) { @unlink($tmp_cache); }
            }
        }
    }

} catch (Exception $e) {
    log_message('error', 'live_tabel: ' . $e->getMessage());
} catch (Throwable $e) {
    log_message('error', 'live_tabel: ' . $e->getMessage());
}
}
// =====================================================================================
// RESPONS POLLING RINGAN: ?tabel_saja=1 hanya mengirim dropdown + isi <tbody>.
// Sebelumnya seluruh view (CSS, ikon SVG, JavaScript, +-150 kB) dikirim ulang tiap polling
// padahal browser langsung membuang sisanya. Sekarang cukup beberapa kB.
// =====================================================================================
if ($CI->input->get('tabel_saja')) {
    echo '<div><select id="filter-kelas"><option value="">-- Semua Kelas --</option>';
    foreach ($list_kelas_aktif as $kls) { echo '<option value="' . htmlspecialchars($kls) . '">' . htmlspecialchars($kls) . '</option>'; }
    echo '</select><select id="filter-mapel"><option value="">-- Semua Mapel --</option>';
    foreach ($list_mapel_aktif as $mp) { echo '<option value="' . htmlspecialchars($mp) . '">' . htmlspecialchars($mp) . '</option>'; }
    echo '</select><table><tbody id="body-tabel-live">';
    $CI->load->view('live_tabel_rows', ['data_siswa' => $data_siswa]);
    echo '</tbody></table></div>';
    return;
}
?>

<style>
    /* =================================================================================== */
    /* FORCE RESET SELECTOR BAWAAN (MENCEGAH STYLING TEMPLATE MENIMPA GAYA LIVE TABEL)    */
    /* =================================================================================== */
    html body.sidebar-mini.layout-fixed.layout-navbar-fixed.text-sm div.wrapper div.content-wrapper.bg-custom-theme div.pt-4.pb-5.mx-auto div.row.px-2.connectedSortable.ui-sortable div.col-12 div.card.main-table-card.overflow-hidden div.card-body.p-0 div.table-responsive.w-full div#wadah-tabel-live.w-full div#wrapper-tabel-bypass table#tabel-live-utama.table-premium-live tbody#body-tabel-live tr td {
        background: transparent !important; padding: 14px 10px !important; border: none !important; text-align: center !important; vertical-align: middle !important; box-shadow: none !important; position: relative !important;
    }
    html body.sidebar-mini.layout-fixed.layout-navbar-fixed.text-sm div.wrapper div.content-wrapper.bg-custom-theme div.pt-4.pb-5.mx-auto div.row.px-2.connectedSortable.ui-sortable div.col-12 div.card.main-table-card.overflow-hidden div.card-body.p-0 div.table-responsive.w-full div#wadah-tabel-live.w-full div#wrapper-tabel-bypass table#tabel-live-utama.table-premium-live tbody#body-tabel-live tr td div.flex-center-wrapper.txt-kelas {
        background: transparent !important; border: none !important; box-shadow: none !important; padding: 0 !important; margin: 0 auto !important; display: inline-flex !important; align-items: center !important; justify-content: center !important;
    }

    #wrapper-tabel-bypass table.table-premium-live tbody tr td {
        background: transparent !important; padding: 14px 10px !important; border: none !important; text-align: center !important; vertical-align: middle !important;
    }
    #wrapper-tabel-bypass, #wrapper-tabel-bypass * { box-sizing: border-box; }
    #wrapper-tabel-bypass {
        background: #ffffff !important; border-radius: 12px !important; box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05) !important; 
        padding: 20px !important; font-family: 'Inter', system-ui, -apple-system, sans-serif !important; width: 100% !important; overflow-x: auto !important; transition: all 0.3s ease;
    }
    
    .filter-live-container {
        display: flex; flex-wrap: wrap; gap: 15px; align-items: center; background-color: #f8fafc; border: 1px solid #e2e8f0; padding: 15px; border-radius: 8px; margin-bottom: 20px;
    }
    .filter-live-box { display: flex; align-items: center; gap: 8px; }
    .filter-live-box label { font-weight: 700; color: #475569; font-size: 13px; margin: 0; text-transform: uppercase; }
    .btn-hapus-ujian {
        display: inline-flex; align-items: center; justify-content: center; flex: 0 0 auto;
        width: 42px; height: 38px; padding: 0; border: none; border-radius: 6px;
        background: #dc2626; color: #ffffff; font-size: 16px; cursor: pointer; transition: all 0.2s ease;
    }
    .btn-hapus-ujian:hover { background: #b91c1c; transform: translateY(-1px); }
    .btn-hapus-ujian:disabled { opacity: 0.6; cursor: wait; transform: none; }
    .select-live-dropdown {
        padding: 8px 14px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 14px; color: #334155; background-color: #fff; outline: none; min-width: 0; width: auto; max-width: 190px; cursor: pointer; font-weight: 500;
    }
    .select-live-dropdown:focus { border-color: #3b82f6; box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1); }
    
    .btn-proyektor-live {
        background-color: #0f172a !important; color: #ffffff !important; font-weight: 700 !important; width: 42px !important; height: 38px !important; padding: 0 !important; justify-content: center !important; font-size: 16px !important; border-radius: 6px !important; border: none !important;
        display: inline-flex !important; align-items: center !important; gap: 8px !important; cursor: pointer !important; transition: all 0.2s ease !important; text-transform: uppercase !important; margin-left: auto;
    }
    .btn-proyektor-live:hover { background-color: #1e293b !important; transform: translateY(-1px); }

    .btn-export-nilai-live {
        background-color: #16a34a !important; color: #ffffff !important; font-weight: 700 !important; width: 42px !important; height: 38px !important; padding: 0 !important; justify-content: center !important; font-size: 16px !important; border-radius: 6px !important; border: none !important;
        display: inline-flex !important; align-items: center !important; gap: 8px !important; cursor: pointer !important; transition: all 0.2s ease !important; text-transform: uppercase !important;
    }
    .btn-export-nilai-live:hover { background-color: #15803d !important; transform: translateY(-1px); }
    /* Premium export button */
    .btn-export-nilai-live {
        background-image: linear-gradient(145deg, #22c55e 0%, #15803d 55%, #14532d 100%) !important;
        box-shadow: inset 0 1px 0 rgba(255,255,255,.35), inset 0 -2px 0 rgba(0,0,0,.18), 0 4px 10px rgba(21,128,61,.35) !important;
        position: relative;
    }
    .btn-export-nilai-live:hover {
        background-image: linear-gradient(145deg, #4ade80 0%, #16a34a 55%, #166534 100%) !important;
        box-shadow: inset 0 1px 0 rgba(255,255,255,.45), inset 0 -2px 0 rgba(0,0,0,.18), 0 6px 14px rgba(21,128,61,.45) !important;
    }
    .btn-export-nilai-live:active { transform: translateY(0) scale(.97); }
    .btn-export-nilai-live .icon-export-premium { display: block; filter: drop-shadow(0 1px 1.5px rgba(0,0,0,.35)); transition: transform .2s ease; }
    .btn-export-nilai-live:hover .icon-export-premium { transform: scale(1.08); }
    /* Premium icons (sprite) */
    .pi { width: 16px; height: 16px; display: inline-block; vertical-align: middle; filter: drop-shadow(0 1px 1px rgba(0,0,0,.3)); transition: transform .2s ease; }
    .pi-title { width: 20px; height: 20px; margin-right: 2px; }
    .btn-hapus-ujian .pi, .btn-proyektor-live .pi { width: 26px; height: 26px; display: block; filter: drop-shadow(0 1px 1.5px rgba(0,0,0,.35)); }
    .btn-hapus-ujian:hover .pi, .btn-proyektor-live:hover .pi { transform: scale(1.08); }
    .btn-hapus-ujian { background-image: linear-gradient(145deg, #f87171 0%, #dc2626 55%, #7f1d1d 100%);
        box-shadow: inset 0 1px 0 rgba(255,255,255,.35), inset 0 -2px 0 rgba(0,0,0,.2), 0 4px 10px rgba(185,28,28,.35); }
    .btn-hapus-ujian:hover { background-image: linear-gradient(145deg, #fca5a5 0%, #ef4444 55%, #991b1b 100%);
        box-shadow: inset 0 1px 0 rgba(255,255,255,.45), inset 0 -2px 0 rgba(0,0,0,.2), 0 6px 14px rgba(185,28,28,.45); }
    .btn-proyektor-live { background-image: linear-gradient(145deg, #475569 0%, #0f172a 55%, #020617 100%) !important;
        box-shadow: inset 0 1px 0 rgba(255,255,255,.22), inset 0 -2px 0 rgba(0,0,0,.35), 0 4px 10px rgba(15,23,42,.4) !important; }
    .btn-proyektor-live:hover { background-image: linear-gradient(145deg, #64748b 0%, #1e293b 55%, #0f172a 100%) !important; }
    .btn-hapus-ujian:active, .btn-proyektor-live:active { transform: translateY(0) scale(.97); }
    .center-btn-group .btn-xs { background-image: linear-gradient(180deg, rgba(255,255,255,.24), rgba(255,255,255,0) 60%);
        box-shadow: inset 0 1px 0 rgba(255,255,255,.3), 0 2px 5px rgba(0,0,0,.18); border-radius: 6px; line-height: 1; }
    .center-btn-group .btn-xs:hover .pi { transform: scale(1.15); }

    /* Tombol Bersihkan Layar (hanya menyembunyikan tampilan, data tidak dihapus) */
    .btn-bersih-layar, .btn-tampil-lagi {
        display: inline-flex; align-items: center; justify-content: center; flex: 0 0 auto; gap: 6px;
        height: 38px; min-width: 42px; padding: 0; border: none; border-radius: 6px; color: #ffffff;
        font-size: 12px; font-weight: 700; cursor: pointer; transition: all 0.2s ease; white-space: nowrap;
    }
    .btn-bersih-layar {
        background-color: #d97706; background-image: linear-gradient(145deg, #fbbf24 0%, #d97706 55%, #78350f 100%);
        box-shadow: inset 0 1px 0 rgba(255,255,255,.35), inset 0 -2px 0 rgba(0,0,0,.2), 0 4px 10px rgba(180,83,9,.35);
    }
    .btn-bersih-layar:hover { background-image: linear-gradient(145deg, #fde68a 0%, #f59e0b 55%, #92400e 100%); transform: translateY(-1px); }
    .btn-tampil-lagi {
        display: none; padding: 0 12px; background-color: #2563eb;
        background-image: linear-gradient(145deg, #60a5fa 0%, #2563eb 55%, #1e3a8a 100%);
        box-shadow: inset 0 1px 0 rgba(255,255,255,.35), inset 0 -2px 0 rgba(0,0,0,.2), 0 4px 10px rgba(37,99,235,.35);
    }
    .btn-tampil-lagi.ada { display: inline-flex; }
    .btn-tampil-lagi:hover { background-image: linear-gradient(145deg, #93c5fd 0%, #3b82f6 55%, #1e40af 100%); transform: translateY(-1px); }
    .btn-bersih-layar:active, .btn-tampil-lagi:active { transform: translateY(0) scale(.97); }

    #wrapper-tabel-bypass table.table-premium-live { width: 100% !important; border-collapse: collapse !important; }
    #wrapper-tabel-bypass table.table-premium-live th {
        text-align: center !important; vertical-align: middle !important; padding: 14px 10px !important; border: none !important; background-color: #e2e8f0 !important; color: #475569 !important; font-weight: 700 !important; font-size: 13px !important; text-transform: uppercase !important; letter-spacing: 0.5px !important;
    }
    #wrapper-tabel-bypass table.table-premium-live tbody tr { border-bottom: 1px solid #f1f5f9 !important; transition: all 0.2s ease; }
    #wrapper-tabel-bypass table.table-premium-live tbody tr:hover { background-color: #f8fafc !important; }
    
    .flex-center-wrapper { display: inline-flex !important; align-items: center !important; justify-content: center !important; text-align: center !important; width: 100% !important; }
    .container-nama-center { display: inline-flex !important; align-items: center !important; justify-content: flex-start !important; text-align: left !important; width: 100% !important; gap: 10px !important; }
    
    .status-dot-indicator { width: 12px; height: 12px; border-radius: 50%; flex-shrink: 0; display: inline-block; }
    .dot-mengerjakan { background-color: #22c55e !important; box-shadow: 0 0 6px rgba(34, 197, 94, 0.7); }
    .dot-selesai { background-color: #2563eb !important; }

    .avatar-image-box {
        width: 36px !important; height: 36px !important; border-radius: 50% !important; flex-shrink: 0 !important; display: inline-flex !important; align-items: center !important; justify-content: center !important; overflow: hidden !important; background-color: #f1f5f9 !important; border: 1px solid #e2e8f0 !important;
    }
    .avatar-image-box img { width: 100% !important; height: 100% !important; object-fit: cover !important; border-radius: 50% !important; }
    
    .txt-kelas { font-weight: 600; color: #475569; }
    .txt-mapel { font-weight: 700; color: #0284c7; font-size: 13px; }
    .txt-count { font-weight: 700; color: #334155; font-size: 14px; }
    
    .nilai-live-bold { font-size: 16px !important; font-weight: 800 !important; color: #16a34a !important; }
    .nilai-live-selesai { font-size: 16px !important; font-weight: 700 !important; color: #2563eb !important; }

    .progress-outer-layout {
        display: flex !important; flex-direction: column !important; width: 100% !important; max-width: 190px !important; margin: 0 auto !important; background: transparent !important; border: none !important; box-shadow: none !important;
    }
    .progress-labels-box {
        display: flex !important; 
        justify-content: space-between !important; 
        align-items: center !important; 
        width: 100% !important; 
        margin-bottom: 4px !important; 
        padding: 0 4px !important; 
        background: transparent !important;
    }
    .progress-lbl-text { 
        font-size: 14px !important; 
        font-weight: 800 !important; 
        color: #000000 !important; 
        font-family: Arial, sans-serif !important; 
        line-height: 1 !important; 
        background: transparent !important;
    }
    .progress-lbl-start {
        font-size: 13px !important;
        font-weight: 700 !important;
        color: #94a3b8 !important; 
        font-family: Arial, sans-serif !important;
        line-height: 1 !important;
    }
    .progress-bar-bg { 
        width: 100% !important; background-color: #e2e8f0 !important; height: 14px !important; border-radius: 30px !important; position: relative !important; box-shadow: inset 0 2px 4px rgba(0,0,0,0.15) !important; border: none !important; padding: 0 !important; overflow: visible !important;
    }
    .progress-bar-fill { 
        height: 100% !important; background: linear-gradient(90deg, #3b82f6 0%, #06b6d4 50%, #10b981 100%) !important; border-radius: 30px !important; position: relative !important; box-shadow: 0 1px 3px rgba(0,0,0,0.2) !important;
        animation: none !important;
    }
    .progress-bar-fill::after {
        content: '' !important; position: absolute !important; top: 1px !important; left: 2px !important; right: 2px !important; height: 45% !important; background: linear-gradient(rgba(255,255,255,0.45), rgba(255,255,255,0.05)) !important; border-radius: 30px !important; z-index: 1 !important;
    }
    @keyframes barMajuGrow { from { width: 0% !important; } }

    .pulse-glow-node {
        position: absolute !important; top: 50% !important; right: -1px !important; transform: translateY(-50%) !important; width: 14px !important; height: 14px !important; background-color: #ffffff !important; border: 3.5px solid #06b6d4 !important; border-radius: 50% !important; box-shadow: 0 0 8px rgba(6, 182, 212, 0.9) !important; z-index: 5 !important;
    }
    .pulse-glow-node::before {
        content: '' !important; position: absolute !important; top: -11px !important; left: -11px !important; width: 28px !important; height: 28px !important; border: 2.5px solid rgba(6, 182, 212, 0.6) !important; border-radius: 50% !important; animation: none !important; transform: scale(.9) !important; opacity: .4 !important;
    }
    @keyframes waveMelarMelingkar { 0% { transform: scale(0.4); opacity: 1; } 100% { transform: scale(1.6); opacity: 0; } }
    
    .badge-status-active { 
        background-color: #dcfce7 !important; color: #15803d !important; padding: 6px 14px !important; border-radius: 20px !important; font-size: 12px !important; font-weight: 700 !important; display: inline-flex !important; align-items: center !important; gap: 5px !important; 
    }
    .badge-status-active::before { content: ''; width: 6px; height: 6px; background-color: #22c55e; border-radius: 50%; }
    
    .dot-jeda { background-color: #f59e0b !important; box-shadow: 0 0 6px rgba(245, 158, 11, 0.7); }
    .badge-status-jeda { 
        background-color: #fef3c7 !important; color: #b45309 !important; padding: 6px 14px !important; border-radius: 20px !important; font-size: 12px !important; font-weight: 700 !important; display: inline-flex !important; align-items: center !important; gap: 5px !important; 
    }
    .badge-status-jeda::before { content: ''; width: 6px; height: 6px; background-color: #f59e0b; border-radius: 50%; }
    .countdown-jeda { font-size: 11px; font-weight: 700; color: #b45309; margin-left: 6px; }
    
    .badge-status-completed { 
        background-color: #dbeafe !important; color: #1d4ed8 !important; padding: 6px 14px !important; border-radius: 20px !important; font-size: 12px !important; font-weight: 700 !important; display: inline-flex !important; align-items: center !important; gap: 5px !important; text-transform: capitalize !important; 
    }
    .badge-status-completed::before { content: ''; width: 6px; height: 6px; background-color: #2563eb; border-radius: 50%; }
    
    .center-btn-group { display: inline-flex !important; gap: 4px !important; justify-content: center !important; align-items: center !important; }
    .countdown-timer { font-weight: bold; font-family: 'Courier New', Courier, monospace; font-size: 14px; color: #ef4444; }
    .countdown-finished { font-weight: 600; color: #2563eb; font-size: 13px; }

    /* Panel kontrol login siswa per kelas: satu baris penuh di bawah filter */
    .login-ctrl-bar {
        flex: 0 0 100%; display: flex; flex-wrap: wrap; align-items: center; gap: 12px;
        margin-top: 2px; padding-top: 14px; border-top: 1px dashed #cbd5e1;
    }
    .login-ctrl-title { display: inline-flex; align-items: center; gap: 8px; font-weight: 700; font-size: 13px; color: #475569; text-transform: uppercase; margin-right: 4px; }
    .login-ctrl-title i { color: #64748b; }
    .login-ctrl-bar .select-live-dropdown { height: 38px; min-width: 170px; }
    .pill-login {
        display: inline-flex; align-items: center; gap: 6px; height: 38px; padding: 0 14px; border-radius: 999px;
        font-size: 12px; font-weight: 800; letter-spacing: .4px; text-transform: uppercase; white-space: nowrap;
    }
    .pill-login::before { content: ''; width: 8px; height: 8px; border-radius: 50%; background: currentColor; }
    .pill-login.pill-on  { background: #dcfce7; color: #15803d; }
    .pill-login.pill-off { background: #fee2e2; color: #b91c1c; }
    .pill-login.pill-mix { background: #fef3c7; color: #b45309; }
    .btn-login-on, .btn-login-off {
        display: inline-flex !important; align-items: center !important; justify-content: center !important; gap: 0 !important;
        height: 38px !important; width: 42px !important;
        color: #ffffff !important; font-weight: 700 !important; padding: 0 !important; border-radius: 6px !important; border: none !important;
        font-size: 16px !important; cursor: pointer !important; text-transform: uppercase !important; transition: all 0.2s ease !important;
    }
    .btn-login-on  { background-color: #16a34a !important; }
    .btn-login-on:hover  { background-color: #15803d !important; transform: translateY(-1px); }
    .btn-login-off { background-color: #dc2626 !important; }
    .btn-login-off:hover { background-color: #b91c1c !important; transform: translateY(-1px); }
    /* Premium login buttons */
    .btn-login-on, .btn-login-off { position: relative; }
    .btn-login-on  { background-image: linear-gradient(145deg, #22c55e 0%, #15803d 55%, #14532d 100%) !important;
        box-shadow: inset 0 1px 0 rgba(255,255,255,.35), inset 0 -2px 0 rgba(0,0,0,.18), 0 4px 10px rgba(21,128,61,.35) !important; }
    .btn-login-on:hover  { background-image: linear-gradient(145deg, #4ade80 0%, #16a34a 55%, #166534 100%) !important;
        box-shadow: inset 0 1px 0 rgba(255,255,255,.45), inset 0 -2px 0 rgba(0,0,0,.18), 0 6px 14px rgba(21,128,61,.45) !important; }
    .btn-login-off { background-image: linear-gradient(145deg, #f87171 0%, #dc2626 55%, #7f1d1d 100%) !important;
        box-shadow: inset 0 1px 0 rgba(255,255,255,.35), inset 0 -2px 0 rgba(0,0,0,.2), 0 4px 10px rgba(185,28,28,.35) !important; }
    .btn-login-off:hover { background-image: linear-gradient(145deg, #fca5a5 0%, #ef4444 55%, #991b1b 100%) !important;
        box-shadow: inset 0 1px 0 rgba(255,255,255,.45), inset 0 -2px 0 rgba(0,0,0,.2), 0 6px 14px rgba(185,28,28,.45) !important; }
    .btn-login-on:active, .btn-login-off:active { transform: translateY(0) scale(.97) !important; }
    .icon-login-premium { display: block; filter: drop-shadow(0 1px 1.5px rgba(0,0,0,.35)); transition: transform .2s ease; }
    .btn-login-on:hover .icon-login-premium, .btn-login-off:hover .icon-login-premium { transform: scale(1.08); }
    .login-ctrl-hint { flex: 1 1 220px; font-size: 12px; color: #94a3b8; line-height: 1.4; }

    /* =================================================================================== */
    /* MODE PROYEKTOR: PAPAN SKOR LIVE (tampilan terpisah, dirender dari data tabel)       */
    /* =================================================================================== */
    #wrapper-tabel-bypass .pj-stage { display: none; }
    #wrapper-tabel-bypass.mode-proyektor-aktif {
        position: fixed !important; inset: 0 !important; z-index: 99999 !important;
        width: 100vw !important; height: 100vh !important; padding: 0 !important;
        border-radius: 0 !important; box-shadow: none !important; overflow: hidden !important;
        background: #0a1024 !important;
    }
    #wrapper-tabel-bypass.mode-proyektor-aktif > .filter-live-container,
    #wrapper-tabel-bypass.mode-proyektor-aktif > table { display: none !important; }
    #wrapper-tabel-bypass.mode-proyektor-aktif > .pj-stage { display: flex !important; }

    .pj-stage {
        --pj-bg: #0a1024; --pj-panel: #111a38; --pj-line: #22305f; --pj-text: #eef2ff; --pj-mute: #8d9bc8;
        --pj-live: #34d399; --pj-done: #60a5fa; --pj-gold: #fbbf24; --pj-silver: #cfd8ea; --pj-bronze: #e0905a;
        --pj-warn: #fbbf24; --pj-crit: #fb7185;
        flex-direction: column; gap: 1.4em; width: 100%; height: 100%; padding: 1.5em 2.2em 1em;
        overflow-x: auto; overflow-y: hidden; color: var(--pj-text);
        font-family: 'Bahnschrift', 'Segoe UI Variable Display', 'Segoe UI', system-ui, sans-serif;
        font-size: clamp(12px, calc(0.6vw + 0.9vh), 40px);
        background: radial-gradient(70em 32em at 88% -12%, rgba(59, 91, 219, 0.32), transparent 62%), var(--pj-bg);
    }
    .pj-stage > * { min-width: 78em; flex-shrink: 0; }
    /* Elemen dengan font-size sendiri (em relatif ke font-nya) tidak boleh ikut min-width, kalau tidak halaman melebar */
    .pj-stage > .pj-empty, .pj-stage > .pj-foot { min-width: 0; }

    /* Header */
    .pj-stage .pj-head { display: flex; align-items: flex-end; justify-content: space-between; gap: 2em; }
    .pj-stage .pj-title { display: flex; align-items: center; gap: 1em; margin-bottom: .8em; }
    .pj-stage .pj-title h1 { margin: 0; padding: 0; font-size: 2.2em; font-weight: 700; line-height: 1; color: #fff; letter-spacing: .01em; }
    .pj-stage .pj-livebadge {
        display: inline-flex; align-items: center; gap: .5em; padding: .35em .85em; border-radius: 99em;
        background: rgba(52, 211, 153, .14); color: var(--pj-live); font-weight: 700; font-size: .95em;
    }
    .pj-stage .pj-livebadge i { width: .65em; height: .65em; border-radius: 50%; background: var(--pj-live); animation: pjPing 1.8s infinite; }
    @keyframes pjPing { 0% { box-shadow: 0 0 0 0 rgba(52, 211, 153, .75); } 80%, 100% { box-shadow: 0 0 0 .7em rgba(52, 211, 153, 0); } }

    .pj-stage .pj-filters { display: flex; gap: 1.6em; flex-wrap: wrap; }
    .pj-stage .pj-filters label { display: flex; align-items: center; gap: .6em; margin: 0; font-weight: 500; font-size: .95em; color: var(--pj-mute); }
    .pj-stage .pj-sel {
        min-width: 0; width: auto; max-width: 14em; padding: .4em .8em; font: inherit; font-size: 1em; color: var(--pj-text);
        background: #0f1830; border: 1px solid var(--pj-line); border-radius: .6em; outline: none; cursor: pointer; height: auto;
    }
    .pj-stage .pj-sel:focus { border-color: #5b7cfa; box-shadow: 0 0 0 .2em rgba(91, 124, 250, .25); }
    .pj-stage .pj-sel option { background: #0f1830; color: var(--pj-text); }

    .pj-stage .pj-head-right { display: flex; align-items: flex-start; gap: 1.4em; }
    .pj-stage .pj-clockbox { text-align: right; }
    .pj-stage .pj-clock { font-size: 2.8em; font-weight: 700; line-height: 1; font-variant-numeric: tabular-nums; color: #fff; }
    .pj-stage .pj-date { margin-top: .35em; color: var(--pj-mute); font-size: 1em; }
    .pj-stage .pj-exit {
        padding: .45em .95em; font: inherit; font-size: .9em; color: var(--pj-mute); background: transparent;
        border: 1px solid var(--pj-line); border-radius: .6em; cursor: pointer; transition: color .15s, border-color .15s;
    }
    .pj-stage .pj-exit:hover, .pj-stage .pj-exit:focus-visible { color: #fff; border-color: var(--pj-crit); outline: none; }

    /* Ringkasan */

    /* Kolom & baris */
    .pj-stage .pj-cols, .pj-stage .pj-row {
        display: grid; align-items: stretch; column-gap: 0;
        grid-template-columns: 5em minmax(14.6em, 2.6fr) 7.2em 9em minmax(11.6em, 1.6fr) 8.4em 5.2em 5.2em 7.4em;
    }
    /* Header memakai font-size 1em agar lebar kolom (satuan em) SAMA PERSIS dengan baris data.
       Ukuran huruf header dikecilkan pada anak elemennya saja. Padding = padding baris + border 1px + padding kanan list (.3em). */
    .pj-stage .pj-cols { box-sizing: border-box; padding: .8em calc(1.2em + 1px + .3em) .8em calc(1.5em + 1px); background: var(--pj-panel); border: 1px solid var(--pj-line); border-radius: .9em; color: var(--pj-mute); font-size: 1em; font-weight: 600; margin-top: 1em; margin-bottom: -.8em; }
    .pj-stage .pj-cols > div { font-size: 1em; letter-spacing: .02em; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .pj-stage .pj-cols > div { text-align: center; }
    /* Garis pemisah antar kolom (header & baris) */
    .pj-stage .pj-cols > div, .pj-stage .pj-row > div { padding: 0 .3em; }
    .pj-stage .pj-cols > div + div, .pj-stage .pj-row > div + div { box-shadow: inset 1px 0 0 var(--pj-line); }
    .pj-stage .pj-row > div { display: flex; align-items: center; justify-content: center; }
    .pj-stage .pj-row > .pj-name, .pj-stage .pj-row > .pj-prog { justify-content: flex-start; }
    .pj-stage .pj-cols > div:nth-child(2), .pj-stage .pj-cols > div:nth-child(5),
    .pj-stage .pj-row > .pj-name, .pj-stage .pj-row > .pj-prog { padding-left: .9em; padding-right: .9em; }
    .pj-stage .pj-mapel span { min-width: 0; max-width: 100%; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .pj-stage { user-select: none; -webkit-user-select: none; }

    .pj-stage .pj-list { flex: 1 1 0; min-height: 0; overflow-y: auto; display: flex; flex-direction: column; gap: .5em; scrollbar-width: none; -ms-overflow-style: none; padding: .3em .3em 2.6em 0;
        -webkit-mask-image: linear-gradient(to bottom, #000 calc(100% - 2.4em), transparent); mask-image: linear-gradient(to bottom, #000 calc(100% - 2.4em), transparent); }
    .pj-stage .pj-list::-webkit-scrollbar { display: none; width: 0; height: 0; }
    .pj-stage .pj-empty { flex: 1 1 0; display: none; align-items: center; justify-content: center; text-align: center; color: var(--pj-mute); font-size: 1.5em; line-height: 1.5; }

    .pj-stage .pj-row {
        position: relative; flex: 0 0 auto; padding: .75em 1.2em .75em 1.5em;
        background: var(--pj-panel); border: 1px solid var(--pj-line); border-radius: .9em; --stripe: var(--pj-done);
    }
    .pj-stage .pj-row::before { content: ''; position: absolute; left: 0; top: .6em; bottom: .6em; width: .3em; border-radius: 0 .3em .3em 0; background: var(--stripe); }
    .pj-stage .pj-row.is-active { --stripe: var(--pj-live); }
    .pj-stage .pj-row.is-done { --stripe: var(--pj-done); }
    .pj-stage .pj-row.rank-1 { border-color: rgba(251, 191, 36, .6); background: linear-gradient(90deg, rgba(251, 191, 36, .14), var(--pj-panel) 40%); }
    .pj-stage .pj-row.rank-2 { border-color: rgba(207, 216, 234, .45); background: linear-gradient(90deg, rgba(207, 216, 234, .10), var(--pj-panel) 38%); }
    .pj-stage .pj-row.rank-3 { border-color: rgba(224, 144, 90, .5); background: linear-gradient(90deg, rgba(224, 144, 90, .12), var(--pj-panel) 38%); }

    .pj-stage .pj-rank { text-align: center; }
    .pj-stage .pj-rank span {
        display: inline-grid; place-items: center; width: 2.2em; height: 2.2em; border-radius: 50%;
        font-size: 1.1em; font-weight: 800; font-variant-numeric: tabular-nums; color: var(--pj-mute);
    }
    .pj-stage .rank-1 .pj-rank span { background: var(--pj-gold); color: #3a2a00; }
    .pj-stage .rank-2 .pj-rank span { background: var(--pj-silver); color: #1d2740; }
    .pj-stage .rank-3 .pj-rank span { background: var(--pj-bronze); color: #2f1606; }

    .pj-stage .pj-name { display: flex; align-items: center; gap: .8em; min-width: 0; }
    .pj-stage .pj-name img { width: 2.7em; height: 2.7em; flex: 0 0 auto; border-radius: 50%; object-fit: cover; background: #1b2650; border: 2px solid #2b3b78; }
    .pj-stage .pj-nm { font-size: 1.35em; font-weight: 600; color: #fff; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .pj-stage .pj-kelas { text-align: center; font-size: 1.15em; font-weight: 600; }
    .pj-stage .pj-mapel { text-align: center; font-size: 1.15em; font-weight: 700; color: #7dd3fc; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }

    .pj-stage .pj-prog { display: flex; align-items: center; gap: .8em; }
    .pj-stage .pj-bar { flex: 1; height: .95em; border-radius: 1em; background: #1c2954; overflow: hidden; }
    .pj-stage .pj-bar i { display: block; position: relative; height: 100%; width: 0; overflow: hidden; border-radius: 1em; background: linear-gradient(90deg, #3b82f6, #22d3ee 55%, #34d399); transition: width 1.1s cubic-bezier(.2, .8, .2, 1); }
    .pj-stage .is-active .pj-bar i::after { content: ''; position: absolute; inset: 0; background: linear-gradient(100deg, transparent 30%, rgba(255, 255, 255, .5) 50%, transparent 70%); transform: translateX(-100%); animation: pjShine 2.6s ease-in-out infinite; }
    @keyframes pjShine { 0% { transform: translateX(-100%); } 55%, 100% { transform: translateX(100%); } }
    .pj-stage .pj-prog b { width: 3.4em; text-align: right; font-size: 1.1em; font-weight: 700; font-variant-numeric: tabular-nums; }

    .pj-stage .pj-row > div { min-width: 0; }
    .pj-stage .pj-time { text-align: center; font-size: 1.5em; font-weight: 700; font-variant-numeric: tabular-nums; color: #e8fff6; white-space: nowrap; }
    .pj-stage .pj-time.warn { color: var(--pj-warn); }
    .pj-stage .pj-time.crit { color: var(--pj-crit); animation: pjBlink 1s steps(2, start) infinite; }
    .pj-stage .pj-time.end { font-size: 1.1em; font-weight: 600; color: var(--pj-done); }
    .pj-stage .pj-time.over { font-size: 1.1em; font-weight: 600; color: var(--pj-crit); }
    @keyframes pjBlink { 50% { opacity: .35; } }

    .pj-stage .pj-num { text-align: center; font-size: 1.45em; font-weight: 700; font-variant-numeric: tabular-nums; }
    .pj-stage .pj-num.ok { color: #6ee7b7; }
    .pj-stage .pj-num.bad { color: #fda4af; }
    .pj-stage .pj-skor { text-align: center; font-size: 2.1em; font-weight: 800; line-height: 1; font-variant-numeric: tabular-nums; }
    .pj-stage .pj-skor.hi { color: #34d399; }
    .pj-stage .pj-skor.mid { color: var(--pj-gold); }
    .pj-stage .pj-skor.lo { color: var(--pj-crit); }

    /* Animasi: masuk (sekali saat dibuka) dan sorot saat data berubah */
    .pj-stage .pj-row.pj-enter { animation: pjIn .6s ease-out backwards; }
    @keyframes pjIn { from { opacity: 0; transform: translateY(.9em); } }
    .pj-stage .pj-row.pj-flash { animation: pjFlash 1.8s ease-out; }
    @keyframes pjFlash {
        0% { box-shadow: 0 0 0 .2em rgba(125, 211, 252, .9), 0 0 2.4em rgba(125, 211, 252, .5); }
        100% { box-shadow: 0 0 0 0 rgba(125, 211, 252, 0), 0 0 0 rgba(125, 211, 252, 0); }
    }

    .pj-stage .pj-foot { display: flex; justify-content: space-between; color: var(--pj-mute); font-size: .85em; }

    @media (prefers-reduced-motion: reduce) {
        .pj-stage *, .pj-stage *::before, .pj-stage *::after { animation: none !important; transition: none !important; }
    }


    /* MODE MALAM (otomatis): aktif saat script mendeteksi latar halaman gelap */
    #wrapper-tabel-bypass[data-malam="1"] { background:transparent !important; box-shadow:none !important; color:#e2e8f0 !important; }
    #wrapper-tabel-bypass[data-malam="1"] .filter-live-container { background-color:#1e293b !important; border-color:#334155 !important; }
    #wrapper-tabel-bypass[data-malam="1"] .filter-live-box label, #wrapper-tabel-bypass[data-malam="1"] .login-ctrl-title, #wrapper-tabel-bypass[data-malam="1"] .login-ctrl-title i { color:#cbd5e1 !important; }
    #wrapper-tabel-bypass[data-malam="1"] .login-ctrl-hint { color:#94a3b8 !important; }
    #wrapper-tabel-bypass[data-malam="1"] .select-live-dropdown { background-color:#0f172a !important; color:#f1f5f9 !important; border-color:#475569 !important; }
    #wrapper-tabel-bypass[data-malam="1"] .select-live-dropdown option { background-color:#0f172a; color:#f1f5f9; }
    #wrapper-tabel-bypass[data-malam="1"] table.table-premium-live thead th, #wrapper-tabel-bypass[data-malam="1"] table.table-premium-live th { background:#1e293b !important; background-image:none !important; color:#f1f5f9 !important; border-bottom:1px solid #334155 !important; box-shadow:none !important; text-shadow:none !important; }
    #wrapper-tabel-bypass[data-malam="1"] table.table-premium-live th * { color:#f1f5f9 !important; }
    #wrapper-tabel-bypass[data-malam="1"] table.table-premium-live tbody tr { border-bottom:1px solid #1e293b !important; color:#e2e8f0 !important; }
    #wrapper-tabel-bypass[data-malam="1"] table.table-premium-live tbody tr td { color:#e2e8f0 !important; }
    #wrapper-tabel-bypass[data-malam="1"] .container-nama-center span { color:#f8fafc !important; }
    #wrapper-tabel-bypass[data-malam="1"] .txt-kelas { color:#cbd5e1 !important; }
    #wrapper-tabel-bypass[data-malam="1"] .txt-mapel { color:#38bdf8 !important; }
    #wrapper-tabel-bypass[data-malam="1"] .txt-count { color:#f1f5f9 !important; }
    #wrapper-tabel-bypass[data-malam="1"] .nilai-live-bold { color:#4ade80 !important; }
    #wrapper-tabel-bypass[data-malam="1"] .nilai-live-selesai { color:#60a5fa !important; }
    #wrapper-tabel-bypass[data-malam="1"] .progress-lbl-text { color:#f8fafc !important; }
    #wrapper-tabel-bypass[data-malam="1"] .progress-lbl-start { color:#94a3b8 !important; }
    #wrapper-tabel-bypass[data-malam="1"] .progress-bar-bg { background-color:#334155 !important; }
    #wrapper-tabel-bypass[data-malam="1"] .avatar-image-box { background-color:#1e293b !important; border-color:#475569 !important; }
    #wrapper-tabel-bypass[data-malam="1"] .countdown-render { color:#f1f5f9 !important; }
    #wrapper-tabel-bypass[data-malam="1"] .countdown-timer { color:#f87171 !important; }
    #wrapper-tabel-bypass[data-malam="1"] .countdown-finished { color:#60a5fa !important; }
    #wrapper-tabel-bypass[data-malam="1"] .countdown-jeda { color:#fbbf24 !important; }
    #wrapper-tabel-bypass[data-malam="1"] .badge-status-active, #wrapper-tabel-bypass[data-malam="1"] .pill-login.pill-on { background-color:rgba(34,197,94,.18) !important; color:#86efac !important; }
    #wrapper-tabel-bypass[data-malam="1"] .badge-status-jeda, #wrapper-tabel-bypass[data-malam="1"] .pill-login.pill-mix { background-color:rgba(245,158,11,.20) !important; color:#fcd34d !important; }
    #wrapper-tabel-bypass[data-malam="1"] .badge-status-completed { background-color:rgba(59,130,246,.22) !important; color:#93c5fd !important; }
    #wrapper-tabel-bypass[data-malam="1"] .pill-login.pill-off { background-color:rgba(239,68,68,.20) !important; color:#fca5a5 !important; }
    #wrapper-tabel-bypass[data-malam="1"] .center-btn-group .btn-default { background:#1e293b !important; color:#e2e8f0 !important; border-color:#475569 !important; }
    #wrapper-tabel-bypass[data-malam="1"] #body-tabel-live > tr:only-child > td { color:#94a3b8 !important; }
    /* HEMAT CPU: tanpa animasi tak berujung dan tanpa filter bayangan pada ikon */
    #wrapper-tabel-bypass *, #wrapper-tabel-bypass *::before, #wrapper-tabel-bypass *::after { animation: none !important; }
    #wrapper-tabel-bypass .pi, #wrapper-tabel-bypass svg { filter: none !important; }
</style>

<?php
// Daftar kelas + status login siswa (untuk tombol Aktif/Nonaktif).
// Hanya tampil jika kolom login_aktif sudah dibuat di master_kelas.
$daftar_login_kelas = [];
if ($CI->db->table_exists('master_kelas') && $CI->db->field_exists('login_aktif', 'master_kelas')) {
    $daftar_login_kelas = $CI->db->query("SELECT id_kelas, nama_kelas, login_aktif FROM master_kelas ORDER BY nama_kelas")->result_array();
}
?>
<div id="wrapper-tabel-bypass">
    <div class="filter-live-container">
        <div class="filter-live-box">
            <label for="filter-kelas">Kelas:</label>
            <select id="filter-kelas" class="select-live-dropdown">
                <option value="">-- Semua Kelas --</option>
                <?php foreach ($list_kelas_aktif as $kls) : ?>
                    <option value="<?= htmlspecialchars($kls) ?>"><?= htmlspecialchars($kls) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="filter-live-box">
            <label for="filter-mapel">Mapel:</label>
            <select id="filter-mapel" class="select-live-dropdown">
                <option value="">-- Semua Mapel --</option>
                <?php foreach ($list_mapel_aktif as $mp) : ?>
                    <option value="<?= htmlspecialchars($mp) ?>"><?= htmlspecialchars($mp) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <svg width="0" height="0" style="position:absolute" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg"><defs><linearGradient id="pi-white" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#ffffff"/><stop offset="1" stop-color="#e2e8f0"/></linearGradient><linearGradient id="pi-silver" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#ffffff"/><stop offset=".5" stop-color="#cbd5e1"/><stop offset="1" stop-color="#64748b"/></linearGradient><linearGradient id="pi-gold" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#fde68a"/><stop offset=".5" stop-color="#f59e0b"/><stop offset="1" stop-color="#b45309"/></linearGradient><linearGradient id="pi-pink" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#fbcfe8"/><stop offset="1" stop-color="#ec4899"/></linearGradient><linearGradient id="pi-iris" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#93c5fd"/><stop offset=".5" stop-color="#2563eb"/><stop offset="1" stop-color="#1e3a8a"/></linearGradient><linearGradient id="pi-screen" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#38bdf8"/><stop offset=".6" stop-color="#2563eb"/><stop offset="1" stop-color="#1e1b4b"/></linearGradient></defs><symbol id="pi-trash" viewBox="0 0 32 32"><path d="M12.3 7.2V5.8A1.8 1.8 0 0 1 14.1 4h3.8a1.8 1.8 0 0 1 1.8 1.8v1.4" fill="none" stroke="url(#pi-silver)" stroke-width="2.2" stroke-linecap="round"/><rect x="5.5" y="7" width="21" height="4" rx="1.8" fill="url(#pi-silver)" stroke="#450a0a" stroke-opacity=".35" stroke-width=".8"/><path d="M7.8 12h16.4l-1.3 14.6a2.6 2.6 0 0 1-2.6 2.4H11.7a2.6 2.6 0 0 1-2.6-2.4z" fill="url(#pi-white)" stroke="#450a0a" stroke-opacity=".4" stroke-width=".8"/><path d="M12.6 15.5v10M16 15.5v10M19.4 15.5v10" stroke="#b91c1c" stroke-opacity=".7" stroke-width="1.8" stroke-linecap="round"/></symbol><symbol id="pi-tv" viewBox="0 0 32 32"><rect x="2.5" y="4.5" width="27" height="18" rx="3" fill="url(#pi-silver)" stroke="#020617" stroke-opacity=".45" stroke-width=".8"/><rect x="4.6" y="6.6" width="22.8" height="13.8" rx="1.7" fill="url(#pi-screen)"/><path d="M4.6 8.3a1.7 1.7 0 0 1 1.7-1.7H17L9 20.4H6.3a1.7 1.7 0 0 1-1.7-1.7z" fill="#ffffff" fill-opacity=".2"/><path d="M13.6 10.6v6.2l5.6-3.1z" fill="#ffffff"/><path d="M13 22.5h6l1.2 3.6h-8.4z" fill="url(#pi-silver)"/><rect x="8.5" y="26" width="15" height="2.6" rx="1.3" fill="url(#pi-silver)" stroke="#020617" stroke-opacity=".35" stroke-width=".7"/></symbol><symbol id="pi-lock" viewBox="0 0 32 32"><path d="M10.5 14V10a5.5 5.5 0 0 1 11 0V14" fill="none" stroke="#0f172a" stroke-opacity=".3" stroke-width="4.2" stroke-linecap="round"/><path d="M10.5 14V10a5.5 5.5 0 0 1 11 0V14" fill="none" stroke="url(#pi-silver)" stroke-width="3" stroke-linecap="round"/><rect x="5" y="14" width="22" height="15" rx="3.4" fill="url(#pi-gold)" stroke="#78350f" stroke-opacity=".55" stroke-width=".9"/><rect x="5.9" y="14.9" width="20.2" height="5" rx="2.5" fill="#ffffff" fill-opacity=".45"/><circle cx="16" cy="21" r="2.4" fill="#78350f"/><path d="M14.9 22.2h2.2l.6 4.2h-3.4z" fill="#78350f"/></symbol><symbol id="pi-pencil" viewBox="0 0 32 32"><g transform="rotate(135 16 16)"><rect x="3" y="12.3" width="5" height="7.4" rx="1.6" fill="url(#pi-pink)" stroke="#831843" stroke-opacity=".45" stroke-width=".7"/><rect x="8" y="12.3" width="3.6" height="7.4" fill="url(#pi-silver)" stroke="#334155" stroke-opacity=".5" stroke-width=".7"/><rect x="11.6" y="12.3" width="11.6" height="7.4" fill="url(#pi-gold)" stroke="#78350f" stroke-opacity=".55" stroke-width=".7"/><rect x="11.6" y="13" width="11.6" height="2" fill="#ffffff" fill-opacity=".45"/><path d="M23.2 12.3L30 16l-6.8 3.7z" fill="#fde7c3" stroke="#92400e" stroke-opacity=".5" stroke-width=".7" stroke-linejoin="round"/><path d="M27.6 14.9L30 16l-2.4 1.1z" fill="#1e293b"/></g></symbol><symbol id="pi-eye" viewBox="0 0 32 32"><path d="M2 16C6 9.5 10.5 7 16 7s10 2.5 14 9c-4 6.5-8.5 9-14 9S6 22.5 2 16z" fill="url(#pi-white)" stroke="#1e3a8a" stroke-opacity=".5" stroke-width=".9" stroke-linejoin="round"/><circle cx="16" cy="16" r="6" fill="url(#pi-iris)" stroke="#172554" stroke-opacity=".6" stroke-width=".8"/><circle cx="16" cy="16" r="2.7" fill="#0f172a"/><circle cx="14" cy="13.9" r="1.5" fill="#ffffff"/></symbol><symbol id="pi-signout" viewBox="0 0 32 32"><rect x="3.5" y="3.5" width="15" height="25" rx="2.6" fill="url(#pi-white)" stroke="#78350f" stroke-opacity=".5" stroke-width=".9"/><rect x="5.5" y="5.5" width="11" height="21" rx="1.6" fill="#fde68a" fill-opacity=".35"/><circle cx="14" cy="16" r="1.3" fill="url(#pi-gold)" stroke="#78350f" stroke-opacity=".6" stroke-width=".5"/><path d="M14.5 16h13.5M22.5 10.5l5.5 5.5-5.5 5.5" fill="none" stroke="#78350f" stroke-opacity=".55" stroke-width="5.2" stroke-linecap="round" stroke-linejoin="round"/><path d="M14.5 16h13.5M22.5 10.5l5.5 5.5-5.5 5.5" fill="none" stroke="#ffffff" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/></symbol><symbol id="pi-check" viewBox="0 0 32 32"><circle cx="16" cy="16" r="12.5" fill="url(#pi-white)" stroke="#052e16" stroke-opacity=".4" stroke-width=".9"/><path d="M9.8 16.6l4.3 4.4 8.1-9.3" fill="none" stroke="#15803d" stroke-width="3.4" stroke-linecap="round" stroke-linejoin="round"/></symbol></svg>
        <button type="button" id="btn-hapus-ujian" class="btn-hapus-ujian" title="Hapus data ujian untuk Kelas dan Mapel yang dipilih" aria-label="Hapus data ujian kelas dan mapel yang dipilih"><svg class="pi" viewBox="0 0 32 32" aria-hidden="true" focusable="false"><use href="#pi-trash"/></svg></button>

        <button type="button" id="btn-bersih-layar" class="btn-bersih-layar" title="Bersihkan layar: kosongkan daftar siswa di layar (nilai &amp; data siswa TIDAK dihapus)" aria-label="Bersihkan layar"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#ffffff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m7 21-4.3-4.3c-1-1-1-2.5 0-3.4l9.6-9.6c1-1 2.5-1 3.4 0l5.6 5.6c1 1 1 2.5 0 3.4L13 21"/><path d="M22 21H7"/><path d="m5 11 9 9"/></svg></button>
        <button type="button" id="btn-tampil-lagi" class="btn-tampil-lagi" title="Tampilkan kembali siswa yang tadi dibersihkan dari layar" aria-label="Tampilkan kembali"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#ffffff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7z"/><circle cx="12" cy="12" r="3"/></svg><span id="jml-bersih-teks">Tampilkan</span></button>

        <button type="button" id="btn-trigger-proyektor" class="btn-proyektor-live" title="Mode Proyektor" aria-label="Mode Proyektor">
            <svg class="pi" viewBox="0 0 32 32" aria-hidden="true" focusable="false"><use href="#pi-tv"/></svg> <span id="text-btn-proyektor" style="position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;">Mode Proyektor</span>
        </button>
        <button type="button" id="btn-export-nilai" class="btn-export-nilai-live" title="Export Nilai" aria-label="Export Nilai">
            <svg class="icon-export-premium" viewBox="0 0 32 32" width="26" height="26" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false"><defs><linearGradient id="xpSheet" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#ffffff"/><stop offset="1" stop-color="#d1fae5"/></linearGradient><linearGradient id="xpTile" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#34d399"/><stop offset="0.5" stop-color="#059669"/><stop offset="1" stop-color="#064e3b"/></linearGradient><linearGradient id="xpGold" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#fde68a"/><stop offset="0.5" stop-color="#f59e0b"/><stop offset="1" stop-color="#b45309"/></linearGradient></defs><path d="M11 2.5h12.2L29.5 9v18.5a2 2 0 0 1-2 2H11a2 2 0 0 1-2-2v-23a2 2 0 0 1 2-2z" fill="url(#xpSheet)" stroke="#065f46" stroke-opacity=".35" stroke-width=".8"/><path d="M23.2 2.5V7a2 2 0 0 0 2 2h4.3z" fill="#6ee7b7" stroke="#065f46" stroke-opacity=".35" stroke-width=".8" stroke-linejoin="round"/><g stroke="#059669" stroke-opacity=".55" stroke-width="1" stroke-linecap="round"><path d="M18 13h8.5M18 17h8.5M18 21h4"/><path d="M21.5 11v5"/></g><rect x="1.5" y="9.5" width="16" height="16" rx="3.4" fill="url(#xpTile)" stroke="#022c22" stroke-opacity=".45" stroke-width=".8"/><rect x="2.3" y="10.3" width="14.4" height="7" rx="2.7" fill="#ffffff" fill-opacity=".16"/><path d="M6.2 14.3l6.6 6.9M12.8 14.3l-6.6 6.9" stroke="#ffffff" stroke-width="2.3" stroke-linecap="round" fill="none"/><circle cx="25.5" cy="25.5" r="6" fill="url(#xpGold)" stroke="#ffffff" stroke-width="1.4"/><path d="M25.5 22.4v6M23.1 26.3l2.4 2.5 2.4-2.5" stroke="#ffffff" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" fill="none"/></svg> <span style="position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;">Export Nilai</span>
        </button>

        <?php if (!empty($daftar_login_kelas)) : ?>
        <div class="login-ctrl-bar">
            <div class="login-ctrl-title"><svg class="pi pi-title" viewBox="0 0 32 32" aria-hidden="true" focusable="false"><use href="#pi-lock"/></svg> Login Siswa</div>
            <select id="login-kelas" class="select-live-dropdown">
                <option value="semua" data-nama="SEMUA KELAS">Semua Kelas</option>
                <?php foreach ($daftar_login_kelas as $k) : ?>
                    <option value="<?= (int)$k['id_kelas'] ?>" data-nama="<?= htmlspecialchars($k['nama_kelas']) ?>" data-aktif="<?= (int)$k['login_aktif'] ?>"><?= htmlspecialchars($k['nama_kelas']) ?></option>
                <?php endforeach; ?>
            </select>
            <span id="login-status-pill" class="pill-login pill-on">Aktif</span>
            <button type="button" id="btn-login-on" class="btn-login-on" title="Aktifkan login siswa" aria-label="Aktifkan login siswa"><svg class="icon-login-premium" viewBox="0 0 32 32" width="26" height="26" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false"><defs><linearGradient id="lkSilver-on" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#ffffff"/><stop offset=".5" stop-color="#cbd5e1"/><stop offset="1" stop-color="#64748b"/></linearGradient><linearGradient id="lkBodyOn" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#ffffff"/><stop offset="1" stop-color="#bbf7d0"/></linearGradient><linearGradient id="lkBadgeOn" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#4ade80"/><stop offset=".55" stop-color="#15803d"/><stop offset="1" stop-color="#052e16"/></linearGradient></defs><path d="M10 14V8.5a6 6 0 0 1 12 0V10" fill="none" stroke="#0f172a" stroke-opacity=".35" stroke-width="4.2" stroke-linecap="round"/><path d="M10 14V8.5a6 6 0 0 1 12 0V10" fill="none" stroke="url(#lkSilver-on)" stroke-width="3" stroke-linecap="round"/><rect x="4.5" y="14" width="23" height="15" rx="3.6" fill="url(#lkBodyOn)" stroke="#14532d" stroke-opacity=".5" stroke-width=".9"/><rect x="5.4" y="14.9" width="21.2" height="5" rx="2.6" fill="#ffffff" fill-opacity=".55"/><circle cx="16" cy="21" r="2.4" fill="#14532d"/><path d="M14.9 22.2h2.2l.6 4.2h-3.4z" fill="#14532d"/><circle cx="25.5" cy="26" r="5.8" fill="url(#lkBadgeOn)" stroke="#ffffff" stroke-width="1.4"/><path d="M22.9 26.2l2 2 3.3-3.9" stroke="#ffffff" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" fill="none"/></svg></button>
            <button type="button" id="btn-login-off" class="btn-login-off" title="Nonaktifkan login siswa" aria-label="Nonaktifkan login siswa"><svg class="icon-login-premium" viewBox="0 0 32 32" width="26" height="26" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false"><defs><linearGradient id="lkSilver-off" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#ffffff"/><stop offset=".5" stop-color="#cbd5e1"/><stop offset="1" stop-color="#64748b"/></linearGradient><linearGradient id="lkBodyOff" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#ffffff"/><stop offset="1" stop-color="#fecaca"/></linearGradient><linearGradient id="lkBadgeOff" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#f87171"/><stop offset=".55" stop-color="#b91c1c"/><stop offset="1" stop-color="#450a0a"/></linearGradient></defs><path d="M10 14v-3.5a6 6 0 0 1 12 0V14" fill="none" stroke="#0f172a" stroke-opacity=".35" stroke-width="4.2" stroke-linecap="round"/><path d="M10 14v-3.5a6 6 0 0 1 12 0V14" fill="none" stroke="url(#lkSilver-off)" stroke-width="3" stroke-linecap="round"/><rect x="4.5" y="14" width="23" height="15" rx="3.6" fill="url(#lkBodyOff)" stroke="#7f1d1d" stroke-opacity=".5" stroke-width=".9"/><rect x="5.4" y="14.9" width="21.2" height="5" rx="2.6" fill="#ffffff" fill-opacity=".55"/><circle cx="16" cy="21" r="2.4" fill="#7f1d1d"/><path d="M14.9 22.2h2.2l.6 4.2h-3.4z" fill="#7f1d1d"/><circle cx="25.5" cy="26" r="5.8" fill="url(#lkBadgeOff)" stroke="#ffffff" stroke-width="1.4"/><path d="M23.4 23.9l4.2 4.2M27.6 23.9l-4.2 4.2" stroke="#ffffff" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" fill="none"/></svg></button>
            <span class="login-ctrl-hint">Nonaktifkan sebelum ujian dimulai, aktifkan saat siswa boleh masuk.</span>
        </div>
        <?php endif; ?>
    </div>

    <table class="table-premium-live" id="tabel-live-utama">
        <thead>
            <tr>
                <th style="width: 60px;" class="kolom-nomor-header">NO</th>
                <th>NAMA</th>
                <th style="width: 110px;">KELAS</th>
                <th style="width: 110px;">MAPEL</th>
                <th style="width: 130px;">SISA WAKTU</th> 
                <th style="width: 210px;">PROGRESS</th>
                <th style="width: 90px;">BENAR</th>
                <th style="width: 90px;">SALAH</th>
                <th style="width: 90px;">SCORE</th>
                <th style="width: 130px;">STATUS</th>
                <th style="width: 185px;" class="kolom-aksi-header">AKSI</th>
            </tr>
        </thead>
        <tbody id="body-tabel-live">
            <?php $CI->load->view('live_tabel_rows', ['data_siswa' => $data_siswa]); ?>
        </tbody>
    </table>

    <div class="pj-stage" id="pj-stage">
        <header class="pj-head">
            <div class="pj-head-left">
                <div class="pj-title">
                    <span class="pj-livebadge"><i></i>Langsung</span>
                </div>
                <div class="pj-filters">
                    <label>Kelas <select id="pj-kelas" class="pj-sel"></select></label>
                    <label>Mapel <select id="pj-mapel" class="pj-sel"></select></label>
                </div>
            </div>
            <div class="pj-head-right">
                <div class="pj-clockbox">
                    <div class="pj-clock" id="pj-clock">00:00:00</div>
                    <div class="pj-date" id="pj-date"></div>
                </div>
                <button type="button" id="pj-exit" class="pj-exit">Keluar (Esc)</button>
            </div>
        </header>

        <div class="pj-cols">
            <div>No</div><div>Nama</div><div>Kelas</div><div>Mapel</div><div>Progres</div>
            <div>Sisa waktu</div><div>Benar</div><div>Salah</div><div>Skor</div>
        </div>

        <div class="pj-list" id="pj-list"></div>
        <div class="pj-empty" id="pj-empty">Belum ada peserta yang mengerjakan ujian.<br>Data muncul otomatis saat siswa mulai.</div>

        <footer class="pj-foot">
            <span id="pj-foot-sync">Diperbarui otomatis</span>
            <span>Daftar bergulir otomatis jika peserta banyak</span>
        </footer>
    </div>
</div>

<script type="text/javascript">
$(document).ready(function() {
    var INTERVAL_POLL      = 8000;   // jeda normal (ms) antar pembaruan, dihitung SETELAH pembaruan sebelumnya selesai
    var INTERVAL_IDLE      = 15000;  // jeda bila data sudah 3x berturut-turut tidak berubah (mis. belum ada ujian)
    var INTERVAL_PROYEKTOR = 5000;   // Mode Proyektor perlu data lebih segar
    var sedangFetch = false;
    var tanpaPerubahan = 0;
    var htmlTerakhir = null;         // isi balasan terakhir: bila sama persis, tidak perlu diurai ulang
    var cacheCountdown = null;       // daftar {tr, el, n}: hitung mundur tidak perlu mencari elemen lagi tiap detik
    var hasOwn = Object.prototype.hasOwnProperty;

    function modeProyektorAktif() {
        var w = document.getElementById('wrapper-tabel-bypass');
        return !!(w && w.classList.contains('mode-proyektor-aktif'));
    }

    function eksekusiFilterGabungan() {
        var kelasTerpilih = $('#filter-kelas').val() || '';
        var mapelTerpilih = $('#filter-mapel').val() || '';
        var baris = document.querySelectorAll('#body-tabel-live tr');

        for (var i = 0; i < baris.length; i++) {
            var tr = baris[i];
            var cocokKelas = (kelasTerpilih === '' || tr.getAttribute('data-kelas') === kelasTerpilih);
            var cocokMapel = (mapelTerpilih === '' || tr.getAttribute('data-mapel') === mapelTerpilih);
            var dibersihkan = !!(window.LiveBersih && window.LiveBersih.has(tr.getAttribute('data-id')));
            var tampil = (cocokKelas && cocokMapel && !dibersihkan) ? '' : 'none';
            if (tr.style.display !== tampil) { tr.style.display = tampil; }
        }
        if (window.LiveBersih) { window.LiveBersih.updateUI(); }
    }

    function bangunCacheCountdown() {
        var tbody = document.getElementById('body-tabel-live');
        var baris = document.querySelectorAll('#body-tabel-live tr[data-id]');
        cacheCountdown = [];
        cacheCountdown.n = tbody ? tbody.childElementCount : 0;
        for (var i = 0; i < baris.length; i++) {
            var el = baris[i].querySelector('.countdown-render');
            if (el) { cacheCountdown.push({ tr: baris[i], el: el }); }
        }
    }

    function jalankanCountdownSiswa(ulang) {
        // Tab tidak terlihat: tidak ada yang perlu digambar (kecuali Mode Proyektor)
        if (document.hidden && !modeProyektorAktif()) { return; }

        var tbody = document.getElementById('body-tabel-live');
        if (cacheCountdown === null || (tbody && cacheCountdown.n !== tbody.childElementCount)) { bangunCacheCountdown(); }

        var sekarang = Math.floor(Date.now() / 1000);

        for (var i = 0; i < cacheCountdown.length; i++) {
            var tr = cacheCountdown[i].tr, el = cacheCountdown[i].el;
            // Baris/sel diganti atau dihapus oleh skrip lain: susun ulang daftar lalu coba sekali lagi
            if (!tr.isConnected || !el.isConnected) {
                cacheCountdown = null;
                if (!ulang) { jalankanCountdownSiswa(true); }
                return;
            }
            if (tr.style.display === 'none') { continue; }

            // Struktur HTML dibuat sekali; tiap detik hanya teksnya yang diganti (nodeValue).
            // Mengganti innerHTML tiap detik memicu pengamat DOM milik Tailwind CDN dan membuat CPU tinggi.
            var kunci, teks, jedaFlag = false;
            if (tr.getAttribute('data-status') === 'selesai') {
                kunci = 'f'; teks = 'Selesai';
            } else {
                var tsSelesai = parseInt(tr.getAttribute('data-selesai'), 10) || 0;
                if (!tsSelesai) {
                    kunci = 'f'; teks = '--:--';
                } else {
                    var tsJeda = parseInt(tr.getAttribute('data-jeda'), 10) || 0;
                    var sisaDetik = tsSelesai - (tsJeda > 0 ? tsJeda : sekarang);
                    if (sisaDetik > 0) {
                        var jam = Math.floor(sisaDetik / 3600);
                        var menit = Math.floor((sisaDetik % 3600) / 60);
                        var detik = sisaDetik % 60;
                        teks = (jam > 0 ? (jam < 10 ? '0' + jam : jam) + ':' : '') + (menit < 10 ? '0' + menit : menit) + ':' + (detik < 10 ? '0' + detik : detik);
                        jedaFlag = tsJeda > 0;
                        kunci = jedaFlag ? 'tj' : 't';
                    } else {
                        kunci = 'h'; teks = 'Waktu Habis';
                    }
                }
            }
            if (el.__kunci !== kunci) {
                var htmlAwal;
                if (kunci === 'f') { htmlAwal = '<span class="countdown-finished"></span>'; }
                else if (kunci === 'h') { htmlAwal = '<span class="countdown-finished" style="color: #ef4444; font-weight:bold;"></span>'; }
                else { htmlAwal = '<span class="countdown-timer"></span>' + (kunci === 'tj' ? '<span class="countdown-jeda">&#9208; jeda</span>' : ''); }
                el.innerHTML = htmlAwal;
                el.__kunci = kunci; el.__teks = null;
                el.__node = document.createTextNode('');
                el.firstChild.appendChild(el.__node);
            }
            if (el.__teks !== teks) { el.__node.nodeValue = teks; el.__teks = teks; }
        }
    }

    $(document).on('change', '#filter-kelas, #filter-mapel', function() {
        eksekusiFilterGabungan();
        jalankanCountdownSiswa();
    });

    if (window.liveTimerInterval) { clearInterval(window.liveTimerInterval); }
    window.liveTimerInterval = setInterval(jalankanCountdownSiswa, 1000);
    jalankanCountdownSiswa();

    // ---------------------------------------------------------------------------------
    // PEMBARUAN OTOMATIS TABEL
    // - Memakai ?tabel_saja=1 (controller hanya merender tabel, bukan seluruh dashboard).
    // - setTimeout berantai: permintaan berikutnya baru dijadwalkan setelah yang sebelumnya
    //   selesai, jadi permintaan tidak pernah menumpuk walau server sedang lambat.
    // - Jeda otomatis melebar (INTERVAL_IDLE) bila data tidak berubah, dan kembali normal saat ada perubahan.
    // - Balasan yang isinya sama persis dengan sebelumnya tidak diurai sama sekali.
    // - Hanya baris yang BERUBAH (data-hash beda) yang dibuat ulang; baris lain dibiarkan apa adanya,
    //   jadi tidak ada ratusan elemen dibongkar-pasang tiap pembaruan.
    // - Ditunda saat tab tidak terlihat (kecuali Mode Proyektor).
    // ---------------------------------------------------------------------------------
    function intervalBerikut() {
        if (document.hidden && !modeProyektorAktif()) { return INTERVAL_IDLE; }
        if (modeProyektorAktif()) { return INTERVAL_PROYEKTOR; }
        return tanpaPerubahan >= 3 ? INTERVAL_IDLE : INTERVAL_POLL;
    }

    function jadwalkanPoll(ms) {
        if (window.liveSmartTimeout) { clearTimeout(window.liveSmartTimeout); }
        window.liveSmartTimeout = setTimeout(pollTabel, ms || intervalBerikut());
    }

    // Mengembalikan true bila isi tabel benar-benar berubah
    function prosesRespon(responHtml) {
        if (window.PJ) { window.PJ.touch(); }

        var teks = String(responHtml);
        if (teks === htmlTerakhir) { return false; }

        // DOMParser: skrip tidak dijalankan, gambar tidak dimuat
        var doc = new DOMParser().parseFromString(teks, 'text/html');
        var tbodyBaru = doc.getElementById('body-tabel-live');
        var tbodyLama = document.getElementById('body-tabel-live');
        if (!tbodyBaru || !tbodyLama) { return false; }   // mis. sesi habis -> halaman login: abaikan
        htmlTerakhir = teks;

        var i, lama = {}, kosongLama = null, anakLama = tbodyLama.children;
        for (i = 0; i < anakLama.length; i++) {
            var idL = anakLama[i].getAttribute('data-id');
            if (idL === null) { if (!kosongLama) { kosongLama = anakLama[i]; } }
            else if (!hasOwn.call(lama, idL)) { lama[idL] = anakLama[i]; }
        }

        var anakBaru = tbodyBaru.children, urutan = [], dipakai = {}, kosongDipakai = false, berubah = false;
        for (i = 0; i < anakBaru.length; i++) {
            var nb = anakBaru[i], idB = nb.getAttribute('data-id'), node = null;
            if (idB === null) {
                // baris pesan "belum ada data": pakai yang lama bila tulisannya sama
                if (kosongLama && !kosongDipakai && kosongLama.textContent.trim() === nb.textContent.trim()) {
                    node = kosongLama; kosongDipakai = true;
                }
            } else if (hasOwn.call(lama, idB) && !hasOwn.call(dipakai, idB) &&
                       lama[idB].getAttribute('data-hash') === nb.getAttribute('data-hash')) {
                node = lama[idB]; dipakai[idB] = true;
            }
            if (!node) { node = document.importNode(nb, true); berubah = true; }
            urutan.push(node);
        }

        // Susun sesuai urutan baru, sentuh DOM hanya di tempat yang berbeda
        var cur = tbodyLama.firstElementChild;
        for (i = 0; i < urutan.length; i++) {
            if (cur === urutan[i]) { cur = cur.nextElementSibling; }
            else { tbodyLama.insertBefore(urutan[i], cur); berubah = true; }
        }
        while (cur) { var nx = cur.nextElementSibling; tbodyLama.removeChild(cur); cur = nx; berubah = true; }

        if (!berubah) { return false; }

        // Isi dropdown hanya diganti bila berubah (supaya dropdown yang sedang dibuka tidak menutup sendiri)
        var selK = document.getElementById('filter-kelas'), selM = document.getElementById('filter-mapel');
        var dK = doc.getElementById('filter-kelas'), dM = doc.getElementById('filter-mapel');
        var kelasSebelum = selK ? selK.value : '', mapelSebelum = selM ? selM.value : '';
        if (selK && dK && selK.innerHTML !== dK.innerHTML) { selK.innerHTML = dK.innerHTML; selK.value = kelasSebelum; }
        if (selM && dM && selM.innerHTML !== dM.innerHTML) { selM.innerHTML = dM.innerHTML; selM.value = mapelSebelum; }

        cacheCountdown = null;
        eksekusiFilterGabungan();
        jalankanCountdownSiswa();
        if (window.PJ) { window.PJ.refresh(); }
        if (window.__sinkronIzin) { setTimeout(window.__sinkronIzin, 100); }
        return true;
    }

    function pollTabel() {
        if ((document.hidden && !modeProyektorAktif()) || sedangFetch) { jadwalkanPoll(); return; }
        sedangFetch = true;

        var u = window.location.href.split('#')[0];
        u += (u.indexOf('?') >= 0 ? '&' : '?') + 'tabel_saja=1';   // cache:false di bawah sudah menambah parameter anti-cache

        $.ajax({ url: u, type: 'GET', cache: false, timeout: 20000 })
        .done(function(responHtml) {
            var berubah = prosesRespon(responHtml);
            tanpaPerubahan = berubah ? 0 : tanpaPerubahan + 1;
        })
        .always(function() { sedangFetch = false; jadwalkanPoll(); });
    }

    if (window.liveSmartInterval) { clearInterval(window.liveSmartInterval); }   // sisa versi lama (jika ada)
    jadwalkanPoll();

    // Kembali ke tab ini: segarkan segera
    if (!window.__livePollVisibilitas) {
        window.__livePollVisibilitas = true;
        document.addEventListener('visibilitychange', function() {
            if (!document.hidden) { tanpaPerubahan = 0; jadwalkanPoll(150); }
        });
    }
});
</script>

<script type="text/javascript">
/* =========================================================================
   MODE PROYEKTOR: render papan skor dari baris #body-tabel-live
   (JavaScript murni, terpisah dari logika tabel di atas)
   ========================================================================= */
(function () {
    if (window.PJ && window.PJ.destroy) { window.PJ.destroy(); }

    var byId = function (id) { return document.getElementById(id); };
    var wrap = byId('wrapper-tabel-bypass'), list = byId('pj-list'), empty = byId('pj-empty');
    if (!wrap || !list) { return; }

    var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var st = { active: false, first: true, prev: {}, pos: 0, dir: 1, pauseUntil: 0, lastTs: 0, raf: 0, lastSync: Date.now(), tgl: '' };
    var listeners = [];
    function on(t, ev, fn, opt) { t.addEventListener(ev, fn, opt); listeners.push([t, ev, fn, opt]); }
    function pad(n) { return n < 10 ? '0' + n : '' + n; }
    function jam(d) { return pad(d.getHours()) + ':' + pad(d.getMinutes()) + ':' + pad(d.getSeconds()); }
    function setText(el, v) { if (!el) { return; } v = String(v); if (el.firstChild && el.firstChild.nodeType === 3 && el.childNodes.length === 1) { if (el.firstChild.nodeValue !== v) { el.firstChild.nodeValue = v; } } else if (el.textContent !== v) { el.textContent = v; } }

    /* ---------- Data ---------- */
    function ambilBaris() {
        var fk = byId('filter-kelas') ? byId('filter-kelas').value : '';
        var fm = byId('filter-mapel') ? byId('filter-mapel').value : '';
        var out = [];
        var trs = document.querySelectorAll('#body-tabel-live tr[data-id]');
        for (var i = 0; i < trs.length; i++) {
            var t = trs[i], k = t.getAttribute('data-kelas'), m = t.getAttribute('data-mapel');
            if ((fk && k !== fk) || (fm && m !== fm)) { continue; }
            if (window.LiveBersih && window.LiveBersih.has(t.getAttribute('data-id'))) { continue; }   // sudah dibersihkan dari layar
            out.push({
                id: t.getAttribute('data-id'), nama: t.getAttribute('data-nama') || '', kelas: k, mapel: m,
                avatar: t.getAttribute('data-avatar') || '',
                progress: parseFloat(t.getAttribute('data-progress')) || 0,
                benar: t.getAttribute('data-benar'), salah: t.getAttribute('data-salah'),
                skor: parseFloat(t.getAttribute('data-skor')) || 0,
                status: t.getAttribute('data-status'),
                selesai: parseInt(t.getAttribute('data-selesai'), 10) || 0,
                jeda: parseInt(t.getAttribute('data-jeda'), 10) || 0,
                hash: t.getAttribute('data-hash')
            });
        }
        return out;
    }

    function syncSelect(sel, orig, labelSemua) {
        if (!sel || !orig) { return; }
        var html = '';
        for (var i = 0; i < orig.options.length; i++) {
            var o = orig.options[i], txt = i === 0 ? labelSemua : o.text;
            html += '<option value="' + o.value.replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;') + '">' +
                    txt.replace(/&/g, '&amp;').replace(/</g, '&lt;') + '</option>';
        }
        if (sel._src !== html) { sel.innerHTML = html; sel._src = html; }
        if (sel.value !== orig.value) { sel.value = orig.value || ''; }
    }

    /* ---------- Baris ---------- */
    function buatBaris() {
        var el = document.createElement('div');
        el.className = 'pj-row';
        el.innerHTML =
            '<div class="pj-rank"><span></span></div>' +
            '<div class="pj-name"><img alt=""><span class="pj-nm"></span></div>' +
            '<div class="pj-kelas"></div><div class="pj-mapel"><span></span></div>' +
            '<div class="pj-prog"><div class="pj-bar"><i></i></div><b></b></div>' +
            '<div class="pj-time"></div><div class="pj-num ok"></div><div class="pj-num bad"></div><div class="pj-skor"></div>';
        el._r = {
            rank: el.querySelector('.pj-rank span'), img: el.querySelector('img'), nm: el.querySelector('.pj-nm'),
            kelas: el.querySelector('.pj-kelas'), mapel: el.querySelector('.pj-mapel span'),
            bar: el.querySelector('.pj-bar i'), pct: el.querySelector('.pj-prog b'), time: el.querySelector('.pj-time'),
            ok: el.querySelector('.pj-num.ok'), bad: el.querySelector('.pj-num.bad'), skor: el.querySelector('.pj-skor')
        };
        return el;
    }

    function isiBaris(el, r, no, baru) {
        var c = el._r;
        el.classList.remove('is-active', 'is-done', 'rank-1', 'rank-2', 'rank-3');
        el.classList.add(r.status === '1' ? 'is-active' : 'is-done');
        if (r.skor > 0 && no <= 3) { el.classList.add('rank-' + no); }
        setText(c.rank, no);
        setText(c.nm, r.nama); c.nm.title = r.nama;
        if (c.img.getAttribute('src') !== r.avatar) { c.img.setAttribute('src', r.avatar); }
        setText(c.kelas, r.kelas); setText(c.mapel, r.mapel);
        setText(c.pct, Math.round(r.progress) + '%');
        setText(c.ok, r.benar); setText(c.bad, r.salah); setText(c.skor, r.skor);
        c.skor.className = 'pj-skor ' + (r.skor >= 75 ? 'hi' : (r.skor >= 50 ? 'mid' : 'lo'));
        el.setAttribute('data-status', r.status);
        el.setAttribute('data-selesai', r.selesai);
        el.setAttribute('data-jeda', r.jeda || 0);
        var w = Math.max(0, Math.min(100, r.progress)) + '%';
        if (baru && !reduce) {
            c.bar.style.width = '0%';
            requestAnimationFrame(function () { requestAnimationFrame(function () { c.bar.style.width = w; }); });
        } else { c.bar.style.width = w; }
    }

    /* ---------- Render (diff berdasarkan id siswa, tanpa membangun ulang semua) ---------- */
    function render() {
        if (!st.active) { return; }
        syncSelect(byId('pj-kelas'), byId('filter-kelas'), 'Semua kelas');
        syncSelect(byId('pj-mapel'), byId('filter-mapel'), 'Semua mapel');

        var rows = ambilBaris(), existing = {}, next = {}, seen = {}, i;
        for (i = 0; i < list.children.length; i++) { existing[list.children[i].getAttribute('data-id')] = list.children[i]; }

        for (i = 0; i < rows.length; i++) {
            var r = rows[i], no = i + 1, el = existing[r.id], baru = !el, prev = st.prev[r.id];
            seen[r.id] = true;
            if (baru) {
                el = buatBaris(); el.setAttribute('data-id', r.id);
                if (!reduce) {
                    el.classList.add('pj-enter');
                    el.style.animationDelay = st.first ? (Math.min(i, 14) * 45) + 'ms' : '0ms';
                }
            }
            if (baru || !prev || prev.hash !== r.hash || prev.no !== no) { isiBaris(el, r, no, baru); }
            if (!baru && !st.first && !reduce && prev && prev.hash !== r.hash) {
                el.classList.remove('pj-flash'); void el.offsetWidth; el.classList.add('pj-flash');
            }
            var cur = list.children[i];
            if (cur !== el) { list.insertBefore(el, cur || null); }
            next[r.id] = { hash: r.hash, no: no };

        }
        for (var id in existing) { if (!seen[id] && existing[id].parentNode) { list.removeChild(existing[id]); } }
        st.prev = next; st.first = false;

        list.style.display = rows.length ? 'flex' : 'none';
        empty.style.display = rows.length ? 'none' : 'flex';

        tick();
    }

    /* ---------- Jam & hitung mundur (tiap detik) ---------- */
    function tick() {
        if (!st.active) { return; }
        var d = new Date(), now = Math.floor(d.getTime() / 1000);
        setText(byId('pj-clock'), jam(d));
        var tgl = d.toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
        if (tgl !== st.tgl) { st.tgl = tgl; setText(byId('pj-date'), tgl); }

        for (var i = 0; i < list.children.length; i++) {
            var el = list.children[i], t = el._r.time, txt, cls = 'pj-time';
            var status = el.getAttribute('data-status'), end = parseInt(el.getAttribute('data-selesai'), 10) || 0, jd = parseInt(el.getAttribute('data-jeda'), 10) || 0;
            if (status === 'selesai') { txt = 'Selesai'; cls += ' end'; }
            else if (!end) { txt = '--:--'; }
            else {
                var s = end - (jd > 0 ? jd : now);
                if (s > 0) {
                    var h = Math.floor(s / 3600), m = Math.floor((s % 3600) / 60), dt = s % 60;
                    txt = (h > 0 ? pad(h) + ':' : '') + pad(m) + ':' + pad(dt);
                    if (s <= 60) { cls += ' crit'; } else if (s <= 300) { cls += ' warn'; }
                } else { txt = 'Waktu habis'; cls += ' over'; }
            }
            setText(t, txt);
            if (t.className !== cls) { t.className = cls; }
        }
        setText(byId('pj-foot-sync'), 'Diperbarui otomatis. Terakhir: ' + jam(new Date(st.lastSync)));
    }

    /* ---------- Gulir otomatis kalau peserta lebih banyak dari layar ---------- */
    function loop(ts) {
        if (!st.active) { return; }
        var max = list.scrollHeight - list.clientHeight;
        if (max > 4) {
            if (Math.abs(list.scrollTop - st.pos) > 2) { st.pos = list.scrollTop; st.pauseUntil = ts + 6000; } // pengguna menggulir manual
            if (ts >= st.pauseUntil && st.lastTs) {
                var dt = Math.min((ts - st.lastTs) / 1000, .1);
                if (st.dir === 1) {
                    st.pos += 42 * dt;
                    if (st.pos >= max) { st.pos = max; st.dir = -1; st.pauseUntil = ts + 3000; }
                } else {
                    st.pos -= 320 * dt;
                    if (st.pos <= 0) { st.pos = 0; st.dir = 1; st.pauseUntil = ts + 3000; }
                }
                list.scrollTop = st.pos;
            }
        } else if (list.scrollTop !== 0) { list.scrollTop = 0; st.pos = 0; }
        st.lastTs = ts;
        st.raf = requestAnimationFrame(loop);
    }

    /* ---------- Masuk / keluar mode ---------- */
    function fsElement() { return document.fullscreenElement || document.webkitFullscreenElement || document.mozFullScreenElement || document.msFullscreenElement; }

    function masuk() {
        if (st.active) { return; }
        st.active = true; st.first = true; st.prev = {}; st.dir = 1; st.pos = 0; st.lastTs = 0;
        st.pauseUntil = performance.now() + 3000;
        list.textContent = '';
        wrap.classList.add('mode-proyektor-aktif');
        document.body.style.overflow = 'hidden';
        setText(byId('text-btn-proyektor'), 'Keluar Mode'); byId('btn-trigger-proyektor').title = 'Keluar Mode';
        var f = wrap.requestFullscreen || wrap.webkitRequestFullscreen || wrap.mozRequestFullScreen || wrap.msRequestFullscreen;
        if (f) { try { var p = f.call(wrap); if (p && p.catch) { p.catch(function () {}); } } catch (e) {} }
        render();
        list.scrollTop = 0;
        if (!reduce) { st.raf = requestAnimationFrame(loop); }
    }

    function keluar() {
        if (!st.active) { return; }
        st.active = false;
        cancelAnimationFrame(st.raf);
        wrap.classList.remove('mode-proyektor-aktif');
        document.body.style.overflow = '';
        setText(byId('text-btn-proyektor'), 'Mode Proyektor'); byId('btn-trigger-proyektor').title = 'Mode Proyektor';
        if (fsElement()) {
            var x = document.exitFullscreen || document.webkitExitFullscreen || document.mozCancelFullScreen || document.msExitFullscreen;
            if (x) { try { var p = x.call(document); if (p && p.catch) { p.catch(function () {}); } } catch (e) {} }
        }
    }

    /* ---------- Event ---------- */
    on(document, 'click', function (e) {
        var b = e.target.closest ? e.target.closest('#btn-trigger-proyektor') : null;
        if (b) { st.active ? keluar() : masuk(); }
    });
    on(byId('pj-exit'), 'click', keluar);
    on(document, 'keydown', function (e) { if (e.key === 'Escape' && st.active) { keluar(); } });
    ['fullscreenchange', 'webkitfullscreenchange', 'mozfullscreenchange', 'MSFullscreenChange'].forEach(function (ev) {
        on(document, ev, function () { if (st.active && !fsElement()) { keluar(); } });
    });
    [['pj-kelas', 'filter-kelas'], ['pj-mapel', 'filter-mapel']].forEach(function (p) {
        var sel = byId(p[0]);
        on(sel, 'change', function () {
            var orig = byId(p[1]);
            if (orig) { orig.value = sel.value; orig.dispatchEvent(new Event('change', { bubbles: true })); }
            st.first = true; render();
        });
    });
    on(list, 'animationend', function (e) {
        if (e.target.classList && e.target.classList.contains('pj-row')) {
            e.target.classList.remove('pj-flash', 'pj-enter'); e.target.style.animationDelay = '';
        }
    });
    var timer = setInterval(tick, 1000);

    window.PJ = {
        refresh: function () { render(); },
        touch: function () { st.lastSync = Date.now(); },
        destroy: function () {
            clearInterval(timer); cancelAnimationFrame(st.raf);
            listeners.forEach(function (l) { l[0].removeEventListener(l[1], l[2], l[3]); });
            if (st.active) { wrap.classList.remove('mode-proyektor-aktif'); document.body.style.overflow = ''; }
        }
    };
})();
</script>

<script type="text/javascript">
(function () {
    var NAMA_SEKOLAH = 'SD Negeri 14 Sungai Kunyit';
    var BATAS_HIJAU = 80;   // skor >= 80 : hijau
    var BATAS_KUNING = 60;  // skor 60-79 : kuning, di bawahnya merah

    /* ---------- util ---------- */
    function esc(v) {
        return String(v === null || v === undefined ? '' : v)
            .replace(/[\u0000-\u0008\u000B\u000C\u000E-\u001F]/g, '')
            .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }
    var COLS = 'ABCDEFGHI';
    var XMLH = '<' + '?xml version="1.0" encoding="UTF-8" standalone="yes"?>';

    /* ---------- ZIP (tanpa kompresi) + CRC32, supaya tidak perlu library ---------- */
    var CRC_T = (function () {
        var t = [], c, n, k;
        for (n = 0; n < 256; n++) { c = n; for (k = 0; k < 8; k++) { c = (c & 1) ? (0xEDB88320 ^ (c >>> 1)) : (c >>> 1); } t[n] = c >>> 0; }
        return t;
    })();
    function crc32(b) { var c = 0xFFFFFFFF; for (var i = 0; i < b.length; i++) { c = CRC_T[(c ^ b[i]) & 0xFF] ^ (c >>> 8); } return (c ^ 0xFFFFFFFF) >>> 0; }
    function zip(files) {
        var enc = new TextEncoder(), parts = [], central = [], offset = 0;
        var d = new Date(), dosT = (d.getHours() << 11) | (d.getMinutes() << 5) | (d.getSeconds() >> 1);
        var dosD = ((d.getFullYear() - 1980) << 9) | ((d.getMonth() + 1) << 5) | d.getDate();
        files.forEach(function (f) {
            var name = enc.encode(f.name), data = enc.encode(f.data), crc = crc32(data);
            var lh = new DataView(new ArrayBuffer(30));
            lh.setUint32(0, 0x04034b50, true); lh.setUint16(4, 20, true); lh.setUint16(6, 0x0800, true); lh.setUint16(8, 0, true);
            lh.setUint16(10, dosT, true); lh.setUint16(12, dosD, true); lh.setUint32(14, crc, true);
            lh.setUint32(18, data.length, true); lh.setUint32(22, data.length, true); lh.setUint16(26, name.length, true); lh.setUint16(28, 0, true);
            var ch = new DataView(new ArrayBuffer(46));
            ch.setUint32(0, 0x02014b50, true); ch.setUint16(4, 20, true); ch.setUint16(6, 20, true); ch.setUint16(8, 0x0800, true); ch.setUint16(10, 0, true);
            ch.setUint16(12, dosT, true); ch.setUint16(14, dosD, true); ch.setUint32(16, crc, true);
            ch.setUint32(20, data.length, true); ch.setUint32(24, data.length, true); ch.setUint16(28, name.length, true);
            ch.setUint32(42, offset, true);
            parts.push(new Uint8Array(lh.buffer), name, data);
            central.push(new Uint8Array(ch.buffer), name);
            offset += 30 + name.length + data.length;
        });
        var cdSize = 0; central.forEach(function (c) { cdSize += c.length; });
        var end = new DataView(new ArrayBuffer(22));
        end.setUint32(0, 0x06054b50, true); end.setUint16(8, files.length, true); end.setUint16(10, files.length, true);
        end.setUint32(12, cdSize, true); end.setUint32(16, offset, true);
        return new Blob(parts.concat(central, [new Uint8Array(end.buffer)]),
            { type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' });
    }

    /* ---------- styles.xml ---------- */
    function font(sz, bold, color) {
        return '<font>' + (bold ? '<b/>' : '') + '<sz val="' + sz + '"/><color rgb="FF' + color + '"/><name val="Calibri"/><family val="2"/></font>';
    }
    function fill(rgb) { return '<fill><patternFill patternType="solid"><fgColor rgb="FF' + rgb + '"/><bgColor indexed="64"/></patternFill></fill>'; }
    function xf(font, fill, border, h, numFmt) {
        return '<xf numFmtId="' + (numFmt || 0) + '" fontId="' + font + '" fillId="' + fill + '" borderId="' + border + '" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"' +
            (numFmt ? ' applyNumberFormat="1"' : '') + '><alignment horizontal="' + h + '" vertical="center"' + (h === 'center' ? ' wrapText="1"' : '') + '/></xf>';
    }
    // indeks style (S) yang dipakai di sheet
    var S = { DEF: 0, JUDUL: 1, SEKOLAH: 2, LABEL: 3, VALUE: 4, TH: 5, C: 6, L: 7, CZ: 8, LZ: 9, HIJAU: 10, KUNING: 11, MERAH: 12, SELESAI: 13, AKTIF: 14, FOOT: 15 };
    function stylesXml() {
        var fonts = [font(11, 0, '000000'), font(18, 1, 'FFFFFF'), font(12, 1, '1E3A8A'), font(11, 1, '1E3A8A'), font(11, 1, 'FFFFFF'),
                     font(11, 1, '166534'), font(11, 1, '854D0E'), font(11, 1, '991B1B'), font(11, 1, '9A3412'), font(9, 0, '64748B')];
        var fills = ['<fill><patternFill patternType="none"/></fill>', '<fill><patternFill patternType="gray125"/></fill>',
                     fill('1E3A8A'), fill('DBEAFE'), fill('EFF6FF'), fill('2563EB'), fill('F1F5F9'), fill('DCFCE7'), fill('FEF9C3'), fill('FEE2E2'), fill('BBF7D0'), fill('FED7AA')];
        var side = function (n) { return '<' + n + ' style="thin"><color rgb="FFCBD5E1"/></' + n + '>'; };
        var borders = '<border><left/><right/><top/><bottom/><diagonal/></border>' +
                      '<border>' + side('left') + side('right') + side('top') + side('bottom') + '<diagonal/></border>';
        var xfs = [
            xf(0, 0, 0, 'left'),            // 0 DEF
            xf(1, 2, 0, 'center'),          // 1 JUDUL
            xf(2, 3, 0, 'center'),          // 2 SEKOLAH
            xf(3, 4, 1, 'left'),            // 3 LABEL
            xf(0, 0, 1, 'left'),            // 4 VALUE
            xf(4, 5, 1, 'center'),          // 5 TH
            xf(0, 0, 1, 'center'),          // 6 C
            xf(0, 0, 1, 'left'),            // 7 L
            xf(0, 6, 1, 'center'),          // 8 CZ
            xf(0, 6, 1, 'left'),            // 9 LZ
            xf(5, 7, 1, 'center', 164),     // 10 HIJAU
            xf(6, 8, 1, 'center', 164),     // 11 KUNING
            xf(7, 9, 1, 'center', 164),     // 12 MERAH
            xf(5, 10, 1, 'center'),         // 13 SELESAI
            xf(8, 11, 1, 'center'),         // 14 AKTIF
            xf(9, 0, 0, 'right')            // 15 FOOT
        ];
        return XMLH + '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">' +
            '<numFmts count="1"><numFmt numFmtId="164" formatCode="0.0"/></numFmts>' +
            '<fonts count="' + fonts.length + '">' + fonts.join('') + '</fonts>' +
            '<fills count="' + fills.length + '">' + fills.join('') + '</fills>' +
            '<borders count="2">' + borders + '</borders>' +
            '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>' +
            '<cellXfs count="' + xfs.length + '">' + xfs.join('') + '</cellXfs>' +
            '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>';
    }

    /* ---------- sheet1.xml ---------- */
    function cellStr(ref, text, s) { return '<c r="' + ref + '" s="' + s + '" t="inlineStr"><is><t xml:space="preserve">' + esc(text) + '</t></is></c>'; }
    function cellNum(ref, n, s) { return '<c r="' + ref + '" s="' + s + '"><v>' + n + '</v></c>'; }
    function cellEmpty(ref, s) { return '<c r="' + ref + '" s="' + s + '"/>'; }

    function sheetXml(rows, meta) {
        var x = [], merges = [], r = 1;
        function barisGabung(text, s, ht) { // satu baris A..I digabung
            var c = cellStr('A' + r, text, s);
            for (var i = 1; i < 9; i++) { c += cellEmpty(COLS[i] + r, s); }
            x.push('<row r="' + r + '"' + (ht ? ' ht="' + ht + '" customHeight="1"' : '') + '>' + c + '</row>');
            merges.push('A' + r + ':I' + r); r++;
        }
        function barisInfo(label, value) { // label A:B, nilai C:I
            var c = cellStr('A' + r, label, S.LABEL) + cellEmpty('B' + r, S.LABEL) + cellStr('C' + r, value, S.VALUE);
            for (var i = 3; i < 9; i++) { c += cellEmpty(COLS[i] + r, S.VALUE); }
            x.push('<row r="' + r + '" ht="20" customHeight="1">' + c + '</row>');
            merges.push('A' + r + ':B' + r, 'C' + r + ':I' + r); r++;
        }
        function kosong() { x.push('<row r="' + r + '" ht="8" customHeight="1"/>'); r++; }
        function fmt1(n) { return (Math.round(n * 10) / 10).toString().replace('.', ','); }

        var total = rows.length, jmlSelesai = rows.filter(function (q) { return q.selesai; }).length;
        var skors = rows.map(function (q) { return q.skor; });
        var rata = skors.reduce(function (a, b) { return a + b; }, 0) / total;

        barisGabung('REKAP NILAI UJIAN', S.JUDUL, 36);
        barisGabung(NAMA_SEKOLAH, S.SEKOLAH, 24);
        kosong();
        barisInfo('Kelas', meta.kelas);
        barisInfo('Mapel', meta.mapel);
        barisInfo('Tanggal Cetak', meta.tanggal);
        barisInfo('Jumlah Siswa', total + ' siswa (' + jmlSelesai + ' selesai, ' + (total - jmlSelesai) + ' masih mengerjakan)');
        barisInfo('Rata-rata / Tertinggi / Terendah', fmt1(rata) + ' / ' + fmt1(Math.max.apply(null, skors)) + ' / ' + fmt1(Math.min.apply(null, skors)));
        kosong();

        var th = ['NO', 'NAMA', 'KELAS', 'MAPEL', 'BENAR', 'SALAH', 'SCORE', 'PROGRESS', 'STATUS'];
        x.push('<row r="' + r + '" ht="26" customHeight="1">' + th.map(function (t, i) { return cellStr(COLS[i] + r, t, S.TH); }).join('') + '</row>'); r++;

        rows.forEach(function (q, i) {
            var z = (i % 2 === 1), c = z ? S.CZ : S.C, l = z ? S.LZ : S.L;
            var warna = q.skor >= BATAS_HIJAU ? S.HIJAU : (q.skor >= BATAS_KUNING ? S.KUNING : S.MERAH);
            x.push('<row r="' + r + '" ht="20" customHeight="1">' +
                cellNum('A' + r, i + 1, c) + cellStr('B' + r, q.nama, l) + cellStr('C' + r, q.kelas, c) + cellStr('D' + r, q.mapel, l) +
                cellNum('E' + r, q.benar, c) + cellNum('F' + r, q.salah, c) + cellNum('G' + r, q.skor, warna) +
                cellStr('H' + r, q.progress, c) + cellStr('I' + r, q.selesai ? 'Selesai' : 'Mengerjakan', q.selesai ? S.SELESAI : S.AKTIF) +
                '</row>'); r++;
        });
        x.push('<row r="' + r + '">' + cellStr('A' + r, 'Dicetak dari ' + NAMA_SEKOLAH + ' - Sistem Ujian CBT', S.FOOT) + '</row>');
        merges.push('A' + r + ':I' + r);

        var widths = [6, 32, 11, 14, 10, 10, 11, 12, 16];
        return XMLH + '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">' +
            '<sheetPr><pageSetUpPr fitToPage="1"/></sheetPr>' +
            '<sheetViews><sheetView showGridLines="0" workbookViewId="0"/></sheetViews>' +
            '<sheetFormatPr defaultRowHeight="15"/>' +
            '<cols>' + widths.map(function (w, i) { return '<col min="' + (i + 1) + '" max="' + (i + 1) + '" width="' + w + '" customWidth="1"/>'; }).join('') + '</cols>' +
            '<sheetData>' + x.join('') + '</sheetData>' +
            '<mergeCells count="' + merges.length + '">' + merges.map(function (m) { return '<mergeCell ref="' + m + '"/>'; }).join('') + '</mergeCells>' +
            '<pageMargins left="0.5" right="0.5" top="0.6" bottom="0.6" header="0.3" footer="0.3"/>' +
            '<pageSetup paperSize="9" orientation="landscape" fitToWidth="1" fitToHeight="0"/>' +
            '</worksheet>';
    }

    function buatXlsx(rows, meta) {
        var NS = 'http://schemas.openxmlformats.org/';
        return zip([
            { name: '[Content_Types].xml', data: XMLH + '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">' +
                '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>' +
                '<Default Extension="xml" ContentType="application/xml"/>' +
                '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>' +
                '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>' +
                '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/></Types>' },
            { name: '_rels/.rels', data: XMLH + '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">' +
                '<Relationship Id="rId1" Type="' + NS + 'officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>' },
            { name: 'xl/workbook.xml', data: XMLH + '<workbook xmlns="' + NS + 'spreadsheetml/2006/main" xmlns:r="' + NS + 'officeDocument/2006/relationships">' +
                '<sheets><sheet name="Rekap Nilai" sheetId="1" r:id="rId1"/></sheets></workbook>' },
            { name: 'xl/_rels/workbook.xml.rels', data: XMLH + '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">' +
                '<Relationship Id="rId1" Type="' + NS + 'officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>' +
                '<Relationship Id="rId2" Type="' + NS + 'officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>' },
            { name: 'xl/styles.xml', data: stylesXml() },
            { name: 'xl/worksheets/sheet1.xml', data: sheetXml(rows, meta) }
        ]);
    }
    window.buatXlsxNilai = buatXlsx;

    /* ---------- aksi tombol ---------- */
    function eksporNilai() {
        var rows = [];
        document.querySelectorAll('#body-tabel-live tr[data-id]').forEach(function (tr) {
            // Ikuti filter Kelas & Mapel. Siswa yang hanya "dibersihkan dari layar" TETAP ikut diexport (datanya masih ada).
            var fk = document.getElementById('filter-kelas').value, fm = document.getElementById('filter-mapel').value;
            if ((fk && tr.dataset.kelas !== fk) || (fm && tr.dataset.mapel !== fm)) return;
            var d = tr.dataset;
            rows.push({
                nama: d.nama, kelas: d.kelas, mapel: d.mapel,
                benar: parseInt(d.benar, 10) || 0, salah: parseInt(d.salah, 10) || 0,
                skor: Math.round((parseFloat(String(d.skor).replace(',', '.')) || 0) * 10) / 10,
                progress: (d.progress || '0') + '%',
                selesai: d.status !== '1'
            });
        });
        if (!rows.length) { alert('Tidak ada data nilai untuk diexport.'); return; }

        var kelas = document.getElementById('filter-kelas').value || 'Semua Kelas';
        var mapel = document.getElementById('filter-mapel').value || 'Semua Mapel';
        var tgl = new Date().toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
        var blob = buatXlsx(rows, { kelas: kelas, mapel: mapel, tanggal: tgl });

        var t = new Date(), p = function (n) { return n < 10 ? '0' + n : n; };
        var nama = ('Nilai_' + kelas + '_' + mapel).replace(/[^\w\-]+/g, '_') + '_' +
                   t.getFullYear() + p(t.getMonth() + 1) + p(t.getDate()) + '.xlsx';
        var a = document.createElement('a');
        a.href = URL.createObjectURL(blob);
        a.download = nama;
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        setTimeout(function () { URL.revokeObjectURL(a.href); }, 1000);
    }
    document.addEventListener('click', function (e) {
        if (e.target.closest && e.target.closest('#btn-export-nilai')) { eksporNilai(); }
    });
})();
</script>

<script type="text/javascript">
/* =========================================================================
   AKTIF / NONAKTIF LOGIN SISWA PER KELAS
   ========================================================================= */
(function () {
    // Perbarui lencana status sesuai pilihan kelas (untuk "Semua Kelas": aktif / nonaktif / campuran)
    function updatePill() {
        var sel = document.getElementById('login-kelas'), pill = document.getElementById('login-status-pill');
        if (!sel || !pill) { return; }
        var on = 0, off = 0, i, o;
        if (sel.value === 'semua') {
            for (i = 0; i < sel.options.length; i++) {
                o = sel.options[i];
                if (o.value === 'semua') { continue; }
                if (o.getAttribute('data-aktif') === '1') { on++; } else { off++; }
            }
        } else {
            if (sel.options[sel.selectedIndex].getAttribute('data-aktif') === '1') { on = 1; } else { off = 1; }
        }
        var kelas = (on && off) ? 'pill-mix' : (off ? 'pill-off' : 'pill-on');
        pill.className = 'pill-login ' + kelas;
        pill.textContent = (on && off) ? 'Campuran' : (off ? 'Nonaktif' : 'Aktif');
    }

    function kirimStatusLogin(status) {
        var sel = document.getElementById('login-kelas');
        if (!sel) { return; }
        var terpilih = sel.options[sel.selectedIndex];
        var nama = terpilih.getAttribute('data-nama');

        if (!confirm((status ? 'AKTIFKAN' : 'NONAKTIFKAN') + ' login siswa: ' + nama + ' ?')) { return; }

        var tokenEl = document.getElementById('csrf-live-token');
        var data = { kelas: sel.value, status: status };
        if (tokenEl) { data[tokenEl.name] = tokenEl.value; }

        $.ajax({ url: '<?= site_url("auth/set_login_kelas") ?>', type: 'POST', data: data, dataType: 'json' })
        .done(function (res) {
            if (res && res.csrf && tokenEl) { tokenEl.value = res.csrf; }
            if (!res || !res.ok) { alert((res && res.msg) || 'Gagal mengubah status login.'); return; }

            // perbarui label di dropdown tanpa muat ulang halaman
            for (var i = 0; i < sel.options.length; i++) {
                var o = sel.options[i];
                if (o.value === 'semua') { continue; }
                if (sel.value === 'semua' || o === terpilih) {
                    o.setAttribute('data-aktif', status);
                }
            }
            updatePill();
            alert('Login siswa ' + nama + ' sekarang ' + (status ? 'AKTIF' : 'NONAKTIF') + '.');
        })
        .fail(function () { alert('Gagal menghubungi server. Coba muat ulang halaman.'); });
    }

    document.addEventListener('change', function (e) {
        if (e.target && e.target.id === 'login-kelas') { updatePill(); }
    });
    updatePill();

    document.addEventListener('click', function (e) {
        if (!e.target.closest) { return; }
        if (e.target.closest('#btn-login-on'))  { kirimStatusLogin(1); }
        if (e.target.closest('#btn-login-off')) { kirimStatusLogin(0); }
    });
})();
</script>

<script type="text/javascript">
/* =========================================================================
   IZINKAN KELUAR (sakelar): tekan sekali = beri izin, tekan lagi = cabut izin.
   Status tombol diambil dari server sehingga selalu sesuai walau tabel dimuat ulang.
   ========================================================================= */
(function () {
    if (window.__izinKeluarTerpasang) { return; }
    window.__izinKeluarTerpasang = true;

    var URL_SET = '<?= site_url("izinkeluar/set") ?>';
    var URL_DAFTAR = '<?= site_url("izinkeluar/daftar") ?>';

    function tampil(b, izin) {
        var baru = izin ? '1' : '0';
        // Jangan menyentuh DOM bila tampilannya sudah sesuai (supaya klik tidak hilang)
        if (b.getAttribute('data-izin') === baru && b.getAttribute('data-sinkron') === '1') { return; }
        b.setAttribute('data-sinkron', '1');
        b.setAttribute('data-izin', baru);
        if (izin) {
            b.style.backgroundColor = '#16a34a';
            b.style.borderColor = '#15803d';
            b.innerHTML = '<svg class="pi" viewBox="0 0 32 32" aria-hidden="true" focusable="false"><use href="#pi-check"/></svg>';
            b.title = 'Sudah diizinkan. Klik untuk membatalkan izin.';
        } else {
            b.style.backgroundColor = '#f59e0b';
            b.style.borderColor = '#d97706';
            b.innerHTML = '<svg class="pi" viewBox="0 0 32 32" aria-hidden="true" focusable="false"><use href="#pi-signout"/></svg>';
            b.title = 'Izinkan siswa keluar dari aplikasi ujian';
        }
    }

    // Ambil status terbaru semua tombol yang sedang tampil
    var sedangSinkron = false;
    function sinkron() {
        if (document.hidden || sedangSinkron) { return; }
        var tombol = document.querySelectorAll('.btn-izin-keluar');
        if (!tombol.length) { return; }
        sedangSinkron = true;
        var ids = [];
        for (var i = 0; i < tombol.length; i++) { ids.push(tombol[i].getAttribute('data-siswa')); }
        // fetch (bukan jQuery ajax) agar tidak memicu ajaxSuccess di dashboard yang menyusun ulang tabel
        fetch(URL_DAFTAR + '?ids=' + encodeURIComponent(ids.join(',')), { credentials: 'same-origin', cache: 'no-store' })
        .then(function (r) { return r.json(); })
        .then(function (res) {
            if (!res || !res.ok) { return; }
            for (var j = 0; j < tombol.length; j++) {
                var b = tombol[j];
                if (b.__sibuk || !b.isConnected) { continue; }
                var id = b.getAttribute('data-siswa');
                tampil(b, res.data && res.data[id] == 1);
            }
        })
        .catch(function () {})
        .then(function () { sedangSinkron = false; });
    }

    document.addEventListener('click', function (e) {
        var b = e.target.closest ? e.target.closest('.btn-izin-keluar') : null;
        if (!b || b.__sibuk) { return; }

        var nama = b.getAttribute('data-nama') || 'siswa ini';
        var izinBaru = b.getAttribute('data-izin') === '1' ? 0 : 1;
        var tanya = izinBaru === 1
            ? 'Izinkan ' + nama + ' keluar dari aplikasi ujian?'
            : 'Batalkan izin keluar untuk ' + nama + '?';
        if (!confirm(tanya)) { return; }

        var tokenEl = document.getElementById('csrf-live-token');
        var data = { id_siswa: b.getAttribute('data-siswa'), izin: izinBaru };
        if (tokenEl) { data[tokenEl.name] = tokenEl.value; }

        b.__sibuk = true;
        $.ajax({ url: URL_SET, type: 'POST', data: data, dataType: 'json' })
        .done(function (res) {
            if (res && res.csrf && tokenEl) { tokenEl.value = res.csrf; }
            if (!res || !res.ok) { alert((res && res.msg) || 'Gagal mengubah izin keluar.'); return; }
            tampil(b, res.izin == 1);
        })
        .fail(function () { alert('Gagal menghubungi server. Coba muat ulang halaman.'); })
        .always(function () { b.__sibuk = false; });
    });

    // Dipanggil dari pembaruan tabel (tanpa MutationObserver pada seluruh halaman)
    window.__sinkronIzin = sinkron;

    sinkron();
    setInterval(sinkron, 20000);
})();
</script>

<script type="text/javascript">
/* =========================================================================
   HAPUS DATA UJIAN per Kelas + Mapel yang dipilih di filter
   Menghapus durasi, log, jawaban, dan nilai siswa pada baris yang tampil.
   ========================================================================= */
(function () {
    if (window.__hapusUjianTerpasang) { return; }
    window.__hapusUjianTerpasang = true;

    document.addEventListener('click', function (e) {
        var btn = e.target.closest ? e.target.closest('#btn-hapus-ujian') : null;
        if (!btn || btn.disabled) { return; }

        var selK = document.getElementById('filter-kelas');
        var selM = document.getElementById('filter-mapel');
        var kelas = selK ? selK.value : '';
        var mapel = selM ? selM.value : '';
        if (kelas === '' || mapel === '') {
            alert('Pilih Kelas dan Mapel terlebih dahulu.');
            return;
        }

        var baris = [], pairs = [];
        var semua = document.querySelectorAll('#body-tabel-live tr');
        for (var i = 0; i < semua.length; i++) {
            var tr = semua[i];
            if (tr.getAttribute('data-kelas') === kelas && tr.getAttribute('data-mapel') === mapel) {
                var key = tr.getAttribute('data-id');
                if (key) { baris.push(tr); pairs.push(key); }
            }
        }
        if (!pairs.length) {
            alert('Tidak ada data siswa untuk ' + kelas + ' - ' + mapel + '.');
            return;
        }

        var pesan = 'HAPUS data ujian ' + pairs.length + ' siswa untuk ' + kelas + ' - ' + mapel + '?\n\n'
                  + 'Yang dihapus: durasi, log, jawaban, dan nilai. Data TIDAK bisa dikembalikan.';
        if (!confirm(pesan)) { return; }

        var tokenEl = document.getElementById('csrf-live-token');
        var data = { pairs: pairs };
        if (tokenEl) { data[tokenEl.name] = tokenEl.value; }

        btn.disabled = true;
        $.ajax({ url: '<?= site_url("hapusujian/hapus") ?>', type: 'POST', data: data, dataType: 'json' })
        .done(function (res) {
            if (res && res.csrf && tokenEl) { tokenEl.value = res.csrf; }
            if (!res || !res.ok) { alert((res && res.msg) || 'Gagal menghapus data ujian.'); return; }
            for (var j = 0; j < baris.length; j++) {
                if (baris[j].parentNode) { baris[j].parentNode.removeChild(baris[j]); }
            }
        })
        .fail(function (xhr) { alert(pesanGagal(xhr)); })
        .always(function () { btn.disabled = false; });
    });
})();
</script>

<script type="text/javascript">
/* =========================================================================
   RESET UJIAN PER SISWA (tombol tempat sampah di kolom AKSI)
   Menghapus jawaban, log, dan nilai siswa pada satu baris, lalu mengakhiri ujiannya (paksa selesai).
   Baris siswa tetap tampil di dashboard supaya admin bisa menekan tombol izin keluar.
   ========================================================================= */
(function () {
    if (window.__hapusSiswaTerpasang) { return; }
    window.__hapusSiswaTerpasang = true;

    document.addEventListener('click', function (e) {
        var b = e.target.closest ? e.target.closest('.btn-hapus-siswa') : null;
        if (!b || b.disabled) { return; }

        var tr = b.closest('tr');
        var nama = b.getAttribute('data-nama') || 'siswa ini';
        var key = b.getAttribute('data-key');
        if (!key) { return; }

        var sedang = tr && tr.getAttribute('data-status') === '1';
        var pesan = 'RESET dan AKHIRI ujian ' + nama + '?\n\n'
                  + 'Jawaban, log, dan nilai dihapus (tidak bisa dikembalikan), lalu ujian diakhiri (paksa selesai). '
                  + 'Siswa tetap tampil di dashboard sehingga Anda bisa menekan tombol izin keluar.';
        if (sedang) {
            pesan += '\n\nPERHATIAN: siswa ini sedang mengerjakan ujian. Ujiannya akan hilang di tengah jalan.';
        }
        if (!confirm(pesan)) { return; }

        var tokenEl = document.getElementById('csrf-live-token');
        var data = { pairs: [key], beri_izin: 0, reset_waktu: 1 };
        if (tokenEl) { data[tokenEl.name] = tokenEl.value; }

        b.disabled = true;
        $.ajax({ url: '<?= site_url("hapusujian/hapus") ?>', type: 'POST', data: data, dataType: 'json' })
        .done(function (res) {
            if (res && res.csrf && tokenEl) { tokenEl.value = res.csrf; }
            b.disabled = false;
            if (!res || !res.ok) { alert((res && res.msg) || 'Gagal mereset ujian.'); return; }
            // Baris tidak dihapus: tabel diperbarui otomatis dalam beberapa detik.
        })
        .fail(function (xhr) { alert(pesanGagal(xhr)); b.disabled = false; });
    });
})();
</script>

<script type="text/javascript">
/* =========================================================================
   BERSIHKAN LAYAR: kosongkan daftar siswa di layar TANPA menghapus apa pun di database.
   - Hanya menyembunyikan baris yang sedang tampil (ikut filter Kelas & Mapel).
   - Daftar baris yang disembunyikan disimpan di browser (localStorage) untuk HARI INI,
     jadi tetap kosong walau halaman dimuat ulang. Besok otomatis bersih sendiri.
   - Siswa baru yang mulai ujian setelah itu tetap muncul seperti biasa.
   - Tombol "Tampilkan" mengembalikan semuanya.
   ========================================================================= */
(function () {
    var PREFIX = 'live_tabel_bersih_';
    function p2(n) { return n < 10 ? '0' + n : '' + n; }
    var d0 = new Date();
    var KUNCI = PREFIX + d0.getFullYear() + '-' + p2(d0.getMonth() + 1) + '-' + p2(d0.getDate());
    var daftar = {};
    var hasOwn = Object.prototype.hasOwnProperty;

    try {
        var raw = window.localStorage.getItem(KUNCI);
        if (raw) { JSON.parse(raw).forEach(function (k) { daftar[k] = 1; }); }
        // buang catatan hari-hari sebelumnya
        for (var i = window.localStorage.length - 1; i >= 0; i--) {
            var nm = window.localStorage.key(i);
            if (nm && nm.indexOf(PREFIX) === 0 && nm !== KUNCI) { window.localStorage.removeItem(nm); }
        }
    } catch (e) { /* localStorage tidak tersedia: tetap jalan, hanya tidak bertahan setelah muat ulang */ }

    function simpan() {
        try { window.localStorage.setItem(KUNCI, JSON.stringify(Object.keys(daftar))); } catch (e) {}
    }

    function barisTampil() {
        var out = [], trs = document.querySelectorAll('#body-tabel-live tr[data-id]');
        for (var i = 0; i < trs.length; i++) { if (trs[i].style.display !== 'none') { out.push(trs[i]); } }
        return out;
    }

    function terapkan() {
        // Memicu penyaringan ulang (tabel + peringkat + kartu statistik) lewat event change yang sudah ada
        if (window.jQuery) { window.jQuery('#filter-kelas').trigger('change'); }
        if (window.PJ) { window.PJ.refresh(); }
        updateUI();
    }

    function updateUI() {
        var btn = document.getElementById('btn-tampil-lagi');
        if (!btn) { return; }
        var n = 0, trs = document.querySelectorAll('#body-tabel-live tr[data-id]');
        for (var i = 0; i < trs.length; i++) { if (hasOwn.call(daftar, trs[i].getAttribute('data-id'))) { n++; } }
        var teks = document.getElementById('jml-bersih-teks');
        if (teks) { var t = 'Tampilkan (' + n + ')'; if (teks.textContent !== t) { teks.textContent = t; } }
        if (btn.classList.contains('ada') !== (n > 0)) { btn.classList.toggle('ada', n > 0); }
    }

    window.LiveBersih = {
        has: function (id) { return id !== null && id !== undefined && hasOwn.call(daftar, id); },
        updateUI: updateUI
    };

    if (window.__bersihLayarTerpasang) { updateUI(); return; }
    window.__bersihLayarTerpasang = true;

    document.addEventListener('click', function (e) {
        if (!e.target.closest) { return; }

        if (e.target.closest('#btn-bersih-layar')) {
            var baris = barisTampil();
            if (!baris.length) { alert('Tidak ada siswa di layar untuk dibersihkan.'); return; }
            if (!confirm('Bersihkan ' + baris.length + ' siswa dari layar?\n\n'
                       + 'Ini HANYA mengosongkan tampilan. Nilai dan data siswa TIDAK dihapus dan tetap tersimpan.\n'
                       + 'Klik tombol "Tampilkan" untuk memunculkannya lagi.')) { return; }
            for (var i = 0; i < baris.length; i++) { daftar[baris[i].getAttribute('data-id')] = 1; }
            simpan();
            terapkan();
            return;
        }

        if (e.target.closest('#btn-tampil-lagi')) {
            daftar = {};
            window.LiveBersih.has = function (id) { return id !== null && id !== undefined && hasOwn.call(daftar, id); };
            simpan();
            terapkan();
        }
    });

    updateUI();
})();
</script>

<script type="text/javascript">
/* Pesan galat yang menjelaskan penyebab (kode HTTP dan isi balasan server) */
window.pesanGagal = function (xhr) {
    var isi = String((xhr && xhr.responseText) || '').replace(/<[^>]*>/g, ' ').replace(/\s+/g, ' ').trim();
    if (isi.length > 300) { isi = isi.substring(0, 300) + '...'; }
    var kode = xhr && xhr.status ? xhr.status : 0;
    if (kode === 0) { return 'Gagal menghubungi server (tidak ada balasan). Pastikan alamat halaman sama dengan alamat server, lalu muat ulang.'; }
    return 'Gagal (kode ' + kode + '): ' + (isi || 'balasan kosong') + '\n\nMuat ulang halaman (Ctrl+F5) lalu coba lagi.';
};
</script>

<script type="text/javascript">
/* Deteksi mode malam otomatis: ikuti warna latar halaman, ikut berubah saat tombol tema ditekan */
(function () {
    var wrap = document.getElementById('wrapper-tabel-bypass');
    if (!wrap) { return; }
    function bgGelap() {
        var el = wrap.parentElement;
        while (el) {
            var m = (getComputedStyle(el).backgroundColor || '').match(/[\d.]+/g);
            if (m && m.length >= 3 && (m.length < 4 || parseFloat(m[3]) > 0.5)) {
                return (0.299 * m[0] + 0.587 * m[1] + 0.114 * m[2]) < 140;
            }
            el = el.parentElement;
        }
        return false;
    }
    function cek() { wrap.setAttribute('data-malam', bgGelap() ? '1' : '0'); }
    cek();
    var t = 0;
    function tunda() { clearTimeout(t); t = setTimeout(cek, 120); setTimeout(cek, 600); }
    var opt = { attributes: true, attributeFilter: ['class', 'data-theme', 'data-bs-theme'] };
    if (window.MutationObserver) {
        new MutationObserver(tunda).observe(document.documentElement, opt);
        new MutationObserver(tunda).observe(document.body, opt);
    }
    document.addEventListener('click', tunda, true);
    if (window.matchMedia) { try { matchMedia('(prefers-color-scheme: dark)').addEventListener('change', tunda); } catch (e) {} }
})();
</script>