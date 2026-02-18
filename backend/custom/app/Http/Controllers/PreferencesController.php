<?php

namespace App\Http\Controllers;

use App\Models\UserPref;
use Illuminate\Http\Request;

class PreferencesController extends Controller
{
  private function firmId(): int
  {
    $firmId = \App\Support\FirmContext::firmId();
    abort_unless($firmId, 403);
    return $firmId;
  }

  public function show(Request $request)
  {
    $firmId = $this->firmId();
    $pref = UserPref::query()->firstOrCreate(
      ['firm_id'=>$firmId,'user_id'=>$request->user()->id],
      ['email_task_due'=>true,'email_task_overdue'=>true,'email_invoice_paid'=>false,'timezone'=>'UTC']
    );
    return response()->json($pref);
  }

  public function update(Request $request)
  {
    $firmId = $this->firmId();
    $data = $request->validate([
      'email_task_due' => 'sometimes|boolean',
      'email_task_overdue' => 'sometimes|boolean',
      'email_invoice_paid' => 'sometimes|boolean',
      'timezone' => 'sometimes|string|max:40',
    ]);

    $pref = UserPref::query()->firstOrCreate(
      ['firm_id'=>$firmId,'user_id'=>$request->user()->id],
      ['email_task_due'=>true,'email_task_overdue'=>true,'email_invoice_paid'=>false,'timezone'=>'UTC']
    );
    $pref->fill($data);
    $pref->save();

    return response()->json($pref);
  }
}
