<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

class FirmBranding
{
  public static function fromFirmId(?int $firmId): array
  {
    if (!$firmId) return self::fallback();

    $firm = DB::table('firms')->where('id', $firmId)->first();
    if (!$firm) return self::fallback();

    // Use a relative URL so it works across custom domains/subdomains.
    // In production the UI and API are served under the same host.
    $logoUrl = $firm->brand_logo_path
      ? ("/api/public/firms/{$firmId}/logo")
      : null;

    return [
      'firm_id' => (int)$firm->id,
      'name' => $firm->name,
      'brand_color' => $firm->brand_color ?: '#111111',
      'logo_url' => $logoUrl,
      'support_email' => $firm->support_email,
      'website' => $firm->website,
      'address_line' => $firm->address_line,
    ];
  }

  private static function fallback(): array
  {
    return [
      'firm_id' => null,
      'name' => env('APP_NAME', 'ActFlow'),
      'brand_color' => '#111111',
      'logo_url' => null,
      'support_email' => null,
      'website' => null,
      'address_line' => null,
    ];
  }
}
