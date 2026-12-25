<?php
defined('BASEPATH') OR exit('No direct script access allowed');
// LISENSI OFFLINE: kode bertanda tangan, diperiksa di komputer ini tanpa server.

define('LG_ACTIVATION_FILE', APPPATH . 'config/license_activation.json');
define('LG_PUBLIC_KEY_FILE', APPPATH . 'config/lisensi_publik.pem');
define('LG_MAC_CACHE', APPPATH . 'cache/lg_license_mac.json');
define('LG_DATE_FILE', APPPATH . 'cache/lg_license_date.txt');
define('LG_CONTACT', '081234567890');   // <-- ganti dengan nomor Anda

if (!function_exists('lg_normalize_mac')) {
    function lg_normalize_mac($mac) {
        $hex = strtoupper(preg_replace('/[^0-9A-Fa-f]/', '', (string)$mac));
        if (strlen($hex) !== 12) return '';
        if ($hex === '000000000000' || $hex === 'FFFFFFFFFFFF') return '';
        return implode('-', str_split($hex, 2));
    }
}

if (!function_exists('lg_detect_macs')) {
    function lg_detect_macs() {
        static $res = null;
        if ($res !== null) return $res;
        $res = [];
        if (!function_exists('shell_exec') || stripos((string)ini_get('disable_functions'), 'shell_exec') !== false) return $res;

        // HEMAT CPU: bila deteksi MAC baru saja GAGAL, jangan jalankan PowerShell/getmac/ipconfig lagi
        // di setiap halaman (hasil gagal tidak disimpan di cache ident, jadi dulu diulang terus).
        // Dicoba lagi setelah 15 menit; lg_activate() menghapus penanda ini supaya aktivasi tetap bisa mencoba.
        $macFailFlag = APPPATH . 'cache/lg_license_macfail.flag';
        if (is_file($macFailFlag) && (time() - (int)@filemtime($macFailFlag)) < 900) return $res;

        $isWin   = stripos(PHP_OS, 'WIN') === 0;
        $anyMac  = '/([0-9A-Fa-f]{2}([:-][0-9A-Fa-f]{2}){5})/';
        // ipconfig /all memuat DUID yang mirip MAC, jadi hanya baca baris "Physical Address" / "Alamat Fisik".
        $ipconfigMac = '/(?:Physical Address|Alamat Fisik)[ .]*:\s*([0-9A-Fa-f]{2}(?:-[0-9A-Fa-f]{2}){5})/i';
        $steps = $isWin ? [
            ['powershell -NoProfile -NonInteractive -Command "Get-NetAdapter -Physical | Where-Object { $_.InterfaceDescription -notmatch \'Bluetooth|Virtual|VPN|TAP|Hyper-V|VMware\' } | Select-Object -ExpandProperty MacAddress" 2>NUL', $anyMac],
            ['getmac /NH /FO CSV 2>NUL', $anyMac],
            ['ipconfig /all 2>NUL', $ipconfigMac],
        ] : [
            ['ip link show 2>/dev/null', $anyMac],
            ['ifconfig -a 2>/dev/null', $anyMac],
            ['cat /sys/class/net/*/address 2>/dev/null', $anyMac],
        ];
        // OUI adapter virtual: VirtualBox, VMware, Hyper-V, Parallels, dll.
        $virtual = ['0A-00-27', '00-50-56', '00-0C-29', '00-05-69', '00-15-5D', '00-1C-14'];

        foreach ($steps as $st) {
            $out = @shell_exec($st[0]);
            if (!$out || !preg_match_all($st[1], $out, $m)) continue;
            $found = [];
            foreach ($m[1] as $cand) {
                $norm = strtoupper(str_replace(':', '-', $cand));
                if ($norm === '00-00-00-00-00-00' || $norm === 'FF-FF-FF-FF-FF-FF') continue;
                if (in_array(substr($norm, 0, 8), $virtual, true)) continue;
                if (hexdec(substr($norm, 0, 2)) & 0x02) continue; // locally administered = MAC acak / virtual
                $found[$norm] = true;
            }
            if ($found) {
                $found = array_keys($found);
                sort($found, SORT_STRING);
                if (is_file($macFailFlag)) @unlink($macFailFlag);
                return $res = $found;
            }
        }
        @file_put_contents($macFailFlag, (string)time(), LOCK_EX);   // catat kegagalan (lihat catatan di atas)
        return $res;
    }
}

