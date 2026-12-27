<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<ul class="nav kl-rme-tabs mb-3" id="paketTabs" role="tablist">
    <li class="nav-item">
        <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tabMemberships" type="button">
            <i class="bi bi-award me-1"></i>Paket &amp; Membership Pasien
            <span class="badge badge-teal ms-1 tabular-nums"><?= count($memberships) ?></span>
        </button>
    </li>
    <li class="nav-item">
        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabMasterPaket" type="button">
            <i class="bi bi-box2-heart me-1"></i>Master Paket Perawatan
            <span class="badge bg-light text-dark border ms-1 tabular-nums"><?= count($packages) ?></span>
        </button>
    </li>
</ul>

<div class="tab-content">
    <!-- TAB 1: MEMBERSHIP PASIEN -->
    <div class="tab-pane fade show active" id="tabMemberships">
        <div class="kl-card">
            <div class="kl-card-header">
                <h6 class="mb-0 fw-bold"><i class="bi bi-award text-teal me-2"></i>Daftar Paket Perawatan Aktif Pasien</h6>
                <button type="button" class="btn btn-teal btn-sm" data-bs-toggle="modal" data-bs-target="#modalAssignPaket">
                    <i class="bi bi-person-plus me-1"></i>Daftarkan Paket ke Pasien
                </button>
            </div>
            <div class="kl-card-body">
                <?php if ($memberships === []): ?>
                    <div class="kl-empty-state">
                        <i class="bi bi-award"></i>
                        <div class="fw-semibold">Belum ada pasien yang mengambil paket perawatan</div>
                        <small>Buat Master Paket terlebih dahulu lalu daftarkan ke pasien (misal Paket Kontrol Behel 12x).</small>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle js-datatable">
                            <thead>
                                <tr>
                                    <th>Pasien</th>
                                    <th>Nama Paket</th>
                                    <th>Progres Sesi</th>
                                    <th>Masa Berlaku</th>
                                    <th>Status</th>
                                    <th class="text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($memberships as $m): ?>
                                    <?php
                                    $pct = (int) $m['total_sessions'] > 0
                                        ? min(100, round(((int) $m['used_sessions'] / (int) $m['total_sessions']) * 100))
                                        : 0;
                                    ?>
                                    <tr>
                                        <td>
                                            <div class="fw-semibold"><?= esc($m['patient_name']) ?></div>
                                            <small class="text-muted tabular-nums"><?= esc($m['no_rm']) ?></small>
                                        </td>
                                        <td>
                                            <div class="fw-semibold text-teal"><?= esc($m['package_name']) ?></div>
                                            <small class="text-muted tabular-nums"><?= format_rupiah($m['price_paid']) ?></small>
                                        </td>
                                        <td style="min-width:170px;">
                                            <div class="d-flex justify-content-between small fw-bold tabular-nums mb-1">
                                                <span><?= (int) $m['used_sessions'] ?> / <?= (int) $m['total_sessions'] ?> Sesi</span>
                                                <span><?= $pct ?>%</span>
                                            </div>
                                            <div class="progress" style="height:7px;">
                                                <div class="progress-bar bg-success" style="width:<?= $pct ?>%"></div>
                                            </div>
                                        </td>
                                        <td class="small tabular-nums">
                                            <?= format_tgl_indo($m['start_date']) ?> &ndash; <?= ! empty($m['expired_date']) ? format_tgl_indo($m['expired_date']) : '-' ?>
                                        </td>
                                        <td>
                                            <span class="badge <?= $m['status'] === 'aktif' ? 'badge-emerald' : 'badge-teal' ?>">
                                                <?= strtoupper(esc($m['status'])) ?>
                                            </span>
                                        </td>
                                        <td class="text-end">
                                            <?php if ($m['status'] === 'aktif'): ?>
                                                <button type="button" class="btn btn-teal btn-sm js-use-session"
                                                    data-id="<?= (int) $m['id'] ?>" data-name="<?= esc($m['patient_name']) ?>">
                                                    <i class="bi bi-check2-square me-1"></i>Pakai 1 Sesi
                                                </button>
                                            <?php else: ?>
                                                <span class="text-muted small">Selesai</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- TAB 2: MASTER PAKET -->
    <div class="tab-pane fade" id="tabMasterPaket">
        <div class="kl-card">
            <div class="kl-card-header">
                <h6 class="mb-0 fw-bold"><i class="bi bi-box2-heart text-teal me-2"></i>Katalog Master Paket Perawatan</h6>
                <button type="button" class="btn btn-teal btn-sm" data-bs-toggle="modal" data-bs-target="#modalAddMasterPaket">
                    <i class="bi bi-plus-lg me-1"></i>Buat Paket Baru
                </button>
            </div>
            <div class="kl-card-body">
                <?php if ($packages === []): ?>
                    <div class="kl-empty-state">
                        <i class="bi bi-box2-heart"></i>
                        <div class="fw-semibold">Belum ada master paket perawatan</div>
                        <small>Tambahkan paket seperti Paket Kontrol Behel 12x, Paket Scaling + Polishing, dll.</small>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle js-datatable">
                            <thead>
                                <tr>
                                    <th>Kode &amp; Nama Paket</th>
                                    <th class="text-center">Jumlah Sesi</th>
                                    <th class="text-center">Masa Berlaku</th>
                                    <th class="text-end">Harga Paket</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($packages as $p): ?>
                                    <tr>
                                        <td>
                                            <div class="fw-semibold"><?= esc($p['name']) ?></div>
                                            <small class="text-muted"><?= esc($p['code']) ?> <?= ! empty($p['description']) ? '&bull; ' . esc($p['description']) : '' ?></small>
                                        </td>
                                        <td class="text-center"><span class="badge badge-teal tabular-nums"><?= (int) $p['total_sessions'] ?> Sesi</span></td>
                                        <td class="text-center tabular-nums"><?= (int) $p['validity_days'] ?> Hari</td>
                                        <td class="text-end fw-bold text-emerald tabular-nums"><?= format_rupiah($p['price']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Modal Daftarkan Paket ke Pasien -->
<div class="modal fade" id="modalAssignPaket" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form action="<?= base_url('paket-perawatan/assign') ?>" method="post" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Daftarkan Paket Perawatan Pasien</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body row g-3">
                <div class="col-12">
                    <label class="form-label small fw-semibold">Cari Pasien <span class="text-danger">*</span></label>
                    <select name="patient_id" id="selectPkgPatient" class="form-select" required></select>
                </div>
                <div class="col-12">
                    <label class="form-label small fw-semibold">Pilih Paket Perawatan <span class="text-danger">*</span></label>
                    <select name="package_id" class="form-select" required>
                        <option value="">-- Pilih Paket --</option>
                        <?php foreach ($packages as $p): ?>
                            <option value="<?= (int) $p['id'] ?>">
                                <?= esc($p['name']) ?> (<?= (int) $p['total_sessions'] ?> Sesi &bull; <?= format_rupiah($p['price']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label small fw-semibold">Catatan (Opsional)</label>
                    <input type="text" name="notes" class="form-control form-control-sm" placeholder="Misal: Gigi atas & bawah">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-teal">Simpan Membership</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Tambah Master Paket -->
<div class="modal fade" id="modalAddMasterPaket" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form action="<?= base_url('paket-perawatan/store') ?>" method="post" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Buat Master Paket Perawatan</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body row g-2">
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Kode</label>
                    <input type="text" name="code" class="form-control form-control-sm" placeholder="Otomatis">
                </div>
                <div class="col-md-8">
                    <label class="form-label small fw-semibold">Nama Paket <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control form-control-sm" placeholder="Misal: Paket Kontrol Behel 12x" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Total Sesi</label>
                    <input type="number" name="total_sessions" class="form-control form-control-sm" value="6" min="1" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Masa Berlaku (Hari)</label>
                    <input type="number" name="validity_days" class="form-control form-control-sm" value="365" min="1">
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Harga Paket (Rp)</label>
                    <input type="number" name="price" class="form-control form-control-sm" value="0" min="0" required>
                </div>
                <div class="col-12">
                    <label class="form-label small fw-semibold">Deskripsi</label>
                    <textarea name="description" class="form-control form-control-sm" rows="2" placeholder="Rincian layanan dalam paket..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-teal">Simpan Paket</button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
$(function () {
    if (window.location.hash === '#tabMasterPaket') {
        const trigger = document.querySelector('[data-bs-target="#tabMasterPaket"]');
        if (trigger) bootstrap.Tab.getOrCreateInstance(trigger).show();
    }

    $('#selectPkgPatient').select2({
        theme: 'bootstrap-5',
        dropdownParent: $('#modalAssignPaket'),
        placeholder: 'Ketik No. RM / Nama / NIK pasien...',
        ajax: {
            url: '<?= base_url('registrasi/search-patient') ?>',
            dataType: 'json',
            delay: 250,
            data: params => ({ q: params.term || '' }),
            processResults: data => ({ results: data.results || [] })
        }
    });

    $('.js-use-session').on('click', function () {
        const id = $(this).data('id');
        const name = $(this).data('name');
        KlinikUI.confirm({
            title: 'Catat Pemakaian 1 Sesi?',
            text: 'Kurangi 1 kuota sesi paket perawatan untuk ' + name + '?'
        }).then(res => {
            if (!res.isConfirmed) return;
            $.post('<?= base_url('paket-perawatan/use-session/') ?>' + id)
                .done(r => {
                    KlinikUI.toastSuccess(r.message);
                    setTimeout(() => location.reload(), 650);
                })
                .fail(x => KlinikUI.toastError(x.responseJSON?.message));
        });
    });
});
</script>
<?= $this->endSection() ?>
