<?php
/**
 * Created by IntelliJ IDEA.
 * User: multazam
 * Date: 14/07/20
 * Time: 17:46
 */
?>

<div class="content-wrapper bg-white pt-4">
    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-6">
                    <h1><?= $judul ?></h1>
                </div>
                <div class="col-6">
                    <button onclick="window.history.back();" type="button" class="btn btn-sm btn-danger float-right">
                        <i class="fas fa-arrow-circle-left"></i><span
                                class="d-none d-sm-inline-block ml-1">Kembali</span>
                    </button>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <?= form_open('create', array('id' => 'create')) ?>
            <div class="card my-shadow">
                <div class="card-header">
                    <div class="card-title">
                        <h6>Edit Jadwal</h6>
                    </div>
                    <div class="card-tools">
                        <input type="hidden" id="id-jadwal" name='id_jadwal' value="<?= $jadwal->id_jadwal ?>"
                               class='form-control d-none'/>
                        <button name='tambahjadwal' class='btn btn-success btn-sm'><i class='fa fa-check'></i> Simpan
                        </button>
                    </div>
                </div>
                <div class="card-body">
                    <?php
                    $disabled_option = $disable_opsi ? 'disabled="disabled"' : '';
                    ?>
                    <div class="row">
                        <div class="col-md-5 mb-3">
                            <label>Mata Pelajaran</label>
                            <?php
                            echo form_dropdown(
                                'mapel',
                                $mapel,
                                isset($jadwal->id_mapel) ? $jadwal->id_mapel : '',
                                $disabled_option . ' id="id-mapel" class="form-control form-control-sm" required'
                            ); ?>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label>Bank Soal</label>
                            <select <?= $disabled_option ?> name="bank_id" id="bank-id"
                                                            class="form-control form-control-sm" required=""></select>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label>Jenis</label>
                            <?php
                            echo form_dropdown(
                                'jenis_id',
                                $jenis,
                                $jadwal->id_jenis,
                                $disabled_option . ' id="jenis-id" class="form-control form-control-sm" required'
                            ); ?>
                        </div>
                        <div class='col-6 col-md-3 mb-3'>
                            <label>Tanggal Mulai</label>
                            <!-- Tampilan di-format ke dd-mm-yyyy -->
                            <?php 
                                $tgl_mulai = (!empty($jadwal->tgl_mulai) && $jadwal->tgl_mulai != '0000-00-00') 
                                             ? date('d-m-Y', strtotime($jadwal->tgl_mulai)) 
                                             : date('d-m-Y'); 
                            ?>
                            <input type='text' id="tgl-mulai" name='tgl_mulai' value="<?= $tgl_mulai ?>"
                                   class='tgl form-control form-control-sm' autocomplete='off' required='true'/>
                        </div>
                        <div class='col-6 col-md-3 mb-3'>
                            <label>Tanggal Expired</label>
                            <!-- Tampilan di-format ke dd-mm-yyyy -->
                            <?php 
                                $tgl_selesai = (!empty($jadwal->tgl_selesai) && $jadwal->tgl_selesai != '0000-00-00') 
                                               ? date('d-m-Y', strtotime($jadwal->tgl_selesai)) 
                                               : date('d-m-Y'); 
                            ?>
                            <input type='text' id="tgl-selesai" name='tgl_selesai' value="<?= $tgl_selesai ?>"
                                   class='tgl form-control form-control-sm'
                                   autocomplete='off' required='true'/>
                        </div>
                        <div class='col-6 col-md-3 mb-3'>
                            <div class='form-group'>
                                <label>Durasi (menit)</label>
                                <input type='number' id="durasi-ujian" name='durasi_ujian'
                                       class='form-control form-control-sm' value="<?= $jadwal->durasi_ujian ?>"
                                       required='true'/>
                            </div>
                        </div>
                        <div class='col-6 col-md-3 mb-3'>
                            <div class='form-group'>
                                <label>Durasi minimal (mnt)</label>
                                <input type='number' id="jarak-ujian" name='jarak'
                                       class='form-control form-control-sm' value="<?= $jadwal->jarak ?>"
                                       required='true'/>
                            </div>
                        </div>
                        <div class='col-6 col-md-3 mb-3'>
                            <label>Jam Mulai</label>
                            <input type='text' id="jam-mulai" name='jam_mulai' autocomplete='off'
                                   value="<?= substr($jadwal->jam_mulai ?? '', 0, 5) ?>"
                                   class='form-control form-control-sm jam' placeholder='Kosong = saat disimpan'/>
                        </div>
                    </div>
                    <div class='form-group'>
                        <div class='row'>
                            <div class="col-md-8">
                                <div class="row">
                                    <div class='col-6'>
                                        <div class="icheck-cyan">
                                            <input type='checkbox' id="check-soal" name='acak_soal'
                                                   value='1' <?= $jadwal->acak_soal == 1 ? 'checked="checked"' : '' ?> <?= $disabled_option ?>/>
                                            <label for="check-soal">Acak Soal</label>
                                        </div>
                                    </div>
                                    <div class='col-6'>
                                        <div class="icheck-cyan">
                                            <input type='checkbox' id="check-opsi" name='acak_opsi'
                                                   value='1' <?= $jadwal->acak_opsi == 1 ? 'checked="checked"' : '' ?> <?= $disabled_option ?>/>
                                            <label for="check-opsi">Acak Jawaban</label>
                                        </div>
                                    </div>
                                    <div class='col-6'>
                                        <div class="icheck-cyan">
                                            <input type='checkbox' id="check-token" name='token'
                                                   value='1' <?= $jadwal->token === '1' ? 'checked="checked"' : '' ?> />
                                            <label for="check-token">Gunakan Token</label>
                                        </div>
                                    </div>
                                    <div class='col-6'>
                                        <div class="icheck-cyan">
                                            <input type='checkbox' id="check-hasil" name='hasil_tampil'
                                                   value='1' <?= $jadwal->hasil_tampil === '1' ? 'checked="checked"' : '' ?> />
                                            <label for="check-hasil">Tampilkan Hasil</label>
                                        </div>
                                    </div>
                                    <div class='col-6'>
                                        <div class="icheck-cyan">
                                            <input type='checkbox' id="check-login" name='reset_login'
                                                   value='1' <?= $jadwal->reset_login === '1' ? 'checked="checked"' : '' ?> />
                                            <label for="check-login">Reset Izin</label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="card-body border-top">
                    <div class="icheck-cyan mb-2">
                        <input type="checkbox" id="chk-khusus"/>
                        <label for="chk-khusus">Khusus peserta tertentu (remidial)</label>
                    </div>
                    <div id="area-peserta" style="display:none">
                        <p class="text-muted small mb-2">
                            Hanya siswa yang dipilih di bawah yang bisa melihat dan mengerjakan ujian ini.
                            Jika kotak di atas tidak dicentang, ujian terbuka untuk semua siswa.
                        </p>
                        <div class="row">
                            <div class="col-md-4 mb-2">
                                <label>Pilih Kelas</label>
                                <select id="kelas-peserta" class="form-control form-control-sm">
                                    <option value="">-- Pilih Kelas --</option>
                                    <?php foreach ($kelas as $k) : ?>
                                        <option value="<?= $k->id_kelas ?>"><?= htmlspecialchars($k->nama_kelas) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-8 mb-2">
                                <label>Daftar Siswa</label>
                                <div id="daftar-siswa" class="border rounded p-2"
                                     style="max-height:220px;overflow:auto">
                                    <span class="text-muted small">Pilih kelas terlebih dahulu</span>
                                </div>
                                <div class="mt-1">
                                    <button type="button" id="btn-pilih-semua" class="btn btn-xs btn-outline-secondary">Pilih semua</button>
                                    <button type="button" id="btn-hapus-semua" class="btn btn-xs btn-outline-secondary">Kosongkan</button>
                                </div>
                            </div>
                        </div>
                        <div class="border rounded p-2 mb-3 bg-light">
                            <label class="mb-1">Ambil otomatis dari rekap nilai (siswa di bawah KKM)</label>
                            <div class="row">
                                <div class="col-md-7 mb-2">
                                    <select id="sumber-rekap" class="form-control form-control-sm">
                                        <option value="">-- Pilih jadwal yang sudah direkap --</option>
                                    </select>
                                </div>
                                <div class="col-6 col-md-2 mb-2">
                                    <input type="number" id="kkm-remidi" class="form-control form-control-sm"
                                           value="<?= !empty($jadwal->kkm_remidi) ? $jadwal->kkm_remidi : 70 ?>"
                                           min="0" max="100" title="KKM"/>
                                </div>
                                <div class="col-6 col-md-3 mb-2">
                                    <button type="button" id="btn-ambil-remidi" class="btn btn-sm btn-warning btn-block">Ambil yang remidi</button>
                                </div>
                            </div>
                            <small class="text-muted">Jadwal harus sudah di-REKAP NILAI. Siswa dengan nilai di bawah KKM akan ditambahkan ke daftar peserta, dan masih bisa Anda ubah.</small>
                        </div>
                        <label>Peserta terpilih: <b id="jml-peserta">0</b></label>
                        <div id="terpilih-peserta"></div>
                    </div>
                </div>
                <div class="card-footer">
                    <ul>
                        <?php
                        if ($jadwal->id_jadwal != "") :
                            ?>
                            <li>
                                Beberapa opsi <b>tidak bisa diedit</b> karena jadwal ujian <b>sedang berlangsung</b>.
                            </li>
                        <?php endif; ?>
                        <li>
                            Jadwal ujian akan ditampilkan di siswa pada rentang waktu antara <b>tanggal mulai</b> dan
                            <b>tanggal expired</b>.
                        </li>
                        <li>
                            Status <b>Aktif/Nonaktif</b> diatur <b>otomatis</b>: jadwal aktif sejak <b>Jam Mulai</b>
                            selama <b>Durasi (menit)</b>, dan hanya di dalam rentang tanggal mulai s/d expired. Setelah itu jadwal otomatis nonaktif.
                        </li>
                        <li>
                            <b>Jam mulai</b> boleh dikosongkan: jika kosong, jadwal dimulai saat tombol Simpan ditekan (dan menyimpan ulang
                            akan memulai ulang hitungan durasi). <b>Jam selesai</b> dihitung otomatis dari jam mulai + durasi.
                        </li>
                        <li>
                            <b>Durasi minimal</b> untuk mengizinkan siswa menyelesaikan ujian pada menit yg ditentukan.
                        </li>
                        <li><b>Reset Izin</b> jika aktif maka siswa tidak bisa mengerjakan ujian di beberapa komputer
                            kecuali setelah diizinkan
                        </li>
                    </ul>
                </div>
            </div>
            <?= form_close() ?>
        </div>
    </section>
