<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>You're registered for VBX 2027</title>
</head>
<body style="margin:0; padding:0; background-color:#eef2f9; font-family:-apple-system, BlinkMacSystemFont, 'Segoe UI', Helvetica, Arial, sans-serif;">
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#eef2f9; padding:32px 16px;">
    <tr>
      <td align="center">
        <table role="presentation" width="100%" style="max-width:560px; background-color:#ffffff; border-radius:16px; overflow:hidden;">
          <tr>
            <td style="background-color:#0A4DA2; padding:28px 32px;">
              <span style="color:#c9d8f0; font-size:11px; letter-spacing:3px; font-weight:700;">THE VISION BOARD EXPERIENCE</span><br>
              <span style="color:#ffffff; font-size:30px; font-weight:800; letter-spacing:-0.5px;">VBX 2027</span><br>
              <span style="color:#c9d8f0; font-size:11px; letter-spacing:3px; font-weight:700;">SEE IT. CREATE IT. TOGETHER.</span>
            </td>
          </tr>
          <tr>
            <td style="padding:32px;">
              <h1 style="margin:0 0 16px; font-size:20px; color:#0B1F44;">You're in, {{ \Illuminate\Support\Str::before($registration->full_name, ' ') ?: $registration->full_name }}!</h1>

              <p style="margin:0 0 16px; font-size:14px; line-height:1.6; color:#4a4a4a;">
                Thank you for registering for <strong>VBX 2027 — The Vision Board Experience</strong>.
                Your seat is reserved. Your 2027 deserves more than a New Year's resolution, and we can't wait to build it with you.
              </p>

              <table role="presentation" width="100%" style="background-color:#eef2f9; border-radius:12px; margin:20px 0;">
                <tr>
                  <td style="padding:16px 20px; font-size:14px; line-height:1.8; color:#4a4a4a;">
                    <strong style="color:#0B1F44;">Reference:</strong> {{ $registration->reference_number }}<br>
                    <strong style="color:#0B1F44;">Date:</strong> {{ $event['date_label'] }}<br>
                    <strong style="color:#0B1F44;">Time:</strong> {{ $event['time_label'] }}<br>
                    <strong style="color:#0B1F44;">Venue:</strong> {{ $event['venue'] }}
                  </td>
                </tr>
              </table>

              <p style="margin:0 0 8px; font-size:14px; font-weight:700; color:#0B1F44;">What we'll cover</p>
              <ol style="margin:0 0 20px; padding-left:20px; font-size:14px; line-height:1.8; color:#4a4a4a;">
                <li>Guided reflection on 2026</li>
                <li>Building Wealth Intentionally</li>
                <li>Personal branding for growth</li>
                <li>Your 2027 plan &amp; vision board</li>
              </ol>

              <p style="margin:0 0 16px; font-size:14px; line-height:1.6; color:#4a4a4a;">
                Your ticket is attached as a PDF. Please bring it (printed or on your phone) for check-in.
                Entry is free, and seats are limited, so if you can no longer attend, kindly let us know so someone else can take your seat.
              </p>

              <table role="presentation" width="100%" style="margin:8px 0 24px;">
                <tr>
                  <td align="center" style="background-color:#0A4DA2; border-radius:10px;">
                    <a href="{{ $registration->portalUrl() }}" style="display:block; padding:14px 20px; color:#ffffff; font-size:15px; font-weight:700; text-decoration:none;">
                      Open My VBX &rarr;
                    </a>
                  </td>
                </tr>
              </table>
              <p style="margin:0 0 16px; font-size:13px; line-height:1.6; color:#4a4a4a;">
                <strong>My VBX</strong> is your personal page: your ticket QR code for check-in, the
                Connection Exchange cards for meeting people on the day, and your 2027 Goal Card.
                Keep this email &mdash; the button is your private link.
              </p>

              <p style="margin:0 0 24px; font-size:14px; line-height:1.6; color:#4a4a4a;">
                Enquiries: <strong>{{ $event['enquiries_phone'] }}</strong>
              </p>

              <p style="margin:0; font-size:14px; line-height:1.6; color:#4a4a4a;">
                See you there,<br>
                The VBX Team<br>
                <span style="color:#707070; font-size:12px;">Powered by {{ $event['organiser'] }} · #VBX2027</span>
              </p>
            </td>
          </tr>
        </table>
        <p style="margin:16px 0 0; font-size:11px; color:#8a94a6; text-align:center;">
          Registration platform developed by <strong>Resilience Nigeria</strong>
        </p>
      </td>
    </tr>
  </table>
</body>
</html>
