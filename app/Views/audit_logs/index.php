<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="kl-card mb-3">
    <div class="kl-card-body py-3">
        <form method="get" action="<?= base_url('audit-logs') ?>" class="row g-2 align-items-end">
            <div class="col-md-2">
                <label class="form-label small fw-semibold mb-1">Dari Tanggal</label>
                <input type="date" name="date_from" class="form-control form-control-sm" value="<?= esc($filterDateFrom ?? '') ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold mb-1">Sampai Tanggal</label>
                <input type="date" name="date_to" class="form-control form-control-sm" value="<?= esc($filterDateTo ?? '') ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold mb-1">Filter Aksi</label>
                <select name="action" class="form-select form-select-sm">
                    <option value="">Semua Aksi</option>
                    <?php foreach ($actions as $a): ?>
                        <option value="<?= esc($a) ?>" <?= $filterAction === $a ? 'selected' : '' ?>><?= esc($a) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold mb-1">Filter Tabel</label>
                <select name="table_name" class="form-select form-select-sm">
                    <option value="">Semua Tabel</option>
                    <?php foreach ($tables as $t): ?>
                        <option value="<?= esc($t) ?>" <?= $filterTable === $t ? 'selected' : '' ?>><?= esc($t) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3 d-flex flex-wrap gap-1 justify-content-md-end">
                <button type="submit" class="btn btn-teal btn-sm"><i class="bi bi-funnel me-1"></i>Filter</button>
                <a href="<?= base_url('audit-logs') ?>" class="btn btn-light btn-sm border">Reset</a>
                <a href="<?= base_url('audit-logs?' . http_build_query(array_filter(['action' => $filterAction, 'table_name' => $filterTable, 'date_from' => $filterDateFrom ?? '', 'date_to' => $filterDateTo ?? '', 'export' => 'csv']))) ?>" class="btn btn-outline-teal btn-sm">
                    <i class="bi bi-download me-1"></i>CSV
                </a>
            </div>
        </form>
    </div>
</div>

<div class="kl-card">
    <div class="kl-card-header">
        <h6 class="mb-0 fw-bold"><i class="bi bi-journal-text text-teal me-2"></i>Log Aktivitas Sistem (<?= count($logs) ?> Data)</h6>
    </div>
    <div class="kl-card-body">
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle js-datatable">
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>User &amp; Role</th>
                        <th>Aksi</th>
                        <th>Tabel / Record</th>
                        <th>Deskripsi</th>
                        <th>IP</th>
                        <th class="text-end">Payload</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($logs as $l): ?>
                        <tr>
                            <td class="tabular-nums small text-nowrap"><?= format_tgl_indo($l['created_at'], true) ?></td>
                            <td class="small">
                                <div class="fw-semibold"><?= esc($l['user_name']) ?></div>
                                <span class="badge bg-light text-dark border"><?= esc($l['user_role']) ?></span>
                            </td>
                            <td><span class="badge badge-teal"><?= esc($l['action']) ?></span></td>
                            <td class="small"><code><?= esc($l['table_name']) ?></code> #<?= esc($l['record_id'] ?: '-') ?></td>
                            <td class="small"><?= esc($l['description']) ?></td>
                            <td class="tabular-nums small text-muted"><?= esc($l['ip_address']) ?></td>
                            <td class="text-end">
                                <?php if ($l['old_data'] || $l['new_data']): ?>
                                    <button type="button" class="btn btn-light btn-sm border py-0 js-view-log"
                                        data-old='<?= esc($l['old_data'] ?: '{}', 'attr') ?>'
                                        data-new='<?= esc($l['new_data'] ?: '{}', 'attr') ?>'>
                                        JSON
                                    </button>
                                <?php else: ?>
                                    <span class="text-muted small">-</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Payload -->
<div class="modal fade" id="modalAuditPayload" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Detail Data Lama &amp; Baru (Audit Log)</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="fw-bold small mb-1 text-muted">Data Lama (old_data)</div>
                        <pre id="auditOldJson" class="p-2 bg-light border rounded small" style="max-height:360px;overflow:auto;"></pre>
                    </div>
                    <div class="col-md-6">
                        <div class="fw-bold small mb-1 text-teal">Data Baru (new_data)</div>
                        <pre id="auditNewJson" class="p-2 bg-light border rounded small" style="max-height:360px;overflow:auto;"></pre>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
$(document).on('click', '.js-view-log', function () {
    const pretty = (raw) => {
        try { return JSON.stringify(typeof raw === 'string' ? JSON.parse(raw) : raw, null, 2); }
        catch (e) { return String(raw); }
    };
    $('#auditOldJson').text(pretty($(this).attr('data-old')));
    $('#auditNewJson').text(pretty($(this).attr('data-new')));
    new bootstrap.Modal(document.getElementById('modalAuditPayload')).show();
});
</script>
<?= $this->endSection() ?>
