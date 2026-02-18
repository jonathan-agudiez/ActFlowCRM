<!doctype html>
<html>
<head>
  <meta charset="utf-8" />
  <style>
    body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #111; }
    .brand { color: {{ $branding['brand_color'] ?? '#111' }}; }
    .muted { color: #666; }
    table { width: 100%; border-collapse: collapse; }
    th, td { border: 1px solid #ddd; padding: 6px 8px; }
    th { background: #f5f5f5; }
  </style>
</head>
<body>
  <h1 class="brand">{{ $branding['name'] ?? 'ActFlow' }} – POA Pack Summary</h1>
  <p class="muted">Generated: {{ $generatedAt }}</p>

  <h2>Client</h2>
  <p><strong>{{ $poa->client_name }}</strong> @if($poa->client_email) ({{ $poa->client_email }}) @endif</p>
  <p>POA type: <strong>{{ $poa->poa_type }}</strong> · Status: <strong>{{ $poa->status }}</strong></p>

  <h2>Documents</h2>
  <table>
    <thead>
      <tr>
        <th>Name</th>
        <th>Tag</th>
        <th>Uploaded</th>
        <th>SHA256</th>
      </tr>
    </thead>
    <tbody>
    @foreach($docs as $d)
      <tr>
        <td>{{ $d->name }}</td>
        <td>{{ $d->pivot_tag ?? $d->tag }}</td>
        <td>{{ $d->uploaded_at }}</td>
        <td style="font-size:10px">{{ $d->sha256 }}</td>
      </tr>
    @endforeach
    </tbody>
  </table>

  <p class="muted" style="margin-top:14px">This pack contains a manifest + signature for integrity verification.</p>
</body>
</html>
