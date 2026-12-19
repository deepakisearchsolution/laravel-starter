<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $subject ?? 'Test Email' }}</title>
</head>
<body style="margin: 0; padding: 24px; background-color: #f1f5f9; font-family: Arial, Helvetica, sans-serif; color: #1e293b;">
    <table width="100%" cellpadding="0" cellspacing="0" style="max-width: 600px; margin: 0 auto; background-color: #ffffff; border-radius: 8px; overflow: hidden; border: 1px solid #e2e8f0;">
        <tr>
            <td style="background-color: #1e293b; color: #ffffff; padding: 20px 24px;">
                <h2 style="margin: 0; font-size: 18px;">{{ $appName ?? config('app.name') }}</h2>
                <p style="margin: 4px 0 0; font-size: 12px; color: #cbd5e1;">SMTP Configuration Test Email</p>
            </td>
        </tr>
        <tr>
            <td style="padding: 24px;">
                <p style="margin: 0 0 14px; font-size: 14px; line-height: 1.6;">
                    {{ $bodyMessage ?? 'Your SMTP configuration is working properly.' }}
                </p>

                <table width="100%" cellpadding="8" cellspacing="0" style="border-collapse: collapse; font-size: 13px; background-color: #f8fafc; border: 1px solid #e2e8f0;">
                    <tr>
                        <td style="border-bottom: 1px solid #e2e8f0; font-weight: bold; width: 40%;">SMTP Source</td>
                        <td style="border-bottom: 1px solid #e2e8f0;">{{ $smtpSource ?? 'env' }}</td>
                    </tr>
                    <tr>
                        <td style="border-bottom: 1px solid #e2e8f0; font-weight: bold;">SMTP Key</td>
                        <td style="border-bottom: 1px solid #e2e8f0;">{{ $smtpKey ?? 'default' }}</td>
                    </tr>
                    <tr>
                        <td style="border-bottom: 1px solid #e2e8f0; font-weight: bold;">Environment</td>
                        <td style="border-bottom: 1px solid #e2e8f0;">{{ $environment ?? app()->environment() }}</td>
                    </tr>
                    <tr>
                        <td style="font-weight: bold;">Sent At</td>
                        <td>{{ $sentAt ?? formatDisplayDateTime(now()) }}</td>
                    </tr>
                </table>
            </td>
        </tr>
        <tr>
            <td style="background-color: #f8fafc; padding: 14px 24px; font-size: 11px; color: #64748b; border-top: 1px solid #e2e8f0;">
                This is an automated test email from {{ $appName ?? config('app.name') }}.
            </td>
        </tr>
    </table>
</body>
</html>
