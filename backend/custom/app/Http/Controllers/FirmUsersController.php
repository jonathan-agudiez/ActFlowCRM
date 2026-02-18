<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class FirmUsersController extends Controller
{
  private function firmId(): int
  {
    $firmId = \App\Support\FirmContext::firmId();
    abort_unless($firmId, 403);
    return $firmId;
  }

  public function index()
  {
    $firmId = $this->firmId();

    $users = DB::table('firm_user_roles')
      ->join('users','users.id','=','firm_user_roles.user_id')
      ->join('roles','roles.id','=','firm_user_roles.role_id')
      ->where('firm_user_roles.firm_id',$firmId)
      ->select('users.id','users.name','users.email','roles.id as role_id','roles.name as role_name','firm_user_roles.active','firm_user_roles.updated_at')
      ->orderBy('users.name')
      ->get();

    $roles = DB::table('roles')->where('firm_id',$firmId)->orderBy('name')->get(['id','name']);

    return response()->json(['users'=>$users,'roles'=>$roles]);
  }

  public function changeRole(Request $request, User $user)
  {
    $firmId = $this->firmId();
    $data = $request->validate(['role_id'=>'required|integer|min:1']);
    $role = Role::query()->where('firm_id',$firmId)->where('id',$data['role_id'])->firstOrFail();

    DB::table('firm_user_roles')
      ->where('firm_id',$firmId)->where('user_id',$user->id)
      ->update(['role_id'=>$role->id,'updated_at'=>CarbonImmutable::now('UTC')]);

    \App\Support\Audit::log($firmId, Auth::id(), 'firm.user.role_changed', ['target_user_id'=>$user->id,'new_role_id'=>$role->id]);

    return response()->json(['ok'=>true]);
  }

  public function deactivate(User $user)
  {
    $firmId = $this->firmId();
    DB::table('firm_user_roles')->where('firm_id',$firmId)->where('user_id',$user->id)
      ->update(['active'=>false,'updated_at'=>CarbonImmutable::now('UTC')]);

    \App\Support\Audit::log($firmId, Auth::id(), 'firm.user.deactivated', ['target_user_id'=>$user->id]);
    return response()->json(['ok'=>true]);
  }

  public function reactivate(User $user)
  {
    $firmId = $this->firmId();
    DB::table('firm_user_roles')->where('firm_id',$firmId)->where('user_id',$user->id)
      ->update(['active'=>true,'updated_at'=>CarbonImmutable::now('UTC')]);

    \App\Support\Audit::log($firmId, Auth::id(), 'firm.user.reactivated', ['target_user_id'=>$user->id]);
    return response()->json(['ok'=>true]);
  }

  public function revokeSessions(User $user)
  {
    $firmId = $this->firmId();

    DB::table('personal_access_tokens')
      ->where('tokenable_type', User::class)
      ->where('tokenable_id', $user->id)
      ->delete();

    \App\Support\Audit::log($firmId, Auth::id(), 'firm.user.sessions_revoked', ['target_user_id'=>$user->id]);
    return response()->json(['ok'=>true]);
  }
}