</div>

<script>
    var digunakan = <?= $disable_opsi ? '1' : '0' ?>;
    var idBank = '<?=$jadwal->id_bank?>';
    var savedSumberRekap = '<?= isset($jadwal->sumber_rekap_id) ? $jadwal->sumber_rekap_id : '' ?>';

    $(document).ready(function () {
        ajaxcsrf();

        $('#jenis-id').select2();
        var selMapel = $('#id-mapel');
        selMapel.select2();
        var selec = idBank == '' ? 'selected' : '';
        selMapel.prepend('<option value="" ' + selec + '>Pilih Mata Pelajaran</option>');
        var selBank = $('#bank-id');
        selBank.select2();

        $('.tgl').datetimepicker({
            icons:
                {
                    next: 'fa fa-angle-right',
                    previous: 'fa fa-angle-left'
                },
            timepicker: false,
            scrollInput: false,
            scrollMonth: false,
            format: 'd-m-Y',
            widgetPositioning: {
                horizontal: 'left',
                vertical: 'bottom'
            }
        });

        $('.jam').datetimepicker({
            datepicker: false,
            timepicker: true,
            format: 'H:i',
            step: 5,
            scrollInput: false
        });

        // ===== Peserta khusus (remidial) =====
        var terpilih = {}; // id_siswa => nama
        function esc(t) { return $('<div>').text(t == null ? '' : t).html(); }
        function renderTerpilih() {
            var ids = Object.keys(terpilih);
            $('#jml-peserta').text(ids.length);
            var h = '';
            $.each(ids, function (i, id) {
                h += '<span class="badge badge-info mr-1 mb-1" style="font-size:90%">' + esc(terpilih[id]) +
                    ' <a href="#" class="text-white hapus-peserta" data-id="' + esc(id) + '">&times;</a></span>';
            });
            $('#terpilih-peserta').html(h);
            $('#daftar-siswa input.cb-siswa').each(function () {
                $(this).prop('checked', terpilih.hasOwnProperty($(this).val()));
            });
        }
        function muatSiswaKelas(idKelas) {
            if (!idKelas) {
                $('#daftar-siswa').html('<span class="text-muted small">Pilih kelas terlebih dahulu</span>');
                return;
            }
            $('#daftar-siswa').html('<span class="text-muted small">Memuat...</span>');
            $.getJSON(base_url + 'cbtjadwal/getSiswaRemidi', {id_kelas: idKelas}, function (list) {
                if (!list.length) {
                    $('#daftar-siswa').html('<span class="text-muted small">Tidak ada siswa</span>');
                    return;
                }
                var h = '';
                $.each(list, function (i, s) {
                    h += '<div><label class="font-weight-normal mb-0"><input type="checkbox" class="cb-siswa mr-1" value="' +
                        esc(s.id_siswa) + '" data-nama="' + esc(s.nama) + '"> ' + esc(s.nama) + '</label></div>';
                });
                $('#daftar-siswa').html(h);
                renderTerpilih();
            });
        }
        $('#chk-khusus').on('change', function () {
            $('#area-peserta').toggle($(this).is(':checked'));
        });
        $('#kelas-peserta').on('change', function () {
            muatSiswaKelas($(this).val());
        });
        $('#daftar-siswa').on('change', 'input.cb-siswa', function () {
            if ($(this).is(':checked')) {
                terpilih[$(this).val()] = $(this).data('nama');
            } else {
                delete terpilih[$(this).val()];
            }
            renderTerpilih();
        });
        $('#btn-pilih-semua').on('click', function () {
            $('#daftar-siswa input.cb-siswa').each(function () {
                terpilih[$(this).val()] = $(this).data('nama');
            });
            renderTerpilih();
        });
        $('#btn-hapus-semua').on('click', function () {
            terpilih = {};
            renderTerpilih();
        });
        $('#terpilih-peserta').on('click', 'a.hapus-peserta', function (e) {
            e.preventDefault();
            delete terpilih[$(this).data('id')];
            renderTerpilih();
        });

        // Ambil siswa remidi otomatis dari rekap nilai
        var sumberDimuat = false;
        function muatSumberRekap() {
            if (sumberDimuat) return;
            sumberDimuat = true;
            $.getJSON(base_url + 'cbtjadwal/getSumberRekap', function (list) {
                $.each(list || [], function (i, r) {
                    var selected = (savedSumberRekap !== '' && String(r.id_jadwal) === String(savedSumberRekap)) ? 'selected' : '';
                    $('#sumber-rekap').append('<option value="' + esc(r.id_jadwal) + '" ' + selected + '>' +
                        esc(r.nama_mapel + ' - ' + r.kode_jenis + ' (' + r.bank_kode + ') ' + r.tp + ' smt ' + r.smt) + '</option>');
                });
            });
        }
        $('#chk-khusus').on('change', function () {
            if ($(this).is(':checked')) muatSumberRekap();
        });
        $('#btn-ambil-remidi').on('click', function () {
            var idJ = $('#sumber-rekap').val();
            var kkmVal = $('#kkm-remidi').val();
            if (!idJ) {
                swal.fire({title: 'Pilih jadwal', text: 'Pilih jadwal sumber nilai terlebih dahulu.', icon: 'warning'});
                return;
            }
            $.getJSON(base_url + 'cbtjadwal/getRemidiRekap', {id_jadwal: idJ, kkm: kkmVal}, function (list) {
                if (!list || !list.length) {
                    swal.fire({title: 'Tidak ada', text: 'Tidak ada siswa dengan nilai di bawah ' + kkmVal + ' pada rekap tersebut.', icon: 'info'});
                    return;
                }
                $.each(list, function (i, s) {
                    terpilih[s.id_siswa] = s.nama || s.id_siswa;
                });
                renderTerpilih();
                swal.fire({title: 'Berhasil', text: list.length + ' siswa di bawah KKM ' + kkmVal + ' ditambahkan ke daftar peserta.', icon: 'success'});
            }).fail(function (xhr) {
                swal.fire({title: 'Gagal', text: 'HTTP ' + xhr.status, icon: 'error'});
            });
        });

        // Mode edit: muat peserta yang sudah tersimpan beserta kelas & daftar siswanya
        if ($('#id-jadwal').val() !== '' && $('#id-jadwal').val() !== '0') {
            $.getJSON(base_url + 'cbtjadwal/getPesertaJadwal', {id_jadwal: $('#id-jadwal').val()}, function (list) {
                if ((list && list.length) || savedSumberRekap !== '') {
                    var kelasPertama = '';
                    $.each(list || [], function (i, s) {
                        terpilih[s.id_siswa] = s.nama || s.id_siswa;
                        if (!kelasPertama && s.id_kelas) {
                            kelasPertama = s.id_kelas;
                        }
                    });
                    $('#chk-khusus').prop('checked', true);
                    $('#area-peserta').show();
                    muatSumberRekap();
                    renderTerpilih();

                    if (kelasPertama) {
                        $('#kelas-peserta').val(kelasPertama);
                        muatSiswaKelas(kelasPertama);
                    }
                }
            });
        }

        // Simpan daftar peserta setelah jadwal tersimpan, lalu panggil done()
        function simpanPeserta(done) {
            var khusus = $('#chk-khusus').is(':checked');
            var idJ = $('#id-jadwal').val();
            var baru = (idJ === '' || idJ === '0');
            if (!khusus && baru) {
                done();
                return;
            }
            var postData = {
                id_jadwal: baru ? '' : idJ,
                bank_id: $('#bank-id').val(),
                jenis_id: $('#jenis-id').val(),
                sumber_rekap_id: khusus ? $('#sumber-rekap').val() : '',
                kkm_remidi: khusus ? $('#kkm-remidi').val() : 70,
                siswa: JSON.stringify(khusus ? Object.keys(terpilih) : [])
            };
            var csrfInput = $('#create input[type="hidden"]').first();
            if (csrfInput.length && csrfInput.attr('name') && csrfInput.attr('name') !== 'id_jadwal') {
                postData[csrfInput.attr('name')] = csrfInput.val();
            }

            $.ajax({
                url: base_url + 'cbtjadwal/savePeserta',
                type: 'POST',
                dataType: 'JSON',
                cache: false,
                data: postData,
                success: function (r) {
                    if (r && r.status) {
                        done();
                    } else {
                        gagalPeserta((r && r.message) ? r.message : 'Gagal menyimpan peserta');
                    }
                },
                error: function (xhr) {
                    console.log('savePeserta error', xhr.status, xhr.responseText);
                    gagalPeserta('HTTP ' + xhr.status + ': ' + String(xhr.responseText || '').replace(/<[^>]*>/g, ' ').replace(/\s+/g, ' ').trim().substring(0, 200));
                }
            });
        }
        function gagalPeserta(msg) {
            swal.fire({
                title: 'PERHATIAN',
                text: 'Jadwal sudah tersimpan, tetapi daftar peserta GAGAL disimpan (' + msg + '). ' +
                    'Ujian ini bisa terlihat oleh SEMUA siswa. Buka kembali jadwal ini, pilih peserta, lalu simpan ulang.',
                icon: 'warning'
            });
        }

        function reEnable(disable) {
            if (digunakan == '1') {
                $('#id-guru').attr('disabled', disable);
                $('#bank-id').prop('disabled', disable);
                $('#jenis-id').prop('disabled', disable);
                $('#check-soal').prop('disabled', disable);
                $('#check-opsi').prop('disabled', disable);
                $('#check-token').prop('disabled', disable);
                $('#check-hasil').prop('disabled', disable);
                $('#check-login').prop('disabled', disable);
            }
        }

        $('#create').submit('click', function (e) {
            e.preventDefault();
            e.stopImmediatePropagation();
            reEnable(false);

            if ($('#chk-khusus').is(':checked') && Object.keys(terpilih).length === 0) {
                reEnable(true);
                swal.fire({
                    title: "Peserta belum dipilih",
                    text: "Pilih minimal satu siswa, atau hilangkan centang 'Khusus peserta tertentu'.",
                    icon: "warning"
                });
                return false;
            }

            // Trik Konversi dd-mm-yyyy ke yyyy-mm-dd sebelum kirim ke Database
            var formData = $(this).serializeArray();
            $.each(formData, function(i, field) {
                if (field.name === 'tgl_mulai' || field.name === 'tgl_selesai') {
                    if (field.value) {
                        var parts = field.value.split('-');
                        if (parts.length === 3 && parts[0].length === 2) { 
                            field.value = parts[2] + '-' + parts[1] + '-' + parts[0]; 
                        }
                    }
                }
            });

            swal.fire({
                text: "Silahkan tunggu....",
                button: false,
                closeOnClickOutside: false,
                closeOnEsc: false,
                allowEscapeKey: false,
                allowOutsideClick: false,
                onOpen: () => {
                    swal.showLoading();
                }
            });
            $.ajax({
                url: base_url + "cbtjadwal/saveJadwal",
                type: "POST",
                dataType: "JSON",
                data: $.param(formData),
                success: function (data) {
                    reEnable(true);
                    $('#tambahjadwal').modal('hide').data('bs.modal', null);
                    $('#tambahjadwal').on('hidden', function () {
                        $(this).data('modal', null);
                    });

                    if (data.success) {
                        simpanPeserta(function () {
                            swal.fire({
                                title: "Sukses",
                                text: "Jadwal berhasil disimpan",
                                icon: "success",
                                showCancelButton: false,
                            }).then(result => {
                                if (result.value) {
                                    window.history.back();
                                }
                            });
                        });
                    } else {
                        swal.fire({
                            title: "ERROR",
                            text: data.message,
                            icon: "error",
                            showCancelButton: false,
                        });
                    }
                }, error: function (xhr, status, error) {
                    console.log("error", xhr.responseText);
                    const err = JSON.parse(xhr.responseText);
                    swal.fire({
                        title: "Error",
                        text: err.Message,
                        icon: "error"
                    });
                }
            });
        });

        function getBankMapel(mapel) {
            if (!mapel) return;
            $.ajax({
                url: base_url + "cbtjadwal/getbankmapel/" + mapel,
                type: "GET",
                success: function (data) {
                    selBank.html('<option value="" ' + selec + '>Pilih Bank Soal:</option>');
                    $.each(data, function (i, v) {
                        var selected = i === idBank ? 'selected' : '';
                        if (i !== '') selBank.append('<option value="' + i + '" ' + selected + '>' + v + '</option>');
                    });
                }, error: function (xhr, status, error) {
                    console.log("error", xhr.responseText);
                }
            });
        }

        selMapel.on('change', function () {
            getBankMapel($(this).val());
        });

        getBankMapel(selMapel.val());
    });
</script>