<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kode Verifikasi SkillSwap</title>
</head>
<body style="margin: 0; padding: 0; background-color: #0c0822; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color: #ffffff;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color: #0c0822; padding: 40px 15px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width: 560px; background-color: #15103a; border: 1px solid rgba(124, 92, 255, 0.25); border-radius: 16px; overflow: hidden; box-shadow: 0 10px 40px rgba(0, 0, 0, 0.5);">
                    <!-- Header -->
                    <tr>
                        <td align="center" style="padding: 36px 30px 20px; background: linear-gradient(180deg, rgba(124, 92, 255, 0.15) 0%, rgba(21, 16, 58, 0) 100%);">
                            <h1 style="margin: 0; font-size: 26px; font-weight: 800; color: #ffffff; letter-spacing: -0.5px;">
                                Skill<span style="color: #6366f1;">Swap</span>
                            </h1>
                            <p style="margin: 6px 0 0; font-size: 13px; color: #94a3b8; text-transform: uppercase; letter-spacing: 1.5px; font-weight: 600;">
                                Platform Pertukaran Keahlian &amp; Gamifikasi
                            </p>
                        </td>
                    </tr>

                    <!-- Body Content -->
                    <tr>
                        <td style="padding: 20px 36px 36px;">
                            <h2 style="margin: 0 0 14px; font-size: 20px; font-weight: 700; color: #ffffff;">
                                Halo, {{ $user->name }}! 👋
                            </h2>
                            <p style="margin: 0 0 20px; font-size: 15px; line-height: 1.6; color: #cbd5e1;">
                                Terima kasih telah bergabung di <strong>SkillSwap</strong>. Untuk menyelesaikan pendaftaran akun Anda, silakan masukkan 6 digit kode verifikasi berikut ini pada layar pendaftaran:
                            </p>

                            <!-- Code Box -->
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin: 28px 0;">
                                <tr>
                                    <td align="center" style="background-color: #0c0822; border: 2px dashed #6366f1; border-radius: 12px; padding: 22px;">
                                        <div style="font-size: 12px; font-weight: 700; color: #818cf8; letter-spacing: 2px; text-transform: uppercase; margin-bottom: 8px;">
                                            Kode Verifikasi Anda
                                        </div>
                                        <div style="font-family: 'Courier New', Courier, monospace; font-size: 36px; font-weight: 800; letter-spacing: 12px; color: #ffffff; text-shadow: 0 0 12px rgba(99, 102, 241, 0.6);">
                                            {{ $code }}
                                        </div>
                                        <div style="font-size: 12px; color: #94a3b8; margin-top: 8px;">
                                            ⏱️ Berlaku selama 15 menit
                                        </div>
                                    </td>
                                </tr>
                            </table>

                            <p style="margin: 0 0 16px; font-size: 13px; line-height: 1.6; color: #94a3b8;">
                                ⚠️ <em>Peringatan keamanan: Jangan berikan kode ini kepada siapa pun, termasuk staf SkillSwap. Jika Anda tidak merasa mendaftar di SkillSwap, silakan abaikan email ini.</em>
                            </p>
                        </td>
                    </tr>

                    <!-- Footer -->
                    <tr>
                        <td align="center" style="padding: 20px 30px; background-color: #0c0822; border-top: 1px solid rgba(124, 92, 255, 0.15);">
                            <p style="margin: 0; font-size: 12px; color: #64748b;">
                                &copy; {{ date('Y') }} SkillSwap Platform. Hak Cipta Dilindungi.
                            </p>
                            <p style="margin: 4px 0 0; font-size: 11px; color: #475569;">
                                Email ini dikirimkan secara otomatis ke {{ $user->email }}.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>

