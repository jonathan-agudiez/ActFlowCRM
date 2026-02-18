<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ResolveFirmByHost
{
  public function handle(Request $request, Closure $next)
  {
    // Allow internal endpoints that must work without tenant resolution (e.g. Caddy on-demand TLS ask).
    if ($request->is('api/tls/ask')) {
      return $next($request);
    }

    $host = strtolower($request->getHost());
    $firmId = null;

    // 1) verified custom domain
    $firmId = DB::table('firm_domains')
      ->where('hostname', $host)
      ->whereNotNull('verified_at')
      ->value('firm_id');

    // 2) subdomain: slug.<base>
    if (!$firmId && config('actflow.tenant_subdomain_mode')) {
      $base = strtolower(config('actflow.tenant_base_domain'));
      $suffix = '.' . $base;
      if (str_ends_with($host, $suffix)) {
        $slug = explode('.', $host)[0] ?? null;
        if ($slug) {
          $firmId = DB::table('firms')->where('slug', $slug)->value('id');
        }
      }
    }

    // 3) dev fallback
    if (!$firmId && !config('actflow.tenant_strict')) {
      $firmId = DB::table('firms')->orderBy('id')->value('id');
    }

    abort_unless($firmId, 404, 'Tenant not found');

    $request->attributes->set('firm_id', (int)$firmId);
    app()->instance('firm_id', (int)$firmId);

    return $next($request);
  }
}
