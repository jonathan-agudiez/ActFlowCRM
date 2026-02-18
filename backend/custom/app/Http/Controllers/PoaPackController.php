<?php

namespace App\Http\Controllers;

use App\Models\Poa;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use ZipArchive;

class PoaPackController extends Controller
{
  public function download(Poa $poa)
  {
    $firmId = \App\Support\FirmContext::firmId();
    abort_unless($firmId && (int)$poa->firm_id === (int)$firmId, 403);

    // Gather docs
    $docs = DB::table('poa_documents')
      ->join('documents','documents.id','=','poa_documents.document_id')
      ->where('poa_documents.poa_id',$poa->id)
      ->orderBy('documents.uploaded_at')
      ->select('documents.*','poa_documents.tag as pivot_tag')
      ->get();

    $firm = DB::table('firms')->where('id',$firmId)->first();
    $branding = \App\Support\FirmBranding::fromFirmId($firmId);

    $summaryHtml = view('pack.summary', [
      'branding' => $branding,
      'firm' => $firm,
      'poa' => $poa,
      'docs' => $docs,
      'generatedAt' => CarbonImmutable::now('UTC')->toIso8601String(),
    ])->render();

    $pdf = Pdf::loadHTML($summaryHtml)->setPaper('a4');
    $pdfBytes = $pdf->output();

    $tmpDir = storage_path('app/tmp');
    if (!is_dir($tmpDir)) mkdir($tmpDir, 0777, true);

    $zipPath = $tmpDir . "/poa_pack_{$poa->id}_" . time() . ".zip";

    $zip = new ZipArchive();
    if ($zip->open($zipPath, ZipArchive::CREATE) !== true) {
      abort(500, 'Could not create zip');
    }

    // Add summary
    $zip->addFromString('00_Summary.pdf', $pdfBytes);

    $manifest = [];
    $manifest[] = [
      'path' => '00_Summary.pdf',
      'mime' => 'application/pdf',
      'sha256' => hash('sha256', $pdfBytes),
      'bytes' => strlen($pdfBytes),
    ];

    foreach ($docs as $d) {
      $disk = $d->storage_disk ?: config('filesystems.default','local');
      $path = $d->storage_path;
      if (!Storage::disk($disk)->exists($path)) continue;
      $bytes = Storage::disk($disk)->get($path);
      $safeName = preg_replace('/[^a-zA-Z0-9._-]+/','_', $d->name);
      $folder = '10_Documents';
      $entryPath = $folder . '/' . $safeName;
      $zip->addFromString($entryPath, $bytes);

      $manifest[] = [
        'path' => $entryPath,
        'mime' => $d->mime,
        'sha256' => hash('sha256', $bytes),
        'bytes' => strlen($bytes),
        'tag' => $d->pivot_tag,
        'uploaded_at' => (string)$d->uploaded_at,
      ];
    }

    $manifestJson = json_encode([
      'schema' => 'actflow-pack/v1',
      'poa_id' => (int)$poa->id,
      'firm_id' => (int)$firmId,
      'generated_at' => CarbonImmutable::now('UTC')->toIso8601String(),
      'files' => $manifest,
    ], JSON_PRETTY_PRINT);

    $zip->addFromString('manifest.json', $manifestJson);

    $key = config('app.key');
    $sig = hash_hmac('sha256', $manifestJson, (string)$key);
    $zip->addFromString('signature.txt', $sig);

    $zip->close();

    return response()->download($zipPath, "POA_Pack_{$poa->id}.zip")->deleteFileAfterSend(true);
  }
}
