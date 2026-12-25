<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Simpan di: application/libraries/Cepat_converter.php
 *
 * Konversi soal TANPA AI. Masukannya teks hasil Ai_converter->baca_file() (sudah berisi penanda
 * [[IMG:n]], [[EQ:n|latex]], [TABEL]); keluarannya array soal dengan bentuk yang sama seperti
 * Ai_converter->bersihkan(), jadi bisa langsung diberikan ke Docx_template->generate().
 *
 * Format sumber yang dikenali:
 *   1. teks soal            (atau "- teks soal" untuk penomoran otomatis Word)
 *   a. opsi  b. opsi ...    (satu per baris, atau sebaris dipisah tab / spasi ganda)
 *   Kunci: B                (juga "Jawaban: B", atau "Kunci: A, C" untuk PG kompleks)
 *   Daftar kunci di akhir   ("Kunci Jawaban" lalu "1. B", "2. C" ..., atau "1. B  2. C  3. A" sebaris)
 */
class Cepat_converter
{
    const VERSI = 'v11';   // tampil di halaman hasil, untuk memastikan berkas terbaru yang terpasang
    const POLA_NOMOR = '/^\s*(\d{1,3})\s*[\.\)]\s+(.*)$/su';
    const POLA_OPSI  = '/^\s*(?:[-–•▪●]\s+)?\(?([A-Ja-j])(?:\s*[\.\)]|\t)\s*(.*)$/su';
    const POLA_KUNCI = '/^\s*(?:kunci|jawaban)(?:\s+jawaban)?\s*[:=]\s*(.*)$/iu';
    const POLA_PASANG = '/(?<!\d)(\d{1,3})\s*[\.\)\-:=]\s*([A-Ja-j](?:\s*(?:,|&|dan)\s*[A-Ja-j])*)(?![A-Za-z])/u';
    // judul bagian: "A. PILIHAN GANDA", "II. URAIAN", "Bagian B: Essay", "Soal Isian Singkat" ...
    const POLA_BAGIAN = '/^\s*(?:(?:[A-Z]|[IVX]{1,4})\s*[\.\)]\s*)?(?:(?:bagian|soal|tipe|jenis)\s+\w{0,4}\s*[:\-]?\s*)?(pilihan\s+ganda\s+kompleks|pilihan\s+ganda|menjodohkan|isian\s+singkat|isian|uraian|essay|esai|essai)\b(.{0,80})$/iu';
    const POLA_RUJUK_GAMBAR = '/(?:gambar|diagram|grafik|foto|ilustrasi|peta|bagan|denah|skema|poster)[^.?!\n]{0,40}\b(?:berikut|di\s*bawah|di\s*atas|tersebut|ini)\b|\b(?:perhatikan|amati|lihat)\s+(?:gambar|diagram|grafik|foto|ilustrasi|peta|bagan|denah|skema|poster)/iu';
    // kalimat pengantar teks bacaan: berlaku untuk soal-soal sesudahnya
    const POLA_WACANA = '/^\s*(?:bacalah|simaklah|cermatilah|bacalah\s+teks|perhatikan\s+teks|teks\s+berikut|kutipan\s+berikut|untuk\s+soal\s+nomor|soal\s+nomor\s+\d)/iu';
    const BENAR_SALAH = '/^(?:benar|salah|ya|tidak|b|s)$/iu';
    const POLA_BANYAK = '/pilih(?:lah)?\s+(?:lebih\s+dari\s+satu|dua|tiga|empat|\d+)\s+jawaban|jawaban\s+(?:yang\s+)?(?:benar\s+)?(?:lebih\s+dari\s+(?:satu|1)|ada\s+\w+)|lebih\s+dari\s+(?:satu|1)\s+jawaban|(?:dua|tiga|empat)\s+jawaban\s+(?:yang\s+)?benar/iu';

    /** @return array ['soal'=>[...], 'masalah'=>[['no','teks','pesan'=>[...]]], 'ringkas'=>[...]] */
    public function konversi($text)
    {
        $qs = $this->baca($text);
        $masalah = []; $mentah = [];
        foreach ($qs as $q) {
            $item = $this->bentuk($q);
            $pesan = $item['_pesan']; unset($item['_pesan']);
            if ($pesan) $masalah[] = ['no' => $q['no'], 'teks' => mb_substr($q['teks'], 0, 120), 'pesan' => $pesan];
            $mentah[] = $item;
        }
        $cnt = [1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0];
        foreach ($mentah as $m) $cnt[$m['tipe']]++;
        return ['soal' => $mentah, 'masalah' => $masalah, 'ringkas' => ['total' => count($mentah), 'per_tipe' => $cnt]];
    }

