<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?= view('kasir/_detail_content', [
    'invoice' => $invoice,
    'items'   => $items,
    'isModal' => false,
]) ?>

<!-- Modal Preview & Cetak Kwitansi (Same Tab Window) -->
<div class="modal fade" id="modalKwitansi" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h6 class="modal-title fw-bold">
                    <i class="bi bi-printer text-teal me-2"></i>Kwitansi Pembayaran: <span id="kwitansiModalNo" class="text-teal tabular-nums"></span>
                </h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body p-2 bg-light">
                <iframe id="kwitansiFrame" style="width:100%; height:560px; border:0; border-radius:10px; background:#f8fafc;"></iframe>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Tutup</button>
                <button type="button" class="btn btn-teal" id="btnPrintKwitansiFrame">
                    <i class="bi bi-printer me-1"></i>Cetak Kwitansi
                </button>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
(function ($) {
    function recalcDetail($wrap) {
        const baseNonCovered = parseFloat($wrap.data('base-non-covered')) || 0;
        const disc = Math.min(baseNonCovered, Math.max(0, parseFloat($wrap.find('.js-input-discount').val()) || 0));
        const payable = Math.max(0, baseNonCovered - disc);
        const paid = Math.max(0, parseFloat($wrap.find('.js-input-paid').val()) || 0);
        const change = Math.max(0, paid - payable);
        $wrap.find('.js-disp-discount').text('- ' + KlinikUI.formatRupiah(disc));
        $wrap.find('.js-disp-payable').text(KlinikUI.formatRupiah(payable));
        $wrap.find('.js-disp-change').text(KlinikUI.formatRupiah(change));
    }
    $(document).on('input', '.kasir-detail-wrapper .js-input-discount, .kasir-detail-wrapper .js-input-paid', function () {
        recalcDetail($(this).closest('.kasir-detail-wrapper'));
    });

    const kwitansiModal = new bootstrap.Modal(document.getElementById('modalKwitansi'));
    $(document).on('click', '.js-open-kwitansi', function () {
        $('#kwitansiModalNo').text($(this).data('no') || '');
        $('#kwitansiFrame').attr('src', $(this).data('url'));
        kwitansiModal.show();
    });
    $('#btnPrintKwitansiFrame').on('click', function () {
        const frame = document.getElementById('kwitansiFrame');
        if (frame && frame.contentWindow) {
            frame.contentWindow.focus();
            frame.contentWindow.print();
        }
    });
    $('#modalKwitansi').on('hidden.bs.modal', function () {
        $('#kwitansiFrame').attr('src', 'about:blank');
    });
})(jQuery);
</script>
<?= $this->endSection() ?>
