<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Cek apakah siswa sudah menyelesaikan sebuah jadwal ujian.
 * Dianggap selesai jika di tabel durasi siswa kolom "selesai" sudah terisi waktu.
 * (Tombol Reset di Status Ujian mengosongkan data itu, sehingga jadwal muncul lagi.)
 */
if (!function_exists('jadwal_sudah_selesai')) {
    function jadwal_sudah_selesai($id_siswa, $id_jadwal)
    {
        $CI =& get_instance();
        if ($id_siswa === null || $id_siswa === '' || $id_jadwal === null || $id_jadwal === '') {
            return false;
        }

        foreach (['cbt_durasi_siswa', 'cbt_durasi'] as $tabel) {
            if (!$CI->db->table_exists($tabel)) {
                continue;
            }
            foreach (['id_siswa', 'id_jadwal', 'selesai'] as $kol) {
                if (!$CI->db->field_exists($kol, $tabel)) {
                    continue 2;
                }
            }

            $rows = $CI->db->select('selesai')
                ->where('id_siswa', (string) $id_siswa)
                ->where('id_jadwal', (string) $id_jadwal)
                ->get($tabel)->result();

            foreach ($rows as $r) {
                $s = trim((string) $r->selesai);
                if ($s !== '' && strpos($s, '0000-00-00') !== 0) {
                    return true;
                }
            }
            return false;
        }
        return false;
    }
}