    /** Teks -> daftar soal mentah (teks, opsi, kunci, no) */
    private function baca($text)
    {
        $qs = []; $cur = null; $auto = 0;
        $jb = '';   // jenis bagian yang sedang dibaca (dari judul "A. PILIHAN GANDA" dst.)
        $tunda = [];   // gambar yang berdiri sendiri di antara dua soal: milik soal berikutnya
        $wacana = ''; $wacana_maks = 0;  // teks bacaan; berlaku sampai soal bernomor wacana_maks (0 = hanya soal berikutnya)
        $baru = function ($no, $teks) use (&$qs, &$auto, &$jb, &$tunda, &$wacana, &$wacana_maks) {
            $auto++;
            $nomor = $no ?: $auto;
            $pakai = '';
            if ($wacana !== '') {
                if ($wacana_maks === 0) { $pakai = $wacana; $wacana = ''; }                  // tanpa rentang nomor: hanya soal ini
                elseif ($nomor <= $wacana_maks) $pakai = $wacana;
                else { $wacana = ''; $wacana_maks = 0; }                                       // melewati rentang: wacana selesai
            }
            $qs[] = ['no' => $nomor, 'teks' => trim($teks), 'opsi' => [], 'kunci' => null, 'daftar_tabel' => false, 'bagian' => $jb, 'catatan' => [], 'gbr' => $tunda, 'wacana' => $pakai, 'jodoh' => null, 'ketik' => false];
            $tunda = [];
        };
        $mentah = preg_split('/\R/u', (string)$text);
        $lines = $this->siapkan_baris($mentah);
        $dalam_daftar = false;
        // bila huruf opsi diketik manual (a. b. c.), penomoran otomatis Word ("- ") hanya dipakai untuk soal, bukan opsi
        $huruf_ketik = 0;
        foreach ($mentah as $l) if (preg_match('/^\s*\(?[A-Ja-j](?:\s*[\.\)]|\t)\s*\S/u', $l)) $huruf_ketik++;
        $jml_dash = 0;
        foreach ($mentah as $l) if (preg_match('/^\s*-\s+\S/u', $l)) $jml_dash++;
        $dash_soal = $huruf_ketik >= 3 && $huruf_ketik >= 0.3 * $jml_dash;
        // dokumen campuran (sebagian soal berhuruf ketik, sebagian opsinya bernomor otomatis "- "):
        // deretan 2-6 baris "- " pendek tepat sesudah kalimat soal "- ...." (bukan baris yang mirip soal) adalah opsi, bukan soal-soal terpisah
        $dash_opsi = [];
        if ($dash_soal) {
            $jl = count($lines);
            for ($i = 0; $i < $jl; $i++) {
                if (!preg_match('/^\s*-\s+(.*)$/su', $lines[$i], $q0) || !$this->mirip_soal($q0[1])) continue;
                $run = [];
                for ($j = $i + 1; $j < $jl; $j++) {
                    if (trim($lines[$j]) === '') continue;
                    if (preg_match('/^\s*-\s+(.*)$/su', $lines[$j], $q1) && !$this->mirip_soal($q1[1]) && !preg_match(self::POLA_OPSI, $lines[$j])) $run[] = $j; else break;
                }
                $akhir_ok = !isset($lines[$j]) || !preg_match(self::POLA_OPSI, $lines[$j]);   // bila disusul "a." berhuruf, baris terakhir justru soal
                if (count($run) >= 2 && count($run) <= 6 && $akhir_ok) foreach ($run as $r) $dash_opsi[$r] = true;
            }
        }
        // dokumen yang soal DAN opsinya sama-sama bernomor otomatis ("- "): perkirakan jumlah opsi per soal dari baris yang jelas berupa soal
        $m_dash = 0;
        if (!$dash_soal) {
            $ukuran = []; $n = -1;
            foreach ($lines as $l) {
                if (preg_match(self::POLA_OPSI, $l)) { if ($n >= 0) $n++; continue; }   // opsi yang hurufnya diketik (juga "- a. ...")
                if (!preg_match('/^\s*-\s+(.*)$/su', $l, $mm)) continue;
                if ($this->mirip_soal($mm[1])) { if ($n >= 0) $ukuran[] = $n; $n = 0; } elseif ($n >= 0) $n++;
            }
            if ($n >= 0) $ukuran[] = $n;
            $f = array_count_values(array_filter($ukuran, function ($u) { return $u >= 2 && $u <= 6; }));
            if ($f) { arsort($f); $kk = key($f); if ($f[$kk] >= min(3, count($ukuran))) $m_dash = (int)$kk; }
        }
        // isi tabel ([TABEL] ... [/TABEL]) ikut ke teks soal apa adanya, tidak dibaca sebagai nomor/opsi
        $punya_tutup = strpos((string)$text, '[/TABEL]') !== false; $dalam_tabel = false;
        $peta = []; $mode_kunci = false;   // daftar kunci terpisah: nomor => huruf
        $jd_mode = '';   // di bagian menjodohkan: '' | 'kunci'
        foreach ($lines as $li => $line) {
            $t = rtrim($line);
            if (trim($t) === '') continue;
            if ($punya_tutup) {
                if (preg_match('/^\[TABEL\]/', trim($t))) $dalam_tabel = true;
                if ($dalam_tabel) {
                    if (!$cur && $jb === 'jodoh') { $baru(0, 'Jodohkan pernyataan di kolom kiri dengan pasangannya di kolom kanan.'); $cur =& $qs[count($qs) - 1]; $cur['jodoh'] = ['baris' => [], 'kolom' => [], 'pas' => []]; }
                    if ($cur) $cur['teks'] .= "\n" . trim($t);
                    if (preg_match('/^\[\/TABEL\]/', trim($t))) $dalam_tabel = false;
                    continue;
                }
            }
            // hiasan penutup ("***SELAMAT MENGERJAKAN***") bukan bagian soal
            if (preg_match('/^[\*=_~]+\s*selamat\b/iu', trim($t)) || preg_match('/^[\*=_~\-\s]{3,}.*[\*=_~\-]{3,}\s*$/u', trim($t))) continue;
            // baris label di bawah gambar ("   b.   c." dengan a. otomatis dari Word): gambar-gambar di atasnya adalah opsi A, B, C
            if ($cur && !$cur['opsi'] && preg_match('/^\s*(?:-\s*)?(?:[aA][\.\)]\s*)?[bB][\.\)](?:\s*[cC][\.\)])?(?:\s*[dD][\.\)])?(?:\s*[eE][\.\)])?\s*$/u', $t)) {
                preg_match_all('/([a-eA-E])[\.\)]/u', $t, $lb);
                $this->opsi_dari_gambar($cur, ord(strtoupper(end($lb[1]))) - 64);
                continue;
            }
            // tabel daftar soal: tidak dipecah oleh mode cepat
            if (preg_match('/^\[DAFTAR SOAL TABEL\]/', trim($t))) { $dalam_daftar = true; $baru(0, '[Tabel daftar soal]'); $cur =& $qs[count($qs) - 1]; $cur['daftar_tabel'] = true; continue; }
            if (preg_match('/^\[\/DAFTAR SOAL TABEL\]/', trim($t))) { $dalam_daftar = false; continue; }
            if ($dalam_daftar) { $cur['teks'] .= "\n" . $t; continue; }

            // judul bagian (huruf kapital semua, atau diawali kata Bagian/Soal/Tipe/Jenis): ganti jenis soal, bukan lanjutan soal sebelumnya
            $judul = trim($t);
            $awalan = preg_match('/^\s*([A-Z]|[IVX]{1,4})\s*[\.\)]/u', $judul, $mp) ? $mp[1] : '';   // huruf besar / romawi di depan
            $jadi_opsi = $cur && $awalan !== '' && strlen($awalan) === 1 && $awalan === chr(65 + count($cur['opsi']));   // huruf itu justru giliran opsi berikutnya
            if (mb_strlen($judul) <= 120 && preg_match(self::POLA_BAGIAN, $judul, $mb)
                && ($judul === mb_strtoupper($judul) || preg_match('/^(?:bagian|soal|tipe|jenis)\b/iu', $judul) || ($awalan !== '' && !$jadi_opsi))) {
                $kw = mb_strtolower(preg_replace('/\s+/', ' ', $mb[1]));
                if (strpos($kw, 'kompleks') !== false) $jb = 'pgk';
                elseif (strpos($kw, 'pilihan') === 0) $jb = 'pg';
                elseif ($kw === 'menjodohkan') $jb = 'jodoh';
                elseif (strpos($kw, 'isian') === 0) $jb = 'isian';
                else $jb = 'uraian';
                unset($cur); $cur = null;   // kalimat petunjuk sesudah judul tidak boleh menempel ke soal sebelumnya
                $mode_kunci = false; $wacana = ''; $wacana_maks = 0; $jd_mode = '';
                continue;
            }
            // bagian MENJODOHKAN: baris bernomor = lajur kiri, baris berhuruf = lajur kanan, "Kunci: 1-C 2-A" = pasangan
            if ($jb === 'jodoh' && !$dalam_daftar) {
                $pj = trim($t);
                if (!$cur || empty($cur['jodoh'])) {
                    if (preg_match(self::POLA_NOMOR, $pj) || preg_match(self::POLA_OPSI, $pj)) {
                        // belum ada soal menjodohkan: petunjuk (kalau ada) sudah dibuang bersama judul; mulai soal dari baris ini
                        $baru(0, 'Jodohkan pernyataan di kolom kiri dengan pasangannya di kolom kanan.'); $cur =& $qs[count($qs) - 1];
                        $cur['jodoh'] = ['baris' => [], 'kolom' => [], 'pas' => []];
                    } elseif (!$cur && !preg_match('/^(?:kunci|jawaban)\b/iu', $pj)) {
                        // kalimat petunjuk di bawah judul MENJODOHKAN (biasanya disusul tabel) = teks soal
                        $baru(0, $pj); $cur =& $qs[count($qs) - 1];
                        $cur['jodoh'] = ['baris' => [], 'kolom' => [], 'pas' => []];
                        continue;
                    }
                }
                if ($cur && !empty($cur['jodoh'])) {
                    $kj = preg_match('/^(?:kunci|jawaban)(?:\s+jawaban)?\s*[:=]?\s*(.*)$/iu', $pj, $mk);
                    if ($kj) { $jd_mode = 'kunci'; $pj = trim($mk[1]); }
                    if ($jd_mode === 'kunci') {
                        foreach ($this->pasangan_kunci($pj) as $n => $k) $cur['jodoh']['pas'][$n] = $k;
                        continue;
                    }
                    if (preg_match(self::POLA_OPSI, $pj, $mo)) { $cur['jodoh']['kolom'][] = trim($mo[2]); continue; }
                    if (preg_match(self::POLA_NOMOR, $pj, $mn)) { $cur['jodoh']['baris'][] = trim($mn[2]); continue; }
                    // lanjutan baris sebelumnya
                    if ($cur['jodoh']['kolom']) { $kk = count($cur['jodoh']['kolom']) - 1; $cur['jodoh']['kolom'][$kk] .= ' ' . $pj; }
                    elseif ($cur['jodoh']['baris']) { $kk = count($cur['jodoh']['baris']) - 1; $cur['jodoh']['baris'][$kk] .= ' ' . $pj; }
                    continue;
                }
            }
            // teks bacaan (wacana): kalimat pengantar + paragrafnya berlaku untuk soal-soal sesudahnya, tidak menempel ke opsi terakhir
            $opsi_lengkap = $cur && $cur['opsi'] && count($cur['opsi']) >= ($m_dash > 0 ? $m_dash : 4);
            if ((!$cur || $opsi_lengkap || ($cur && $cur['kunci'] !== null)) && preg_match(self::POLA_WACANA, trim($t))) {
                unset($cur); $cur = null; $wacana = trim($t); $wacana_maks = 0;
                // rentang soal yang memakai teks ini: "soal nomor 2 dan 3", "nomor 4 sampai 6", "nomor 4-6"
                if (preg_match('/nomor\s+(.*)$/iu', $wacana, $mr) && preg_match_all('/\d{1,3}/', $mr[1], $mn)) $wacana_maks = (int)max($mn[0]);
                foreach ($tunda as $mk) $wacana .= "\n" . $mk;   // gambar yang menunggu = bagian dari teks bacaan ini
                $tunda = [];
                continue;
            }
            if (!$cur && $wacana !== '' && !preg_match(self::POLA_NOMOR, $t) && !preg_match('/^\s*-\s+/u', $t)) { $wacana .= "\n" . trim($t); continue; }

            // daftar kunci terpisah: judul "Kunci Jawaban" lalu "1. B  2. C ...", atau satu baris berisi banyak pasangan
            $pt = trim($t);
            if (preg_match('/^(?:kunci|jawaban)(?:\s+jawaban)?\s*:?\s*$/iu', $pt)) { $mode_kunci = true; continue; }
            $pas = $this->pasangan_kunci($pt);
            if ($pas) {
                $tanpa_judul = preg_replace('/^(?:kunci|jawaban)(?:\s+jawaban)?\s*[:=]?/iu', '', $pt);
                $sisa = trim((string)preg_replace(self::POLA_PASANG, '', $tanpa_judul), " \t,;");
                $berjudul = (bool)preg_match('/^(?:kunci|jawaban)/iu', $pt);
                if ($sisa === '' && ($mode_kunci || count($pas) >= 3 || ($berjudul && count($pas) >= 2))) {
                    foreach ($pas as $n => $k) $peta[$n] = $k;
                    continue;
                }
            }
            $mode_kunci = false;

            if (preg_match(self::POLA_KUNCI, trim($t), $m) && $cur) { $cur['kunci'] = trim($m[1]); continue; }

            // baris dengan beberapa opsi sebaris: "a. x<tab>b. y"
            $bagian = array_values(array_filter(preg_split('/(?:\t+|\s{2,})(?=\(?[A-Ja-j]\s*[\.\)]\s)/u', $t), function ($b) { return trim($b) !== ''; }));   // spasi di depan "a." menghasilkan bagian kosong
            if ($cur && count($bagian) > 1 && preg_match(self::POLA_OPSI, $bagian[0])) {
                foreach ($bagian as $b) if (preg_match(self::POLA_OPSI, $b, $m)) $cur['opsi'][] = ['h' => strtoupper($m[1]), 't' => trim($m[2])];
                continue;
            }
            if ($cur && preg_match(self::POLA_OPSI, $t, $m) && $this->urutan_cocok($cur, $m[1])) {
                $cur['opsi'][] = ['h' => strtoupper($m[1]), 't' => trim($m[2])];
                continue;
            }
            if (preg_match(self::POLA_NOMOR, $t, $m)) { $baru((int)$m[1], $m[2]); $cur =& $qs[count($qs) - 1]; $cur['ketik'] = true; continue; }
            // "- " = penomoran otomatis Word: soal baru jika soal sekarang sudah lengkap (>=2 opsi) atau belum ada soal
            if (preg_match('/^\s*-\s+(.*)$/su', $t, $m)) {
                $mir = $this->mirip_soal($m[1]);
                if (isset($dash_opsi[$li]) && $cur && $cur['kunci'] === null) { $cur['opsi'][] = ['h' => $this->huruf_kosong($cur), 't' => trim($m[1])]; continue; }
                // soal dua baris (baris pertama tanpa penutup, baris kedua berakhir "…"): satu soal, bukan dua
                if (!$dash_soal && $cur && !$cur['opsi'] && $cur['kunci'] === null && $mir && !$this->mirip_soal($cur['teks'])) { $cur['teks'] .= "\n" . trim($m[1]); continue; }
                if ($dash_soal || !$cur || $cur['kunci'] !== null || $mir || count($cur['opsi']) >= ($m_dash > 0 ? $m_dash : 4)) { $baru(0, $m[1]); $cur =& $qs[count($qs) - 1]; continue; }
                $cur['opsi'][] = ['h' => $this->huruf_kosong($cur), 't' => trim($m[1])];
                continue;
            }
            if ($cur) {
                $hanya_gambar = (bool)preg_match('/^(?:\s*\[\[IMG:\d+\]\]\s*)+$/u', $t);
                // gambar sendirian tepat sebelum soal yang berbunyi "perhatikan gambar di atas/berikut" padahal soal sekarang tidak menyebut gambar: milik soal berikutnya
                if ($hanya_gambar && !$cur['opsi'] && !$cur['daftar_tabel'] && !preg_match(self::POLA_RUJUK_GAMBAR, $cur['teks']) && strpos($cur['teks'], '[[IMG:') === false) {
                    $nx = null;
                    for ($z = $li + 1; $z < count($lines); $z++) if (trim($lines[$z]) !== '') { $nx = trim($lines[$z]); break; }
                    if ($nx !== null && (preg_match(self::POLA_NOMOR, $nx, $mx) || preg_match('/^-\s+(.*)$/su', $nx, $mx)) && preg_match(self::POLA_RUJUK_GAMBAR, $mx[count($mx) - 1])) {
                        preg_match_all('/\[\[IMG:\d+\]\]/', $t, $mk); $tunda = array_merge($tunda, $mk[0]); continue;
                    }
                }
                $n_lengkap = $m_dash > 0 ? $m_dash : 4;
                if ($cur['opsi'] && count($cur['opsi']) >= $n_lengkap) {
                    // opsi sudah lengkap: gambar di antara dua soal milik soal berikutnya
                    if ($hanya_gambar) { preg_match_all('/\[\[IMG:\d+\]\]/', $t, $mk); $tunda = array_merge($tunda, $mk[0]); continue; }
                    // baris biasa berawal huruf besar sesudah opsi lengkap = awal soal berikutnya (nomornya otomatis di baris sesudahnya)
                    if ($m_dash > 0 && preg_match('/^\s*\p{Lu}/u', $t)) { $baru(0, trim($t)); $cur =& $qs[count($qs) - 1]; continue; }
                }
                if ($cur['opsi']) { $n = count($cur['opsi']) - 1; $cur['opsi'][$n]['t'] = trim($cur['opsi'][$n]['t'] . ' ' . trim($t)); }   // lanjutan opsi
                else $cur['teks'] .= "\n" . trim($t);                                                            // lanjutan soal / tabel
            }
        }
        unset($cur);
        $qs = $this->urai_daftar_tabel($qs);
        if ($tunda && $qs) { $zz = count($qs) - 1; $qs[$zz]['gbr'] = array_merge($qs[$zz]['gbr'], $tunda); }
        // baris "1. B" di akhir dokumen yang terbaca sebagai soal tanpa opsi = entri daftar kunci, bukan soal
        while ($qs) {
            $k = count($qs) - 1; $l = $qs[$k];
            if ($l['opsi'] || $l['kunci'] !== null || $l['daftar_tabel'] || !preg_match('/^[A-Ja-j](?:\s*(?:,|&|dan)\s*[A-Ja-j])*$/u', trim($l['teks']))) break;
            $peta[$l['no']] = trim($l['teks']);
            array_pop($qs);
        }
        if ($peta) foreach (array_keys($qs) as $i) {
            if ($qs[$i]['kunci'] === null && count($qs[$i]['opsi']) >= 2 && isset($peta[$qs[$i]['no']])) $qs[$i]['kunci'] = $peta[$qs[$i]['no']];
        }
        return $qs;
    }

