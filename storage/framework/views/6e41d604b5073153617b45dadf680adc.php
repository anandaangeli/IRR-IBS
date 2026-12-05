<html><head>
    <meta charset="utf-8">
    <title>IRR Notification</title>
</head>

<body style="margin:0;padding:0;background-color:#f4f4f4;font-family:Arial,Helvetica,sans-serif;">

<table width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="#f4f4f4">
    <tbody><tr>
        <td align="center" style="padding:30px 15px;">

            <table width="600" cellpadding="0" cellspacing="0" border="0" bgcolor="#ffffff" style="border-radius:8px;overflow:hidden;">

                <!-- Header -->
                <tbody><tr>
                    <td style="background-color:#0b5394;padding:20px;">
                        <h2 style="margin:0;color:#ffffff;font-size:18px;">
                            [IRR] Permintaan Tindak Lanjut Dokumen
                        </h2>
                    </td>
                </tr>

                <!-- Body -->
                <tr>
                    <td style="padding:30px;color:#333333;font-size:14px;line-height:1.7;">

                        <p>Yth. Bapak/Ibu,</p>

                        <p>
                            <?php echo e($what); ?><br>
                            Silakan login ke aplikasi IRR atau <a href="<?php echo e($url); ?>">klik di sini</a> untuk membuka dokumen.
                        </p>

                        <h3 style="margin-top:25px;color:#744700;font-size:15px;">
                            Detail Dokumen
                        </h3>

                        <table width="100%" cellpadding="6" cellspacing="0" border="0" style="font-size:14px;">
                            <tbody>
                            <tr>
                                <td width="180"><strong>Nomor Dokumen</strong></td>
                                <td>: <?php echo e($doc->document_no); ?></td>
                            </tr>
                            <tr>
                                <td><strong>Site</strong></td>
                                <td>: <?php echo e($site); ?></td>
                            </tr>
                            <tr>
                                <td><strong>Jenis</strong></td>
                                <td>: <?php echo e($doc->irr_type === 'RENEWAL' ? 'Renewal' : 'New'); ?></td>
                            </tr>
                            <tr>
                                <td><strong>Diproses Oleh</strong></td>
                                <td>: <?php echo e($by); ?></td>
                            </tr>
                            <tr>
                                <td><strong>Status</strong></td>
                                <td>: <?php echo e($doc->status); ?></td>
                            </tr>
                            </tbody>
                        </table>
                        <br>

                        <p>
                            Jika ada pertanyaan atau kendala sistem, silakan hubungi tim terkait.
                        </p>

                        <p>
                            <br>
                            Terima kasih,<br>
                            <br>
                            <strong>IRR - Integrated Readiness Review</strong>
                        </p>

                    </td>
                </tr>

                <!-- Footer -->
                <tr>
                    <td style="background:#f0f0f0;padding:12px;text-align:center;font-size:12px;color:#777;">
                        *** Email ini dikirim otomatis oleh sistem IRR. Mohon tidak membalas. ***<br>
                        <br>
                        Copyright © <?php echo e(date('Y')); ?> PT. Infrastruktur Bisnis Sejahtera. All rights reserved.
                    </td>
                </tr>

            </tbody></table>

        </td>
    </tr>
</tbody></table>

</body></html>
<?php /**PATH D:\maganghub\IRR-website\irr-system\resources\views/emails/notification.blade.php ENDPATH**/ ?>