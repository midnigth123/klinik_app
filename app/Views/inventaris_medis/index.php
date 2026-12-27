<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<ul class="nav kl-rme-tabs mb-3" id="invMedisTabs" role="tablist">
    <li class="nav-item">
        <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tabBmhp" type="button">
            <i class="bi bi-box-seam me-1"></i>Stok BMHP &amp; Alkes
            <span class="badge badge-teal ms-1 tabular-nums"><?= count($consumables) ?></span>
        </button>
    </li>
    <li class="nav-item">
        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabAssets" type="button">
            <i class="bi bi-tools me-1"></i>Alat Medis &amp; Kalibrasi
            <span class="badge badge-amber ms-1 tabular-nums"><?= count($assets) ?></span>
        </button>
    </li>
</ul>

<div class="tab-content">
    <!-- TAB 1: STOK BMHP & ALKES -->
    <div class="tab-pane fade show active" id="tabBmhp">
        <div class="row g-3">
            <div class="col-lg-8">
                <div class="kl-card">
                    <div class="kl-card-header">
                        <h6 class="mb-0 fw-bold"><i class="bi bi-box-seam text-teal me-2"></i>Daftar Bahan Medis Habis Pakai (BMHP / Alkes)</h6>
                        <button type="button" class="btn btn-teal btn-sm" data-bs-toggle="modal" data-bs-target="#modalAddBmhp">
                            <i class="bi bi-plus-lg me-1"></i>Tambah BMHP
                        </button>
                    </div>
                    <div class="kl-card-body">
                        <?php if ($consumables === []): ?>
                            <div class="kl-empty-state">
                                <i class="bi bi-box-seam"></i>
                                <div class="fw-semibold">Belum ada data BMHP / Alkes</div>
                                <small>Tambahkan item seperti Komposit Gigi, Handscoon, Masker, Spuit, atau Alkohol.</small>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover align-middle js-datatable">
                                    <thead>
                                        <tr>
                                            <th>Kode &amp; Nama Item</th>
                                            <th>Kategori</th>
                                            <th class="text-center">Stok</th>
                                            <th class="text-end">Aksi Mutasi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                        $catMap = [
                                            'bmhp_gigi'   => 'BMHP Gigi',
                                            'bmhp_umum'   => 'BMHP Umum',
                                            'alkes'       => 'Alkes',
                                            'sterilisasi' => 'Sterilisasi',
                                        ];
                                        foreach ($consumables as $c):
                                            $isLow = (int) $c['stock_qty'] <= (int) $c['min_stock'];
                                        ?>
                                            <tr>
                                                <td>
                                                    <div class="fw-semibold"><?= esc($c['name']) ?></div>
                                                    <small class="text-muted tabular-nums"><?= esc($c['code']) ?> &bull; Min: <?= (int) $c['min_stock'] ?> <?= esc($c['unit']) ?></small>
                                                </td>
                                                <td><span class="badge bg-light text-dark border"><?= esc($catMap[$c['category']] ?? $c['category']) ?></span></td>
                                                <td class="text-center">
                                                    <span class="badge <?= $isLow ? 'badge-rose' : 'badge-emerald' ?> tabular-nums">
                                                        <?= (int) $c['stock_qty'] ?> <?= esc($c['unit']) ?>
                                                    </span>
                                                </td>
                                                <td class="text-end">
                                                    <div class="btn-group btn-group-sm">
                                                        <button type="button" class="btn btn-outline-teal js-bmhp-adjust"
                                                            data-id="<?= (int) $c['id'] ?>" data-name="<?= esc($c['name']) ?>" data-type="in">
                                                            <i class="bi bi-plus"></i> Masuk
                                                        </button>
                                                        <button type="button" class="btn btn-outline-danger js-bmhp-adjust"
                                                            data-id="<?= (int) $c['id'] ?>" data-name="<?= esc($c['name']) ?>" data-type="out">
                                                            <i class="bi bi-dash"></i> Pakai
                                                        </button>
                                                    </div>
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

            <div class="col-lg-4">
                <div class="kl-card h-100">
                    <div class="kl-card-header">
                        <h6 class="mb-0 fw-bold"><i class="bi bi-clock-history text-teal me-2"></i>Mutasi Terakhir</h6>
                    </div>
                    <div class="kl-card-body">
                        <?php if ($logs === []): ?>
                            <div class="text-center text-muted small py-4">Belum ada mutasi stok BMHP.</div>
                        <?php else: ?>
                            <div class="list-group list-group-flush">
                                <?php foreach ($logs as $lg): ?>
                                    <div class="list-group-item px-0 py-2">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <span class="fw-semibold small"><?= esc($lg['item_name']) ?></span>
                                            <span class="badge <?= $lg['type'] === 'in' ? 'badge-emerald' : 'badge-amber' ?> tabular-nums">
                                                <?= $lg['type'] === 'in' ? '+' : '-' ?><?= (int) $lg['qty'] ?> <?= esc($lg['unit']) ?>
                                            </span>
                                        </div>
                                        <div class="text-muted" style="font-size:0.74rem;">
                                            <?= esc($lg['notes'] ?: '-') ?> &bull; <?= esc($lg['user_name'] ?: '-') ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- TAB 2: ALAT MEDIS & KALIBRASI -->
    <div class="tab-pane fade" id="tabAssets">
        <div class="kl-card">
            <div class="kl-card-header">
                <h6 class="mb-0 fw-bold"><i class="bi bi-tools text-teal me-2"></i>Daftar Alat Medis &amp; Jadwal Kalibrasi</h6>
                <button type="button" class="btn btn-teal btn-sm" data-bs-toggle="modal" data-bs-target="#modalAddAsset">
                    <i class="bi bi-plus-lg me-1"></i>Tambah Alat Medis
                </button>
            </div>
            <div class="kl-card-body">
                <?php if ($assets === []): ?>
                    <div class="kl-empty-state">
                        <i class="bi bi-tools"></i>
                        <div class="fw-semibold">Belum ada data alat medis</div>
                        <small>Catat aset seperti Dental Unit, Autoclave, Scaler, atau USG untuk memantau jadwal kalibrasi.</small>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle js-datatable">
                            <thead>
                                <tr>
                                    <th>Kode &amp; Nama Alat</th>
                                    <th>Lokasi Poli</th>
                                    <th>Servis Terakhir</th>
                                    <th>Kalibrasi Berikutnya</th>
                                    <th>Status</th>
                                    <th class="text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($assets as $a): ?>
                                    <?php
                                    $isDue = ! empty($a['next_calibration_date']) && $a['next_calibration_date'] <= date('Y-m-d', strtotime('+30 days'));
                                    $stBadge = match ($a['status']) {
                                        'perlu_kalibrasi' => '<span class="badge badge-amber">Perlu Kalibrasi</span>',
                                        'perbaikan'       => '<span class="badge badge-rose">Dalam Perbaikan</span>',
                                        default           => '<span class="badge badge-emerald">Laik Pakai</span>',
                                    };
                                    ?>
                                    <tr>
                                        <td>
                                            <div class="fw-semibold"><?= esc($a['name']) ?></div>
                                            <small class="text-muted tabular-nums"><?= esc($a['asset_code']) ?> <?= ! empty($a['brand_model']) ? '&bull; ' . esc($a['brand_model']) : '' ?></small>
                                        </td>
                                        <td><?= esc($a['poly_name'] ?: 'Umum / Semua Ruang') ?></td>
                                        <td class="tabular-nums"><?= ! empty($a['last_service_date']) ? format_tgl_indo($a['last_service_date']) : '-' ?></td>
                                        <td class="tabular-nums">
                                            <?php if (! empty($a['next_calibration_date'])): ?>
                                                <span class="<?= $isDue ? 'text-rose fw-bold' : '' ?>">
                                                    <?= format_tgl_indo($a['next_calibration_date']) ?>
                                                </span>
                                            <?php else: ?>
                                                -
                                            <?php endif; ?>
                                        </td>
                                        <td><?= $stBadge ?></td>
                                        <td class="text-end">
                                            <button type="button" class="btn btn-outline-teal btn-sm js-asset-service"
                                                data-id="<?= (int) $a['id'] ?>" data-name="<?= esc($a['name']) ?>">
                                                <i class="bi bi-wrench-adjustable me-1"></i>Catat Servis
                                            </button>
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
</div>