    /** Huruf opsi terkecil yang belum dipakai (opsi bernomor otomatis Word yang hurufnya tidak tertulis) */
    private function huruf_kosong($cur)
    {
        $pakai = [];
        foreach ($cur['opsi'] as $o) $pakai[$o['h']] = true;
        for ($i = 0; $i < 10; $i++) if (!isset($pakai[chr(65 + $i)])) return chr(65 + $i);
        return 'J';
    }

    /**
     * Baris label "b. c." di bawah deretan gambar: gambar-gambar tepat di atasnya (di akhir teks soal) adalah opsi A, B, C.
     * Gambar boleh ada di baris sendiri, atau sebagian menempel di ujung kalimat soal. Bila jumlahnya tak cocok, teks soal dibiarkan.
     */
    private function opsi_dari_gambar(&$cur, $n)
    {
        $baris = explode("\n", $cur['teks']);
        $gabung = []; $hapus_g = []; $solo = []; $hapus_s = []; $c = 0;
        for ($i = count($baris) - 1; $i >= 0 && count($gabung) < $n; $i--) {   // kumpulkan gambar dari bawah sampai sebanyak label
            $b = trim($baris[$i]);
            if ($b === '') continue;
            if (preg_match('/^(?:\[\[IMG:\d+\]\]\s*)+$/u', $b)) {
                preg_match_all('/\[\[IMG:\d+\]\]/', $b, $mm);
                $gabung = array_merge($mm[0], $gabung); $hapus_g[$i] = null;
                $solo = array_merge($mm[0], $solo); $hapus_s[$i] = null;
                $c++; continue;
            }
            if (count($gabung) < $n && preg_match('/^(.*?)((?:\s*\[\[IMG:\d+\]\])+)\s*$/su', $b, $mm)) {
                preg_match_all('/\[\[IMG:\d+\]\]/', $mm[2], $m2);
                $gabung = array_merge($m2[0], $gabung); $hapus_g[$i] = $mm[1];
            }
            break;
        }
        if (count($gabung) === $n) { $ambil = $gabung; $hapus = $hapus_g; }
        elseif (count($solo) === $n) { $ambil = $solo; $hapus = $hapus_s; }
        else return false;
        foreach ($hapus as $i => $sisa) { if ($sisa === null) unset($baris[$i]); else $baris[$i] = rtrim($sisa); }
        $cur['teks'] = trim(implode("\n", $baris));
        $cur['opsi'] = [];
        foreach ($ambil as $k => $mk) $cur['opsi'][] = ['h' => chr(65 + $k), 't' => $mk];
        return true;
    }

