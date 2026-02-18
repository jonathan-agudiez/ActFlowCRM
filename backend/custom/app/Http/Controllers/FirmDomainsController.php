<?php

namespace App\Http\Controllers;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class FirmDomainsController extends Controller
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
    $rows = DB::table('firm_domains')->where('firm_id',$firmId)
      ->orderByDesc('is_primary')->orderBy('hostname')->get();
    return response()->json($rows);
  }

  public function create(Request $request)
  {
    $firmId = $this->firmId();
    $data = $request->validate([
      'hostname' => 'required|string|max:255',
      'is_primary' => 'sometimes|boolean',
    ]);

    $host = strtolower(trim($data['hostname']));
    $token = Str::random(48);
    $now = CarbonImmutable::now('UTC');

    DB::table('firm_domains')->insert([
      'firm_id' => $firmId,
      'hostname' => $host,
      'is_primary' => (bool)($data['is_primary'] ?? false),
      'verification_token' => $token,
      'verified_at' => null,
      'created_at' => $now,
      'updated_at' => $now,
    ]);

    \App\Support\Audit::log($firmId, Auth::id(), 'firm.domain.created', ['hostname'=>$host]);

    return response()->json([
      'ok' => true,
      'hostname' => $host,
      'verification_token' => $token,
      'dns_txt_name' => "_actflow-verification.$host",
      'dns_txt_value' => $token,
    ], 201);
  }

  public function verify(Request $request)
  {
    $firmId = $this->firmId();
    $data = $request->validate(['hostname'=>'required|string|max:255']);
    $host = strtolower(trim($data['hostname']));

    $row = DB::table('firm_domains')->where('firm_id',$firmId)->where('hostname',$host)->first();
    if (!$row) return response()->json(['message'=>'Domain not found'],404);
    if (!$row->verification_token) return response()->json(['message'=>'No verification token'],422);

    $txtName = "_actflow-verification.$host";
    $records = dns_get_record($txtName, DNS_TXT) ?: [];
    $ok = false;
    foreach ($records as $r) {
      $val = $r['txt'] ?? '';
      if ($val === $row->verification_token) { $ok = true; break; }
    }

    if (!$ok) {
      return response()->json([
        'message' => 'TXT record not found or does not match',
        'txt_name' => $txtName,
        'expected' => $row->verification_token,
      ], 422);
    }

    $now = CarbonImmutable::now('UTC');
    DB::table('firm_domains')->where('id',$row->id)->update(['verified_at'=>$now,'updated_at'=>$now]);
    \App\Support\Audit::log($firmId, Auth::id(), 'firm.domain.verified', ['hostname'=>$host]);

    return response()->json(['ok'=>true,'verified_at'=>$now->toIso8601String()]);
  }

  public function setPrimary(Request $request)
  {
    $firmId = $this->firmId();
    $data = $request->validate(['hostname'=>'required|string|max:255']);
    $host = strtolower(trim($data['hostname']));

    $row = DB::table('firm_domains')->where('firm_id',$firmId)->where('hostname',$host)->whereNotNull('verified_at')->first();
    if (!$row) return response()->json(['message'=>'Domain not verified'],422);

    DB::transaction(function () use ($firmId, $row) {
      DB::table('firm_domains')->where('firm_id',$firmId)->update(['is_primary'=>false]);
      DB::table('firm_domains')->where('id',$row->id)->update(['is_primary'=>true]);
    });

    \App\Support\Audit::log($firmId, Auth::id(), 'firm.domain.primary_set', ['hostname'=>$host]);
    return response()->json(['ok'=>true]);
  }

  public function delete(Request $request)
  {
    $firmId = $this->firmId();
    $data = $request->validate(['hostname'=>'required|string|max:255']);
    $host = strtolower(trim($data['hostname']));

    DB::table('firm_domains')->where('firm_id',$firmId)->where('hostname',$host)->delete();
    \App\Support\Audit::log($firmId, Auth::id(), 'firm.domain.deleted', ['hostname'=>$host]);
    return response()->json(['ok'=>true]);
  }
}
