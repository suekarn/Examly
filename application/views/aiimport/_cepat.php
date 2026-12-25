<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<?php
/**
 * Simpan di: application/views/aiimport/_cepat.php   (atau folder view halaman AI Soal V2 kamu)
 * Pasang di view halaman AI Soal V2 (lihat petunjuk di bawah berkas ini):
 *   1. Bungkus isi alur Gemini yang lama:  <div id="kc-gemini-wrap"> ... </div>
 *   2. Tepat sebelum pembungkus itu:       <?php $this->load->view('aiimport/_cepat'); ?>
 */
?>
<style>
.kc{--kc-line:rgba(148,163,184,.28);--kc-soft:rgba(99,102,241,.09);--kc-mute:rgba(148,163,184,.95);--kc-ok:#22c55e;--kc-warn:#fbbf24;margin:0 0 18px}
.kc *{box-sizing:border-box}
.kc-tabs{display:flex;gap:6px;padding:4px;border:1px solid var(--kc-line);border-radius:14px;background:var(--kc-soft);margin-bottom:16px}
.kc-tabs button{flex:1;border:0;background:none;color:inherit;opacity:.75;padding:10px 12px;border-radius:10px;font:600 14px inherit;cursor:pointer}
.kc-tabs button.on{opacity:1;background:linear-gradient(135deg,#34d6a6,#20c997 55%,#0e9b78);color:#fff;box-shadow:0 8px 18px -8px rgba(32,201,151,.8)}
.kc-panel{border:1px solid var(--kc-line);border-radius:20px;padding:22px 24px;background:var(--kc-soft);margin-bottom:16px}
.kc-h{display:flex;align-items:center;gap:10px;margin:0 0 2px;font:700 18px "Lora",Georgia,serif}
.kc-num{width:28px;height:28px;border-radius:50%;background:#c7d2fe;color:#1e1b4b;display:inline-flex;align-items:center;justify-content:center;font:800 13px inherit}
.kc-sub{margin:0 0 14px 38px;color:var(--kc-mute);font-size:13.5px}
.kc-drop{display:flex;align-items:center;gap:16px;padding:22px;border:2px dashed var(--kc-line);border-radius:14px;cursor:pointer}
.kc-drop:hover,.kc-drop.over{border-color:#20c997}
.kc-ico{width:48px;height:48px;border-radius:12px;background:rgba(99,102,241,.25);display:flex;align-items:center;justify-content:center;font-size:22px}
.kc-drop b{display:block}.kc-drop small{color:var(--kc-mute);font-size:13px}
.kc-btn{border:0;border-radius:10px;padding:11px 20px;color:#fff;font:700 14px inherit;cursor:pointer;background:linear-gradient(135deg,#34d6a6,#20c997 55%,#0e9b78);text-decoration:none;display:inline-block}
.kc-btn:disabled{opacity:.5;cursor:wait}.kc-btn.sec{background:#2563eb}
.kc-btn.ghost{background:none;color:inherit;border:1px solid var(--kc-line)}
.kc-row{display:flex;gap:12px;flex-wrap:wrap;margin-top:16px}
.kc-msg{margin:12px 0 0;font-size:13.5px;color:var(--kc-mute)}.kc-msg.err{color:#f87171}
.kc-q{border:1px solid var(--kc-line);border-radius:14px;padding:12px 14px;margin-bottom:10px}
.kc-q.kosong{border-color:rgba(251,191,36,.55)}
.kc-mentah{max-height:320px;overflow:auto;font:12px/1.5 ui-monospace,Consolas,monospace;white-space:pre-wrap;background:rgba(0,0,0,.22);padding:10px;border-radius:8px;margin:8px 0 0}
.kc-qh .kc-add + .kc-add{margin-left:6px}
.kc-edit{margin:6px 0}.kc-edit .kc-opt{margin-bottom:6px}.kc-edit .kc-opt b{min-width:24px}
.kc-q.gbr{border-color:rgba(96,165,250,.75)}
.kc-tp{font:600 12px inherit;border:1px solid var(--kc-line);border-radius:8px;background:transparent;color:inherit;padding:2px 6px;cursor:pointer}
.kc-tp option{color:#111}
.kc-qh{display:flex;gap:8px;align-items:center;margin-bottom:6px;font-size:12.5px;color:var(--kc-mute)}
.kc-qh b{color:inherit;font-size:14px}
.kc-qt{white-space:pre-wrap;margin-bottom:8px}
.kc-badge{font-size:11.5px;font-weight:700;padding:1px 8px;border-radius:6px;background:rgba(99,102,241,.25);margin:0 2px}
.kc-opt{display:flex;gap:8px;align-items:flex-start;padding:5px 6px;border-radius:8px}
.kc-opt button{flex:0 0 auto;min-width:30px;height:28px;border-radius:8px;border:1px solid var(--kc-line);background:none;color:inherit;font:700 13px inherit;cursor:pointer}
.kc-opt button:hover{border-color:#20c997}
.kc-opt.on{background:rgba(34,197,94,.12)}.kc-opt.on button{background:#22c55e;border-color:#22c55e;color:#fff}
.kc-opt span{padding-top:3px;white-space:pre-wrap}
.kc-jw{width:100%;border:1px solid var(--kc-line);border-radius:8px;background:none;color:inherit;padding:7px 10px;font:inherit}
.kc-add{border:1px dashed var(--kc-line);background:none;color:inherit;border-radius:8px;font:600 12px inherit;padding:2px 9px;cursor:pointer;opacity:.85;margin-left:auto}
.kc-opt .kc-add{margin-left:6px;flex:0 0 auto;min-width:0;height:auto}
.kc-add:hover{border-color:#20c997;opacity:1}
.kc-gbr{display:inline-flex;flex-direction:column;align-items:flex-start;gap:3px;margin:4px 6px 4px 0;vertical-align:top}
.kc-thumb{max-width:220px;max-height:140px;border-radius:8px;border:1px solid var(--kc-line);background:#fff;object-fit:contain}
.kc-badge.x{cursor:pointer}.kc-badge.x:hover{background:rgba(248,113,113,.35)}
.kc-note{font-size:13px;color:var(--kc-mute);margin-top:10px}
.kc-ring{margin:4px 0 14px}.kc-ring .besar{font:700 22px inherit;margin:0 0 8px}.kc-ring .besar small{font:500 14px inherit;color:var(--kc-mute)}
.kc-prog{height:8px;border-radius:99px;background:var(--kc-line);overflow:hidden}.kc-prog i{display:block;height:100%;background:var(--kc-ok);border-radius:99px;transition:width .25s}
.kc-prog-t{font-size:13.5px;margin:6px 0 0}.kc-petunjuk{margin:10px 0 0;padding:10px 14px;border-radius:12px;font-size:14px;background:rgba(251,191,36,.13)}.kc-petunjuk.ok{background:rgba(34,197,94,.14)}
.kc-seg{display:inline-flex;border:1px solid var(--kc-line);border-radius:10px;overflow:hidden;margin:6px 0 14px}
.kc-seg button{border:0;background:none;color:inherit;padding:8px 16px;font:600 13.5px inherit;cursor:pointer;opacity:.8}.kc-seg button.on{background:rgba(32,201,151,.2);opacity:1}
.kc-pill{margin-left:auto;font-size:12px;font-weight:700;padding:2px 10px;border-radius:99px}.kc-pill.ok{background:rgba(34,197,94,.16);color:var(--kc-ok)}.kc-pill.warn{background:rgba(251,191,36,.18);color:#b7791f}
.kc-aksi{display:flex;gap:8px;flex-wrap:wrap;margin-top:8px}.kc-aksi .kc-add{margin-left:0}
.kc-warnbox{font-size:13px;color:#2563eb;margin:0 0 8px}
.kc-more{margin-top:18px;font-size:13px;color:var(--kc-mute)}.kc-more summary{cursor:pointer}.kc-more label{display:flex;gap:6px;align-items:center;margin:10px 0}.kc-more a{color:inherit}
@media(max-width:560px){.kc-drop{flex-direction:column;text-align:center}.kc-sub{margin-left:0}}
</style>

<div class="kc" id="kc">
  <div class="kc-tabs" id="kcTabs">
    <button type="button" class="on" data-t="gemini">✨ Pakai Gemini</button>
    <button type="button" data-t="cepat">⚡ Cepat (tanpa AI)</button>
  </div>

  <div id="kc-panel-cepat" style="display:none">
    <div class="kc-panel">
      <h2 class="kc-h"><span class="kc-num">1</span>Unggah berkas soal Word</h2>
      <p class="kc-sub">Format .docx. Tanpa AI, soal tidak dikirim ke layanan luar.</p>
      <label class="kc-drop" id="kcDrop">
        <div class="kc-ico">📄</div>
        <div><b id="kcDropJudul">Pilih berkas atau seret ke sini</b><small>.docx, maksimal 20 MB</small></div>
        <input type="file" id="kcFile" accept=".docx" hidden>
      </label>
      <input type="file" id="kcGbr" accept="image/png,image/jpeg,image/gif" hidden>
      <p class="kc-msg" id="kcMsg"></p>
      <p class="kc-note">Setelah diunggah, periksa hasilnya, pilih kunci jawaban, lalu unduh.</p>
    </div>

    <div class="kc-panel" id="kcHasil" style="display:none">
      <h2 class="kc-h"><span class="kc-num" style="background:#bbf7d0">✓</span>Hasil konversi</h2>
      <p class="kc-sub" id="kcSub"></p>
      <div class="kc-petunjuk" id="kcPeringatan" style="display:none;background:rgba(248,113,113,.16);margin:0 0 14px"></div>

      <div class="kc-ring" id="kcRing"></div>

      <div class="kc-seg" id="kcSeg">
        <button type="button" class="on" data-f="semua">Semua soal</button>
        <button type="button" data-f="cek" id="kcSegCek">Perlu dilengkapi</button>
      </div>
      <div id="kcDaftar"></div>

      <div class="kc-row">
        <button class="kc-btn" type="button" id="kcUnduh">⬇ Unduh hasil (.docx)</button>
        <button class="kc-btn ghost" type="button" id="kcReset">Konversi berkas lain</button>
      </div>
      <p class="kc-msg" id="kcMsg2"></p>

      <details class="kc-more">
        <summary>Lainnya</summary>
        <label><input type="checkbox" id="kcSemuaG"> Tampilkan tombol tambah gambar di semua soal</label>
        <p><a id="kcTxt" href="#">Unduh daftar soal yang perlu dicek (.txt)</a></p>
        <p>Teks mentah dari Word (untuk pengecekan). <b>·</b> spasi, <b>→</b> tab, <b>⟨U+…⟩</b> karakter khusus. <span id="kcVersi"></span></p>
        <pre class="kc-mentah" id="kcMentah"></pre>
      </details>
    </div>
  </div>
</div>

<script>
(function () {
  var $ = function (i) { return document.getElementById(i); };
  var URL_BASE = '<?= site_url('konversi_cepat') ?>';
  var CSRF_N = '<?= $this->security->get_csrf_token_name(); ?>', CSRF_H = '<?= $this->security->get_csrf_hash(); ?>';
  var TIPE = {1: 'Pilihan ganda', 2: 'PG kompleks', 3: 'Menjodohkan', 4: 'Isian singkat', 5: 'Uraian'};
  var S = {token: '', soal: [], kunci: {}, jawaban: {}, masalah: [], opsiBaru: {}, edit: {}};

  function h(tag, attrs) {
    var e = document.createElement(tag), i, c;
    for (var k in (attrs || {})) { if (k === 'class') e.className = attrs[k]; else e.setAttribute(k, attrs[k]); }
    for (i = 2; i < arguments.length; i++) { c = arguments[i]; if (c == null) continue; e.appendChild(typeof c === 'string' ? document.createTextNode(c) : c); }
    return e;
  }
  function teks(s, i, tempat) {   // teks aman + penanda gambar/rumus jadi lencana (gambar bisa dibuang jika i diberikan)
    var f = document.createDocumentFragment();
    String(s || '').split(/(\[\[IMG:\d+\]\]|\[\[EQ:\d+\|[\s\S]*?\]\])/).forEach(function (p) {
      if (!p) return;
      var m = p.match(/^\[\[IMG:(\d+)\]\]$/), q = p.match(/^\[\[EQ:(\d+)\|/);
      if (m) {
        var bd = h('span', {class: 'kc-badge' + (i !== undefined ? ' x' : '')}, '🖼 gambar ' + m[1] + (i !== undefined ? ' ✕' : ''));
        if (i !== undefined) { bd.title = 'Klik untuk membuang gambar ini dari soal'; bd.addEventListener('click', function () { buang(i, tempat, m[1]); }); }
        if (S.token) {   // pratinjau gambar yang terbaca dari Word
          var im = h('img', {src: URL_BASE + '/lihat/' + S.token + '/' + m[1], alt: 'gambar ' + m[1], loading: 'lazy', class: 'kc-thumb'});
          im.addEventListener('error', function () { im.style.display = 'none'; });
          f.appendChild(h('span', {class: 'kc-gbr'}, im, bd));
        } else f.appendChild(bd);
      }
      else if (q) f.appendChild(h('span', {class: 'kc-badge'}, '∑ rumus ' + q[1]));
      else f.appendChild(document.createTextNode(p));
    });
    return f;
  }
  function msg(id, t, err) { var e = $(id); e.textContent = t || ''; e.className = 'kc-msg' + (err ? ' err' : ''); }

  // ---- tab ----
  var gem = null;   // pembungkus alur Gemini ada di bawah berkas ini, jadi dicari setelah halaman selesai dimuat
  $('kcTabs').addEventListener('click', function (e) {
    var b = e.target.closest('button'); if (!b) return;
    var c = b.getAttribute('data-t') === 'cepat';
    Array.prototype.forEach.call($('kcTabs').children, function (x) { x.classList.toggle('on', x === b); });
    $('kc-panel-cepat').style.display = c ? '' : 'none';
    if (gem) gem.style.display = c ? 'none' : '';
  });
  function initTab() {
    gem = document.getElementById('kc-gemini-wrap');
    if (!gem) { $('kcTabs').style.display = 'none'; $('kc-panel-cepat').style.display = ''; return; }
    // tab bawaan saat halaman dibuka = Pakai Gemini (Cepat tanpa AI tetap bisa dipilih)
    gem.style.display = '';
    $('kc-panel-cepat').style.display = 'none';
    Array.prototype.forEach.call($('kcTabs').children, function (x) { x.classList.toggle('on', x.getAttribute('data-t') === 'gemini'); });
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initTab); else initTab();

  // ---- unggah ----
  $('kcFile').addEventListener('change', function () { kirim(this.files[0]); });
  var dr = $('kcDrop');
  ['dragover', 'dragenter'].forEach(function (n) { dr.addEventListener(n, function (e) { e.preventDefault(); dr.classList.add('over'); }); });
  ['dragleave', 'drop'].forEach(function (n) { dr.addEventListener(n, function (e) { e.preventDefault(); dr.classList.remove('over'); }); });
  dr.addEventListener('drop', function (e) { kirim(e.dataTransfer.files[0]); });

  function kirim(f) {
    if (!f) return;
    if (!/\.docx$/i.test(f.name)) { msg('kcMsg', 'Berkas harus berformat .docx.', true); return; }
    $('kcDropJudul').textContent = f.name; $('kcHasil').style.display = 'none'; msg('kcMsg', 'Memproses…');
    var fd = new FormData(); fd.append('berkas', f); if (CSRF_N) fd.append(CSRF_N, CSRF_H);
    fetch(URL_BASE + '/proses', {method: 'POST', body: fd, credentials: 'same-origin'})
      .then(function (r) { return r.json().catch(function () { return {status: 'error', message: 'Respons server tidak valid (kode ' + r.status + ').'}; }); })
      .then(function (d) {
        if (d.status !== 'success') { msg('kcMsg', d.message || 'Gagal memproses berkas.', true); return; }
        msg('kcMsg', '');
        S = {token: d.token, soal: d.soal, masalah: d.masalah, kunci: {}, jawaban: {}, opsiBaru: {}, edit: {}};
        S.soal.forEach(function (q, i) {
          if (q.tipe === 1 || q.tipe === 2) S.kunci[i] = (q.kunci || []).slice();
          else if (q.tipe === 4 || q.tipe === 5) S.jawaban[i] = q.jawaban || '';
        });
        filter = 'semua'; ringkas(d); daftar(); $('kcHasil').style.display = ''; $('kcHasil').scrollIntoView({behavior: 'smooth', block: 'start'});
      })
      .catch(function (e) { msg('kcMsg', 'Gagal menghubungi server: ' + e.message, true); });
  }

  function ringkas(d) {
    $('kcSub').textContent = d.berkas;
    $('kcMentah').textContent = d.mentah || '';
    $('kcVersi').textContent = 'Mesin ' + (d.versi || 'lama') + '.';
    // peringatan bila pembaca soal (Cepat_converter.php) di server bukan versi terbaru
    var TERBARU = 8, v = parseInt(String(d.versi || '').replace(/\D/g, ''), 10) || 0, pw = $('kcPeringatan');
    pw.style.display = v < TERBARU ? '' : 'none';
    pw.textContent = v < TERBARU ? '⚠ Pembaca soal yang terpasang di server masih versi ' + (d.versi || 'lama') + ' (terbaru: v' + TERBARU + '), sehingga soal bisa tercampur. Ganti application/libraries/Cepat_converter.php dengan versi terbaru, restart Apache, lalu unggah ulang berkas ini.' : '';
    $('kcTxt').href = URL_BASE + '/daftar/' + d.token;
  }

  // soal yang menyebut gambar tapi tak ada gambarnya, atau opsi kosong (biasanya opsi berupa gambar)
  var REF = /(?:gambar|diagram|grafik|foto|ilustrasi|peta|bagan|denah|skema|poster)[^.?!\n]{0,40}\b(?:berikut|di bawah|di atas|tersebut|ini)\b|\b(?:perhatikan|amati|lihat)\s+(?:gambar|diagram|grafik|foto|ilustrasi|peta|bagan|denah|skema|poster)/i;
  function opsiKosong(q) {
    var r = []; (q.opsi || []).forEach(function (o, k) { if (!o || !String(o).trim() || o === '[CEK]') r.push(k); }); return r;
  }
  function cekGbr(i) {
    var q = S.soal[i], a = [], isi = (q.pertanyaan || '') + ' ' + (q.opsi || []).join(' ');
    if (q.tipe !== 3 && REF.test(q.pertanyaan || '') && isi.indexOf('[[IMG:') < 0 && (q.pertanyaan || '').indexOf('[TABEL') < 0) a.push('Soal menyebut gambar tetapi belum ada gambarnya. Klik 🖼＋ Gambar soal untuk mengunggah.');
    var ok = opsiKosong(q);
    if (ok.length) a.push('Opsi ' + ok.map(function (k) { return String.fromCharCode(65 + k); }).join(', ') + ' kosong (mungkin berupa gambar). Klik 🖼＋ di opsi itu untuk mengunggah.');
    return a;
  }
  function kosong(i) { var q = S.soal[i]; return (q.tipe === 1 || q.tipe === 2) && !(S.kunci[i] && S.kunci[i].length); }
  // satu alasan singkat bila soal belum beres: '' = siap
  function alasan(i) {
    var q = S.soal[i];
    if (cekGbr(i).length) return 'Cek gambar';
    if (kosong(i)) return 'Pilih kunci';
    if (q.tipe === 4 && !String(S.jawaban[i] || '').trim()) return 'Isi jawaban';
    return '';
  }
  var filter = 'semua';

  function daftar() {
    var pg = 0, isi = 0, belum = 0;
    S.soal.forEach(function (q, i) { if (q.tipe === 1 || q.tipe === 2) { pg++; if (!kosong(i)) isi++; } if (alasan(i)) belum++; });

    // ringkasan: jumlah soal, kemajuan kunci, satu petunjuk
    var ring = $('kcRing'); ring.textContent = '';
    ring.appendChild(h('p', {class: 'besar'}, S.soal.length + ' soal terbaca'));
    if (pg) {
      ring.appendChild(h('div', {class: 'kc-prog'}, h('i', {style: 'width:' + Math.round(isi * 100 / pg) + '%'})));
      ring.appendChild(h('p', {class: 'kc-prog-t'}, 'Kunci jawaban: ' + isi + ' dari ' + pg + ' terisi'));
    }
    ring.appendChild(h('div', {class: 'kc-petunjuk' + (belum ? '' : ' ok')},
      belum ? (isi < pg ? 'Klik huruf jawaban yang benar di setiap soal. ' : '') + (belum - (pg - isi) > 0 ? 'Soal bertanda kuning perlu dicek.' : '')
            : '✓ Semua soal sudah lengkap. Silakan unduh hasilnya.'));
    $('kcSegCek').textContent = 'Perlu dilengkapi (' + belum + ')';
    Array.prototype.forEach.call($('kcSeg').children, function (b) { b.classList.toggle('on', b.getAttribute('data-f') === filter); });

    var box = $('kcDaftar'); box.textContent = '';
    var semuaG = $('kcSemuaG').checked;
    S.soal.forEach(function (q, i) {
      var al = alasan(i);
      if (filter === 'cek' && !al) return;
      var cg = cekGbr(i), pgq = (q.tipe === 1 || q.tipe === 2);
      var card = h('div', {class: 'kc-q' + (al ? ' kosong' : '')});

      // jenis soal: hanya soal tanpa opsi (isian/uraian) yang bisa diganti
      var tp = h('span', {}, TIPE[q.tipe]);
      if (q.tipe === 4 || q.tipe === 5) {
        tp = h('select', {class: 'kc-tp', title: 'Ubah jenis soal'}, h('option', {value: '4'}, 'Isian singkat'), h('option', {value: '5'}, 'Uraian'));
        tp.value = String(q.tipe);
        tp.addEventListener('change', function () { q.tipe = parseInt(tp.value, 10); daftar(); });
      }
      card.appendChild(h('div', {class: 'kc-qh'}, h('b', {}, 'No. ' + (i + 1)), tp, h('span', {class: 'kc-pill ' + (al ? 'warn' : 'ok')}, al || '✓ Siap')));
      card.appendChild(h('div', {class: 'kc-qt'}, teks(q.pertanyaan, i, 'q')));
      if (cg.length) { var wb = h('div', {class: 'kc-warnbox'}); cg.forEach(function (m) { wb.appendChild(h('div', {}, 'ⓘ ' + m)); }); card.appendChild(wb); }

      // tombol perbaikan hanya muncul bila soal/opsi terdeteksi bergambar atau tampak kacau
      var sus = (q.opsi || []).some(function (o) { return /[\t\n]/.test(o) || String(o).length > 300 || /\s[b-eB-E][\.\)]\s/.test(o); });
      var adaGambar = /\[\[IMG:\d+\]\]/.test(q.pertanyaan || '') || REF.test(q.pertanyaan || '');
      var aksi = h('div', {class: 'kc-aksi'});
      if (semuaG || adaGambar) {
        var bq = h('button', {type: 'button', class: 'kc-add', title: 'Tambah atau ganti gambar di soal'}, '🖼 Tambah gambar soal');
        bq.addEventListener('click', function () { pilihGambar(i, 'q'); });
        aksi.appendChild(bq);
      }
      if (semuaG || (!pgq && q.tipe !== 3 && adaGambar) || (pgq && (opsiKosong(q).length || sus))) {
        var be = h('button', {type: 'button', class: 'kc-add', title: 'Ketik pilihan jawaban sendiri'}, pgq ? '✎ Ubah opsi' : '✎ Ketik opsi jawaban');
        be.addEventListener('click', function () { S.edit[i] = true; daftar(); });
        aksi.appendChild(be);
      }

      if (S.edit[i]) { card.appendChild(editorOpsi(i, q)); box.appendChild(card); return; }
      if (pgq) {
        q.opsi.forEach(function (o, k) {
          var hr = String.fromCharCode(65 + k), on = (S.kunci[i] || []).indexOf(hr) >= 0;
          var b = h('button', {type: 'button', title: 'Klik untuk menjadikan jawaban benar'}, hr);
          b.addEventListener('click', function () { setKunci(i, hr); });
          var bo = null, kosongO = (!o || !String(o).trim() || o === '[CEK]');
          if (semuaG || kosongO || /\[\[IMG:\d+\]\]/.test(o)) {
            bo = h('button', {type: 'button', class: 'kc-add', title: 'Tambah atau ganti gambar di opsi ' + hr}, '🖼');
            bo.addEventListener('click', function () { pilihGambar(i, 'o' + k); });
          }
          card.appendChild(h('div', {class: 'kc-opt' + (on ? ' on' : '')}, b, h('span', {}, kosongO ? h('em', {style: 'opacity:.6'}, '(kosong) ketik opsi atau tambah gambar') : teks(o, i, 'o' + k)), bo));
        });
        if (q.tipe === 2) card.appendChild(h('div', {class: 'kc-note'}, 'Boleh memilih lebih dari satu jawaban benar.'));
      } else if (q.tipe === 3) {
        card.appendChild(h('div', {class: 'kc-note'}, 'Soal menjodohkan: pasangan dibaca dari berkas asli.'));
      } else {
        var inp = h('input', {class: 'kc-jw', type: 'text', placeholder: q.tipe === 4 ? 'Jawaban singkat' : 'Pedoman jawaban (boleh kosong)'});
        inp.value = S.jawaban[i] || '';
        inp.addEventListener('input', function () { S.jawaban[i] = inp.value; });
        inp.addEventListener('change', daftar);
        card.appendChild(inp);
      }
      if (aksi.children.length) card.appendChild(aksi);
      box.appendChild(card);
    });
    if (!box.children.length) box.appendChild(h('p', {class: 'kc-note'}, filter === 'cek' ? '✓ Tidak ada soal yang perlu dilengkapi.' : ''));
  }

  // ---- opsi manual: ketik pilihan jawaban sendiri (mis. opsi aslinya berupa gambar) lalu soal jadi pilihan ganda ----
  function editorOpsi(i, q) {
    var wrap = h('div', {class: 'kc-edit'});
    var isi = (q.tipe === 1 || q.tipe === 2) ? (q.opsi || []).slice() : [];
    var n = Math.min(10, Math.max(4, isi.length + (isi.length >= 4 ? 1 : 0)));
    var inputs = [];
    wrap.appendChild(h('p', {class: 'kc-note'}, 'Ketik pilihan jawaban seperti yang tampak di soal (minimal 2). Soal akan menjadi pilihan ganda; pilih kuncinya sesudah disimpan.'));
    for (var k = 0; k < n; k++) {
      var inp = h('input', {class: 'kc-jw', type: 'text', placeholder: 'Opsi ' + String.fromCharCode(65 + k) + (k >= 4 ? ' (boleh kosong)' : '')});
      inp.value = isi[k] || '';
      inputs.push(inp);
      wrap.appendChild(h('div', {class: 'kc-opt'}, h('b', {}, String.fromCharCode(65 + k)), inp));
    }
    var simpan = h('button', {type: 'button', class: 'kc-btn'}, 'Simpan opsi');
    var batal = h('button', {type: 'button', class: 'kc-btn ghost'}, 'Batal');
    simpan.addEventListener('click', function () {
      var hasil = inputs.map(function (x) { return x.value.replace(/\s+/g, ' ').trim(); }).filter(function (x) { return x !== ''; });
      if (hasil.length < 2) { msg('kcMsg2', 'Isi minimal 2 opsi.', true); return; }
      q.opsi = hasil;
      if (q.tipe !== 1 && q.tipe !== 2) { q.tipe = 1; delete q.jawaban; }
      S.kunci[i] = [];
      S.opsiBaru[i] = hasil;
      S.edit[i] = false;
      msg('kcMsg2', 'Opsi soal ' + (i + 1) + ' disimpan. Pilih kuncinya dengan mengklik hurufnya.');
      daftar();
    });
    batal.addEventListener('click', function () { S.edit[i] = false; daftar(); });
    wrap.appendChild(h('div', {class: 'kc-row'}, simpan, batal));
    return wrap;
  }

  // ---- gambar manual: pilih tempat (soal / opsi), pilih berkas gambar, server memasangnya ----
  var tujuan = null;
  function pilihGambar(i, tempat) { tujuan = {i: i, tempat: tempat}; $('kcGbr').value = ''; $('kcGbr').click(); }
  function ganti(d, i) { if (d.status !== 'success') { msg('kcMsg2', d.message || 'Gagal.', true); return false; } S.soal[i] = d.soal; daftar(); return true; }
  function kirimGbr(fd, i, pesan) {
    fd.append('token', S.token); fd.append('idx', i); if (CSRF_N) fd.append(CSRF_N, CSRF_H);
    return fetch(URL_BASE + pesan, {method: 'POST', body: fd, credentials: 'same-origin'})
      .then(function (r) { return r.json().catch(function () { return {status: 'error', message: 'Respons server tidak valid (kode ' + r.status + ').'}; }); });
  }
  $('kcGbr').addEventListener('change', function () {
    var f = this.files[0], t = tujuan; if (!f || !t) return;
    msg('kcMsg2', 'Memasang gambar…');
    var fd = new FormData(); fd.append('tempat', t.tempat); fd.append('gbr', f);
    kirimGbr(fd, t.i, '/gambar').then(function (d) { if (ganti(d, t.i)) msg('kcMsg2', 'Gambar dipasang di soal ' + (t.i + 1) + '.'); })
      .catch(function (e) { msg('kcMsg2', 'Gagal menghubungi server: ' + e.message, true); });
  });
  function buang(i, tempat, n) {
    var fd = new FormData(); fd.append('tempat', tempat); fd.append('n', n);
    kirimGbr(fd, i, '/gambar_hapus').then(function (d) { if (ganti(d, i)) msg('kcMsg2', 'Gambar dibuang dari soal ' + (i + 1) + '.'); })
      .catch(function (e) { msg('kcMsg2', 'Gagal menghubungi server: ' + e.message, true); });
  }

  function setKunci(i, hr) {
    var q = S.soal[i], cur = S.kunci[i] || [], p = cur.indexOf(hr);
    if (q.tipe === 1) S.kunci[i] = (p >= 0) ? [] : [hr];
    else { if (p >= 0) cur.splice(p, 1); else cur.push(hr); cur.sort(); S.kunci[i] = cur; }
    daftar();
  }
  $('kcSeg').addEventListener('click', function (e) { var b = e.target.closest('button'); if (!b) return; filter = b.getAttribute('data-f'); daftar(); });
  $('kcSemuaG').addEventListener('change', daftar);

  $('kcUnduh').addEventListener('click', function () {
    var b = this; b.disabled = true; msg('kcMsg2', 'Menyusun berkas…');
    var fd = new FormData();
    fd.append('token', S.token); fd.append('kunci', JSON.stringify(S.kunci)); fd.append('jawaban', JSON.stringify(S.jawaban));
    var tipeMap = {}; S.soal.forEach(function (q, i) { if (q.tipe === 4 || q.tipe === 5) tipeMap[i] = q.tipe; }); fd.append('tipe', JSON.stringify(tipeMap)); fd.append('opsi', JSON.stringify(S.opsiBaru));
    if (CSRF_N) fd.append(CSRF_N, CSRF_H);
    fetch(URL_BASE + '/buat', {method: 'POST', body: fd, credentials: 'same-origin'})
      .then(function (r) { return r.json(); })
      .then(function (d) {
        if (d.status !== 'success') { msg('kcMsg2', d.message || 'Gagal membuat berkas.', true); return; }
        msg('kcMsg2', ''); window.location.href = URL_BASE + '/unduh/' + d.token;
      })
      .catch(function (e) { msg('kcMsg2', 'Gagal menghubungi server: ' + e.message, true); })
      .then(function () { b.disabled = false; });
  });
  $('kcReset').addEventListener('click', function () {
    $('kcHasil').style.display = 'none'; $('kcFile').value = ''; $('kcDropJudul').textContent = 'Pilih berkas atau seret ke sini';
    S = {token: '', soal: [], kunci: {}, jawaban: {}, masalah: [], opsiBaru: {}, edit: {}}; window.scrollTo({top: 0, behavior: 'smooth'});
  });
})();
</script>
<?php
/*
 PETUNJUK PASANG DI VIEW AI SOAL V2:
   <?php $this->load->view('aiimport/_cepat'); ?>
   <div id="kc-gemini-wrap">
       ... seluruh isi alur lama (Unggah berkas -> Kirim ke Gemini -> Tempel jawaban) ...
   </div>
*/
?>