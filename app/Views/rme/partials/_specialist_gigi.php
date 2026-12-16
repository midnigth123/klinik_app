<?php
$odontoRaw  = (string) ($specData['gigi_odontogram_json'] ?? '{}');
$odontoInit = json_decode($odontoRaw, true);
if (! is_array($odontoInit)) {
    $odontoInit = [];
}

// Cari riwayat odontogram gigi terakhir dari kunjungan sebelumnya
$lastDentalHistory = null;
foreach ($previousAssessments ?? [] as $pa) {
    if (($pa['assess_specialist_type'] ?? '') === 'gigi' && ! empty($pa['specialist_data_json'])) {
        $prevSpec = json_decode((string) $pa['specialist_data_json'], true) ?: [];
        $prevMap  = json_decode((string) ($prevSpec['gigi_odontogram_json'] ?? '{}'), true) ?: [];
        if ($prevMap !== [] || ! empty($prevSpec['gigi_odontogram'])) {
            $lastDentalHistory = [
                'date'     => $pa['visit_datetime'],
                'map'      => $prevMap,
                'summary'  => (string) ($prevSpec['gigi_odontogram'] ?? ''),
                'gingiva'  => (string) ($prevSpec['gigi_gingiva'] ?? ''),
                'oklusi'   => (string) ($prevSpec['gigi_oklusi'] ?? ''),
                'rencana'  => (string) ($prevSpec['gigi_rencana'] ?? ''),
            ];
            break;
        }
    }
}

$permUpperRight = [18, 17, 16, 15, 14, 13, 12, 11];
$permUpperLeft  = [21, 22, 23, 24, 25, 26, 27, 28];
$permLowerRight = [48, 47, 46, 45, 44, 43, 42, 41];
$permLowerLeft  = [31, 32, 33, 34, 35, 36, 37, 38];

$decUpperRight  = [55, 54, 53, 52, 51];
$decUpperLeft   = [61, 62, 63, 64, 65];
$decLowerRight  = [85, 84, 83, 82, 81];
$decLowerLeft   = [71, 72, 73, 74, 75];

