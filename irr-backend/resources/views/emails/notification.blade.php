@php
    $statusLabel = [
        'DRAFT' => 'Draft', 'VERIF_1' => 'Verifikasi 1', 'VERIF_2' => 'Verifikasi 2', 'PRE_APPROVED_PARAF' => 'Siap dikirim',
        'IN_APPROVAL' => 'Dalam approval', 'APPROVED' => 'Disetujui', 'REVISION_REQUIRED' => 'Perlu revisi',
    ][$doc->status] ?? $doc->status;
    $statusColor = [
        'APPROVED' => ['#047857', '#ecfdf5'], 'REVISION_REQUIRED' => ['#b91c1c', '#fef2f2'], 'IN_APPROVAL' => ['#003399', '#EEF2FB'],
    ][$doc->status] ?? ['#92400e', '#fffbeb'];
    $rows = [
        'Nomor dokumen' => $doc->document_no,
        'Site' => $site,
        'Produk' => $doc->permit?->permit_desc ?? $doc->permit_id,
        'Jenis' => $doc->irr_type === 'RENEWAL' ? 'Renewal' : 'New',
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
<body style="margin:0;padding:0;background:#f3f4f6;font-family:Arial,Helvetica,sans-serif;color:#1f2937;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#f3f4f6;">
    <tr>
        <td align="center" style="padding:24px 12px;">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width:560px;background:#ffffff;border:1px solid #e5e7eb;border-radius:8px;">

                <tr>
                    <td style="padding:18px 24px;border-bottom:3px solid #ED1C24;">
                        <div style="font-size:12px;letter-spacing:1px;color:#6b7280;">IRR &middot; INTEGRATED READINESS REVIEW</div>
                        <div style="margin-top:4px;font-size:18px;font-weight:bold;color:#111827;">Notifikasi dokumen IRR</div>
                    </td>
                </tr>

                <tr>
                    <td style="padding:24px;font-size:14px;line-height:1.6;">
                        <p style="margin:0 0 12px;">Yth. {{ $greeting }},</p>
                        <p style="margin:0 0 20px;">{!! nl2br(e($what)) !!}</p>

                        <!-- Tombol: versi VML untuk Outlook (sudut membulat, seluruh area bisa diklik), versi biasa untuk email lain -->
                        <div style="margin:4px 0 26px;">
                            <!--[if mso]>
                            <v:roundrect xmlns:v="urn:schemas-microsoft-com:vml" href="{{ $url }}" style="height:44px;v-text-anchor:middle;width:200px;" arcsize="14%" stroke="f" fillcolor="#ED1C24">
                                <w:anchorlock/>
                                <center style="color:#ffffff;font-family:Arial,Helvetica,sans-serif;font-size:15px;font-weight:bold;">Buka dokumen</center>
                            </v:roundrect>
                            <![endif]-->
                            <!--[if !mso]><!-- -->
                            <a href="{{ $url }}" target="_blank" style="display:inline-block;min-width:160px;padding:13px 32px;background:#ED1C24;border-radius:6px;font-family:Arial,Helvetica,sans-serif;font-size:15px;font-weight:bold;line-height:18px;color:#ffffff;text-align:center;text-decoration:none;">Buka dokumen</a>
                            <!--<![endif]-->
                        </div>

                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border:1px solid #e5e7eb;border-radius:6px;font-size:14px;">
                            @foreach ($rows as $label => $value)
                                <tr>
                                    <td width="38%" valign="top" style="padding:9px 12px;border-bottom:1px solid #e5e7eb;color:#6b7280;">{{ $label }}</td>
                                    <td valign="top" style="padding:9px 12px;border-bottom:1px solid #e5e7eb;font-weight:bold;word-break:break-word;">{{ $value }}</td>
                                </tr>
                            @endforeach
                            <tr>
                                <td width="38%" valign="top" style="padding:9px 12px;color:#6b7280;">Status</td>
                                <td valign="top" style="padding:9px 12px;">
                                    <span style="display:inline-block;padding:2px 10px;border-radius:12px;font-size:12px;font-weight:bold;color:{{ $statusColor[0] }};background:{{ $statusColor[1] }};">{{ $statusLabel }}</span>
                                </td>
                            </tr>
                        </table>

                        <p style="margin:20px 0 0;font-size:12px;color:#6b7280;">
                            Tombol tidak berfungsi? Salin tautan ini ke browser:<br>
                            <a href="{{ $url }}" style="color:#003399;word-break:break-all;">{{ $url }}</a>
                        </p>
                    </td>
                </tr>

                <tr>
                    <td style="padding:14px 24px;background:#f9fafb;border-top:1px solid #e5e7eb;border-radius:0 0 8px 8px;font-size:12px;line-height:1.5;color:#6b7280;text-align:center;">
                        Email ini dikirim otomatis oleh sistem IRR. Mohon tidak membalas.<br>
                        &copy; {{ date('Y') }} PT. Infrastruktur Bisnis Sejahtera. All rights reserved.
                    </td>
                </tr>

            </table>
        </td>
    </tr>
</table>
</body>
</html>
