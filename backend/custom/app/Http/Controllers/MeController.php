<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class MeController extends Controller
{
  public function show()
  {
    $u = Auth::user();
    $firmId = \App\Support\FirmContext::firmId();
    abort_unless($u && $firmId, 403);

    $role = DB::table('firm_user_roles')
      ->join('roles','roles.id','=','firm_user_roles.role_id')
      ->where('firm_user_roles.user_id',$u->id)
      ->where('firm_user_roles.firm_id',$firmId)
      ->where('firm_user_roles.active',true)
      ->select('roles.name')
      ->first();

    $perms = DB::table('firm_user_roles')
      ->where('firm_user_roles.user_id',$u->id)
      ->where('firm_user_roles.firm_id',$firmId)
      ->where('firm_user_roles.active',true)
      ->join('role_permissions','role_permissions.role_id','=','firm_user_roles.role_id')
      ->join('permissions','permissions.id','=','role_permissions.permission_id')
      ->pluck('permissions.key')
      ->unique()->values()->all();

    $firm = DB::table('firms')->where('id',$firmId)->select('id','name','slug')->first();

    $branding = \App\Support\FirmBranding::fromFirmId($firmId);

    $pref = \App\Models\UserPref::query()->firstOrCreate(
      ['firm_id'=>$firmId,'user_id'=>$u->id],
      ['email_task_due'=>true,'email_task_overdue'=>true,'email_invoice_paid'=>false,'timezone'=>'UTC']
    );

    $unread = (int)DB::table('notifications')
      ->where('firm_id',$firmId)
      ->where('user_id',$u->id)
      ->whereNull('read_at')
      ->count();

    return response()->json([
      'user' => ['id'=>$u->id,'name'=>$u->name,'email'=>$u->email],
      'firm' => $firm,
      'role' => $role?->name,
      'permissions' => $perms,
      'branding' => $branding,
      'prefs' => $pref,
      'unread_notifications' => $unread,
    ]);
  }
}
