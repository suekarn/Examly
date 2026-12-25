<?php
/**
 * Simpan di: application/views/aiimport/kisi_panel.php
 *
 * Panel "Kisi-kisi Otomatis" yang berdiri sendiri. Muncul sendiri setelah soal selesai dikonversi.
 * Pasang dengan satu baris di application/views/aiimport/index.php (di bawah bagian hasil konversi):
 *     <?php $this->load->view('aiimport/kisi_panel'); ?>
 *
 * CATATAN: kalau index.php Anda sudah memakai versi baru yang punya langkah 4 bawaan (id "blokKisi"),
 * panel ini otomatis tidak tampil, jadi tidak akan dobel.
 */
?>
<div id="kisiPanel" style="display:none;margin-top:22px;padding:20px;border-radius:16px;border:1px solid rgba(120,130,200,.35);background:rgba(120,130,200,.07);">
  <div style="display:flex;align-items:center;gap:10px;margin-bottom:6px;">
    <span style="width:30px;height:30px;border-radius:50%;background:#2f3d9a;color:#fff;display:flex;align-items:center;justify-content:center;font-weight:700;">4</span>
    <h3 style="margin:0;font-size:18px;">Kisi-kisi otomatis</h3>
  </div>
  <p style="margin:0 0 14px;opacity:.8;">Soal sudah jadi. Buat kisi-kisi untuk guru dan panduan belajar yang mudah dipahami siswa.</p>

  <label style="font-weight:600;">A. Kirim ke Gemini</label>
  <textarea id="kisiPaket" readonly rows="4" style="width:100%;margin:6px 0;font-size:12px;"></textarea>
  <div style="margin-bottom:14px;">
    <button type="button" id="kisiSalin" class="btn btn-primary">Salin prompt kisi-kisi</button>
    <a href="https://gemini.google.com/app" target="_blank" rel="noopener" class="btn btn-default">Buka Gemini</a>
    <span id="kisiSalinInfo" style="margin-left:8px;opacity:.8;"></span>
  </div>

  <label style="font-weight:600;">B. Tempel jawaban Gemini (JSON)</label>
  <input type="text" id="kisiJudul" placeholder="Judul (opsional), mis. Kisi-kisi PTS Matematika Kelas 7" style="width:100%;margin:6px 0;">
  <textarea id="kisiJson" rows="6" placeholder="Tempel seluruh jawaban Gemini di sini (mulai { sampai })" style="width:100%;margin:6px 0;"></textarea>
  <button type="button" id="kisiBuat" class="btn btn-success">Buat kisi-kisi</button>
  <span id="kisiStatus" style="margin-left:8px;"></span>

  <div id="kisiHasil" style="display:none;margin-top:18px;">
    <div id="kisiWarn" style="display:none;padding:10px 12px;border-radius:8px;background:#fff4d6;color:#7a5a00;margin-bottom:12px;"></div>
    <div style="margin-bottom:10px;">
      <button type="button" class="btn btn-default kisi-tab" data-t="guru">Untuk guru</button>
      <button type="button" class="btn btn-default kisi-tab" data-t="siswa">Untuk siswa</button>
      <a id="kisiUnduhGuru" class="btn btn-primary" href="#">Unduh Word (guru)</a>
      <a id="kisiUnduhSiswa" class="btn btn-primary" href="#">Unduh Word (siswa)</a>
    </div>
    <div id="kisiView" style="overflow:auto;background:#fff;color:#111;padding:14px;border-radius:10px;"></div>
  </div>
</div>

