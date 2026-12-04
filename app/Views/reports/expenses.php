<?php
$q = '?from=' . urlencode($from) . '&to=' . urlencode($to);
$tab = fn(string $v) => url('/reports/expenses') . $q . '&view=' . $v;
$receiptsUrl = fn(string $cat = '') => url('/reports/expenses/receipts') . $q . '&view=' . $view . ($cat !== '' ? '&category=' . urlencode($cat) : '');
$lbl = 'display:block;font-size:11px;color:var(--muted);text-transform:uppercase;letter-spacing:.1em;font-weight:700;margin-bottom:6px';
$inp = 'width:100%;padding:10px;background:#0A1929;border:1px solid rgba(255,255,255,.1);border-radius:10px;color:#fff;font-family:inherit;font-size:13px';
$viewName = $view === 'efd' ? 'EFD receipts only (+ Umeme, Maji, Leseni, Taka)' : 'All expenses (with and without receipt)';
?>
<style>
.rp .chip { display: inline-block; padding: 2px 8px; border-radius: 999px; font-size: 10px; font-weight: 800; text-decoration: none; margin-right: 4px; }
.rp .chip.ok   { background: rgba(0,200,83,.15);  color: var(--green); }
.rp .chip.warn { background: rgba(255,145,0,.16); color: var(--orange); }
.rp .chip.mute { background: rgba(255,255,255,.07); color: var(--muted); }
.rp .chip.file { background: rgba(0,180,216,.15); color: var(--cyan); }
.rp .chip.bad  { background: rgba(255,23,68,.15); color: var(--red); }
.rp .tabs { display: flex; gap: 8px; margin-bottom: 14px; flex-wrap: wrap; }
.rp .tabs a { padding: 9px 14px; border-radius: 10px; font-size: 13px; font-weight: 700; text-decoration: none; background: rgba(255,255,255,.05); color: var(--muted); }
.rp .tabs a.on { background: rgba(0,180,216,.18); color: var(--cyan); }
.rp .sum { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; margin-bottom: 14px; }
.rp .sum .card { padding: 12px 14px; }
.rp .sum .k { font-size: 10px; color: var(--muted); text-transform: uppercase; letter-spacing: .1em; font-weight: 700; }
.rp .sum .v { font-size: 16px; font-weight: 800; margin-top: 4px; }
.rp .row { display: flex; justify-content: space-between; gap: 12px; padding: 10px 14px; border-top: 1px solid rgba(255,255,255,.06); }
.rp .printonly { display: none; }
@media (max-width: 560px) { .rp .sum { grid-template-columns: 1fr; } }
@media print {
    .sidebar, .sidebar-overlay, .topbar, .no-print { display: none !important; }
    .app-main { padding: 0 !important; }
    body, .app-shell { background: #fff !important; }
    .rp, .rp * { color: #000 !important; background: transparent !important; border-color: #aaa !important; box-shadow: none !important; }
    .rp .card { border: 1px solid #aaa !important; break-inside: avoid; }
    .rp .chip { border: 1px solid #888; }
    .rp .printonly { display: block; }
}
</style>

<div class="rp">
    <div class="printonly" style="margin-bottom:12px">
        <div style="font-size:18px;font-weight:800">Expense report</div>
        <div style="font-size:12px"><?= e(date('d M Y', strtotime($from))) ?> – <?= e(date('d M Y', strtotime($to))) ?> · <?= e($viewName) ?></div>
    </div>

    <form method="get" action="<?= url('/reports/expenses') ?>" class="card no-print" style="margin-bottom:14px">
        <input type="hidden" name="view" value="<?= e($view) ?>">
        <div style="display:grid;grid-template-columns:1fr 1fr auto;gap:10px;align-items:end">
            <div><label style="<?= $lbl ?>">From</label><input type="date" name="from" value="<?= e($from) ?>" style="<?= $inp ?>"></div>
            <div><label style="<?= $lbl ?>">To</label><input type="date" name="to" value="<?= e($to) ?>" style="<?= $inp ?>"></div>
            <button type="submit" class="btn btn-primary">Apply</button>
        </div>
    </form>

    <div class="tabs no-print">
        <a href="<?= e($tab('all')) ?>" class="<?= $view === 'all' ? 'on' : '' ?>">All expenses</a>
        <a href="<?= e($tab('efd')) ?>" class="<?= $view === 'efd' ? 'on' : '' ?>">EFD receipts only</a>
    </div>

    <div class="sum">
        <div class="card"><div class="k">Total sales</div><div class="v" style="color:var(--green)"><?= money($sales) ?></div></div>
        <div class="card"><div class="k">Stock purchases (<?= (int)$purchases['count'] ?>)</div><div class="v" style="color:var(--cyan)"><?= money($purchases['total']) ?></div></div>
        <div class="card"><div class="k">Expenses shown (<?= (int)$entryCount ?>)</div><div class="v" style="color:var(--orange)"><?= money($total) ?></div></div>
    </div>

    <div class="no-print" style="display:flex;gap:10px;margin-bottom:14px;flex-wrap:wrap">
        <button type="button" class="btn" onclick="window.print()">Print report</button>
        <?php if ($receiptCount > 0): ?>
            <a class="btn" href="<?= e($receiptsUrl()) ?>" target="_blank">Print receipts (<?= (int)$receiptCount ?>)</a>
        <?php endif; ?>
    </div>

    <?php if ($view === 'efd'): ?>
        <div class="card" style="margin-bottom:14px;padding:12px 14px;font-size:12px;color:var(--muted)">
            Showing expenses that have an EFD receipt, plus <b style="color:var(--text)">Umeme, Maji, Leseni and Taka</b> even when they have no receipt.
            With EFD: <b style="color:var(--green)"><?= money($withEfd) ?></b> · Without EFD (listed items): <b style="color:var(--orange)"><?= money($withoutEfd) ?></b>
        </div>
    <?php else: ?>
        <div class="card" style="margin-bottom:14px;padding:12px 14px;font-size:12px;color:var(--muted)">
            Every expense in this period. With EFD receipt: <b style="color:var(--green)"><?= money($withEfd) ?></b> · Without: <b style="color:var(--orange)"><?= money($withoutEfd) ?></b>
        </div>
    <?php endif; ?>

    <?php if (empty($groups)): ?>
        <div class="card" style="text-align:center;padding:32px;color:var(--muted)">No expenses found for this period.</div>
    <?php endif; ?>

    <?php foreach ($groups as $g): $withReceipts = count(array_filter($g['rows'], fn($r) => in_array($r['rc_kind'], ['image', 'pdf'], true))); ?>
    <div class="card" style="margin-bottom:12px;padding:0;overflow:hidden">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;padding:12px 14px;background:rgba(255,255,255,.04)">
            <div style="min-width:0">
                <div style="font-weight:800;font-size:14px"><?= e($g['label']) ?>
                    <?php if ($g['swahili']): ?><span class="chip mute" style="margin-left:6px"><?= e($g['swahili']) ?></span><?php endif; ?>
                </div>
                <div style="font-size:11px;color:var(--muted);margin-top:2px"><?= (int)$g['count'] ?> entr<?= $g['count'] === 1 ? 'y' : 'ies' ?>
                    <?php if ($withReceipts > 0): ?> · <a class="no-print" href="<?= e($receiptsUrl($g['key'])) ?>" target="_blank" style="color:var(--cyan);font-weight:700">print <?= (int)$withReceipts ?> receipt<?= $withReceipts === 1 ? '' : 's' ?></a><?php endif; ?>
                </div>
            </div>
            <div style="font-weight:800;font-size:16px;color:var(--orange);white-space:nowrap"><?= money($g['total']) ?></div>
        </div>

        <?php if (empty($g['rows'])): ?>
            <div class="row" style="color:var(--muted);font-size:12px">No expense recorded for this period.</div>
        <?php else: foreach ($g['rows'] as $r): $isEfd = (int)$r['has_efd_receipt'] === 1; ?>
            <div class="row">
                <div style="min-width:0">
                    <div style="font-size:13px;font-weight:600"><?= e($r['description']) ?></div>
                    <div style="font-size:11px;color:var(--muted);margin:2px 0 6px"><?= e(date('d M Y', strtotime($r['expense_date']))) ?></div>
                    <div>
                        <?php if ($isEfd): ?><span class="chip ok">EFD<?= !empty($r['efd_receipt_number']) ? ' #' . e($r['efd_receipt_number']) : '' ?></span>
                        <?php elseif ($view === 'efd'): ?><span class="chip warn">No EFD receipt</span>
                        <?php else: ?><span class="chip mute">No EFD</span><?php endif; ?>
                        <?php if ($r['rc_kind'] === 'image' || $r['rc_kind'] === 'pdf'): ?>
                            <a class="chip file" href="<?= e($r['rc_url']) ?>" target="_blank">Receipt<?= $r['rc_kind'] === 'pdf' ? ' (PDF)' : '' ?></a>
                        <?php elseif ($r['rc_kind'] === 'missing'): ?>
                            <span class="chip bad">Receipt file lost</span>
                        <?php endif; ?>
                    </div>
                </div>
                <div style="font-weight:800;font-size:14px;white-space:nowrap"><?= money($r['amount']) ?></div>
            </div>
        <?php endforeach; endif; ?>
    </div>
    <?php endforeach; ?>

    <?php if (!empty($groups)): ?>
    <div class="card" style="padding:14px 16px;display:flex;justify-content:space-between;align-items:center">
        <div style="font-weight:800">Total expenses shown</div>
        <div style="font-weight:800;font-size:18px;color:var(--orange)"><?= money($total) ?></div>
    </div>
    <?php endif; ?>
</div>
