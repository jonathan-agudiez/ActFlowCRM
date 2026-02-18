<?php

namespace App\Http\Controllers;

use App\Mail\FirmInviteMail;
use App\Models\Role;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class FirmInvitesController extends Controller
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
    $rows = DB::table('firm_invites')
      ->join('roles','roles.id','=','firm_invites.role_id')
      ->where('firm_invites.firm_id',$firmId)
      ->orderByDesc('firm_invites.created_at')
      ->select('firm_invites.id','firm_invites.email','roles.name as role_name','firm_invites.expires_at','firm_invites.accepted_at','firm_invites.revoked_at','firm_invites.created_at')
      ->get();
    return response()->json($rows);
  }

  public function create(Request $request)
  {
    $firmId = $this->firmId();
    $data = $request->validate([
      'email' => 'required|email|max:255',
      'role_id' => 'required|integer',
      'expires_days' => 'sometimes|integer|min:1|max:365',
    ]);

    $role = Role::query()->where('firm_id',$firmId)->where('id',$data['role_id'])->firstOrFail();

    $email = strtolower(trim($data['email']));
    $now = CarbonImmutable::now('UTC');
    $expires = $now->addDays((int)($data['expires_days'] ?? 14));
    $token = Str::random(64);

    DB::table('firm_invites')
      ->where('firm_id',$firmId)
      ->where('email',$email)
      ->whereNull('accepted_at')
      ->whereNull('revoked_at')
      ->update(['revoked_at'=>$now,'updated_at'=>$now]);

    $id = DB::table('firm_invites')->insertGetId([
      'firm_id'=>$firmId,
      'email'=>$email,
      'role_id'=>$role->id,
      'token'=>$token,
      'expires_at'=>$expires,
      'invited_by_user_id'=>Auth::id(),
      'created_at'=>$now,
      'updated_at'=>$now,
    ]);

    // In production, UI and API share the same host. Build a host-aware URL
    // so invites work for custom domains and subdomains.
    $proto = $request->header('X-Forwarded-Proto') ?: $request->getScheme();
    $frontendBase = $proto . '://' . $request->getHost();
    $acceptUrl = rtrim($frontendBase,'/') . "/invite/$token";
    $branding = \App\Support\FirmBranding::fromFirmId($firmId);
    $firmName = DB::table('firms')->where('id',$firmId)->value('name') ?: 'Firm';

    Mail::to($email)->queue(new FirmInviteMail(
      $branding,
      $firmName,
      $email,
      $role->name,
      $acceptUrl,
      $expires->toIso8601String()
    ));

    \App\Support\Audit::log($firmId, Auth::id(), 'firm.invite.created', ['email'=>$email,'role'=>$role->name]);

    return response()->json([
      'ok'=>true,
      'invite_id'=>$id,
      'accept_url'=>$acceptUrl,
      'expires_at'=>$expires->toIso8601String(),
    ], 201);
  }

  public function revoke(int $invite)
  {
    $firmId = $this->firmId();
    $now = CarbonImmutable::now('UTC');

    DB::table('firm_invites')
      ->where('firm_id',$firmId)
      ->where('id',$invite)
      ->whereNull('accepted_at')
      ->update(['revoked_at'=>$now,'updated_at'=>$now]);

    \App\Support\Audit::log($firmId, Auth::id(), 'firm.invite.revoked', ['invite_id'=>$invite]);

    return response()->json(['ok'=>true]);
  }

  // ---------- PUBLIC ----------

  public function showPublic(string $token)
  {
    $now = CarbonImmutable::now('UTC');

    $inv = DB::table('firm_invites')
      ->join('roles','roles.id','=','firm_invites.role_id')
      ->join('firms','firms.id','=','firm_invites.firm_id')
      ->where('firm_invites.token',$token)
      ->select('firm_invites.email','firm_invites.expires_at','firm_invites.accepted_at','firm_invites.revoked_at','roles.name as role_name','firms.name as firm_name','firm_invites.firm_id')
      ->first();

    if (!$inv) return response()->json(['message'=>'Invalid token'], 404);
    if ($inv->revoked_at) return response()->json(['message'=>'Invite revoked'], 403);
    if ($inv->accepted_at) return response()->json(['message'=>'Invite already accepted'], 409);
    if ($inv->expires_at && CarbonImmutable::parse($inv->expires_at)->lt($now)) return response()->json(['message'=>'Invite expired'], 403);

    $branding = \App\Support\FirmBranding::fromFirmId((int)$inv->firm_id);

    return response()->json([
      'email'=>$inv->email,
      'firm_name'=>$inv->firm_name,
      'role_name'=>$inv->role_name,
      'expires_at'=>$inv->expires_at,
      'branding'=>$branding,
    ]);
  }

  public function acceptPublic(Request $request, string $token)
  {
    $now = CarbonImmutable::now('UTC');

    $data = $request->validate([
      'name' => 'required|string|max:120',
    ]);

    return DB::transaction(function () use ($token, $data, $now, $request) {
      $inv = DB::table('firm_invites')->where('token',$token)->lockForUpdate()->first();
      if (!$inv) return response()->json(['message'=>'Invalid token'], 404);
      if ($inv->revoked_at) return response()->json(['message'=>'Invite revoked'], 403);
      if ($inv->accepted_at) return response()->json(['message'=>'Invite already accepted'], 409);
      if ($inv->expires_at && CarbonImmutable::parse($inv->expires_at)->lt($now)) return response()->json(['message'=>'Invite expired'], 403);

      $email = strtolower($inv->email);
      $firmId = (int)$inv->firm_id;

      $user = User::query()->where('email',$email)->first();
      if (!$user) {
        $user = User::create([
          'name' => $data['name'],
          'email' => $email,
          'password' => Hash::make(Str::random(64)),
        ]);
      }

      // Assign role (1 role per user+firm)
      DB::table('firm_user_roles')->updateOrInsert(
        ['firm_id'=>$firmId,'user_id'=>$user->id],
        ['role_id'=>(int)$inv->role_id,'active'=>true,'created_at'=>$now,'updated_at'=>$now]
      );

      DB::table('firm_invites')->where('id',$inv->id)->update([
        'accepted_at'=>$now,
        'accepted_user_id'=>$user->id,
        'updated_at'=>$now,
      ]);

      // Send password setup email (Laravel reset flow)
      Password::sendResetLink(['email'=>$user->email]);

      \App\Support\Audit::log($firmId, $user->id, 'firm.invite.accepted', ['email'=>$email,'role_id'=>(int)$inv->role_id,'ip'=>$request->ip()]);

      $tokenPlain = $user->createToken('invite_accept')->plainTextToken;

      return response()->json(['ok'=>true,'token'=>$tokenPlain,'email'=>$user->email]);
    });
  }
}
