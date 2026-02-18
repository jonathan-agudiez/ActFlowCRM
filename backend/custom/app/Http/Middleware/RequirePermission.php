<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class RequirePermission
{
  public function handle(Request $request, Closure $next, string $permissionKey)
  {
    abort_unless(\App\Support\FirmContext::hasPermission($permissionKey), 403);
    return $next($request);
  }
}
