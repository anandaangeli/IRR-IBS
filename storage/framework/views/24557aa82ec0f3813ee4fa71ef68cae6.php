<?php
    $t = $doc->technical_info ?? [];
    $f = $doc->financial_info ?? [];
    $num = fn ($v) => $v === null || $v === '' || (float) $v == 0 ? '-' : number_format((float) $v, 0, ',', '.');
    $pct = fn ($v) => $v === null || $v === '' ? '-' : rtrim(rtrim(number_format((float) $v, 1, ',', '.'), '0'), ',').'%';
    $plain = fn ($v) => $v === null || $v === '' ? '-' : rtrim(rtrim(number_format((float) $v, 2, ',', '.'), '0'), ',');
    $site = $doc->siteData();
    $siteStatus = $doc->irr_type === 'RENEWAL' ? 'Renewal Site' : 'New Site';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title><?php echo e($signers->isNotEmpty() ? 'IRR' : 'Pre-IRR'); ?> <?php echo e($doc->document_no); ?></title>
    <style>
        @page { size: A4 landscape; margin: 14mm; }
        * { box-sizing: border-box; }
        body { font-family: Calibri, Arial, sans-serif; font-size: 12px; color: #000; margin: 0; padding: 24px 32px; }
        .top { display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 4px; }
        .top td { border: 0; padding: 1px 12px 1px 0; } .top table { width: auto; }
        .site-title { font-size: 18px; font-weight: bold; text-align: right; }
        table { border-collapse: collapse; width: 100%; }
        .main { border: 2px solid #000; table-layout: fixed; }
        .main > thead > tr > th { border: 1px solid #000; border-bottom: 2px solid #000; font-size: 14px; padding: 3px; text-align: center; }
        .main > tbody > tr > td { vertical-align: top; padding: 4px 0; border-left: 1px solid #000; }
        .main > tbody > tr > td:first-child { border-left: 0; }
        .kv td { border: 0; padding: 2px 8px; } .kv td.v { text-align: right; white-space: nowrap; }
        .kv td.l { text-align: left; }
        .sect { font-weight: bold; padding: 2px 4px; }
        .box td { font-weight: bold; } .box { border: 2px solid #000; width: 94%; margin: 8px auto 0; }
        .notes { border-top: 2px solid #000; }
        .notes > tr > td, .foot td { border: 0; vertical-align: top; padding: 4px 8px; }
        .tabrow { display: flex; justify-content: space-between; gap: 12px; }
        .tabrow > span:first-child { flex: 1 1 auto; min-width: 0; } .tabrow > span:not(:first-child) { flex: none; white-space: nowrap; text-align: right; }
        .rich p { margin: 0 0 3px; } .rich ul, .rich ol { margin: 0; padding-left: 20px; } .rich table { width: auto; } .rich td, .rich th { border: 1px solid #000; padding: 1px 5px; }
        .rich .indent-1 { margin-left: 24px; } .rich .indent-2 { margin-left: 48px; } .rich .indent-3 { margin-left: 72px; } .rich .indent-4 { margin-left: 96px; } .rich .indent-5 { margin-left: 120px; }
        .noprint { margin-bottom: 8px; } @media print { .noprint { display: none; } body { padding: 0; } }
    </style>
</head>
<body onload="window.print()">
    <button class="noprint" onclick="window.print()">Cetak / Simpan PDF</button>

    <div class="top">
        <table>
            <tr><td><b>Product :</b></td><td><b><?php echo e($doc->permit->permit_desc); ?></b></td></tr>
            <tr><td><b>Status P&amp;L</b></td><td><b><?php echo e($doc->irr_type === 'RENEWAL' ? 'Renewal' : 'New'); ?></b></td></tr>
            <tr><td><b>No. Dokumen</b></td><td><b><?php echo e($doc->document_no); ?></b></td></tr>
        </table>
        <div>
            <div class="site-title"><?php echo e($site['site_name'] ?? ''); ?></div>
            <table style="width:auto; margin-left:auto"><tr><td style="border:0"><b>Tanggal P&amp;L:</b></td><td style="border:0; text-align:right"><b><?php echo e($doc->created_at->format('d/m/Y')); ?></b></td></tr></table>
        </div>
    </div>

    <table class="main">
        <colgroup><col style="width:31%"><col style="width:31%"><col style="width:38%"></colgroup>
        <thead><tr><th>Site Information</th><th>Technical Information</th><th>Financial Summary</th></tr></thead>
        <tbody>
            <tr style="height:250px">
                <td>
                    <table class="kv">
                        <tr><td class="l">Site Name</td><td class="l"><?php echo e($site['site_name'] ?? ''); ?></td></tr>
                        <tr><td class="l">Address</td><td class="l"><?php echo e($site['address'] ?: '-'); ?></td></tr>
                        <tr><td class="l">Area building</td><td class="l"><?php echo e($site['region'] ?: '-'); ?></td></tr>
                        <tr><td class="l">Type of building</td><td class="l"><?php echo e($site['building_type'] ?: '-'); ?></td></tr>
                        <tr><td class="l">Status</td><td class="l"><?php echo e($siteStatus); ?></td></tr>
                        <tr><td class="l">Total floor</td><td class="l"><?php echo e($site['total_floor'] ?: '-'); ?></td></tr>
                        <tr><td class="l">No of building tower</td><td class="l"><?php echo e($site['building_tower_count'] ?: '-'); ?></td></tr>
                    </table>
                </td>
                <td>
                    <div class="rich" style="padding:2px 8px 2px 2px"><?php echo \App\Support\Html::rich($t['others'] ?? '', tabs: true); ?></div>
                </td>
                <td>
                    <table class="kv">
                        <?php $__currentLoopData = $f['extra'] ?? []; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $x): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <tr><td class="l"><?php echo e($x['title']); ?></td><td class="v"><?php echo e(($x['value'] ?? '') === '' ? '-' : $x['value']); ?></td></tr>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </table>
                    <table class="kv box">
                        <tr><td class="l">IRR</td><td class="v"><?php echo e($pct($f['irr'] ?? null)); ?></td></tr>
                        <tr><td class="l">NPV</td><td class="v"><?php echo e($num($f['npv'] ?? null)); ?></td></tr>
                        <tr><td class="l">EBITDA margin</td><td class="v"><?php echo e($pct($f['ebitda_margin'] ?? null)); ?></td></tr>
                        <tr><td class="l">Payback (year)</td><td class="v"><?php echo e($plain($f['payback_year'] ?? null)); ?></td></tr>
                    </table>
                </td>
            </tr>
            <tr>
                <td colspan="2" style="border-top:2px solid #000; border-left:0; height:110px">
                    <div class="sect">Notes:</div>
                    <div class="rich" style="padding:1px 4px"><?php echo \App\Support\Html::rich($doc->footnote); ?></div>
                </td>
                <td style="border-top:2px solid #000; text-align:center">
                    <b>Prepared by</b><br>
                    <?php if($signers->isNotEmpty()): ?>
                        <div style="width:200px; margin:4px auto"><?php echo \App\Support\Code128::svg($doc->document_no.' PREP '.$doc->creator->nik); ?></div>
                    <?php endif; ?>
                    <b><?php echo e($doc->creator->name); ?></b>
                </td>
            </tr>
        </tbody>
    </table>

    <?php if($signers->isNotEmpty()): ?>
        <table style="margin-top:14px; table-layout:fixed"><tr>
            <?php $__currentLoopData = $signers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $h): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <td style="border:1px solid #000; padding:6px; text-align:center; vertical-align:top">
                    <div style="font-size:11px">Approved, Level <?php echo e((int) str_replace('APPROVAL_LVL_', '', $h->stage)); ?></div>
                    <div style="margin:4px 0"><?php echo \App\Support\Code128::svg($doc->document_no.' L'.(int) str_replace('APPROVAL_LVL_', '', $h->stage).' '.$h->user->nik); ?></div>
                    <b><?php echo e($h->user->name); ?></b><br><span style="font-size:11px"><?php echo e(\Illuminate\Support\Carbon::parse($h->acted_at)->format('d/m/Y H:i')); ?></span>
                </td>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </tr></table>
    <?php endif; ?>
</body>
</html>
<?php /**PATH D:\maganghub\IRR-website\irr-system\resources\views/pre-irr.blade.php ENDPATH**/ ?>