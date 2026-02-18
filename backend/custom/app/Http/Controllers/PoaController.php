<?php

namespace App\Http\Controllers;

use App\Models\Poa;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PoaController extends Controller
{
  private function firmId(): int
  {
    $firmId = \App\Support\FirmContext::firmId();
    abort_unless($firmId, 403);
    return $firmId;
  }

  public function index(Request $request)
  {
    $firmId = $this->firmId();

    $q = DB::table('poas')
      ->leftJoin('matters','matters.id','=','poas.matter_id')
      ->where('poas.firm_id',$firmId)
      ->select('poas.*','matters.title as matter_title')
      ->orderByDesc('poas.id');

    if ($request->filled('status')) {
      $q->where('poas.status',$request->get('status'));
    }

    $rows = $q->paginate(25);
    return response()->json($rows);
  }

  public function store(Request $request)
  {
    $firmId = $this->firmId();

    $data = $request->validate([
      'client_name' => 'required|string|max:120',
      'client_email' => 'nullable|email|max:255',
      'poa_type' => 'required|string|max:60',
      'matter_title' => 'nullable|string|max:140',
    ]);

    $now = CarbonImmutable::now('UTC');

    $matterId = null;
    if (!empty($data['matter_title'])) {
      $matterId = DB::table('matters')->insertGetId([
        'firm_id' => $firmId,
        'title' => $data['matter_title'],
        'responsible_user_id' => Auth::id(),
        'status' => 'open',
        'created_at' => $now,
        'updated_at' => $now,
      ]);
    }

    $id = DB::table('poas')->insertGetId([
      'firm_id' => $firmId,
      'matter_id' => $matterId,
      'client_name' => $data['client_name'],
      'client_email' => $data['client_email'] ?? null,
      'poa_type' => $data['poa_type'],
      'status' => 'draft',
      'created_at' => $now,
      'updated_at' => $now,
    ]);

    DB::table('poa_events')->insert([
      'firm_id' => $firmId,
      'poa_id' => $id,
      'type' => 'poa.created',
      'title' => 'POA created',
      'note' => null,
      'happened_at' => $now,
      'actor_user_id' => Auth::id(),
      'created_at' => $now,
      'updated_at' => $now,
    ]);

    \App\Support\Audit::log($firmId, Auth::id(), 'poa.created', ['poa_id'=>$id]);

    return response()->json(['ok'=>true,'id'=>$id], 201);
  }

  public function show(Poa $poa)
  {
    $firmId = $this->firmId();
    abort_unless((int)$poa->firm_id === $firmId, 404);

    $requirements = DB::table('poa_requirements')
      ->where('poa_type',$poa->poa_type)
      ->orderBy('sort')
      ->get();

    $docs = DB::table('poa_documents')
      ->join('documents','documents.id','=','poa_documents.document_id')
      ->where('poa_documents.poa_id',$poa->id)
      ->select('documents.id','documents.name','documents.mime','documents.size_bytes','documents.tag','documents.uploaded_at')
      ->orderByDesc('documents.id')
      ->get();

    $events = DB::table('poa_events')
      ->where('poa_id',$poa->id)
      ->orderByDesc('id')
      ->limit(40)
      ->get();

    return response()->json([
      'poa' => $poa,
      'requirements' => $requirements,
      'documents' => $docs,
      'events' => $events,
    ]);
  }

  public function update(Request $request, Poa $poa)
  {
    $firmId = $this->firmId();
    abort_unless((int)$poa->firm_id === $firmId, 404);

    $data = $request->validate([
      'status' => 'nullable|string|max:40',
      'client_name' => 'nullable|string|max:120',
      'client_email' => 'nullable|email|max:255',
    ]);

    DB::table('poas')->where('id',$poa->id)->update(array_merge($data,['updated_at'=>now('UTC')]));

    if (isset($data['status'])) {
      $now = now('UTC');
      DB::table('poa_events')->insert([
        'firm_id' => $firmId,
        'poa_id' => $poa->id,
        'type' => 'poa.status',
        'title' => 'Status → '.$data['status'],
        'note' => null,
        'happened_at' => $now,
        'actor_user_id' => Auth::id(),
        'created_at' => $now,
        'updated_at' => $now,
      ]);
    }

    \App\Support\Audit::log($firmId, Auth::id(), 'poa.updated', ['poa_id'=>$poa->id,'changes'=>$data]);

    return response()->json(['ok'=>true]);
  }
}
