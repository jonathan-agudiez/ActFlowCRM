<!doctype html>
<html>
  <body style="font-family: Arial, sans-serif; background:#fff; color:#111;">
    @php($c = $branding['brand_color'] ?? '#111111')
    <div style="max-width:640px; margin:0 auto; padding:18px;">
      <div style="display:flex; align-items:center; gap:12px; margin-bottom:12px;">
        @if(!empty($branding['logo_url']))
          <img src="{{ $branding['logo_url'] }}" alt="logo" style="height:34px; border-radius:8px;">
        @endif
        <div style="font-weight:800; font-size:14px;">{{ $branding['name'] ?? 'ActFlow' }}</div>
      </div>

      <div style="border:1px solid #e5e5e5; border-radius:14px; padding:16px;">
        <h2 style="margin:0 0 8px 0;">
          @if($kind === 'overdue') Overdue task @else Task due soon @endif
        </h2>
        <p style="margin:0 0 10px 0;">Hi <b>{{ $userName }}</b>,</p>
        <p style="margin:0 0 10px 0;">Task: <b>{{ $title }}</b></p>
        @if($dueAtIso)
          <p style="margin:0 0 12px 0; font-size:12px; color:#666;">Due: {{ $dueAtIso }}</p>
        @endif

        <p style="margin:0 0 10px 0;">
          <a href="{{ $appUrl }}" style="display:inline-block; padding:10px 14px; border-radius:12px; background:{{ $c }}; color:#fff; text-decoration:none;">
            Open ActFlow
          </a>
        </p>
      </div>

      <p style="font-size:12px; color:#666; margin-top:14px;">
        You can control reminders in Settings.
      </p>
    </div>
  </body>
</html>
