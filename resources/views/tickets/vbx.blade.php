<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<style>
  @page { margin: 0; }
  body { font-family: DejaVu Sans, sans-serif; margin: 0; padding: 0; color: #0B1F44; }
  .header { background-color: #0A4DA2; padding: 26px 28px 22px; color: #ffffff; }
  .header table { width: 100%; border-collapse: collapse; }
  .kicker { font-size: 8px; letter-spacing: 3px; color: #c9d8f0; font-weight: bold; }
  .title { font-size: 34px; font-weight: bold; margin: 2px 0; }
  .tagline { font-size: 8px; letter-spacing: 3px; color: #c9d8f0; font-weight: bold; }
  .logo { width: 58px; height: 58px; background: #ffffff; padding: 5px; border-radius: 6px; }
  .body { padding: 24px 28px 10px; }
  .label { font-size: 9px; letter-spacing: 2px; color: #707070; text-transform: uppercase; }
  .ref { font-size: 18px; font-weight: bold; letter-spacing: 1px; margin-bottom: 12px; }
  .name { font-size: 22px; font-weight: bold; margin: 2px 0 18px; }
  table.details { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
  table.details td { padding: 6px 0; font-size: 11px; vertical-align: top; border-bottom: 1px solid #e3e9f4; }
  table.details td.k { color: #707070; width: 80px; }
  table.details td.v { font-weight: bold; }
  .qr { text-align: center; padding: 6px 0 2px; }
  .qr img { width: 150px; height: 150px; }
  .free { display: inline-block; background: #eef2f9; color: #0A4DA2; font-size: 9px; font-weight: bold; letter-spacing: 2px; padding: 4px 10px; border-radius: 10px; }
  .footer { background: #0B2A5B; color: #c9d8f0; text-align: center; font-size: 9px; padding: 12px 24px; position: absolute; bottom: 0; left: 0; right: 0; }
</style>
</head>
<body>
  <div class="header">
    <table>
      <tr>
        <td>
          <div class="kicker">THE VISION BOARD EXPERIENCE</div>
          <div class="title">VBX 2027</div>
          <div class="tagline">SEE IT. CREATE IT. TOGETHER.</div>
        </td>
        @if ($logoDataUri)
          <td style="text-align:right; vertical-align:top;"><img class="logo" src="{{ $logoDataUri }}" alt="VBX"></td>
        @endif
      </tr>
    </table>
  </div>

  <div class="body">
    <div class="label">Attendee</div>
    <div class="name">{{ $registration->full_name }}</div>

    <div class="label">Reference</div>
    <div class="ref">{{ $registration->reference_number }} &nbsp;<span class="free">FREE ENTRY</span></div>

    <table class="details">
      <tr><td class="k">Date</td><td class="v">{{ $event['date_label'] }}</td></tr>
      <tr><td class="k">Time</td><td class="v">{{ $event['time_label'] }}</td></tr>
      <tr><td class="k">Venue</td><td class="v">{{ $event['venue'] }}</td></tr>
      <tr><td class="k">Enquiries</td><td class="v">{{ $event['enquiries_phone'] }}</td></tr>
    </table>

    <div class="qr">
      <img src="{{ $qrDataUri }}" alt="QR Code">
    </div>
  </div>

  <div class="footer">
    Present this ticket (printed or on your phone) at check-in. · Powered by {{ $event['organiser'] }} · #VBX2027
  </div>
</body>
</html>
