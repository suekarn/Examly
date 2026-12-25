<?php defined('BASEPATH') OR exit('No direct script access allowed');
$email_admin = 'suekarn11@gmail.com';   // <-- GANTI dengan email Anda

$mac_tampil = $mac !== '' ? $mac : $mac_input;
$subjek = 'Permintaan Aktivasi AI Soal';
$isi    = "Mohon kode lisensi.\n\nNama sekolah: \nMAC komputer: " . $mac_tampil;
$gmail  = 'https://mail.google.com/mail/?view=cm&fs=1&to=' . rawurlencode($email_admin)
        . '&su=' . rawurlencode($subjek) . '&body=' . rawurlencode($isi);
$mailto = 'mailto:' . $email_admin . '?subject=' . rawurlencode($subjek) . '&body=' . rawurlencode($isi);
$belum_diisi = strpos($email_admin, 'xxxxxx') === 0;
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Aktivasi Lisensi</title>
<style>
*{box-sizing:border-box}
body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:20px;background:#0f3d3e;font-family:"Segoe UI",system-ui,sans-serif;color:#17292b;line-height:1.5}
main{width:100%;max-width:780px;display:grid;grid-template-columns:290px 1fr;background:#fff;border-radius:14px;overflow:hidden}
aside{background:#e7f1ee;padding:28px}
section{padding:28px}
h1{font-size:24px;margin:0 0 6px}
h2{font-size:15px;margin:0 0 8px}
p{margin:0 0 14px;font-size:14px;color:#4d6466}
.lisensi{margin-top:22px;background:#fff;border:2px dashed #8fb5ad;border-radius:10px;padding:16px}
.lisensi span{display:block;font-size:13px;color:#4d6466}
#tgl{display:block;font-size:23px;margin:2px 0}
.ok{border-color:#16794c;border-style:solid}.ok #tgl{color:#16794c}
.no{border-color:#b3261e;border-style:solid}.no #tgl{color:#b3261e}
.step{margin-bottom:22px}
input,textarea{width:100%;padding:11px;border:1px solid #b9ccc9;border-radius:8px;font:15px Consolas,monospace;color:inherit;background:#fff}
input[readonly]{background:#f2f6f5}
textarea{resize:vertical;min-height:84px;word-break:break-all}
.row{display:flex;gap:8px;flex-wrap:wrap;margin-top:8px}
.btn{flex:1;padding:11px 14px;border:1px solid #0f6b64;border-radius:8px;background:#fff;color:#0f6b64;font:600 14px "Segoe UI",system-ui,sans-serif;text-align:center;text-decoration:none;cursor:pointer}
.main{width:100%;margin-top:10px;background:#0f6b64;color:#fff}
:focus-visible{outline:3px solid #e0a100;outline-offset:2px}
.err{background:#fdecec;color:#8c1d18;padding:11px;border-radius:8px;font-size:14px;margin-bottom:16px}
a.back{display:block;text-align:center;margin-top:14px;font-size:14px;color:#0f6b64}
@media(max-width:680px){main{grid-template-columns:1fr}aside,section{padding:20px}}
/* Tema terminal */
body{background:#000;color:#b6ffcb;font-family:Consolas,"Courier New",monospace}
#hujan{position:fixed;inset:0;width:100%;height:100%;opacity:.35;z-index:-1}
html{background:#000}body{background:transparent}
main{background:#020b05;border:1px solid #1f8f49;border-radius:6px;box-shadow:0 0 34px rgba(46,255,122,.25)}
.bar{grid-column:1/-1;padding:9px 16px;border-bottom:1px solid #1f8f49;font-size:13px;color:#2eff7a}
aside{background:#04140a;border-right:1px solid #14502c}
h1{color:#2eff7a;text-shadow:0 0 10px rgba(46,255,122,.7)}
h1::after{content:"_";animation:kedip 1s steps(1) infinite}
@keyframes kedip{50%{opacity:0}}
p,.lisensi span{color:#7fc99a}p b{color:#b6ffcb;word-break:break-all}
.lisensi{background:#000;border-color:#1f8f49;border-radius:4px}
.ok{border-color:#2eff7a}.ok #tgl{color:#2eff7a}
.no{border-color:#ff5c5c}.no #tgl{color:#ff5c5c}
input,textarea,input[readonly]{background:#000;border-color:#1f8f49;border-radius:3px;color:#2eff7a}
::placeholder{color:#4f9d6c}
.btn{background:#000;border-color:#1f8f49;border-radius:3px;color:#2eff7a;font:700 14px Consolas,"Courier New",monospace}
.btn:hover{background:#0b2e18}
.main,.main:hover{background:#2eff7a;border-color:#2eff7a;color:#001a08}
a.back{color:#7fc99a}
.err{background:#2a0808;color:#ff9b9b;border:1px solid #ff5c5c;border-radius:3px}
@media(max-width:680px){aside{border-right:0;border-bottom:1px solid #14502c}}
@media(prefers-reduced-motion:reduce){h1::after{animation:none}#hujan{display:none}}
/* Sentuhan akhir */
body::after{content:"";position:fixed;inset:0;pointer-events:none;background:repeating-linear-gradient(0deg,rgba(0,0,0,.22) 0 1px,transparent 1px 3px)}
main{animation:nyala .5s ease-out}
@keyframes nyala{from{transform:scaleY(.02);filter:brightness(3)}}
.bar{display:flex;justify-content:space-between;gap:10px}
#boot{margin:18px 0 0;min-height:4.6em;white-space:pre-wrap;font-size:13px;color:#2eff7a}
h2::before{content:"> ";color:#2eff7a}
.meter{height:8px;margin-top:10px;border:1px solid #1f8f49}
.meter i{display:block;height:100%;width:0;background:#2eff7a;transition:width .6s}
.btn:hover{box-shadow:0 0 12px rgba(46,255,122,.55)}
@media(prefers-reduced-motion:reduce){main{animation:none}}
</style>
</head>
<body>
<canvas id="hujan" aria-hidden="true"></canvas>
<main>
  <div class="bar"><span>root@ai-soal:~# ./aktivasi</span><span id="jam"></span></div>
  <aside>
    <h1>Aktivasi lisensi</h1>
    <p>Kirim MAC komputer ini ke admin, lalu tempel kode balasannya.</p>
    <p><b><?= html_escape($email_admin) ?></b></p>
    <div class="lisensi" id="kartu" aria-live="polite">
      <span>Berlaku sampai</span>
      <strong id="tgl">Belum ada kode</strong>
      <span id="ket">Tanggal muncul setelah kode ditempel.</span>
      <div class="meter"><i id="isi"></i></div>
    </div>
    <pre id="boot" aria-hidden="true"></pre>
  </aside>
  <section>
    <?php if ($belum_diisi): ?><div class="err">Email admin belum diisi. Ubah baris $email_admin di aktivasi.php.</div><?php endif; ?>
    <?php if ($error !== ''): ?><div class="err"><?= html_escape($error) ?></div><?php endif; ?>
    <form method="post" action="<?= html_escape($action) ?>">
      <input type="hidden" name="<?= html_escape($csrf_name) ?>" value="<?= html_escape($csrf_hash) ?>">
      <div class="step">
        <h2><label for="mac">1. MAC komputer ini</label></h2>
        <input id="mac" name="lg_activate_mac" value="<?= html_escape($mac_tampil) ?>" placeholder="AA-BB-CC-DD-EE-FF" <?= $mac !== '' ? 'readonly' : '' ?>>
        <div class="row"><button type="button" class="btn" id="salin">Salin MAC</button></div>
      </div>
      <?php if (!$belum_diisi): ?>
      <div class="step">
        <h2>2. Kirim permintaan</h2>
        <div class="row">
          <a class="btn" href="<?= html_escape($gmail) ?>" target="_blank" rel="noopener">Kirim lewat Gmail</a>
          <a class="btn" href="<?= html_escape($mailto) ?>">Aplikasi email</a>
        </div>
      </div>
      <?php endif; ?>
      <h2><label for="kode">3. Tempel kode lisensi</label></h2>
      <textarea id="kode" name="lg_activate_code" placeholder="Kode yang diawali GOFF1." required autocomplete="off" spellcheck="false"><?= html_escape($code_value) ?></textarea>
      <div class="row"><button type="button" class="btn" id="tempel" hidden>Tempel kode</button></div>
      <button type="submit" class="btn main">Aktifkan</button>
    </form>
    <a class="back" href="<?= html_escape(site_url('dashboard')) ?>">Kembali ke Dashboard</a>
  </section>
</main>
<script>
var mac = document.getElementById('mac'), kode = document.getElementById('kode');
document.getElementById('salin').onclick = function () {
  mac.select(); document.execCommand('copy'); this.textContent = 'MAC tersalin';
};
function tampil(kelas, judul, ket) {
  document.getElementById('kartu').className = 'lisensi ' + kelas;
  document.getElementById('tgl').textContent = judul;
  document.getElementById('ket').textContent = ket;
  document.getElementById('isi').style.width = '0';
}
// Hanya pratinjau; keaslian kode tetap diperiksa server.
function cek() {
  var k = kode.value.replace(/\s/g, '');
  if (!k) return tampil('', 'Belum ada kode', 'Tanggal muncul setelah kode ditempel.');
  var data = [];
  try {
    var p = k.split('.');
    if (p[0] === 'GOFF1' && p.length === 3) data = atob(p[1].replace(/-/g, '+').replace(/_/g, '/')).split('|');
  } catch (e) {}
  if (!/^\d{4}-\d{2}-\d{2}$/.test(data[1] || '')) return tampil('no', 'Kode tidak terbaca', 'Salin seluruh kode dari email.');
  var t = data[1].split('-'), now = new Date();
  var akhir = new Date(t[0], t[1] - 1, t[2]);
  var sisa = Math.round((akhir - new Date(now.getFullYear(), now.getMonth(), now.getDate())) / 86400000);
  var teks = akhir.toLocaleDateString('id-ID', {day: 'numeric', month: 'long', year: 'numeric'});
  if (mac.value && data[0].toUpperCase() !== mac.value.toUpperCase().replace(/:/g, '-')) return tampil('no', teks, 'Kode ini untuk komputer lain.');
  if (sisa < 0) return tampil('no', teks, 'Kode sudah kedaluwarsa.');
  tampil('ok', teks, 'Sisa ' + sisa + ' hari. Klik Aktifkan.');
  document.getElementById('isi').style.width = Math.min(100, sisa / 365 * 100) + '%';
}
kode.oninput = mac.oninput = cek;
cek();
// Efek hujan kode di latar belakang
(function () {
  if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
  var c = document.getElementById('hujan'), x = c.getContext('2d'), y = [];
  function ukur() {
    c.width = innerWidth; c.height = innerHeight;
    y = Array.from({length: Math.ceil(c.width / 16)}, function () { return Math.random() * c.height; });
  }
  ukur(); onresize = ukur;
  setInterval(function () {
    x.fillStyle = 'rgba(0,0,0,.08)'; x.fillRect(0, 0, c.width, c.height);
    x.fillStyle = '#2eff7a'; x.font = '15px monospace';
    y.forEach(function (v, i) {
      x.fillText('01ABCDEF#$%&'.charAt(Math.random() * 12 | 0), i * 16, v);
      y[i] = v > c.height && Math.random() > .975 ? 0 : v + 16;
    });
  }, 60);
})();
// Jam, teks booting, dan tombol tempel
setInterval(function () { document.getElementById('jam').textContent = new Date().toLocaleTimeString('id-ID'); }, 1000);
(function () {
  var teks = '[ok] membaca MAC komputer\n[ok] memuat modul lisensi\n[..] menunggu kode aktivasi';
  var el = document.getElementById('boot'), n = 0;
  if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) { el.textContent = teks; return; }
  var t = setInterval(function () { el.textContent = teks.slice(0, ++n); if (n >= teks.length) clearInterval(t); }, 28);
})();
if (navigator.clipboard && navigator.clipboard.readText) {
  var tb = document.getElementById('tempel');
  tb.hidden = false;
  tb.onclick = function () {
    navigator.clipboard.readText().then(function (v) { kode.value = v.trim(); cek(); })
      .catch(function () { tb.textContent = 'Izin ditolak, tekan Ctrl+V'; kode.focus(); });
  };
}
</script>
</body>
</html>