    /** Baris bernomor otomatis yang jelas berupa kalimat soal (berakhir ... ? : atau sangat panjang), bukan opsi pendek */
    private function mirip_soal($s)
    {
        $x = trim(preg_replace('/\[\[(?:IMG|EQ|KUNCI)[^\]]*\]\]/u', '', (string)$s));
        if ($x === '') return false;
        return (bool)preg_match('/(?:…|\.{2,}|\?|!|:)[\.\s]*$/u', $x) || mb_strlen($x) >= 120;
    }

    /** Ambil pasangan "nomor. huruf" dari satu baris -> [nomor => 'B' atau 'A, C'] */
    private function pasangan_kunci($s)
    {
        $r = [];
        if (preg_match_all(self::POLA_PASANG, $s, $mm, PREG_SET_ORDER)) foreach ($mm as $m) $r[(int)$m[1]] = $m[2];
        return $r;
    }

    /**
     * Rapikan baris sebelum dibaca: spasi khusus (NBSP dll.) jadi spasi biasa, karakter tak terlihat dibuang,
     * dan baris yang memuat soal + opsi sekaligus ("1. ... adalah ...  A. x  B. y  C. z") dipecah per baris.
     */
    private function siapkan_baris(array $lines)
    {
        $o = []; $dalam = false;
        foreach ($lines as $line) {
            $line = preg_replace('/[\x{00A0}\x{1680}\x{2000}-\x{200A}\x{202F}\x{205F}\x{3000}]/u', ' ', (string)$line);
            $line = preg_replace('/[\x{200B}-\x{200D}\x{2060}\x{FEFF}\x{00AD}]/u', '', $line);
            $t = trim($line);
            if (preg_match('/^\[DAFTAR SOAL TABEL\]/', $t)) $dalam = true;
            if ($dalam || $t === '' || $t[0] === '|' || $t[0] === '[') {
                $o[] = $line;
                if (preg_match('/^\[\/DAFTAR SOAL TABEL\]/', $t)) $dalam = false;
                continue;
            }
            foreach ($this->pecah_inline($line) as $b) $o[] = $b;
        }
        return $o;
    }

