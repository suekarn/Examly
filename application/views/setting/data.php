<?php
$satuan = ["1" => ["SD", "MI"], "2" => ["SMP", "MTS"], "3" => ["SMA", "MA", "SMK"]];
?>
<style>
    /* ===== Halaman Profil Sekolah (scoped: .set-page) ===== */
    .content-wrapper.set-page { background: #f3f5fb !important; }
    .set-page .hero {
        position: relative; overflow: hidden; border-radius: 18px; padding: 28px 32px; color: #fff;
        background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 55%, #db2777 120%);
        box-shadow: 0 14px 34px rgba(79, 70, 229, .28); margin-bottom: 24px;
    }
    .set-page .hero:before, .set-page .hero:after {
        content: ""; position: absolute; border-radius: 50%; background: rgba(255, 255, 255, .10);
    }
    .set-page .hero:before { width: 220px; height: 220px; right: -60px; top: -90px; }
    .set-page .hero:after { width: 140px; height: 140px; right: 120px; bottom: -80px; }
    .set-page .hero h1 { font-size: 1.6rem; font-weight: 700; margin: 0 0 4px; position: relative; z-index: 1; }
    .set-page .hero p { margin: 0; opacity: .88; position: relative; z-index: 1; }
    .set-page .hero .btn-save {
        position: relative; z-index: 1; background: #fff; color: #4f46e5; font-weight: 700; border: 0;
        border-radius: 12px; padding: 10px 22px; box-shadow: 0 6px 16px rgba(0, 0, 0, .18); transition: .2s;
    }
    .set-page .hero .btn-save:hover { transform: translateY(-2px); box-shadow: 0 10px 22px rgba(0, 0, 0, .25); }

    .set-page .sec-card {
        background: #fff; border: 0; border-radius: 16px; margin-bottom: 22px;
        box-shadow: 0 4px 18px rgba(30, 41, 59, .07); overflow: hidden;
    }
    .set-page .sec-head {
        display: flex; align-items: center; padding: 16px 22px; border-bottom: 1px solid #eef0f6;
    }
    .set-page .sec-icon {
        width: 40px; height: 40px; border-radius: 12px; display: flex; align-items: center; justify-content: center;
        color: #fff; margin-right: 14px; font-size: 1rem; flex-shrink: 0;
    }
    .set-page .ic-1 { background: linear-gradient(135deg, #6366f1, #8b5cf6); }
    .set-page .ic-2 { background: linear-gradient(135deg, #06b6d4, #3b82f6); }
    .set-page .ic-3 { background: linear-gradient(135deg, #f59e0b, #ef4444); }
    .set-page .ic-4 { background: linear-gradient(135deg, #10b981, #14b8a6); }
    .set-page .sec-head h5 { margin: 0; font-size: 1.02rem; font-weight: 700; color: #1e293b; }
    .set-page .sec-head small { color: #94a3b8; }
    .set-page .sec-body { padding: 22px 22px 6px; }

    .set-page label { font-size: .8rem; font-weight: 600; color: #475569; margin-bottom: 6px; letter-spacing: .2px; }
    .set-page .form-control, .set-page .input-group-text {
        border-radius: 10px; border: 1.5px solid #e2e8f0; background: #f8fafc; min-height: 42px; transition: .2s;
    }
    .set-page .input-group > .form-control { border-top-left-radius: 0; border-bottom-left-radius: 0; }
    .set-page .input-group-text { border-top-right-radius: 0; border-bottom-right-radius: 0; color: #64748b; font-weight: 600; }
    .set-page .form-control:focus {
        background: #fff; border-color: #6366f1; box-shadow: 0 0 0 4px rgba(99, 102, 241, .14);
    }
    .set-page textarea.form-control { resize: vertical; }

    .set-page .upload-box {
        border: 2px dashed #dbe1ee; border-radius: 14px; padding: 14px; background: #fafbff; transition: .2s; height: 100%;
    }
    .set-page .upload-box:hover { border-color: #818cf8; background: #f5f6ff; }
    .set-page .upload-box .dropify-wrapper { border-radius: 10px; border: 1.5px solid #e2e8f0; height: 190px; }

    .set-page .save-bar {
        position: sticky; bottom: 12px; z-index: 20; display: flex; justify-content: flex-end; margin: 4px 0 22px;
    }
    .set-page .save-bar .btn {
        border: 0; border-radius: 14px; padding: 12px 30px; font-weight: 700; color: #fff;
        background: linear-gradient(135deg, #4f46e5, #7c3aed); box-shadow: 0 10px 26px rgba(79, 70, 229, .38); transition: .2s;
    }
    .set-page .save-bar .btn:hover { transform: translateY(-2px); color: #fff; }

    @media (max-width: 767px) {
        .set-page .hero { padding: 22px 20px; }
        .set-page .hero .btn-save { margin-top: 14px; width: 100%; }
        .set-page .sec-body { padding: 18px 16px 2px; }
    }
</style>

<div class="content-wrapper set-page pt-4">
    <section class="content">
        <div class="container-fluid">

            <!-- Banner -->
            <div class="hero">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <h1><i class="fa fa-school mr-2"></i><?= $judul ?></h1>
                        <p>Atur identitas sekolah, alamat, kontak, serta logo yang tampil di aplikasi dan dokumen.</p>
                    </div>
                    <div class="col-md-4 text-md-right">
                        <button type="button" class="btn btn-save" onclick="submitSetting()">
                            <i class="fa fa-save mr-1"></i>Simpan Pengaturan
                        </button>
                    </div>
                </div>
            </div>

            <?= form_open('', array('id' => 'savesetting')) ?>

            <!-- Identitas -->
            <div class="sec-card">
                <div class="sec-head">
                    <div class="sec-icon ic-1"><i class="fa fa-id-card"></i></div>
                    <div>
                        <h5>Identitas Sekolah</h5>
                        <small>Nama aplikasi, nama sekolah, dan data pokok</small>
                    </div>
                </div>
                <div class="sec-body">
                    <div class="row">
                        <div class="col-md-6 mb-4">
                            <label>Nama Aplikasi *</label>
                            <input type="text" name="nama_aplikasi" class="form-control required"
                                   value="<?= $setting->nama_aplikasi ?>">
                        </div>
                        <div class="col-md-6 mb-4">
                            <label>Nama Sekolah *</label>
                            <input type="text" name="nama_sekolah" class="form-control required"
                                   value="<?= $setting->sekolah ?>" required>
                        </div>
                        <div class="col-md-3 mb-4">
                            <label>NSS/NSM</label>
                            <input type="number" name="nss" class="form-control" value="<?= $setting->nss ?>">
                        </div>
                        <div class="col-md-3 mb-4">
                            <label>NPSN</label>
                            <input type="number" name="npsn" class="form-control" value="<?= $setting->npsn ?>">
                        </div>
                        <div class="col-md-3 mb-4">
                            <label>Jenjang *</label>
                            <select id="jenjang" class="form-control required" data-placeholder="Pilih Jenjang"
                                    name="jenjang" required>
                                <option value="" disabled>Pilih Jenjang</option>
                                <?php
                                $jenjang = ["SD/MI", "SMP/MTS", "SMA/MA/SMK"];
                                for ($i = 0; $i < 3; $i++) {
                                    $arrJenjang[$i + 1] = $jenjang[$i];
                                }
                                foreach ($arrJenjang as $key => $val) :
                                    $selected = $setting->jenjang == $key ? 'selected' : '';
                                    ?>
                                    <option value="<?= $key ?>" <?= $selected ?>><?= $val ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3 mb-4">
                            <label>Satuan Pend. *</label>
                            <select id="satuan-pend" class="form-control required" data-placeholder="Satuan Pendidikan"
                                    name="satuan_pendidikan" required>
                                <option value="0" disabled>Satuan Pendidikan</option>
                                <?php
                                $satuan_selected = $satuan[$setting->jenjang];
                                for ($i = 0; $i < count($satuan_selected); $i++) {
                                    $arrSatuan[$i + 1] = $satuan_selected[$i];
                                }
                                foreach ($arrSatuan as $keys => $vals) :
                                    $selecteds = $setting->satuan_pendidikan == $keys ? 'selected' : '';
                                    ?>
                                    <option value="<?= $keys ?>" <?= $selecteds ?>><?= $vals ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Alamat -->
            <div class="sec-card">
                <div class="sec-head">
                    <div class="sec-icon ic-2"><i class="fa fa-map-marker-alt"></i></div>
                    <div>
                        <h5>Alamat Sekolah</h5>
                        <small>Lokasi lengkap sekolah</small>
                    </div>
                </div>
                <div class="sec-body">
                    <div class="row">
                        <div class="col-md-4 mb-4">
                            <label>Alamat *</label>
                            <textarea class="form-control required" name="alamat" rows="5"
                                      required><?= $setting->alamat ?></textarea>
                        </div>
                        <div class="col-md-8">
                            <div class="row">
                                <div class="col-md-6 mb-4">
                                    <label>Desa/Kelurahan *</label>
                                    <input type="text" name="desa" class="form-control required"
                                           value="<?= $setting->desa ?>" required>
                                </div>
                                <div class="col-md-6 mb-4">
                                    <label>Kecamatan *</label>
                                    <input type="text" name="kec" class="form-control required"
                                           value="<?= $setting->kecamatan ?>" required>
                                </div>
                                <div class="col-md-5 mb-4">
                                    <label>Kabupaten/Kota *</label>
                                    <input type="text" name="kota" class="form-control required"
                                           value="<?= $setting->kota ?>" required>
                                </div>
                                <div class="col-md-2 mb-4">
                                    <label>Kode Pos</label>
                                    <input type="number" name="kode_pos" class="form-control"
                                           value="<?= $setting->kode_pos ?>">
                                </div>
                                <div class="col-md-5 mb-4">
                                    <label>Provinsi *</label>
                                    <input type="text" name="provinsi" class="form-control required"
                                           value="<?= $setting->provinsi ?>" required>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Kontak & Kepala Sekolah -->
            <div class="sec-card">
                <div class="sec-head">
                    <div class="sec-icon ic-3"><i class="fa fa-address-book"></i></div>
                    <div>
                        <h5>Kontak &amp; Kepala Sekolah</h5>
                        <small>Cara menghubungi sekolah dan pejabat penanda tangan</small>
                    </div>
                </div>
                <div class="sec-body">
                    <div class="row">
                        <div class="col-md-3 mb-4">
                            <label>Faksimili</label>
                            <input type="text" name="fax" class="form-control" value="<?= $setting->fax ?>">
                        </div>
                        <div class="col-md-3 mb-4">
                            <label>Website</label>
                            <input type="text" name="web" class="form-control" value="<?= $setting->web ?>">
                        </div>
                        <div class="col-md-3 mb-4">
                            <label>Email</label>
                            <input type="text" name="email" class="form-control" value="<?= $setting->email ?>">
                        </div>
                        <div class="col-md-3 mb-4">
                            <label>Nomor Telepon</label>
                            <div class="input-group">
                                <div class="input-group-prepend">
                                    <span class="input-group-text">+62</span>
                                </div>
                                <input type="number" name="tlp" class="form-control" value="<?= $setting->telp ?>">
                            </div>
                        </div>
                        <div class="col-md-7 mb-4">
                            <label>Kepala Sekolah *</label>
                            <input type="text" name="kepsek" class="form-control required"
                                   value="<?= $setting->kepsek ?>" required>
                        </div>
                        <div class="col-md-5 mb-4">
                            <label>NIP</label>
                            <input type="number" name="nip" class="form-control" value="<?= $setting->nip ?>">
                        </div>
                    </div>
                </div>
            </div>

            <?= form_close() ?>

            <!-- Logo & Tanda tangan -->
            <div class="sec-card">
                <div class="sec-head">
                    <div class="sec-icon ic-4"><i class="fa fa-images"></i></div>
                    <div>
                        <h5>Logo &amp; Tanda Tangan</h5>
                        <small>Format JPG/PNG, maksimal 2 MB. Gambar langsung terunggah saat dipilih.</small>
                    </div>
                </div>
                <div class="sec-body">
                    <div class="row">
                        <div class="col-md-4 mb-4">
                            <div class="upload-box">
                                <?= form_open_multipart('', array('id' => 'set-tandatangan')) ?>
                                <div class="form-group mb-0">
                                    <label for="tanda-tangan"><i class="fa fa-signature mr-1"></i>Tandatangan</label>
                                    <input type="file" id="tanda-tangan" name="logo" class="dropify"
                                           data-max-file-size-preview="2M" data-allowed-file-extensions="jpg jpeg png"
                                           data-default-file="<?= base_url() . $setting->tanda_tangan ?>"/>
                                </div>
                                <?= form_close() ?>
                            </div>
                        </div>
                        <div class="col-md-4 mb-4">
                            <div class="upload-box">
                                <?= form_open_multipart('', array('id' => 'set-logo-kiri')) ?>
                                <div class="form-group mb-0">
                                    <label for="logo-kiri"><i class="fa fa-image mr-1"></i>Logo Kiri / Logo Aplikasi</label>
                                    <input type="file" id="logo-kiri" name="logo" class="dropify"
                                           data-max-file-size-preview="2M"
                                           data-allowed-file-extensions="jpg jpeg png"
                                           data-default-file="<?= base_url() . $setting->logo_kiri ?>"/>
                                </div>
                                <?= form_close() ?>
                            </div>
                        </div>
                        <div class="col-md-4 mb-4">
                            <div class="upload-box">
                                <?= form_open_multipart('', array('id' => 'set-logo-kanan')) ?>
                                <div class="form-group mb-0">
                                    <label for="logo-kanan"><i class="fa fa-image mr-1"></i>Logo Kanan</label>
                                    <input type="file" id="logo-kanan" name="logo" class="dropify"
                                           data-max-file-size-preview="2M"
                                           data-allowed-file-extensions="jpg jpeg png"
                                           data-default-file="<?= base_url() . $setting->logo_kanan ?>"/>
                                </div>
                                <?= form_close() ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="save-bar">
                <button type="button" class="btn" onclick="submitSetting()">
                    <i class="fa fa-save mr-1"></i>Simpan Pengaturan
                </button>
            </div>

        </div>
    </section>
</div>

<script>
    var logoKanan = '<?=base_url() . $setting->logo_kanan?>';
    var logoKiri = '<?=base_url() . $setting->logo_kiri?>';
    var tandatangan = '<?=base_url() . $setting->tanda_tangan?>';
    var satuanPend = JSON.parse(JSON.stringify(<?= json_encode($satuan)?>));

    function submitSetting() {
        $('#savesetting').submit();
    }

    $(document).ready(function () {
        ajaxcsrf();

        var drEvent = $('.dropify').dropify({
            messages: {
                'default': 'Seret logo kesini atau klik',
                'replace': 'Seret atau klik<br>untuk mengganti logo',
                'remove': 'Hapus',
                'error': 'Ooops, ada kesalahan!!.'
            },
            error: {
                'fileSize': 'The file size is too big ({{ value }} max).',
                'minWidth': 'The image width is too small ({{ value }}}px min).',
                'maxWidth': 'The image width is too big ({{ value }}}px max).',
                'minHeight': 'The image height is too small ({{ value }}}px min).',
                'maxHeight': 'The image height is too big ({{ value }}px max).',
                'imageFormat': 'The image format is not allowed ({{ value }} only).'
            }
        });


        drEvent.on('dropify.beforeClear', function (event, element) {
            //return confirm("Hapus logo \"" + element.file.name + "\" ?");
        });

        drEvent.on('dropify.afterClear', function (event, element) {
            deleteImage($(event.currentTarget).data('default-file'));
            if (element.element.id === 'logo-kanan') {
                logoKanan = '';
                $('#prev-logo-kanan').attr('src', '');
            } else if (element.element.id === 'logo-kiri') {
                logoKiri = '';
                $('#prev-logo-kiri').attr('src', '');
            } else if (element.element.id === 'tanda-tangan') {
                tandatangan = '';
                $('#prev-tandatangan').css(
                    {'background': 'url() no-repeat center'},
                    {'font-family': 'Times New Roman'},
                    {'font-size': '10pt'},
                    {'background-size': '100px 60px'}
                );
            }
        });

        drEvent.on('dropify.errors', function (event, element) {
            console.log('Has Errors');
            $.toast({
                heading: "Error",
                text: "file rusak",
                icon: 'warning',
                showHideTransition: 'fade',
                allowToastClose: true,
                hideAfter: 5000,
                position: 'top-right'
            });
        });

        $('#jenjang').change(function () {
            var htmlOptions = '<option value="0" disabled="">Satuan Pendidikan</option>\n';
            var satSelected = satuanPend[$(this).val()];
            for (let i = 0; i < satSelected.length; i++) {
                htmlOptions += '<option value="' + (i + 1) + '">' + satSelected[i] + '</option>';
            }
            $('#satuan-pend').html(htmlOptions);
        });

        $('#savesetting').on('submit', function (e) {
            e.preventDefault();
            e.stopImmediatePropagation();

            var hasInput = true;
            $('.required').each(function () {
                if ($(this).val() === "") {
                    hasInput = false;
                    return false;
                }
            });

            console.log(hasInput);

            if (!hasInput) {
                Swal.fire({
                    title: "ERROR",
                    text: "Isi semua pilihan yang bertanda bintang (*)",
                    icon: "error"
                });
            } else {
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
                    url: base_url + 'settings/savesetting',
                    type: 'POST',
                    data: $(this).serialize() + '&logo_kanan=' + logoKanan + '&logo_kiri=' + logoKiri + '&tanda_tangan=' + tandatangan,
                    success: function (response) {
                        console.log(response);
                        swal.fire({
                            title: "Sukses",
                            html: "Berhasil menyimpan pengaturan",
                            icon: "success",
                            showCancelButton: false,
                            confirmButtonColor: "#3085d6",
                        }).then(result => {
                            if (result.value) {
                                window.location.href = base_url + 'settings';
                            }
                        });
                    },
                    error: function (xhr, error, status) {
                        console.log(xhr.responseText);
                        const err = JSON.parse(xhr.responseText)
                        swal.fire({
                            title: "Error",
                            text: err.Message,
                            icon: "error"
                        });
                    }
                });
            }
        });

        $("#logo-kanan").change(function () {
            var input = $(this)[0];
            if (input.files && input.files[0]) {
                var reader = new FileReader();
                reader.onload = function (e) {
                    $('#prev-logo-kanan').attr('src', e.target.result);
                };
                reader.readAsDataURL(input.files[0]);

                var form = new FormData($('#set-logo-kanan')[0]);
                uploadAttach(base_url + 'settings/uploadfile/logo_kanan', form);
            }
        });

        $("#logo-kiri").change(function () {
            var input = $(this)[0];
            if (input.files && input.files[0]) {
                var reader = new FileReader();
                reader.onload = function (e) {
                    $('#prev-logo-kiri').attr('src', e.target.result);
                };
                reader.readAsDataURL(input.files[0]);

                var form = new FormData($('#set-logo-kiri')[0]);
                uploadAttach(base_url + 'settings/uploadfile/logo_kiri', form);
            }
        });

        $("#tanda-tangan").change(function () {
            var input = $(this)[0];
            if (input.files && input.files[0]) {
                var reader = new FileReader();
                reader.onload = function (e) {
                    $('#prev-tandatangan').css({'background': 'url(' + e.target.result + ') no-repeat center'}, {'font-family': 'Times New Roman'}, {'font-size': '10pt'}, {'background-size': '100px 60px'});
                };
                reader.readAsDataURL(input.files[0]);

                var form = new FormData($('#set-tandatangan')[0]);
                uploadAttach(base_url + 'settings/uploadfile/tandatangan', form);
            }
        });

        function uploadAttach(action, data) {
            $.ajax({
                type: "POST",
                enctype: 'multipart/form-data',
                url: action,
                data: data,
                processData: false,
                contentType: false,
                cache: false,
                timeout: 600000,
                success: function (data) {
                    if (data.src.includes('kanan')) {
                        logoKanan = data.src;
                    } else if (data.src.includes('kiri')) {
                        logoKiri = data.src;
                    } else if (data.src.includes('tanda')) {
                        tandatangan = data.src;
                    }
                },
                error: function (e) {
                    console.log("error", e.responseText);
                    $.toast({
                        heading: "ERROR!!",
                        text: "file tidak terbaca",
                        icon: 'error',
                        showHideTransition: 'fade',
                        allowToastClose: true,
                        hideAfter: 5000,
                        position: 'top-right'
                    });
                }
            });
        }

        function deleteImage(src) {
            console.log(src);
            $.ajax({
                data: {src: src},
                type: "POST",
                url: base_url + "settings/deletefile",
                cache: false,
                success: function (response) {
                    console.log(response);
                }
            });
        }
    });
</script>