<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class FirmBrandingController extends Controller
{
  private function firmId(): int
  {
    $firmId = \App\Support\FirmContext::firmId();
    abort_unless($firmId, 403);
    return $firmId;
  }

  public function getBranding()
  {
    $firmId = $this->firmId();
    $firm = DB::table('firms')->where('id',$firmId)->first();
    return response()->json([
      'name' => $firm->name,
      'brand_color' => $firm->brand_color,
      'support_email' => $firm->support_email,
      'website' => $firm->website,
      'address_line' => $firm->address_line,
      'has_logo' => (bool)$firm->brand_logo_path,
      'invoice_prefix' => $firm->invoice_prefix ?? 'INV',
      'invoice_pad' => (int)($firm->invoice_pad ?? 5),
      'invoice_yearly_reset' => (bool)($firm->invoice_yearly_reset ?? true),
    ]);
  }

  public function updateBranding(Request $request)
  {
    $firmId = $this->firmId();
    $data = $request->validate([
      'brand_color' => 'nullable|string|max:16',
      'support_email' => 'nullable|email|max:255',
      'website' => 'nullable|string|max:255',
      'address_line' => 'nullable|string|max:255',
      'invoice_prefix' => 'sometimes|nullable|string|max:20',
      'invoice_pad' => 'sometimes|integer|min:2|max:12',
      'invoice_yearly_reset' => 'sometimes|boolean',
    ]);

    DB::table('firms')->where('id',$firmId)->update(array_merge($data,['updated_at'=>now('UTC')]));
    \App\Support\Audit::log($firmId, Auth::id(), 'firm.branding.updated', $data);
    return response()->json(['ok'=>true]);
  }

  public function uploadLogo(Request $request)
  {
    $firmId = $this->firmId();
    $data = $request->validate([
      'file' => 'required|file|max:5120',
    ]);

    $file = $data['file'];
    $disk = config('filesystems.default','local');
    $ext = $file->getClientOriginalExtension() ?: 'png';
    $root = trim((string)env('ACTFLOW_STORAGE_ROOT', 'actflow'), '/');
    $path = $file->storeAs("{$root}/firm_{$firmId}/branding", "logo.$ext", $disk);

    DB::table('firms')->where('id',$firmId)->update([
      'brand_logo_disk' => $disk,
      'brand_logo_path' => $path,
      'updated_at' => now('UTC'),
    ]);

    \App\Support\Audit::log($firmId, Auth::id(), 'firm.branding.logo_uploaded', ['path'=>$path]);

    return response()->json(['ok'=>true]);
  }
}
