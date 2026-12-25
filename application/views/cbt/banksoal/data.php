<?php
/*
 * data.php (cbt/banksoal/data) - versi ringan
 * Perubahan utama:
 *  - Modal "Copy Bank Soal" TIDAK lagi dibangun saat halaman dibuka (dimuat via AJAX saat modal diklik)
 *  - Lookup nama kelas memakai peta (map), bukan loop bersarang untuk setiap baris
 *  - Satu blok render untuk mode tabel & mode kartu (tidak ada kode ganda)
 *  - Guru non-admin langsung diarahkan ke bank miliknya (tidak memuat "Semua")
 *  - Semua nama dibersihkan dengan html_escape
 */

// Nilai bawaan: saat URL dibuka tanpa ?type=, controller tidak mengirim $banks & $total_siswa
$banks       = isset($banks) ? $banks : [];
$total_siswa = isset($total_siswa) ? $total_siswa : [];

// ---------- Helper (dihitung sekali) ----------
$kelasMap = [];
foreach ((array)$kelas as $k) {
    $kelasMap[$k->id_kelas] = $k->nama_kelas;
}

$getKelasNames = function ($bank) use ($kelasMap) {
    $raw = @unserialize($bank->bank_kelas ?? '');
    $names = [];
    if (is_array($raw)) {
        foreach ($raw as $j) {
            $j = (object)$j;
            if (isset($j->kelas_id) && isset($kelasMap[$j->kelas_id])) {
                $names[] = $kelasMap[$j->kelas_id];
            }
        }
    }
    return $names;
};

// [warna, terkunci?]  secondary = tidak dipakai, warning = dipakai jadwal, danger = dipakai siswa
$getStatus = function ($bank) use ($total_siswa) {
    if ($bank->digunakan == '0') {
        return ['secondary', false];
    }
    return [isset($total_siswa[$bank->id_bank]) ? 'danger' : 'warning', true];
};

$getJmlSoal = function ($bank) {
    if ($bank->total_soal == 0) {
        return ['Belum dibuat', 'text-danger'];
    }
    if ($bank->total_soal < ($bank->tampil_pg + $bank->tampil_esai)) {
        return ['Belum selesai', 'text-success'];
    }
    return [$bank->tampil_pg + $bank->tampil_kompleks + $bank->tampil_jodohkan + $bank->tampil_isian + $bank->tampil_esai, 'text-success'];
};

// Pilih daftar yang ditampilkan
$listBank = [];
if (isset($banks[$tp_active->id_tp][$smt_active->id_smt]) && count($banks[$tp_active->id_tp][$smt_active->id_smt]) > 0) {
    $listBank = $banks[$tp_active->id_tp][$smt_active->id_smt];
} elseif (isset($banks[0][0]) && count($banks[0][0]) > 0) {
    $listBank = $banks[0][0];
}

// Tujuan redirect bila filter kosong
$redirectUrl = base_url('cbtbanksoal?type=0&mode=' . $mode);
if (!$this->ion_auth->is_admin() && isset($guru) && isset($guru->id_guru)) {
    $redirectUrl = base_url('cbtbanksoal?type=1&id=' . $guru->id_guru . '&mode=' . $mode);
}
?>
<style>
    .my-shadow { box-shadow: 0 4px 12px rgba(0,0,0,0.08)!important; border: none; border-radius: 12px; }
    .card-header-modern { border-top-left-radius: 12px!important; border-top-right-radius: 12px!important; padding: 1rem 1.25rem; }
    .btn-modern { border-radius: 8px; transition: all 0.3s ease; font-weight: 500; }
    .btn-modern:hover { transform: translateY(-2px); box-shadow: 0 4px 8px rgba(0,0,0,0.15); }
    .bank-card { border-radius: 12px; transition: all 0.3s ease; overflow: hidden; border: 1px solid rgba(128,128,128,0.25); box-shadow: 0 2px 8px rgba(0,0,0,0.05); }
    .bank-card:hover { transform: translateY(-5px); box-shadow: 0 12px 24px rgba(0,0,0,0.12); }
    .table-modern { background: transparent; border-radius: 8px; overflow: hidden; }
    .table-modern thead th { background-color: rgba(128,128,128,0.15); color: inherit; text-transform: uppercase; font-size: 0.85rem; font-weight: 600; letter-spacing: 0.5px; border-bottom: 2px solid rgba(128,128,128,0.3); }
    .legend-box { display: flex; gap: 15px; align-items: center; flex-wrap: wrap; background: rgba(128,128,128,0.12); padding: 12px 20px; border-radius: 10px; margin-bottom: 20px; border: 1px solid rgba(128,128,128,0.25);}
    .legend-item { display: flex; align-items: center; gap: 8px; font-size: 0.9rem; color: inherit; font-weight: 500;}
    .icon-legend { border-radius: 4px; width: 18px; height: 18px; display: inline-block; }
    .filter-wrapper { background: rgba(128,128,128,0.12); padding: 15px; border-radius: 10px; border: 1px solid rgba(128,128,128,0.25); margin-bottom: 20px;}
    .list-group-modern .list-group-item { border-left: none; border-right: none; padding: 0.75rem 1.25rem; }
