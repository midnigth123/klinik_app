<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="kl-card">
    <div class="kl-card-header">
        <h6 class="mb-0 fw-bold"><i class="bi bi-shield-lock text-teal me-2"></i>Daftar Pengguna &amp; Hak Akses (RBAC)</h6>
        <div class="d-flex gap-2 flex-wrap">
            <?php if (can_menu('sistem_rbac')): ?>
                <a href="<?= base_url('master/rbac') ?>" class="btn btn-outline-teal btn-sm">
                    <i class="bi bi-key me-1"></i>Atur Role Akses
                </a>
            <?php endif; ?>
            <button type="button" class="btn btn-teal btn-sm" data-bs-toggle="modal" data-bs-target="#modalAddUser">
                <i class="bi bi-plus-lg me-1"></i>Tambah User
            </button>
        </div>
    </div>
    <div class="kl-card-body">
        <div class="table-responsive">
            <table class="table table-hover align-middle js-datatable">
                <thead>
                    <tr>
                        <th>Username</th>
                        <th>Nama Lengkap</th>
                        <th>Role (RBAC)</th>
                        <th>Cabang</th>
                        <th>NIP/SIP &amp; IHS</th>
                        <th>Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $u): ?>
                        <tr>
                            <td class="fw-bold"><?= esc($u['username']) ?></td>
                            <td>
                                <div class="fw-semibold"><?= esc($u['full_name']) ?></div>
                                <small class="text-muted"><?= esc($u['email']) ?></small>
                            </td>
                            <td><span class="badge badge-teal"><?= esc(role_label($u['role'])) ?></span></td>
                            <td><?= esc($u['branch_code'] ?: 'PUSAT') ?></td>
                            <td class="small">
                                <div><?= esc($u['nip_sip'] ?: '-') ?></div>
                                <div class="text-muted">IHS: <code><?= esc($u['ihs_practitioner_id'] ?: '-') ?></code></div>
                            </td>
                            <td><?= (int) $u['is_active'] === 1 ? '<span class="badge badge-emerald">Aktif</span>' : '<span class="badge bg-secondary">Non-Aktif</span>' ?></td>
                            <td class="text-end">
                                <?php if (strtolower((string) $u['username']) === 'dev' && strtolower((string) session()->get('username')) !== 'dev'): ?>
                                    <span class="badge bg-light text-muted border py-1 px-2" title="Akun Developer Support dilindungi sistem">
                                        <i class="bi bi-lock-fill me-1"></i>Dilindungi Sistem
                                    </span>
                                <?php else: ?>
                                    <button type="button" class="btn btn-light btn-sm border js-edit-user" data-user='<?= esc(json_encode($u), 'attr') ?>'>
                                        <i class="bi bi-pencil-square me-1"></i>Edit
                                    </button>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Tambah User -->
<div class="modal fade" id="modalAddUser" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form action="<?= base_url('master/users/store') ?>" method="post" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Tambah Akun Pengguna</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Username</label>
                        <input type="text" name="username" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Email</label>
                        <input type="email" name="email" class="form-control" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Nama Lengkap</label>
                        <input type="text" name="full_name" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Role RBAC</label>
                        <select name="role" class="form-select" required>
                            <option value="admin">Administrator</option>
                            <option value="pendaftaran_kasir">Pendaftaran &amp; Kasir</option>
                            <option value="perawat">Perawat / Bidan</option>
                            <option value="dokter">Dokter</option>
                            <option value="apoteker">Apoteker / Farmasi</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Cabang</label>
                        <select name="branch_id" class="form-select">
                            <?php foreach ($allBranches as $b): ?>
                                <option value="<?= (int) $b['id'] ?>"><?= esc($b['code']) ?> — <?= esc($b['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">NIP / SIP / SIPA</label>
                        <input type="text" name="nip_sip" class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">IHS Practitioner</label>
                        <input type="text" name="ihs_practitioner_id" class="form-control">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Password Awal</label>
                        <input type="password" name="password" class="form-control" placeholder="Minimal 6 karakter" required>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-teal">Simpan User</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit User -->
<div class="modal fade" id="modalEditUser" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form id="formEditUser" method="post" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Edit Pengguna</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Nama Lengkap</label>
                        <input type="text" name="full_name" id="eu_full_name" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Email</label>
                        <input type="email" name="email" id="eu_email" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Role RBAC</label>
                        <select name="role" id="eu_role" class="form-select" required>
                            <option value="admin">Administrator</option>
                            <option value="pendaftaran_kasir">Pendaftaran &amp; Kasir</option>
                            <option value="perawat">Perawat / Bidan</option>
                            <option value="dokter">Dokter</option>
                            <option value="apoteker">Apoteker / Farmasi</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Cabang</label>
                        <select name="branch_id" id="eu_branch_id" class="form-select">
                            <?php foreach ($allBranches as $b): ?>
                                <option value="<?= (int) $b['id'] ?>"><?= esc($b['code']) ?> — <?= esc($b['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">NIP / SIP</label>
                        <input type="text" name="nip_sip" id="eu_nip_sip" class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">IHS Practitioner</label>
                        <input type="text" name="ihs_practitioner_id" id="eu_ihs_practitioner_id" class="form-control">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Password Baru (Kosongkan jika tidak diubah)</label>
                        <input type="password" name="password" class="form-control">
                    </div>
                    <div class="col-12">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="is_active" value="1" id="eu_is_active">
                            <label class="form-check-label small fw-semibold" for="eu_is_active">Akun Aktif</label>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-teal">Update</button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
$(document).on('click', '.js-edit-user', function () {
    const u = $(this).data('user');
    $('#formEditUser').attr('action', '<?= base_url('master/users/update/') ?>' + u.id);
    $('#eu_full_name').val(u.full_name);
    $('#eu_email').val(u.email);
    $('#eu_role').val(u.role);
    $('#eu_branch_id').val(u.branch_id);
    $('#eu_nip_sip').val(u.nip_sip || '');
    $('#eu_ihs_practitioner_id').val(u.ihs_practitioner_id || '');
    $('#eu_is_active').prop('checked', parseInt(u.is_active) === 1);
    new bootstrap.Modal(document.getElementById('modalEditUser')).show();
});
</script>
<?= $this->endSection() ?>
