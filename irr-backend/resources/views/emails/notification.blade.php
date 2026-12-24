@php
    $statusLabel = [
        'DRAFT' => 'Draft', 'VERIF_1' => 'Menunggu verifikasi 1', 'VERIF_2' => 'Menunggu verifikasi 2', 'PRE_APPROVED_PARAF' => 'Siap dikirim',
        'IN_APPROVAL' => 'Menunggu persetujuan', 'APPROVED' => 'Disetujui', 'REVISION_REQUIRED' => 'Perlu revisi',
    ][$doc->status] ?? $doc->status;
    $statusColor = [
        'APPROVED' => ['#047857', '#ecfdf5'], 'REVISION_REQUIRED' => ['#b91c1c', '#fef2f2'], 'IN_APPROVAL' => ['#003399', '#EEF2FB'],
    ][$doc->status] ?? ['#7c3a0a', '#fdefc3'];
    // Judul di badan email mengikuti jenis pada subjek
    $heading = [
        'Approval Request' => 'Permintaan persetujuan dokumen', 'Approval Update' => 'Pembaruan persetujuan dokumen',
        'Request Rejected' => 'Permintaan dokumen ditolak',
    ][$title] ?? $title;
    $intro = $title === 'Approval Request'
        ? 'Terdapat dokumen Internal Rate of Return (IRR) yang memerlukan verifikasi dan persetujuan Anda.'
        : $what;
    $cell = 'padding:10px 14px;border-top:1px solid #d5dbe5;';
    $rows = [
        'Nomor Dokumen' => $doc->document_no,
        'Site / Lokasi' => $site,
        'Produk' => $doc->permit?->permit_desc ?? $doc->permit_id,
        'Jenis' => $doc->irr_type === 'RENEWAL' ? 'Perpanjangan (Renewal)' : 'Baru (New)',
        'Diproses oleh' => $by,
    ];
@endphp
<!DOCTYPE html>
<html lang="id" xmlns:v="urn:schemas-microsoft-com:vml" xmlns:o="urn:schemas-microsoft-com:office:office">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>IRR Notification</title>
</head>
<body style="margin:0;padding:0;background:#ffffff;font-family:'Segoe UI',Arial,Helvetica,sans-serif;color:#111827;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#ffffff;">
    <tr>
        <td align="center" style="padding:12px;">
            <div style="max-width:700px;background:#f1f3f6;border-radius:12px;padding:28px 12px;">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width:640px;background:#ffffff;border:1px solid #d5dbe5;border-top:6px solid #ED1C24;border-radius:10px;">

                <tr>
                    <td style="padding:22px 26px 18px;background:#f8f9fb;border-bottom:1px solid #d5dbe5;">
                        <div style="font-size:20px;font-weight:bold;color:#0f1f3d;">INTERNAL RATE OF RETURN (IRR)</div>
                        <div style="font-size:13px;color:#4b5563;">PT. INFRASTRUKTUR BISNIS SEJAHTERA</div>
                    </td>
                </tr>

                <tr>
                    <td style="padding:24px 26px;font-size:14px;line-height:1.6;">
                        <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 18px;">
                            <tr>
                                <td valign="middle" style="padding-right:10px;">
                                    <div style="width:14px;height:18px;border:2px solid #ED1C24;border-radius:3px;text-align:center;font-size:13px;line-height:18px;color:#ED1C24;">&#8801;</div>
                                </td>
                                <td valign="middle" style="font-size:16px;font-weight:bold;color:#0f1f3d;text-transform:uppercase;">{{ $heading }}</td>
                            </tr>
                        </table>

                        <p style="margin:0 0 16px;">Yth. {{ $greeting }},</p>
                        <p style="margin:0 0 20px;">{!! nl2br(e($intro)) !!} Berikut rincian dokumen:</p>

                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border:1px solid #d5dbe5;border-top:0;font-size:14px;">
                            @foreach ($rows as $label => $value)
                                <tr>
                                    <td width="33%" valign="top" style="{{ $cell }}background:#f8f9fb;border-right:1px solid #d5dbe5;">{{ $label }}</td>
                                    <td valign="top" style="{{ $cell }}font-weight:bold;word-break:break-word;">{{ $value }}</td>
                                </tr>
                            @endforeach
                            <tr>
                                <td width="33%" valign="top" style="{{ $cell }}background:#f8f9fb;border-right:1px solid #d5dbe5;">Status</td>
                                <td valign="top" style="{{ $cell }}">
                                    <span style="display:inline-block;padding:3px 12px;border-radius:6px;font-size:12px;font-weight:bold;text-transform:uppercase;color:{{ $statusColor[0] }};background:{{ $statusColor[1] }};">{{ $statusLabel }}</span>
                                </td>
                            </tr>
                        </table>

                        <!-- Tombol: versi VML untuk Outlook (sudut membulat, seluruh area bisa diklik), versi biasa untuk email lain -->
                        <div style="margin:26px 0;text-align:center;">
                            <!--[if mso]>
                            <v:roundrect xmlns:v="urn:schemas-microsoft-com:vml" href="{{ $url }}" style="height:44px;v-text-anchor:middle;width:200px;" arcsize="14%" stroke="f" fillcolor="#ED1C24">
                                <w:anchorlock/>
                                <center style="color:#ffffff;font-family:Arial,Helvetica,sans-serif;font-size:15px;font-weight:bold;">BUKA DOKUMEN</center>
                            </v:roundrect>
                            <![endif]-->
                            <!--[if !mso]><!-- -->
                            <a href="{{ $url }}" target="_blank" style="display:inline-block;min-width:160px;padding:13px 32px;background:#ED1C24;border-radius:6px;font-family:Arial,Helvetica,sans-serif;font-size:15px;font-weight:bold;line-height:18px;color:#ffffff;text-align:center;text-decoration:none;">BUKA DOKUMEN</a>
                            <!--<![endif]-->
                        </div>

                        <div style="padding:14px 18px;background:#f8f9fb;border:1px solid #d5dbe5;border-radius:8px;font-size:13px;">
                            Jika tombol di atas tidak dapat diklik, silakan salin tautan berikut ke browser:<br>
                            <a href="{{ $url }}" style="color:#003399;word-break:break-all;">{{ $url }}</a>
                        </div>
                    </td>
                </tr>

                <tr>
                    <td style="padding:18px 26px;background:#f8f9fb;border-top:1px solid #d5dbe5;border-radius:0 0 10px 10px;font-size:13px;line-height:1.6;color:#374151;text-align:center;">
                        Email ini dikirim otomatis oleh sistem IRR. Mohon tidak membalas email ini.<br>
                        &copy; {{ date('Y') }} PT. Infrastruktur Bisnis Sejahtera. All rights reserved.
                    </td>
                </tr>

            </table>
            </div>
        </td>
    </tr>
</table>
</body>
</html>
