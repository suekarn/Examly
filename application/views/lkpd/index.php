<?php
/**
 * application/views/lkpd/index.php
 * Isi halaman "Buat LKPD" (tanpa header/footer; dimuat oleh Lkpd::index).
 * Tanpa Google Fonts dan tanpa API key; semua berjalan di browser.
 */
?>
<style>
    #lkpd-out {
        background: #0f1a33; color: #cfe3ff; font-family: Consolas, "Courier New", monospace;
        font-size: 12px; line-height: 1.55; padding: 14px; border-radius: 8px;
        max-height: 560px; overflow: auto; white-space: pre-wrap; word-break: break-word; margin: 0;
    }
    #lkpd-out { display: none; }
    #lkpd-status { font-weight: 700; }
</style>

<div class="content-wrapper">
    <section class="content-header">
        <div class="container-fluid">
            <h1>Buat LKPD <small class="text-muted" style="font-size:14px">Master Prompt JSON</small></h1>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <p class="text-muted mb-3">
                Isi data pembelajaran, salin JSON-nya, lalu tempel ke ChatGPT atau Gemini (mode gambar)
                untuk membuat LKPD A4 bergaya ilustrasi anak SD.
            </p>
            <div class="row">
                <div class="col-lg-6">
                    <form id="lkpd-form" class="card card-primary card-outline" autocomplete="off">
                        <div class="card-header"><h3 class="card-title">Data pembelajaran</h3></div>
                        <div class="card-body">
                            <div class="row">
                                <div class="form-group col-sm-6">
                                    <label for="guru">Nama guru</label>
                                    <input id="guru" class="form-control" value="<?= htmlspecialchars($nama_guru ?? '') ?>">
                                </div>
                                <div class="form-group col-sm-6">
                                    <label for="sekolah">Sekolah</label>
                                    <input id="sekolah" class="form-control" value="<?= htmlspecialchars($nama_sekolah ?? '') ?>">
                                </div>
                            </div>
                            <div class="row">
                                <div class="form-group col-sm-6">
                                    <label for="kurikulum">Kurikulum</label>
                                    <select id="kurikulum" class="form-control">
                                        <option>Kurikulum Merdeka</option>
                                        <option>Kurikulum 2013</option>
                                        <option>Kurikulum Berbasis Cinta</option>
                                    </select>
                                </div>
                                <div class="form-group col-sm-6">
                                    <label for="kelas">Kelas</label>
                                    <select id="kelas" class="form-control"></select>
                                </div>
                            </div>
                            <div class="row">
                                <div class="form-group col-sm-6">
                                    <label for="mapel">Mata pelajaran</label>
                                    <select id="mapel" class="form-control">
                                        <option value="">-- Pilih mata pelajaran --</option>
                                        <?php foreach (($daftar_mapel ?? []) as $m) : ?>
                                            <option value="<?= htmlspecialchars($m) ?>"><?= htmlspecialchars($m) ?></option>
                                        <?php endforeach; ?>
                                        <option value="__lain">Lainnya (ketik sendiri)...</option>
                                    </select>
                                    <input id="mapel_lain" class="form-control mt-2" placeholder="Ketik nama mata pelajaran" style="display:none">
                                </div>
                                <div class="form-group col-sm-6">
                                    <label for="materi">Materi pokok</label>
                                    <input id="materi" class="form-control" placeholder="Contoh: Senam dan Aktivitas Ritmik">
                                </div>
                            </div>
                            <div class="row">
                                <div class="form-group col-sm-6">
                                    <label for="model">Model pembelajaran</label>
                                    <select id="model" class="form-control">
                                        <option>Discovery Learning</option>
                                        <option>Project-Based Learning (PjBL)</option>
                                        <option>Problem-Based Learning (PBL)</option>
                                        <option>Inquiry Learning</option>
                                        <option>Cooperative Learning</option>
                                        <option>Berdiferensiasi Station Rotation (Si Taro)</option>
                                    </select>
                                </div>
                                <div class="form-group col-sm-6">
                                    <label for="jenis">Jenis LKPD</label>
                                    <select id="jenis" class="form-control">
                                        <option>Kelompok</option>
                                        <option>Individu</option>
                                    </select>
                                </div>
                            </div>
                            <div class="row">
                                <div class="form-group col-sm-6">
                                    <label for="waktu">Alokasi waktu</label>
                                    <input id="waktu" class="form-control" value="2 x 35 Menit">
                                </div>
                                <div class="form-group col-sm-6" id="wrap-halaman">
                                    <label for="halaman">Jumlah halaman <span class="text-muted font-weight-normal">(kelas SD)</span></label>
                                    <select id="halaman" class="form-control">
                                        <option value="2">2 halaman (ringkas)</option>
                                        <option value="3">3 halaman</option>
                                        <option value="4" selected>4 halaman (lengkap)</option>
                                        <option value="custom">Custom (atur sendiri)</option>
                                    </select>
                                    <small id="halaman-info" class="form-text text-muted"></small>
                                </div>
                            </div>
                            <div id="custom-halaman" class="border rounded p-3 mb-3" style="display:none">
                                <div class="form-group">
                                    <label for="jml_custom">Jumlah halaman (1-6)</label>
                                    <input id="jml_custom" type="number" min="1" max="6" value="4" class="form-control" style="max-width:120px">
                                </div>
                                <label class="mb-1">Bagian LKPD tampil di halaman berapa?</label>
                                <div id="custom-sec" class="row"></div>
                                <small class="form-text text-muted">Pilih "Tidak dimuat" untuk membuang bagian. Setiap halaman harus berisi minimal satu bagian. Urutan bagian dalam satu halaman mengikuti urutan daftar ini.</small>
                            </div>
                            <div class="form-group">
                                <label for="soal_gambar">Soal bergambar</label>
                                <select id="soal_gambar" class="form-control">
                                    <option value="standar">Standar (gambar pendukung seperlunya)</option>
                                    <option value="nano">Soal Bergambar Nano Banana 2.1 (Auto-generate visual/diagram AI dengan Gemini Flash Image)</option>
                                </select>
                                <small class="form-text text-muted">Jika Nano Banana dipilih, setiap soal diberi visual atau diagram buatan AI. Gunakan Gemini (mode gambar) agar hasilnya optimal.</small>
                            </div>
                            <div class="form-group mb-0">
                                <label for="tujuan">Tujuan pembelajaran <span class="text-muted font-weight-normal">(opsional)</span></label>
                                <textarea id="tujuan" class="form-control" rows="3" placeholder="Contoh: Murid dapat mengenali gerak berirama sesuai hitungan musik."></textarea>
                            </div>
                        </div>
                        <div class="card-footer">
                            <button type="button" id="lkpd-buat" class="btn btn-primary">
                                <i class="fas fa-magic mr-1"></i> Buat Master Prompt JSON
                            </button>
                        </div>
                    </form>
                </div>

                <div class="col-lg-6">
                    <div class="card card-success card-outline">
                        <div class="card-header"><h3 class="card-title">Hasil</h3></div>
                        <div class="card-body">
                            <div class="mb-3">
                                <button type="button" id="lkpd-salin" class="btn btn-success" disabled>
                                    <i class="fas fa-copy mr-1"></i> Salin JSON
                                </button>
                                <button type="button" id="lkpd-pilih" class="btn btn-default ml-1" disabled>Pilih semua</button>
                                <span id="lkpd-status" class="text-success ml-2" role="status"></span>
                            </div>
                            <pre id="lkpd-out" tabindex="0"></pre>
                            <div id="lkpd-kosong" class="text-muted text-center py-5" style="border:1px dashed rgba(128,128,128,.4);border-radius:8px">
                                Belum ada hasil.<br>Isi data di sebelah kiri, lalu klik <b>Buat Master Prompt JSON</b>.
                            </div>
                            <ol class="text-muted mt-3 mb-0 pl-4" style="font-size:13px">
                                <li>Klik Salin JSON.</li>
                                <li>Buka ChatGPT atau Gemini, pilih mode pembuatan gambar. Untuk Soal Bergambar Nano Banana, pakai Gemini.</li>
                                <li>Tempel JSON dan kirim. Hasilnya satu gambar LKPD A4 portrait per halaman.</li>
                                <li>Untuk halaman berikutnya ketik: <b>Buat gambar Halaman 2 LKPD tadi</b> (jangan hanya "lanjut"), dan seterusnya.</li>
                                <li>Jika ada teks yang salah, minta perbaikan bagian itu saja.</li>
                            </ol>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<script>
