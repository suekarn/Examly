<?php
/**
 * rekap_xlsx.php
 * Pembuat file Excel "REKAP NILAI UJIAN" dengan tampilan yang sama persis
 * seperti file Nilai_Kelas_6_IPAS_*.xlsx (menu Rekap Nilai Examly).
 *
 * - Kompatibel PHP 7.3 (tanpa fn(), tanpa fitur PHP 7.4+).
 * - Hanya butuh ekstensi ZipArchive (php_zip, sudah aktif di XAMPP).
 * - Tidak butuh PhpSpreadsheet / composer.
 *
 * Contoh pemakaian:
 *   require_once __DIR__ . '/rekap_xlsx.php';
 *   rekap_xlsx_kirim(
 *       array('sekolah' => 'SD Negeri 14 Sungai Kunyit',
 *             'kelas'   => 'Kelas 6',
 *             'mapel'   => 'Pendidikan Pancasila dan Kewarganegaraan - PAS'),
 *       $rows,                       // lihat format di bawah
 *       'Nilai_Kelas_6_PPKn.xlsx'
 *   );
 *
 * Format $rows (satu elemen per siswa, sudah terurut):
 *   array('nama'=>'DHEA MEYRISKA', 'kelas'=>'Kelas 6', 'mapel'=>'IPAS',
 *         'benar'=>32, 'salah'=>8, 'skor'=>80,
 *         'progress'=>'100%',      // opsional, default 100%
 *         'status'=>'Selesai',     // opsional, default Selesai
 *         'kkm'=>70,               // opsional, KKM khusus baris ini (default REKAP_KKM)
 *         'diambil'=>'2026-12-05 07:37:38')  // opsional, waktu nilai diambil
 */

// Batas warna skor (ubah jika KKM sekolah berbeda)
if (!defined('REKAP_SKOR_HIJAU'))  define('REKAP_SKOR_HIJAU', 75);   // >= 75 hijau
if (!defined('REKAP_SKOR_KUNING')) define('REKAP_SKOR_KUNING', 60);  // >= 60 kuning, di bawahnya merah
// KKM: skor di bawah angka ini diberi keterangan "Remidi", selebihnya "Terlampaui" (sama seperti Ekspor Hasil Penilaian)
if (!defined('REKAP_KKM'))         define('REKAP_KKM', 70);

