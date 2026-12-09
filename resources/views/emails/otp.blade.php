<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Konfirmasi Akun Anda</title>
</head>
<body style="margin:0;padding:0;background-color:#f3f4f6;color:#171717;font-family:Arial,Helvetica,sans-serif;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color:#f3f4f6;width:100%;">
        <tr><td align="center" style="padding:32px 12px;">
            <table role="presentation" width="600" cellspacing="0" cellpadding="0" border="0" style="width:100%;max-width:600px;background-color:#ffffff;border:1px solid #d4d4d4;">
                <tr><td style="padding:24px 32px;border-bottom:3px solid #171717;font-size:22px;font-weight:700;letter-spacing:-0.5px;">belisepeda.</td></tr>
                <tr><td style="padding:32px;">
                    <h1 style="margin:0 0 16px;font-size:24px;line-height:1.3;color:#171717;">Konfirmasi Akun Anda</h1>
                    <p style="margin:0 0 12px;font-size:15px;line-height:1.6;">Halo {{ $user->name }},</p>
                    <p style="margin:0 0 24px;font-size:15px;line-height:1.6;color:#404040;">Gunakan kode berikut untuk memverifikasi akun Anda sebelum menjual sepeda.</p>
                    <table role="presentation" cellspacing="0" cellpadding="0" border="0" style="margin:0 auto 24px;border:2px solid #171717;background-color:#fafafa;">
                        <tr><td align="center" style="padding:18px 26px;color:#171717;font-family:'Courier New',monospace;font-size:34px;font-weight:700;letter-spacing:10px;">{{ $code }}</td></tr>
                    </table>
                    <p style="margin:0 0 12px;font-size:14px;line-height:1.6;color:#404040;">Kode ini berlaku selama <strong>5 menit</strong>.</p>
                    <p style="margin:0 0 20px;padding:12px;border-left:3px solid #737373;background-color:#f5f5f5;font-size:13px;line-height:1.6;color:#404040;">Jangan bagikan kode ini kepada siapa pun, termasuk pihak belisepeda.</p>
                    <p style="margin:0;font-size:13px;line-height:1.6;color:#737373;">Jika Anda tidak merasa meminta kode ini, abaikan email ini.</p>
                </td></tr>
                <tr><td style="padding:20px 32px;border-top:1px solid #e5e5e5;color:#737373;font-size:12px;line-height:1.7;">belisepeda. &copy; {{ date('Y') }}<br>Email ini dikirim otomatis. Mohon jangan membalas email ini.</td></tr>
            </table>
        </td></tr>
    </table>
</body>
</html>
