<style>
    .dp { --dp-ink:#1f2a44; --dp-muted:#6b7488; --dp-line:#e6e9f0; --dp-soft:#f5f7fb;
          --dp-accent:#3b5bdb; --dp-accent-soft:#e7ecff; --dp-ok:#16a34a; --dp-ok-soft:#e6f6ec;
          --dp-warn:#d97706; --dp-warn-soft:#fff4e0; --dp-err:#dc2626; --dp-err-soft:#fdeaea; }
    .dark-mode .dp { --dp-ink:#e8ebf4; --dp-muted:#9aa3b8; --dp-line:#3a4150; --dp-soft:#2b303b;
          --dp-accent-soft:#25305e; --dp-ok-soft:#173424; --dp-warn-soft:#3b2b10; --dp-err-soft:#3d1c1c; }

    .dp .card { border:1px solid var(--dp-line); border-radius:12px; box-shadow:0 1px 2px rgba(20,30,60,.05); overflow:hidden; }
    .dp .card-header { background:transparent; border-bottom:1px solid var(--dp-line); padding:.75rem 1.25rem; }
    .dp .card-title { font-weight:600; color:var(--dp-ink); display:flex; align-items:center; gap:.6rem; margin:0; float:none; }
    .dp .card-title .ico { width:30px; height:30px; border-radius:8px; display:inline-flex; align-items:center;
          justify-content:center; background:var(--dp-accent-soft); color:var(--dp-accent); font-size:.85rem; }
    .dp .card-body { padding:1rem 1.25rem; }
    .dp .form-group label { font-weight:600; font-size:.85rem; color:var(--dp-ink); margin-bottom:.3rem; }
    .dp .form-control { border-radius:8px; height:calc(2.5rem + 2px); }
    .dp .form-control:focus { border-color:var(--dp-accent); box-shadow:0 0 0 3px var(--dp-accent-soft); }
    .dp .btn { border-radius:8px; font-weight:500; }
    .dp .help { font-size:.78rem; color:var(--dp-muted); }

    .dp-pill { display:inline-flex; align-items:center; gap:.4rem; padding:.2rem .65rem; border-radius:999px;
          font-size:.75rem; font-weight:600; background:var(--dp-soft); color:var(--dp-muted); }
    .dp-pill::before { content:""; width:7px; height:7px; border-radius:50%; background:currentColor; }
    .dp-pill.ok  { background:var(--dp-ok-soft);  color:var(--dp-ok); }
    .dp-pill.err { background:var(--dp-err-soft); color:var(--dp-err); }

    /* ===== Tabel sumber ringkas (toolbar + tabel) ===== */
    .sn-bar { display:flex; flex-wrap:wrap; align-items:center; gap:.35rem; padding:.55rem .75rem; border-bottom:1px solid var(--dp-line); }
    .sn-bar .ml-auto { margin-left:auto; }
    .sn-help { width:26px; height:26px; border-radius:50%; background:#2a9bd6; color:#fff; border:0; font-weight:700; font-size:.8rem; cursor:pointer; }
    .sn-btn { border:0; color:#fff; padding:.32rem .8rem; border-radius:4px; font-size:.82rem; cursor:pointer; line-height:1.2; }
    .sn-btn i { margin-right:.3rem; }
    .sn-btn:disabled { opacity:.45; cursor:not-allowed; }
    .sn-btn.tambah { background:#2a9bd6; }
    .sn-btn.ubah   { background:#e3e7ee; color:#2b3340; }
    .sn-btn.simpan { background:#6fb83c; }
    .sn-btn.hapus  { background:#f0385a; }
    .sn-btn.salin  { background:#9b4f96; }
    .sn-btn.tes    { background:#6c757d; }
    .sn-btn.batal  { background:transparent; color:var(--dp-muted); border:1px solid var(--dp-line); }
    .dark-mode .sn-btn.ubah { background:#3a4150; color:#e8ebf4; }

    .sn-tbl { margin:0; color:var(--dp-ink); }
    .sn-tbl th { font-weight:600; font-size:.82rem; border-top:0; padding:.4rem .7rem; }
    .sn-tbl td { font-size:.85rem; padding:.3rem .7rem; cursor:pointer; vertical-align:middle; }
    .sn-tbl th, .sn-tbl td { border-color:var(--dp-line); border-right:1px solid var(--dp-line); }
    .sn-tbl th:last-child, .sn-tbl td:last-child { border-right:0; }
    .sn-tbl tbody tr:hover td { background:var(--dp-soft); }
    .sn-tbl tbody tr.sel td { background:var(--dp-accent-soft); }
    .sn-tbl .form-control { height:28px; padding:.1rem .45rem; font-size:.85rem; border-radius:4px; }
    .sn-tbl .btn-sm { padding:.1rem .45rem; border-radius:4px; }
    .sn-tbl .mask { letter-spacing:.05em; color:var(--dp-muted); }

    .dp-tiles { display:grid; grid-template-columns:repeat(auto-fit,minmax(130px,1fr)); gap:.75rem; margin-top:1rem; }
    .dp-tile { border:1px solid var(--dp-line); border-radius:10px; padding:.8rem .9rem; background:var(--dp-soft); }
    .dp-tile .n { font-size:1.6rem; font-weight:700; line-height:1.1; color:var(--dp-ink); font-variant-numeric:tabular-nums; }
    .dp-tile .l { font-size:.78rem; color:var(--dp-muted); margin-top:.15rem; }
    .dp-tile.baru .n { color:var(--dp-ok); }
    .dp-tile.lewat .n { color:var(--dp-warn); }
    .dp-alert { margin-top:1rem; padding:.8rem 1rem; border-radius:10px; font-size:.88rem; }
    .dp-alert.err { background:var(--dp-err-soft); color:var(--dp-err); }
    .dp-alert.warn { background:var(--dp-warn-soft); color:var(--dp-warn); }
    .dp-alert.ok { background:var(--dp-ok-soft); color:var(--dp-ok); }
    .dp code { display:block; padding:.6rem .8rem; background:var(--dp-soft); border-radius:8px; font-size:.78rem;
          color:var(--dp-ink); word-break:break-word; }
    .dp .table { color:var(--dp-ink); font-size:.86rem; }
    .dp .table th { border-top:0; color:var(--dp-muted); font-size:.74rem; text-transform:uppercase; letter-spacing:.03em; }
    .dp .table td, .dp .table th { border-color:var(--dp-line); }
    .dp .sn-tbl th { color:var(--dp-ink); text-transform:none; font-size:.82rem; letter-spacing:0; }
    .dp tr.dp-bad td { background:var(--dp-err-soft); }
    .dp td.dp-ok { color:var(--dp-ok); font-weight:600; }
    .dp td.dp-no { color:var(--dp-err); }
    .dp .filter-row .form-control { min-width:180px; display:inline-block; width:auto; }
</style>

<div class="content-wrapper bg-white pt-4 dp">
    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-8">
                    <h1>Sinkron Nilai</h1>
                    <p class="help mb-0">Tarik nilai hasil Rekap Nilai dari Examly komputer lain, lalu simpan sebagai rekap di sini.</p>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">

            <!-- Sumber nilai (ringkas) -->
            <div class="card card-default mb-3">
                <div class="sn-bar">
                    <button class="sn-help" id="sn-help" type="button" title="Bantuan">?</button>
                    <button class="sn-btn tambah" id="sn-tambah" type="button"><i class="fas fa-plus"></i>Tambah</button>
                    <button class="sn-btn ubah" id="sn-ubah" type="button"><i class="fas fa-pen"></i>Ubah</button>
                    <button class="sn-btn simpan" id="sn-simpan" type="button"><i class="fas fa-save"></i>Simpan</button>
                    <button class="sn-btn hapus" id="sn-hapus" type="button"><i class="fas fa-times"></i>Hapus</button>
                    <button class="sn-btn salin" id="sn-salin" type="button"><i class="far fa-copy"></i>Salin Token</button>
                    <button class="sn-btn tes" id="sn-btn-tes" type="button"><i class="fas fa-satellite-dish"></i>Tes</button>
                    <button class="sn-btn batal" id="sn-batal-edit" type="button" style="display:none">Batal</button>
                    <span class="dp-pill ml-auto" id="sn-status">Belum diatur</span>
                </div>
                <div id="sn-help-box" class="help px-3 py-2" style="display:none;border-bottom:1px solid var(--dp-line)">
                    <b>Tambah</b>: sumber baru (token dibuat otomatis). <b>Ubah</b>: ubah baris yang dipilih. <b>Simpan</b>: simpan perubahan.
                    <b>Hapus</b>: hapus baris yang dipilih. <b>Salin Token</b>: salin token baris yang dipilih.
                    Klik sebuah baris untuk memilih sumber yang dipakai saat Tarik Nilai. Token yang sama harus ditempel di <b>api_nilai.php</b> pada komputer sumber.
                </div>
                <div class="table-responsive">
                    <table class="table table-sm sn-tbl">
                        <thead><tr><th style="width:30%">Nama Sumber</th><th style="width:38%">Alamat / IP Komputer</th><th>Token</th></tr></thead>
                        <tbody id="sn-body"></tbody>
                    </table>
                </div>
                <div id="sn-token-hint" class="px-3 pb-2" style="display:none"></div>
            </div>

            <!-- Tarik nilai -->
            <div class="card card-default mb-3">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h3 class="card-title"><span class="ico"><i class="fas fa-sync-alt"></i></span>Tarik Nilai
                        <span class="help ml-2" style="font-weight:400">dari: <b id="sn-aktif">-</b></span></h3>
                </div>
                <div class="card-body">
                    <div class="form-row align-items-end">
                        <div class="form-group col-md-4 mb-2">
                            <label for="sn-kelas">Kelas</label>
                            <input id="sn-kelas" class="form-control" list="sn-dl-kelas" placeholder="contoh: Kelas 6" autocomplete="off">
                            <datalist id="sn-dl-kelas"></datalist>
                        </div>
                        <div class="form-group col-md-5 mb-2">
                            <label for="sn-mapel">Mapel</label>
                            <input id="sn-mapel" class="form-control" list="sn-dl-mapel" placeholder="contoh: PPKn - PAS" autocomplete="off">
                            <datalist id="sn-dl-mapel"></datalist>
                        </div>
                        <div class="form-group col-md-3 mb-2">
                            <button class="btn btn-success btn-block" id="sn-tarik" style="height:calc(2.5rem + 2px)"><i class="fas fa-download mr-2"></i>Tarik nilai</button>
                        </div>
                    </div>
                    <p class="help mb-0">Tarik dulu untuk pratinjau, belum tersimpan sebelum menekan Simpan. Siswa tanpa NIS, NIS dobel, atau skor di luar 0-100 dilewati.
                       Menarik kelas dan mapel yang sama lagi memperbarui nilai lama.</p>
                    <div id="sn-hasil"></div>
                </div>
            </div>

            <div class="card card-default mb-3" id="sn-tes-box" style="display:none">
                <div class="card-header"><h3 class="card-title"><span class="ico"><i class="fas fa-vial"></i></span>Hasil tes koneksi</h3></div>
                <div class="card-body" id="sn-tes"></div>
            </div>

            <!-- Rekap tersimpan -->
            <div class="card card-default mb-4">
                <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
                    <h3 class="card-title"><span class="ico"><i class="fas fa-trophy"></i></span>Rekap Nilai Tersimpan</h3>
                </div>
                <div class="card-body">
                    <div class="filter-row mb-3">
                        <label class="mr-1 mb-0">Kelas</label>
                        <select id="rk-kelas" class="form-control mr-2"><option value="">Semua</option></select>
                        <label class="mr-1 mb-0">Mapel</label>
                        <select id="rk-mapel" class="form-control mr-2"><option value="">Semua</option></select>
                        <label class="mr-1 mb-0" for="rk-kkm">KKM</label>
                        <input type="number" id="rk-kkm" class="form-control mr-2" style="width:80px" min="0" max="100" step="0.5" value="70" title="Skor di bawah KKM = Remidi">
                        <button class="btn btn-primary" id="rk-tampil">Tampilkan</button>
                        <button class="btn btn-success" id="rk-unduh"><i class="fas fa-file-excel mr-1"></i>Unduh Excel</button>
                        <button class="btn btn-danger" id="rk-hapus" title="Hapus semua data yang tampil sesuai filter Kelas/Mapel"><i class="fas fa-trash mr-1"></i>Hapus Data</button>
                    </div>
                    <div class="dp-tiles" id="rk-stat"></div>
                    <div class="table-responsive mt-3">
                        <table class="table table-sm table-hover mb-0">
                            <thead><tr><th>No</th><th>NIS</th><th>Nama</th><th>Kelas</th><th>Mapel</th><th>Benar</th><th>Salah</th><th>Skor</th><th>Keterangan</th><th>Diambil</th><th>Aksi</th></tr></thead>
                            <tbody id="rk-body"><tr><td colspan="11">Memuat...</td></tr></tbody>
                        </table>
                    </div>

                    <h6 class="mt-4 mb-2" style="color:var(--dp-ink);font-weight:600">Riwayat sinkronisasi (10 terakhir)</h6>
                    <div class="table-responsive">
                        <table class="table table-sm mb-0">
                            <thead><tr><th>Waktu</th><th>Kelas</th><th>Mapel</th><th>Masuk</th><th>Dilewati</th><th>Admin</th></tr></thead>
                            <tbody id="rk-log"><tr><td colspan="6">Memuat...</td></tr></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<script>
$(function () {
    ajaxcsrf();
    var base = base_url + 'sinkronnilai/';

    function esc(s) { return $('<div>').text(s == null ? '' : s).html(); }
    function escAttr(s) { return esc(s).replace(/"/g, '&quot;').replace(/'/g, '&#39;'); }
    function angka(v) { var n = parseFloat(v); return isNaN(n) ? '' : String(n); }
    function post(url, data, done, btn) {
        var $b = $(btn).prop('disabled', true);
        $.ajax({ url: base + url, type: 'POST', data: data, dataType: 'json' })
            .done(done)
            .fail(function (x) { alert('Permintaan gagal (HTTP ' + x.status + '). Periksa log server.'); })
            .always(function () { $b.prop('disabled', false); render(); });
    }
    function setStatus(cls, teks) { $('#sn-status').removeClass('ok err').addClass(cls).text(teks); }
    function tile(kelas, n, label) {
        return '<div class="dp-tile ' + kelas + '"><div class="n">' + esc(n) + '</div><div class="l">' + label + '</div></div>';
    }
    function isiDatalist(id, arr) {
        var $d = $(id).empty();
        $.each(arr || [], function (i, o) { $d.append($('<option>').attr('value', o)); });
    }
    function salinTeks(t) {
        var $t = $('<textarea>').val(t).css({ position: 'fixed', top: 0, left: 0, opacity: 0 }).appendTo('body');
        $t[0].select();
        var ok = false;
        try { ok = document.execCommand('copy'); } catch (e) { ok = false; }
        $t.remove();
        return ok;
    }

    // Token acak tanpa karakter yang mirip (0 O 1 l I). Ubah panjangToken bila perlu.
    var panjangToken = 8;
    function buatToken() {
        var abc = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789', out = '';
        var buf = new Uint32Array(panjangToken);
        (window.crypto || window.msCrypto).getRandomValues(buf);
        for (var i = 0; i < panjangToken; i++) { out += abc.charAt(buf[i] % abc.length); }
        return out;
    }

    // ===== Tabel sumber =====
    function normal(arr) {
        return $.map(arr || [], function (x) {
            return { id: parseInt(x.id, 10), nama: x.nama, url: x.url, token: x.token };
        });
    }
    var sumber   = normal(<?= json_encode($sumber, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>);
    var terpilih = sumber.length ? sumber[0].id : 0;
    var edit     = null;     // null | 'baru' | id sumber yang sedang diubah
    var draft    = null;

    function cari(id) {
        for (var i = 0; i < sumber.length; i++) { if (sumber[i].id === id) return sumber[i]; }
        return null;
    }
    function barisEdit(x, baru) {
        return '<tr class="sel"' + (baru ? '' : ' data-id="' + x.id + '"') + '>' +
            '<td><input id="ed-nama" class="form-control" value="' + escAttr(x.nama) + '" placeholder="mis. Komputer Ujian"></td>' +
            '<td><input id="ed-url" class="form-control" value="' + escAttr(x.url) + '" placeholder="http://192.168.3.226"></td>' +
            '<td><div class="input-group input-group-sm"><input id="ed-token" class="form-control" value="' + escAttr(x.token) + '">' +
            '<div class="input-group-append"><button class="btn btn-outline-primary btn-sm" type="button" id="ed-buat" title="Buat token acak"><i class="fas fa-magic"></i></button></div></div></td></tr>';
    }
    function render() {
        var h = '';
        if (edit === 'baru') { h += barisEdit(draft, true); }
        $.each(sumber, function (i, x) {
            if (edit === x.id) { h += barisEdit(x, false); return; }
            var sel = (x.id === terpilih && edit !== 'baru');
            h += '<tr data-id="' + x.id + '" class="' + (sel ? 'sel' : '') + '"><td>' + esc(x.nama) + '</td><td>' + esc(x.url) + '</td><td>' +
                 (sel ? esc(x.token) : '<span class="mask">***************</span>') + '</td></tr>';
        });
        if (!h) { h = '<tr><td colspan="3" class="help">Belum ada sumber. Klik <b>Tambah</b>.</td></tr>'; }
        $('#sn-body').html(h);

        var a = cari(terpilih);
        $('#sn-aktif').text(a ? a.nama : '-');
        var sedangEdit = edit !== null, adaPilih = !!a;
        $('#sn-tambah').prop('disabled', sedangEdit);
        $('#sn-ubah, #sn-hapus, #sn-salin, #sn-btn-tes').prop('disabled', sedangEdit || !adaPilih);
        $('#sn-simpan').prop('disabled', !sedangEdit);
        $('#sn-batal-edit').toggle(sedangEdit);
        $('#sn-tarik').prop('disabled', sedangEdit || !adaPilih);
    }
    function muatDaftar(sesudah) {
        $.getJSON(base + 'daftar').done(function (r) {
            sumber = normal(r.sumber);
            if (!cari(terpilih)) { terpilih = sumber.length ? sumber[0].id : 0; }
            render();
            if (sesudah) sesudah();
        });
    }

    $('#sn-help').on('click', function () { $('#sn-help-box').toggle(); });

    // Pilih baris = pilih sumber yang dipakai
    $('#sn-body').on('click', 'tr[data-id]', function () {
        if (edit !== null) return;
        var id = parseInt($(this).data('id'), 10);
        if (id === terpilih) return;
        terpilih = id;
        $('#sn-token-hint').hide();
        render();
        cekKoneksi(false);
    });

    $('#sn-tambah').on('click', function () {
        edit = 'baru';
        draft = { nama: '', url: 'http://', token: buatToken() };
        render();
        $('#ed-nama').focus();
    });
    $('#sn-ubah').on('click', function () {
        if (!terpilih) return;
        edit = terpilih;
        render();
        $('#ed-nama').focus();
    });
    $('#sn-batal-edit').on('click', function () { edit = null; draft = null; render(); });
    $(document).on('keydown', function (e) { if (e.key === 'Escape' && edit !== null) { edit = null; draft = null; render(); } });
    $('#sn-body').on('click', '#ed-buat', function () { $('#ed-token').val(buatToken()); });

    $('#sn-simpan').on('click', function () {
        if (edit === null) return;
        var data = { id: edit === 'baru' ? 0 : edit, nama: $('#ed-nama').val(), url: $('#ed-url').val(), token: $('#ed-token').val() };
        post('simpan', data, function (r) {
            if (!r.ok) { showDangerToast(r.pesan); return; }
            showSuccessToast(r.pesan);
            edit = null; draft = null; terpilih = r.id;
            muatDaftar(function () {
                $('#sn-token-hint').show().html(
                    '<div class="dp-alert warn mt-2 mb-0">Pastikan baris ini ada di <b>api_nilai.php</b> pada komputer sumber:' +
                    '<code class="mt-2">const SYNC_TOKEN = \'' + esc(data.token) + '\';</code></div>');
                cekKoneksi(false);
            });
        }, this);
    });

    $('#sn-hapus').on('click', function () {
        var a = cari(terpilih);
        if (!a || !confirm('Hapus sumber "' + a.nama + '"?')) return;
        post('hapus', { id: a.id }, function () {
            showSuccessToast('Sumber dihapus.');
            terpilih = 0; $('#sn-token-hint').hide();
            muatDaftar(function () { if (terpilih) { cekKoneksi(false); } else { setStatus('', 'Belum diatur'); } });
        }, this);
    });

    $('#sn-salin').on('click', function () {
        var a = cari(terpilih);
        if (!a) return;
        salinTeks(a.token) ? showSuccessToast('Token disalin.') : showDangerToast('Gagal menyalin token.');
    });

    // ===== Tes koneksi (sekaligus mengisi daftar kelas & mapel) =====
    function cekKoneksi(tampilkan) {
        if (!terpilih) { return; }
        setStatus('', 'Memeriksa...');
        $.ajax({ url: base + 'tes', type: 'POST', data: { id: terpilih }, dataType: 'json' })
            .done(function (r) {
                if (tampilkan) { $('#sn-tes-box').show(); }
                if (!r.ok) {
                    setStatus('err', 'Gagal terhubung');
                    isiDatalist('#sn-dl-kelas', []); isiDatalist('#sn-dl-mapel', []);
                    if (tampilkan) { $('#sn-tes').html('<div class="dp-alert err mt-0">' + esc(r.pesan) + '</div>'); }
                    return;
                }
                setStatus('ok', 'Terhubung');
                isiDatalist('#sn-dl-kelas', r.kelas);
                isiDatalist('#sn-dl-mapel', r.mapel);
                if (tampilkan) {
                    $('#sn-tes').html('<div class="dp-alert ok mt-0">Terhubung. Kelas: <b>' + r.kelas.length +
                        '</b>, mapel: <b>' + r.mapel.length + '</b></div>' +
                        '<p class="mt-3 mb-1"><b>Kelas di sumber</b></p><code>' + esc(r.kelas.join(', ') || '-') + '</code>' +
                        '<p class="mt-3 mb-1"><b>Mapel di sumber</b></p><code>' + esc(r.mapel.join(', ') || '-') + '</code>');
                }
            })
            .fail(function (x) {
                setStatus('err', 'Gagal terhubung');
                if (tampilkan) { alert('Permintaan gagal (HTTP ' + x.status + '). Periksa log server.'); }
            });
    }
    $('#sn-btn-tes').on('click', function () { cekKoneksi(true); });

    // ===== Tarik & pratinjau =====
    function tampilPratinjau(r) {
        var h = '<div class="dp-alert warn" style="margin-top:1.25rem">Pratinjau: <b>' + esc(r.kelas) + '</b> / <b>' + esc(r.mapel) +
                '</b>. Belum tersimpan.</div>' +
            '<div class="dp-tiles">' + tile('', r.total, 'Total data') + tile('baru', r.siap, 'Siap disimpan') + tile('lewat', r.lewat, 'Akan dilewati') + '</div>' +
            '<div class="table-responsive mt-3" style="max-height:380px;overflow:auto"><table class="table table-sm mb-0"><thead><tr>' +
            '<th>No</th><th>NIS</th><th>Nama</th><th>Benar</th><th>Salah</th><th>Skor</th><th>Status</th></tr></thead><tbody>';
        $.each(r.rows, function (i, d) {
            h += '<tr class="' + (d.alasan ? 'dp-bad' : '') + '"><td>' + (i + 1) + '</td><td>' + esc(d.nis) + '</td><td>' + esc(d.nama) +
                 '</td><td>' + esc(d.benar) + '</td><td>' + esc(d.salah) + '</td><td><b>' + esc(angka(d.skor)) + '</b></td>' +
                 '<td class="' + (d.alasan ? 'dp-no' : 'dp-ok') + '">' + (d.alasan ? esc(d.alasan) : 'OK') + '</td></tr>';
        });
        h += '</tbody></table></div><div class="mt-3">' +
             '<button class="btn btn-success" id="sn-simpan-nilai"' + (r.siap ? '' : ' disabled') + '><i class="fas fa-save mr-1"></i>Simpan ' + r.siap + ' nilai ke Rekap</button> ' +
             '<button class="btn btn-outline-danger" id="sn-batal">Batal</button></div>';
        $('#sn-hasil').html(h);
    }

    $('#sn-tarik').on('click', function () {
        if (!terpilih) { showDangerToast('Pilih atau tambahkan sumber dulu.'); return; }
        $('#sn-hasil').empty();
        post('tarik', { id: terpilih, kelas: $('#sn-kelas').val(), mapel: $('#sn-mapel').val() }, function (r) {
            if (!r.ok) { $('#sn-hasil').html('<div class="dp-alert err">' + esc(r.pesan) + '</div>'); return; }
            $('#sn-kelas').val(r.kelas); $('#sn-mapel').val(r.mapel);
            tampilPratinjau(r);
        }, this);
    });

    $(document).on('click', '#sn-simpan-nilai', function () {
        if (!confirm('Simpan nilai yang siap ke Rekap Nilai?')) return;
        post('simpan_nilai', {}, function (r) {
            if (!r.ok) { $('#sn-hasil').prepend('<div class="dp-alert err">' + esc(r.pesan) + '</div>'); return; }
            $('#sn-hasil').html('<div class="dp-alert ok">' + esc(r.pesan) + '</div>');
            showSuccessToast(r.pesan);
            muatRekap();
        }, this);
    });
    $(document).on('click', '#sn-batal', function () {
        post('batal', {}, function () { $('#sn-hasil').empty(); }, this);
    });

    // ===== Rekap tersimpan =====
    function isiSelect($s, arr, val) {
        $s.empty().append('<option value="">Semua</option>');
        $.each(arr || [], function (i, o) { $s.append($('<option>').text(o).val(o)); });
        $s.val(val);
    }
    function muatRekap() {
        var kelas = $('#rk-kelas').val() || '', mapel = $('#rk-mapel').val() || '';
        $.getJSON(base + 'rekap', { kelas: kelas, mapel: mapel }).done(function (r) {
            if (r.kkm != null && !$('#rk-kkm').is(':focus')) { $('#rk-kkm').val(r.kkm); }
            isiSelect($('#rk-kelas'), r.kelas, kelas);
            isiSelect($('#rk-mapel'), r.mapel, mapel);

            var kkm = (r.kkm != null) ? parseFloat(r.kkm) : (parseFloat($('#rk-kkm').val()) || 0);
            var skor = $.map(r.rows, function (x) { return parseFloat(x.skor); });
            var jmlRemidi = $.grep(skor, function (v) { return v < kkm; }).length;
            var rata = skor.length ? skor.reduce(function (a, b) { return a + b; }, 0) / skor.length : null;
            $('#rk-stat').html(
                tile('', r.rows.length, 'Jumlah siswa') +
                tile('', rata === null ? '-' : rata.toFixed(1).replace('.', ','), 'Rata-rata') +
                tile('', skor.length ? Math.max.apply(null, skor) : '-', 'Tertinggi') +
                tile('', skor.length ? Math.min.apply(null, skor) : '-', 'Terendah') +
                tile('', jmlRemidi, 'Remidi (KKM ' + angka(kkm) + ')'));

            var b = '';
            $.each(r.rows, function (i, x) {
                b += '<tr><td>' + (i + 1) + '</td><td>' + esc(x.nis) + '</td><td>' + esc(x.nama) + '</td><td>' + esc(x.kelas) +
                     '</td><td>' + esc(x.mapel) + '</td><td>' + esc(x.benar) + '</td><td>' + esc(x.salah) +
                     '</td><td><b>' + esc(angka(x.skor)) + '</b></td><td>' + (parseFloat(x.skor) < kkm
                         ? '<b style="color:#dc3545">Remidi</b>' : '<span style="color:#28a745">Terlampaui</span>') +
                     '</td><td>' + esc(x.diambil_pada) + '</td><td><button class="btn btn-sm btn-outline-danger rk-hapus-baris" data-id="' +
                     escAttr(x.id) + '" data-nama="' + escAttr(x.nama) + '" title="Hapus baris ini"><i class="fas fa-trash"></i></button></td></tr>';
            });
            $('#rk-body').html(b || '<tr><td colspan="11">Belum ada data. Tarik nilai dulu di atas.</td></tr>');

            var l = '';
            $.each(r.log, function (i, x) {
                l += '<tr><td>' + esc(x.waktu) + '</td><td>' + esc(x.kelas) + '</td><td>' + esc(x.mapel) + '</td><td class="dp-ok">' +
                     esc(x.masuk) + '</td><td class="dp-no">' + esc(x.ditolak) + '</td><td>' + esc(x.admin) + '</td></tr>';
            });
            $('#rk-log').html(l || '<tr><td colspan="6">Belum ada riwayat.</td></tr>');
        });
    }
    $('#rk-tampil').on('click', muatRekap);
    // ===== KKM: tersimpan otomatis saat diubah, dipakai untuk keterangan Remidi/Terlampaui di Excel =====
    function simpanKkm(sesudah) {
        $.ajax({ url: base + 'simpan_kkm', type: 'POST', data: { kkm: $('#rk-kkm').val() }, dataType: 'json' })
            .done(function (r) {
                if (!r.ok) { alert(r.pesan); return; }
                $('#rk-kkm').val(r.kkm);
                if (sesudah) { sesudah(); }
            })
            .fail(function (x) { alert('KKM gagal disimpan (HTTP ' + x.status + ').'); });
    }
    $('#rk-kkm').on('change', function () { simpanKkm(muatRekap); });
    // ===== Hapus data rekap =====
    function hapusNilai(data, pesanKonfirmasi) {
        if (!confirm(pesanKonfirmasi)) return;
        $.ajax({ url: base + 'hapus_nilai', type: 'POST', data: data, dataType: 'json' })
            .done(function (r) {
                if (!r.ok) { alert(r.pesan || 'Gagal menghapus.'); return; }
                if (typeof showSuccessToast === 'function') { showSuccessToast(r.dihapus + ' data nilai dihapus.'); }
                muatRekap();
            })
            .fail(function (x) { alert('Gagal menghapus (HTTP ' + x.status + ').'); });
    }
    $(document).on('click', '.rk-hapus-baris', function () {
        var $b = $(this);
        hapusNilai({ id: $b.data('id') }, 'Hapus nilai "' + $b.data('nama') + '"?');
    });
    $('#rk-hapus').on('click', function () {
        var kelas = $('#rk-kelas').val() || '', mapel = $('#rk-mapel').val() || '';
        var target = (kelas || mapel)
            ? 'semua nilai' + (kelas ? ' kelas "' + kelas + '"' : '') + (mapel ? ' mapel "' + mapel + '"' : '')
            : 'SEMUA nilai di Rekap Nilai Tersimpan (semua kelas dan mapel)';
        hapusNilai({ kelas: kelas, mapel: mapel }, 'Hapus ' + target + '?\n\nTindakan ini tidak bisa dibatalkan.');
    });
    $('#rk-unduh').on('click', function () {
        simpanKkm(function () {
            window.location = base + 'unduh?' + $.param({ kelas: $('#rk-kelas').val() || '', mapel: $('#rk-mapel').val() || '' });
        });
    });

    render();
    muatRekap();
    // Tes koneksi dijalankan belakangan agar halaman & rekap tampil lebih dulu
    if (terpilih) { setTimeout(function () { cekKoneksi(false); }, 800); }
});
</script>