    /** Satu baris berisi rantai A. B. C. ... berurutan -> [teks sebelum A, "A. ...", "B. ...", ...]; selain itu baris apa adanya */
    private function pecah_inline($line)
    {
        // baris yang isinya HANYA label ("a.<tab>b.<tab>c.<tab>d." di bawah deretan gambar opsi) jangan dipecah jadi opsi kosong:
        // baca() memakainya untuk menandai gambar-gambar di atasnya sebagai opsi A, B, C, D
        if (preg_match('/^\s*(?:[-–•▪●]\s+)?(?:\(?[A-Ja-j]\s*[\.\)]\s*){2,}$/u', $line)) return [$line];
        if (!preg_match_all('/(?<![\p{L}\p{N}])\(?([A-Ja-j])\s*[\.\)]\s+/u', $line, $mm, PREG_SET_ORDER | PREG_OFFSET_CAPTURE)) return [$line];
        $pen = [];
        foreach ($mm as $m) $pen[] = ['h' => strtoupper($m[1][0]), 's' => $m[0][1], 'e' => $m[0][1] + strlen($m[0][0])];
        $n = count($pen);
        for ($a = 0; $a < $n; $a++) {
            if ($pen[$a]['h'] !== 'A') continue;
            $rantai = [$pen[$a]]; $harap = 'B';
            for ($j = $a + 1; $j < $n; $j++) {
                if ($pen[$j]['h'] !== $harap) continue;
                $rantai[] = $pen[$j]; $harap = chr(ord($harap) + 1);
                if ($harap > 'J') break;
            }
            $k = count($rantai);
            $awal = trim(substr($line, 0, $rantai[0]['s']));
            // dua opsi sebaris tanpa teks di depan ("   a. x<tab><tab>b. y"): sah bila dipisah tab / spasi ganda
            $dua_sebaris = ($awal === '' && $k === 2 && preg_match('/(?:\t|\s{2,})$/u', substr($line, 0, $rantai[1]['s'])));
            $layak = ($awal === '' && ($k >= 3 || $dua_sebaris)) || ($awal !== '' && ($k >= 3 || ($k >= 2 && preg_match('/^\d{1,3}\s*[\.\)]/', $awal))));
            if (!$layak) continue;
            $out = [];
            if ($awal !== '') $out[] = $awal;
            for ($x = 0; $x < $k; $x++) {
                $ke = ($x + 1 < $k) ? $rantai[$x + 1]['s'] : strlen($line);
                $out[] = $rantai[$x]['h'] . '. ' . trim(substr($line, $rantai[$x]['e'], $ke - $rantai[$x]['e']));
            }
            return $out;
        }
        // rantai yang dimulai dari "b.": huruf "a." ditulis otomatis oleh daftar bernomor Word, jadi teks sebelum "b." adalah opsi A
        for ($a = 0; $a < $n; $a++) {
            if ($pen[$a]['h'] === 'A') break;
            if (!in_array($pen[$a]['h'], ['B', 'C'], true)) continue;
            $rantai = [$pen[$a]]; $harap = chr(ord($pen[$a]['h']) + 1);
            for ($j = $a + 1; $j < $n; $j++) {
                if ($pen[$j]['h'] !== $harap) continue;
                $rantai[] = $pen[$j]; $harap = chr(ord($harap) + 1);
                if ($harap > 'J') break;
            }
            $depan = substr($line, 0, $rantai[0]['s']);
            $awal = trim(preg_replace('/^\s*[-–•▪●]\s+/u', '', $depan));
            if (count($rantai) >= ($pen[$a]['h'] === 'B' ? 2 : 1) && $awal !== '' && preg_match('/(?:\t|\s{2,})$/u', $depan) && !preg_match('/^\d{1,3}\s*[\.\)]\s/u', $awal)) {
                $out = ['A. ' . $awal];
                $k = count($rantai);
                for ($x = 0; $x < $k; $x++) {
                    $ke = ($x + 1 < $k) ? $rantai[$x + 1]['s'] : strlen($line);
                    $out[] = $rantai[$x]['h'] . '. ' . trim(substr($line, $rantai[$x]['e'], $ke - $rantai[$x]['e']));
                }
                return $out;
            }
        }
        return [$line];
    }

