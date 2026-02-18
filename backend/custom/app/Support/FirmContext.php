<?php

namespace App\Support;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class FirmContext
{
  public static function firmId(): ?int
  {
    return app()->bound('firm_id') ? (int)app('firm_id') : null;
  }

  public static function roleName(): ?string
  {
    $user = Auth::user();
    $firmId = self::firmId();
    if (!$user || !$firmId) return null;

    $row = DB::table('firm_user_roles')
      ->join('roles', 'roles.id', '=', 'firm_user_roles.role_id')
      ->where('firm_user_roles.user_id', $user->id)
      ->where('firm_user_roles.firm_id', $firmId)
      ->where('firm_user_roles.active', true)
      ->select('roles.name')
      ->first();

    return $row?->name;
  }

  public static function isAdmin(): bool
  {
    return self::roleName() === 'admin';
  }

  public static function hasPermission(string $permKey): bool
  {
    $user = Auth::user();
    $firmId = self::firmId();
    if (!$user || !$firmId) return false;

    return DB::table('firm_user_roles')
      ->where('firm_user_roles.user_id', $user->id)
      ->where('firm_user_roles.firm_id', $firmId)
      ->where('firm_user_roles.active', true)
      ->join('role_permissions', 'role_permissions.role_id', '=', 'firm_user_roles.role_id')
      ->join('permissions', 'permissions.id', '=', 'role_permissions.permission_id')
      ->where('permissions.key', $permKey)
      ->exists();
  }
}