// ================= PEMBEDA LOCALHOST / HOSTING =================
/** Nama host tanpa port, huruf kecil. */
if (!function_exists('lg_host')) {
    function lg_host() {
        $h = strtolower(isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'localhost');
        return preg_replace('/:\d+$/', '', $h);
    }
}

/** true = localhost / jaringan lokal, false = hosting. */
if (!function_exists('lg_is_local')) {
    function lg_is_local() {
        $h = lg_host();
        if ($h === 'localhost' || $h === '[::1]' || strpos($h, '.') === false) return true;
        if (substr($h, -6) === '.local') return true;
        return (bool)preg_match('/^(127|10)(\.\d{1,3}){3}$|^192\.168(\.\d{1,3}){2}$|^172\.(1[6-9]|2\d|3[01])(\.\d{1,3}){2}$/', $h);
    }
}

// ================= KHUSUS HOSTING: ID SERVER =================
/** ID dari domain + kode instalasi, formatnya sama dengan MAC. */
if (!function_exists('lg_server_id')) {
    function lg_server_id() {
        $file = APPPATH . 'config/lisensi_install.txt';
        if (!is_file($file)) @file_put_contents($file, bin2hex(random_bytes(16)), LOCK_EX);
        $install = is_file($file) ? trim((string)file_get_contents($file)) : '';
        if ($install === '') return '';
        $host = preg_replace('/^www\./', '', lg_host());
        $hex  = strtoupper(substr(hash('sha256', $host . '|' . $install), 0, 12));
        return implode('-', str_split($hex, 2));
    }
}

// ================= KHUSUS LOCALHOST: MAC ASLI =================
/** MAC komputer ini, disimpan 10 menit karena deteksinya lambat. */
if (!function_exists('lg_local_macs')) {
    function lg_local_macs() {
        if (is_file(LG_MAC_CACHE) && time() - (int)filemtime(LG_MAC_CACHE) < 600) {
            $c = json_decode((string)file_get_contents(LG_MAC_CACHE), true);
            if (is_array($c) && $c) return $c;
        }
        $m = lg_detect_macs();
        if ($m) @file_put_contents(LG_MAC_CACHE, json_encode($m), LOCK_EX);
        return $m;
    }
}

// ================= PEMILIH OTOMATIS =================
if (!function_exists('lg_macs')) {
    function lg_macs() {
        if (lg_is_local()) return lg_local_macs();
        $id = lg_server_id();
        return $id ? [$id] : [];
    }
}
if (!function_exists('lg_local_mac'))  { function lg_local_mac()  { $m = lg_macs(); return $m ? $m[0] : ''; } }
if (!function_exists('lg_manual_mac')) { function lg_manual_mac() { return ''; } }
if (!function_exists('lg_ident'))      { function lg_ident()      { return ['mac' => lg_local_mac(), 'ip' => '', 'host' => '']; } }

