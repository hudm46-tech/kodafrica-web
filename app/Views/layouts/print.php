<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle ?? 'Print') ?></title>
<style>
  * { box-sizing: border-box; }
  body { margin: 0; font-family: -apple-system, 'Segoe UI', Roboto, Arial, sans-serif; background: #eef1f6; color: #111; }
  .toolbar { position: sticky; top: 0; background: #0A1929; color: #fff; padding: 10px 16px; display: flex; gap: 10px; align-items: center; z-index: 5; }
  .toolbar a, .toolbar button { background: #00B4D8; color: #fff; border: 0; border-radius: 8px; padding: 9px 16px; font-weight: 700; font-size: 14px; text-decoration: none; cursor: pointer; font-family: inherit; }
  .toolbar a.ghost { background: rgba(255,255,255,.12); }
  .page { max-width: 820px; margin: 16px auto; padding: 0 12px 40px; }
  @media print {
    body { background: #fff; }
    .toolbar, .no-print { display: none !important; }
    .page { max-width: none; margin: 0; padding: 0; }
  }
</style>
</head>
<body>
<div class="toolbar">
    <button type="button" onclick="window.print()">Print</button>
    <a class="ghost" href="javascript:history.back()">Back</a>
</div>
<div class="page"><?= $content ?></div>
</body>
</html>
