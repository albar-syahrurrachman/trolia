<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi Email - Trolia</title>
</head>
<body style="margin:0; padding:0; background-color:#F1F8E9; font-family:Arial, Helvetica, sans-serif; color:#1A1A1A;">
    <table width="100%" cellpadding="0" cellspacing="0" role="presentation" style="background-color:#F1F8E9; padding: 24px 0;">
        <tr>
            <td align="center">
                <table width="600" cellpadding="0" cellspacing="0" role="presentation" style="max-width:600px; width:100%; background-color:#FFFFFF; border-radius:20px; overflow:hidden;">
                    <tr>
                        <td style="background-color:#2DB523; padding:28px 24px; text-align:center;">
                            <h1 style="margin:0; font-size:32px; font-weight:700; color:#FFFFFF; font-family:Arial, Helvetica, sans-serif;">trolia</h1>
                            <p style="margin:8px 0 0; font-size:14px; color:rgba(255,255,255,0.85);">Belanja Mudah, Harga Hemat!</p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:32px 32px 24px;">
                            <p style="margin:0 0 20px; font-size:20px; font-weight:700; color:#1A1A1A;">Halo, {{ $userName }}!</p>
                            <p style="margin:0 0 24px; font-size:15px; line-height:1.75; color:#6B7280;">Terima kasih telah mendaftar di Trolia! Untuk mengaktifkan akun kamu dan mulai berbelanja, silakan verifikasi alamat email kamu dengan mengklik tombol di bawah ini.</p>
                            <table width="100%" cellpadding="0" cellspacing="0" role="presentation" style="margin:0 auto 24px;">
                                <tr>
                                    <td align="center">
                                        <a href="{{ $verificationUrl }}" style="display:inline-block; background-color:#2DB523; color:#FFFFFF; text-decoration:none; font-weight:700; padding:14px 32px; border-radius:10px; font-size:15px;">Verifikasi Email Sekarang</a>
                                    </td>
                                </tr>
                            </table>
                            <p style="margin:0 0 18px; font-size:13px; line-height:1.7; color:#6B7280;">Tombol berlaku selama 60 menit. Jika kamu tidak membuat akun di Trolia, abaikan email ini.</p>
                            <hr style="border:none; border-top:1px solid #E5E7EB; margin:0 0 20px;">
                            <p style="margin:0 0 12px; font-size:13px; line-height:1.7; color:#6B7280;">Jika tombol tidak berfungsi, salin dan tempel link berikut di browser kamu:</p>
                            <p style="word-break:break-all; background-color:#F7F7F7; border-radius:10px; padding:14px 16px; font-size:13px; color:#1A1A1A;">{{ $verificationUrl }}</p>
                        </td>
                    </tr>
                    <tr>
                        <td style="background-color:#F1F8E9; padding:20px 32px 28px; font-size:12px; color:#6B7280; text-align:center;">
                            <p style="margin:0 0 8px;">&copy; {{ date('Y') }} Trolia. All Rights Reserved.</p>
                            <p style="margin:0 0 10px;">DUSUN SIMPAR, RT.064/RW.028, Panjalu, Kec. Panjalu, Kabupaten Ciamis, Jawa Barat 46264</p>
                            <p style="margin:0; line-height:1.6; color:#6B7280;">Email ini dikirim karena ada permintaan verifikasi email untuk akun ini. Jika bukan kamu, abaikan email ini.</p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