</style>

<div class="content-wrapper bg-white pt-4">
    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-3 align-items-center">
                <div class="col-sm-6">
                    <h1 class="font-weight-bold text-dark"><i class="fas fa-database text-primary mr-2"></i> <?= $judul ?></h1>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <div class="card card-default my-shadow mb-4">
                <div class="card-header card-header-modern bg-white d-flex justify-content-between align-items-center">
                    <h5 class="card-title m-0 font-weight-bold text-secondary"><?= $subjudul ?></h5>
                    <div class="card-tools d-flex gap-2">
                        <a href="<?= base_url('cbtbanksoal?id=' . $id_guru . '&mode=' . $mode) ?>"
                           class="btn btn-sm btn-light btn-modern border">
                            <i class="fa fa-sync text-primary"></i> <span class="d-none d-sm-inline-block ml-1">Reload</span>
                        </a>
                        <a href="<?= base_url('cbtbanksoal/addBank') ?>" class="btn btn-primary btn-sm btn-modern ml-1">
                            <i class="fas fa-plus-circle"></i> Tambah Bank Soal
                        </a>
                        <button type="button" data-toggle="modal" data-target="#openAllBankSoal"
                                class="btn btn-sm btn-success btn-modern ml-1"><i class="fa fa-copy"></i> Copy Bank Soal
                        </button>
                        <div class="btn-group ml-2 shadow-sm rounded">
                            <a href="<?= base_url('cbtbanksoal?mode=1&id=' . $id_guru) ?>"
                               class="btn btn-sm btn-outline-primary<?= $mode == '1' ? ' active' : '' ?>"><i class="fa fa-list"></i></a>
                            <a href="<?= base_url('cbtbanksoal?mode=2&id=' . $id_guru) ?>"
                               class="btn btn-sm btn-outline-primary<?= $mode == '2' ? ' active' : '' ?>"><i class="fa fa-th-large"></i></a>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <div class="legend-box shadow-sm">
                        <span class="text-bold mr-3"><i class="fas fa-info-circle text-info"></i> Keterangan Warna:</span>
                        <div class="legend-item"><span class="icon-legend bg-secondary"></span> Tidak digunakan (bisa dihapus)</div>
                        <div class="legend-item"><span class="icon-legend bg-warning"></span> Digunakan jadwal</div>
                        <div class="legend-item"><span class="icon-legend bg-danger"></span> Digunakan siswa</div>
                    </div>

                    <div class="filter-wrapper shadow-sm" id="row-filter">
                        <div class="row align-items-center">
                            <div class="col-12 col-md-8 mb-2 mb-md-0">
                                <div class="d-flex align-items-center">
                                    <span class="font-weight-bold mr-3 text-secondary"><i class="fas fa-filter"></i> Filter:</span>
                                    <div class="mr-2" style="min-width: 200px;">
                                        <?= form_dropdown('f', $filters, $id_filter, 'id="filter" class="form-control form-control-sm select2"') ?>
                                    </div>
                                    <div id="select-guru" class="d-none mr-2" style="min-width: 200px;">
                                        <?= form_dropdown('guru', $gurus, $id_guru, 'id="guru" class="sel form-control form-control-sm select2"') ?>
                                    </div>
                                    <div id="select-mapel" class="d-none mr-2" style="min-width: 200px;">
                                        <?= form_dropdown('mapel', $mapels, $id_mapel, 'id="mapel" class="sel form-control form-control-sm select2"') ?>
                                    </div>
                                    <div id="select-level" class="d-none mr-2" style="min-width: 200px;">
                                        <?= form_dropdown('level', $levels, $id_level, 'id="level" class="sel form-control form-control-sm select2"') ?>
                                    </div>
                                </div>
                            </div>
                            <div class="col-12 col-md-4 text-md-right">
                                <?= form_open('', array('id' => 'hapus_semua', 'class' => 'm-0')) ?>
                                <div class="d-flex justify-content-md-end align-items-center">
                                    <button id="submit-hapus" type="submit" class="btn btn-danger btn-sm btn-modern mr-3" disabled>
                                        <i class="far fa-trash-alt"></i> Hapus terpilih
                                    </button>
                                    <div class="custom-control custom-checkbox">
                                        <input class="custom-control-input check-all" id="check-all" type="checkbox">
                                        <label class="custom-control-label font-weight-bold" style="cursor: pointer;" for="check-all">Pilih Semua</label>
                                    </div>
                                </div>
                                <?= form_close() ?>
                            </div>
                        </div>
                    </div>

                    <!-- KONTEN UTAMA -->
                    <div class="row" id="konten">
                        <?php if (count($listBank) == 0) : ?>
                            <div class="col-12 p-0">
                                <?php if ($id_filter == '') : ?>
                                    <div class="alert alert-warning border-warning shadow-sm" role="alert">
                                        <h6 class="font-weight-bold"><i class="fas fa-exclamation-triangle mr-2"></i> Perhatian</h6>
                                        <ul class="mb-0">
                                            <li>Silakan pilih <b>Filter</b> untuk menampilkan BANK SOAL.</li>
                                            <li>Memilih filter <b>SEMUA</b> mungkin akan memakan waktu <span class="text-danger text-bold">lebih lama</span>.</li>
                                        </ul>
                                    </div>
                                <?php else : ?>
                                    <div class="alert alert-info border-info shadow-sm" role="alert">
                                        <i class="fas fa-info-circle mr-2"></i> Belum ada BANK SOAL yang tersedia.
                                    </div>
                                <?php endif; ?>
                            </div>

                        <?php elseif ($mode == '1') : /* ===== MODE TABEL ===== */ ?>
                            <div class="table-responsive w-100">
                                <table class="w-100 table table-hover table-modern">
                                    <thead>
                                    <tr>
                                        <th class="text-center align-middle p-0" style="width: 50px;">No.</th>
                                        <th>Kode</th>
                                        <th>Mapel</th>
                                        <th>Kelas</th>
                                        <th class="text-center align-middle p-0"><span>Aksi</span></th>
                                        <th class="text-center align-middle p-0" style="width: 50px"><i class="fas fa-check-square"></i></th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    <?php
                                    $no = 1;
                                    foreach ($listBank as $bank) :
                                        list($warna, $locked) = $getStatus($bank);
                                        $disabled = $locked ? 'disabled' : '';
                                        $badges = '';
                                        foreach ($getKelasNames($bank) as $nk) {
                                            $badges .= '<span class="badge badge-pill badge-primary shadow-sm mr-1">' . html_escape($nk) . '</span> ';
                                        }
                                        ?>
                                        <tr>
                                            <td class="text-center align-middle font-weight-bold text-muted"><?= $no++ ?></td>
                                            <td class="align-middle">
                                                <i class="fas fa-circle text-sm mr-1 text-<?= $warna ?>"></i>
                                                <span class="font-weight-bold text-dark"><?= html_escape($bank->bank_kode) ?></span>
                                            </td>
                                            <td class="align-middle"><?= html_escape($bank->nama_mapel) ?></td>
                                            <td class="align-middle"><?= $badges ?></td>
                                            <td class="text-center w-auto">
                                                <div class="btn-group shadow-sm rounded">
                                                    <a href="<?= $locked ? 'javascript:void(0)' : base_url('cbtbanksoal/editBank?id_bank=' . $bank->id_bank . '&id_guru=' . $bank->id_guru) ?>"
                                                       class="btn btn-warning btn-sm <?= $disabled ?>"
                                                       data-toggle="tooltip" title="Edit Bank Soal"
                                                       style="<?= $locked ? 'cursor: not-allowed; opacity: 0.6;' : '' ?>">
                                                        <i class="fa fa-pencil-alt text-white"></i></a>
                                                    <button data-total="<?= $bank->total_soal ?>" data-id="<?= $bank->id_bank ?>" onclick="importSoal(this)"
                                                            type="button" class="btn btn-info btn-sm <?= $disabled ?>" <?= $disabled ?>
                                                            data-toggle="tooltip" title="Import Soal">
                                                        <i class="fas fa-upload"></i></button>
                                                    <a href="<?= base_url('cbtbanksoal/detail/' . $bank->id_bank) ?>"
                                                       class="btn btn-success btn-sm" data-toggle="tooltip" title="Detail/Buat Soal">
                                                        <i class="fas <?= $bank->total_soal == 0 ? 'fa-plus' : 'fa-eye' ?>"></i>
                                                    </a>
                                                    <button data-id="<?= $bank->id_bank ?>" data-mapel="<?= html_escape($bank->nama_mapel) ?>" data-level="<?= html_escape($bank->bank_level) ?>" data-essai="<?= $bank->tampil_esai ?>"
                                                            onclick="getSoal(this)" type="button" class="btn btn-primary btn-sm" data-toggle="tooltip" title="Download">
                                                        <i class="fas fa-download"></i>
                                                    </button>
                                                    <a href="<?= base_url('cbtkisikisi/index/' . $bank->id_bank) ?>"
                                                       class="btn btn-sm text-white" style="background:#6f42c1"
                                                       data-toggle="tooltip" title="Kisi-kisi">
                                                        <i class="fas fa-table"></i>
                                                    </a>
                                                </div>
                                            </td>
                                            <td class="text-center align-middle">
                                                <div class="custom-control custom-checkbox">
                                                    <input name="checked[]" value="<?= $bank->id_bank ?>" class="custom-control-input check-bank" id="check-<?= $bank->id_bank ?>" type="checkbox">
                                                    <label class="custom-control-label" for="check-<?= $bank->id_bank ?>"></label>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>

                        <?php else : /* ===== MODE KARTU ===== */
                            foreach ($listBank as $bank) :
                                list($warna, $locked) = $getStatus($bank);
                                $disabled = $locked ? 'disabled' : '';
                                $hdr = $warna == 'warning' ? 'bg-warning text-dark' : 'bg-' . $warna . ' text-white';
                                $kelasText = implode(', ', array_map('html_escape', $getKelasNames($bank)));
                                list($jmlText, $jmlClass) = $getJmlSoal($bank);
                                ?>
                                <div class="col-md-6 col-lg-4 mb-4">
                                    <div class="card h-100 bank-card">
                                        <div class="card-header border-bottom-0 <?= $hdr ?> d-flex justify-content-between align-items-center">
                                            <h5 class="card-title m-0 font-weight-bold"><?= html_escape($bank->bank_kode) ?></h5>
                                            <div class="card-tools d-flex align-items-center">
                                                <a href="<?= $locked ? 'javascript:void(0)' : base_url('cbtbanksoal/editBank?id_bank=' . $bank->id_bank . '&id_guru=' . $bank->id_guru) ?>"
                                                   class="btn btn-sm btn-light btn-modern mr-2 <?= $disabled ?>"
                                                   style="<?= $locked ? 'cursor: not-allowed; opacity: 0.7;' : '' ?>" data-toggle="tooltip" title="Edit">
                                                    <i class="fa fa-pencil-alt text-dark"></i>
                                                </a>
                                                <div class="custom-control custom-checkbox">
                                                    <input name="checked[]" value="<?= $bank->id_bank ?>" class="custom-control-input check-bank" id="card-check-<?= $bank->id_bank ?>" type="checkbox">
                                                    <label class="custom-control-label" for="card-check-<?= $bank->id_bank ?>"></label>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="card-body p-0">
                                            <ul class="list-group list-group-flush list-group-modern text-sm">
                                                <li class="list-group-item d-flex justify-content-between">
                                                    <span class="text-muted"><i class="fas fa-user-tie mr-2 w-15px"></i> Guru</span>
                                                    <span class="font-weight-bold text-dark text-right"><?= html_escape($bank->nama_guru) ?></span>
                                                </li>
                                                <li class="list-group-item d-flex justify-content-between bg-light">
                                                    <span class="text-muted"><i class="fas fa-book mr-2 w-15px"></i> Mapel</span>
                                                    <span class="font-weight-bold text-dark text-right"><?= html_escape($bank->nama_mapel) ?></span>
                                                </li>
                                                <li class="list-group-item d-flex justify-content-between">
                                                    <span class="text-muted"><i class="fas fa-chalkboard mr-2 w-15px"></i> Kelas</span>
                                                    <span class="font-weight-bold text-dark text-right"><?= $kelasText ?></span>
                                                </li>
                                                <li class="list-group-item d-flex justify-content-between bg-light">
                                                    <span class="text-muted"><i class="fas fa-list-ol mr-2 w-15px"></i> Jml Soal</span>
                                                    <span class="font-weight-bold <?= $jmlClass ?>"><?= $jmlText ?></span>
                                                </li>
                                                <li class="list-group-item d-flex justify-content-between">
                                                    <span class="text-muted"><i class="far fa-calendar-alt mr-2 w-15px"></i> Dibuat</span>
                                                    <span class="font-weight-bold text-dark text-right"><?= singkat_tanggal(date('d M Y - H:i', strtotime($bank->date))) ?></span>
                                                </li>
                                                <li class="list-group-item d-flex justify-content-between bg-light">
                                                    <span class="text-muted"><i class="fas fa-toggle-on mr-2 w-15px"></i> Status</span>
                                                    <span class="font-weight-bold text-dark text-right"><?= ($bank->status === '0') ? 'Non Aktif' : 'Aktif' ?></span>
                                                </li>
                                            </ul>
                                        </div>
                                        <div class="card-footer bg-white border-top-0 pt-0 pb-3 px-3">
                                            <div class="d-flex gap-2 mb-2">
                                                <button data-total="<?= $bank->total_soal ?>" data-id="<?= $bank->id_bank ?>" onclick="importSoal(this)"
                                                        type="button" class="btn btn-warning btn-sm w-50 btn-modern mt-0 <?= $disabled ?>" <?= $disabled ?>>
                                                    <i class="fas fa-upload"></i> Import
                                                </button>
                                                <a href="<?= base_url('cbtbanksoal/detail/' . $bank->id_bank) ?>" class="btn btn-success btn-sm w-50 btn-modern mt-0 ml-2">
                                                    <?php if ($bank->total_soal == 0) : ?>
                                                        <i class="fas fa-plus"></i> Buat
                                                    <?php else : ?>
                                                        <i class="fas fa-eye"></i> Detail
                                                    <?php endif; ?>
                                                </a>
                                            </div>
                                            <button data-id="<?= $bank->id_bank ?>" data-mapel="<?= html_escape($bank->nama_mapel) ?>" data-level="<?= html_escape($bank->bank_level) ?>" data-essai="<?= $bank->tampil_esai ?>"
                                                    onclick="getSoal(this)" type="button" class="btn btn-outline-primary btn-sm w-100 btn-modern">
                                                <i class="fas fa-file-download mr-1"></i> Download Ujian Kertas
                                            </button>
                                            <a href="<?= base_url('cbtkisikisi/index/' . $bank->id_bank) ?>"
                                               class="btn btn-sm w-100 btn-modern mt-2 text-white" style="background:#6f42c1">
                                                <i class="fas fa-table mr-1"></i> Kisi-kisi
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach;
                        endif; ?>
                    </div>
                </div>
            </div>

            <!-- Area cetak soal (tersembunyi, diisi saat tombol Download diklik) -->
            <div id="for-siswa" class="d-none" style="width: 100%">
                <table id="table-header-print" style="width: 100%">
                    <tr>
                        <td>
                            <img id="prev-logo-kiri-print" src="<?= base_url() . $setting->logo_kiri ?>" width="80px" height="80px">
                        </td>
                        <td class="text-center" style="text-align: center;">
                            <div class="text-center" id="jenis-ujian" style="line-height: 1.1; font-family: 'Times New Roman'; font-size: 16pt"></div>
                            <div class="text-center" style="line-height: 1.1; font-family: 'Times New Roman'; font-size: 14pt">
                                <b><?= $setting->sekolah ?></b>
                            </div>
                            <div class="text-center" style="line-height: 1.2; font-family: 'Times New Roman'; font-size: 13pt">
                                <b>KECAMATAN <?= strtoupper($setting->kecamatan ?? '') . ' KABUPATEN ' . strtoupper($setting->kota ?? '') ?></b>
                            </div>
                            <div class="text-center" style="line-height: 1.2; font-family: 'Times New Roman'; font-size: 12pt">
                                <b>TAHUN PELAJARAN: <?= strtoupper($tp_active->tahun ?? '') . ' SEMESTER ' . strtoupper($smt_active->smt ?? '') ?></b>
                            </div>
                        </td>
                        <td>
                            <img id="prev-logo-kanan-print" src="<?= base_url() . $setting->logo_kanan ?>" width="80px" height="80px">
                        </td>
                    </tr>
                </table>
                <hr style="border: 1px solid; margin-bottom: 6px; margin-top: 0px">
                <br>
                <p><b>I. Soal Pilihan Ganda</b></p>
                <ol id="list-pg"></ol>
                <p>&nbsp;</p>
                <p><b>II. Soal Pilihan Ganda Kompleks</b></p>
                <ol id="list-pg2"></ol>
                <p>&nbsp;</p>
                <p><b>III. Soal Menjodohkan</b></p>
                <ol id="list-jodohkan"></ol>
                <p>&nbsp;</p>
                <p><b>IV. Soal Isian Singkat</b></p>
                <ol id="list-isian"></ol>
                <p>&nbsp;</p>
                <p><b>V. Soal Uraian / Essai</b></p>
                <ol id="list-essai"></ol>
                <table id="jawaban-soal-siswa"></table>
            </div>

        </div>
    </section>
