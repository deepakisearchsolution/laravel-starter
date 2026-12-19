<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Password Reset Request</title>
</head>
<body style="margin: 0; padding: 24px; background-color: #f1f5f9; font-family: Arial, Helvetica, sans-serif; color: #1e293b;">
    <table width="100%" cellpadding="0" cellspacing="0" style="max-width: 600px; margin: 0 auto; background-color: #ffffff; border-radius: 8px; overflow: hidden; border: 1px solid #e2e8f0;">
        <tr>
            <td style="background-color: #1e293b; color: #ffffff; padding: 20px 24px;">
                <h2 style="margin: 0; font-size: 18px;">{{ $appName ?? config('app.name') }}</h2>
                <p style="margin: 4px 0 0; font-size: 12px; color: #cbd5e1;">Password Reset Verification</p>
            </td>
        </tr>
        <tr>
            <td style="padding: 24px;">
                <p style="margin: 0 0 12px; font-size: 14px;">Hello <strong>{{ $userName ?? 'User' }}</strong>,</p>
                <p style="margin: 0 0 18px; font-size: 14px; line-height: 1.6;">
                    We received a request to reset your password. Use the verification code below to reset your password:
                </p>

                <div style="text-align: center; margin: 24px 0;">
                    <span style="display: inline-block; padding: 12px 28px; font-size: 24px; font-weight: bold; letter-spacing: 6px; background-color: #f8fafc; border: 2px dashed #1e293b; border-radius: 6px; color: #0f172a;">
                        {{ $token }}
                    </span>
                </div>

                <p style="margin: 0 0 8px; font-size: 13px; color: #475569;">
                    This code will expire in <strong>{{ $expiresInMinutes ?? 60 }} minutes</strong>.
                </p>
                <p style="margin: 0; font-size: 13px; color: #64748b;">
                    If you did not request a password reset, you can safely ignore this email.
                </p>
            </td>
        </tr>
    </table>
</body>
</html>
