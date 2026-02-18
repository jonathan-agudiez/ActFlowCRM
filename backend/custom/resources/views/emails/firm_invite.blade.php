<!doctype html>
<html>
  <body style="font-family: ui-sans-serif, system-ui, -apple-system, Segoe UI, Roboto, Arial; background:#ffffff; color:#111;">
    @php($c = $branding['brand_color'] ?? '#111111')
    <div style="max-width:640px; margin:0 auto; padding:18px;">
      <div style="display:flex; align-items:center; gap:12px; margin-bottom:12px;">
        @if(!empty($branding['logo_url']))
          <img src="{{ $branding['logo_url'] }}" alt="logo" style="height:34px; border-radius:10px;">
        @endif
        <div style="font-weight:800; font-size:14px; letter-spacing:.2px;">{{ $branding['name'] }}</div>
      </div>

      <div style="border:1px solid #e5e7eb; border-radius:16px; padding:16px;">
        <h2 style="margin:0 0 8px 0; font-size:18px;">You're invited</h2>

        <p style="margin:0 0 10px 0; font-size:14px;">
          This email (<b>{{ $email }}</b>) has been invited to join <b>{{ $firmName }}</b> as <b>{{ $roleName }}</b>.
        </p>

        <p style="margin:0 0 12px 0;">
          <a href="{{ $acceptUrl }}" style="display:inline-block; padding:10px 14px; border-radius:14px; background:{{ $c }}; color:#fff; text-decoration:none; font-weight:800;">
            Accept invitation
          </a>
        </p>

        <p style="margin:0 0 10px 0; font-size:12px; color:#6b7280;">
          Or copy & paste:
          <br>
          <span style="word-break:break-all;">{{ $acceptUrl }}</span>
        </p>

        @if($expiresAtIso)
          <p style="margin:0; font-size:12px; color:#6b7280;">Expires: {{ $expiresAtIso }}</p>
        @endif
      </div>

      <p style="font-size:12px; color:#6b7280; margin-top:14px;">
        If you did not expect this invitation, you can ignore this email.
      </p>
    </div>
  </body>
</html>
