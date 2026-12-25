<?php
/*
 * application/views/cbt/banksoal/copylist.php
 * Potongan HTML isi modal "Copy Bank Soal" (dimuat via AJAX dari Cbtbanksoal::copyList).
 * Variabel: $tp, $smt, $banks
 */
$allBanks = [];
foreach ((array)$tp as $thn) {
    foreach ((array)$smt as $sem) {
        if (isset($banks[$thn->id_tp][$sem->id_smt]) && count($banks[$thn->id_tp][$sem->id_smt]) > 0) {
            $allBanks[] = [
                'tahun' => $thn->tahun . ' SMT ' . $sem->smt,
                'banks' => $banks[$thn->id_tp][$sem->id_smt]
            ];
        }
    }
}
usort($allBanks, function ($a, $b) {
    return $b['tahun'] <=> $a['tahun'];
});
?>
<?php if (count($allBanks) > 0) : ?>
    <?php foreach ($allBanks as $allBank) : ?>
        <p class="font-weight-bold text-primary mt-3"><i class="far fa-calendar-alt"></i> <?= html_escape($allBank['tahun']) ?></p>
        <div class="table-responsive">
            <table class="w-100 table table-striped table-bordered table-hover table-sm">
                <thead class="bg-light">
                <tr>
                    <th class="text-center align-middle p-0">No.</th>
                    <th>Kode</th>
                    <th>Mapel</th>
                    <th>Kelas</th>
                    <th>TP/SMT</th>
                    <th class="text-center align-middle p-0" style="width: 100px"><span>Aksi</span></th>
                </tr>
                </thead>
                <tbody>
                <?php $no = 1; foreach ($allBank['banks'] as $ab) : ?>
                    <tr>
                        <td class="text-center"><?= $no++ ?></td>
                        <td><?= html_escape($ab->bank_kode) ?></td>
                        <td><?= html_escape($ab->nama_mapel) ?></td>
                        <td><?= html_escape($ab->bank_level) ?></td>
                        <td><?= html_escape($allBank['tahun']) ?></td>
                        <td class="text-center">
                            <button onclick="copy(<?= (int)$ab->id_bank ?>)" type="button" class="btn btn-sm btn-success btn-modern">
                                <i class="fa fa-copy"></i> Copy
                            </button>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endforeach; ?>
<?php else : ?>
    <div class="alert alert-info shadow-sm" role="alert">
        <i class="fas fa-info-circle"></i> Tidak ada materi sebelumnya
    </div>
<?php endif; ?>
