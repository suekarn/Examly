<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<style>
.spj-btn{background:#0f766e;border-color:#0f766e;color:#fff}
.spj-btn:hover{background:#115e59;color:#fff}
.spj-head{background:linear-gradient(120deg,#0f766e,#14b8a6);color:#fff}
.spj-table th{color:#0f766e}
</style>
<div class="content-wrapper">
    <section class="content-header"><div class="container-fluid"><h1><?= $judul ?? 'Sinkron Nilai PJOK' ?></h1></div></section>
    <section class="content"><div class="container-fluid">
        <?php if ($error) : ?><div class="alert alert-danger"><?= html_escape($error) ?></div><?php endif; ?>
        <?php if ($hasil && isset($hasil['error'])) : ?>
            <div class="alert alert-danger"><?= html_escape($hasil['error']) ?></div>
        <?php elseif ($hasil) : ?>
            <div class="alert alert-success"><b><?= (int) $hasil['tersimpan'] ?> nilai tersimpan</b> (semester <?= html_escape($hasil['semester']) ?>)
                <?php if (!empty($hasil['tidak_cocok'])) : ?><br>Tidak cocok: <?= html_escape(implode(', ', $hasil['tidak_cocok'])) ?><?php endif; ?></div>
        <?php endif; ?>

        <div class="card my-shadow">
            <div class="card-header spj-head"><h3 class="card-title">Pilih nilai yang akan dikirim</h3></div>
            <div class="card-body">
                <form method="get" action="<?= base_url('sinkronpjok') ?>"><div class="row">
                    <?php foreach ($pilihan as $nama => list($label, $isi, $dipilih)) : ?>
                        <div class="col-md-4 form-group"><label><?= $label ?></label>
                            <select class="form-control" name="<?= $nama ?>" onchange="this.form.submit()">
                                <?php foreach ($isi as $v => $teks) : ?>
                                    <option value="<?= html_escape($v) ?>" <?= (string) $v === (string) $dipilih ? 'selected' : '' ?>><?= html_escape($teks) ?></option>
                                <?php endforeach; ?>
                            </select></div>
                    <?php endforeach; ?>
                </div></form>
            </div>
        </div>

        <div class="card my-shadow mb-4">
            <div class="card-header"><h3 class="card-title">Daftar nilai (<?= count($nilai) ?> siswa)</h3></div>
            <div class="card-body table-responsive">
                <table class="table table-striped spj-table">
                    <tr><th>No</th><th>Nama Siswa</th><th class="text-center">Nilai</th></tr>
                    <?php foreach ($nilai as $i => $d) : ?>
                        <tr><td><?= $i + 1 ?></td><td><?= html_escape($d['nama']) ?></td><td class="text-center"><?= $d['nilai'] ?></td></tr>
                    <?php endforeach; ?>
                    <?php if (!$nilai) : ?><tr><td colspan="3" class="text-center text-muted">Pilih ujian PAS/PAT untuk menampilkan nilai.</td></tr><?php endif; ?>
                </table>
                <?php if ($nilai && $term) : ?>
                    <form method="post">
                        <input type="hidden" name="<?= $this->security->get_csrf_token_name() ?>" value="<?= $this->security->get_csrf_hash() ?>">
                        <button class="btn spj-btn">Kirim ke PJOK</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div></section>
</div>
