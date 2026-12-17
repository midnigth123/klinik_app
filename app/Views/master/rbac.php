<?= $this->extend('layouts/main') ?>

<?= $this->section('styles') ?>
<style>
    .rbac-role-pill {
        border: 1px solid #e2e8f0;
        background: #ffffff;
        border-radius: 12px;
        padding: 12px 14px;
        transition: all .18s ease;
        text-decoration: none;
        color: #1e293b;
        display: block;
    }
    .rbac-role-pill:hover {
        border-color: #0f766e;
        background: #f0fdfa;
        color: #0f766e;
    }
    .rbac-role-pill.active {
        border-color: #0f766e;
        background: #f0fdfa;
        box-shadow: 0 0 0 2px rgba(15, 118, 110, 0.14);
    }
    .rbac-perm-row {
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 10px 14px;
        background: #ffffff;
        transition: background-color .15s ease, border-color .15s ease;
        cursor: pointer;
    }
    .rbac-perm-row:hover {
        background: #f8fafc;
        border-color: #cbd5e1;
    }
    .rbac-perm-row.is-checked {
        border-color: rgba(15, 118, 110, 0.35);
        background: rgba(240, 253, 250, 0.55);
    }
    .form-switch .form-check-input {
        width: 2.5em;
        height: 1.3em;
        cursor: pointer;
    }
    .form-switch .form-check-input:checked {
        background-color: #0f766e;
        border-color: #0f766e;
    }
    .kl-segmented-tabs {
        display: inline-flex;
        background: #f1f5f9;
        padding: 4px;
        border-radius: 10px;
        gap: 4px;
    }
    .kl-segmented-tabs .nav-link {
        border: 0;
        border-radius: 8px;
        padding: 6px 14px;
        font-size: 0.85rem;
        font-weight: 600;
        color: #475569;
    }
    .kl-segmented-tabs .nav-link.active {
        background: #ffffff;
        color: #0f766e;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.08);
    }
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
$activeMeta   = $roles[$activeRole] ?? $roles['dokter'];
$isRoleLocked = ! empty($activeMeta['is_locked']);
$rolePerms    = $matrix[$activeRole] ?? [];
$enabledCount = count(array_filter($rolePerms));
?>