</div>

<!-- Modal Copy Bank Soal: isinya dimuat lewat AJAX saat pertama kali dibuka -->
<div class="modal fade" id="openAllBankSoal" tabindex="-1" role="dialog" aria-labelledby="openBankSoalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-primary text-white">
                <?php
                if ($id_filter == '1') {
                    $title = 'Bank Soal (' . ($gurus[$id_guru] ?? '') . ')';
                } elseif ($id_filter == '2') {
                    $title = 'Bank Soal (' . ($mapels[$id_mapel] ?? '') . ')';
                } elseif ($id_filter == '3') {
                    $title = 'Bank Soal Kelas ' . ($levels[$id_level] ?? '');
                } else {
                    $title = 'Semua Bank Soal';
                }
                ?>
                <h5 class="modal-title" id="openBankSoalLabel"><?= html_escape($title) ?></h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body" id="copy-body">
                <div class="text-center text-muted py-4">
                    <i class="fas fa-spinner fa-spin"></i> Memuat daftar bank soal...
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-modern" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<script type="text/javascript" src="<?= base_url() ?>/assets/app/js/FileSaver.min.js"></script>
<script type="text/javascript" src="<?= base_url() ?>/assets/app/js/jquery.wordexport.js"></script>
<script type="text/javascript" src="<?= base_url() ?>/assets/app/js/html-docx.js"></script>
<script src="<?= base_url() ?>/assets/app/js/convert-area.js"></script>
<!-- katex.css sudah dimuat di _header.php; katex.min.css tidak ada di server (menyebabkan redirect ke dashboard) -->
<script>var _amdDefine = window.define; window.define = undefined; /* supaya KaTeX membuat window.katex, bukan modul AMD */</script>
<script src="<?= base_url() ?>/assets/plugins/katex/katex.min.js"></script>
<script>window.define = _amdDefine;</script>
<script src="<?= base_url() ?>/assets/app/js/math-render.js"></script>

