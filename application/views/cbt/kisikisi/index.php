<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Kisi-kisi <?= html_escape($bank->bank_kode) ?></title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<style>
  :root {
    --bg: #f3f4f8; --card: #ffffff; --ink: #1f2937; --muted: #6b7280; --line: #e5e7eb;
    --primary: #4f46e5; --primary-d: #4338ca; --primary-soft: #eef2ff;
    --green: #16a34a; --blue: #2563eb; --word: #2b579a; --excel: #217346;
    --radius: 14px; --shadow: 0 1px 2px rgba(16,24,40,.05), 0 4px 14px rgba(16,24,40,.06);
  }
  * { box-sizing: border-box; }
  body { margin: 0; background: var(--bg); color: var(--ink);
         font-family: "Inter", "Segoe UI", system-ui, -apple-system, Roboto, Arial, sans-serif; font-size: 15px; line-height: 1.55; }
  .wrap { max-width: 1180px; margin: 0 auto; padding: 22px 18px 70px; }

  /* Header */
  .hero { background: linear-gradient(120deg, #4f46e5 0%, #7c3aed 55%, #a855f7 100%); color: #fff;
          border-radius: 18px; padding: 22px 26px; box-shadow: 0 10px 30px rgba(79,70,229,.28); margin-bottom: 16px; }
  .hero h2 { margin: 0 0 2px; font-size: 24px; }
  .hero p { margin: 0 0 14px; opacity: .85; font-size: 13.5px; }
  .chips { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 14px; }
  .chip { background: rgba(255,255,255,.18); border: 1px solid rgba(255,255,255,.28); padding: 4px 12px; border-radius: 999px; font-size: 13px; }
  .prog-wrap { display: flex; align-items: center; gap: 12px; font-size: 13px; }
  .prog { flex: 1; height: 8px; background: rgba(255,255,255,.25); border-radius: 99px; overflow: hidden; }
  #prog-bar { height: 100%; width: 0; background: #fff; border-radius: 99px; transition: width .3s; }

  /* Notifikasi */
  .alert { padding: 11px 14px; border-radius: 10px; margin-bottom: 14px; font-size: 14px; }
  .alert.ok { background: #ecfdf3; color: #067647; border: 1px solid #abefc6; }
  .alert.err { background: #fef3f2; color: #b42318; border: 1px solid #fecdca; }

  /* Toolbar */
  .toolbar { position: sticky; top: 8px; z-index: 20; display: flex; flex-wrap: wrap; gap: 8px; align-items: center;
             background: rgba(255,255,255,.94); backdrop-filter: blur(8px); border: 1px solid var(--line);
             border-radius: var(--radius); padding: 10px 12px; box-shadow: var(--shadow); margin-bottom: 16px; }
  .sep { width: 1px; height: 26px; background: var(--line); margin: 0 4px; }
  .btn { display: inline-flex; align-items: center; gap: 7px; padding: 9px 15px; border: 0; border-radius: 10px; cursor: pointer;
         color: #fff; text-decoration: none; font-weight: 600; font-size: 14px; font-family: inherit; transition: transform .12s, box-shadow .12s, filter .12s; }
  .btn:hover { transform: translateY(-1px); box-shadow: 0 6px 14px rgba(0,0,0,.14); filter: brightness(1.05); }
  .btn:disabled { opacity: .6; cursor: wait; transform: none; box-shadow: none; }
  .btn svg { width: 16px; height: 16px; flex: none; }
  .b-kembali { background: #fff; color: var(--ink); border: 1px solid var(--line); }
  .b-simpan { background: var(--green); } .b-cetak { background: var(--blue); }
  .b-word { background: var(--word); } .b-excel { background: var(--excel); }
  .b-ai { background: linear-gradient(120deg, #6d28d9, #a855f7); }
  .b-soft { background: var(--primary-soft); color: var(--primary-d); }
  .b-sm { padding: 7px 12px; font-size: 13px; }
  #status { font-size: 13px; color: var(--muted); }

  /* Kartu pengaturan */
  .card { background: var(--card); border: 1px solid var(--line); border-radius: var(--radius); box-shadow: var(--shadow); padding: 18px 20px; margin-bottom: 16px; }
  .card h4 { margin: 0 0 2px; font-size: 16px; }
  .card .hint { color: var(--muted); font-size: 13px; margin: 0 0 12px; }
  .cols { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; align-items: stretch; margin-bottom: 16px; }
  .cols .card { margin-bottom: 0; }
  @media (max-width: 860px) { .cols { grid-template-columns: 1fr; } }
  .seg { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 8px; margin-bottom: 12px; }
  .seg label { cursor: pointer; }
  .seg input { position: absolute; opacity: 0; pointer-events: none; }
  .seg span { display: block; padding: 10px 12px; border: 1.5px solid var(--line); border-radius: 10px; font-size: 14px; transition: .15s; height: 100%; }
  .seg span small { display: block; color: var(--muted); font-size: 12px; }
  .seg input:checked + span { border-color: var(--primary); background: var(--primary-soft); color: var(--primary-d); font-weight: 600; }
  .seg input:checked + span small { color: var(--primary-d); font-weight: 400; }
  .check { display: flex; gap: 9px; align-items: flex-start; font-size: 13.5px; cursor: pointer; }
  .check input { margin-top: 3px; accent-color: var(--primary); width: 16px; height: 16px; }
  .steps { margin: 0 0 10px; padding: 0; list-style: none; counter-reset: s; }
  .steps li { counter-increment: s; display: flex; gap: 10px; align-items: center; margin-bottom: 8px; font-size: 14px; }
  .steps li::before { content: counter(s); flex: none; width: 22px; height: 22px; border-radius: 50%; background: var(--primary);
                      color: #fff; font-size: 12px; font-weight: 700; display: inline-flex; align-items: center; justify-content: center; }
  #hasil-ai { width: 100%; min-height: 64px; border: 1.5px dashed #c7cbe0; border-radius: 10px; padding: 9px 11px; font: 13px/1.4 ui-monospace, Consolas, monospace;
              background: #fafbff; resize: vertical; margin-bottom: 10px; }
  #hasil-ai:focus { outline: none; border-color: var(--primary); background: #fff; }
  .row-between { display: flex; justify-content: space-between; align-items: center; gap: 10px; flex-wrap: wrap; }
  #pratinjau { margin-top: 14px; overflow-x: auto; }
  #pratinjau:empty { display: none; }

  /* Daftar soal (kartu per soal) */
  .judul-daftar { display: flex; justify-content: space-between; align-items: baseline; margin: 22px 4px 10px; }
  .judul-daftar h3 { margin: 0; font-size: 18px; }
  .judul-daftar small { color: var(--muted); }
  .soal-list { display: grid; gap: 12px; }
  .item { background: var(--card); border: 1px solid var(--line); border-left: 5px solid #cbd5e1; border-radius: 12px;
          box-shadow: var(--shadow); padding: 14px 16px; transition: border-color .2s; }
  .item[data-lv="L1"] { border-left-color: #22c55e; }
  .item[data-lv="L2"] { border-left-color: #f59e0b; }
  .item[data-lv="L3"] { border-left-color: #ef4444; }
  .item-head { display: flex; align-items: center; gap: 10px; margin-bottom: 6px; }
  .num { min-width: 34px; height: 34px; padding: 0 8px; border-radius: 10px; background: var(--primary); color: #fff; font-weight: 700;
         display: inline-flex; align-items: center; justify-content: center; }
  .bentuk { background: #f1f5f9; color: #475569; border-radius: 6px; padding: 2px 10px; font-size: 12.5px; }
  .q { color: #374151; margin: 0 0 12px; padding: 10px 12px; background: #f8fafc; border-radius: 9px; font-size: 14.5px; }
  .fields { display: grid; grid-template-columns: 1fr 1.7fr 110px; gap: 12px; }
  @media (max-width: 820px) { .fields { grid-template-columns: 1fr; } }
  .f label { display: block; font-size: 11.5px; font-weight: 700; color: var(--muted); text-transform: uppercase; letter-spacing: .5px; margin-bottom: 4px; }
  input[type=text], textarea, select { width: 100%; font: inherit; font-size: 14.5px; padding: 9px 11px; border: 1.5px solid var(--line); border-radius: 9px; background: #fff; transition: .15s; }
  input[type=text]:focus, textarea:focus, select:focus { outline: none; border-color: var(--primary); box-shadow: 0 0 0 3px rgba(79,70,229,.14); }
  textarea { min-height: 62px; resize: vertical; }
  select.lv { font-weight: 700; cursor: pointer; }
  select.lv.L1 { background: #ecfdf3; color: #067647; border-color: #abefc6; }
  select.lv.L2 { background: #fffaeb; color: #b54708; border-color: #fedf89; }
  select.lv.L3 { background: #fef3f2; color: #b42318; border-color: #fecdca; }
  .empty { padding: 40px; text-align: center; color: var(--muted); }

  /* Toast */
  #toast { position: fixed; right: 20px; bottom: 20px; z-index: 99; display: flex; flex-direction: column; gap: 8px; }
  .toast { background: #111827; color: #fff; padding: 11px 16px; border-radius: 10px; box-shadow: 0 8px 24px rgba(0,0,0,.25);
           font-size: 14px; max-width: 340px; animation: naik .25s ease; }
  .toast.err { background: #b42318; } .toast.ok { background: #067647; }
  @keyframes naik { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: none; } }

  /* Area cetak & pratinjau */
  #area-cetak { display: none; }
  .kop { text-align: center; margin-bottom: 10px; }
  .kop h3 { margin: 0 0 4px; }
  table.kk { width: 100%; border-collapse: collapse; font-size: 13px; }
  table.kk th, table.kk td { border: 1px solid #888; padding: 6px; vertical-align: top; }
  @page { size: A4 landscape; margin: 12mm; }
  @media print {
    body { background: #fff; margin: 0; font-family: Arial, sans-serif; font-size: 12px; }
    #area-edit, #toast { display: none !important; }
    #area-cetak { display: block !important; }
    th, td { padding: 4px; }
    tr { page-break-inside: avoid; }
  }
</style>
</head>
<body>

<div id="area-edit">
<div class="wrap">

  <div class="hero">
    <h2>Kisi-kisi Soal</h2>
    <p>Susun materi, indikator, dan level untuk setiap butir soal.</p>
    <div class="chips">
      <span class="chip">Kode: <b><?= html_escape($bank->bank_kode) ?></b></span>
      <?php if (!empty($bank->nama_mapel)): ?><span class="chip">Mapel: <b><?= html_escape($bank->nama_mapel) ?></b></span><?php endif; ?>
      <span class="chip">Jumlah soal: <b><?= count($rows) ?></b></span>
    </div>
    <div class="prog-wrap">
      <span id="prog-txt">Terisi 0 / <?= count($rows) ?></span>
      <div class="prog"><div id="prog-bar"></div></div>
    </div>
  </div>

  <?php if (!empty($sukses)): ?><div class="alert ok">&#10003; <?= html_escape($sukses) ?></div><?php endif; ?>
  <?php if (!empty($galat)): ?><div class="alert err">&#9888; <?= html_escape($galat) ?></div><?php endif; ?>

  <form method="post" action="<?= base_url('cbtkisikisi/simpan') ?>">
    <input type="hidden" name="<?= $csrf_name ?>" value="<?= $csrf_hash ?>">
    <input type="hidden" name="id_bank" value="<?= (int)$bank->id_bank ?>">

    <div class="toolbar">
      <a class="btn b-kembali" href="<?= base_url('cbtbanksoal') ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M15 18l-6-6 6-6"/></svg>Kembali</a>
      <button class="btn b-simpan" type="submit">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M5 13l4 4L19 7"/></svg>Simpan</button>
      <span class="sep"></span>
      <button class="btn b-cetak" type="button" onclick="cetak()">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9V3h12v6M6 18H4a1 1 0 01-1-1v-6a2 2 0 012-2h14a2 2 0 012 2v6a1 1 0 01-1 1h-2"/><rect x="6" y="14" width="12" height="7"/></svg>Cetak</button>
      <button class="btn b-word" type="button" onclick="unduh('word')">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3v12m0 0l-4-4m4 4l4-4M4 21h16"/></svg>Word</button>
      <button class="btn b-excel" type="button" onclick="unduh('excel')">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3v12m0 0l-4-4m4 4l4-4M4 21h16"/></svg>Excel</button>
      <span class="sep"></span>
      <button class="btn b-ai" type="button" id="btn-ai" onclick="isiOtomatis()">&#10024; Isi Otomatis (API)</button>
      <span id="status"></span>
    </div>

    <div class="cols">
      <div class="card">
        <h4>Hasil cetak &amp; download</h4>
        <p class="hint">Tanpa kolom soal. Pilih cara penggabungan nomor soal:</p>
        <div class="seg">
          <label><input type="radio" name="mode" value="ringkas" checked>
            <span>Ringkas<small>Materi + nomor soal saja</small></span></label>
          <label><input type="radio" name="mode" value="materi">
            <span>Per materi<small>Dengan indikator</small></span></label>
          <label><input type="radio" name="mode" value="rinci">
            <span>Materi + indikator<small>Lebih rinci</small></span></label>
        </div>
        <button class="btn b-soft b-sm" type="button" onclick="pratinjau()">&#128065; Pratinjau</button>
        <p class="hint" style="margin:10px 0 0">Cetak/download memakai isian yang tampil di bawah, jadi klik <b>Simpan</b> agar tidak hilang.</p>
      </div>

      <div class="card">
        <h4>Pakai AI lain (ChatGPT / Gemini / Claude)</h4>
        <p class="hint">Tanpa API key.</p>
        <ol class="steps">
          <li><span><button class="btn b-ai b-sm" type="button" onclick="salinUntukAI()">&#128203; Salin soal + perintah</button> lalu paste di AI</span></li>
          <li><span>Tempel jawaban AI di kotak ini, klik <b>Terapkan</b></span></li>
        </ol>
        <textarea id="hasil-ai" placeholder="Tempel jawaban AI (JSON) di sini..."></textarea>
        <div class="row-between">
          <button class="btn b-soft b-sm" type="button" onclick="terapkanHasil()">Terapkan ke Tabel</button>
          <label class="check"><input type="checkbox" id="hanya-kosong" checked><span>Hanya isi yang masih kosong</span></label>
        </div>
      </div>
    </div>

    <div id="pratinjau" class="card" style="display:none"></div>

    <div class="judul-daftar">
      <h3>Daftar Soal</h3>
      <small>Level: <b style="color:#16a34a">L1</b> mengingat &middot; <b style="color:#d97706">L2</b> menerapkan &middot; <b style="color:#dc2626">L3</b> menalar</small>
    </div>

    <?php if (empty($rows)): ?>
      <div class="card empty">Belum ada soal pada bank soal ini. Upload atau buat soal terlebih dahulu.</div>
    <?php else: ?>
    <div class="soal-list">
      <?php foreach ($rows as $r): $n = (int)$r->nomor; ?>
      <div class="item" data-lv="<?= html_escape($r->level) ?>">
        <div class="item-head">
          <span class="num"><?= $n ?></span>
          <span class="bentuk"><?= html_escape($r->bentuk) ?></span>
        </div>
        <div class="q"><?= html_escape($r->teks) ?></div>
        <div class="fields">
          <div class="f">
            <label>Materi</label>
            <input type="text" name="materi[<?= $n ?>]" value="<?= html_escape($r->materi) ?>" placeholder="Contoh: Sepak bola">
          </div>
          <div class="f">
            <label>Indikator soal</label>
            <textarea name="indikator[<?= $n ?>]" placeholder="Siswa dapat ..."><?= html_escape($r->indikator) ?></textarea>
          </div>
          <div class="f">
            <label>Level</label>
            <select class="lv <?= html_escape($r->level) ?>" name="level[<?= $n ?>]" onchange="warnaLevel(this)">
              <?php foreach (['L1','L2','L3'] as $lv): ?>
                <option value="<?= $lv ?>" <?= $r->level === $lv ? 'selected' : '' ?>><?= $lv ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </form>

</div>
</div>

<div id="area-cetak"></div>
<div id="toast"></div>

<script>
var ID_BANK = <?= (int)$bank->id_bank ?>;
var CSRF_NAME = <?= json_encode($csrf_name) ?>;
var csrfHash = <?= json_encode($csrf_hash) ?>;
var DATA_SOAL = <?= json_encode($untuk_ai, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?>;
var MAPEL = <?= json_encode(!empty($bank->nama_mapel) ? $bank->nama_mapel : $bank->bank_kode, JSON_UNESCAPED_UNICODE) ?>;
var KODE = <?= json_encode($bank->bank_kode, JSON_UNESCAPED_UNICODE) ?>;
var KONTEKS = <?= json_encode($konteks, JSON_UNESCAPED_UNICODE) ?>;

function el(name, nomor) { return document.querySelector('[name="' + name + '[' + nomor + ']"]'); }
function esc(s) {
  return String(s == null ? '' : s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
}

function toast(pesan, jenis) {
  var t = document.createElement('div');
  t.className = 'toast ' + (jenis || '');
  t.textContent = pesan;
  document.getElementById('toast').appendChild(t);
  setTimeout(function () { t.style.transition = 'opacity .3s'; t.style.opacity = '0'; setTimeout(function () { t.remove(); }, 300); }, 3800);
}

function warnaLevel(sel) {
  sel.classList.remove('L1', 'L2', 'L3');
  sel.classList.add(sel.value);
  var item = sel.closest('.item');
  if (item) item.setAttribute('data-lv', sel.value);
}

function hitungTerisi() {
  var total = DATA_SOAL.length, isi = 0;
  DATA_SOAL.forEach(function (s) {
    var i = el('indikator', s.nomor);
    if (i && i.value.trim() !== '') isi++;
  });
  document.getElementById('prog-txt').textContent = 'Terisi ' + isi + ' / ' + total;
  document.getElementById('prog-bar').style.width = (total ? Math.round(isi * 100 / total) : 0) + '%';
}
document.addEventListener('input', hitungTerisi);
hitungTerisi();

/* ---------- Hasil ringkas: cetak & download (tanpa kolom soal) ---------- */

function ambilData() {
  return DATA_SOAL.map(function (s) {
    var m = el('materi', s.nomor), i = el('indikator', s.nomor), l = el('level', s.nomor);
    return { nomor: s.nomor, bentuk: s.bentuk,
             materi: (m ? m.value : '').trim(), indikator: (i ? i.value : '').trim(), level: l ? l.value : '' };
  });
}

// 1,2,3,5,7,8 -> "1-3, 5, 7, 8"
function rentang(arr) {
  arr = arr.slice().sort(function (a, b) { return a - b; });
  var out = [], i = 0;
  while (i < arr.length) {
    var j = i;
    while (j + 1 < arr.length && arr[j + 1] === arr[j] + 1) j++;
    if (j - i >= 2) out.push(arr[i] + '-' + arr[j]);
    else if (j - i === 1) out.push(arr[i] + ', ' + arr[j]);
    else out.push(String(arr[i]));
    i = j + 1;
  }
  return out.join(', ');
}

function kelompok(data) {
  var groups = [], idx = {};
  data.forEach(function (d) {
    var key = d.materi.toLowerCase();
    if (!(key in idx)) {
      idx[key] = groups.length;
      groups.push({ materi: d.materi || '(materi belum diisi)', items: [], bentuk: [], level: [], nomor: [] });
    }
    var g = groups[idx[key]];
    g.nomor.push(d.nomor);
    if (g.bentuk.indexOf(d.bentuk) < 0) g.bentuk.push(d.bentuk);
    if (d.level && g.level.indexOf(d.level) < 0) g.level.push(d.level);
    var ik = d.indikator.toLowerCase() + '|' + d.level;
    var it = g.items.filter(function (x) { return x.key === ik; })[0];
    if (!it) { it = { key: ik, indikator: d.indikator, level: d.level, bentuk: [], nomor: [] }; g.items.push(it); }
    it.nomor.push(d.nomor);
    if (it.bentuk.indexOf(d.bentuk) < 0) it.bentuk.push(d.bentuk);
  });
  return groups;
}

function modeTerpilih() { return document.querySelector('input[name="mode"]:checked').value; }

function bangunTabel(mode) {
  var groups = kelompok(ambilData()), no = 0;
  if (mode === 'ringkas') {
    var r = '<table class="kk" border="1" cellspacing="0" cellpadding="4" style="width:100%;border-collapse:collapse">'
      + '<colgroup><col width="5%"><col width="35%"><col width="20%"><col width="10%"><col width="10%"><col width="20%"></colgroup>'
      + '<thead><tr style="background:#e8e8e8"><th>No</th><th>Materi</th><th>Nomor Soal</th><th>Jumlah</th><th>Level</th><th>Bentuk Soal</th></tr></thead><tbody>';
    groups.forEach(function (g) {
      no++;
      r += '<tr><td align="center">' + no + '</td><td>' + esc(g.materi) + '</td>'
        + '<td align="center">' + rentang(g.nomor) + '</td><td align="center">' + g.nomor.length + '</td>'
        + '<td align="center">' + esc(g.level.join(', ')) + '</td><td>' + esc(g.bentuk.join(', ')) + '</td></tr>';
    });
    r += '<tr style="background:#f3f3f3"><td></td><td><b>Total</b></td><td></td><td align="center"><b>' + DATA_SOAL.length + '</b></td><td></td><td></td></tr>';
    return r + '</tbody></table>';
  }
  var h = '<table class="kk" border="1" cellspacing="0" cellpadding="4" style="width:100%;border-collapse:collapse">'
    + '<colgroup><col width="4%"><col width="15%"><col width="49%"><col width="8%"><col width="12%"><col width="12%"></colgroup>'
    + '<thead><tr style="background:#e8e8e8"><th>No</th><th>Materi</th><th>Indikator Soal</th><th>Level</th><th>Bentuk Soal</th><th>Nomor Soal</th></tr></thead><tbody>';
  groups.forEach(function (g) {
    if (mode === 'materi') {
      no++;
      var ind = g.items.length === 1
        ? esc(g.items[0].indikator || '-')
        : g.items.map(function (it) {
            return '<div style="margin:0 0 5px 30px;text-indent:-30px"><b>' + rentang(it.nomor) + '.</b>&nbsp; ' + esc(it.indikator || '-') + '</div>';
          }).join('');
      h += '<tr><td align="center">' + no + '</td><td>' + esc(g.materi) + '</td><td>' + ind + '</td>'
        + '<td align="center">' + esc(g.level.join(', ')) + '</td><td>' + esc(g.bentuk.join(', ')) + '</td>'
        + '<td align="center">' + rentang(g.nomor) + '</td></tr>';
    } else {
      g.items.forEach(function (it, k) {
        no++;
        h += '<tr><td align="center">' + no + '</td>';
        if (k === 0) h += '<td rowspan="' + g.items.length + '">' + esc(g.materi) + '</td>';
        h += '<td>' + esc(it.indikator || '-') + '</td><td align="center">' + esc(it.level) + '</td>'
          + '<td>' + esc(it.bentuk.join(', ')) + '</td><td align="center">' + rentang(it.nomor) + '</td></tr>';
      });
    }
  });
  return h + '</tbody></table>';
}

function bangunKop() {
  return '<div class="kop"><h3>KISI-KISI SOAL</h3>'
    + '<div>Mata Pelajaran: <b>' + esc(MAPEL) + '</b> &nbsp;|&nbsp; Kode: <b>' + esc(KODE) + '</b> &nbsp;|&nbsp; Jumlah Soal: <b>' + DATA_SOAL.length + '</b></div></div>';
}

function pratinjau() {
  var p = document.getElementById('pratinjau');
  p.style.display = 'block';
  p.innerHTML = bangunKop() + bangunTabel(modeTerpilih());
  p.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function cetak() {
  document.getElementById('area-cetak').innerHTML = bangunKop() + bangunTabel(modeTerpilih());
  window.print();
}

function unduh(jenis) {
  var isi = bangunKop() + bangunTabel(modeTerpilih());
  var gaya = 'table{border-collapse:collapse} td,th{border:1px solid #000;padding:4px;font-size:11pt;vertical-align:top} '
    + '.kop{text-align:center} @page Section1{size:841.9pt 595.3pt;mso-page-orientation:landscape;margin:36pt}div.Section1{page:Section1}';
  var html = '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:w="urn:schemas-microsoft-com:office:word" '
    + 'xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40"><head><meta charset="utf-8">'
    + '<style>' + gaya + '</style></head><body><div class="Section1">' + isi + '</div></body></html>';
  var tipe = jenis === 'word' ? 'application/msword' : 'application/vnd.ms-excel';
  var ext = jenis === 'word' ? '.doc' : '.xls';
  var blob = new Blob(['\ufeff', html], { type: tipe + ';charset=utf-8' });
  var a = document.createElement('a');
  a.href = URL.createObjectURL(blob);
  a.download = 'Kisi-kisi_' + KODE.replace(/[^A-Za-z0-9_-]/g, '_') + ext;
  document.body.appendChild(a);
  a.click();
  document.body.removeChild(a);
  toast('File ' + (jenis === 'word' ? 'Word' : 'Excel') + ' diunduh.', 'ok');
}

/* ---------- Pakai AI lain: salin & tempel ---------- */

function bangunPerintah() {
  var t = 'Kamu membantu guru menyusun kisi-kisi soal ujian.\n'
    + 'Mata pelajaran: ' + MAPEL + (KONTEKS ? '. Konteks: ' + KONTEKS : '') + '.\n\n'
    + 'Untuk SETIAP soal di bawah (jangan ada yang terlewat), tentukan:\n'
    + 'Kisi-kisi ini akan dibaca oleh siswa SEKOLAH DASAR (kelas 1-6), jadi pakai bahasa yang sangat sederhana.\n\n'
    + '- materi: nama materi singkat (maks 5 kata) dengan kata yang mudah dipahami anak SD. Gunakan nama materi yang SAMA untuk soal yang topiknya sama.\n'
    + '- indikator: satu kalimat pendek (maks 15 kata) yang menjelaskan apa yang harus bisa dilakukan siswa. Awali dengan "Siswa dapat ..." lalu kata kerja sederhana (menyebutkan, menghitung, membandingkan, memilih, menjelaskan). JANGAN pakai kata "disajikan", "peserta didik", "menganalisis", "mengevaluasi", atau istilah sulit lain.\n'
    + '- level: L1 (mengingat/memahami), L2 (menerapkan), atau L3 (menalar/HOTS)\n\n'
    + 'Balas HANYA dengan JSON array dalam satu blok kode, tanpa penjelasan lain. Contoh format:\n'
    + '[{"nomor":1,"materi":"...","indikator":"...","level":"L1"}]\n\n'
    + 'Daftar soal:\n\n';
  DATA_SOAL.forEach(function (s) {
    t += 'Nomor ' + s.nomor + ' [' + s.bentuk + ']: ' + s.teks + '\n';
    if (s.opsi && s.opsi.length) t += '  Opsi: ' + s.opsi.join(' / ') + '\n';
    t += '\n';
  });
  return t;
}

function salinUntukAI() {
  var teks = bangunPerintah();
  var selesai = function () { toast('Tersalin (' + DATA_SOAL.length + ' soal). Sekarang paste di AI pilihan Anda.', 'ok'); };
  if (navigator.clipboard && window.isSecureContext) {
    navigator.clipboard.writeText(teks).then(selesai, function () { salinCadangan(teks, selesai); });
  } else {
    salinCadangan(teks, selesai);
  }
}

// Cadangan: halaman lewat http://192.168.x.x tidak boleh memakai navigator.clipboard
function salinCadangan(teks, selesai) {
  var ta = document.createElement('textarea');
  ta.value = teks;
  ta.style.position = 'fixed'; ta.style.top = '0'; ta.style.opacity = '0';
  document.body.appendChild(ta);
  ta.focus(); ta.select();
  var ok = false;
  try { ok = document.execCommand('copy'); } catch (e) {}
  document.body.removeChild(ta);
  if (ok) selesai(); else toast('Gagal menyalin otomatis.', 'err');
}

function isiBaris(it, hanyaKosong) {
  var n = parseInt(it.nomor, 10);
  var ind = el('indikator', n);
  if (!ind) return false;
  if (hanyaKosong && ind.value.trim() !== '') return false;
  ind.value = it.indikator || '';
  el('materi', n).value = it.materi || '';
  var lv = String(it.level || '').toUpperCase().trim();
  if (/^[123]$/.test(lv)) lv = 'L' + lv;
  if (['L1', 'L2', 'L3'].indexOf(lv) >= 0) { var sel = el('level', n); sel.value = lv; warnaLevel(sel); }
  hitungTerisi();
  return true;
}

function terapkanHasil() {
  var mentah = document.getElementById('hasil-ai').value;
  var a = mentah.indexOf('['), b = mentah.lastIndexOf(']');
  if (a < 0 || b < a) { toast('Format tidak dikenali. Pastikan yang ditempel adalah JSON dari AI (diawali tanda [ ).', 'err'); return; }
  var arr;
  try { arr = JSON.parse(mentah.substring(a, b + 1)); }
  catch (e) { toast('JSON dari AI tidak valid. Minta AI mengulang jawabannya dalam format JSON saja.', 'err'); return; }
  var hanyaKosong = document.getElementById('hanya-kosong').checked, terisi = 0;
  arr.forEach(function (it) { if (isiBaris(it, hanyaKosong)) terisi++; });
  toast(terisi + ' baris terisi. Periksa lalu klik Simpan.', 'ok');
}

/* ---------- Isi otomatis lewat API (server) ---------- */

async function isiOtomatis() {
  var btn = document.getElementById('btn-ai');
  var st = document.getElementById('status');
  var hanyaKosong = document.getElementById('hanya-kosong').checked;
  btn.disabled = true;
  var mulai = 0, total = 1, terisi = 0;
  try {
    while (mulai < total) {
      var body = new URLSearchParams();
      body.append(CSRF_NAME, csrfHash);
      body.append('id_bank', ID_BANK);
      body.append('mulai', mulai);
      var resp = await fetch('<?= base_url('cbtkisikisi/isi_otomatis') ?>', { method: 'POST', body: body, credentials: 'same-origin' });
      var j = await resp.json();
      if (j.csrf) csrfHash = j.csrf;
      if (!j.ok) { toast(j.pesan || 'Terjadi kesalahan.', 'err'); break; }
      total = j.total;
      j.items.forEach(function (it) { if (isiBaris(it, hanyaKosong)) terisi++; });
      mulai = j.next;
      st.textContent = 'Memproses ' + Math.min(mulai, total) + ' / ' + total + ' soal...';
      if (j.items.length === 0 && mulai >= total) break;
    }
    if (mulai >= total) { st.textContent = ''; toast('Selesai: ' + terisi + ' baris terisi. Periksa lalu klik Simpan.', 'ok'); }
  } catch (e) {
    toast('Gagal: ' + e, 'err');
  }
  btn.disabled = false;
}
</script>
</body>
</html>