/** Periksa kode: tanda tangan, MAC, tanggal. */
if (!function_exists('lg_check_code')) {
    function lg_check_code($code) {
        $p = explode('.', preg_replace('/\s+/', '', (string)$code));
        if (count($p) !== 3 || $p[0] !== 'GOFF1') return ['ok' => false, 'message' => 'Masukkan kode lisensi yang Anda terima lewat email.'];
        if (!function_exists('openssl_verify') || !is_file(LG_PUBLIC_KEY_FILE)) return ['ok' => false, 'message' => 'Berkas lisensi aplikasi tidak lengkap. Hubungi developer.'];
        $data = base64_decode(strtr($p[1], '-_', '+/'));
        $sign = base64_decode(strtr($p[2], '-_', '+/'));
        if (openssl_verify($data, $sign, file_get_contents(LG_PUBLIC_KEY_FILE), OPENSSL_ALGO_SHA256) !== 1) {
            return ['ok' => false, 'message' => 'Kode tidak sah atau tidak tersalin utuh.'];
        }
        list($mac, $exp) = array_pad(explode('|', $data), 2, '');
        if (!in_array($mac, lg_macs(), true)) return ['ok' => false, 'message' => lg_is_local() ? 'Kode ini untuk komputer lain.' : 'Kode ini untuk server atau domain lain.'];
        $today = date('Y-m-d');
        $last  = is_file(LG_DATE_FILE) ? trim((string)file_get_contents(LG_DATE_FILE)) : '';
        if ($last !== '' && strtotime($today) < strtotime($last) - 2 * 86400) return ['ok' => false, 'message' => 'Tanggal komputer mundur. Betulkan jam komputer.'];
        if ($today > $exp) return ['ok' => false, 'message' => 'Masa berlaku lisensi habis pada ' . $exp . '.'];
        if ($today > $last) @file_put_contents(LG_DATE_FILE, $today, LOCK_EX);
        return ['ok' => true, 'message' => 'Lisensi berhasil diaktifkan.', 'expired_date' => $exp];
    }
}
if (!function_exists('lg_license_key')) {
    function lg_license_key() {
        if (!is_file(LG_ACTIVATION_FILE)) return '';
        $a = json_decode((string)file_get_contents(LG_ACTIVATION_FILE), true);
        return is_array($a) && !empty($a['code']) ? $a['code'] : '';
    }
}
if (!function_exists('lg_activate')) {
    function lg_activate($code, $mac_manual = '') {
        $code = preg_replace('/\s+/', '', (string)$code);
        $r = lg_check_code($code);
        if ($r['ok'] && @file_put_contents(LG_ACTIVATION_FILE, json_encode(['code' => $code]), LOCK_EX) === false) {
            return ['ok' => false, 'message' => 'Kode sah, tetapi folder application/config tidak bisa ditulis.'];
        }
        return $r;
    }
}
if (!function_exists('lg_evaluate_access')) {
    function lg_evaluate_access() {
        $r = lg_check_code(lg_license_key());
        if ($r['ok']) return ['block' => false, 'error' => null, 'expired_date' => $r['expired_date']];
        return ['block' => true, 'error' => ['title' => 'Aktifkan Lisensi', 'message' => $r['message'],
            'contact' => LG_CONTACT, 'domain' => lg_host(), 'expired_date' => '-']];
    }
}
if (!function_exists('lg_gate_ai_soal'))      { function lg_gate_ai_soal()      { return lg_evaluate_access(); } }
if (!function_exists('lg_show_ai_soal_menu')) { function lg_show_ai_soal_menu() { $a = lg_evaluate_access(); return !$a['block']; } }

// ================= LABEL KHUSUS HOSTING =================
/** Di hosting, ganti tulisan "MAC" pada halaman aktivasi menjadi "ID Server". */
if (!function_exists('lg_relabel')) {
    function lg_relabel($html) {
        if (stripos($html, 'Aktivasi lisensi') === false) return $html; // halaman lain dibiarkan
        $hasil = preg_replace(
            ['/MAC\s+komputer\s+ini/', '/MAC\s+komputer/', '/Salin\s+MAC/'],
            ['ID Server ini', 'ID Server', 'Salin ID'],
            $html
        );
        return $hasil === null ? $html : $hasil;
    }
}
if (PHP_SAPI !== 'cli' && !lg_is_local()) ob_start('lg_relabel');
