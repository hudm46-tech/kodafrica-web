<div class="no-print" style="background:#fff;border-radius:10px;padding:14px 16px;margin-bottom:14px;font-size:13px">
    <b>Expense receipts</b> · <?= e(date('d M Y', strtotime($from))) ?> – <?= e(date('d M Y', strtotime($to))) ?>
    · <?= $view === 'efd' ? 'EFD receipts only (+ Umeme, Maji, Leseni, Taka)' : 'All expenses' ?>
    <?php if ($categoryLabel): ?> · <?= e($categoryLabel) ?><?php endif; ?>
    <div style="color:#555;margin-top:6px">
        <?= count($receipts) ?> receipt<?= count($receipts) === 1 ? '' : 's' ?> ready to print, one per page.
        <?php if ($noReceipt > 0): ?><?= (int)$noReceipt ?> expense<?= $noReceipt === 1 ? ' has' : 's have' ?> no receipt uploaded.<?php endif; ?>
        <?php if ($missing > 0): ?><span style="color:#c62828"><?= (int)$missing ?> receipt file<?= $missing === 1 ? ' was' : 's were' ?> lost and must be uploaded again.</span><?php endif; ?>
    </div>
</div>

<?php if (empty($receipts)): ?>
    <div style="background:#fff;border-radius:10px;padding:30px;text-align:center;color:#555">No uploaded receipts for this selection.</div>
<?php endif; ?>

<?php foreach ($receipts as $r): ?>
<section style="background:#fff;border-radius:10px;padding:16px;margin-bottom:16px;page-break-after:always;break-after:page">
    <div style="display:flex;justify-content:space-between;gap:12px;border-bottom:1px solid #ccc;padding-bottom:8px;margin-bottom:12px">
        <div>
            <div style="font-weight:800;font-size:15px"><?= e($r['description']) ?></div>
            <div style="font-size:12px;color:#555"><?= e(\App\Models\Expense::categoryLabel($r['category'])) ?> · <?= e(date('d M Y', strtotime($r['expense_date']))) ?>
                <?php if ((int)$r['has_efd_receipt'] === 1): ?> · EFD<?= !empty($r['efd_receipt_number']) ? ' #' . e($r['efd_receipt_number']) : '' ?><?php endif; ?></div>
        </div>
        <div style="font-weight:800;font-size:16px;white-space:nowrap"><?= money($r['amount']) ?></div>
    </div>
    <?php if ($r['rc_kind'] === 'image'): ?>
        <img src="<?= e($r['rc_url']) ?>" alt="Receipt" style="display:block;max-width:100%;max-height:230mm;margin:0 auto;object-fit:contain">
    <?php else: ?>
        <div style="padding:24px;text-align:center;border:1px dashed #999;border-radius:8px">
            This receipt is a PDF.<br>
            <a href="<?= e($r['rc_url']) ?>" target="_blank" style="font-weight:700">Open the PDF to print it</a>
        </div>
    <?php endif; ?>
</section>
<?php endforeach; ?>
