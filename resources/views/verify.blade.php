<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Verifikasi tanda tangan {{ $doc->document_no }}</title>
    <style>
        body { font-family: Calibri, Arial, sans-serif; font-size: 14px; color: #111; background: #f5f5f5; margin: 0; padding: 24px 16px; }
        .box { max-width: 460px; margin: 0 auto; background: #fff; border: 1px solid #ddd; border-radius: 8px; padding: 24px; }
        .ok { display: flex; align-items: center; gap: 8px; color: #047857; font-weight: bold; font-size: 16px; margin-bottom: 16px; }
        dl { margin: 0; } dt { font-size: 12px; color: #666; margin-top: 12px; } dd { margin: 2px 0 0; font-weight: 600; word-break: break-word; }
        .note { margin-top: 20px; font-size: 12px; color: #666; border-top: 1px solid #eee; padding-top: 12px; }
    </style>
</head>
<body>
<div class="box">
    <div class="ok">&#10003; Tanda tangan sah</div>
    <dl>
        <dt>Penandatangan</dt><dd>{{ $name }}</dd>
        <dt>Sebagai</dt><dd>{{ $role }}</dd>
        @if ($at)<dt>Waktu</dt><dd>{{ $at->format('d/m/Y H:i') }}</dd>@endif
        <dt>No. Dokumen</dt><dd>{{ $doc->document_no }}</dd>
        <dt>Site</dt><dd>{{ $doc->siteData()['site_name'] ?? '-' }}</dd>
        <dt>Produk</dt><dd>{{ $doc->permit->permit_desc }}</dd>
        <dt>Status dokumen saat ini</dt><dd>{{ $doc->status }}</dd>
    </dl>
    <div class="note">Halaman ini dibuat dari tautan bertanda tangan pada QR di dokumen cetak. Tautan yang diubah tidak akan terbuka.</div>
</div>
</body>
</html>
