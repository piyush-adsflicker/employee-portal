<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Password Reset OTP</title>
</head>
<body style="margin:0;padding:0;background-color:#f8fafc;font-family:Arial,Helvetica,sans-serif;color:#1e293b;">
    <table width="100%" cellpadding="0" cellspacing="0" style="padding:32px 16px;">
        <tr>
            <td align="center">
                <table width="100%" cellpadding="0" cellspacing="0" style="max-width:520px;background:#ffffff;border-radius:14px;border:1px solid #e2e8f0;overflow:hidden;">
                    <tr>
                        <td style="background:{{ $portalLabel === 'Management Portal' ? '#4f46e5' : '#0d9488' }};padding:22px 28px;color:#ffffff;">
                            <h2 style="margin:0;font-size:20px;font-weight:700;">{{ $portalLabel }}</h2>
                            <p style="margin:4px 0 0;font-size:13px;opacity:0.9;">Password Reset Verification</p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:28px;">
                            <p style="margin:0 0 12px;font-size:15px;">Hello <strong>{{ $userName }}</strong>,</p>
                            <p style="margin:0 0 20px;font-size:14px;line-height:1.6;color:#475569;">
                                We received a request to reset your password. Use the 6-digit One-Time Password (OTP) below to continue:
                            </p>

                            <div style="text-align:center;margin:24px 0;">
                                <span style="display:inline-block;padding:14px 28px;font-size:30px;font-weight:800;letter-spacing:8px;font-family:monospace;background:#f1f5f9;color:#0f172a;border-radius:10px;border:1px dashed #cbd5e1;">
                                    {{ $otp }}
                                </span>
                            </div>

                            <p style="margin:0 0 10px;font-size:13px;color:#475569;">
                                This OTP is valid for <strong>{{ $expiryMinutes }} minutes</strong>. Do not share this code with anyone.
                            </p>
                            <p style="margin:0;font-size:12px;color:#94a3b8;">
                                If you did not request a password reset, you can safely ignore this email.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>