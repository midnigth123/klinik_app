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
                <form action="<?= base_url('master/cabang/settings') ?>" method="post">
                    <?= csrf_field() ?>
                    <div class="row g-3">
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
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="satusehat_enabled" value="1" id="toggleSatusehat"
                                        <?= (int) ($setting['satusehat_enabled'] ?? 0) === 1 ? 'checked' : '' ?>>
                                    <label class="form-check-label fw-semibold" for="toggleSatusehat">
                                        Pemetaan Kolom FHIR / SATUSEHAT Aktif
                                    </label>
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
                <button type="button" class="btn btn-teal btn-sm" data-bs-toggle="modal" data-bs-target="#modalAddBranch">
                    <i class="bi bi-plus-lg me-1"></i>Tambah Cabang
                </button>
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
                                    <div class="fw-bold mt-1"><?= esc($b['name']) ?></div>
                                    <div class="small text-muted"><?= esc($b['address'] ?: '-') ?> &bull; <?= esc($b['phone'] ?: '-') ?></div>
                                    <div class="small text-muted">SATUSEHAT Org ID: <code><?= esc($b['satusehat_org_id'] ?: '-') ?></code></div>
                                </div>
                                <?php if ((int) $b['id'] === (int) ($activeBranch['id'] ?? 0)): ?>
                                    <span class="badge bg-primary-subtle text-primary">Cabang Aktif</span>
                                <?php else: ?>
                                    <form action="<?= base_url('switch-branch') ?>" method="post">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="branch_id" value="<?= (int) $b['id'] ?>">
                                        <button type="submit" class="btn btn-outline-teal btn-sm">Aktifkan</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Tambah Cabang -->
<div class="modal fade" id="modalAddBranch" tabindex="-1">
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
<?= $this->endSection() ?>
