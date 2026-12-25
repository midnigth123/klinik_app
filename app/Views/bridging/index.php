<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<ul class="nav kl-rme-tabs mb-3" id="bridgingTabs" role="tablist">
    <li class="nav-item">
        <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tabConfig" type="button">
            <i class="bi bi-sliders me-1"></i>1. Konfigurasi &amp; Test Koneksi
        </button>
    </li>
    <li class="nav-item">
        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabSyncVisits" type="button">
            <i class="bi bi-cloud-upload me-1"></i>2. Sinkronisasi Kunjungan
            <span class="badge badge-teal ms-1 tabular-nums"><?= count($recentVisits) ?></span>
        </button>
    </li>
    <li class="nav-item">
        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabBridgingLogs" type="button">
            <i class="bi bi-journal-code me-1"></i>3. Log Transaksi API
            <span class="badge bg-light text-dark border ms-1 tabular-nums"><?= count($logs) ?></span>
        </button>
    </li>
</ul>

<div class="tab-content">
    <!-- TAB 1: KONFIGURASI -->
    <div class="tab-pane fade show active" id="tabConfig">
        <div class="row g-3">
            <!-- SATUSEHAT -->
            <div class="col-lg-6">
                <div class="kl-card h-100">
                    <div class="kl-card-header">
                        <div class="d-flex align-items-center gap-2">
                            <span class="rounded-3 bg-teal-soft text-teal d-inline-flex align-items-center justify-content-center" style="width:34px;height:34px;">
                                <i class="bi bi-shield-check"></i>
                            </span>
                            <div>
                                <h6 class="mb-0 fw-bold">SATUSEHAT Kemenkes (FHIR R4)</h6>
                                <small class="text-muted">OAuth2 Client Credentials &bull; Encounter / Condition</small>
                            </div>
                        </div>
                        <span class="badge <?= $ssConfig['is_enabled'] ? 'badge-emerald' : 'bg-light text-muted border' ?>">
                            <?= $ssConfig['is_enabled'] ? 'Aktif' : 'Nonaktif' ?>
                        </span>
                    </div>
                    <div class="kl-card-body">
                        <form action="<?= base_url('bridging/satusehat/save') ?>" method="post" autocomplete="off">
                            <?= csrf_field() ?>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Environment</label>
                                    <select name="environment" class="form-select form-select-sm">
                                        <option value="simulation" <?= $ssConfig['environment'] === 'simulation' ? 'selected' : '' ?>>Simulasi / Demo Lokal (Tanpa API)</option>
                                        <option value="sandbox" <?= $ssConfig['environment'] === 'sandbox' ? 'selected' : '' ?>>Sandbox / Staging</option>
                                        <option value="production" <?= $ssConfig['environment'] === 'production' ? 'selected' : '' ?>>Production</option>
                                    </select>
                                </div>
                                <div class="col-md-6 d-flex align-items-end">
                                    <div class="form-check form-switch mb-1">
                                        <input class="form-check-input" type="checkbox" name="is_enabled" value="1" id="ssEnable" <?= $ssConfig['is_enabled'] ? 'checked' : '' ?>>
                                        <label class="form-check-label small fw-semibold" for="ssEnable">Aktifkan Bridging SATUSEHAT</label>
                                    </div>
                                </div>
                                <div class="col-12">
                                    <label class="form-label small fw-semibold">Organization ID</label>
                                    <input type="text" name="org_id" class="form-control form-control-sm" value="<?= esc($ssConfig['org_id']) ?>" placeholder="Contoh: 10000001">
                                </div>
                                <div class="col-12">
                                    <label class="form-label small fw-semibold">Client ID</label>
                                    <input type="text" name="client_id" class="form-control form-control-sm" value="<?= esc($ssConfig['client_id']) ?>" placeholder="Masukkan Client ID SATUSEHAT">
                                </div>
                                <div class="col-12">
                                    <label class="form-label small fw-semibold">Client Secret</label>
                                    <input type="password" name="client_secret" autocomplete="new-password" class="form-control form-control-sm" value="<?= esc($ssConfig['client_secret']) ?>" placeholder="Masukkan Client Secret SATUSEHAT">
                                </div>
                                <div class="col-12 d-flex flex-wrap gap-2">
                                    <button type="submit" class="btn btn-teal btn-sm"><i class="bi bi-save me-1"></i>Simpan Konfigurasi</button>
                                    <button type="button" class="btn btn-outline-teal btn-sm" id="btnTestSatuSehat"><i class="bi bi-plug me-1"></i>Test Koneksi OAuth2</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- BPJS PCARE -->
            <div class="col-lg-6">
                <div class="kl-card h-100">
                    <div class="kl-card-header">
                        <div class="d-flex align-items-center gap-2">
                            <span class="rounded-3 bg-emerald-soft text-emerald d-inline-flex align-items-center justify-content-center" style="width:34px;height:34px;">
                                <i class="bi bi-hospital"></i>
                            </span>
                            <div>
                                <h6 class="mb-0 fw-bold">BPJS Kesehatan (PCare FKTP)</h6>
                                <small class="text-muted">HMAC-SHA256 + AES-256-CBC &bull; Cek Peserta &amp; Kunjungan</small>
                            </div>
                        </div>
                        <span class="badge <?= $bpjsConfig['is_enabled'] ? 'badge-emerald' : 'bg-light text-muted border' ?>">
                            <?= $bpjsConfig['is_enabled'] ? 'Aktif' : 'Nonaktif' ?>
                        </span>
                    </div>
                    <div class="kl-card-body">
                        <form action="<?= base_url('bridging/bpjs/save') ?>" method="post" autocomplete="off">
                            <?= csrf_field() ?>
                            <div class="row g-2">
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Environment</label>
                                    <select name="environment" class="form-select form-select-sm">
                                        <option value="simulation" <?= $bpjsConfig['environment'] === 'simulation' ? 'selected' : '' ?>>Simulasi / Demo Lokal (Tanpa API)</option>
                                        <option value="sandbox" <?= $bpjsConfig['environment'] === 'sandbox' ? 'selected' : '' ?>>Sandbox (UAT BPJS)</option>
                                        <option value="production" <?= $bpjsConfig['environment'] === 'production' ? 'selected' : '' ?>>Production</option>
                                    </select>
                                </div>
                                <div class="col-md-6 d-flex align-items-end">
                                    <div class="form-check form-switch mb-1">
                                        <input class="form-check-input" type="checkbox" name="is_enabled" value="1" id="bpjsEnable" <?= $bpjsConfig['is_enabled'] ? 'checked' : '' ?>>
                                        <label class="form-check-label small fw-semibold" for="bpjsEnable">Aktifkan Bridging PCare</label>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Cons ID</label>
                                    <input type="text" name="cons_id" class="form-control form-control-sm" value="<?= esc($bpjsConfig['cons_id']) ?>">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Secret Key</label>
                                    <input type="password" name="secret_key" autocomplete="new-password" class="form-control form-control-sm" value="<?= esc($bpjsConfig['secret_key']) ?>">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">User Key</label>
                                    <input type="password" name="user_key" autocomplete="new-password" class="form-control form-control-sm" value="<?= esc($bpjsConfig['user_key']) ?>">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Kode PPK</label>
                                    <input type="text" name="kd_ppk" class="form-control form-control-sm" value="<?= esc($bpjsConfig['kd_ppk']) ?>">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Username PCare</label>
                                    <input type="text" name="pcare_username" autocomplete="off" class="form-control form-control-sm" value="<?= esc($bpjsConfig['pcare_username']) ?>">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Password PCare</label>
                                    <input type="password" name="pcare_password" autocomplete="new-password" class="form-control form-control-sm" value="<?= esc($bpjsConfig['pcare_password']) ?>">
                                </div>
                                <div class="col-12 d-flex flex-wrap gap-2 mt-2">
                                    <button type="submit" class="btn btn-teal btn-sm"><i class="bi bi-save me-1"></i>Simpan Konfigurasi</button>
                                    <button type="button" class="btn btn-outline-teal btn-sm" id="btnTestBpjs"><i class="bi bi-plug me-1"></i>Test Koneksi PCare</button>
                                </div>
                            </div>
                        </form>

                        <hr class="my-3">
                        <div class="small fw-bold mb-2"><i class="bi bi-person-vcard text-teal me-1"></i>Uji Cek Kepesertaan BPJS (Real-Time)</div>
                        <div class="input-group input-group-sm">
                            <select id="bpjsLookupMode" class="form-select" style="max-width:110px;">
                                <option value="noka">No. Kartu</option>
                                <option value="nik">NIK</option>
                            </select>
                            <input type="text" id="bpjsLookupNum" class="form-control" placeholder="Masukkan No. Kartu BPJS / NIK...">
                            <button type="button" class="btn btn-teal" id="btnCheckPeserta">Cek</button>
                        </div>
                        <div id="bpjsLookupResult" class="mt-2 small"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- TAB 2: SINKRONISASI KUNJUNGAN -->
    <div class="tab-pane fade" id="tabSyncVisits">
        <div class="kl-card">
            <div class="kl-card-header">
                <h6 class="mb-0 fw-bold"><i class="bi bi-cloud-upload text-teal me-2"></i>Kirim Data Kunjungan ke SATUSEHAT / BPJS PCare</h6>
            </div>
            <div class="kl-card-body">
                <div class="table-responsive">
                    <table class="table table-hover align-middle js-datatable">
                        <thead>
                            <tr>
                                <th>Kunjungan</th>
                                <th>Pasien</th>
                                <th>Poli &amp; Dokter</th>
                                <th>Encounter SATUSEHAT</th>
                                <th class="text-end">Aksi Kirim</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentVisits as $v): ?>
                                <tr>
                                    <td>
                                        <div class="fw-bold tabular-nums"><?= esc($v['no_registrasi']) ?></div>
                                        <small class="text-muted"><?= format_tgl_indo($v['visit_date']) ?></small>
                                    </td>
                                    <td>
                                        <div class="fw-semibold"><?= esc($v['patient_name']) ?></div>
                                        <small class="text-muted tabular-nums">
                                            NIK: <?= esc($v['nik'] ?: '-') ?> &bull; BPJS: <?= esc($v['no_bpjs'] ?: '-') ?>
                                        </small>
                                    </td>
                                    <td>
                                        <div class="fw-medium"><?= esc($v['poly_name']) ?></div>
                                        <small class="text-muted"><?= esc($v['doctor_name']) ?></small>
                                    </td>
                                    <td>
                                        <?php if (! empty($v['encounter_ihs_id'])): ?>
                                            <span class="badge badge-emerald tabular-nums"><?= esc($v['encounter_ihs_id']) ?></span>
                                        <?php else: ?>
                                            <span class="badge bg-light text-muted border">Belum dikirim</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end">
                                        <div class="d-inline-flex gap-1">
                                            <button type="button" class="btn btn-outline-teal btn-sm js-push-ss" data-id="<?= (int) $v['id'] ?>">
                                                <i class="bi bi-send me-1"></i>SATUSEHAT
                                            </button>
                                            <?php if ($v['guarantor_type'] === 'bpjs'): ?>
                                                <button type="button" class="btn btn-outline-success btn-sm js-push-bpjs" data-id="<?= (int) $v['id'] ?>">
                                                    <i class="bi bi-send me-1"></i>PCare
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- TAB 3: LOG TRANSAKSI API -->
    <div class="tab-pane fade" id="tabBridgingLogs">
        <div class="kl-card">
            <div class="kl-card-header">
                <h6 class="mb-0 fw-bold"><i class="bi bi-journal-code text-teal me-2"></i>50 Log Transaksi API Terakhir</h6>
            </div>
            <div class="kl-card-body">
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle js-datatable">
                        <thead>
                            <tr>
                                <th>Waktu</th>
                                <th>Provider</th>
                                <th>Resource</th>
                                <th>HTTP</th>
                                <th>Status</th>
                                <th>Keterangan / External ID</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($logs as $lg): ?>
                                <tr>
                                    <td class="small tabular-nums"><?= format_tgl_indo($lg['created_at'], true) ?></td>
                                    <td><span class="badge bg-light text-dark border text-uppercase"><?= esc($lg['provider']) ?></span></td>
                                    <td class="fw-semibold small"><?= esc($lg['resource_type']) ?></td>
                                    <td class="tabular-nums small"><?= (int) $lg['response_code'] ?></td>
                                    <td>
                                        <span class="badge <?= $lg['status'] === 'success' ? 'badge-emerald' : 'badge-rose' ?>">
                                            <?= strtoupper(esc($lg['status'])) ?>
                                        </span>
                                    </td>
                                    <td class="small">
                                        <?= esc($lg['external_id'] ?: ($lg['error_message'] ?: '-')) ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
