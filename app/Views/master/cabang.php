<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="row g-3">
    <!-- Pengaturan Klinik Cabang Aktif -->
    <div class="col-lg-6">
        <div class="kl-card h-100">
            <div class="kl-card-header">
                <h6 class="mb-0 fw-bold"><i class="bi bi-sliders text-teal me-2"></i>Pengaturan Klinik (Cabang: <?= esc($activeBranch['code'] ?? 'PUSAT') ?>)</h6>
            </div>
            <div class="kl-card-body">
                <form action="<?= base_url('master/cabang/settings') ?>" method="post" enctype="multipart/form-data">
                    <?= csrf_field() ?>
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Logo Klinik (White-Label • PNG/JPG/SVG Maks 2 MB)</label>
                            <div class="d-flex align-items-center gap-3 p-2 rounded border bg-light">
                                <?php if (! empty($setting['logo_path'])): ?>
                                    <img src="<?= base_url($setting['logo_path']) ?>" alt="Logo Klinik" style="height:46px;max-width:110px;object-fit:contain;background:#fff;padding:4px;border-radius:8px;border:1px solid #e2e8f0;">
                                <?php else: ?>
                                    <span class="rounded-3 bg-teal-soft text-teal d-inline-flex align-items-center justify-content-center" style="width:46px;height:46px;">
                                        <i class="bi bi-hospital fs-4"></i>
                                    </span>
                                <?php endif; ?>
                                <div class="flex-grow-1">
                                    <input type="file" name="clinic_logo" class="form-control form-control-sm" accept=".png,.jpg,.jpeg,.webp,.svg">
                                    <?php if (! empty($setting['logo_path'])): ?>
                                        <div class="form-check mt-1">
                                            <input class="form-check-input" type="checkbox" name="remove_logo" value="1" id="removeLogo">
                                            <label class="form-check-label small text-danger" for="removeLogo">Hapus logo &amp; kembali ke ikon default</label>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Nama Klinik</label>
                            <input type="text" name="clinic_name" class="form-control" value="<?= esc($setting['clinic_name'] ?? '') ?>" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Tagline</label>
                            <input type="text" name="clinic_tagline" class="form-control" value="<?= esc($setting['clinic_tagline'] ?? '') ?>">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Alamat Klinik</label>
                            <textarea name="clinic_address" class="form-control" rows="2"><?= esc($setting['clinic_address'] ?? '') ?></textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Telepon</label>
                            <input type="text" name="clinic_phone" class="form-control" value="<?= esc($setting['clinic_phone'] ?? '') ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Email</label>
                            <input type="email" name="clinic_email" class="form-control" value="<?= esc($setting['clinic_email'] ?? '') ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Prefix No. RM</label>
                            <input type="text" name="rm_prefix" class="form-control" value="<?= esc($setting['rm_prefix'] ?? 'RM') ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Digit No. RM</label>
                            <input type="number" name="rm_digits" class="form-control" value="<?= (int) ($setting['rm_digits'] ?? 6) ?>" min="4" max="10">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Mode BPJS</label>
                            <select name="bpjs_bridging_mode" class="form-select">
                                <option value="manual" <?= ($setting['bpjs_bridging_mode'] ?? '') === 'manual' ? 'selected' : '' ?>>Manual / Internal</option>
                                <option value="sandbox" <?= ($setting['bpjs_bridging_mode'] ?? '') === 'sandbox' ? 'selected' : '' ?>>PCare Sandbox</option>
                                <option value="production" <?= ($setting['bpjs_bridging_mode'] ?? '') === 'production' ? 'selected' : '' ?>>Production</option>
                            </select>
                        </div>

                        <div class="col-12">
                            <div class="p-3 rounded border bg-light">
                                <div class="form-check form-switch mb-2">
                                    <input class="form-check-input" type="checkbox" name="is_igd_enabled" value="1" id="toggleIgd"
                                        <?= (int) ($setting['is_igd_enabled'] ?? 1) === 1 ? 'checked' : '' ?>>
                                    <label class="form-check-label fw-bold text-rose" for="toggleIgd">
                                        Aktifkan Layanan IGD (`is_igd_enabled`)
                                    </label>
                                    <div class="small text-muted">Jika dimatikan (0), opsi IGD &amp; triase disembunyikan dari menu dan form registrasi.</div>
                                </div>
                                <div class="form-check form-switch mb-2">
                                    <input class="form-check-input" type="checkbox" name="queue_voice_enabled" value="1" id="toggleVoice"
                                        <?= (int) ($setting['queue_voice_enabled'] ?? 1) === 1 ? 'checked' : '' ?>>
                                    <label class="form-check-label fw-semibold" for="toggleVoice">
                                        Aktifkan Panggilan Suara Antrian (Web Speech API)
                                    </label>
                                </div>
                                <div class="form-check form-switch mb-3">
                                    <input class="form-check-input" type="checkbox" name="satusehat_enabled" value="1" id="toggleSatusehat"
                                        <?= (int) ($setting['satusehat_enabled'] ?? 0) === 1 ? 'checked' : '' ?>>
                                    <label class="form-check-label fw-semibold" for="toggleSatusehat">
                                        Pemetaan Kolom FHIR / SATUSEHAT Aktif
                                    </label>
                                </div>

                                <div class="pt-3 border-top">
                                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                        <div class="form-check form-switch m-0">
                                            <input class="form-check-input" type="checkbox" name="gps_enabled" value="1" id="toggleGpsAbsensi"
                                                <?= (int) ($setting['gps_enabled'] ?? 0) === 1 ? 'checked' : '' ?>>
                                            <label class="form-check-label fw-bold text-teal" for="toggleGpsAbsensi">
                                                <i class="bi bi-geo-alt-fill me-1"></i>Wajib Validasi GPS Saat Absensi Karyawan
                                            </label>
                                        </div>
                                        <button type="button" class="btn btn-outline-teal btn-sm" id="btnCaptureClinicGps">
                                            <i class="bi bi-crosshair me-1"></i>Ambil Lokasi Sekarang (1-Klik)
                                        </button>
                                    </div>
                                    <div class="row g-2">
                                        <div class="col-md-4">
                                            <label class="form-label small mb-1">Latitude Klinik</label>
                                            <input type="text" name="gps_lat" id="inpGpsLat" class="form-control form-control-sm tabular-nums" value="<?= esc($setting['gps_lat'] ?? '') ?>" placeholder="-6.1944000">
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label small mb-1">Longitude Klinik</label>
                                            <input type="text" name="gps_lng" id="inpGpsLng" class="form-control form-control-sm tabular-nums" value="<?= esc($setting['gps_lng'] ?? '') ?>" placeholder="106.8229000">
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label small mb-1">Radius Maksimal (Meter)</label>
                                            <input type="number" name="gps_radius_m" class="form-control form-control-sm tabular-nums" value="<?= (int) ($setting['gps_radius_m'] ?? 100) ?>" min="10" max="5000">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-12">
                            <button type="submit" class="btn btn-teal"><i class="bi bi-save me-1"></i>Simpan Pengaturan</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Daftar Cabang Multi-Branch -->
    <div class="col-lg-6">
        <div class="kl-card h-100">
            <div class="kl-card-header">
                <h6 class="mb-0 fw-bold"><i class="bi bi-diagram-3 text-teal me-2"></i>Daftar Cabang (Database Pusat: <code>db_klinik</code>)</h6>
                <div class="d-flex gap-2 flex-wrap">
                    <a href="<?= base_url('master/cabang/backup') ?>" class="btn btn-outline-teal btn-sm" title="Unduh backup SQL penuh database db_klinik">
                        <i class="bi bi-database-down me-1"></i>Backup SQL
                    </a>
                    <button type="button" class="btn btn-teal btn-sm" data-bs-toggle="modal" data-bs-target="#modalAddBranch">
                        <i class="bi bi-plus-lg me-1"></i>Tambah Cabang
                    </button>
                </div>
            </div>
            <div class="kl-card-body">
                <div class="list-group list-group-flush">
                    <?php foreach ($allBranches as $b): ?>
                        <div class="list-group-item px-0 py-3">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <span class="badge badge-teal me-1"><?= esc($b['code']) ?></span>
                                    <?php if ((int) $b['is_main'] === 1): ?>
                                        <span class="badge badge-emerald">Utama</span>
                                    <?php endif; ?>
                                    <?php if ((int) $b['is_active'] !== 1): ?>
                                        <span class="badge bg-secondary">Non-aktif</span>
                                    <?php endif; ?>
                                    <div class="fw-bold mt-1"><?= esc($b['name']) ?></div>
                                    <div class="small text-muted"><?= esc($b['address'] ?: '-') ?> &bull; <?= esc($b['phone'] ?: '-') ?></div>
                                    <div class="small text-muted">SATUSEHAT Org ID: <code><?= esc($b['satusehat_org_id'] ?: '-') ?></code></div>
                                </div>
                                <div class="d-flex align-items-center gap-1">
                                    <button type="button" class="btn btn-light btn-sm border js-edit-branch" data-branch='<?= esc(json_encode($b), 'attr') ?>'>
                                        <i class="bi bi-pencil-square"></i>
                                    </button>
                                    <?php if ((int) $b['id'] === (int) ($activeBranch['id'] ?? 0)): ?>
                                        <span class="badge bg-primary-subtle text-primary">Cabang Aktif</span>
                                    <?php elseif ((int) $b['is_active'] === 1): ?>
                                        <form action="<?= base_url('switch-branch') ?>" method="post">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="branch_id" value="<?= (int) $b['id'] ?>">
                                            <button type="submit" class="btn btn-outline-teal btn-sm">Aktifkan</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Tambah Cabang -->
