<?php

namespace App\Http\Controllers;

use App\Models\Poa;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Http\Request;

class PortalLinkController extends Controller
{
  public function create(Request $request, Poa $poa)
  {
    $firmId = \App\Support\FirmContext::firmId();
    abort_unless($firmId && $poa->firm_id == $firmId, 404);

    $token = Str::random(64);
    $expires = CarbonImmutable::now('UTC')->addDays(30);

    DB::table('client_portal_tokens')->insert([
      'poa_id' => $poa->id,
      'token' => $token,
      'expires_at' => $expires,
      'revoked_at' => null,
      'created_at' => now('UTC'),
      'updated_at' => now('UTC'),
    ]);

    \App\Support\Audit::log($firmId, Auth::id(), 'poa.portal_link.created', ['poa_id'=>$poa->id]);

        // Host-aware portal URL so links work for custom domains and subdomains.
    $proto = $request->header('X-Forwarded-Proto') ?: $request->getScheme();
    $base = $proto . '://' . $request->getHost();
    $url = rtrim($base,'/') . "/portal/" . $token;

    return response()->json(['ok'=>true,'portal_url'=>$url,'expires_at'=>$expires->toIso8601String()]);
  }
}
