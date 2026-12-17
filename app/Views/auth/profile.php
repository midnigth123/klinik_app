<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="row g-3">
    <div class="col-lg-5">
        <div class="kl-card h-100">
            <div class="kl-card-header">
                <h6 class="mb-0 fw-bold"><i class="bi bi-person-badge text-teal me-2"></i>Informasi Akun Pengguna</h6>
            </div>
            <div class="kl-card-body">
                <div class="d-flex align-items-center gap-3 mb-4 pb-3 border-bottom">
                    <span class="rounded-circle bg-teal-soft text-teal border border-teal-subtle d-inline-flex align-items-center justify-content-center fw-bold fs-4" style="width:58px;height:58px;">
                        <?= strtoupper(substr($userProfile['full_name'] ?? 'U', 0, 1)) ?>
                    </span>
                    <div>
                        <h5 class="mb-0 fw-bold"><?= esc($userProfile['full_name'] ?? '-') ?></h5>
                        <span class="badge badge-teal mt-1"><?= esc(role_label($userProfile['role'] ?? '')) ?></span>
                    </div>
                </div>
                <table class="table table-sm table-borderless small mb-0">
                    <tr><td width="38%" class="text-muted">Username</td><td>: <strong><?= esc($userProfile['username'] ?? '-') ?></strong></td></tr>
                    <tr><td class="text-muted">Email</td><td>: <?= esc($userProfile['email'] ?? '-') ?></td></tr>
                    <tr><td class="text-muted">Cabang Asal</td><td>: <?= esc(($userProfile['branch_code'] ?? 'PUSAT') . ' — ' . ($userProfile['branch_name'] ?? '')) ?></td></tr>
                    <tr><td class="text-muted">No. Telepon</td><td>: <?= esc($userProfile['phone'] ?: '-') ?></td></tr>
                    <tr><td class="text-muted">NIP / SIP</td><td>: <?= esc($userProfile['nip_sip'] ?: '-') ?></td></tr>
                    <tr><td class="text-muted">Login Terakhir</td><td class="tabular-nums">: <?= format_tgl_indo($userProfile['last_login_at'] ?? null, true) ?></td></tr>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="kl-card h-100">
            <div class="kl-card-header">
                <h6 class="mb-0 fw-bold"><i class="bi bi-key text-teal me-2"></i>Ubah Password Mandiri</h6>
            </div>
            <div class="kl-card-body">
                <form action="<?= base_url('profil/password') ?>" method="post" style="max-width:460px;">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Password Lama <span class="text-danger">*</span></label>
                        <input type="password" name="current_password" class="form-control" required placeholder="Masukkan password saat ini">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Password Baru <span class="text-danger">*</span></label>
                        <input type="password" name="new_password" class="form-control" minlength="6" required placeholder="Minimal 6 karakter">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Konfirmasi Password Baru <span class="text-danger">*</span></label>
                        <input type="password" name="confirm_password" class="form-control" minlength="6" required placeholder="Ulangi password baru">
                    </div>
                    <button type="submit" class="btn btn-teal"><i class="bi bi-shield-check me-1"></i>Simpan Password Baru</button>
                </form>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
