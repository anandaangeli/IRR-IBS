<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Verifikasi tanda tangan {{ $doc->document_no }}</title>
    <link rel="icon" href="/ibs-logo.png">
    <link href="https://fonts.googleapis.com/css2?family=Public+Sans:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; padding: 24px 16px; background: #F3F4F6; color: #1D2229; font-family: "Public Sans", "Segoe UI", Arial, sans-serif; font-size: 14px; }
        .card { max-width: 440px; margin: 0 auto; background: #fff; border: 1px solid #DCDFE4; border-radius: 20px; overflow: hidden; box-shadow: 0 12px 32px -8px rgba(29, 34, 41, .08); }
        .head { display: flex; align-items: center; gap: 14px; padding: 20px 24px; background: #ED1C24; color: #fff; }
        .head img { width: 46px; height: 46px; padding: 5px; border-radius: 10px; background: #fff; }
        .head b { display: block; font-size: 15px; }
        .head span { font-size: 12px; opacity: .85; }
        .body { padding: 24px; }
        .ok { display: flex; align-items: center; gap: 14px; padding: 16px 18px; margin-bottom: 26px; border: 1px solid #bbf0d3; border-radius: 12px; background: #ecfdf3; color: #14532d; font-size: 16px; font-weight: 600; }
        .ok i { display: flex; align-items: center; justify-content: center; flex: none; width: 38px; height: 38px; border-radius: 50%; background: #10b981; color: #fff; font-style: normal; font-size: 20px; }
        h2 { margin: 0 0 4px; padding-bottom: 8px; border-bottom: 1px solid #e5e7eb; color: #6b7280; font-size: 11px; font-weight: 600; letter-spacing: 1.2px; text-transform: uppercase; }
        .sec { margin-bottom: 22px; }
        .row { display: flex; justify-content: space-between; gap: 16px; padding: 10px 0; }
        .row span { flex: none; color: #6b7280; }
        .row b { font-weight: 600; text-align: right; word-break: break-word; }
        .foot { padding: 14px 24px; border-top: 1px solid #e5e7eb; background: #f9fafb; color: #6b7280; font-size: 11px; line-height: 1.5; text-align: center; }
    </style>
</head>
<body>
<div class="card">
    <div class="head">
        <img src="/ibs-logo.png" alt="IBS">
        <div><b>PT. Infrastruktur Bisnis Sejahtera</b><span>Digital Signature Verification</span></div>
    </div>
    <div class="body">
        <div class="ok"><i>&#10003;</i>Signature Verified</div>

        <div class="sec">
            <h2>Signer Information</h2>
            <div class="row"><span>Full Name</span><b>{{ $name }}</b></div>
            <div class="row"><span>Signed As</span><b>{{ $role }}</b></div>
        </div>

        <div class="sec" style="margin-bottom:0">
            <h2>Approval Details</h2>
            <div class="row"><span>Document Number</span><b>{{ $doc->document_no }}</b></div>
            <div class="row"><span>Site</span><b>{{ $doc->siteData()['site_name'] ?? '-' }}</b></div>
            <div class="row"><span>Product</span><b>{{ $doc->permit->permit_desc }}</b></div>
            <div class="row"><span>Document Status</span><b>{{ $doc->status }}</b></div>
            @if ($at)<div class="row"><span>Signed At</span><b>{{ $at->copy()->timezone('Asia/Jakarta')->format('d F Y, H:i') }} WIB</b></div>@endif
        </div>
    </div>
    <div class="foot">IRR &middot; PT. Infrastruktur Bisnis Sejahtera<br>Halaman ini dibuat dari tautan bertanda tangan pada QR di dokumen cetak. Tautan yang diubah tidak akan terbuka.</div>
</div>
</body>
</html>
