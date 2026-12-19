<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daily Log Report - {{ $logDate }}</title>
</head>
<body style="margin: 0; padding: 24px; background-color: #f1f5f9; font-family: Arial, Helvetica, sans-serif; color: #1e293b;">
    <table width="100%" cellpadding="0" cellspacing="0" style="max-width: 620px; margin: 0 auto; background-color: #ffffff; border-radius: 8px; overflow: hidden; border: 1px solid #e2e8f0;">
        <tr>
            <td style="background-color: #1e293b; color: #ffffff; padding: 20px 24px;">
                <h2 style="margin: 0; font-size: 18px;">{{ $appName ?? config('app.name') }} — Daily Log Report</h2>
                <p style="margin: 4px 0 0; font-size: 12px; color: #cbd5e1;">Date: {{ $logDate }} ({{ $timezone }})</p>
            </td>
        </tr>
        <tr>
            <td style="padding: 24px;">
                <p style="margin: 0 0 14px; font-size: 14px; line-height: 1.6;">
                    Hello Super Admin, please find attached the application log file for <strong>{{ $logDate }}</strong>.
                </p>

                <table width="100%" cellpadding="8" cellspacing="0" style="border-collapse: collapse; font-size: 13px; background-color: #f8fafc; border: 1px solid #e2e8f0;">
                    <tr>
                        <td style="border-bottom: 1px solid #e2e8f0; font-weight: bold; width: 45%;">Log File</td>
                        <td style="border-bottom: 1px solid #e2e8f0;">{{ $fileName }}</td>
                    </tr>
                    <tr>
                        <td style="border-bottom: 1px solid #e2e8f0; font-weight: bold;">File Size</td>
                        <td style="border-bottom: 1px solid #e2e8f0;">{{ $fileSizeKb }} KB</td>
                    </tr>
                    <tr>
                        <td style="border-bottom: 1px solid #e2e8f0; font-weight: bold;">Error Entries</td>
                        <td style="border-bottom: 1px solid #e2e8f0; color: {{ $errorCount > 0 ? '#dc2626' : '#16a34a' }}; font-weight: bold;">{{ $errorCount }}</td>
                    </tr>
                    <tr>
                        <td style="border-bottom: 1px solid #e2e8f0; font-weight: bold;">Warning Entries</td>
                        <td style="border-bottom: 1px solid #e2e8f0;">{{ $warningCount }}</td>
                    </tr>
                    <tr>
                        <td style="font-weight: bold;">Environment</td>
                        <td>{{ $environment }}</td>
                    </tr>
                </table>
            </td>
        </tr>
        <tr>
            <td style="background-color: #f8fafc; padding: 14px 24px; font-size: 11px; color: #64748b; border-top: 1px solid #e2e8f0;">
                Automated nightly log delivery from {{ $appName ?? config('app.name') }}.
            </td>
        </tr>
    </table>
</body>
</html>
