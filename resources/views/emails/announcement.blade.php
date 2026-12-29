<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{{ $announcement->title }}</title>
</head>
<body style="font-family: Arial, Helvetica, sans-serif; background-color: #f4f6f9; margin: 0; padding: 24px; color: #1f2937;">
    <div style="max-width: 600px; margin: 0 auto; background: #ffffff; border-radius: 10px; border: 1px solid #e5e7eb; overflow: hidden;">
        <div style="background: #1b84ff; color: #ffffff; padding: 18px 24px;">
            <div style="font-size: 12px; opacity: 0.9; text-transform: uppercase; letter-spacing: 0.5px;">{{ $schoolName }}</div>
            <h1 style="font-size: 18px; margin: 6px 0 0 0;">{{ $announcement->title }}</h1>
        </div>
        <div style="padding: 24px; font-size: 14px; line-height: 1.6; color: #374151;">
            <p style="margin-top: 0;">{!! nl2br(e($announcement->message)) !!}</p>
            <div style="margin-top: 24px; padding-top: 16px; border-top: 1px solid #e5e7eb; font-size: 12px; color: #6b7280;">
                Sent by <strong>{{ $senderName }}</strong> via {{ $schoolName }}.
            </div>
            <div style="margin-top: 16px;">
                <a href="{{ url('/admin/notifications') }}" style="display: inline-block; background: #1b84ff; color: #ffffff; text-decoration: none; padding: 10px 18px; border-radius: 6px; font-size: 13px; font-weight: bold;">
                    Open Announcements Portal
                </a>
            </div>
        </div>
    </div>
</body>
</html>