<!-- Info Header & View Switcher -->
<div class="kl-card mb-4">
    <div class="kl-card-body d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <span class="badge badge-teal"><i class="bi bi-shield-check me-1"></i>Kontrol Akses Dinamis</span>
                <span class="text-muted small">Berlaku real-time pada Sidebar, Aksi Halaman &amp; Proteksi URL</span>
            </div>
            <p class="mb-0 small text-muted">
                Pilih <strong>Role</strong> di bawah untuk mengatur menu apa saja yang boleh dibuka (contoh: mengatur apakah <strong>Dokter</strong> boleh melihat Laporan / Master Klinik, atau apakah <strong>Kasir</strong> boleh mengakses Antrian).
            </p>
        </div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <ul class="nav kl-segmented-tabs" role="tablist">
                <li class="nav-item">
                    <button type="button" class="nav-link <?= $activeTab === 'per_role' ? 'active' : '' ?>"
                            data-bs-toggle="tab" data-bs-target="#tabPerRole">
                        <i class="bi bi-sliders me-1"></i>Atur Per Role
                    </button>
                </li>
                <li class="nav-item">
                    <button type="button" class="nav-link <?= $activeTab === 'matrix' ? 'active' : '' ?>"
                            data-bs-toggle="tab" data-bs-target="#tabMatrix">
                        <i class="bi bi-table me-1"></i>Matriks Semua Role
                    </button>
                </li>
            </ul>
            <?php if (can_menu('sistem_users')): ?>
                <a href="<?= base_url('master/users') ?>" class="btn btn-light btn-sm border">
                    <i class="bi bi-people me-1"></i>Kelola Akun User
                </a>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="tab-content">
    <!-- TAB 1: ATUR PER ROLE -->
    <div class="tab-pane fade <?= $activeTab === 'per_role' ? 'show active' : '' ?>" id="tabPerRole">
        <!-- Role Cards Selector -->
        <div class="row g-3 mb-4">
            <?php foreach ($roles as $rCode => $meta): ?>
                <?php
                $cntAllowed = count(array_filter($matrix[$rCode] ?? []));
                $uStat      = $userCounts[$rCode] ?? ['total' => 0, 'active' => 0];
                $isSel      = $activeRole === $rCode;
                ?>
                <div class="col-6 col-md-4 col-xl">
                    <a href="<?= base_url('master/rbac?role=' . urlencode($rCode)) ?>"
                       class="rbac-role-pill h-100 <?= $isSel ? 'active' : '' ?>">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <span class="badge border <?= esc($meta['badge_class']) ?>">
                                <i class="bi <?= esc($meta['icon']) ?> me-1"></i><?= esc($meta['label']) ?>
                            </span>
                            <?php if (! empty($meta['is_locked'])): ?>
                                <i class="bi bi-lock-fill text-teal" title="Akses Penuh Terkunci"></i>
                            <?php endif; ?>
                        </div>
                        <div class="d-flex justify-content-between align-items-end mt-2">
                            <div>
                                <div class="fw-bold fs-5 tabular-nums lh-1">
                                    <?= $cntAllowed ?><span class="text-muted fw-normal fs-6"> / <?= (int) $totalMenus ?></span>
                                </div>
                                <small class="text-muted" style="font-size:0.74rem;">menu aktif</small>
                            </div>
                            <small class="text-muted tabular-nums" style="font-size:0.74rem;">
                                <i class="bi bi-person me-1"></i><?= $uStat['active'] ?> user
                            </small>
                        </div>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Permission Checklist for Selected Role -->
        <form action="<?= base_url('master/rbac/save') ?>" method="post" id="formSingleRbac">
            <?= csrf_field() ?>
            <input type="hidden" name="save_mode" value="single">
            <input type="hidden" name="role_code" value="<?= esc($activeRole) ?>">

            <div class="kl-card">
                <div class="kl-card-header flex-wrap gap-2">
                    <div>
                        <h6 class="mb-0 fw-bold">
                            <i class="bi <?= esc($activeMeta['icon']) ?> text-teal me-2"></i>
                            Hak Akses Role: <?= esc($activeMeta['label']) ?>
                            <span class="badge bg-teal-soft text-teal ms-2 tabular-nums" id="liveSelectedCount">
                                <?= $enabledCount ?> / <?= (int) $totalMenus ?> Menu
                            </span>
                        </h6>
                        <small class="text-muted"><?= esc($activeMeta['description']) ?></small>
                    </div>

                    <?php if (! $isRoleLocked): ?>
                        <div class="d-flex flex-wrap gap-2">
                            <button type="button" class="btn btn-light btn-sm border" id="btnCheckAllRole">
                                <i class="bi bi-check2-all me-1"></i>Pilih Semua
                            </button>
                            <button type="button" class="btn btn-light btn-sm border" id="btnUncheckAllRole">
                                <i class="bi bi-x-lg me-1"></i>Kosongkan
                            </button>
                            <button type="button" class="btn btn-outline-secondary btn-sm js-reset-rbac"
                                    data-role="<?= esc($activeRole) ?>" data-label="<?= esc($activeMeta['label']) ?>">
                                <i class="bi bi-arrow-counterclockwise me-1"></i>Reset Default
                            </button>
                            <button type="submit" class="btn btn-teal btn-sm px-3">
                                <i class="bi bi-save me-1"></i>Simpan Hak Akses
                            </button>
                        </div>
                    <?php else: ?>
                        <span class="badge badge-teal py-2 px-3">
                            <i class="bi bi-lock-fill me-1"></i>Administrator Selalu Akses Penuh
                        </span>
                    <?php endif; ?>
                </div>

                <div class="kl-card-body">
                    <?php if ($isRoleLocked): ?>
                        <div class="alert alert-info border small mb-4">
                            <i class="bi bi-info-circle-fill me-2"></i>
                            Role <strong>Administrator</strong> dikunci memiliki seluruh hak akses agar pengaturan sistem &amp; RBAC tidak pernah terkunci secara tidak sengaja. Silakan pilih role <strong>Dokter</strong>, <strong>Perawat / Bidan</strong>, <strong>Pendaftaran &amp; Kasir</strong>, atau <strong>Apoteker / Farmasi</strong> di atas untuk menyesuaikan hak aksesnya.
                        </div>
                    <?php endif; ?>

                    <div class="row g-4">
                        <?php foreach ($menuGroups as $group): ?>
                            <?php
                            $groupKeys    = array_column($group['items'], 'key');
                            $groupChecked = 0;
                            foreach ($groupKeys as $gk) {
                                if (! empty($rolePerms[$gk])) {
                                    $groupChecked++;
                                }
                            }
                            $allGroupOn = $groupChecked === count($groupKeys);
                            ?>
                            <div class="col-lg-6">
                                <div class="border rounded-3 p-3 h-100 bg-light-subtle">
                                    <div class="d-flex justify-content-between align-items-center pb-2 mb-3 border-bottom">
                                        <h6 class="mb-0 fw-bold text-dark">
                                            <i class="bi <?= esc($group['icon']) ?> text-teal me-2"></i><?= esc($group['title']) ?>
                                        </h6>
                                        <?php if (! $isRoleLocked): ?>
                                            <div class="form-check mb-0">
                                                <input class="form-check-input js-group-toggle" type="checkbox"
                                                       id="grp_<?= esc($group['key']) ?>"
                                                       data-group="<?= esc($group['key']) ?>"
                                                       <?= $allGroupOn ? 'checked' : '' ?>>
                                                <label class="form-check-label small fw-semibold text-muted" for="grp_<?= esc($group['key']) ?>">
                                                    Pilih Grup
                                                </label>
                                            </div>
                                        <?php endif; ?>
                                    </div>

                                    <div class="d-flex flex-column gap-2">
                                        <?php foreach ($group['items'] as $item): ?>
                                            <?php
                                            $mKey      = $item['key'];
                                            $isChecked = $isRoleLocked || ! empty($rolePerms[$mKey]);
                                            $inputId   = 'perm_' . $mKey;
                                            ?>
                                            <label for="<?= esc($inputId) ?>"
                                                   class="rbac-perm-row d-flex justify-content-between align-items-center gap-3 <?= $isChecked ? 'is-checked' : '' ?>">
                                                <div class="d-flex align-items-start gap-2">
                                                    <span class="rounded-2 bg-teal-soft text-teal d-inline-flex align-items-center justify-content-center flex-shrink-0 mt-1"
                                                          style="width:30px;height:30px;">
                                                        <i class="bi <?= esc($item['icon']) ?>"></i>
                                                    </span>
                                                    <div>
                                                        <div class="fw-semibold small text-dark"><?= esc($item['label']) ?></div>
                                                        <div class="text-muted" style="font-size:0.75rem;"><?= esc($item['desc']) ?></div>
                                                    </div>
                                                </div>
                                                <div class="form-check form-switch m-0 flex-shrink-0">
                                                    <input class="form-check-input js-perm-checkbox"
                                                           type="checkbox"
                                                           role="switch"
                                                           id="<?= esc($inputId) ?>"
                                                           name="permissions[]"
                                                           value="<?= esc($mKey) ?>"
                                                           data-group="<?= esc($group['key']) ?>"
                                                           <?= $isChecked ? 'checked' : '' ?>
                                                           <?= $isRoleLocked ? 'disabled' : '' ?>>
                                                </div>
                                            </label>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <?php if (! $isRoleLocked): ?>
                    <div class="kl-card-footer bg-white border-top px-4 py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <small class="text-muted">
                            <i class="bi bi-info-circle me-1"></i>Perubahan langsung aktif untuk semua user dengan role <strong><?= esc($activeMeta['label']) ?></strong> setelah disimpan.
                        </small>
                        <button type="submit" class="btn btn-teal px-4">
                            <i class="bi bi-save me-1"></i>Simpan Hak Akses <?= esc($activeMeta['label']) ?>
                        </button>
                    </div>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <!-- TAB 2: MATRIKS PERBANDINGAN SEMUA ROLE -->
    <div class="tab-pane fade <?= $activeTab === 'matrix' ? 'show active' : '' ?>" id="tabMatrix">
        <form action="<?= base_url('master/rbac/save') ?>" method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="save_mode" value="matrix">

            <div class="kl-card">
                <div class="kl-card-header flex-wrap gap-2">
                    <div>
                        <h6 class="mb-0 fw-bold"><i class="bi bi-table text-teal me-2"></i>Matriks Hak Akses Seluruh Role</h6>
                        <small class="text-muted">Bandingkan dan ubah hak akses seluruh role sekaligus dalam satu tabel.</small>
                    </div>
                    <div class="d-flex gap-2 flex-wrap">
                        <button type="button" class="btn btn-outline-secondary btn-sm js-reset-rbac"
                                data-role="all" data-label="Seluruh Role">
                            <i class="bi bi-arrow-counterclockwise me-1"></i>Reset Semua Default
                        </button>
                        <button type="submit" class="btn btn-teal btn-sm px-3">
                            <i class="bi bi-save me-1"></i>Simpan Semua Perubahan Matriks
                        </button>
                    </div>
                </div>

                <div class="kl-card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-4" style="min-width:260px;">Menu / Fitur Sistem</th>
                                    <?php foreach ($roles as $rCode => $meta): ?>
                                        <th class="text-center" style="min-width:125px;">
                                            <div class="small fw-bold"><?= esc($meta['label']) ?></div>
                                            <?php if (! empty($meta['is_locked'])): ?>
                                                <span class="badge badge-teal" style="font-size:0.65rem;">Full Access</span>
                                            <?php endif; ?>
                                        </th>
                                    <?php endforeach; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($menuGroups as $group): ?>
                                    <tr class="table-secondary bg-opacity-25">
                                        <td colspan="<?= count($roles) + 1 ?>" class="ps-4 fw-bold small text-teal py-2">
                                            <i class="bi <?= esc($group['icon']) ?> me-1"></i><?= esc($group['title']) ?>
                                        </td>
                                    </tr>
                                    <?php foreach ($group['items'] as $item): ?>
                                        <tr>
                                            <td class="ps-4">
                                                <div class="fw-semibold small text-dark">
                                                    <i class="bi <?= esc($item['icon']) ?> text-muted me-1"></i><?= esc($item['label']) ?>
                                                </div>
                                                <div class="text-muted" style="font-size:0.72rem;"><?= esc($item['desc']) ?></div>
                                            </td>
                                            <?php foreach ($roles as $rCode => $meta): ?>
                                                <?php
                                                $locked    = ! empty($meta['is_locked']);
                                                $isChecked = $locked || ! empty($matrix[$rCode][$item['key']]);
                                                ?>
                                                <td class="text-center">
                                                    <?php if ($locked): ?>
                                                        <i class="bi bi-check-circle-fill text-teal fs-5" title="Selalu aktif"></i>
                                                    <?php else: ?>
                                                        <div class="form-check form-switch d-inline-block m-0">
                                                            <input class="form-check-input"
                                                                   type="checkbox"
                                                                   role="switch"
                                                                   name="matrix[<?= esc($rCode) ?>][]"
                                                                   value="<?= esc($item['key']) ?>"
                                                                   <?= $isChecked ? 'checked' : '' ?>>
                                                        </div>
                                                    <?php endif; ?>
                                                </td>
                                            <?php endforeach; ?>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="kl-card-footer bg-white border-top px-4 py-3 d-flex justify-content-end">
                    <button type="submit" class="btn btn-teal px-4">
                        <i class="bi bi-save me-1"></i>Simpan Semua Perubahan Matriks
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Hidden Form Reset Default -->
<form action="<?= base_url('master/rbac/reset') ?>" method="post" id="formResetRbac" class="d-none">
    <?= csrf_field() ?>
    <input type="hidden" name="role_code" id="resetRoleCode" value="all">
