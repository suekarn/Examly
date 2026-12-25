<?php
/**
 * Created by IntelliJ IDEA.
 * User: AbangAzmi
 * Date: 21/10/2020
 * Time: 17:56
 */
usort($list, function ($a, $b) {
    return $b['tgl'] <=> $a['tgl'];
});
$total_backup = count($list);
$terakhir = $total_backup > 0 ? buat_tanggal(date('D, d M Y H:i', $list[0]['tgl'])) : '-';
?>
<style>
    /* ===== Halaman Backup & Restore (scoped: .db-page) ===== */
    .content-wrapper.db-page { background: #f3f5fb !important; }
    .db-page .hero {
        position: relative; overflow: hidden; border-radius: 18px; padding: 28px 32px; color: #fff;
        background: linear-gradient(135deg, #0ea5e9 0%, #4f46e5 60%, #7c3aed 120%);
        box-shadow: 0 14px 34px rgba(14, 165, 233, .28); margin-bottom: 24px;
    }
    .db-page .hero:before, .db-page .hero:after {
        content: ""; position: absolute; border-radius: 50%; background: rgba(255, 255, 255, .10);
    }
    .db-page .hero:before { width: 220px; height: 220px; right: -60px; top: -90px; }
    .db-page .hero:after { width: 140px; height: 140px; right: 130px; bottom: -80px; }
    .db-page .hero h1 { font-size: 1.6rem; font-weight: 700; margin: 0 0 4px; position: relative; z-index: 1; }
    .db-page .hero p { margin: 0; opacity: .9; position: relative; z-index: 1; }

    .db-page .stat {
        background: #fff; border-radius: 16px; padding: 18px 20px; display: flex; align-items: center;
        box-shadow: 0 4px 18px rgba(30, 41, 59, .07); margin-bottom: 22px; height: calc(100% - 22px);
    }
    .db-page .stat .ico {
        width: 48px; height: 48px; border-radius: 14px; color: #fff; display: flex; align-items: center;
        justify-content: center; font-size: 1.15rem; margin-right: 16px; flex-shrink: 0;
    }
    .db-page .ico-a { background: linear-gradient(135deg, #6366f1, #8b5cf6); }
    .db-page .ico-b { background: linear-gradient(135deg, #10b981, #14b8a6); }
    .db-page .stat small { color: #94a3b8; font-weight: 600; text-transform: uppercase; letter-spacing: .5px; font-size: .7rem; }
    .db-page .stat .val { font-size: 1.2rem; font-weight: 700; color: #1e293b; line-height: 1.25; }

    .db-page .sec-card {
        background: #fff; border: 0; border-radius: 16px; margin-bottom: 22px;
        box-shadow: 0 4px 18px rgba(30, 41, 59, .07); overflow: hidden;
    }
    .db-page .sec-head { display: flex; align-items: center; padding: 16px 22px; border-bottom: 1px solid #eef0f6; }
    .db-page .sec-head h5 { margin: 0; font-size: 1.02rem; font-weight: 700; color: #1e293b; }
    .db-page .sec-head small { color: #94a3b8; }
    .db-page .sec-icon {
        width: 40px; height: 40px; border-radius: 12px; display: flex; align-items: center; justify-content: center;
        color: #fff; margin-right: 14px; flex-shrink: 0;
    }
    .db-page .sec-body { padding: 22px; }

    .db-page .btn-backup {
        border: 0; border-radius: 14px; padding: 13px 28px; font-weight: 700; color: #fff; letter-spacing: .3px;
        background: linear-gradient(135deg, #4f46e5, #7c3aed); box-shadow: 0 10px 24px rgba(79, 70, 229, .35); transition: .2s;
    }
    .db-page .btn-backup:hover { transform: translateY(-2px); color: #fff; box-shadow: 0 14px 28px rgba(79, 70, 229, .45); }
    .db-page .progress { height: 30px !important; border-radius: 999px; background: #eef0f6; margin-top: 18px; overflow: hidden; }
    .db-page .progress-bar { background: linear-gradient(90deg, #10b981, #06b6d4); font-weight: 600; }

    .db-page .note {
        display: flex; background: #fffbeb; border: 1px solid #fde68a; color: #92400e; border-radius: 12px;
        padding: 12px 16px; margin-top: 16px; font-size: .88rem;
    }
    .db-page .note i { margin-right: 10px; margin-top: 3px; }
    .db-page .note p { margin: 0; }

    .db-page table.tbl { border-collapse: separate; border-spacing: 0; width: 100%; }
    .db-page table.tbl thead th {
        background: #f8fafc; color: #64748b; font-size: .75rem; text-transform: uppercase; letter-spacing: .5px;
        border: 0; border-bottom: 2px solid #e2e8f0; padding: 14px 12px; text-align: center; vertical-align: middle;
    }
    .db-page table.tbl tbody td {
        border: 0; border-bottom: 1px solid #f1f3f9; padding: 14px 12px; vertical-align: middle; text-align: center; color: #334155;
    }
    .db-page table.tbl tbody tr:hover { background: #f8f9ff; }
    .db-page .fname { font-weight: 600; color: #1e293b; word-break: break-all; }
    .db-page .fname i { color: #6366f1; margin-right: 8px; }
    .db-page .size-badge { background: #eef2ff; color: #4f46e5; border-radius: 999px; padding: 4px 12px; font-weight: 600; font-size: .8rem; }
    .db-page .btn-act {
        border: 0; border-radius: 9px; padding: 6px 14px; font-weight: 600; font-size: .8rem; color: #fff; transition: .2s;
    }
    .db-page .btn-act:hover { transform: translateY(-1px); color: #fff; }
    .db-page .btn-dl { background: linear-gradient(135deg, #f59e0b, #f97316); }
    .db-page .btn-del { background: linear-gradient(135deg, #ef4444, #dc2626); }
    .db-page .empty { text-align: center; padding: 36px 10px; color: #94a3b8; }
    .db-page .empty i { font-size: 2.6rem; margin-bottom: 10px; display: block; color: #cbd5e1; }

    @media (max-width: 767px) {
        .db-page .hero { padding: 22px 20px; }
        .db-page .btn-backup { width: 100%; }
        .db-page .sec-body { padding: 16px; }
    }
</style>

<div class="content-wrapper db-page pt-4">
    <section class="content">
        <div class="container-fluid">

            <!-- Banner -->
            <div class="hero">
                <h1><i class="fa fa-database mr-2"></i><?= $judul ?></h1>
                <p>Amankan seluruh data dan file aplikasi. Unduh cadangan secara berkala.</p>
            </div>

            <!-- Ringkasan -->
            <div class="row">
                <div class="col-md-6">
                    <div class="stat">
                        <div class="ico ico-a"><i class="fa fa-archive"></i></div>
                        <div>
                            <small>Total Backup</small>
                            <div class="val"><?= $total_backup ?> file</div>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="stat">
                        <div class="ico ico-b"><i class="fa fa-clock"></i></div>
                        <div>
                            <small>Backup Terakhir</small>
                            <div class="val"><?= $terakhir ?></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Proses backup -->
            <div class="sec-card">
                <div class="sec-head">
                    <div class="sec-icon" style="background:linear-gradient(135deg,#6366f1,#8b5cf6)"><i class="fa fa-cloud-upload-alt"></i></div>
                    <div>
                        <h5><?= $subjudul ?></h5>
                        <small>Cadangkan database dan semua file data</small>
                    </div>
                </div>
                <div class="sec-body">
                    <button class="btn btn-backup" onclick="processBackup()">
                        <i class="fa fa-shield-alt mr-2"></i>BACKUP SEMUA DATA
                    </button>
                    <div class="progress">
                        <div class="progress-bar progress-bar-striped progress-bar-animated" role="progressbar"
                             aria-valuenow="0" aria-valuemin="0" aria-valuemax="100" style="width:0%; height: 30px">
                        </div>
                    </div>
                    <div class="note">
                        <i class="fa fa-exclamation-triangle"></i>
                        <p>Jangan merefresh/menutup halaman ini atau ke halaman lain selama proses backup berlangsung.
                            <br>Jika backup gagal, gunakan cpanel untuk membackup file dan database.</p>
                    </div>
                </div>
            </div>

            <!-- Riwayat -->
            <div class="sec-card">
                <div class="sec-head">
                    <div class="sec-icon" style="background:linear-gradient(135deg,#06b6d4,#3b82f6)"><i class="fa fa-history"></i></div>
                    <div>
                        <h5>Riwayat Backup</h5>
                        <small>Daftar cadangan yang tersimpan di server</small>
                    </div>
                </div>
                <div class="sec-body">
                    <?= form_open('', array('id' => 'edittp')) ?>
                    <div class="table-responsive">
                        <table id="database" class="table tbl">
                            <thead>
                            <tr>
                                <th width="50">No.</th>
                                <th>Database/File</th>
                                <th>Size</th>
                                <th>Tanggal Backup</th>
                                <th>Aksi</th>
                            </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($list as $key => $value) : ?>
                                <tr>
                                    <td><?= ($key + 1) ?></td>
                                    <td class="fname">
                                        <i class="fa fa-file-archive"></i><?= $value['nama'] . '.' . $value['type'] ?>
                                    </td>
                                    <td><span class="size-badge"><?= $value['size'] ?></span></td>
                                    <td><?= buat_tanggal(date('D, d M Y H:i', $value['tgl'])) ?></td>
                                    <td>
                                        <a href="<?= base_url('./backups/' . $value['src']) ?>"
                                           download="<?= $value['src'] ?>" type="button"
                                           class="btn btn-act btn-dl btn-download"><i class="fa fa-download mr-1"></i>Download</a>
                                        <button onclick="hapus('<?= $value['src'] ?>')" type="button"
                                                class="btn btn-act btn-del btn-hapus"><i class="fa fa-trash mr-1"></i>Hapus
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php if ($total_backup == 0) : ?>
                        <div class="empty">
                            <i class="fa fa-folder-open"></i>
                            Belum ada backup. Klik <b>BACKUP SEMUA DATA</b> untuk membuat yang pertama.
                        </div>
                    <?php endif; ?>
                    <?= form_close() ?>
                </div>
            </div>

        </div>
    </section>
</div>

<script>

    function updateProgress(count, message) {
        var progress = $('.progress-bar');

        progress.attr('aria-valuenow', count);
        progress.attr('style', 'width:' + Number(count) + '%');
        progress.text(count + '%  ' + message);
    }

    function processBackup() {
        swal.fire({
            title: "Backup database dan file sedang berjalan",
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

        updateProgress(5, ' ');
        $.ajax({
            type: "GET",
            url: base_url + 'dbmanager/backupdb',
            success: function (response) {
                console.log(response);
                updateProgress(50, response.message);
                backupData();
            }
        });
    }

    function backupData() {
        $.ajax({
            type: "GET",
            url: base_url + 'dbmanager/backupdata',
            success: function (response) {
                console.log(response);
                updateProgress(100, response.message);
                swal.fire({
                    title: "Berhasil",
                    text: "Semua file data berhasil dibackup",
                    icon: "success"
                }).then(result => {
                    if (result.value) {
                        window.location.href = base_url + 'dbmanager';
                    }
                })
            }
        });
    }

    function hapus(src) {
        swal.fire({
            title: "Anda yakin?",
            html: "File <b>" + src + "</b> akan dihapus!",
            icon: "warning",
            showCancelButton: true,
            confirmButtonColor: "#3085d6",
            cancelButtonColor: "#d33",
            confirmButtonText: "Hapus!"
        }).then(result => {
            if (result.value) {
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
                    url: base_url + 'dbmanager/hapusbackup/' + src,
                    type: "GET",
                    success: function (respon) {
                        console.log(respon);
                        if (respon.status) {
                            swal.fire({
                                title: "Berhasil",
                                text: respon.message,
                                icon: "success"
                            }).then(result => {
                                if (result.value) {
                                    window.location.href = base_url + 'dbmanager';
                                }
                            })
                        } else {
                            swal.fire({
                                title: "Gagal",
                                text: respon.message,
                                icon: "error"
                            });
                        }
                    },
                    error: function (xhr, status, error) {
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
        })
    }

    $(document).ready(function () {
    });

</script>