    /** Huruf opsi harus berurutan (a, b, c...) agar kalimat berawalan "a." di tengah soal tidak salah dibaca opsi */
    private function urutan_cocok($cur, $huruf)
    {
        $h = strtoupper($huruf);
        if (!$cur['opsi']) return $h === 'A';
        foreach ($cur['opsi'] as $o) if ($o['h'] === $h) return false;
        return (ord($h) - 65) <= count($cur['opsi']) + 1;   // boleh melompat satu huruf (a, c lalu b, d)
    }

    /** Isi blok [TABEL] -> baris-baris sel: [['1. Kucing', 'a. Mengeong'], ...] */
    private function sel_tabel($teks)
    {
        $o = [];
        foreach (preg_split('/\R/u', (string)$teks) as $l) {
            $l = trim($l);
            if ($l === '' || $l[0] === '[') continue;
            $o[] = array_map('trim', explode('|', $l));
        }
        return $o;
    }

    /**
     * Soal menjodohkan -> item tipe 3 (baris, kolom, pasangan) bergaya Ai_converter->bersihkan(); null bila tidak bisa dirakit.
     * Sumber: baris bernomor + berhuruf di bagian MENJODOHKAN, atau tabel dua kolom ("1. kiri | a. kanan") di dalam soal.
     * Pasangan hanya diisi bila ada kunci tertulis ("Kunci: 1-C 2-A"); tidak pernah ditebak dari letak baris.
     */
    private function bentuk_jodoh($q, $teks, array $pesan)
    {
        $baris = []; $kolom = []; $pas = [];
        if (!empty($q['jodoh'])) { $baris = $q['jodoh']['baris']; $kolom = $q['jodoh']['kolom']; $pas = $q['jodoh']['pas']; }
        $pert = trim(preg_replace('/\[TABEL\].*?\[\/TABEL\]/s', '', $teks));
        if (!$baris && !$kolom && preg_match('/\[TABEL\]\s*\n(.*?)\n?\s*\[\/TABEL\]/s', $teks, $mt)) {
            $rows = $this->sel_tabel($mt[1]);
            if ($rows && count($rows[0]) >= 2) {
                $judul = !preg_match('/^\(?\d+\s*[\.\)]|^[A-Ja-j]\s*[\.\)]/u', $rows[0][0]) && (!isset($rows[1]) || preg_match('/^\(?\d+\s*[\.\)]/u', $rows[1][0]) || preg_match('/kolom|pernyataan|premis|pasangan|jawaban|lajur/iu', implode(' ', $rows[0])));
                if ($judul) array_shift($rows);
                foreach ($rows as $r) {
                    if (trim($r[0]) !== '') $baris[] = trim(preg_replace('/^\(?\d+\s*[\.\)]\s*/u', '', $r[0]));
                    if (isset($r[1]) && trim($r[1]) !== '') $kolom[] = trim(preg_replace('/^\(?[A-Ja-j]\s*[\.\)]\s*/u', '', $r[1]));
                }
            }
        }
        $baris = array_values(array_filter(array_map('trim', $baris), 'strlen'));
        $kolom = array_values(array_filter(array_map('trim', $kolom), 'strlen'));
        if (!$baris || count($kolom) < 2) return null;
        if (!$pas && $q['kunci'] !== null) $pas = $this->pasangan_kunci((string)$q['kunci']);
        $pasangan = [];
        foreach ($pas as $n => $hs) {
            if ($n < 1 || $n > count($baris)) continue;
            preg_match_all('/[A-Ja-j]/u', (string)$hs, $mh);
            $h = array_values(array_unique(array_map('strtoupper', $mh[0])));
            if ($h) $pasangan[] = ['baris' => (int)$n, 'kolom' => $h];
        }
        if (!$pasangan) $pesan[] = 'Kunci pasangan tidak ditemukan: isi di berkas hasil';
        if (count($baris) !== count($kolom)) $pesan[] = 'Jumlah lajur kiri (' . count($baris) . ') dan kanan (' . count($kolom) . ') berbeda: periksa';
        if ($pert === '') $pert = 'Jodohkan pernyataan di kolom kiri dengan pasangannya di kolom kanan.';
        return ['tipe' => 3, 'pertanyaan' => $pert, 'baris' => $baris, 'kolom' => $kolom, 'pasangan' => $pasangan, 'kunci_ai' => false, '_pesan' => $pesan];
    }

    /**
     * Tabel daftar soal (tabel >= 5 baris, tiap baris satu soal) -> soal-soal biasa.
     * Judul kolom dikenali: No | Soal/Pertanyaan | A B C D (E) / Opsi A.. / Pilihan A.. | Kunci/Jawaban. Tanpa judul yang jelas dibiarkan (mode Gemini).
     * Tabel dua kolom "1. kiri | a. kanan" adalah soal menjodohkan, bukan daftar soal.
     */
    private function urai_daftar_tabel(array $qs)
    {
        $out = [];
        foreach ($qs as $q) {
            if (empty($q['daftar_tabel'])) { $out[] = $q; continue; }
            $rows = $this->sel_tabel(preg_replace('/^\[Tabel daftar soal\]\s*/u', '', $q['teks']));
            $baru = $this->daftar_dari_baris($rows, $q);
            if ($baru === null) { $out[] = $q; continue; }
            foreach ($baru as $b) $out[] = $b;
        }
        return $out;
    }

