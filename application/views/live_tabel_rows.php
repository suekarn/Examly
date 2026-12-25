<?php defined('BASEPATH') OR exit('No direct script access allowed');
// Baris <tbody> tabel live. Dipakai oleh live_tabel.php (halaman penuh) dan respons polling ringan (?tabel_saja=1).
// Menerima variabel: $data_siswa
?>
<?php 
            if (!empty($data_siswa)) :
                $no = 1;
                foreach ($data_siswa as $row) : 
                    if ($row['status'] === '1' && !empty($row['waktu_jeda'])) {
                        $tr_class = 'tr-mengerjakan';
                        $status_badge = '<span class="badge-status-jeda">Dijeda</span>';
                        $skor_style_class = 'nilai-live-bold';
                        $dot_status_html = '<span class="status-dot-indicator dot-jeda" title="Dijeda"></span>';
                    } elseif ($row['status'] === '1') {
                        $tr_class = 'tr-mengerjakan';
                        $status_badge = '<span class="badge-status-active">Active</span>';
                        $skor_style_class = 'nilai-live-bold';
                        $dot_status_html = '<span class="status-dot-indicator dot-mengerjakan" title="Sedang Mengerjakan"></span>';
                    } else {
                        $tr_class = 'tr-selesai';
                        $status_badge = '<span class="badge-status-completed">Completed</span>';
                        $skor_style_class = 'nilai-live-selesai';
                        $dot_status_html = '<span class="status-dot-indicator dot-selesai" title="Selesai Ujian"></span>';
                    }
                    
                    $nama_file_avatar = 'siswa-l.png'; 
                    if ($row['jenis_kelamin'] === 'P' || strpos(strtolower($row['nama']), 'awa') !== false) {
                        $nama_file_avatar = 'siswa-p.png'; 
                    }

                    $hash_cek = $row['status'] . (!empty($row['waktu_jeda']) ? 'J' : '') . '-' . $row['benar'] . '-' . $row['salah'] . '-' . $row['skor'] . '-' . $row['progress'] . '-' . urlencode($row['kelas']) . '-' . urlencode($row['nama_mapel']) . '-' . $nama_file_avatar . '-' . $row['waktu_selesai'];
                ?>
                    <tr class="<?= $tr_class ?>" data-id="<?= htmlspecialchars($row['row_key']) ?>" data-siswa="<?= htmlspecialchars($row['id_siswa']) ?>" data-hash="<?= $hash_cek ?>" data-selesai="<?= $row['waktu_selesai'] ?>" data-jeda="<?= intval($row['waktu_jeda']) ?>" data-status="<?= $row['status'] ?>" data-kelas="<?= htmlspecialchars($row['kelas']) ?>" data-mapel="<?= htmlspecialchars($row['nama_mapel']) ?>" data-nama="<?= htmlspecialchars($row['nama']) ?>" data-avatar="<?= base_url('assets/img/' . $nama_file_avatar) ?>" data-progress="<?= $row['progress'] ?>" data-benar="<?= $row['benar'] ?>" data-salah="<?= $row['salah'] ?>" data-skor="<?= $row['skor'] ?>">
                        <td class="kolom-nomor-data">
                            <div class="flex-center-wrapper txt-count"><?= $no++ ?></div>
                        </td>
                        <td>
                            <div class="container-nama-center">
                                <?= $dot_status_html ?>
                                <div class="avatar-image-box">
                                    <img src="<?= base_url('assets/img/' . $nama_file_avatar) ?>" alt="Avatar">
                                </div>
                                <div>
                                    <span style="font-weight: 700; color: #1e293b; display: block; font-size: 14px; line-height: 1.2;">
                                        <?= htmlspecialchars($row['nama']) ?>
                                    </span>
                                </div>
                            </div>
                        </td>
                        <td>
                            <div class="flex-center-wrapper txt-kelas"><?= htmlspecialchars($row['kelas']) ?></div>
                        </td>
                        <td>
                            <div class="flex-center-wrapper txt-mapel" title="<?= htmlspecialchars($row['nama_mapel_lengkap']) ?>"><?= htmlspecialchars($row['nama_mapel']) ?></div>
                        </td>
                        <td>
                            <div class="flex-center-wrapper countdown-render">--:--:--</div>
                        </td>
                        <td>
                            <div class="progress-outer-layout">
                                <div class="progress-labels-box">
                                    <span class="progress-lbl-start">0%</span>
                                    <span class="progress-lbl-text"><?= $row['progress'] ?>%</span>
                                </div>
                                <div class="progress-bar-bg">
                                    <div class="progress-bar-fill" style="width: <?= $row['progress'] ?>% !important;">
                                        <?php if ($row['progress'] >= 100) : ?>
                                            <div class="pulse-glow-node"></div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </td>
                        <td>
                            <div class="flex-center-wrapper txt-count"><?= $row['benar'] ?></div>
                        </td>
                        <td>
                            <div class="flex-center-wrapper txt-count"><?= $row['salah'] ?></div>
                        </td>
                        <td>
                            <div class="flex-center-wrapper">
                                <span class="<?= $skor_style_class ?>"><?= $row['skor'] ?></span>
                            </div>
                        </td>
                        <td>
                            <div class="flex-center-wrapper"><?= $status_badge ?></div>
                        </td>
                        <td class="kolom-aksi-data">
                            <div class="btn-group center-btn-group">
                                <?php 
                                $link_edit = site_url('cbtbanksoal/buatsoal/' . $row['id_bank']);
                                $link_koreksi = site_url('cbtnilai/detail?siswa=' . $row['id_siswa'] . '&jadwal=' . $row['id_jadwal']);
                                ?>
                                <a href="<?= $link_edit ?>" class="btn btn-default btn-xs" title="Edit Soal" style="border: 1px solid #cbd5e1; color: #64748b; padding: 4px 8px; background: #fff;"><svg class="pi" viewBox="0 0 32 32" aria-hidden="true" focusable="false"><use href="#pi-pencil"/></svg></a>
                                <a href="<?= $link_koreksi ?>" class="btn btn-primary btn-xs" title="Detail Koreksi" style="padding: 4px 8px; background-color: #3b82f6; border-color: #2563eb;"><svg class="pi" viewBox="0 0 32 32" aria-hidden="true" focusable="false"><use href="#pi-eye"/></svg></a>
                                <button type="button" class="btn btn-danger btn-xs btn-hapus-siswa" data-key="<?= htmlspecialchars($row['row_key']) ?>" data-nama="<?= htmlspecialchars($row['nama']) ?>" title="Reset waktu dan hapus data ujian siswa ini" style="padding: 4px 8px; background-color: #dc2626; border-color: #b91c1c; color: #fff;"><svg class="pi" viewBox="0 0 32 32" aria-hidden="true" focusable="false"><use href="#pi-trash"/></svg></button>
                                <button type="button" class="btn btn-warning btn-xs btn-izin-keluar" data-siswa="<?= htmlspecialchars($row['id_siswa']) ?>" data-nama="<?= htmlspecialchars($row['nama']) ?>" title="Izinkan siswa keluar dari aplikasi ujian" style="padding: 4px 8px; background-color: #f59e0b; border-color: #d97706; color: #fff;"><svg class="pi" viewBox="0 0 32 32" aria-hidden="true" focusable="false"><use href="#pi-signout"/></svg></button>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="11" style="padding: 30px !important; color: #94a3b8;">Belum ada data siswa yang aktif mengikuti ujian hari ini.</td>
                </tr>
            <?php endif; ?>
