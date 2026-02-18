<?php

namespace App\Http\Controllers;

use App\Models\ClientPortalToken;
use App\Models\Document;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ClientPortalController extends Controller
{
  private function portalRecord(string $token)
  {
    $now = CarbonImmutable::now('UTC');
    $rec = DB::table('client_portal_tokens')
      ->where('token',$token)
      ->whereNull('revoked_at')
      ->where(function ($q) use ($now) {
        $q->whereNull('expires_at')->orWhere('expires_at','>',$now);
      })
      ->first();
    abort_unless($rec, 404);
    return $rec;
  }

  public function show(string $token)
  {
    $rec = $this->portalRecord($token);

    $poa = DB::table('poas')->where('id',$rec->poa_id)->first();
    abort_unless($poa, 404);

    $branding = \App\Support\FirmBranding::fromFirmId((int)$poa->firm_id);

    $requirements = DB::table('poa_requirements')
      ->where('poa_type',$poa->poa_type)
      ->orderBy('sort')
      ->get(['doc_tag','label','required']);

    $docs = DB::table('documents')
      ->join('poa_documents','poa_documents.document_id','=','documents.id')
      ->where('poa_documents.poa_id',$poa->id)
      ->orderByDesc('documents.uploaded_at')
      ->get(['documents.id','documents.name','documents.mime','documents.size_bytes','documents.tag','documents.uploaded_at']);

    return response()->json([
      'branding' => $branding,
      'poa' => [
        'id' => (int)$poa->id,
        'client_name' => $poa->client_name,
        'poa_type' => $poa->poa_type,
        'status' => $poa->status,
      ],
      'requirements' => $requirements,
      'documents' => $docs,
    ]);
  }

  public function upload(Request $request, string $token)
  {
    $rec = $this->portalRecord($token);

    $data = $request->validate([
      'file' => 'required|file|max:20480',
      'tag' => 'nullable|string|max:64',
    ]);

    $poa = DB::table('poas')->where('id',$rec->poa_id)->first();
    abort_unless($poa, 404);

    $file = $data['file'];
    $disk = config('filesystems.default','local');

    $safe = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME));
    $ext = $file->getClientOriginalExtension();
    $filename = $safe . '-' . Str::random(6) . '.' . ($ext ?: 'bin');
    $root = trim((string)env('ACTFLOW_STORAGE_ROOT', 'actflow'), '/');
    $path = $file->storeAs("{$root}/firm_{$poa->firm_id}/portal/poa_{$poa->id}", $filename, $disk);

    $hash = hash_file('sha256', $file->getRealPath());

    $docId = DB::table('documents')->insertGetId([
      'firm_id' => (int)$poa->firm_id,
      'name' => $file->getClientOriginalName(),
      'mime' => $file->getClientMimeType(),
      'size_bytes' => $file->getSize(),
      'storage_disk' => $disk,
      'storage_path' => $path,
      'tag' => $data['tag'] ?? null,
      'sha256' => $hash,
      'uploaded_via' => 'portal',
      'uploaded_by_user_id' => null,
      'uploaded_ip' => $request->ip(),
      'uploaded_user_agent' => substr((string)$request->userAgent(), 0, 255),
      'uploaded_at' => CarbonImmutable::now('UTC'),
      'created_at' => CarbonImmutable::now('UTC'),
      'updated_at' => CarbonImmutable::now('UTC'),
    ]);

    DB::table('poa_documents')->insert([
      'poa_id' => (int)$poa->id,
      'document_id' => (int)$docId,
      'created_at' => CarbonImmutable::now('UTC'),
    ]);

    $now = CarbonImmutable::now('UTC');
    DB::table('poa_events')->insert([
      'firm_id' => (int)$poa->firm_id,
      'poa_id' => (int)$poa->id,
      'type' => 'document.uploaded.portal',
      'title' => 'Client uploaded a document',
      'note' => ($data['tag'] ?? null) ? ('tag: '.$data['tag']) : null,
      'happened_at' => $now,
      'actor_user_id' => null,
      'created_at' => $now,
      'updated_at' => $now,
    ]);

    return response()->json(['ok'=>true,'document_id'=>$docId]);
  }
}
