<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TlsAskController extends Controller
{
  /**
   * Caddy on-demand TLS "ask" endpoint.
   * Returns 200 if the requested domain is allowed to receive a certificate.
   *
   * Caddy will call: http://api:8000/api/tls/ask?domain=example.com
   */
  public function __invoke(Request $request)
  {
    $domain = strtolower(trim((string)$request->query('domain', '')));
    if ($domain === '') return response('missing domain', 400);

    $base = strtolower(config('actflow.tenant_base_domain'));
    $subMode = (bool)config('actflow.tenant_subdomain_mode');

    // Allow the base domain itself (marketing / landing).
    if ($base && $domain === $base) return response('ok', 200);

    // Allow verified custom domains.
    $isVerifiedCustom = DB::table('firm_domains')
      ->where('hostname', $domain)
      ->whereNotNull('verified_at')
      ->exists();

    if ($isVerifiedCustom) return response('ok', 200);

    // Allow subdomains only if they map to an existing firm slug.
    if ($subMode && $base && str_ends_with($domain, '.' . $base)) {
      $slug = explode('.', $domain)[0] ?? null;
      if ($slug) {
        $exists = DB::table('firms')->where('slug', $slug)->exists();
        if ($exists) return response('ok', 200);
      }
    }

    return response('not allowed', 403);
  }
}