<!-- Modal Tambah BMHP -->
<div class="modal fade" id="modalAddBmhp" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form action="<?= base_url('inventaris-medis/bmhp/store') ?>" method="post" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Tambah Item BMHP / Alkes</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body row g-2">
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Kode</label>
                    <input type="text" name="code" class="form-control form-control-sm" placeholder="Otomatis">
                </div>
                <div class="col-md-8">
                    <label class="form-label small fw-semibold">Nama Item <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control form-control-sm" placeholder="Misal: Komposit A2 / Handscoon S" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Kategori</label>
                    <select name="category" class="form-select form-select-sm">
                        <option value="bmhp_gigi">BMHP Gigi (Dental)</option>
                        <option value="bmhp_umum">BMHP Umum</option>
                        <option value="alkes">Alkes Habis Pakai</option>
                        <option value="sterilisasi">Sterilisasi</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Satuan</label>
                    <input type="text" name="unit" class="form-control form-control-sm" value="Pcs">
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Stok Awal</label>
                    <input type="number" name="stock_qty" class="form-control form-control-sm" value="0" min="0">
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Stok Minimum</label>
                    <input type="number" name="min_stock" class="form-control form-control-sm" value="5" min="0">
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Harga Satuan (Rp)</label>
                    <input type="number" name="unit_cost" class="form-control form-control-sm" value="0" min="0">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-teal">Simpan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Tambah Alat Medis -->