<script>
    var idFilter = '<?= $id_filter ?>';
    var idMapel = '<?= $id_mapel ?>';
    var idLevel = '<?= $id_level ?>';
    var idGuru = '<?= $id_guru ?>';
    var mode = '<?= $mode ?>';
    var copyLoaded = false;

    $(document).ready(function () {
        ajaxcsrf();

        // Filter kosong -> langsung arahkan (guru ke bank miliknya, admin ke "Semua")
        if (idFilter == '') {
            window.location.href = '<?= $redirectUrl ?>';
            return;
        }

        var count = $('#konten .check-bank').length;
        var opsiFilter = $('#filter');
        var opsiGuru = $('#guru');
        var opsiMapel = $('#mapel');
        var opsiLevel = $('#level');

        opsiFilter.select2();
        opsiGuru.select2();
        opsiMapel.select2();
        opsiLevel.select2();

        opsiFilter.prepend("<option value='' " + (idFilter == '' ? 'selected' : '') + " disabled='disabled'>Filter berdasarkan:</option>");
        opsiMapel.prepend("<option value='' " + (idMapel == '' ? 'selected' : '') + " disabled='disabled'>Pilih mapel:</option>");
        opsiLevel.prepend("<option value='' " + (idLevel == '' ? 'selected' : '') + " disabled='disabled'>Pilih level:</option>");

        function onChangeFilter(type) {
            $('#select-guru').toggleClass('d-none', type != '1');
            $('#select-mapel').toggleClass('d-none', type != '2');
            $('#select-level').toggleClass('d-none', type != '3');
        }

        opsiFilter.on('change', function () {
            var type = $(this).val();
            if (type == '0' && idFilter != '0') {
                window.location.href = base_url + 'cbtbanksoal?type=0&mode=' + mode;
            } else {
                onChangeFilter(type);
            }
        });

        $('.sel').on('change', function () {
            var id = $(this).val();
            window.location.href = base_url + 'cbtbanksoal?id=' + id + '&type=' + opsiFilter.val() + '&mode=' + mode;
        });

        onChangeFilter(opsiFilter.val());

        // ---------- Modal Copy: muat sekali saat pertama dibuka ----------
        $('#openAllBankSoal').on('show.bs.modal', function () {
            if (copyLoaded) return;
            $.ajax({
                url: base_url + 'cbtbanksoal/copyList',
                type: 'GET',
                data: {type: idFilter, id: (idFilter == '1' ? idGuru : (idFilter == '2' ? idMapel : idLevel))},
                dataType: 'html',
                success: function (html) {
                    $('#copy-body').html(html);
                    copyLoaded = true;
                },
                error: function () {
                    $('#copy-body').html('<div class="alert alert-danger">Gagal memuat daftar. Tutup lalu buka kembali.</div>');
                }
            });
        });

        // ---------- Pilih / hapus banyak ----------
        var checked = [];

        function findChecked() {
            checked = [];
            $('#konten .check-bank:checked').each(function () {
                checked.push($(this).val());
            });
            $('#check-all').prop('checked', checked.length == count && count > 0);
            $('#submit-hapus').attr('disabled', checked.length == 0);
        }

        $('#konten').on('change', '.check-bank', findChecked);

        $('#check-all').on('click', function () {
            if (count > 0) {
                $('.check-bank').prop('checked', this.checked);
                findChecked();
            }
        });

        $('#hapus_semua').on('submit', function (e) {
            e.stopPropagation();
            e.preventDefault();
            e.stopImmediatePropagation();

            var dataPost = $(this).serialize() + "&ids=" + JSON.stringify(checked);
            if (checked.length == 0) {
                swal.fire({title: "", text: "Pilih Bank Soal yang akan dihapus", icon: "warning"});
                return;
            }

            swal.fire({
                title: "Anda yakin?",
                text: "Semua Bank Soal yang dipilih akan dihapus!",
                icon: "warning",
                showCancelButton: true,
                confirmButtonColor: "#3085d6",
                cancelButtonColor: "#d33",
                confirmButtonText: "Hapus!"
            }).then(result => {
                if (result.value) {
                    showLoading();
                    $.ajax({
                        url: base_url + 'cbtbanksoal/deleteallbank',
                        type: "POST",
                        data: dataPost,
                        success: function (respon) {
                            if (respon.status) {
                                swal.fire({title: "Berhasil", text: "Semua Bank soal berhasil dihapus", icon: "success"})
                                    .then(r => { if (r.value) window.location.reload(); });
                            } else {
                                swal.fire({title: "Gagal", text: "Tidak bisa menghapus, " + respon.message, icon: "error"});
                            }
                        },
                        error: ajaxError
                    });
                }
            });
        });
    });

    // ---------- Helper umum ----------
    function showLoading() {
        swal.fire({
            text: "Silahkan tunggu....",
            button: false,
            closeOnClickOutside: false,
            closeOnEsc: false,
            allowEscapeKey: false,
            allowOutsideClick: false,
            onOpen: () => { swal.showLoading(); }
        });
    }

    function ajaxError(xhr) {
        var msg = 'Terjadi kesalahan (' + xhr.status + ')';
        try { msg = JSON.parse(xhr.responseText).Message || msg; } catch (e) {}
        swal.fire({title: "Error", text: msg, icon: "error"});
    }

    // ---------- Download soal (Word) ----------
    function getSoal(e) {
        var id = $(e).data('id');
        var level = $(e).data('level');
        var mapel = $(e).data('mapel');
        $.ajax({
            url: base_url + 'cbtbanksoal/getsoalsiswa/' + id,
            type: "GET",
            success: function (respon) {
                if (respon.soal.length > 0) {
                    var pg1 = '', pg2 = '', jodoh = '', isian = '', essais = '';

                    var jwbnPgSiswa = '<tr><td colspan="3" class="pt-2">Jawaban Pilihan Ganda</td></tr>';
                    var jwbnPg2Siswa = '<tr><td colspan="3" class="pt-2">Jawaban Pilihan Ganda Kompleks</td></tr>';
                    var jwbnJodohkanSiswa = '<tr><td colspan="3">Jawaban Menjodohkan</td></tr>';
                    var jwbnIsianSiswa = '<tr><td colspan="3">Jawaban Isian Singkat</td></tr>';
                    var jwbnEssaiSiswa = '<tr><td colspan="3">Jawaban Uraian</td></tr>';

                    $.each(respon.soal, function (i, v) {
                        if (v.jenis == '1') {
                            jwbnPgSiswa += '<tr><td class="align-top" style="width: 30px"><b>' + v.nomor_soal + '.</b><td><td>' + v.jawaban + '<td></tr>';
                            pg1 += '<li style="margin-bottom: 12px">' + v.soal +
                                '<ol type="a">' +
                                '<li>' + v.opsi_a + '</li>' +
                                '<li>' + v.opsi_b + '</li>' +
                                '<li>' + v.opsi_c + '</li>' +
                                '<li>' + v.opsi_d + '</li>';
                            if ('<?= $setting->jenjang ?>' === '3') {
                                pg1 += '<li>' + v.opsi_e + '</li>';
                            }
                            pg1 += '</ol></li>';

                        } else if (v.jenis == '2') {
                            jwbnPg2Siswa += '<tr><td class="align-top" style="width: 30px"><b>' + v.nomor_soal + '.</b><td><td>' + v.jawaban + '<td></tr>';
                            pg2 += '<li style="padding-bottom: 12px">' + v.soal + '<ol type="a">';
                            $.each(v.opsi_a, function (abjad, opsi) {
                                pg2 += '<li>' + opsi + '</li>';
                            });
                            pg2 += '</ol></li>';

                        } else if (v.jenis == '3') {
                            var jawaban = '<table class="mb-3" style="width:100%; border: 1px solid black; border-collapse: collapse; border-spacing: 0;">';
                            $.each(v.jawaban.jawaban, function (i, kolom) {
                                var bgkol = i === 0 ? 'lightgrey' : 'white';
                                jawaban += '<tr style="background: ' + bgkol + '">';
                                $.each(kolom, function (row, td) {
                                    var val = td === "1" ? "✔" : (td === "0" || td === "#" ? "" : td);
                                    var bg = row === 0 ? ' background: lightgrey;' : '';
                                    jawaban += '<td style="border: 1px solid black;border-collapse: collapse; text-align: center;' + bg + '">' + val + '</td>';
                                });
                                jawaban += '</tr>';
                            });
                            jawaban += '</table>';
                            jwbnJodohkanSiswa += '<tr><td class="align-top" style="width: 30px"><b>' + v.nomor_soal + '.</b><td><td>' + jawaban + '<td></tr>';

                            jodoh += '<li style="padding-bottom: 12px">' + v.soal +
                                '<table style="width:100%; border: 1px solid black; border-collapse: collapse; border-spacing: 0;">';
                            $.each(v.jawaban.jawaban, function (i, kolom) {
                                var bgkol = i === 0 ? 'lightgrey' : 'white';
                                jodoh += '<tr style="background: ' + bgkol + '">';
                                $.each(kolom, function (row, td) {
                                    var val = td === "0" || td === "1" || td === "#" ? "" : td;
                                    var bg = row === 0 ? ' background: lightgrey;' : '';
                                    jodoh += '<td style="border: 1px solid black;border-collapse: collapse; text-align: center;' + bg + '">' + val + '</td>';
                                });
                                jodoh += '</tr>';
                            });
                            jodoh += '</table></li>';

                        } else if (v.jenis == '4') {
                            jwbnIsianSiswa += '<tr><td class="align-top" style="width: 30px"><b>' + v.nomor_soal + '.</b><td><td>' + v.jawaban + '<td></tr>';
                            isian += '<li style="padding-bottom: 12px; display: flex; align-items: baseline;">' +
                                '<span style="margin-right: 12px; padding: 0;">' + v.soal + '</span>' +
                                '<span style="flex: 1; overflow: hidden; margin: 0; padding: 0;">.............' +
                                '......................................</span></li>';

                        } else if (v.jenis == '5') {
                            jwbnEssaiSiswa += '<tr><td class="align-top" style="width: 30px"><b>' + v.nomor_soal + '.</b><td><td>' + v.jawaban + '<td></tr>';
                            var titik = '.............................................................................';
                            essais += '<li style="padding-bottom: 24px;"><section style="display: flex; align-items: baseline; margin-bottom: 8px">' +
                                '<span style="margin-right: 12px; padding: 0;">' + v.soal + '</span>' +
                                '<span style="flex: 1; overflow: hidden;">.............' + titik + titik + titik + '</span></section>';
                            for (var j = 0; j < 5; j++) {
                                essais += '<section style="display: flex; align-items: baseline; margin-bottom: 8px">' +
                                    '<span style="flex: 1; overflow: hidden;">.............' + titik + titik + titik + '.......................</span></section>';
                            }
                            essais += '</li>';
                        }
                    });

                    $('#list-pg').html(pg1);
                    $('#list-pg2').html(pg2);
                    $('#list-jodohkan').html(jodoh);
                    $('#list-isian').html(isian);
                    $('#list-essai').html(essais);

                    $('#jawaban-soal-siswa').html(jwbnPgSiswa + jwbnPg2Siswa + jwbnJodohkanSiswa + jwbnIsianSiswa + jwbnEssaiSiswa);

                    $('#list-essai p').css({padding: 0, margin: 0});

                    $('#for-siswa img').each(function () {
                        var curSrc = $(this).attr('src');
                        if (curSrc.indexOf("http") === -1 && curSrc.indexOf("data:image") === -1) {
                            $(this).attr('src', base_url + curSrc);
                        } else if (curSrc.indexOf(base_url) === -1) {
                            var pathUpload = 'uploads';
                            var forReplace = curSrc.split(pathUpload);
                            $(this).attr('src', base_url + pathUpload + forReplace[1]);
                        }
                    });

                    setTimeout(function () {
                        $("#for-siswa").wordExport('Soal ' + mapel + ' Kls ' + level);
                    }, 500);

                } else {
                    swal.fire({title: "Gagal", text: "Tidak bisa mendownload soal", icon: "error"});
                }
            },
            error: ajaxError
        });
    }

    function exportWord(mapel, level) {
        var contentDocument = $('#for-siswa').convertToHtmlFile('ekspor', '');
        var content = '<!DOCTYPE html>' + contentDocument.documentElement.outerHTML;
        var converted = htmlDocx.asBlob(content, {
            orientation: 'portrait',
            size: 'A4',
            margins: {top: 700, bottom: 700, left: 700, right: 700}
        });
        saveAs(converted, 'Soal ' + mapel + ' Kls ' + level + '.docx');
    }

    function importSoal(btn) {
        var idBank = $(btn).data('id');
        var total = $(btn).data('total');
        if (total > 0) {
            swal.fire({
                title: "Import Soal?",
                html: "Soal sudah ada, mengimport soal baru akan menghapus soal terdahulu.<br>Lanjutkan import soal?",
                icon: "warning",
                showCancelButton: true,
                confirmButtonColor: "#3085d6",
                cancelButtonColor: "#d33",
                confirmButtonText: "Lanjut"
            }).then(result => {
                if (result.value) {
                    window.location.href = base_url + 'cbtbanksoal/importsoal/' + idBank;
                }
            });
        } else {
            window.location.href = base_url + 'cbtbanksoal/importsoal/' + idBank;
        }
    }

    function hapus(id) {
        swal.fire({
            title: "Anda yakin?",
            text: "Bank Soal akan dihapus!",
            icon: "warning",
            showCancelButton: true,
            confirmButtonColor: "#3085d6",
            cancelButtonColor: "#d33",
            confirmButtonText: "Hapus!"
        }).then(result => {
            if (result.value) {
                showLoading();
                $.ajax({
                    url: base_url + 'cbtbanksoal/deleteBank?id_bank=' + id,
                    type: "GET",
                    success: function (respon) {
                        if (respon.status) {
                            swal.fire({title: "Berhasil", text: "Bank soal berhasil dihapus", icon: "success"})
                                .then(r => { if (r.value) window.location.reload(); });
                        } else {
                            swal.fire({title: "Gagal", text: "Tidak bisa menghapus, " + respon.message, icon: "error"});
                        }
                    },
                    error: ajaxError
                });
            }
        });
    }

    // Dipanggil dari tombol di dalam modal Copy (hasil AJAX)
    function copy(id) {
        swal.fire({
            title: "Copi Bank Soal?",
            text: " Bank Soal ini akan dicopy",
            icon: "info",
            showCancelButton: true,
            confirmButtonColor: "#3085d6",
            cancelButtonColor: "#d33",
            confirmButtonText: "Copy"
        }).then(result => {
            if (result.value) {
                showLoading();
                $.ajax({
                    url: base_url + 'cbtbanksoal/copybanksoal/' + id,
                    type: "GET",
                    success: function (respon) {
                        if (respon) {
                            swal.fire({title: "Berhasil", text: "Bank Soal berhasil dicopy", icon: "success"})
                                .then(r => { if (r.value) window.location.reload(); });
                        } else {
                            swal.fire({title: "Gagal", text: "Tidak bisa mengcopy materi", icon: "error"});
                        }
                    },
                    error: ajaxError
                });
            }
        });
    }
</script>