<style>
    .dp { --dp-ink:#1f2a44; --dp-muted:#6b7488; --dp-line:#e6e9f0; --dp-soft:#f5f7fb;
          --dp-accent:#3b5bdb; --dp-accent-soft:#e7ecff; --dp-ok:#16a34a; --dp-ok-soft:#e6f6ec;
          --dp-warn:#d97706; --dp-warn-soft:#fff4e0; --dp-err:#dc2626; --dp-err-soft:#fdeaea; }
    .dark-mode .dp { --dp-ink:#e8ebf4; --dp-muted:#9aa3b8; --dp-line:#3a4150; --dp-soft:#2b303b;
          --dp-accent-soft:#25305e; --dp-ok-soft:#173424; --dp-warn-soft:#3b2b10; --dp-err-soft:#3d1c1c; }

    .dp .card { border:1px solid var(--dp-line); border-radius:12px; box-shadow:0 1px 2px rgba(20,30,60,.05); overflow:hidden; }
    .dp .card-header { background:transparent; border-bottom:1px solid var(--dp-line); padding:1rem 1.25rem; }
    .dp .card-title { font-weight:600; color:var(--dp-ink); display:flex; align-items:center; gap:.6rem; margin:0; float:none; }
    .dp .card-title .ico { width:32px; height:32px; border-radius:8px; display:inline-flex; align-items:center;
          justify-content:center; background:var(--dp-accent-soft); color:var(--dp-accent); font-size:.9rem; }
    .dp .card-body { padding:1.25rem; }
    .dp .card-footer { background:var(--dp-soft); border-top:1px solid var(--dp-line); padding:.9rem 1.25rem; }
    .dp .form-group label { font-weight:600; font-size:.85rem; color:var(--dp-ink); margin-bottom:.35rem; }
    .dp .form-control { border-radius:8px; height:calc(2.5rem + 2px); }
    .dp .form-control:focus { border-color:var(--dp-accent); box-shadow:0 0 0 3px var(--dp-accent-soft); }
    .dp .btn { border-radius:8px; font-weight:500; }
    .dp .help { font-size:.78rem; color:var(--dp-muted); }

    /* Status koneksi */
    .dp-pill { display:inline-flex; align-items:center; gap:.4rem; padding:.2rem .65rem; border-radius:999px;
          font-size:.75rem; font-weight:600; background:var(--dp-soft); color:var(--dp-muted); }
    .dp-pill::before { content:""; width:7px; height:7px; border-radius:50%; background:currentColor; }
    .dp-pill.ok  { background:var(--dp-ok-soft);  color:var(--dp-ok); }
    .dp-pill.err { background:var(--dp-err-soft); color:var(--dp-err); }

    /* Aturan sinkron */
    .dp-rules { list-style:none; padding:0; margin:0 0 1.25rem; }
    .dp-rules li { display:flex; gap:.7rem; padding:.55rem 0; font-size:.88rem; color:var(--dp-ink);
          border-bottom:1px dashed var(--dp-line); }
    .dp-rules li:last-child { border-bottom:0; }
    .dp-rules i { color:var(--dp-accent); margin-top:.2rem; width:16px; text-align:center; }
    .dp-active { background:var(--dp-accent-soft); color:var(--dp-accent); border-radius:8px; padding:.5rem .8rem;
          font-size:.85rem; display:flex; gap:.6rem; align-items:center; margin-bottom:1rem; }

    /* Progres */
    #dp-progres { display:none; margin-top:1.25rem; padding:1rem 1.1rem; background:var(--dp-soft);
          border:1px solid var(--dp-line); border-radius:10px; }
    .dp-prog-head { display:flex; justify-content:space-between; align-items:baseline; margin-bottom:.5rem; }
    .dp-prog-head .judul { font-weight:600; color:var(--dp-ink); font-size:.92rem; }
    .dp-prog-head .persen { font-variant-numeric:tabular-nums; font-weight:700; color:var(--dp-accent); font-size:1.1rem; }
    .dp-bar { height:12px; background:var(--dp-line); border-radius:999px; overflow:hidden; }
    .dp-bar > div { height:100%; width:0; border-radius:999px; background:var(--dp-accent);
          transition:width .5s ease, background-color .3s; }
    .dp-bar.jalan > div { background-image:linear-gradient(45deg,rgba(255,255,255,.25) 25%,transparent 25%,transparent 50%,
          rgba(255,255,255,.25) 50%,rgba(255,255,255,.25) 75%,transparent 75%);
          background-size:1.2rem 1.2rem; animation:dp-stripe 1s linear infinite; }
    .dp-bar.indet > div { width:35% !important; animation:dp-indet 1.4s ease-in-out infinite; }
    .dp-bar.sukses > div { background:var(--dp-ok); }
    .dp-bar.gagal  > div { background:var(--dp-err); }
    @keyframes dp-stripe { to { background-position:1.2rem 0; } }
    @keyframes dp-indet { 0% { margin-left:-35%; } 100% { margin-left:100%; } }
    .dp-prog-foot { display:flex; justify-content:space-between; font-size:.78rem; color:var(--dp-muted); margin-top:.45rem; }

    .dp-steps { list-style:none; margin:1rem 0 0; padding:0; }
    .dp-steps li { display:flex; align-items:center; gap:.65rem; padding:.3rem 0; font-size:.86rem; color:var(--dp-muted); }
    .dp-steps .dot { width:22px; height:22px; border-radius:50%; flex:none; display:inline-flex; align-items:center;
          justify-content:center; font-size:.65rem; border:2px solid var(--dp-line); background:#fff0; }
    .dp-steps li.aktif { color:var(--dp-ink); font-weight:600; }
    .dp-steps li.aktif .dot { border-color:var(--dp-accent); color:var(--dp-accent); }
    .dp-steps li.selesai { color:var(--dp-ink); }
    .dp-steps li.selesai .dot { background:var(--dp-ok); border-color:var(--dp-ok); color:#fff; }
    .dp-steps li.gagal { color:var(--dp-err); font-weight:600; }
    .dp-steps li.gagal .dot { background:var(--dp-err); border-color:var(--dp-err); color:#fff; }

    /* Hasil */
    .dp-tiles { display:grid; grid-template-columns:repeat(auto-fit,minmax(130px,1fr)); gap:.75rem; margin-top:1rem; }
    .dp-tile { border:1px solid var(--dp-line); border-radius:10px; padding:.8rem .9rem; background:var(--dp-soft); }
    .dp-tile .n { font-size:1.6rem; font-weight:700; line-height:1.1; color:var(--dp-ink); font-variant-numeric:tabular-nums; }
    .dp-tile .l { font-size:.78rem; color:var(--dp-muted); margin-top:.15rem; }
    .dp-tile.baru .n { color:var(--dp-ok); }
    .dp-tile.lewat .n { color:var(--dp-warn); }
    .dp-note { margin-top:1rem; padding:.8rem 1rem; background:var(--dp-warn-soft); border-radius:10px; font-size:.85rem; color:var(--dp-ink); }
    .dp-note ul { margin:.35rem 0 0; padding-left:1.1rem; }
    .dp-alert { margin-top:1rem; padding:.8rem 1rem; border-radius:10px; font-size:.88rem; }
    .dp-alert.err { background:var(--dp-err-soft); color:var(--dp-err); }
    .dp-alert.warn { background:var(--dp-warn-soft); color:var(--dp-warn); }
    .dp-alert.ok { background:var(--dp-ok-soft); color:var(--dp-ok); }
    .dp code { display:block; padding:.6rem .8rem; background:var(--dp-soft); border-radius:8px; font-size:.78rem;
          color:var(--dp-ink); word-break:break-word; }

    @media (prefers-reduced-motion:reduce) {
        .dp-bar.jalan > div, .dp-bar.indet > div { animation:none; }
        .dp-bar > div { transition:none; }
    }
</style>

<div class="content-wrapper bg-white pt-4 dp">
    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-8">
                    <h1><?= $judul ?></h1>
                    <p class="help mb-0">Tarik data rombel dan peserta didik dari Dapodik ke Examly.</p>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <div class="row">
                <!-- Koneksi -->
                <div class="col-lg-5">
                    <div class="card card-default mb-4">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h3 class="card-title"><span class="ico"><i class="fas fa-plug"></i></span>Koneksi ke Dapodik</h3>
                            <span class="dp-pill" id="dp-status"><?= $cfg ? 'Belum dites' : 'Belum diatur' ?></span>
                        </div>
                        <div class="card-body">
                            <div class="form-group">
                                <label for="dp-url">URL server Dapodik</label>
                                <input type="text" id="dp-url" class="form-control" placeholder="http://192.168.1.10:5774"
                                       value="<?= $cfg ? html_escape($cfg->url) : '' ?>">
                            </div>
                            <div class="form-group">
                                <label for="dp-npsn">NPSN</label>
                                <input type="text" id="dp-npsn" class="form-control" maxlength="8"
                                       value="<?= $cfg ? html_escape($cfg->npsn) : '' ?>">
                            </div>
                            <div class="form-group mb-2">
                                <label for="dp-token">Token web service</label>
                                <div class="input-group">
                                    <input type="password" id="dp-token" class="form-control" autocomplete="new-password"
                                           placeholder="Tempel token dari Dapodik"
                                           value="<?= $cfg ? html_escape($cfg->token) : '' ?>">
                                    <div class="input-group-append">
                                        <button class="btn btn-outline-secondary" type="button" id="btn-toggle-token"
                                                title="Tampilkan/sembunyikan token" aria-label="Tampilkan atau sembunyikan token">
                                            <i class="fas fa-eye" id="icon-toggle-token"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                            <?php if ($cfg && $cfg->terakhir_sinkron): ?>
                                <p class="help mb-0"><i class="far fa-clock mr-1"></i>Sinkron terakhir: <?= html_escape($cfg->terakhir_sinkron) ?></p>
                            <?php endif; ?>
                        </div>
                        <div class="card-footer">
                            <button class="btn btn-primary" id="btn-simpan"><i class="fas fa-save mr-1"></i>Simpan</button>
                            <button class="btn btn-outline-secondary" id="btn-tes"><i class="fas fa-satellite-dish mr-1"></i>Tes koneksi</button>
                        </div>
                    </div>
                </div>

                <!-- Sinkronisasi -->
                <div class="col-lg-7">
                    <div class="card card-default mb-4">
                        <div class="card-header">
                            <h3 class="card-title"><span class="ico"><i class="fas fa-sync-alt"></i></span>Sinkronisasi</h3>
                        </div>
                        <div class="card-body">
                            <div class="dp-active">
                                <i class="fas fa-calendar-check"></i>
                                <span>Data ditarik ke <b>tahun pelajaran dan semester yang sedang aktif</b> di Examly.</span>
                            </div>

                            <ul class="dp-rules">
                                <li><i class="fas fa-id-card"></i><span>Siswa yang sudah ada dicocokkan lewat NISN. Biodata diperbarui, <b>username dan password tidak diubah</b>.</span></li>
                                <li><i class="fas fa-user-plus"></i><span>Siswa baru mendapat username dan password awal berupa NISN.</span></li>
                                <li><i class="fas fa-user-slash"></i><span>Siswa tanpa NISN dilewati.</span></li>
                            </ul>

                            <button class="btn btn-success btn-lg" id="btn-sinkron"><i class="fas fa-play mr-2"></i>Mulai sinkron</button>

                            <!-- Progres -->
                            <div id="dp-progres" aria-live="polite">
                                <div class="dp-prog-head">
                                    <span class="judul" id="dp-prog-judul">Menyiapkan...</span>
                                    <span class="persen" id="dp-prog-persen">0%</span>
                                </div>
                                <div class="dp-bar jalan" id="dp-bar" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0"><div></div></div>
                                <div class="dp-prog-foot">
                                    <span id="dp-prog-pesan">&nbsp;</span>
                                    <span>Waktu: <span id="dp-prog-waktu">0:00</span></span>
                                </div>
                                <ul class="dp-steps" id="dp-steps">
                                    <li data-t="koneksi"><span class="dot"></span>Menghubungi server Dapodik</li>
                                    <li data-t="rombel"><span class="dot"></span>Mengambil data rombel</li>
                                    <li data-t="siswa"><span class="dot"></span>Mengambil data peserta didik</li>
                                    <li data-t="kelas"><span class="dot"></span>Menyimpan kelas</li>
                                    <li data-t="simpan_siswa"><span class="dot"></span>Menyimpan siswa dan anggota kelas</li>
                                    <li data-t="selesai"><span class="dot"></span>Selesai</li>
                                </ul>
                            </div>

                            <div id="dp-hasil"></div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card card-default mb-4" id="dp-tes-box" style="display:none">
                <div class="card-header"><h3 class="card-title"><span class="ico"><i class="fas fa-vial"></i></span>Hasil tes koneksi</h3></div>
                <div class="card-body" id="dp-tes"></div>
            </div>
        </div>
    </section>
</div>

<script>
$(function () {
    ajaxcsrf();
    var base = base_url + 'dapodik/';

    function esc(s) { return $('<div>').text(s == null ? '' : s).html(); }
    function post(url, data, done, btn) {
        var $b = $(btn).prop('disabled', true);
        $.ajax({ url: base + url, type: 'POST', data: data, dataType: 'json' })
            .done(done)
            .fail(function (x) { alert('Permintaan gagal (HTTP ' + x.status + '). Periksa log server.'); })
            .always(function () { $b.prop('disabled', false); });
    }
    function setStatus(cls, teks) { $('#dp-status').removeClass('ok err').addClass(cls).text(teks); }

    // Tampilkan/sembunyikan token
    $('#btn-toggle-token').on('click', function () {
        var $input = $('#dp-token');
        var tampil = $input.attr('type') === 'password';
        $input.attr('type', tampil ? 'text' : 'password');
        $('#icon-toggle-token').toggleClass('fa-eye', !tampil).toggleClass('fa-eye-slash', tampil);
    });

    $('#btn-simpan').on('click', function () {
        post('simpan', { url: $('#dp-url').val(), npsn: $('#dp-npsn').val(), token: $('#dp-token').val() },
            function (r) { r.ok ? showSuccessToast(r.pesan) : showDangerToast(r.pesan); }, this);
    });

    $('#btn-tes').on('click', function () {
        post('tes', {}, function (r) {
            $('#dp-tes-box').show();
            if (!r.ok) {
                setStatus('err', 'Gagal terhubung');
                $('#dp-tes').html('<div class="dp-alert err mt-0">' + esc(r.pesan) + '</div>');
                return;
            }
            setStatus('ok', 'Terhubung');
            $('#dp-tes').html(
                '<div class="dp-alert ok mt-0">Terhubung. Rombel: <b>' + esc(r.jumlah_rombel) +
                '</b>, peserta didik: <b>' + esc(r.jumlah_siswa) + '</b></div>' +
                '<p class="mt-3 mb-1"><b>Field rombel</b></p><code>' + esc(r.field_rombel.join(', ')) + '</code>' +
                '<p class="mt-3 mb-1"><b>Field peserta didik</b></p><code>' + esc(r.field_siswa.join(', ')) + '</code>');
        }, this);
    });

    // ===== Progres =====
    var urutan = ['koneksi', 'rombel', 'siswa', 'kelas', 'simpan_siswa', 'selesai'];
    var timer = null, poller = null, mulai = 0, adaProgres = false, sedangPoll = false;

    function fmtWaktu(detik) {
        var m = Math.floor(detik / 60), s = detik % 60;
        return m + ':' + (s < 10 ? '0' : '') + s;
    }
    function setProgres(persen, judul, pesan) {
        var p = Math.max(0, Math.min(100, Math.round(persen)));
        $('#dp-bar').removeClass('indet').attr('aria-valuenow', p).children().css('width', p + '%');
        $('#dp-prog-persen').text(p + '%');
        if (judul) $('#dp-prog-judul').text(judul);
        if (pesan != null) $('#dp-prog-pesan').text(pesan);
    }
    function setTahap(kunci, gagal) {
        var idx = urutan.indexOf(kunci);
        if (idx < 0) return;
        $('#dp-steps li').each(function (i) {
            var $li = $(this).removeClass('aktif selesai gagal');
            var $dot = $li.find('.dot').empty();
            if (i < idx || (i === idx && kunci === 'selesai' && !gagal)) {
                $li.addClass('selesai'); $dot.html('<i class="fas fa-check"></i>');
            } else if (i === idx) {
                if (gagal) { $li.addClass('gagal'); $dot.html('<i class="fas fa-times"></i>'); }
                else { $li.addClass('aktif'); $dot.html('<i class="fas fa-circle-notch fa-spin"></i>'); }
            }
        });
    }
    function mulaiProgres() {
        adaProgres = false; mulai = Date.now();
        $('#dp-steps li').removeClass('aktif selesai gagal').find('.dot').empty();
        $('#dp-bar').removeClass('sukses gagal').addClass('jalan indet').attr('aria-valuenow', 0);
        $('#dp-prog-waktu').text('0:00');
        setProgres(0, 'Menghubungi Dapodik...', 'Mohon jangan tutup halaman ini.');
        $('#dp-bar').addClass('indet'); // tetap indeterminate sampai server melaporkan angka nyata
        $('#dp-progres').show();
        setTahap('koneksi');

        timer = setInterval(function () { $('#dp-prog-waktu').text(fmtWaktu(Math.floor((Date.now() - mulai) / 1000))); }, 1000);
        poller = setInterval(function () {
            if (sedangPoll) return;
            sedangPoll = true;
            $.getJSON(base + 'progres').done(function (r) {
                if (!r || r.persen == null) return;
                adaProgres = true;
                setProgres(r.persen, r.judul || null, r.pesan || '');
                if (r.tahap) setTahap(r.tahap);
            }).always(function () { sedangPoll = false; });
        }, 1000);
    }
    function akhiriProgres(sukses, pesanGagal) {
        clearInterval(timer); clearInterval(poller);
        $('#dp-bar').removeClass('jalan indet').addClass(sukses ? 'sukses' : 'gagal');
        if (sukses) {
            setProgres(100, 'Sinkronisasi selesai', 'Selesai dalam ' + fmtWaktu(Math.floor((Date.now() - mulai) / 1000)));
            setTahap('selesai');
        } else {
            $('#dp-bar').children().css('width', '100%');
            $('#dp-prog-judul').text('Sinkronisasi gagal');
            $('#dp-prog-pesan').text(pesanGagal || '');
            var aktif = $('#dp-steps li.aktif').data('t') || 'koneksi';
            setTahap(aktif, true);
        }
    }

    function tile(kelas, n, label) {
        return '<div class="dp-tile ' + kelas + '"><div class="n">' + esc(n) + '</div><div class="l">' + label + '</div></div>';
    }

    function jalankanSinkron(paksa) {
        $('#dp-hasil').empty();
        mulaiProgres();
        var $b = $('#btn-sinkron').prop('disabled', true);
        $.ajax({ url: base + 'sinkron', type: 'POST', data: paksa ? { paksa: 1 } : {}, dataType: 'json' })
            .done(function (r) {
                if (!r.ok && r.perlu_konfirmasi) {
                    clearInterval(timer); clearInterval(poller);
                    $('#dp-progres').hide();
                    $('#dp-hasil').html('<div class="dp-alert warn">' + esc(r.pesan) + '</div>');
                    if (confirm(r.pesan + '\n\nTetap lanjutkan sinkron?')) {
                        setTimeout(function () { jalankanSinkron(true); }, 0);
                    }
                    return;
                }
                if (!r.ok) {
                    akhiriProgres(false, r.pesan);
                    $('#dp-hasil').html('<div class="dp-alert err">' + esc(r.pesan) + '</div>');
                    return;
                }
                akhiriProgres(true);
                var s = r.ringkasan;
                var h = '<div class="dp-tiles">' +
                    tile('baru', s.siswa_baru, 'Siswa baru') +
                    tile('', s.siswa_diperbarui, 'Siswa diperbarui') +
                    tile('lewat', s.siswa_dilewati, 'Siswa dilewati') +
                    tile('baru', s.kelas_baru, 'Kelas baru') +
                    tile('', s.kelas_diperbarui, 'Kelas diperbarui') +
                    tile('', s.anggota_kelas, 'Anggota kelas diproses') + '</div>';
                if (r.catatan && r.catatan.length) {
                    h += '<div class="dp-note"><b><i class="fas fa-info-circle mr-1"></i>Catatan</b><ul>' +
                         r.catatan.map(function (c) { return '<li>' + esc(c) + '</li>'; }).join('') + '</ul></div>';
                }
                $('#dp-hasil').html(h);
                setStatus('ok', 'Terhubung');
            })
            .fail(function (x) {
                akhiriProgres(false, 'HTTP ' + x.status + '. Periksa log server.');
                $('#dp-hasil').html('<div class="dp-alert err">Permintaan gagal (HTTP ' + x.status + '). Periksa log server.</div>');
            })
            .always(function () { $b.prop('disabled', false); });
    }

    $('#btn-sinkron').on('click', function () {
        if (!confirm('Mulai sinkronisasi dari Dapodik sekarang?')) return;
        jalankanSinkron(false);
    });
});
</script>