</form>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
$(function () {
    const totalMenus = <?= (int) $totalMenus ?>;

    function refreshCountsAndStyles() {
        const checkedCount = $('.js-perm-checkbox:checked').length;
        $('#liveSelectedCount').text(checkedCount + ' / ' + totalMenus + ' Menu');

        $('.js-perm-checkbox').each(function () {
            $(this).closest('.rbac-perm-row').toggleClass('is-checked', $(this).is(':checked'));
        });

        $('.js-group-toggle').each(function () {
            const grp = $(this).data('group');
            const totalInGrp = $('.js-perm-checkbox[data-group="' + grp + '"]').length;
            const checkedInGrp = $('.js-perm-checkbox[data-group="' + grp + '"]:checked').length;
            $(this).prop('checked', totalInGrp > 0 && checkedInGrp === totalInGrp);
        });
    }

    $('.js-perm-checkbox').on('change', refreshCountsAndStyles);

    $('.js-group-toggle').on('change', function () {
        const grp = $(this).data('group');
        const on = $(this).is(':checked');
        $('.js-perm-checkbox[data-group="' + grp + '"]').prop('checked', on);
        refreshCountsAndStyles();
    });

    $('#btnCheckAllRole').on('click', function () {
        $('.js-perm-checkbox:not(:disabled)').prop('checked', true);
        refreshCountsAndStyles();
    });

    $('#btnUncheckAllRole').on('click', function () {
        $('.js-perm-checkbox:not(:disabled)').prop('checked', false);
        refreshCountsAndStyles();
    });

    $('.js-reset-rbac').on('click', function () {
        const roleCode = $(this).data('role');
        const label = $(this).data('label');
        Swal.fire({
            title: 'Reset Hak Akses?',
            text: 'Kembalikan hak akses ' + label + ' ke pengaturan standar awal klinik?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#0f766e',
            cancelButtonColor: '#64748b',
            confirmButtonText: 'Ya, Reset Default',
            cancelButtonText: 'Batal'
        }).then((res) => {
            if (res.isConfirmed) {
                $('#resetRoleCode').val(roleCode);
                $('#formResetRbac').submit();
            }
        });
    });
});
</script>
<?= $this->endSection() ?>