$(function () {
    $('#btnTestSatuSehat').on('click', function () {
        const $btn = $(this);
        KlinikUI.setBtnLoading($btn, true, 'Menguji...');
        $.post('<?= base_url('bridging/satusehat/test') ?>')
            .done(r => KlinikUI.toastSuccess(r.message))
            .fail(x => KlinikUI.toastError(x.responseJSON?.message))
            .always(() => KlinikUI.setBtnLoading($btn, false));
    });

    $('#btnTestBpjs').on('click', function () {
        const $btn = $(this);
        KlinikUI.setBtnLoading($btn, true, 'Menguji...');
        $.post('<?= base_url('bridging/bpjs/test') ?>')
            .done(r => KlinikUI.toastSuccess(r.message))
            .fail(x => KlinikUI.toastError(x.responseJSON?.message))
            .always(() => KlinikUI.setBtnLoading($btn, false));
    });

    $('#btnCheckPeserta').on('click', function () {
        const $btn = $(this);
        const num = $('#bpjsLookupNum').val().trim();
        const mode = $('#bpjsLookupMode').val();
        if (!num) return KlinikUI.toastError('Masukkan nomor kartu atau NIK terlebih dahulu.');
        KlinikUI.setBtnLoading($btn, true, 'Cek...');
        $.post('<?= base_url('bridging/bpjs/peserta') ?>', { number: num, mode: mode })
            .done(r => {
                const p = (r.data && r.data.peserta) || r.peserta || {};
                const jns = (p.jnsPeserta && p.jnsPeserta.nama) ? p.jnsPeserta.nama : '-';
                const fktp = (p.kdProviderPst && p.kdProviderPst.nmProvider) ? p.kdProviderPst.nmProvider : '-';
                $('#bpjsLookupResult').html(
                    '<div class="p-2 rounded bg-emerald-soft border border-success-subtle text-dark">' +
                    '<div><strong>' + (p.nama || '-') + '</strong> (' + (p.noKartu || '-') + ') &bull; Status: <span class="badge badge-emerald">' + (p.ketAktif || '-') + '</span></div>' +
                    '<div class="text-muted mt-1" style="font-size:0.75rem;">Jenis: ' + jns + ' &bull; Faskes Tk.1: ' + fktp + '</div>' +
                    '</div>'
                );
            })
            .fail(x => {
                $('#bpjsLookupResult').html('<div class="text-danger small">' + (x.responseJSON?.message || 'Gagal') + '</div>');
            })
            .always(() => KlinikUI.setBtnLoading($btn, false));
    });

    $('.js-push-ss').on('click', function () {
        const $btn = $(this);
        KlinikUI.setBtnLoading($btn, true, 'Kirim...');
        $.post('<?= base_url('bridging/satusehat/push/') ?>' + $btn.data('id'))
            .done(r => { KlinikUI.toastSuccess(r.message); setTimeout(() => location.reload(), 800); })
            .fail(x => KlinikUI.toastError(x.responseJSON?.message))
            .always(() => KlinikUI.setBtnLoading($btn, false));
    });

    $('.js-push-bpjs').on('click', function () {
        const $btn = $(this);
        KlinikUI.setBtnLoading($btn, true, 'Kirim...');
        $.post('<?= base_url('bridging/bpjs/push/') ?>' + $btn.data('id'))
            .done(r => { KlinikUI.toastSuccess(r.message); setTimeout(() => location.reload(), 800); })
            .fail(x => KlinikUI.toastError(x.responseJSON?.message))
            .always(() => KlinikUI.setBtnLoading($btn, false));
    });
});
</script>
<?= $this->endSection() ?>