<div class="modal fade" id="modalAddAsset" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form action="<?= base_url('inventaris-medis/asset/store') ?>" method="post" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Tambah Alat Medis</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body row g-2">
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Kode Aset</label>
                    <input type="text" name="asset_code" class="form-control form-control-sm" placeholder="Otomatis">
                </div>
                <div class="col-md-8">
                    <label class="form-label small fw-semibold">Nama Alat <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control form-control-sm" placeholder="Misal: Dental Unit Chair 1 / Autoclave" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Lokasi Poli</label>
                    <select name="polyclinic_id" class="form-select form-select-sm">
                        <option value="">Umum / Semua Ruang</option>
                        <?php foreach ($polis as $pol): ?>
                            <option value="<?= (int) $pol['id'] ?>"><?= esc($pol['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Merk / Tipe</label>
                    <input type="text" name="brand_model" class="form-control form-control-sm" placeholder="Misal: Gnatus / Sirona">
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Servis Terakhir</label>
                    <input type="date" name="last_service_date" class="form-control form-control-sm">
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Kalibrasi Berikutnya</label>
                    <input type="date" name="next_calibration_date" class="form-control form-control-sm">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-teal">Simpan Alat</button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
$(function () {
    if (window.location.hash === '#tabAssets') {
        const trigger = document.querySelector('[data-bs-target="#tabAssets"]');
        if (trigger) bootstrap.Tab.getOrCreateInstance(trigger).show();
    }

    $('.js-bmhp-adjust').on('click', function () {
        const id = $(this).data('id');
        const name = $(this).data('name');
        const type = $(this).data('type');
        const label = type === 'in' ? 'Stok Masuk' : 'Pemakaian / Stok Keluar';

        Swal.fire({
            title: label + ': ' + name,
            html: '<input id="swalQty" type="number" class="form-control mb-2" min="1" value="1" placeholder="Jumlah">' +
                  '<input id="swalNotes" type="text" class="form-control" placeholder="Keterangan (opsional)">',
            showCancelButton: true,
            confirmButtonColor: '#0f766e',
            confirmButtonText: 'Simpan',
            cancelButtonText: 'Batal',
            preConfirm: () => ({
                qty: document.getElementById('swalQty').value,
                notes: document.getElementById('swalNotes').value
            })
        }).then(res => {
            if (!res.isConfirmed) return;
            $.post('<?= base_url('inventaris-medis/bmhp/adjust/') ?>' + id, {
                type: type,
                qty: res.value.qty,
                notes: res.value.notes
            }).done(r => {
                KlinikUI.toastSuccess(r.message);
                setTimeout(() => location.reload(), 650);
            }).fail(x => KlinikUI.toastError(x.responseJSON?.message));
        });
    });

    $('.js-asset-service').on('click', function () {
        const id = $(this).data('id');
        const name = $(this).data('name');

        Swal.fire({
            title: 'Catat Servis / Kalibrasi: ' + name,
            html: '<label class="form-label small d-block text-start">Tanggal Servis</label>' +
                  '<input id="srvDate" type="date" class="form-control mb-2" value="<?= date('Y-m-d') ?>">' +
                  '<label class="form-label small d-block text-start">Kalibrasi Berikutnya</label>' +
                  '<input id="calDate" type="date" class="form-control mb-2" value="<?= date('Y-m-d', strtotime('+6 months')) ?>">' +
                  '<label class="form-label small d-block text-start">Status</label>' +
                  '<select id="srvStatus" class="form-select"><option value="laik">Laik Pakai</option><option value="perlu_kalibrasi">Perlu Kalibrasi</option><option value="perbaikan">Dalam Perbaikan</option></select>',
            showCancelButton: true,
            confirmButtonColor: '#0f766e',
            confirmButtonText: 'Simpan',
            cancelButtonText: 'Batal',
            preConfirm: () => ({
                last_service_date: document.getElementById('srvDate').value,
                next_calibration_date: document.getElementById('calDate').value,
                status: document.getElementById('srvStatus').value
            })
        }).then(res => {
            if (!res.isConfirmed) return;
            $.post('<?= base_url('inventaris-medis/asset/service/') ?>' + id, res.value)
                .done(r => {
                    KlinikUI.toastSuccess(r.message);
                    setTimeout(() => { window.location.hash = '#tabAssets'; location.reload(); }, 650);
                })
                .fail(x => KlinikUI.toastError(x.responseJSON?.message));
        });
    });
});
</script>
<?= $this->endSection() ?>