function rekap_xml($s)
{
    return htmlspecialchars((string)$s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
}

function rekap_sel_teks($ref, $style, $teks)
{
    return '<c r="' . $ref . '" s="' . $style . '" t="inlineStr"><is><t xml:space="preserve">'
        . rekap_xml($teks) . '</t></is></c>';
}

function rekap_sel_angka($ref, $style, $angka)
{
    return '<c r="' . $ref . '" s="' . $style . '"><v>' . $angka . '</v></c>';
}

function rekap_sel_kosong($ref, $style)
{
    return '<c r="' . $ref . '" s="' . $style . '"/>';
}

function rekap_tanggal_indonesia($ts = null)
{
    if ($ts === null) $ts = time();
    $hari  = array('Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu');
    $bulan = array('', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli',
                   'Agustus', 'September', 'Oktober', 'November', 'Desember');
    return $hari[(int)date('w', $ts)] . ', ' . (int)date('j', $ts) . ' '
        . $bulan[(int)date('n', $ts)] . ' ' . date('Y', $ts);
}

function rekap_format_desimal($x)
{
    // 80 -> "80", 27.5 -> "27,5"
    $s = rtrim(rtrim(number_format((float)$x, 1, '.', ''), '0'), '.');
    return str_replace('.', ',', $s === '' ? '0' : $s);
}

function rekap_styles_xml()
{
    return <<<'XMLSTYLES'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?><styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><numFmts count="1"><numFmt numFmtId="164" formatCode="0.0"/></numFmts><fonts count="10"><font><sz val="11"/><color rgb="FF000000"/><name val="Calibri"/><family val="2"/></font><font><b/><sz val="18"/><color rgb="FFFFFFFF"/><name val="Calibri"/><family val="2"/></font><font><b/><sz val="12"/><color rgb="FF1E3A8A"/><name val="Calibri"/><family val="2"/></font><font><b/><sz val="11"/><color rgb="FF1E3A8A"/><name val="Calibri"/><family val="2"/></font><font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/><family val="2"/></font><font><b/><sz val="11"/><color rgb="FF166534"/><name val="Calibri"/><family val="2"/></font><font><b/><sz val="11"/><color rgb="FF854D0E"/><name val="Calibri"/><family val="2"/></font><font><b/><sz val="11"/><color rgb="FF991B1B"/><name val="Calibri"/><family val="2"/></font><font><b/><sz val="11"/><color rgb="FF9A3412"/><name val="Calibri"/><family val="2"/></font><font><sz val="9"/><color rgb="FF64748B"/><name val="Calibri"/><family val="2"/></font></fonts><fills count="12"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FF1E3A8A"/><bgColor indexed="64"/></patternFill></fill><fill><patternFill patternType="solid"><fgColor rgb="FFDBEAFE"/><bgColor indexed="64"/></patternFill></fill><fill><patternFill patternType="solid"><fgColor rgb="FFEFF6FF"/><bgColor indexed="64"/></patternFill></fill><fill><patternFill patternType="solid"><fgColor rgb="FF2563EB"/><bgColor indexed="64"/></patternFill></fill><fill><patternFill patternType="solid"><fgColor rgb="FFF1F5F9"/><bgColor indexed="64"/></patternFill></fill><fill><patternFill patternType="solid"><fgColor rgb="FFDCFCE7"/><bgColor indexed="64"/></patternFill></fill><fill><patternFill patternType="solid"><fgColor rgb="FFFEF9C3"/><bgColor indexed="64"/></patternFill></fill><fill><patternFill patternType="solid"><fgColor rgb="FFFEE2E2"/><bgColor indexed="64"/></patternFill></fill><fill><patternFill patternType="solid"><fgColor rgb="FFBBF7D0"/><bgColor indexed="64"/></patternFill></fill><fill><patternFill patternType="solid"><fgColor rgb="FFFED7AA"/><bgColor indexed="64"/></patternFill></fill></fills><borders count="2"><border><left/><right/><top/><bottom/><diagonal/></border><border><left style="thin"><color rgb="FFCBD5E1"/></left><right style="thin"><color rgb="FFCBD5E1"/></right><top style="thin"><color rgb="FFCBD5E1"/></top><bottom style="thin"><color rgb="FFCBD5E1"/></bottom><diagonal/></border></borders><cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs><cellXfs count="16"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf><xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf><xf numFmtId="0" fontId="2" fillId="3" borderId="0" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf><xf numFmtId="0" fontId="3" fillId="4" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf><xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf><xf numFmtId="0" fontId="4" fillId="5" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf><xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf><xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf><xf numFmtId="0" fontId="0" fillId="6" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf><xf numFmtId="0" fontId="0" fillId="6" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf><xf numFmtId="164" fontId="5" fillId="7" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1" applyNumberFormat="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf><xf numFmtId="164" fontId="6" fillId="8" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1" applyNumberFormat="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf><xf numFmtId="164" fontId="7" fillId="9" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1" applyNumberFormat="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf><xf numFmtId="0" fontId="5" fillId="10" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf><xf numFmtId="0" fontId="8" fillId="11" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf><xf numFmtId="0" fontId="9" fillId="0" borderId="0" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf></cellXfs><cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>
XMLSTYLES;
}

/**
 * Membuat isi file .xlsx dan mengembalikannya sebagai string biner.
 */
function rekap_xlsx_buat(array $meta, array $rows)
{
    $sekolah = isset($meta['sekolah']) ? $meta['sekolah'] : 'SD Negeri 14 Sungai Kunyit';
    $kelas   = isset($meta['kelas'])   ? $meta['kelas']   : 'Semua';
    $mapel   = isset($meta['mapel'])   ? $meta['mapel']   : 'Semua';
    $tanggal = isset($meta['tanggal']) ? $meta['tanggal'] : rekap_tanggal_indonesia();

    // Statistik
    $jml = count($rows);
    $selesai = 0;
    $remidi = 0;
    $skorAll = array();
    $lebarMapel = 14;
    foreach ($rows as $r) {
        $st = isset($r['status']) ? $r['status'] : 'Selesai';
        if (strcasecmp($st, 'Selesai') === 0) $selesai++;
        $skorAll[] = (float)$r['skor'];
        $kkmIni = isset($r['kkm']) ? (float)$r['kkm'] : REKAP_KKM;
        if ((float)$r['skor'] < $kkmIni) $remidi++;
        $lm = function_exists('mb_strlen') ? mb_strlen($r['mapel'], 'UTF-8') : strlen($r['mapel']);
        if ($lm + 2 > $lebarMapel) $lebarMapel = $lm + 2;
    }
    if ($lebarMapel > 48) $lebarMapel = 48;
    $mengerjakan = $jml - $selesai;
    if ($jml > 0) {
        $rata = array_sum($skorAll) / $jml;
        $ringkasan = number_format($rata, 1, ',', '') . ' / ' . rekap_format_desimal(max($skorAll))
            . ' / ' . rekap_format_desimal(min($skorAll));
    } else {
        $ringkasan = '0,0 / 0 / 0';
    }
    $ketJumlah = $jml . ' siswa (' . $selesai . ' selesai, ' . $mengerjakan . ' masih mengerjakan), ' . $remidi . ' remidi (KKM ' . REKAP_KKM . ')';

    $kolom = array('A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J', 'K');

    $x  = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
    $x .= '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">';
    $x .= '<sheetPr><pageSetUpPr fitToPage="1"/></sheetPr>';
    $x .= '<sheetViews><sheetView showGridLines="0" workbookViewId="0"/></sheetViews>';
    $x .= '<sheetFormatPr defaultRowHeight="15"/>';
    $x .= '<cols>';
    $lebar = array(6, 32, 11, $lebarMapel, 10, 10, 11, 12, 16, 16, 20);
    foreach ($lebar as $i => $w) {
        $n = $i + 1;
        $x .= '<col min="' . $n . '" max="' . $n . '" width="' . $w . '" customWidth="1"/>';
    }
    $x .= '</cols><sheetData>';

    // Baris 1: judul
    $x .= '<row r="1" ht="36" customHeight="1">' . rekap_sel_teks('A1', 1, 'REKAP NILAI UJIAN');
    for ($i = 1; $i < 11; $i++) $x .= rekap_sel_kosong($kolom[$i] . '1', 1);
    $x .= '</row>';
    // Baris 2: nama sekolah
    $x .= '<row r="2" ht="24" customHeight="1">' . rekap_sel_teks('A2', 2, $sekolah);
    for ($i = 1; $i < 11; $i++) $x .= rekap_sel_kosong($kolom[$i] . '2', 2);
    $x .= '</row>';
    // Baris 3: spasi
    $x .= '<row r="3" ht="8" customHeight="1"/>';

    // Baris 4-8: kotak info
    $info = array(
        4 => array('Kelas', $kelas),
        5 => array('Mapel', $mapel),
        6 => array('Tanggal Cetak', $tanggal),
        7 => array('Jumlah Siswa', $ketJumlah),
        8 => array('Rata-rata / Tertinggi / Terendah', $ringkasan),
    );
    foreach ($info as $br => $kv) {
        $x .= '<row r="' . $br . '" ht="20" customHeight="1">';
        $x .= rekap_sel_teks('A' . $br, 3, $kv[0]) . rekap_sel_kosong('B' . $br, 3);
        $x .= rekap_sel_teks('C' . $br, 4, $kv[1]);
        for ($i = 3; $i < 11; $i++) $x .= rekap_sel_kosong($kolom[$i] . $br, 4);
        $x .= '</row>';
    }
    $x .= '<row r="9" ht="8" customHeight="1"/>';

    // Baris 10: header tabel
    $head = array('NO', 'NAMA', 'KELAS', 'MAPEL', 'BENAR', 'SALAH', 'SCORE', 'PROGRESS', 'STATUS', 'KETERANGAN', 'DIAMBIL');
    $x .= '<row r="10" ht="26" customHeight="1">';
    foreach ($head as $i => $h) $x .= rekap_sel_teks($kolom[$i] . '10', 5, $h);
    $x .= '</row>';

    // Data siswa (baris belang-belang)
    $br = 11;
    $no = 1;
    foreach ($rows as $r) {
        $alt = ($no % 2 === 0);
        $sC = $alt ? 8 : 6;   // tengah
        $sL = $alt ? 9 : 7;   // kiri
        $skor = (float)$r['skor'];
        if ($skor >= REKAP_SKOR_HIJAU)       $sSkor = 10;
        elseif ($skor >= REKAP_SKOR_KUNING)  $sSkor = 11;
        else                                 $sSkor = 12;
        $progress = isset($r['progress']) ? $r['progress'] : '100%';
        $status   = isset($r['status'])   ? $r['status']   : 'Selesai';
        $sStatus  = (strcasecmp($status, 'Selesai') === 0) ? 13 : 14;

        $x .= '<row r="' . $br . '" ht="20" customHeight="1">';
        $x .= rekap_sel_angka('A' . $br, $sC, $no);
        $x .= rekap_sel_teks('B' . $br, $sL, $r['nama']);
        $x .= rekap_sel_teks('C' . $br, $sC, $r['kelas']);
        $x .= rekap_sel_teks('D' . $br, $sL, $r['mapel']);
        $x .= rekap_sel_angka('E' . $br, $sC, (int)$r['benar']);
        $x .= rekap_sel_angka('F' . $br, $sC, (int)$r['salah']);
        $x .= rekap_sel_angka('G' . $br, $sSkor, $skor);
        $x .= rekap_sel_teks('H' . $br, $sC, $progress);
        $x .= rekap_sel_teks('I' . $br, $sStatus, $status);
        $kkmIni = isset($r['kkm']) ? (float)$r['kkm'] : REKAP_KKM;
        $remidiIni = ($skor < $kkmIni);
        $x .= rekap_sel_teks('J' . $br, $remidiIni ? 14 : 13, $remidiIni ? 'Remidi' : 'Terlampaui');
        $x .= rekap_sel_teks('K' . $br, $sC, isset($r['diambil']) ? $r['diambil'] : '');
        $x .= '</row>';
        $br++;
        $no++;
    }

    // Footer
    $x .= '<row r="' . $br . '">'
        . rekap_sel_teks('A' . $br, 15, 'Dicetak dari ' . $sekolah . ' - Sistem Ujian CBT') . '</row>';
    $x .= '</sheetData>';

    $x .= '<mergeCells count="13">'
        . '<mergeCell ref="A1:K1"/><mergeCell ref="A2:K2"/>'
        . '<mergeCell ref="A4:B4"/><mergeCell ref="C4:K4"/>'
        . '<mergeCell ref="A5:B5"/><mergeCell ref="C5:K5"/>'
        . '<mergeCell ref="A6:B6"/><mergeCell ref="C6:K6"/>'
        . '<mergeCell ref="A7:B7"/><mergeCell ref="C7:K7"/>'
        . '<mergeCell ref="A8:B8"/><mergeCell ref="C8:K8"/>'
        . '<mergeCell ref="A' . $br . ':K' . $br . '"/>'
        . '</mergeCells>';
    $x .= '<pageMargins left="0.5" right="0.5" top="0.6" bottom="0.6" header="0.3" footer="0.3"/>';
    $x .= '<pageSetup paperSize="9" orientation="landscape" fitToWidth="1" fitToHeight="0"/>';
    $x .= '</worksheet>';

    $head = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
    $contentTypes = $head . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
        . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
        . '<Default Extension="xml" ContentType="application/xml"/>'
        . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
        . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
        . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
        . '</Types>';
    $rels = $head . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
        . '</Relationships>';
    $workbook = $head . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
        . 'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
        . '<sheets><sheet name="Rekap Nilai" sheetId="1" r:id="rId1"/></sheets></workbook>';
    $wbRels = $head . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
        . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
        . '</Relationships>';

    $tmp = tempnam(sys_get_temp_dir(), 'rekap');
    $zip = new ZipArchive();
    if ($zip->open($tmp, ZipArchive::OVERWRITE) !== true) {
        throw new Exception('Tidak bisa membuat file zip sementara');
    }
    $zip->addFromString('[Content_Types].xml', $contentTypes);
    $zip->addFromString('_rels/.rels', $rels);
    $zip->addFromString('xl/workbook.xml', $workbook);
    $zip->addFromString('xl/_rels/workbook.xml.rels', $wbRels);
    $zip->addFromString('xl/styles.xml', rekap_styles_xml());
    $zip->addFromString('xl/worksheets/sheet1.xml', $x);
    $zip->close();

    $data = file_get_contents($tmp);
    @unlink($tmp);
    return $data;
}

/**
 * Membuat file lalu langsung mengirimkannya sebagai unduhan browser.
 * Panggil sebelum ada output (echo/HTML) apa pun.
 */
function rekap_xlsx_kirim(array $meta, array $rows, $namaFile = 'Rekap_Nilai.xlsx')
{
    $data = rekap_xlsx_buat($meta, $rows);
    while (ob_get_level() > 0) { ob_end_clean(); }
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . str_replace('"', '', $namaFile) . '"');
    header('Content-Length: ' . strlen($data));
    header('Cache-Control: max-age=0');
    echo $data;
    exit;
}