    private function daftar_dari_baris(array $rows, array $dasar)
    {
        if (count($rows) < 2) return null;
        $nc = max(array_map('count', $rows));
        $pj = function ($r, $k) { return isset($r[$k]) ? trim($r[$k]) : ''; };
        // dua kolom, kiri bernomor + kanan berhuruf = menjodohkan
        if ($nc === 2) {
            $n_kiri = 0; $n_kanan = 0;
            foreach ($rows as $r) { if (preg_match('/^\(?\d+\s*[\.\)]/u', $pj($r, 0))) $n_kiri++; if (preg_match('/^\(?[A-Ja-j]\s*[\.\)]/u', $pj($r, 1))) $n_kanan++; }
            if ($n_kiri >= 2 && $n_kanan >= 2) {
                $q = $dasar; $q['daftar_tabel'] = false; $q['bagian'] = 'jodoh';
                $q['teks'] = "[TABEL]\n" . implode("\n", array_map(function ($r) { return implode(' | ', $r); }, $rows)) . "\n[/TABEL]";
                return [$q];
            }
        }
        // baris judul
        $col = ['no' => -1, 'soal' => -1, 'opsi' => [], 'kunci' => -1];
        foreach ($rows[0] as $k => $h) {
            $h = mb_strtolower(trim(preg_replace('/\[\[.*?\]\]/u', '', $h)));
            if (preg_match('/^(?:no\.?|nomor)$/u', $h)) $col['no'] = $k;
            elseif (preg_match('/^(?:soal|pertanyaan)$/u', $h)) $col['soal'] = $k;
            elseif (preg_match('/^(?:(?:opsi|pilihan)\s*)?([a-e])$/u', $h, $m)) $col['opsi'][ord($m[1]) - 97] = $k;
            elseif (preg_match('/^(?:kunci|jawaban)(?:\s+jawaban)?$/u', $h)) $col['kunci'] = $k;
        }
        if ($col['soal'] < 0 || count($col['opsi']) + ($col['kunci'] >= 0 ? 1 : 0) < 1) return null;   // judul tidak jelas: jangan menebak
        ksort($col['opsi']);
        $hasil = [];
        foreach (array_slice($rows, 1) as $r) {
            $tk = $pj($r, $col['soal']);
            if ($tk === '') continue;
            $no = $col['no'] >= 0 ? (int)preg_replace('/\D/', '', $pj($r, $col['no'])) : 0;
            $opsi = [];
            foreach ($col['opsi'] as $hr => $k) { $t = $pj($r, $k); if ($t !== '') $opsi[] = ['h' => chr(65 + $hr), 't' => $t]; }
            $q = $dasar; $q['daftar_tabel'] = false; $q['no'] = $no ?: count($hasil) + 1;
            $q['teks'] = $tk; $q['opsi'] = $opsi; $q['kunci'] = $col['kunci'] >= 0 && $pj($r, $col['kunci']) !== '' ? $pj($r, $col['kunci']) : null;
            $hasil[] = $q;
        }
        return $hasil ?: null;
    }