<div class="modal fade" id="modalAddBranch" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form action="<?= base_url('master/cabang/store') ?>" method="post" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Tambah Cabang Klinik Baru</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Kode Cabang</label>
                        <input type="text" name="code" class="form-control" placeholder="CAB-01" required>
                    </div>
                    <div class="col-md-8">
                        <label class="form-label small fw-semibold">Nama Cabang</label>
                        <input type="text" name="name" class="form-control" placeholder="Klinik Medika Cabang Bekasi" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Kota</label>
                        <input type="text" name="city" class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Telepon</label>
                        <input type="text" name="phone" class="form-control">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Alamat Lengkap</label>
                        <textarea name="address" class="form-control" rows="2"></textarea>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">SATUSEHAT Organization ID</label>
                        <input type="text" name="satusehat_org_id" class="form-control" placeholder="Opsional">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-teal">Buat Cabang</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit Cabang -->
<div class="modal fade" id="modalEditBranch" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form id="formEditBranch" method="post" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Edit Cabang: <span id="eb_code" class="text-teal"></span></h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-8">
                        <label class="form-label small fw-semibold">Nama Cabang *</label>
                        <input type="text" name="name" id="eb_name" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Status</label>
                        <select name="is_active" id="eb_active" class="form-select">
                            <option value="1">Aktif</option>
                            <option value="0">Non-aktif</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Kota</label>
                        <input type="text" name="city" id="eb_city" class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Telepon</label>
                        <input type="text" name="phone" id="eb_phone" class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Email</label>
                        <input type="email" name="email" id="eb_email" class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">SATUSEHAT Org ID</label>
                        <input type="text" name="satusehat_org_id" id="eb_org" class="form-control">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Alamat Lengkap</label>
                        <textarea name="address" id="eb_address" class="form-control" rows="2"></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-teal">Perbarui Cabang</button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