(function () {
    var $ = function (i) { return document.getElementById(i); };
    var ids = ['guru','sekolah','kurikulum','kelas','mapel','materi','model','jenis','waktu','halaman','jml_custom','soal_gambar','tujuan'];
    var KEY = 'lkpd-form';

    var fase = ['A','A','B','B','C','C','D','D','D','E','F','F'];
    var jenjang = function (k) { return k <= 6 ? 'SD/MI' : (k <= 9 ? 'SMP/MTs' : 'SMA/SMK/MA'); };

    var sel = $('kelas');
    for (var k = 1; k <= 12; k++) {
        var o = document.createElement('option');
        o.value = k;
        o.textContent = 'Fase ' + fase[k - 1] + ' (Kelas ' + k + ') ' + jenjang(k);
        sel.appendChild(o);
    }
    sel.value = '6';

    // Mata pelajaran: pilihan dari daftar, atau ketik sendiri
    function getMapel() {
        return $('mapel').value === '__lain' ? $('mapel_lain').value.trim() : $('mapel').value;
    }
    function setMapel(val) {
        var ada = Array.prototype.some.call($('mapel').options, function (o) { return o.value === val; });
        if (val && ada) { $('mapel').value = val; }
        else if (val) { $('mapel').value = '__lain'; $('mapel_lain').value = val; }
        $('mapel_lain').style.display = $('mapel').value === '__lain' ? '' : 'none';
    }
    $('mapel').addEventListener('change', function () {
        $('mapel_lain').style.display = this.value === '__lain' ? '' : 'none';
        if (this.value === '__lain') $('mapel_lain').focus();
    });

    // Pulihkan isian terakhir (nama guru/sekolah dari server dipakai bila ada)
    try {
        var s = JSON.parse(localStorage.getItem(KEY) || 'null');
        if (s) ids.forEach(function (i) {
            if (!s[i]) return;
            if (i === 'mapel') { setMapel(s[i]); return; }
            if ((i === 'guru' || i === 'sekolah') && $(i).value) return;
            $(i).value = s[i];
        });
    } catch (e) {}

    var RENCANA = {
        4: [[3], [1, 2, 4, 6], [5], [7, 8, 9]],
        3: [[3], [1, 2, 4, 6, 7, 8], [5, 9]],
        2: [[3], [1, 2, 5, 7, 9]]
    };
    var INFO = {
        2: 'Materi 1 lembar + soal. Aktivitas, Ruang Jawaban, Kesimpulan tidak dimuat.',
        3: 'Materi 1 lembar, aktivitas, lalu soal + asesmen diri.',
        4: 'Materi 1 lembar, aktivitas, soal, lalu refleksi dan asesmen.'
    };
    // Urutan tampil di panel custom: nomor section asli
    var URUT = [3, 1, 2, 4, 6, 5, 7, 8, 9];
    var NAMA = { 1: 'Tujuan Pembelajaran', 2: 'Petunjuk Pengerjaan', 3: 'Materi Pokok', 4: 'Aktivitas Pembelajaran', 5: 'Latihan 10 soal pilihan ganda', 6: 'Ruang Jawaban', 7: 'Refleksi', 8: 'Kesimpulan', 9: 'Asesmen Diri' };
    var DEFAULT_CMAP = { 3: 1, 1: 2, 2: 2, 4: 2, 6: 2, 5: 3, 7: 4, 8: 4, 9: 4 };

    function jmlCustom() {
        var n = parseInt($('jml_custom').value, 10);
        return isNaN(n) ? 4 : Math.max(1, Math.min(6, n));
    }
    function bacaCmap() {
        var m = {};
        URUT.forEach(function (n) { m[n] = parseInt($('sec' + n).value, 10) || 0; });
        return m;
    }
    function bangunPilihanCustom(cmap) {
        var box = $('custom-sec'), N = jmlCustom();
        box.innerHTML = '';
        URUT.forEach(function (n) {
            var col = document.createElement('div');
            col.className = 'form-group col-sm-6 mb-2';
            var lab = document.createElement('label');
            lab.setAttribute('for', 'sec' + n);
            lab.className = 'mb-0 font-weight-normal';
            lab.textContent = NAMA[n];
            var sl = document.createElement('select');
            sl.id = 'sec' + n; sl.className = 'form-control form-control-sm';
            var o0 = document.createElement('option'); o0.value = '0'; o0.textContent = 'Tidak dimuat'; sl.appendChild(o0);
            for (var h = 1; h <= N; h++) {
                var o = document.createElement('option'); o.value = h; o.textContent = 'Halaman ' + h; sl.appendChild(o);
            }
            var cur = cmap && cmap[n] !== undefined ? cmap[n] : DEFAULT_CMAP[n];
            sl.value = String(cur > N ? N : cur);
            col.appendChild(lab); col.appendChild(sl); box.appendChild(col);
        });
    }
    function aturHalaman() {
        var sd = parseInt($('kelas').value, 10) <= 6;
        var cust = $('halaman').value === 'custom';
        $('wrap-halaman').style.display = sd ? '' : 'none';
        $('custom-halaman').style.display = (sd && cust) ? '' : 'none';
        $('halaman-info').textContent = cust ? 'Atur sendiri jumlah halaman dan isi tiap halaman.' : (INFO[$('halaman').value] || '');
    }
    $('kelas').addEventListener('change', aturHalaman);
    $('halaman').addEventListener('change', aturHalaman);
    $('jml_custom').addEventListener('change', function () { bangunPilihanCustom(bacaCmap()); });
    $('jml_custom').addEventListener('input', function () { if ($('jml_custom').value !== '') bangunPilihanCustom(bacaCmap()); });

    var cmapTersimpan = null;
    try { var ss = JSON.parse(localStorage.getItem(KEY) || 'null'); if (ss && ss.cmap) cmapTersimpan = ss.cmap; } catch (e) {}
    bangunPilihanCustom(cmapTersimpan);
    aturHalaman();

    function bangun() {
        var v = {};
        ids.forEach(function (i) { v[i] = $(i).value.trim(); });
        v.mapel = getMapel();
        v.cmap = bacaCmap();
        try { localStorage.setItem(KEY, JSON.stringify(v)); } catch (e) {}

        var kls = parseInt(v.kelas, 10), fs = fase[kls - 1], jj = jenjang(kls);
        var kelompok = v.jenis === 'Kelompok';
        var sd = kls <= 6;
        var tujuan = (v.tujuan || '').replace(/\s*\n+\s*/g, '; ') || 'Menyesuaikan dengan materi dan model pembelajaran';
        var mapel = v.mapel;
        var materi = v.materi;
        var kelasTeks = 'Fase ' + fs + ' (Kelas ' + kls + ') ' + jj;

        // SD: Materi Pokok selalu satu halaman penuh; sisanya dibagi sesuai jumlah halaman.
        // Nomor = urutan section asli: 1 Tujuan, 2 Petunjuk, 3 Materi, 4 Aktivitas, 5 Soal PG, 6 Ruang Jawaban, 7 Refleksi, 8 Kesimpulan, 9 Asesmen
        var rencana = null;
        if (sd && v.halaman === 'custom') {
            var N = jmlCustom(), cm = v.cmap;
            rencana = [];
            for (var h = 1; h <= N; h++) {
                rencana.push(URUT.filter(function (n) { return cm[n] === h; }));
            }
            if (!URUT.some(function (n) { return cm[n] > 0; })) { flash('Custom: pilih minimal satu bagian.', true); return false; }
            for (var q = 0; q < rencana.length; q++) {
                if (!rencana[q].length) { flash('Custom: Halaman ' + (q + 1) + ' masih kosong. Isi atau kurangi jumlah halaman.', true); return false; }
            }
        } else if (sd) {
            rencana = RENCANA[parseInt(v.halaman, 10)] || RENCANA[4];
        }
        var jml = sd ? rencana.length : 1;
        var adaSoal = sd && rencana.some(function (hal) { return hal.indexOf(5) >= 0; });
        var materiSendiri = sd && rencana.some(function (hal) { return hal.length === 1 && hal[0] === 3; });
        var susun = function (arr) {
            if (!sd) return arr;
            var out = [];
            rencana.forEach(function (hal, hi) {
                hal.forEach(function (n) {
                    var it = JSON.parse(JSON.stringify(arr[n - 1]));
                    it.no = out.length + 1;
                    it.halaman = hi + 1;
                    if (n === 3 && hal.length > 1) {
                        it.isi = 'Ringkasan materi "' + materi + '" pada sebagian halaman ini: pengertian dalam kotak khusus, 4-5 poin penjelasan sederhana sesuai kelas ' + kls + ', 1-2 contoh sehari-hari, dan 2-3 gambar ilustrasi berlabel yang menjelaskan materi.';
                    }
                    out.push(it);
                });
            });
            return out;
        };
        var siTaro = v.model.indexOf('Si Taro') >= 0;
        var isiAktivitas = 'Langkah kegiatan bernomor sesuai sintaks model ' + v.model + ', dilengkapi ilustrasi tiap langkah.';
        if (siTaro) {
            isiAktivitas = 'Judul kecil bagian: "Berdiferensiasi Station Rotation (Si Taro)". Tampilkan 3 kotak stasiun berwarna berjajar dengan panah rotasi di antaranya. Tulis persis nama stasiun: "Stasiun 1: Belajar Bersama Guru", "Stasiun 2: Eksplorasi Media", "Stasiun 3: Praktik Mandiri" (sesuaikan kegiatan dengan materi ' + materi + '). Di tiap kotak hanya 2 langkah pendek (maksimal 8 kata per langkah) dan satu ikon besar. Tingkat kesulitan ditandai 1 sampai 3 bintang kecil di sudut kotak, tanpa tulisan penjelasan. Di bawahnya satu tabel jadwal rotasi sederhana dengan baris "Kelompok A", "Kelompok B", "Kelompok C" dan kolom "Putaran 1", "Putaran 2", "Putaran 3" yang diisi nama stasiun. Total teks pada bagian ini harus sedikit dan besar agar terbaca (waktu per stasiun disesuaikan alokasi ' + v.waktu + ' dan cukup disebut lisan oleh guru, tidak perlu ditulis).';
        }
        var nano = v.soal_gambar === 'nano';
        var bukaSoal = nano && (sd ? adaSoal : true);
        var jmlSoal = sd ? 10 : 8;
        var isiSoal = null;
        if (bukaSoal) {
            isiSoal = (sd
                ? 'Tepat 10 soal PILIHAN GANDA bernomor 1-10 tentang materi "' + materi + '", masing-masing dengan 4 pilihan jawaban (A, B, C, D) dan hanya satu jawaban benar. Urutkan dari mudah ke sulit. Gunakan bahasa sederhana sesuai kelas ' + kls + '. Jangan tampilkan kunci jawaban di LKPD. '
                : 'Sekitar 8 soal latihan bervariasi (pilihan ganda, mencocokkan, isian singkat) berkaitan langsung dengan aktivitas dan materi "' + materi + '". ')
                + 'SETIAP SOAL WAJIB BERGAMBAR: tiap nomor soal disertai satu visual atau diagram kecil yang menjadi bagian dari soal (bukan hiasan), sesuai pedoman soal_bergambar_nano_banana. Teks soal maksimal 12 kata dan setiap pilihan jawaban maksimal 3 kata. Tata letak dua kolom: soal 1-' + (sd ? '5 di kolom kiri dan 6-10' : '4 di kolom kiri dan 5-8') + ' di kolom kanan, semua dalam bahasa Indonesia.';
        }
        var namaSec = { 1: 'Tujuan Pembelajaran', 2: 'Petunjuk Pengerjaan', 3: 'Materi Pokok', 4: 'Aktivitas Pembelajaran', 5: 'Latihan 10 soal pilihan ganda', 6: 'Ruang Jawaban', 7: 'Refleksi', 8: 'Kesimpulan', 9: 'Asesmen Diri' };
        var ringkasHalaman = sd ? rencana.map(function (hal, hi) {
            return 'Halaman ' + (hi + 1) + ': ' + hal.map(function (n) { return namaSec[n]; }).join(', ') + (hal.length === 1 && hal[0] === 3 ? ' (satu halaman penuh)' : '');
        }).join('. ') + '.' : '';
        var jmlSection = sd ? rencana.reduce(function (t, h) { return t + h.length; }, 0) : 9;

        var data = {
            instruksi_utama: {
                peran_sistem: 'Anda adalah seorang ahli desain pendidikan, instructional designer, guru profesional, dan ilustrator edukasi.',
                tugas_utama: sd
                    ? 'Membuat LEMBAR KERJA PESERTA DIDIK (LKPD) dalam bentuk ' + jml + ' GAMBAR HALAMAN SIAP CETAK, masing-masing berukuran A4 PORTRAIT. Buat satu halaman per gambar, berurutan dari halaman 1 sampai ' + jml + ', dengan gaya visual yang konsisten. Jika diminta, buat halaman satu per satu.'
                    : 'Membuat sebuah LEMBAR KERJA PESERTA DIDIK (LKPD) dalam bentuk GAMBAR SIAP CETAK dengan ukuran A4 PORTRAIT.',
                aturan_wajib: [
                    sd
                        ? 'HASILKAN HANYA SATU GAMBAR PER BALASAN, mulai dari Halaman 1. JANGAN membuat kolase, grid 2x2, atau beberapa halaman dalam satu gambar. Setelah selesai, berhenti dan tunggu perintah berikutnya, misalnya "Buat gambar Halaman 2". Setiap perintah semacam itu harus dijawab dengan membuat GAMBAR halaman tersebut, bukan hanya teks.'
                        : 'Hasilkan SATU gambar A4 portrait saja, bukan kolase.',
                    'Hanya tulis ke dalam gambar teks yang menjadi isi LKPD (judul bagian, isi materi, soal, kolom isian). Semua kalimat arahan desain dalam JSON ini (misalnya kata "ilustrasi", "kotak", "badge", "tabel", "level", nama field) TIDAK BOLEH tampil sebagai tulisan di gambar. Teks dalam tanda kutip pada JSON adalah tulisan yang boleh muncul persis.',
                    'Seluruh teks pada gambar WAJIB berbahasa Indonesia baku. Jangan ada kata atau label berbahasa Inggris.',
                    'Teks harus SEDIKIT, singkat, besar, dan tajam. Lebih baik teks sedikit tetapi terbaca jelas daripada banyak tetapi kabur. Setiap poin maksimal 12 kata, setiap judul maksimal 5 kata.',
                    'Periksa ejaan setiap kata sebelum menyelesaikan gambar. Jika ragu pada satu kata, ganti dengan kata yang lebih sederhana. Jangan menulis teks acak atau tiruan huruf.',
                    'Sebelum menggambar, tulis dulu naskah teks halaman itu secara singkat di chat, lalu gunakan persis naskah tersebut pada gambar.'
                ],
                data_pembelajaran: {
                    guru: v.guru, sekolah: v.sekolah, kurikulum: v.kurikulum, jenjang: jj,
                    kelas: kelasTeks, mata_pelajaran: mapel, materi_topik: materi,
                    model_pembelajaran: v.model,
                    sintaks_model: siTaro ? ['Pengantar dan pembagian kelompok/stasiun berdasarkan kesiapan belajar', 'Rotasi Stasiun 1 (bimbingan guru)', 'Rotasi Stasiun 2 (eksplorasi media/digital)', 'Rotasi Stasiun 3 (praktik/kolaborasi)', 'Rotasi Stasiun 4 (belajar mandiri)', 'Refleksi dan penutup bersama'] : undefined,
                    jenis_lkpd: v.jenis,
                    alokasi_waktu: v.waktu, tujuan_pembelajaran: tujuan
                },
                judul_lkpd: 'LEMBAR KERJA PESERTA DIDIK (LKPD)',
                header: {
                    baris_judul: [
                        'LEMBAR KERJA PESERTA DIDIK (LKPD)',
                        'Mata Pelajaran: ' + mapel,
                        'Materi: ' + materi,
                        'Kelas/Semester: ' + kelasTeks + ' • Alokasi Waktu: ' + v.waktu
                    ],
                    kolom_identitas: kelompok ? ['Nama Kelompok', 'Anggota (1-4)', 'Kelas'] : ['Nama', 'Kelas'],
                    ilustrasi: 'Maskot anak-anak Indonesia berseragam sekolah yang relevan dengan materi, tampil di kiri dan kanan header.'
                },
                struktur_section: susun([
                    { no: 1, judul: 'Tujuan Pembelajaran', isi: '2-3 poin tujuan dalam kalimat anak-anak, mengacu pada: ' + tujuan },
                    { no: 2, judul: 'Petunjuk Pengerjaan', isi: '3-4 langkah singkat cara mengerjakan LKPD ' + v.jenis.toLowerCase() + '.' },
                    { no: 3, judul: sd ? 'Materi Pokok' : 'Materi Singkat', isi: sd
                        ? 'SATU HALAMAN PENUH DIISI OLEH MATERI POKOK. Uraian materi "' + materi + '" yang lengkap: (a) pengertian atau definisi dalam kotak khusus, (b) 5-6 poin penjelasan, kalimat sederhana sesuai kelas ' + kls + ', maksimal 12 kata per poin, (c) 2 contoh nyata dalam kehidupan sehari-hari, (d) kotak "Tahukah Kamu?" berisi 1 fakta menarik singkat, (e) kotak "Ingat!" berisi 1-2 poin kunci singkat. Sertakan 3-4 gambar ilustrasi besar dengan label 1-3 kata yang benar-benar menjelaskan materi, bukan hanya hiasan. Beri ruang kosong yang cukup agar teks tidak rapat. Jangan mencantumkan soal pada halaman ini.'
                        : 'Ringkasan inti materi "' + materi + '" dalam 3-4 poin sederhana dengan ikon atau ilustrasi pendukung.' },
                    { no: 4, judul: 'Aktivitas Pembelajaran', isi: isiAktivitas },
                    { no: 5, judul: sd ? 'Latihan Soal Pilihan Ganda' : 'Latihan / Tugas', isi: isiSoal ? isiSoal : sd
                        ? 'Tepat 10 soal PILIHAN GANDA bernomor 1-10 tentang materi "' + materi + '", masing-masing dengan 4 pilihan jawaban (A, B, C, D) dan hanya satu jawaban benar. Urutkan dari mudah ke sulit. Minimal 4 soal disertai gambar kecil pendukung (misalnya gambar benda, kegiatan, atau situasi yang ditanyakan). Gunakan bahasa sederhana sesuai kelas ' + kls + '. Jangan tampilkan kunci jawaban di LKPD.'
                        : 'Soal latihan bervariasi: pilihan, mencocokkan, dan isian singkat, berkaitan langsung dengan aktivitas.' },
                    { no: 6, judul: 'Ruang Jawaban', isi: 'Kotak kosong dengan garis tulis yang cukup besar untuk jawaban murid.' },
                    { no: 7, judul: 'Refleksi', isi: '2-3 pertanyaan refleksi dengan ikon ekspresi wajah.' },
                    { no: 8, judul: 'Kesimpulan', isi: 'Ruang untuk menuliskan kesimpulan ' + (kelompok ? 'bersama kelompok.' : 'sendiri.') },
                    { no: 9, judul: 'Asesmen Diri', isi: 'Tabel centang 3-4 pernyataan dengan kolom "Ya" dan "Tidak".' }
                ]),
                soal_bergambar_nano_banana: bukaSoal ? {
                    mesin_gambar: 'Nano Banana 2.1 (Gemini Flash Image)',
                    mode: 'Auto-generate visual/diagram AI',
                    jumlah_soal_bergambar: jmlSoal + ' (semua soal memiliki visual)',
                    langkah_otomatis: [
                        'Baca materi dan tujuan pembelajaran, lalu tentukan konsep inti yang diuji tiap soal.',
                        'Untuk setiap soal pilih jenis visual yang paling tepat: ilustrasi objek/situasi, diagram berlabel, bagan alur/proses, grafik atau tabel data, denah/peta sederhana, atau skema perbandingan.',
                        'Buat visual langsung di dalam gambar halaman LKPD, diletakkan di dekat soal yang bersangkutan.',
                        'Pastikan visual wajib dipakai untuk menjawab soal (misalnya menghitung objek, membaca label, mengurutkan langkah, membaca grafik).',
                        'Periksa kebenaran konsep ilmiah dan jumlah objek pada gambar sebelum diselesaikan.'
                    ],
                    aturan_visual: [
                        'Gaya vektor flat, cerah, ramah anak, konsisten di semua soal; maksimal 4-5 warna utama.',
                        'Latar putih bersih atau pastel lembut; garis tegas agar jelas saat dicetak hitam putih.',
                        'Label pada gambar singkat (1-3 kata), huruf besar-kecil mudah dibaca, tidak terpotong, dan dieja benar.',
                        'Jumlah objek, angka, dan skala pada gambar harus persis sama dengan yang ditanyakan di soal.',
                        'Tidak ada petunjuk jawaban atau kunci jawaban tersembunyi di dalam gambar.',
                        'Tokoh anak Indonesia berseragam sekolah boleh dipakai bila relevan; hindari logo, merek, dan karakter berhak cipta.',
                        'Ukuran tiap visual cukup besar (sekitar 25-35% lebar halaman) sehingga detailnya terbaca.'
                    ],
                    contoh_pola_soal: [
                        'Soal membaca gambar: "Perhatikan gambar di atas. Berapa banyak ...?"',
                        'Soal diagram berlabel: "Bagian yang ditunjuk huruf X disebut ..."',
                        'Soal urutan proses: "Urutan langkah yang benar sesuai gambar adalah ..."',
                        'Soal grafik/tabel: "Berdasarkan grafik, ... paling banyak/sedikit adalah ..."'
                    ],
                    saran_pembuatan: 'Gunakan Gemini mode gambar (Nano Banana). Jika hasil panjang, buat halaman satu per satu dalam percakapan yang sama agar gaya konsisten, lalu minta edit visual atau teks yang salah saja tanpa mengulang seluruh halaman.'
                } : undefined,
                footer: 'Nama sekolah: ' + v.sekolah + ' • Guru: ' + v.guru + ' • Slogan semangat belajar singkat.'
            },
            parameter_desain: {
                gaya_visual: 'Modern Indonesian Educational Worksheet. Maksimal 4-5 warna utama. Ilustrasi vektor flat yang cerah, ramah anak, bukan emoji asli.',
                tipografi: 'Font sangat mudah dibaca, modern, ramah pendidikan. Judul besar dan tebal, isi cukup besar, teks TAJAM (crisp typography).',
                komposisi: (sd
                    ? (materiSendiri ? 'Halaman Materi Pokok: 55% teks materi dan 45% gambar ilustrasi. ' : '') + 'Pembagian halaman: ' + ringkasHalaman + ' Gambar harus jelas dan relevan dengan materi atau soal. '
                    : 'Proporsi ideal: 40% informasi, 30% aktivitas, 20% ruang jawaban, 10% ilustrasi. ') + 'Setiap section punya box berwarna dengan nomor di badge bulat. Tata letak dua kolom yang rapi, margin cetak aman.',
                kualitas_isi_catatan: 'Ikuti persis pembagian section per halaman pada struktur_section (field "halaman").' + (bukaSoal ? ' Setiap soal wajib bergambar sesuai pedoman soal_bergambar_nano_banana.' : ''),
                format_output: sd
                    ? 'Total ' + jml + ' gambar A4 portrait (satu gambar per halaman), resolusi tinggi, siap cetak. ' + ringkasHalaman + ' Halaman 1 memakai header lengkap; halaman berikutnya memakai header ringkas (judul LKPD, mapel, kolom identitas) agar tiap lembar bisa berdiri sendiri. Beri nomor halaman "Halaman x dari ' + jml + '". ' + (adaSoal ? 'Pastikan kesepuluh soal pilihan ganda dan semua pilihan A-D terbaca jelas, dan ' : 'Pastikan ') + 'semua teks tidak terpotong.'
                    : 'Satu gambar A4 portrait, resolusi tinggi, siap cetak, seluruh 9 section terlihat lengkap dalam satu halaman.'
            }
        };
        $('lkpd-out').textContent = JSON.stringify(data, null, 2);
    }

    var sudahBuat = false;
    function tampil() {
        $('lkpd-out').style.display = 'block';
        $('lkpd-kosong').style.display = 'none';
        $('lkpd-salin').disabled = false;
        $('lkpd-pilih').disabled = false;
        sudahBuat = true;
    }

    var timer;
    function flash(t, galat) {
        var el = $('lkpd-status'); el.textContent = t;
        el.className = (galat ? 'text-danger' : 'text-success') + ' ml-2';
        clearTimeout(timer);
        if (!galat) timer = setTimeout(function () { el.textContent = ''; }, 2500);
    }
    function pilih() {
        var r = document.createRange(); r.selectNodeContents($('lkpd-out'));
        var g = window.getSelection(); g.removeAllRanges(); g.addRange(r);
    }

    $('lkpd-salin').onclick = function () {
        var t = $('lkpd-out').textContent;
        function cadangan() {
            pilih();
            try { document.execCommand('copy'); flash('JSON tersalin'); }
            catch (e) { flash('Teks terpilih, tekan Ctrl+C'); }
        }
        // Di http://192.168.x.x (bukan HTTPS) navigator.clipboard tidak tersedia, jadi langsung pakai cadangan.
        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(t).then(function () { flash('JSON tersalin'); }, cadangan);
        } else { cadangan(); }
    };
    $('lkpd-pilih').onclick = pilih;
    $('lkpd-buat').onclick = function () {
        if (!getMapel()) { flash('Pilih mata pelajaran dulu.', true); $('mapel').focus(); return; }
        if (!$('materi').value.trim()) { flash('Isi materi pokok dulu.', true); $('materi').focus(); return; }
        if (bangun() === false) return;
        tampil(); flash('JSON berhasil dibuat');
    };
    $('lkpd-form').addEventListener('input', function () {
        if (sudahBuat) flash('Data berubah. Klik Buat Master Prompt JSON lagi.', true);
    });
    $('lkpd-form').addEventListener('change', function () {
        if (sudahBuat) flash('Data berubah. Klik Buat Master Prompt JSON lagi.', true);
    });
    $('lkpd-form').addEventListener('submit', function (e) { e.preventDefault(); });
})();
</script>