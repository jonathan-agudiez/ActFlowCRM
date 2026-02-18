<?php

namespace App\Http\Controllers;

use App\Models\Firm;
use Illuminate\Support\Facades\Storage;

class FirmPublicAssetsController extends Controller
{
  public function logo(Firm $firm)
  {
    if (!$firm->brand_logo_path) abort(404);
    $disk = $firm->brand_logo_disk ?: config('filesystems.default','local');
    $path = $firm->brand_logo_path;
    abort_unless(Storage::disk($disk)->exists($path), 404);
    $mime = Storage::disk($disk)->mimeType($path) ?: 'image/png';
    $content = Storage::disk($disk)->get($path);
    return response($content, 200)->header('Content-Type', $mime);
  }
}
