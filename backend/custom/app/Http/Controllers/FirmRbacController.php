<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;

class FirmRbacController extends Controller
{
  public function index()
  {
    $firmId = \App\Support\FirmContext::firmId();
    abort_unless($firmId, 403);

    $roles = DB::table('roles')->where('firm_id',$firmId)->orderBy('name')->get(['id','name']);
    $permissions = DB::table('permissions')->orderBy('key')->get(['id','key','label']);

    $rolePermissions = DB::table('role_permissions')
      ->join('roles','roles.id','=','role_permissions.role_id')
      ->join('permissions','permissions.id','=','role_permissions.permission_id')
      ->where('roles.firm_id',$firmId)
      ->select('roles.id as role_id','permissions.key as perm')
      ->get()
      ->groupBy('role_id');

    return response()->json([
      'roles' => $roles,
      'permissions' => $permissions,
      'role_permissions' => $rolePermissions,
    ]);
  }
}
