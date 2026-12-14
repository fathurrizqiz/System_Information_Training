<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Reset Kata Sandi</title>
</head>
<body style="margin:0; padding:0; background-color:#f4f6f9; font-family:Arial, Helvetica, sans-serif;">
    <table width="100%" cellpadding="0" cellspacing="0" style="background:#f4f6f9; padding:40px 0;">
        <tr>
            <td align="center">
                <table width="600" cellpadding="0" cellspacing="0" style="background:#ffffff; border-radius:10px; overflow:hidden; box-shadow:0 2px 10px rgba(0,0,0,.08);">
                    <tr>
                        <td align="center" style="background:#0dfd2d; color:#ffffff; padding:25px;">
                            <img
                                src="{{ $logoUrl }}"
                                alt="Logo Sistem Diklat"
                                width="80"
                                style="display:block; margin:0 auto 12px; border-radius:50%;"
                            >
                            <h1 style="text-color:#ffffff; margin:0; font-size:24px;">Sistem Diklat</h1>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:35px; color:#333333;">
                            <h2 style="margin-top:0;">Reset Kata Sandi</h2>
                            <p style="line-height:1.8;">
                                Kami menerima permintaan untuk mereset kata sandi akun Anda.
                            </p>
                            <table cellpadding="0" cellspacing="0" style="margin:25px 0;">
                                <tr>
                                    <td align="center" style="background:#0d6efd; border-radius:6px;">
                                        <a
                                            href="{{ $resetUrl }}"
                                            style="display:inline-block; padding:13px 24px; color:#ffffff; text-decoration:none; font-weight:bold;"
                                        >
                                            Reset Kata Sandi
                                        </a>
                                    </td>
                                </tr>
                            </table>
                            <p style="line-height:1.8;">
                                Tautan ini berlaku selama <strong>{{ $expires }} menit</strong>.
                            </p>
                            <p style="line-height:1.8;">
                                Jika Anda tidak meminta reset kata sandi, abaikan email ini.
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td align="center" style="background:#f8f9fa; color:#777777; padding:18px; font-size:13px;">
                            © {{ date('Y') }} Sistem Diklat<br>
                            Email ini dikirim secara otomatis, mohon tidak membalas email ini.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