    /** Satu soal mentah -> item bergaya Ai_converter->bersihkan() + _pesan */
    private function bentuk($q)
    {
        $pesan = isset($q['catatan']) ? $q['catatan'] : [];
        // penanda [[KUNCI]] (opsi bercetak tebal / bergaris bawah / merah): jadi kunci bila hanya sebagian opsi yang bertanda
        $tanda = [];
        foreach ($q['opsi'] as $ix => $o) {
            if (strpos($o['t'], '[[KUNCI]]') !== false) { $tanda[] = $o['h']; $q['opsi'][$ix]['t'] = trim(str_replace('[[KUNCI]]', '', $o['t'])); }
        }
        $q['teks'] = trim(str_replace('[[KUNCI]]', '', (string)$q['teks']));
        if ($q['kunci'] === null && $tanda && count($tanda) < count($q['opsi'])) $q['kunci'] = implode(',', $tanda);
        $ks = [];
        if ($q['kunci'] !== null) {
            $kraw = trim((string)$q['kunci']);
            // "C. karena a dan b ..." -> hanya "C" yang kunci; huruf lain di kalimat penjelasan diabaikan
            if (preg_match('/^\(?([A-Ja-j](?:\s*(?:,|;|&|dan)\s*[A-Ja-j])*)(?![\p{L}\p{N}])/u', $kraw, $km)) $kraw = $km[1];
            if (preg_match_all('/\b([A-J])\b/u', strtoupper($kraw), $mm)) $ks = array_values(array_unique($mm[1]));
        }
        $teks = trim(preg_replace('/\n{3,}/', "\n\n", $q['teks']));
        if (!empty($q['wacana'])) $teks = trim($q['wacana']) . "\n\n" . $teks;
        if (!empty($q['gbr'])) $teks = trim($teks . "\n" . implode(' ', $q['gbr']));
        // opsi diurutkan menurut hurufnya (tata letak dua kolom menulis a, c lalu b, d)
        usort($q['opsi'], function ($x, $y) { return strcmp($x['h'], $y['h']); });
        foreach ($q['opsi'] as $ix => $o) if ($o['h'] !== chr(65 + $ix)) { $pesan[] = 'Huruf opsi tidak berurutan/lengkap'; break; }
        $nopsi = count($q['opsi']);

        // soal menyebut gambar tetapi tidak ada penanda gambar sama sekali -> gambar gagal terbaca, minta unggah manual
        $semua = $teks . ' ' . implode(' ', array_map(function ($o) { return $o['t']; }, $q['opsi']));
        if (preg_match(self::POLA_RUJUK_GAMBAR, $teks)
            && strpos($semua, '[[IMG:') === false && strpos($teks, '[TABEL') === false)
            $pesan[] = 'Soal menyebut gambar tetapi gambarnya tidak terbaca: unggah manual';

        if ($q['daftar_tabel']) $pesan[] = 'Tabel daftar soal tidak dipecah mode cepat (pakai mode Gemini)';

        $bag = isset($q['bagian']) ? $q['bagian'] : '';
        if ($nopsi >= 2) {
            $tipe = (count($ks) > 1 || $bag === 'pgk' || preg_match(self::POLA_BANYAK, $teks)) ? 2 : 1;
            $opsi = [];
            foreach ($q['opsi'] as $o) {
                if ($o['t'] === '') { $pesan[] = 'Opsi ' . $o['h'] . ' kosong (mungkin berupa gambar): unggah manual'; $opsi[] = '[CEK]'; } else $opsi[] = $o['t'];
            }
            // soal tanpa gambar, tetapi hanya opsi A yang bergambar: gambar itu milik soal (Word menaruhnya di paragraf opsi pertama)
            if (strpos($teks, '[[IMG:') === false) {
                $ada = [];
                foreach ($opsi as $kx => $ox) if (strpos($ox, '[[IMG:') !== false) $ada[] = $kx;
                if (count($ada) === 1 && $ada[0] === 0 && preg_match_all('/\[\[IMG:\d+\]\]/', $opsi[0], $mk)) {
                    $opsi[0] = trim(preg_replace('/[ \t]*\[\[IMG:\d+\]\]/', '', $opsi[0]));
                    $teks .= "\n" . implode(' ', $mk[0]);
                    $pesan[] = 'Gambar yang menempel di opsi A dipindah ke soal: cek letaknya';
                }
            }
            $bs = $nopsi === 2 && preg_match(self::BENAR_SALAH, trim($opsi[0])) && preg_match(self::BENAR_SALAH, trim($opsi[1]));   // Benar/Salah, Ya/Tidak: dua opsi memang cukup
            if ($nopsi < 3 && !$bs) $pesan[] = 'Opsi kurang dari 3';
            if ($q['kunci'] === null) $pesan[] = 'Kunci tidak ditemukan';
            elseif (!$ks) $pesan[] = 'Kunci tidak terbaca';
            else foreach ($ks as $k) if (ord($k) - 65 >= $nopsi) { $pesan[] = 'Kunci ' . $k . ' tidak ada di opsi'; $ks = []; break; }
            if ($tipe === 2 && count($ks) < 2 && $q['kunci'] !== null) $pesan[] = 'PG kompleks tapi kunci kurang dari 2';
            return ['tipe' => $tipe, 'pertanyaan' => $teks, 'opsi' => $opsi, 'kunci' => $ks, 'kunci_ai' => false, '_pesan' => $pesan];
        }

        $jawab = $q['kunci'] !== null ? trim($q['kunci']) : '';
        if ($bag === 'jodoh' || !empty($q['jodoh']) || preg_match('/jodohkan|pasangkan|menjodohkan/iu', $teks)) {
            $j = $this->bentuk_jodoh($q, $teks, $pesan);
            if ($j) return $j;
            $pesan[] = 'Soal menjodohkan: pasangan tidak bisa dibaca mode cepat';
            $tipe = 5;
        } elseif (preg_match('/…|\.{3,}|_{3,}|titik-titik/u', $teks) && !preg_match('/uraikan|jelaskan|mengapa|bagaimana/iu', $teks)) $tipe = 4;   // kalimat rumpang = isian, walau ada di bagian uraian atau belum ada kunci
        elseif ($bag === 'uraian') $tipe = 5;
        elseif ($bag === 'isian') $tipe = 4;
        elseif (preg_match('/…|\.{3,}|_{3,}|titik-titik/u', $teks) && $jawab !== '') $tipe = 4;
        elseif ($jawab !== '' && mb_strlen($jawab) <= 40 && !preg_match('/uraikan|jelaskan|mengapa|bagaimana/iu', $teks)) $tipe = 4;
        else $tipe = 5;
        if ($tipe === 4 && $jawab === '') $pesan[] = 'Kunci tidak ditemukan';
        if ($nopsi === 1) $pesan[] = 'Hanya satu opsi terbaca';
        if ($nopsi === 0 && substr_count($teks, '[[IMG:') >= 2) $pesan[] = 'Ada beberapa gambar tanpa opsi teks: pilihan mungkin berupa gambar, periksa dan unggah manual';
        if (($bag === 'pg' || $bag === 'pgk') && $nopsi < 2) $pesan[] = 'Di bagian pilihan ganda tapi opsi tidak terbaca';
        return ['tipe' => $tipe, 'pertanyaan' => $teks, 'jawaban' => $jawab, 'kunci_ai' => false, '_pesan' => $pesan];
    }

    /**
     * Gambar yang sama persis (isi berkas identik) di satu soal cukup dipakai sekali: Word sering menyimpan gambar
     * yang sama dua kali (mis. satu di kotak teks, satu di baris biasa) sehingga soal tampil dengan gambar ganda.
     */
    public function hapus_gambar_ganda(array $soal, array $images)
    {
        $hash = [];
        foreach ($images as $n => $im) $hash[$n + 1] = md5((string)(isset($im['data']) ? $im['data'] : ''));
        foreach ($soal as $i => $q) {
            $lihat = [];
            $fn = function ($s) use (&$lihat, $hash) {
                return preg_replace_callback('/[ \t]*\[\[IMG:(\d+)\]\]/', function ($m) use (&$lihat, $hash) {
                    $h = isset($hash[(int)$m[1]]) ? $hash[(int)$m[1]] : 'n' . $m[1];
                    if (isset($lihat[$h])) return '';
                    $lihat[$h] = true;
                    return $m[0];
                }, (string)$s);
            };
            if (isset($q['pertanyaan'])) $soal[$i]['pertanyaan'] = trim($fn($q['pertanyaan']));
            if (!empty($q['opsi']) && is_array($q['opsi'])) foreach ($q['opsi'] as $k => $o) $soal[$i]['opsi'][$k] = trim($fn($o));
        }
        return $soal;
    }

    /** Teks mentah dengan spasi/tab/karakter khusus dibuat kelihatan (untuk pengecekan): · spasi, → tab, ⟨U+XXXX⟩ karakter lain */
    public function tampak($text, $maks = 6000)
    {
        $o = []; $no = 0;
        foreach (preg_split('/\R/u', mb_substr((string)$text, 0, $maks)) as $l) {
            $no++;
            $l = preg_replace_callback('/[^\x{21}-\x{7E}\p{L}\p{N}\p{P}\p{S}]/u', function ($m) {
                if ($m[0] === ' ') return '·';
                if ($m[0] === "\t") return '→';
                return '⟨U+' . strtoupper(ltrim(bin2hex(mb_convert_encoding($m[0], 'UCS-4BE', 'UTF-8')), '0')) . '⟩';
            }, $l);
            $o[] = sprintf('%3d│%s', $no, $l);
        }
        return implode("\n", $o);
    }

    /** Teks daftar "perlu dicek" untuk diunduh */
    public function daftar_txt(array $masalah)
    {
        if (!$masalah) return "Tidak ada soal yang perlu dicek.\n";
        $o = [];
        foreach ($masalah as $m) $o[] = 'No ' . $m['no'] . ': ' . implode(', ', $m['pesan']) . "\n   " . preg_replace('/\s+/', ' ', $m['teks']);
        return implode("\n\n", $o) . "\n";
    }
}