<script>
(function () {
  if (document.getElementById('blokKisi')) return; // index.php baru sudah punya langkah 4 bawaan

  var CSRF_NAME = <?= json_encode(isset($csrf_name) ? $csrf_name : $this->security->get_csrf_token_name()) ?>;
  var CSRF_HASH = <?= json_encode(isset($csrf_hash) ? $csrf_hash : $this->security->get_csrf_hash()) ?>;
  var URL_SIMPAN = <?= json_encode(site_url('aiimport/kisi_simpan')) ?>;
  var st = { token: '', jumlah: 0, guru: '', siswa: '' };
  function $(id) { return document.getElementById(id); }

  // Dipanggil setiap respon /aiimport/* : simpan token CSRF terbaru, dan tampilkan panel bila soal selesai dikonversi.
  function tangkap(d) {
    if (!d || typeof d !== 'object') return;
    if (d.csrf) CSRF_HASH = d.csrf;
    if (!d.ok || !d.kisi_paket) return;
    st.token = d.kisi_token || ''; st.jumlah = d.jumlah || 0;
    $('kisiPaket').value = d.kisi_paket;
    $('kisiJson').value = ''; $('kisiHasil').style.display = 'none'; $('kisiStatus').textContent = '';
    $('kisiPanel').style.display = 'block';
  }

  // Pantau fetch() dan jQuery.ajax tanpa mengubah kode halaman yang sudah ada.
  var asli = window.fetch;
  if (asli) {
    window.fetch = function () {
      var a = arguments, p = asli.apply(this, a), u = '';
      try { u = typeof a[0] === 'string' ? a[0] : ((a[0] && a[0].url) || ''); } catch (e) {}
      if (u.indexOf('aiimport/') > -1) {
        p.then(function (r) { return r.clone().json(); }).then(tangkap).catch(function () {});
      }
      return p;
    };
  }
  window.addEventListener('load', function () {
    if (!window.jQuery) return;
    window.jQuery(document).ajaxSuccess(function (e, xhr, s, d) {
      if ((s.url || '').indexOf('aiimport/') === -1) return;
      if (typeof d === 'string') { try { d = JSON.parse(d); } catch (x) { return; } }
      tangkap(d);
    });
  });

  $('kisiSalin').onclick = function () {
    var ta = $('kisiPaket'), info = $('kisiSalinInfo');
    function ok() { info.textContent = 'Tersalin. Tempel di Gemini.'; }
    ta.select(); ta.setSelectionRange(0, 9999999);
    if (navigator.clipboard && window.isSecureContext) navigator.clipboard.writeText(ta.value).then(ok);
    else { try { document.execCommand('copy'); ok(); } catch (e) { info.textContent = 'Salin manual (Ctrl+C).'; } }
  };

  function tab(t) { $('kisiView').innerHTML = t === 'guru' ? st.guru : st.siswa; }
  Array.prototype.forEach.call(document.querySelectorAll('.kisi-tab'), function (b) {
    b.onclick = function () { tab(b.getAttribute('data-t')); };
  });

  $('kisiBuat').onclick = function () {
    var fd = new FormData();
    fd.append(CSRF_NAME, CSRF_HASH);
    fd.append('json', $('kisiJson').value);
    fd.append('judul', $('kisiJudul').value);
    fd.append('token', st.token);
    fd.append('jumlah', st.jumlah);
    $('kisiStatus').textContent = 'Memproses...';
    fetch(URL_SIMPAN, { method: 'POST', body: fd, credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (d) {
        if (d.csrf) CSRF_HASH = d.csrf;
        if (!d.ok) { $('kisiStatus').textContent = d.pesan; $('kisiStatus').style.color = '#c0392b'; return; }
        $('kisiStatus').textContent = 'Kisi-kisi berhasil dibuat.'; $('kisiStatus').style.color = '#1a8f4c';
        st.guru = d.html_guru; st.siswa = d.html_siswa; tab('guru');
        $('kisiUnduhGuru').href = d.unduh_guru; $('kisiUnduhSiswa').href = d.unduh_siswa;
        var w = $('kisiWarn');
        if (d.peringatan && d.peringatan.length) { w.textContent = d.peringatan.join(' ') + ' Minta Gemini memperbaikinya, lalu tempel ulang.'; w.style.display = 'block'; }
        else w.style.display = 'none';
        $('kisiHasil').style.display = 'block';
      })
      .catch(function () { $('kisiStatus').textContent = 'Gagal menghubungi server.'; $('kisiStatus').style.color = '#c0392b'; });
  };
})();
</script>
