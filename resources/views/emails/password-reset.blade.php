<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Password Reset</title>
</head>
<body style="font-family: Arial, Helvetica, sans-serif; background-color: #f4f6f9; margin: 0; padding: 24px; color: #1f2937;">
    <div style="max-width: 580px; margin: 0 auto; background: #ffffff; border-radius: 10px; border: 1px solid #e5e7eb; overflow: hidden;">
        <div style="background: #1b84ff; color: #ffffff; padding: 18px 24px;">
            <div style="font-size: 12px; opacity: 0.9; text-transform: uppercase;">{{ $schoolName }}</div>
            <h1 style="font-size: 18px; margin: 6px 0 0 0;">Reset Your Portal Password</h1>
        </div>
        <div style="padding: 24px; font-size: 14px; line-height: 1.6; color: #374151;">
            <p style="margin-top: 0;">Hello <strong>{{ $user->name }}</strong>,</p>
            <p>An administrator has sent you a password reset link for your {{ $schoolName }} account (<code>{{ $user->email }}</code>).</p>
            <div style="margin: 24px 0;">
                <a href="{{ $resetUrl }}" style="display: inline-block; background: #1b84ff; color: #ffffff; text-decoration: none; padding: 12px 22px; border-radius: 6px; font-size: 14px; font-weight: bold;">
                    Set New Password
                </a>
            </div>
            <p style="font-size: 12px; color: #6b7280; word-break: break-all;">
                If the button does not work, copy this link:<br>{{ $resetUrl }}
            </p>
        </div>
    </div>
</body>
</html>
