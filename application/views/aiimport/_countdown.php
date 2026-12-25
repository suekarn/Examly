<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Simpan di: application/views/aiimport/_countdown.php
 * Dipanggil di dalam <section class="hero"> pada index.php.
 * Variabel: $lisensi_sampai = 'Y-m-d' atau 'Y-m-d H:i:s' (kosong = tidak ditampilkan)
 */
if (empty($lisensi_sampai)) return;

$teks = trim((string)$lisensi_sampai);
if (strlen($teks) === 10) $teks .= ' 23:59:59';   // tanggal saja = berlaku sampai akhir hari
$akhir = strtotime($teks);
if ($akhir === false) return;

$sisa  = max(0, $akhir - time());   // dari jam server, bukan jam browser
$bulan = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
$tgl   = date('j', $akhir) . ' ' . $bulan[date('n', $akhir) - 1] . ' ' . date('Y', $akhir);
?>
<style>
  .lgc{position:absolute;top:20px;right:22px;display:flex;align-items:center;gap:11px;padding:9px 16px 9px 13px;border-radius:14px;
       background:rgba(255,255,255,.08);border:1px solid rgba(255,255,255,.18);color:#fff;line-height:1.35;text-align:left}
  .lgc i{width:9px;height:9px;border-radius:50%;flex:none;background:#34d399;box-shadow:0 0 0 4px rgba(52,211,153,.18)}
  .lgc.awas i{background:#fbbf24;box-shadow:0 0 0 4px rgba(251,191,36,.2)}
  .lgc.genting i{background:#f87171;box-shadow:0 0 0 4px rgba(248,113,113,.22)}
  .lgc span{display:block;font-size:.72rem;color:#c9d2f7}
  .lgc strong{display:block;font-size:1.05rem;font-variant-numeric:tabular-nums}
  .lgc small{font-size:.78rem;font-weight:500;color:#c9d2f7;margin-left:6px}
  @media (max-width:760px){.lgc{position:static;grid-column:1/-1;justify-self:center;margin-top:12px}}
</style>
<div class="lgc" id="lgc" data-sisa="<?= (int)$sisa ?>">
  <i></i>
  <div>
    <span>Lisensi aktif s.d. <?= $tgl ?></span>
    <strong><b id="lgcHari"></b><small id="lgcJam"></small></strong>
  </div>
</div>
<script>
(function () {
  var kotak = document.getElementById('lgc'), hari = document.getElementById('lgcHari'), jam = document.getElementById('lgcJam');
  var habisPada = Date.now() + Number(kotak.getAttribute('data-sisa')) * 1000, timer;
  function dua(n) { return (n < 10 ? '0' : '') + n; }
  function tampil() {
    var s = Math.max(0, Math.round((habisPada - Date.now()) / 1000));
    hari.textContent = s === 0 ? 'Sudah berakhir' : Math.floor(s / 86400) + ' hari lagi';
    jam.textContent = s === 0 ? '' : dua(Math.floor(s % 86400 / 3600)) + ':' + dua(Math.floor(s % 3600 / 60)) + ':' + dua(s % 60);
    kotak.className = 'lgc' + (s <= 7 * 86400 ? ' genting' : (s <= 30 * 86400 ? ' awas' : ''));
    if (s === 0) clearInterval(timer);
  }
  timer = setInterval(tampil, 1000);
  tampil();
})();
</script>