$hasDeciduousData = false;
foreach (array_merge($decUpperRight, $decUpperLeft, $decLowerRight, $decLowerLeft) as $dt) {
    if (isset($odontoInit[(string) $dt])) {
        $hasDeciduousData = true;
        break;
    }
}
?>
<style>
    .odonto-board {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 14px;
    }
    .odonto-palette .btn-tool {
        border: 1px solid #cbd5e1;
        background: #ffffff;
        color: #334155;
        font-size: 0.74rem;
        font-weight: 600;
        padding: 4px 10px;
        border-radius: 999px;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        transition: all 0.15s ease;
    }
    .odonto-palette .btn-tool:hover {
        border-color: #0f766e;
        background: #f0fdfa;
    }
    .odonto-palette .btn-tool.active {
        background: #0f766e;
        color: #ffffff;
        border-color: #0f766e;
        box-shadow: 0 2px 6px rgba(15, 118, 110, 0.25);
    }
    .odonto-dot {
        width: 9px;
        height: 9px;
        border-radius: 50%;
        display: inline-block;
        flex-shrink: 0;
    }
    .odonto-arch-wrap {
        overflow-x: auto;
        padding-bottom: 4px;
    }
    .odonto-row {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 4px;
        min-width: 660px;
    }
    .odonto-midline {
        width: 2px;
        height: 46px;
        background: #cbd5e1;
        margin: 0 6px;
        border-radius: 2px;
    }
    .odonto-tooth {
        width: 38px;
        min-height: 50px;
        border: 1.5px solid #cbd5e1;
        border-radius: 8px;
        background: #ffffff;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: space-between;
        padding: 4px 2px;
        cursor: pointer;
        transition: transform 0.12s ease, box-shadow 0.12s ease, border-color 0.12s ease;
        user-select: none;
    }
    .odonto-tooth:hover {
        transform: translateY(-2px);
        border-color: #0f766e;
        box-shadow: 0 3px 8px rgba(15, 23, 42, 0.08);
    }
    .odonto-tooth.selected-tooth {
        outline: 2px solid #0f766e;
        outline-offset: 1px;
    }
    .odonto-tooth-num {
        font-size: 0.72rem;
        font-weight: 700;
        font-variant-numeric: tabular-nums;
        color: #334155;
        line-height: 1;
    }
    .odonto-tooth-crown {
        width: 22px;
        height: 16px;
        border: 1.5px solid #94a3b8;
        border-radius: 4px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.58rem;
        font-weight: 800;
        letter-spacing: -0.02em;
        background: #f8fafc;
        color: #475569;
    }
    .odonto-tooth-surf {
        font-size: 0.56rem;
        color: #64748b;
        line-height: 1;
        min-height: 8px;
    }
    /* Status colors */
    .odonto-tooth[data-cond="CAR"] { border-color: #e11d48; background: #fff1f2; }
    .odonto-tooth[data-cond="CAR"] .odonto-tooth-crown { background: #e11d48; border-color: #be123c; color: #fff; }
    .odonto-tooth[data-cond="FIL"] { border-color: #0f766e; background: #f0fdfa; }
    .odonto-tooth[data-cond="FIL"] .odonto-tooth-crown { background: #0f766e; border-color: #115e59; color: #fff; }
    .odonto-tooth[data-cond="RCT"] { border-color: #7c3aed; background: #f5f3ff; }
    .odonto-tooth[data-cond="RCT"] .odonto-tooth-crown { background: #7c3aed; border-color: #6d28d9; color: #fff; }
    .odonto-tooth[data-cond="CRN"] { border-color: #2563eb; background: #eff6ff; }
    .odonto-tooth[data-cond="CRN"] .odonto-tooth-crown { background: #2563eb; border-color: #1d4ed8; color: #fff; }
    .odonto-tooth[data-cond="RR"]  { border-color: #ea580c; background: #fff7ed; }
    .odonto-tooth[data-cond="RR"]  .odonto-tooth-crown { background: #ea580c; border-color: #c2410c; color: #fff; }
    .odonto-tooth[data-cond="MIS"] { border-color: #475569; background: #f1f5f9; opacity: 0.78; }
    .odonto-tooth[data-cond="MIS"] .odonto-tooth-crown { background: #475569; border-color: #334155; color: #fff; }
    .odonto-tooth[data-cond="IMP"] { border-color: #d97706; background: #fffbeb; }
    .odonto-tooth[data-cond="IMP"] .odonto-tooth-crown { background: #d97706; border-color: #b45309; color: #fff; }
    .odonto-tooth[data-cond="MOB"] { border-color: #ca8a04; background: #fefce8; }
    .odonto-tooth[data-cond="MOB"] .odonto-tooth-crown { background: #ca8a04; border-color: #a16207; color: #fff; }
</style>

<div class="odonto-board mb-3">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
        <div>
            <div class="fw-bold text-dark small"><i class="bi bi-grid-3x3-gap text-teal me-1"></i>Odontogram Visual Interaktif (Notasi FDI)</div>
            <div class="text-muted" style="font-size: 0.75rem;">
                <?= $assessFinal ? 'Mode baca (Assessment sudah final).' : 'Pilih kondisi di bawah lalu klik gigi untuk menandai, atau pilih gigi untuk mengatur permukaan (M/O/D/V/L) &amp; catatan.' ?>
            </div>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <?php if (! $assessFinal && $lastDentalHistory !== null): ?>
                <button type="button" class="btn btn-outline-teal btn-sm" id="btnCopyPrevOdonto"
                    data-prev-map='<?= esc(json_encode($lastDentalHistory['map'], JSON_UNESCAPED_UNICODE), 'attr') ?>'
                    data-prev-gingiva="<?= esc($lastDentalHistory['gingiva']) ?>"
                    data-prev-oklusi="<?= esc($lastDentalHistory['oklusi']) ?>">
                    <i class="bi bi-clock-history me-1"></i>Salin Odontogram Terakhir (<?= format_tgl_indo($lastDentalHistory['date']) ?>)
                </button>
            <?php endif; ?>
            <button type="button" class="btn btn-light border btn-sm" data-bs-toggle="collapse" data-bs-target="#collapseDeciduousTeeth">
                <i class="bi bi-emoji-smile me-1"></i>Gigi Anak / Sulung (51–85)
            </button>
        </div>
    </div>

    <?php if (! $assessFinal): ?>
        <div class="odonto-palette d-flex flex-wrap gap-1 mb-3 pb-2 border-bottom">
            <button type="button" class="btn-tool active" data-tool="SELECT"><i class="bi bi-cursor"></i> Pilih / Edit Detail</button>
            <button type="button" class="btn-tool" data-tool="CAR"><span class="odonto-dot" style="background:#e11d48"></span> CAR • Karies</button>
            <button type="button" class="btn-tool" data-tool="FIL"><span class="odonto-dot" style="background:#0f766e"></span> FIL • Tambalan</button>
            <button type="button" class="btn-tool" data-tool="RCT"><span class="odonto-dot" style="background:#7c3aed"></span> RCT • Sal. Akar</button>
            <button type="button" class="btn-tool" data-tool="CRN"><span class="odonto-dot" style="background:#2563eb"></span> CRN • Crown</button>
            <button type="button" class="btn-tool" data-tool="RR"><span class="odonto-dot" style="background:#ea580c"></span> RR • Sisa Akar</button>
            <button type="button" class="btn-tool" data-tool="MIS"><span class="odonto-dot" style="background:#475569"></span> MIS • Hilang</button>
            <button type="button" class="btn-tool" data-tool="IMP"><span class="odonto-dot" style="background:#d97706"></span> IMP • Impaksi</button>
            <button type="button" class="btn-tool" data-tool="MOB"><span class="odonto-dot" style="background:#ca8a04"></span> MOB • Goyang</button>
            <button type="button" class="btn-tool" data-tool="NOR"><i class="bi bi-eraser"></i> Normal / Hapus</button>
        </div>
    <?php endif; ?>

    <!-- Gigi Permanen -->
    <div class="odonto-arch-wrap">
        <div class="d-flex justify-content-between text-muted px-2 mb-1" style="font-size:0.7rem;min-width:660px;">
            <span><strong>Kanan Atas (Kuadran 1)</strong></span>
            <span>Garis Tengah</span>
            <span><strong>Kiri Atas (Kuadran 2)</strong></span>
        </div>
        <div class="odonto-row mb-2">
            <?php foreach ($permUpperRight as $t): ?>
                <div class="odonto-tooth" data-tooth="<?= $t ?>">
                    <span class="odonto-tooth-num"><?= $t ?></span>
                    <span class="odonto-tooth-crown">•</span>
                    <span class="odonto-tooth-surf"></span>
                </div>
            <?php endforeach; ?>
            <div class="odonto-midline"></div>
            <?php foreach ($permUpperLeft as $t): ?>
                <div class="odonto-tooth" data-tooth="<?= $t ?>">
                    <span class="odonto-tooth-num"><?= $t ?></span>
                    <span class="odonto-tooth-crown">•</span>
                    <span class="odonto-tooth-surf"></span>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="odonto-row">
            <?php foreach ($permLowerRight as $t): ?>
                <div class="odonto-tooth" data-tooth="<?= $t ?>">
                    <span class="odonto-tooth-surf"></span>
                    <span class="odonto-tooth-crown">•</span>
                    <span class="odonto-tooth-num"><?= $t ?></span>
                </div>
            <?php endforeach; ?>
            <div class="odonto-midline"></div>
            <?php foreach ($permLowerLeft as $t): ?>
                <div class="odonto-tooth" data-tooth="<?= $t ?>">
                    <span class="odonto-tooth-surf"></span>
                    <span class="odonto-tooth-crown">•</span>
                    <span class="odonto-tooth-num"><?= $t ?></span>
                </div>
            <?php endforeach; ?>
        </div>
        <div class="d-flex justify-content-between text-muted px-2 mt-1" style="font-size:0.7rem;min-width:660px;">
            <span><strong>Kanan Bawah (Kuadran 4)</strong></span>
            <span>Gigi Permanen (32 Gigi)</span>
            <span><strong>Kiri Bawah (Kuadran 3)</strong></span>
        </div>
    </div>

    <!-- Gigi Sulung / Anak (Collapsible) -->
    <div class="collapse <?= $hasDeciduousData ? 'show' : '' ?> mt-3 pt-2 border-top" id="collapseDeciduousTeeth">
        <div class="odonto-arch-wrap">
            <div class="text-center text-muted mb-1" style="font-size:0.7rem;min-width:500px;">Gigi Sulung / Anak (Kuadran 5–8)</div>
            <div class="odonto-row mb-2" style="min-width:500px;">
                <?php foreach ($decUpperRight as $t): ?>
                    <div class="odonto-tooth" data-tooth="<?= $t ?>">
                        <span class="odonto-tooth-num"><?= $t ?></span>
                        <span class="odonto-tooth-crown">•</span>
                        <span class="odonto-tooth-surf"></span>
                    </div>
                <?php endforeach; ?>
                <div class="odonto-midline"></div>
                <?php foreach ($decUpperLeft as $t): ?>
                    <div class="odonto-tooth" data-tooth="<?= $t ?>">
                        <span class="odonto-tooth-num"><?= $t ?></span>
                        <span class="odonto-tooth-crown">•</span>
                        <span class="odonto-tooth-surf"></span>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="odonto-row" style="min-width:500px;">
                <?php foreach ($decLowerRight as $t): ?>
                    <div class="odonto-tooth" data-tooth="<?= $t ?>">
                        <span class="odonto-tooth-surf"></span>
                        <span class="odonto-tooth-crown">•</span>
                        <span class="odonto-tooth-num"><?= $t ?></span>
                    </div>
                <?php endforeach; ?>
                <div class="odonto-midline"></div>
                <?php foreach ($decLowerLeft as $t): ?>
                    <div class="odonto-tooth" data-tooth="<?= $t ?>">
                        <span class="odonto-tooth-surf"></span>
                        <span class="odonto-tooth-crown">•</span>
                        <span class="odonto-tooth-num"><?= $t ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Detail Editor Gigi Terpilih -->
    <div id="odontoDetailBox" class="mt-3 p-2 px-3 rounded border bg-light d-none">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
            <div class="fw-bold small text-teal">
                <i class="bi bi-pencil-square me-1"></i>Detail Gigi FDI #<span id="odontoEditToothNum">-</span>
            </div>
            <?php if (! $assessFinal): ?>
                <button type="button" class="btn btn-outline-danger btn-sm py-0" id="btnOdontoClearTooth">
                    <i class="bi bi-trash me-1"></i>Reset Gigi Ini
                </button>
            <?php endif; ?>
        </div>
        <div class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small fw-semibold mb-1">Kondisi Gigi</label>
                <select id="odontoEditCond" class="form-select form-select-sm" <?= $assessFinal ? 'disabled' : '' ?>>
                    <option value="NOR">Normal / Sehat</option>
                    <option value="CAR">CAR — Karies</option>
                    <option value="FIL">FIL — Tambalan</option>
                    <option value="RCT">RCT — Perawatan Saluran Akar</option>
                    <option value="CRN">CRN — Mahkota / Crown</option>
                    <option value="RR">RR — Sisa Akar</option>
                    <option value="MIS">MIS — Hilang / Dicabut</option>
                    <option value="IMP">IMP — Impaksi</option>
                    <option value="MOB">MOB — Goyang / Mobility</option>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold mb-1">Permukaan Terlibat</label>
                <div class="d-flex flex-wrap gap-2">
                    <?php foreach (['M' => 'Mesial', 'O' => 'Oklusal/Insisal', 'D' => 'Distal', 'V' => 'Bukal/Labial', 'L' => 'Lingual/Palatal'] as $sCode => $sLabel): ?>
                        <div class="form-check form-check-inline m-0">
                            <input class="form-check-input js-odonto-surf" type="checkbox" value="<?= $sCode ?>" id="surf_<?= $sCode ?>" <?= $assessFinal ? 'disabled' : '' ?>>
                            <label class="form-check-label small" for="surf_<?= $sCode ?>" title="<?= $sLabel ?>"><?= $sCode ?></label>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="col-md-5">
                <label class="form-label small fw-semibold mb-1">Catatan Spesifik Gigi</label>
                <input type="text" id="odontoEditNote" class="form-control form-control-sm" placeholder="mis: Karies profunda, vitalitas (+), perkusi (-)" <?= $assessFinal ? 'readonly' : '' ?>>
            </div>
        </div>
    </div>

    <!-- Daftar Temuan Odontogram -->
    <div id="odontoFindingsList" class="mt-2 d-flex flex-wrap gap-1"></div>
</div>

<input type="hidden" name="specialist[gigi_odontogram_json]" id="inputOdontoJson" value="<?= esc(json_encode($odontoInit, JSON_UNESCAPED_UNICODE)) ?>">

<div class="row g-2">
    <div class="col-md-6">
        <label class="form-label small fw-semibold">Ringkasan Odontogram (Otomatis / Manual)</label>
        <input type="text" name="specialist[gigi_odontogram]" id="inputOdontoSummary" class="form-control form-control-sm" value="<?= esc($specData['gigi_odontogram'] ?? '') ?>" placeholder="Otomatis terisi dari odontogram visual di atas">
    </div>
    <div class="col-md-3">
        <label class="form-label small fw-semibold">Kondisi Gingiva &amp; Mukosa</label>
        <input type="text" name="specialist[gigi_gingiva]" id="inputGigiGingiva" class="form-control form-control-sm" value="<?= esc($specData['gigi_gingiva'] ?? '') ?>" placeholder="Hiperemis / Kalkulus / Sehat">
    </div>
    <div class="col-md-3">
        <label class="form-label small fw-semibold">Oklusi &amp; Kebersihan Mulut (OHIS)</label>
        <input type="text" name="specialist[gigi_oklusi]" id="inputGigiOklusi" class="form-control form-control-sm" value="<?= esc($specData['gigi_oklusi'] ?? '') ?>" placeholder="Normal / Crossbite / Sedang">
    </div>
    <div class="col-md-8">
        <label class="form-label small fw-semibold">Rencana Perawatan Gigi (Multi-Kunjungan)</label>
        <input type="text" name="specialist[gigi_rencana]" class="form-control form-control-sm" value="<?= esc($specData['gigi_rencana'] ?? '') ?>" placeholder="Kunjungan 1: Scaling + Tambal 46 | Kunjungan 2: Ekstraksi 36">
    </div>
    <div class="col-md-4">
        <label class="form-label small fw-semibold">Jadwal Kontrol Berikutnya</label>
        <input type="date" name="specialist[gigi_kontrol_berikutnya]" class="form-control form-control-sm" value="<?= esc($specData['gigi_kontrol_berikutnya'] ?? '') ?>">
    </div>
</div>