$(document).on('click', '.js-edit-branch', function () {
    const b = $(this).data('branch');
    $('#formEditBranch').attr('action', '<?= base_url('master/cabang/update/') ?>' + b.id);
    $('#eb_code').text(b.code);
    $('#eb_name').val(b.name);
    $('#eb_city').val(b.city || '');
    $('#eb_phone').val(b.phone || '');
    $('#eb_email').val(b.email || '');
    $('#eb_org').val(b.satusehat_org_id || '');
    $('#eb_address').val(b.address || '');
    $('#eb_active').val(b.is_active);
    new bootstrap.Modal(document.getElementById('modalEditBranch')).show();
});

$('#btnCaptureClinicGps').on('click', function () {
    if (!navigator.geolocation) {
        KlinikUI.toastError('Browser tidak mendukung fitur GPS.');
        return;
    }
    const $btn = $(this);
    $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>Mengambil GPS...');
    navigator.geolocation.getCurrentPosition(
        function (pos) {
            $('#inpGpsLat').val(pos.coords.latitude.toFixed(7));
            $('#inpGpsLng').val(pos.coords.longitude.toFixed(7));
            $('#toggleGpsAbsensi').prop('checked', true);
            $btn.prop('disabled', false).html('<i class="bi bi-check2-circle me-1"></i>Lokasi Terambil!');
            KlinikUI.toastSuccess('Koordinat GPS klinik berhasil diambil. Klik Simpan Pengaturan.');
        },
        function (err) {
            $btn.prop('disabled', false).html('<i class="bi bi-crosshair me-1"></i>Ambil Lokasi Sekarang (1-Klik)');
            KlinikUI.toastError('Gagal mengambil lokasi GPS: ' + err.message);
        },
        { enableHighAccuracy: true, timeout: 10000 }
    );
});
</script>
<?= $this->endSection() ?>
